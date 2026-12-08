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

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Services;

use Carbon\CarbonInterface;
use Com\Tecnick\Pdf\Tcpdf;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * SITAC print: one A3 landscape sheet. The map image (captured by the page, symbols
 * included, north up) fills the left frame; the right column holds the title block (activity,
 * place, situation time, author, base map), the north arrow, a scale bar and the legend of the
 * symbols on the map (small images sent by the page).
 */
class SitacPrintService
{
    public const MAP_RATIO = 300 / 277; // width / height of the map frame

    private const INK = '#1d1d1d';

    private const MAX_MAP_BYTES = 12_000_000;

    private const MAX_ICON_BYTES = 60_000;

    public function __construct(private readonly PdfService $pdf) {}

    /**
     * @param  array<string, mixed>  $data  map (data URL), legend (list of label + image data URL), mpp, base, attribution
     */
    public function render(stdClass $event, array $data, CarbonInterface $at, string $author, bool $replay): string
    {
        $map = $this->image((string) $data['map'], self::MAX_MAP_BYTES, 'map');
        $legend = [];
        foreach (array_slice((array) ($data['legend'] ?? []), 0, 40) as $row) {
            $legend[] = ['label' => mb_substr(trim((string) ($row['label'] ?? '')), 0, 80), 'image' => $this->image((string) ($row['image'] ?? ''), self::MAX_ICON_BYTES, 'legend')];
        }
        $title = (string) ($event->E_LIBELLE ?? '');
        $place = trim((string) ($event->E_LIEU ?? '').' '.(string) ($event->E_ADDRESS ?? ''));
        $mpp = is_numeric($data['mpp'] ?? null) && (float) $data['mpp'] > 0 ? (float) $data['mpp'] : null;

        return $this->pdf->compose(function (Tcpdf $pdf, array $page, array $font, float $margin) use ($map, $legend, $title, $place, $at, $author, $replay, $mpp, $data): string {
            $h = (float) $page['height'];
            $out = '';
            $line = fn (float $x1, float $y1, float $x2, float $y2, float $w = 0.3, string $c = self::INK) => $pdf->graph->getLine($x1, $y1, $x2, $y2, ['lineWidth' => $w, 'lineColor' => $c]);
            $box = fn (float $x, float $y, float $w, float $hh, float $lw = 0.4) => $line($x, $y, $x + $w, $y, $lw).$line($x + $w, $y, $x + $w, $y + $hh, $lw).$line($x + $w, $y + $hh, $x, $y + $hh, $lw).$line($x, $y + $hh, $x, $y, $lw);
            $text = function (string $html, float $x, float $y, float $w) use ($pdf): void {
                $pdf->addHTMLCell(html: $html, posx: $x, posy: $y, width: $w);
            };

            // Map frame, the image fitted inside without distortion.
            [$fx, $fy, $fw, $fh] = [$margin, $margin, 300.0, $h - 2 * $margin];
            $iid = $pdf->image->add('@'.$map['bytes']);
            $scale = min($fw / $map['w'], $fh / $map['h']);
            [$iw, $ih] = [$map['w'] * $scale, $map['h'] * $scale];
            $out .= $pdf->image->getSetImage($iid, $fx + ($fw - $iw) / 2, $fy + ($fh - $ih) / 2, $iw, $ih, $h);
            $out .= $box($fx, $fy, $fw, $fh, 0.6);

            // Title block.
            $cx = $fx + $fw + 6;
            $cw = (float) $page['width'] - $margin - $cx;
            $out .= $box($cx, $fy, $cw, 62, 0.6);
            $out .= $line($cx, $fy + 11, $cx + $cw, $fy + 11, 0.4);
            $text('<div style="font-size:16pt;font-weight:bold;color:'.self::INK.'">'.e(__('sitac.print_heading')).'</div>', $cx + 3, $fy + 2.5, $cw - 6);
            $rows = [
                [__('sitac.print_event'), $title],
                [__('sitac.print_place'), $place !== '' ? $place : '—'],
                [__($replay ? 'sitac.print_replay_at' : 'sitac.print_at'), $at->format('d/m/Y').' '.$at->format('H').' h '.$at->format('i')],
                [__('sitac.print_by'), $author],
                [__('sitac.print_base'), (string) ($data['base'] ?? '') !== '' ? (string) $data['base'] : '—'],
            ];
            $y = $fy + 13;
            foreach ($rows as [$k, $v]) {
                $text('<div style="font-size:7pt;color:#5b6478">'.e(mb_strtoupper($k)).'</div><div style="font-size:10pt;color:'.self::INK.'">'.e(mb_strimwidth($v, 0, 46, '…')).'</div>', $cx + 3, $y, $cw - 6);
                $y += 9.6;
            }

            // North arrow and scale bar.
            $ny = $fy + 68;
            $ax = $cx + 8;
            $out .= $line($ax, $ny + 22, $ax, $ny + 4, 0.8);
            $out .= $pdf->graph->getPolygon([$ax, $ny, $ax + 3, $ny + 7, $ax - 3, $ny + 7], 'F', ['all' => ['lineWidth' => 0.2, 'lineColor' => self::INK, 'fillColor' => self::INK]]);
            $text('<b style="font-size:11pt">N</b>', $ax + 3, $ny - 1, 8);
            if ($mpp !== null) {
                // The image is $map['w'] px over $iw mm: metres per printed mm, then a round bar of ≤ 60 mm.
                $mPerMm = $mpp * $map['w'] / $iw;
                $max = $mPerMm * 60;
                $step = 10 ** floor(log10($max));
                $len = $max >= 5 * $step ? 5 * $step : ($max >= 2 * $step ? 2 * $step : $step);
                $mm = $len / $mPerMm;
                $sx = $cx + 22;
                $sy = $ny + 16;
                $out .= $line($sx, $sy, $sx + $mm, $sy, 1.2).$line($sx, $sy - 2, $sx, $sy + 2, 0.4).$line($sx + $mm, $sy - 2, $sx + $mm, $sy + 2, 0.4);
                $text('<div style="font-size:8pt">'.e($len >= 1000 ? ($len / 1000).' km' : $len.' m').'</div>', $sx, $sy + 2, 40);
                $text('<div style="font-size:8pt">1 / '.e(number_format(round($mPerMm * 1000, -2), 0, ',', ' ')).'</div>', $sx, $ny + 2, 60);
            }

            // Legend: the symbols on the map, two columns when long.
            $ly = $ny + 30;
            $text('<div style="font-size:11pt;font-weight:bold">'.e(__('sitac.print_legend')).'</div>', $cx, $ly, $cw);
            $ly += 7;
            $cols = count($legend) > 14 ? 2 : 1;
            $colW = $cw / $cols;
            $perCol = (int) ceil(count($legend) / max(1, $cols));
            foreach ($legend as $i => $row) {
                $col = intdiv($i, max(1, $perCol));
                $x = $cx + $col * $colW;
                $yy = $ly + ($i % max(1, $perCol)) * 10;
                if ($yy + 9 > $h - $margin - 8) {
                    continue;
                }
                $icon = $pdf->image->add('@'.$row['image']['bytes']);
                $k = min(14 / $row['image']['w'], 8 / $row['image']['h']);
                $out .= $pdf->image->getSetImage($icon, $x, $yy, $row['image']['w'] * $k, $row['image']['h'] * $k, $h);
                $text('<div style="font-size:8pt">'.e($row['label']).'</div>', $x + 16, $yy + 1.5, $colW - 17);
            }
            if ($legend === []) {
                $text('<div style="font-size:9pt;color:#5b6478">'.e(__('sitac.print_legend_empty')).'</div>', $cx, $ly, $cw);
            }

            // Map credits at the foot of the column.
            if ((string) ($data['attribution'] ?? '') !== '') {
                $text('<div style="font-size:6.5pt;color:#5b6478">'.e(mb_substr((string) $data['attribution'], 0, 200)).'</div>', $cx, $h - $margin - 7, $cw);
            }

            return $out;
        }, ['title' => __('sitac.print_heading').' '.$title, 'author' => $author, 'landscape' => true, 'format' => 'A3', 'margin' => 10, 'paper' => false]);
    }

    /**
     * A PNG or JPEG data URL, checked by its content.
     *
     * @return array{bytes: string, w: int, h: int}
     */
    private function image(string $dataUrl, int $max, string $field): array
    {
        $fail = fn () => throw ValidationException::withMessages([$field => __('sitac.print_invalid')]);
        if (preg_match('#^data:image/(png|jpeg);base64,([A-Za-z0-9+/=\r\n]+)$#', $dataUrl, $m) !== 1) {
            $fail();
        }
        $bytes = base64_decode($m[2], true);
        if ($bytes === false || $bytes === '' || strlen($bytes) > $max) {
            $fail();
        }
        $info = @getimagesizefromstring($bytes);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true) || $info[0] < 1 || $info[1] < 1 || $info[0] > 8000 || $info[1] > 8000) {
            $fail();
        }

        return ['bytes' => $bytes, 'w' => (int) $info[0], 'h' => (int) $info[1]];
    }
}
