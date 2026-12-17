<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StockHistoryExport implements FromArray, WithHeadings
{
    public function __construct(private readonly array $rows)
    {
    }

    public function array(): array
    {
        return array_map(fn (array $row) => [
            $row['given_at'],
            $row['pet_name'],
            $row['species'],
            $row['owner_name'],
            $row['dose'],
            $row['batch_lot_number'],
            $row['given_by'],
        ], $this->rows);
    }

    public function headings(): array
    {
        return ['Given at', 'Pet', 'Species', 'Owner', 'Dose', 'Batch', 'Given by'];
    }
}
