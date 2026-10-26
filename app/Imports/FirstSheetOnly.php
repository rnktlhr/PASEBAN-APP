<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Membungkus sebuah import supaya hanya sheet pertama yang dibaca. Template unduhan
 * memiliki sheet "Petunjuk" dan "Referensi OPD" yang tidak boleh ikut diimpor.
 *
 * Pemakaian: Excel::import(new FirstSheetOnly($importer), $path);
 */
class FirstSheetOnly implements WithMultipleSheets
{
    public function __construct(protected object $import)
    {
    }

    public function sheets(): array
    {
        return [0 => $this->import];
    }
}
