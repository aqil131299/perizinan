<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class RekondataImport implements WithStartRow, WithHeadingRow
{
    
    public function startRow(): int {
        return 2;
    }
}
