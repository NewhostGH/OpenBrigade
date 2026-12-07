<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Services;

use App\Support\Audit;
use App\Support\Documents\DocumentTypes;
use App\Support\Notifications\EmailHtmlSanitizer;
use App\Support\Notifications\TemplateRenderer;
use Com\Tecnick\Pdf\Import\PageTemplateInterface;
use Com\Tecnick\Pdf\Tcpdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use stdClass;

/**
 * Unified document models (docs/admin/documents.md): one per document type and section
 * (0 = the organisation). A section without its own model uses its parent's, then the
 * organisation's, then the built-in default. Drawn as PDF on the server with tc-lib-pdf: page
 * setup, background image, the letterhead under it, header and footer on every page, the body
 * flowing over the pages and placed items on the first page.
 */
class DocumentModelService
{
    /** ID-1 card, landscape (mm). */
    private const ID1 = [85.6, 54.0];

    private const FORMATS = ['A4' => [210.0, 297.0], 'A5' => [148.0, 210.0], 'ID1' => self::ID1];

    /** Model of a type for a section: its own, its parents', the organisation's, or a built-in one (id 0). */
    public function resolve(string $type, int $sectionId): stdClass
    {
        $definition = DocumentTypes::get($type) ?? throw new RuntimeException("Unknown document type {$type}");
        foreach ($this->sectionChain($sectionId) as $sid) {
            $model = DB::table('ob_document_model')->where('type', $type)->where('section_id', $sid)->first();
            if ($model !== null) {
                return $this->decode($model);
            }
        }

        return (object) [
            'id' => 0, 'type' => $type, 'section_id' => 0, 'name' => $definition['label'],
            'page' => $definition['page'], 'header_html' => '', 'body_html' => (string) $definition['default'], 'footer_html' => '',
            'items' => $this->items($definition['items'] ?? []), 'background' => null, 'letterhead' => $definition['letterhead'],
        ];
    }

    public function find(int $id): ?stdClass
    {
        $model = DB::table('ob_document_model')->where('id', $id)->first();

        return $model !== null ? $this->decode($model) : null;
    }

    /**
     * Create or update the model of a type for a section.
     *
     * @param  array{name: string, page: array<string, mixed>, header_html?: ?string, body_html?: ?string, footer_html?: ?string, items?: array<mixed>, letterhead?: bool}  $data
     */
    public function save(string $type, int $sectionId, array $data, int $by): int
    {
        $row = [
            'name' => $data['name'],
            'page' => json_encode($this->page($data['page'])),
            'header_html' => EmailHtmlSanitizer::clean((string) ($data['header_html'] ?? '')),
            'body_html' => EmailHtmlSanitizer::clean((string) ($data['body_html'] ?? '')),
            'footer_html' => EmailHtmlSanitizer::clean((string) ($data['footer_html'] ?? '')),
            'items' => json_encode($this->items($data['items'] ?? [])),
            'letterhead' => (bool) ($data['letterhead'] ?? true),
            'updated_by' => $by, 'updated_at' => now(),
        ];
        $id = DB::table('ob_document_model')->where('type', $type)->where('section_id', $sectionId)->value('id');
        if ($id === null) {
            $id = DB::table('ob_document_model')->insertGetId($row + ['type' => $type, 'section_id' => $sectionId, 'created_at' => now()]);
        } else {
            DB::table('ob_document_model')->where('id', $id)->update($row);
        }
        Audit::activity('document_model.saved', ['type' => $type, 'section' => $sectionId]);

        return (int) $id;
    }

    /** Back to the inherited model: the section's own model is deleted. */
    public function delete(int $id): void
    {
        $model = $this->find($id);
        if ($model === null) {
            return;
        }
        Storage::disk('local')->deleteDirectory("document-models/{$id}");
        DB::table('ob_document_model')->where('id', $id)->delete();
        Audit::activity('document_model.deleted', ['type' => $model->type, 'section' => $model->section_id]);
    }

    public function storeBackground(int $id, UploadedFile $file): void
    {
        $name = 'background.'.strtolower($file->getClientOriginalExtension() ?: 'png');
        Storage::disk('local')->deleteDirectory("document-models/{$id}");
        $file->storeAs("document-models/{$id}", $name, 'local');
        DB::table('ob_document_model')->where('id', $id)->update(['background' => $name, 'updated_at' => now()]);
    }

    public function deleteBackground(int $id): void
    {
        Storage::disk('local')->deleteDirectory("document-models/{$id}");
        DB::table('ob_document_model')->where('id', $id)->update(['background' => null, 'updated_at' => now()]);
    }

    /** The model's background file (image or PDF); built-in models have none. */
    public function backgroundPath(stdClass $model): ?string
    {
        if (! $model->id) {
            // The built-in letterhead is the OpenBrigade page shipped with the app.
            $page = public_path('pdf/pdf_page.pdf');

            return $model->type === DocumentTypes::LETTERHEAD && is_file($page) ? $page : null;
        }
        $path = $model->background ? "document-models/{$model->id}/".basename((string) $model->background) : null;

        return $path !== null && Storage::disk('local')->exists($path) ? Storage::disk('local')->path($path) : null;
    }

    /**
     * The document of a type for a section, ##tags## filled in, as PDF bytes.
     *
     * @param  array<string, scalar|null>  $tags
     * @param  array<string, list<array<string, scalar|null>>>  $lists
     */
    public function pdf(string $type, int $sectionId, array $tags = [], array $lists = [], string $title = ''): string
    {
        return $this->render($this->resolve($type, $sectionId), $sectionId, $tags, $lists, $title);
    }

    /**
     * A document written in HTML (a Blade view of resources/views/pdf) on the section's
     * letterhead: its background, header, footer and margins. A horizontal rule starts a new
     * page; ##signature## becomes the $signature image.
     */
    public function onLetterhead(int $sectionId, string $html, string $title = '', ?string $signature = null): string
    {
        return $this->render($this->resolve(DocumentTypes::LETTERHEAD, $sectionId), $sectionId, [], [], $title, $html, $signature);
    }

    /**
     * Draw a model. $body, when given, is the text already filled in (an activity's saved copy of
     * its convention); a horizontal rule starts a new page; ##signature## becomes $signature (an
     * image file) or nothing.
     *
     * @param  array<string, scalar|null>  $tags
     * @param  array<string, list<array<string, scalar|null>>>  $lists
     */
    public function render(stdClass $model, int $sectionId, array $tags = [], array $lists = [], string $title = '', ?string $body = null, ?string $signature = null): string
    {
        // tc-lib-pdf reads HTML 4 entities: &apos; (from tag values) is written as &#39;.
        $fill = fn (?string $html) => str_replace('&apos;', '&#39;', TemplateRenderer::render((string) $html, $tags, $lists, true));
        $text = str_replace('&apos;', '&#39;', $body ?? $fill($model->body_html));
        $text = str_replace('##signature##', $signature !== null && is_file($signature)
            ? '<img src="data:'.(mime_content_type($signature) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($signature)).'" height="60">'
            : '', $text);
        $letterhead = $model->letterhead && $model->type !== DocumentTypes::LETTERHEAD
            ? $this->resolve(DocumentTypes::LETTERHEAD, $sectionId) : null;
        // The letterhead sets the margins of the documents drawn on it.
        $page = $letterhead !== null ? $letterhead->page : $model->page;
        [$w, $h] = $this->size($page);
        $m = $page['margins'];

        $pdf = $this->open($title, $page, $w, $h);
        foreach (preg_split('#<hr\b[^>]*>#i', $text) ?: [''] as $i => $part) {
            if ($i > 0) {
                $this->newPage($pdf, $page, $w, $h);
            }
            $pdf->addHTMLCell(html: $part, posx: (float) $m['left'], posy: (float) $m['top'], width: $w - $m['left'] - $m['right']);
        }

        $layers = array_values(array_filter([$letterhead, $model]));
        $templates = array_map(fn (stdClass $layer) => $this->importedBackground($pdf, $layer), $layers);
        foreach (array_keys($pdf->page->getPages()) as $index => $pid) {
            $stack = $this->popAll($pdf, $pid);
            $pdf->page->setCurrentPage($pid);
            $under = '';
            foreach ($layers as $i => $layer) {
                if ($templates[$i] !== null) {
                    $pdf->useImportedPage($templates[$i], 0, 0, $w, $h, ['keepAspectRatio' => false]);
                } else {
                    $under .= $this->background($pdf, $layer, $w, $h);
                }
                $under .= $this->band($pdf, $fill($layer->header_html), (float) $layer->page['margins']['left'], 5, $w - $layer->page['margins']['left'] - $layer->page['margins']['right']);
                $under .= $this->band($pdf, $fill($layer->footer_html), (float) $layer->page['margins']['left'], $h - (float) $layer->page['margins']['bottom'] + 3, $w - $layer->page['margins']['left'] - $layer->page['margins']['right']);
            }
            if ($index === 0) {
                foreach ($model->items as $item) {
                    $under .= $this->band($pdf, $fill((string) ($item['html'] ?? '')), (float) $item['x'], (float) $item['y'], (float) $item['w']);
                }
            }
            if ($under !== '') {
                $pdf->page->addContent($under, $pid);
            }
            foreach (array_reverse($stack) as $part) {
                $pdf->page->addContent($part, $pid);
            }
        }

        return $pdf->getOutPDFString();
    }

    /**
     * One page per record (a diploma per trainee): the model's background when $background, its
     * placed items and body with the record's tags, ##signature## from $signature, and a large
     * diagonal $watermark (DUPLICATA). No record: one page saying $empty.
     *
     * @param  list<array<string, scalar|null>>  $records
     */
    public function renderRecords(stdClass $model, array $records, string $title = '', bool $background = true, ?string $watermark = null, ?string $signature = null, string $empty = ''): string
    {
        [$w, $h] = $this->size($model->page);
        $m = $model->page['margins'];
        $pdf = $this->open($title, $model->page, $w, $h);
        $image = $signature !== null && is_file($signature)
            ? '<img src="data:'.(mime_content_type($signature) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($signature)).'" height="45">'
            : '';
        $template = $background ? $this->importedBackground($pdf, $model) : null;
        if ($records === []) {
            $pdf->addHTMLCell(html: '<p>'.e($empty).'</p>', posx: 20, posy: 20, width: $w - 40);

            return $pdf->getOutPDFString();
        }
        foreach ($records as $i => $tags) {
            if ($i > 0) {
                $this->newPage($pdf, $model->page, $w, $h);
            }
            $pid = $pdf->page->getPageId();
            $fill = fn (?string $html) => str_replace(['&apos;', '##signature##'], ['&#39;', $image], TemplateRenderer::render((string) $html, $tags, [], true));
            if ($template !== null) {
                $pdf->useImportedPage($template, 0, 0, $w, $h, ['keepAspectRatio' => false]);
            }
            $out = $background ? $this->background($pdf, $model, $w, $h) : '';
            if (trim(strip_tags((string) $model->body_html)) !== '') {
                $out .= $this->band($pdf, $fill($model->body_html), (float) $m['left'], (float) $m['top'], $w - $m['left'] - $m['right']);
            }
            foreach ($model->items as $item) {
                $out .= $this->band($pdf, $fill((string) ($item['html'] ?? '')), (float) $item['x'], (float) $item['y'], (float) $item['w']);
            }
            if ($watermark !== null) {
                $out .= $this->band($pdf, '<p style="font-size:60pt;color:#c8c8c8;text-align:center;">'.e($watermark).'</p>', 0, $h / 2 - 15, $w);
            }
            $pdf->page->addContent($out, $pid);
        }

        return $pdf->getOutPDFString();
    }

    /**
     * Member cards (ID-1, 85.6 × 54 mm): one per page for card printers, or ten to an A4 sheet
     * with cut marks. Each card is drawn from its own model (the member's section): background,
     * text items with the member's tags, the photo and a QR code.
     *
     * @param  list<array{model: stdClass, tags: array<string, scalar|null>, photo: ?string, qr: string}>  $cards
     */
    public function renderCards(array $cards, string $layout = 'sheet', string $title = '', string $empty = ''): string
    {
        [$cw, $ch] = self::ID1;
        $sheet = $layout === 'sheet';
        $page = ['format' => $sheet ? 'A4' : 'ID1', 'orientation' => $sheet ? 'P' : 'L', 'margins' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0]];
        [$pw, $ph] = $this->size($page);
        $pdf = $this->open($title, $page, $pw, $ph);
        if ($cards === []) {
            $pdf->addHTMLCell(html: '<p>'.e($empty).'</p>', posx: 3, posy: 3, width: $pw - 6);

            return $pdf->getOutPDFString();
        }
        $gap = 4.0;
        $left = ($pw - 2 * $cw - $gap) / 2;
        $top = ($ph - 5 * $ch - 4 * $gap) / 2;
        $templates = [];
        foreach ($cards as $i => $card) {
            $slot = $sheet ? $i % 10 : 0;
            if ($i > 0 && $slot === 0) {
                $this->newPage($pdf, $page, $pw, $ph);
            }
            [$ox, $oy] = $sheet ? [$left + ($slot % 2) * ($cw + $gap), $top + intdiv($slot, 2) * ($ch + $gap)] : [0.0, 0.0];
            $model = $card['model'];
            $key = (int) $model->id;
            $templates[$key] ??= $this->importedBackground($pdf, $model) ?? false;
            if ($templates[$key] !== false) {
                $pdf->useImportedPage($templates[$key], $ox, $oy, $cw, $ch, ['keepAspectRatio' => false]);
            }
            $out = '';
            $bg = $this->backgroundPath($model);
            if ($bg !== null && strtolower(pathinfo($bg, PATHINFO_EXTENSION)) !== 'pdf') {
                $out .= $this->image($pdf, $bg, $ox, $oy, $cw, $ch, $ph);
            }
            foreach ($model->items as $item) {
                [$x, $y, $w, $h] = [$ox + $item['x'], $oy + $item['y'], $item['w'], $item['h'] ?: $item['w']];
                if ($item['kind'] === 'photo') {
                    $photo = $card['photo'] !== null && is_file($card['photo']) ? $this->image($pdf, $card['photo'], $x, $y, $w, $h, $ph) : '';
                    $out .= $photo !== '' ? $photo : $pdf->graph->getRect($x, $y, $w, $h, 's', ['all' => ['lineWidth' => 0.2, 'lineColor' => '#9aa5b1']]);
                } elseif ($item['kind'] === 'qr') {
                    $out .= $pdf->getBarcode('QRCODE,M', $card['qr'], $x, $y, (int) round($w), (int) round($h));
                } else {
                    $html = str_replace('&apos;', '&#39;', TemplateRenderer::render($item['html'], $card['tags'], [], true));
                    $out .= $this->band($pdf, $html, $x, $y, $w);
                }
            }
            if ($sheet) {
                $out .= $this->cutMarks($pdf, $ox, $oy, $cw, $ch);
            }
            $pdf->page->addContent($out);
        }

        return $pdf->getOutPDFString();
    }

    /** Short lines at the four corners of a card, outside it. */
    private function cutMarks(Tcpdf $pdf, float $x, float $y, float $w, float $h): string
    {
        $out = '';
        $style = ['lineWidth' => 0.2, 'lineColor' => '#9aa5b1'];
        foreach ([[$x, $y, -1, -1], [$x + $w, $y, 1, -1], [$x, $y + $h, -1, 1], [$x + $w, $y + $h, 1, 1]] as [$cx, $cy, $dx, $dy]) {
            $out .= $pdf->graph->getLine($cx + $dx, $cy, $cx + $dx * 3, $cy, $style);
            $out .= $pdf->graph->getLine($cx, $cy + $dy, $cx, $cy + $dy * 3, $style);
        }

        return $out;
    }

    /** @return list<int> the section, its parents up to the root, then the organisation (0) */
    private function sectionChain(int $sectionId): array
    {
        $chain = [];
        $sid = $sectionId;
        while ($sid > 0 && ! in_array($sid, $chain, true) && count($chain) < 20) {
            $chain[] = $sid;
            $sid = (int) DB::table('section')->where('S_ID', $sid)->value('S_PARENT');
        }
        $chain[] = 0;

        return $chain;
    }

    private function decode(stdClass $row): stdClass
    {
        $row->page = $this->page((array) json_decode((string) $row->page, true));
        $row->items = $this->items((array) json_decode((string) ($row->items ?? '[]'), true));
        $row->letterhead = (bool) $row->letterhead;

        return $row;
    }

    /**
     * @param  array<string, mixed>  $page
     * @return array{format: string, orientation: string, margins: array{top: float, right: float, bottom: float, left: float}}
     */
    private function page(array $page): array
    {
        $margins = (array) ($page['margins'] ?? []);
        $clamp = fn ($v, float $d) => max(0.0, min(100.0, is_numeric($v) ? (float) $v : $d));

        return [
            'format' => array_key_exists((string) ($page['format'] ?? ''), self::FORMATS) ? (string) $page['format'] : 'A4',
            'orientation' => ($page['orientation'] ?? 'P') === 'L' ? 'L' : 'P',
            'margins' => [
                'top' => $clamp($margins['top'] ?? null, 20), 'right' => $clamp($margins['right'] ?? null, 15),
                'bottom' => $clamp($margins['bottom'] ?? null, 20), 'left' => $clamp($margins['left'] ?? null, 15),
            ],
        ];
    }

    /**
     * @param  array<mixed>  $items
     *                               Placed items: text (HTML with tags), or on a member card the member's photo and a QR code.
     * @return list<array{kind: string, x: float, y: float, w: float, h: float, html: string}>
     */
    private function items(array $items): array
    {
        $out = [];
        foreach (array_slice($items, 0, 40) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $kind = in_array($item['kind'] ?? 'text', ['text', 'photo', 'qr'], true) ? (string) ($item['kind'] ?? 'text') : 'text';
            $out[] = [
                'kind' => $kind,
                'x' => max(0.0, min(300.0, (float) ($item['x'] ?? 0))), 'y' => max(0.0, min(300.0, (float) ($item['y'] ?? 0))),
                'w' => max(5.0, min(300.0, (float) ($item['w'] ?? 60))),
                'h' => max(0.0, min(300.0, (float) ($item['h'] ?? 0))),
                'html' => $kind === 'text' ? EmailHtmlSanitizer::clean((string) ($item['html'] ?? '')) : '',
            ];
        }

        return $out;
    }

    /** @param  array{format: string, orientation: string}  $page @return array{0: float, 1: float} width, height (mm) */
    private function size(array $page): array
    {
        [$a, $b] = self::FORMATS[$page['format']];
        $short = min($a, $b);
        $long = max($a, $b);

        return $page['orientation'] === 'L' ? [$long, $short] : [$short, $long];
    }

    /** @param  array{format: string, orientation: string, margins: array<string, float>}  $page */
    private function open(string $title, array $page, float $w, float $h): Tcpdf
    {
        if (! defined('K_PATH_FONTS')) {
            $path = realpath((string) config('pdf.fonts_path')) ?: throw new RuntimeException('PDF fonts are missing: run `composer pdf-fonts`.');
            define('K_PATH_FONTS', $path);
        }
        $pdf = new Tcpdf(subsetfont: true);
        $pdf->setCreator(config('app.name'));
        $pdf->setTitle($title);
        $font = $pdf->font->insert($pdf->pon, (string) config('pdf.font'), '', (float) config('pdf.font_size'));
        $this->newPage($pdf, $page, $w, $h);
        $pdf->page->addContent($font['out']);

        return $pdf;
    }

    /** @param  array{format: string, orientation: string, margins: array<string, float>}  $page */
    private function newPage(Tcpdf $pdf, array $page, float $w, float $h): void
    {
        $m = $page['margins'];
        $pdf->addPage([
            'width' => $w, 'height' => $h, 'orientation' => $page['orientation'],
            'margin' => ['PL' => $m['left'], 'PR' => $m['right'], 'PT' => $m['top'], 'PB' => $m['bottom'], 'CT' => $m['top'], 'CB' => $m['bottom']],
        ]);
    }

    /** A PDF background (first page), imported once for every page; null for an image or none. */
    private function importedBackground(Tcpdf $pdf, stdClass $model): ?PageTemplateInterface
    {
        $path = $this->backgroundPath($model);
        if ($path === null || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'pdf') {
            return null;
        }
        try {
            return $pdf->importPage($pdf->setImportSourceData((string) file_get_contents($path)), 1);
        } catch (\Throwable) {
            return null; // unreadable PDF: no background rather than no document
        }
    }

    private function background(Tcpdf $pdf, stdClass $model, float $w, float $h): string
    {
        $path = $this->backgroundPath($model);
        if ($path === null || strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf') {
            return '';
        }

        return $this->image($pdf, $path, 0, 0, $w, $h, $h);
    }

    /** An image placed on the page, or nothing when the file is not a readable image. */
    private function image(Tcpdf $pdf, string $path, float $x, float $y, float $w, float $h, float $pageHeight): string
    {
        try {
            return $pdf->image->getSetImage($pdf->image->add($path), $x, $y, $w, $h, $pageHeight);
        } catch (\Throwable) {
            return '';
        }
    }

    private function band(Tcpdf $pdf, string $html, float $x, float $y, float $width): string
    {
        return trim(strip_tags($html, '<img>')) === '' ? '' : $pdf->getHTMLCell(html: $html, posx: $x, posy: $y, width: $width);
    }

    /** @return list<string> the page's content, taken off so that backgrounds go under it */
    private function popAll(Tcpdf $pdf, int $pid): array
    {
        $stack = [];
        while (true) {
            try {
                $stack[] = $pdf->page->popContent($pid);
            } catch (\Throwable) {
                break;
            }
        }

        return $stack;
    }
}
