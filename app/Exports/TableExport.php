<?php

namespace App\Exports;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/** A query as a spreadsheet. */
class TableExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithCustomCsvSettings, WithCustomValueBinder, WithHeadings, WithMapping
{
    /** @param array<string, Closure> $columns heading => value of a row */
    public function __construct(private Builder $query, private array $columns) {}

    public function query(): Builder
    {
        return $this->query;
    }

    /** @return list<string> */
    public function headings(): array
    {
        return array_keys($this->columns);
    }

    public function map($row): array
    {
        return array_map(function (Closure $column) use ($row) {
            $value = $column($row);

            // Guests type names and requests. A cell starting with = could run as a formula
            // on the computer of whoever opens the file. Phone numbers are safe.
            return is_string($value) && preg_match('/^[=\-@\t\r]|^\+(?!\d+$)/', $value) ? "'{$value}" : $value;
        }, array_values($this->columns));
    }

    /** Text stays text, or Excel drops the + of a phone number. */
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /** @return array<string, mixed> */
    public function getCsvSettings(): array
    {
        return ['use_bom' => true]; // so Excel reads accents correctly
    }
}
