<?php

namespace App\Services\ListSearch;

/**
 * One searchable / showable field of a list (D2 list search).
 *
 * `column` is the qualified SQL column the criteria and sort act on (code only,
 * never user input: it goes into raw `like` clauses); `label`
 * is a translation key. Enum fields carry their options as value => label key.
 * `sortColumn` sorts on another column or alias than the one searched (e.g.
 * an aggregate such as `first_date` on a grouped list).
 */
final class ListField
{
    public const TEXT = 'text';

    public const NUMBER = 'number';

    public const DATE = 'date';

    public const ENUM = 'enum';

    public const BOOL = 'bool';

    /** Operators allowed per type, in the order the UI offers them. */
    public const OPERATORS = [
        self::TEXT => ['contains', 'not_contains', 'is', 'is_not', 'empty', 'not_empty'],
        self::NUMBER => ['is', 'is_not', 'lt', 'gt', 'empty', 'not_empty'],
        self::DATE => ['is', 'before', 'after', 'empty', 'not_empty'],
        self::ENUM => ['is', 'is_not', 'empty', 'not_empty'],
        self::BOOL => ['is'],
    ];

    /**
     * @param  array<string|int, string>  $options  enum value => label key
     */
    public function __construct(
        public readonly string $key,
        public readonly string $column,
        public readonly string $label,
        public readonly string $type = self::TEXT,
        public readonly array $options = [],
        public readonly bool $sortable = true,
        public readonly bool $searchable = true,
        public readonly ?string $sortColumn = null,
    ) {}

    /** @return list<string> */
    public function operators(): array
    {
        return self::OPERATORS[$this->type] ?? self::OPERATORS[self::TEXT];
    }
}
