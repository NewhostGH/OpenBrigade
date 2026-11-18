<?php

namespace App\Support\Documents;

use App\Services\ConventionService;
use App\Services\MemberLetterService;

/**
 * The printed documents of the unified editor (#118): each type has a label, the page it starts
 * from, the ##tags## its editor offers and whether it is drawn on the section's letterhead.
 * Later phases add diplomas (one type per competence) and the badge.
 */
final class DocumentTypes
{
    public const LETTERHEAD = 'letterhead';

    /** Page setups (mm). */
    public const PAGE_A4 = ['format' => 'A4', 'orientation' => 'P', 'margins' => ['top' => 40, 'right' => 15, 'bottom' => 25, 'left' => 15]];

    public const PAGE_CARD = ['format' => 'ID1', 'orientation' => 'L', 'margins' => ['top' => 3, 'right' => 3, 'bottom' => 3, 'left' => 3]];

    /**
     * @return array<string, array{label: string, page: array<string, mixed>, tags: list<string>, letterhead: bool, default: ?string}>
     */
    public static function all(): array
    {
        $templates = DefaultDocumentTemplates::all();

        return [
            self::LETTERHEAD => [
                'label' => __('document_model.type_letterhead'), 'page' => self::PAGE_A4,
                'tags' => ['section.nom', 'section.ville', 'organisation.nom', 'date.jour'], 'letterhead' => false, 'default' => null,
            ],
            'convention_dps' => [
                'label' => $templates['convention_dps']['name'], 'page' => self::PAGE_A4,
                'tags' => ConventionService::TAGS, 'letterhead' => true, 'default' => $templates['convention_dps']['body'],
            ],
            'convention_formation' => [
                'label' => $templates['convention_formation']['name'], 'page' => self::PAGE_A4,
                'tags' => ConventionService::TAGS, 'letterhead' => true, 'default' => $templates['convention_formation']['body'],
            ],
            MemberLetterService::TEMPLATE => [
                'label' => $templates[MemberLetterService::TEMPLATE]['name'], 'page' => self::PAGE_A4,
                'tags' => MemberLetterService::TAGS, 'letterhead' => true, 'default' => $templates[MemberLetterService::TEMPLATE]['body'],
            ],
        ];
    }

    /** @return array{label: string, page: array<string, mixed>, tags: list<string>, letterhead: bool, default: ?string}|null */
    public static function get(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }
}
