<?php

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
 * Unified document models (#118, docs/admin/documents.md): one per document type and section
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
            'items' => [], 'background' => null, 'letterhead' => $definition['letterhead'],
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

    /** The model's background file (image or PDF); the built-in letterhead is public/pdf/pdf_page.pdf. */
    public function backgroundPath(stdClass $model): ?string
    {
        if (! $model->id) {
            $default = public_path('pdf/pdf_page.pdf');

            return $model->type === DocumentTypes::LETTERHEAD && is_file($default) ? $default : null;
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
     * @param  array<string, scalar|null>  $tags
     * @param  array<string, list<array<string, scalar|null>>>  $lists
     */
    public function render(stdClass $model, int $sectionId, array $tags = [], array $lists = [], string $title = ''): string
    {
        $fill = fn (?string $html) => TemplateRenderer::render((string) $html, $tags, $lists, true);
        $letterhead = $model->letterhead && $model->type !== DocumentTypes::LETTERHEAD
            ? $this->resolve(DocumentTypes::LETTERHEAD, $sectionId) : null;
        // The letterhead sets the margins of the documents drawn on it.
        $page = $letterhead !== null ? $letterhead->page : $model->page;
        [$w, $h] = $this->size($page);
        $m = $page['margins'];

        $pdf = $this->open($title, $page, $w, $h);
        $pdf->addHTMLCell(html: $fill($model->body_html), posx: (float) $m['left'], posy: (float) $m['top'], width: $w - $m['left'] - $m['right']);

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
     * @return list<array{kind: string, x: float, y: float, w: float, html: string}>
     */
    private function items(array $items): array
    {
        $out = [];
        foreach (array_slice($items, 0, 40) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $out[] = [
                'kind' => 'text',
                'x' => max(0.0, min(300.0, (float) ($item['x'] ?? 0))), 'y' => max(0.0, min(300.0, (float) ($item['y'] ?? 0))),
                'w' => max(5.0, min(300.0, (float) ($item['w'] ?? 60))),
                'html' => EmailHtmlSanitizer::clean((string) ($item['html'] ?? '')),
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
        $m = $page['margins'];
        $pdf->addPage([
            'width' => $w, 'height' => $h, 'orientation' => $page['orientation'],
            'margin' => ['PL' => $m['left'], 'PR' => $m['right'], 'PT' => $m['top'], 'PB' => $m['bottom'], 'CT' => $m['top'], 'CB' => $m['bottom']],
        ]);
        $pdf->page->addContent($font['out']);

        return $pdf;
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
        $iid = $pdf->image->add($path);

        return $pdf->image->getSetImage($iid, 0, 0, $w, $h, $h);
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
