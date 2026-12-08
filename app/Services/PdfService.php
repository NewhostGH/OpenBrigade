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

use Com\Tecnick\Pdf\Tcpdf;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * Server-side PDF engine (tc-lib-pdf). Every generated document goes through here:
 * html() for free layouts, table() for list exports and ledgers, download() for the response.
 * Pages are millimetre paper (white sheet, faint blue rules, red margin line).
 */
class PdfService
{
    private const INK = '#2b3a67';

    /**
     * Colours of the documents drawn from Blade views (resources/views/pdf): PDF readers know
     * no CSS variables, so the print palette lives here, next to the engine.
     */
    public const COLOURS = [
        'ink' => self::INK, 'text' => '#1f2430', 'muted' => '#5b6478', 'rule' => '#c9ced8',
        'band' => '#f1f3f7', 'white' => '#ffffff', 'ok' => '#2f7d4a',
    ];

    private const ROW = 6.0; // mm

    /**
     * Render an HTML fragment (tc-lib-pdf subset: tables, headings, inline CSS) to PDF bytes.
     *
     * @param  array{title?: string, author?: string, landscape?: bool, margin?: float, font_size?: float, paper?: bool}  $options
     */
    public function html(string $html, array $options = []): string
    {
        [$pdf, $page, $font, $margin] = $this->open($options);
        $pdf->addHTMLCell(html: $html, posx: $margin, posy: $margin, width: $page['width'] - 2 * $margin);

        return $this->close($pdf, $margin, $options);
    }

    /**
     * Render a titled table: hand-drawn black ruling all around and between the cells, header
     * repeated on each page, optional totals row. Cells are one line (long text is shortened).
     *
     * @param  list<string>  $headers
     * @param  iterable<list<scalar|null>>  $rows
     * @param  list<scalar|null>|null  $totals
     * @param  array{subtitle?: string, landscape?: bool, font_size?: float, align?: list<string>, lead_mm?: float}  $options  align: 'l'|'r'|'c' per column; lead_mm: fixed width of the first column
     */
    public function table(string $title, array $headers, iterable $rows, ?array $totals = null, array $options = []): string
    {
        $count = count($headers);
        $options += [
            'title' => $title,
            'landscape' => $count > 6,
            'font_size' => $count > 10 ? 7 : (float) config('pdf.font_size'),
        ];
        [$pdf, $page, $font, $margin] = $this->open($options);

        $fs = (float) $options['font_size'];
        $align = $options['align'] ?? [];
        $left = $margin;
        $width = $page['width'] - 2 * $margin;
        $bottom = $page['height'] - $margin;

        // Column widths follow the longest text (first 200 rows), shared out over the sheet width.
        $rows = is_array($rows) ? $rows : iterator_to_array($rows, false);
        $weights = array_map(fn ($h) => max(6.0, $this->units(mb_strtoupper((string) $h)) * 1.2 + 3), $headers);
        foreach (array_slice($rows, 0, 200) as $row) {
            foreach ($row as $i => $v) {
                $weights[$i] = max($weights[$i] ?? 6.0, min(26.0, $this->units((string) $v) + 3));
            }
        }
        $sum = array_sum($weights);
        $cols = array_map(fn ($w) => $width * $w / $sum, $weights);
        if (! empty($options['lead_mm']) && $count > 1) {
            // First column at a fixed width (names), the others share the rest.
            $lead = min((float) $options['lead_mm'], $width * 0.3);
            $others = array_sum(array_slice($weights, 1));
            $cols = array_merge([$lead], array_map(fn ($w) => ($width - $lead) * $w / $others, array_slice($weights, 1)));
        }
        $charMm = $fs * 0.21; // average DejaVu glyph, mm

        $all = $rows;
        if ($totals !== null) {
            $all[] = $totals;
        }

        $overlay = [];
        $y = $margin;
        $pid = $page['pid'];

        $titleBlock = '<h1 style="font-size:15pt;color:'.self::INK.'">'.e($title).'</h1>'
            .(empty($options['subtitle']) ? '' : '<p style="color:#5b6478">'.e($options['subtitle']).'</p>');
        $pdf->addHTMLCell(html: $titleBlock, posx: $margin, posy: $margin, width: $width);
        $y = $margin + (empty($options['subtitle']) ? 11 : 17);

        $tableTop = $y;
        $drawRow = function (array $cells, float $y, bool $head, bool $total) use ($pdf, $cols, $left, $align, $charMm, $fs): void {
            $x = $left;
            foreach (array_values($cells) as $i => $cell) {
                $text = (string) ($cell ?? '');
                $text = $head ? mb_strtoupper($text) : $text;
                $text = $this->fit($text, ($cols[$i] - 3.0) / ($head ? $charMm * 1.1 : $charMm));
                $style = $head ? 'font-weight:bold;font-size:'.($fs - 1).'pt;color:'.self::INK : ($total ? 'font-weight:bold;color:'.self::INK : 'color:#1f2430');
                $pdf->addHTMLCell(
                    html: '<div style="text-align:'.(['r' => 'right', 'c' => 'center'][$align[$i] ?? 'l'] ?? 'left').';'.$style.'">'.e($text).'</div>',
                    posx: $x + 1.2,
                    posy: $y + 1.3,
                    width: $cols[$i] - 2.4,
                );
                $x += $cols[$i];
            }
        };

        $finishPage = function (float $top, float $end, int $pid) use (&$overlay, $cols, $left, $width): void {
            $overlay[$pid] = $this->pencilGrid($left, $top, $width, $end - $top, $cols, $pid);
        };

        $drawRow($headers, $y, true, false);
        $y += self::ROW + 0.8;
        $rowsOnPage = 0;

        foreach ($all as $n => $row) {
            if ($y + self::ROW > $bottom) {
                $finishPage($tableTop, $y, $pid);
                $page = $pdf->addPage(['format' => 'A4', 'orientation' => $options['landscape'] ? 'L' : 'P']);
                $pid = $page['pid'];
                $pdf->page->addContent($font['out']);
                $tableTop = $y = $margin;
                $drawRow($headers, $y, true, false);
                $y += self::ROW + 0.8;
            }
            $isTotal = $totals !== null && $n === count($all) - 1;
            $drawRow($row, $y, false, $isTotal);
            $y += self::ROW;
        }
        $finishPage($tableTop, $y, $pid);

        return $this->close($pdf, $margin, $options, $overlay);
    }

    /**
     * Free drawing on one sheet: $draw gets the engine, the page, the font and the margin, and
     * returns the page content to add (lines, images through `$pdf->image`). Default A4.
     *
     * @param  callable(Tcpdf, array<string, mixed>, array<string, mixed>, float): string  $draw
     * @param  array{title?: string, author?: string, landscape?: bool, margin?: float, font_size?: float, paper?: bool, format?: string}  $options
     */
    public function compose(callable $draw, array $options = []): string
    {
        [$pdf, $page, $font, $margin] = $this->open($options);
        $pdf->page->addContent($draw($pdf, $page, $font, $margin));

        return $this->close($pdf, $margin, $options);
    }

    /** The PDF as a download (or shown inline); $filename gets one « .pdf », given or not. */
    public function download(string $bytes, string $filename, bool $inline = false): Response
    {
        $name = (string) preg_replace('/\.pdf$/i', '', str_replace('"', '', $filename));

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.$name.'.pdf"',
        ]);
    }

    /**
     * Pencil ruling of the table: black, wobbly, outer frame drawn twice, double rule under the header.
     *
     * @param  list<float>  $cols
     */
    private function pencilGrid(float $x, float $top, float $w, float $h, array $cols, int $pid): string
    {
        $seed = $pid * 7919;
        $pdf = $this->current;
        $out = '';
        $line = function (float $x1, float $y1, float $x2, float $y2, float $lw = 0.3) use (&$out, &$seed, $pdf): void {
            $len = max(1.0, hypot($x2 - $x1, $y2 - $y1));
            $steps = max(2, (int) ceil($len / 7));
            [$px, $py] = [$x1, $y1];
            for ($s = 1; $s <= $steps; $s++) {
                $t = $s / $steps;
                $nx = $x1 + ($x2 - $x1) * $t;
                $ny = $y1 + ($y2 - $y1) * $t;
                if ($s < $steps) {
                    $seed = ($seed * 1103515245 + 12345) & 0x7FFFFFFF;
                    $j = (($seed % 1000) / 1000 - 0.5) * 0.35;
                    $seed = ($seed * 1103515245 + 12345) & 0x7FFFFFFF;
                    $k = (($seed % 1000) / 1000 - 0.5) * 0.35;
                    $nx += $k;
                    $ny += $j;
                }
                $out .= $pdf->graph->getLine($px, $py, $nx, $ny, ['lineWidth' => $lw, 'lineColor' => '#111111', 'lineCap' => 'round']);
                [$px, $py] = [$nx, $ny];
            }
        };

        $bottom = $top + $h;
        $head = $top + self::ROW + 0.4;
        // Outer frame twice, slightly off, overshooting at the corners like a pencil.
        foreach ([0, 1] as $pass) {
            $o = $pass * 0.35;
            $line($x - 0.8 + $o, $top + $o, $x + $w + 0.8, $top - $o);
            $line($x + $w - $o, $top - 0.8, $x + $w + $o, $bottom + 0.8);
            $line($x + $w + 0.8, $bottom + $o, $x - 0.8, $bottom - $o);
            $line($x + $o, $bottom + 0.8, $x - $o, $top - 0.8);
        }
        $line($x, $head, $x + $w, $head, 0.35);
        $line($x, $head + 0.8, $x + $w, $head + 0.8, 0.35);
        for ($r = $head + 0.8 + self::ROW; $r < $bottom - 0.5; $r += self::ROW) {
            $line($x, $r, $x + $w, $r, 0.2);
        }
        $cx = $x;
        foreach (array_slice($cols, 0, -1) as $c) {
            $cx += $c;
            $line($cx, $top, $cx, $bottom, 0.2);
        }

        return $out;
    }

    /** Shorten to $units average glyphs; capitals and digits count wider (DejaVu). */
    private function fit(string $text, float $units): string
    {
        $used = 0.0;
        $kept = '';
        foreach (mb_str_split($text) as $c) {
            $used += $this->glyph($c);
            if ($used > $units) {
                return rtrim($kept === '' ? $c : mb_substr($kept, 0, max(0, mb_strlen($kept) - 1))).'…';
            }
            $kept .= $c;
        }

        return $text;
    }

    private function glyph(string $c): float
    {
        return match (true) {
            (bool) preg_match('/[MW@]/u', $c) => 1.6,
            (bool) preg_match('/[\p{Lu}0-9_%]/u', $c) => 1.3,
            (bool) preg_match('/[ilI.,:;\'|!\- ]/u', $c) => 0.6,
            default => 1.0,
        };
    }

    /** Text width in average glyphs. */
    private function units(string $text): float
    {
        return array_sum(array_map($this->glyph(...), mb_str_split($text)));
    }

    private Tcpdf $current;

    /** @return array{0: Tcpdf, 1: array<string, mixed>, 2: array<string, mixed>, 3: float} */
    private function open(array $options): array
    {
        $this->boot();

        $margin = (float) ($options['margin'] ?? config('pdf.margin'));

        $pdf = new Tcpdf(subsetfont: true);
        $pdf->setCreator(config('app.name'));
        $pdf->setAuthor((string) ($options['author'] ?? config('app.name')));
        $pdf->setTitle((string) ($options['title'] ?? ''));

        $font = $pdf->font->insert($pdf->pon, (string) config('pdf.font'), '', (float) ($options['font_size'] ?? config('pdf.font_size')));
        $page = $pdf->addPage(['format' => (string) ($options['format'] ?? 'A4'), 'orientation' => ($options['landscape'] ?? false) ? 'L' : 'P']);
        $pdf->page->addContent($font['out']);
        $this->current = $pdf;

        return [$pdf, $page, $font, $margin];
    }

    /** @param  array<int, string>  $overlay  page id => content drawn above the text */
    private function close(Tcpdf $pdf, float $margin, array $options, array $overlay = []): string
    {
        if ($options['paper'] ?? true) {
            $this->paper($pdf, $margin);
        }
        foreach ($overlay as $pid => $content) {
            $pdf->page->addContent($content, $pid);
        }

        return $pdf->getOutPDFString();
    }

    /**
     * Put millimetre paper behind the content of every page: white sheet, faint 5 / 10 mm blue
     * rules and a red margin line. The content is already drawn, so it is popped, the paper laid
     * first, then the content put back.
     */
    private function paper(Tcpdf $pdf, float $margin): void
    {
        foreach (array_keys($pdf->page->getPages()) as $pid) {
            $page = $pdf->page->getPage($pid);
            $w = (float) $page['width'];
            $h = (float) $page['height'];

            $paper = '';
            for ($mm = 5; $mm < $w; $mm += 5) {
                $paper .= $this->rule($pdf, $mm, 0, $mm, $h, $mm);
            }
            for ($mm = 5; $mm < $h; $mm += 5) {
                $paper .= $this->rule($pdf, 0, $mm, $w, $mm, $mm);
            }
            $paper .= $pdf->graph->getLine($margin - 3, 0, $margin - 3, $h, ['lineWidth' => 0.2, 'lineColor' => '#f2c4c4']);

            $stack = [];
            while (true) {
                try {
                    $stack[] = $pdf->page->popContent($pid);
                } catch (\Throwable) {
                    break;
                }
            }
            $pdf->page->addContent($paper, $pid);
            foreach (array_reverse($stack) as $content) {
                $pdf->page->addContent($content, $pid);
            }
        }
    }

    /** One paper rule: every 10 mm a little stronger than every 5 mm, both very faint. */
    private function rule(Tcpdf $pdf, float $x1, float $y1, float $x2, float $y2, int $mm): string
    {
        [$width, $color] = $mm % 10 === 0 ? [0.12, '#e3e9f5'] : [0.08, '#eef1f8'];

        return $pdf->graph->getLine($x1, $y1, $x2, $y2, ['lineWidth' => $width, 'lineColor' => $color]);
    }

    private function boot(): void
    {
        if (defined('K_PATH_FONTS')) {
            return;
        }

        $path = realpath((string) config('pdf.fonts_path'));
        if ($path === false) {
            throw new RuntimeException('PDF fonts are missing: run `composer pdf-fonts`.');
        }

        define('K_PATH_FONTS', $path);
    }
}
