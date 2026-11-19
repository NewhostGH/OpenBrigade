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

namespace Database\Seeders;

use App\Models\ObPhotoAlbum;
use App\Services\PhotoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo photo albums (generated landscapes, so no real pictures are shipped) for
 * the Direction régionale. Called by {@see DemoScenarioSeeder}; also runnable alone:
 * `php artisan db:seed --class=Database\\Seeders\\DemoPhotosSeeder`.
 * Rebuilds its own albums (filed by `secretariat.vr`) on re-run.
 */
class DemoPhotosSeeder extends Seeder
{
    private const SECTION = 900;

    /** Album => [description, [[scene, caption]]]. */
    private const ALBUMS = [
        'Crue de la Drôme, octobre 2026' => ['Engagement régional, du 14 au 19 octobre.', [
            ['flood', 'Route de Livron coupée'], ['flood', null], ['boat', 'Mise à l\'eau du bateau de sauvetage'],
            ['camp', 'Hébergement d\'urgence, gymnase de Crest'], ['flood', null], ['boat', 'Évacuation à Saillans'],
        ]],
        'Exercice de secours nautique' => ['Exercice annuel avec les sapeurs-pompiers.', [
            ['boat', 'Briefing avant l\'exercice'], ['boat', null], ['flood', 'Recherche en eau vive'], ['camp', null], ['boat', 'Débriefing'],
        ]],
        'Formation PSC1, Valence' => [null, [
            ['camp', 'Mise en situation : arrêt cardiaque'], ['camp', null], ['camp', 'Remise des attestations'], ['boat', null],
        ]],
        'Poste de secours du trail' => ['Édition 2026.', [
            ['flood', null], ['camp', 'Le poste au départ'], ['boat', null],
        ]],
    ];

    public function run(PhotoService $photos): void
    {
        $author = (int) DB::table('pompier')->where('P_CODE', 'secretariat.vr')->value('P_ID');
        if ($author === 0 || ! function_exists('imagecreatetruecolor')) {
            $this->command->warn('secretariat.vr or the GD extension is missing: demo photos skipped.');

            return;
        }

        foreach (ObPhotoAlbum::where('S_ID', self::SECTION)->whereIn('name', array_keys(self::ALBUMS))->get() as $old) {
            $photos->deleteAlbum($old);
        }

        mt_srand(11);
        foreach (self::ALBUMS as $name => [$description, $shots]) {
            $album = $photos->createAlbum(self::SECTION, $name, $description, $author);
            foreach ($shots as $i => [$scene, $caption]) {
                $file = tempnam(sys_get_temp_dir(), 'ob').'.jpg';
                $this->paint($scene, $i, $file);
                $photo = $photos->importFromPath($file, self::SECTION, $album, 'photo-'.($i + 1).'.jpg', $author);
                @unlink($file);
                if ($caption !== null) {
                    $photos->updateCaption($photo, $caption);
                }
            }
        }
    }

    /** A small painted scene: sky, hills, then water, a boat or tents. */
    private function paint(string $scene, int $seed, string $file): void
    {
        $w = 640;
        $h = 480;
        $im = imagecreatetruecolor($w, $h);
        $sky = match ($scene) {
            'flood' => [[96, 118, 140], [176, 190, 200]],
            'boat' => [[84, 148, 214], [200, 226, 244]],
            default => [[238, 168, 96], [250, 222, 160]],
        };
        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            $c = imagecolorallocate($im, (int) ($sky[0][0] + ($sky[1][0] - $sky[0][0]) * $t), (int) ($sky[0][1] + ($sky[1][1] - $sky[0][1]) * $t), (int) ($sky[0][2] + ($sky[1][2] - $sky[0][2]) * $t));
            imageline($im, 0, $y, $w, $y, $c);
        }
        // Hills.
        $hill = imagecolorallocate($im, 70 + $seed * 6, 110 + $seed * 4, 78);
        $base = (int) ($h * 0.52);
        $pts = [0, $h];
        for ($x = 0; $x <= $w; $x += 40) {
            array_push($pts, $x, $base - (int) (40 * sin(($x + $seed * 90) / 110)) - mt_rand(0, 14));
        }
        array_push($pts, $w, $h);
        imagefilledpolygon($im, $pts, $hill);
        // Foreground by scene.
        if ($scene === 'camp') {
            imagefilledrectangle($im, 0, (int) ($h * 0.72), $w, $h, imagecolorallocate($im, 128, 150, 92));
            foreach ([120, 300, 480] as $k => $x) {
                $tent = imagecolorallocate($im, 200 - $k * 30, 60 + $k * 40, 50 + $k * 30);
                imagefilledpolygon($im, [$x - 70, (int) ($h * 0.86), $x, (int) ($h * 0.62), $x + 70, (int) ($h * 0.86)], $tent);
            }
        } else {
            $water = $scene === 'flood' ? imagecolorallocate($im, 132, 108, 78) : imagecolorallocate($im, 38, 104, 168);
            imagefilledrectangle($im, 0, (int) ($h * 0.66), $w, $h, $water);
            for ($i = 0; $i < 14; $i++) {
                imageline($im, mt_rand(0, $w), mt_rand((int) ($h * 0.7), $h), mt_rand(0, $w), mt_rand((int) ($h * 0.7), $h), imagecolorallocatealpha($im, 255, 255, 255, 100));
            }
            if ($scene === 'boat') {
                $x = 180 + $seed * 40;
                imagefilledpolygon($im, [$x, (int) ($h * 0.72), $x + 170, (int) ($h * 0.72), $x + 140, (int) ($h * 0.8), $x + 30, (int) ($h * 0.8)], imagecolorallocate($im, 214, 64, 52));
                imagefilledrectangle($im, $x + 80, (int) ($h * 0.62), $x + 86, (int) ($h * 0.72), imagecolorallocate($im, 60, 60, 60));
            }
        }
        imagejpeg($im, $file, 82);
        imagedestroy($im);
    }
}
