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

namespace App\Support\Documents;

use App\Services\ConventionService;
use App\Services\DiplomaService;
use App\Services\MemberLetterService;

/**
 * The printed documents of the unified editor (#118): each type has a label, the page it starts
 * from, the ##tags## its editor offers and whether it is drawn on the section's letterhead.
 * Diplomas are one type per competence with a diploma (diploma:<PS_ID>, permission 54).
 */
final class DocumentTypes
{
    public const LETTERHEAD = 'letterhead';

    /** Page setups (mm). */
    public const PAGE_A4 = ['format' => 'A4', 'orientation' => 'P', 'margins' => ['top' => 40, 'right' => 15, 'bottom' => 25, 'left' => 15]];

    public const PAGE_CARD = ['format' => 'ID1', 'orientation' => 'L', 'margins' => ['top' => 3, 'right' => 3, 'bottom' => 3, 'left' => 3]];

    /** A diploma: A4 landscape, the fields are placed items (diplome_param x / y). */
    public const PAGE_DIPLOMA = ['format' => 'A4', 'orientation' => 'L', 'margins' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0]];

    /** Prefix of the diploma types: one per competence with a diploma (diploma:<PS_ID>). */
    public const DIPLOMA = 'diploma:';

    /** The member card (ID-1), printed alone or ten to an A4 sheet. */
    public const BADGE = 'badge';

    /** The card as it was drawn before #118: name block right of the photo, organisation on top. */
    public const BADGE_ITEMS = [
        ['kind' => 'text', 'x' => 3, 'y' => 3, 'w' => 79.6, 'h' => 0, 'html' => '<p style="text-align:center;font-size:8pt;"><b>##organisation.nom##</b></p>'],
        ['kind' => 'photo', 'x' => 3, 'y' => 14, 'w' => 20, 'h' => 26, 'html' => ''],
        ['kind' => 'text', 'x' => 26, 'y' => 14, 'w' => 38, 'h' => 0, 'html' => '<p style="font-size:9pt;"><b>##membre.nom##</b></p><p style="font-size:8pt;">##membre.prenom##</p><p style="font-size:7pt;"><i>##membre.grade##</i></p><p style="font-size:7pt;">N° ##membre.numero##</p><p style="font-size:7pt;">##membre.section##</p>'],
        ['kind' => 'qr', 'x' => 66.5, 'y' => 30, 'w' => 16, 'h' => 16, 'html' => ''],
        ['kind' => 'text', 'x' => 3, 'y' => 47, 'w' => 60, 'h' => 0, 'html' => '<p style="font-size:6pt;"><i>Carte de membre ##annee##</i></p>'],
    ];

    /**
     * @return array<string, array{label: string, page: array<string, mixed>, tags: list<string>, letterhead: bool, default: ?string, permission: int, items?: list<array<string, mixed>>}>
     */
    public static function all(): array
    {
        $diplomas = [];
        foreach (app(DiplomaService::class)->competences() as $c) {
            $diplomas[self::DIPLOMA.$c->PS_ID] = self::diploma($c);
        }

        return self::documents() + $diplomas;
    }

    /** @return array{label: string, page: array<string, mixed>, tags: list<string>, letterhead: bool, default: ?string, permission: int, items?: list<array<string, mixed>>}|null */
    public static function get(string $type): ?array
    {
        if (str_starts_with($type, self::DIPLOMA)) {
            $c = app(DiplomaService::class)->competences()->firstWhere('PS_ID', (int) substr($type, strlen(self::DIPLOMA)));

            return $c !== null ? self::diploma($c) : null;
        }

        return self::documents()[$type] ?? null;
    }

    /** @return array{label: string, page: array<string, mixed>, tags: list<string>, letterhead: bool, default: ?string, permission: int, items?: list<array<string, mixed>>} */
    private static function diploma(object $c): array
    {
        return [
            'label' => __('document_model.type_diploma', ['name' => trim($c->TYPE.($c->DESCRIPTION ? ' · '.$c->DESCRIPTION : ''))]),
            'page' => self::PAGE_DIPLOMA, 'tags' => array_values(DiplomaService::TAGS), 'letterhead' => false, 'default' => null, 'permission' => 54,
        ];
    }

    /** @return array<string, array{label: string, page: array<string, mixed>, tags: list<string>, letterhead: bool, default: ?string, permission: int, items?: list<array<string, mixed>>}> */
    private static function documents(): array
    {
        $templates = DefaultDocumentTemplates::all();

        return [
            self::LETTERHEAD => [
                'label' => __('document_model.type_letterhead'), 'page' => self::PAGE_A4,
                'tags' => ['section.nom', 'section.ville', 'organisation.nom', 'date.jour'], 'letterhead' => false, 'default' => null, 'permission' => 14,
            ],
            'convention_dps' => [
                'label' => $templates['convention_dps']['name'], 'page' => self::PAGE_A4,
                'tags' => ConventionService::TAGS, 'letterhead' => true, 'default' => $templates['convention_dps']['body'], 'permission' => 14,
            ],
            'convention_formation' => [
                'label' => $templates['convention_formation']['name'], 'page' => self::PAGE_A4,
                'tags' => ConventionService::TAGS, 'letterhead' => true, 'default' => $templates['convention_formation']['body'], 'permission' => 14,
            ],
            self::BADGE => [
                'label' => __('document_model.type_badge'), 'page' => self::PAGE_CARD,
                'tags' => ['membre.nom', 'membre.prenom', 'membre.grade', 'membre.numero', 'membre.section', 'organisation.nom', 'annee'],
                'letterhead' => false, 'default' => null, 'permission' => 14, 'items' => self::BADGE_ITEMS,
            ],
            MemberLetterService::TEMPLATE => [
                'label' => $templates[MemberLetterService::TEMPLATE]['name'], 'page' => self::PAGE_A4,
                'tags' => MemberLetterService::TAGS, 'letterhead' => true, 'default' => $templates[MemberLetterService::TEMPLATE]['body'], 'permission' => 14,
            ],
        ];
    }
}
