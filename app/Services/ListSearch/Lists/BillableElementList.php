<?php

namespace App\Services\ListSearch\Lists;

use App\Services\FeatureService;
use App\Services\ListSearch\Concerns\BulkByColumns;
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Éléments facturables list. Field keys match the column keys of
 * BillableElementController::columns().
 */
class BillableElementList implements HasBulkActions, ListDefinition
{
    use BulkByColumns;

    public function __construct(private readonly FeatureService $features, private readonly SectionScopeService $scope) {}

    public function key(): string
    {
        return 'billable_element';
    }

    public function fields(): array
    {
        $types = DB::table('type_element_facturable')->orderBy('TEF_NAME')->pluck('TEF_NAME', 'TEF_CODE')
            ->map(fn ($label, $code) => (string) ($label ?: $code))->all();

        return array_values(array_filter([
            $this->features->isEnabled('multi_site')
                ? ListField::sections('section', 'element_facturable.S_ID', 'billable_element.col_section', $this->scope->options())
                : null,
            new ListField('type', 'element_facturable.TEF_CODE', 'billable_element.col_type', ListField::ENUM, $types),
            new ListField('name', 'element_facturable.EF_NAME', 'billable_element.col_name'),
            new ListField('price', 'element_facturable.EF_PRICE', 'billable_element.col_price', ListField::NUMBER),
        ]));
    }

    public function defaultColumns(): array
    {
        return ['section', 'type', 'name', 'price'];
    }

    public function bulkPermission(): int
    {
        return 29;
    }

    protected function bulkTable(): string
    {
        return 'element_facturable';
    }

    protected function bulkKey(): string
    {
        return 'EF_ID';
    }

    protected function bulkSectionColumn(): ?string
    {
        return 'S_ID';
    }

    protected function bulkEditable(): array
    {
        return ['type', 'price'];
    }
}
