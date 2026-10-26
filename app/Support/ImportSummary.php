<?php

namespace App\Support;

use Filament\Notifications\Notification;

/**
 * Notifikasi hasil import: jumlah baris tersimpan dan daftar baris yang dilewati
 * beserta alasannya, supaya tidak ada data yang hilang tanpa diketahui.
 */
class ImportSummary
{
    /** @param  array<int, string>  $skipped  nomor baris => alasan */
    public static function send(int $saved, array $skipped): void
    {
        if ($skipped === []) {
            Notification::make()
                ->title('Import berhasil')
                ->body("{$saved} baris berhasil disimpan.")
                ->success()
                ->send();

            return;
        }

        $lines = [];
        foreach (array_slice($skipped, 0, 8, true) as $row => $reason) {
            $lines[] = 'Baris '.$row.': '.e($reason);
        }
        if (count($skipped) > 8) {
            $lines[] = '...dan '.(count($skipped) - 8).' baris lainnya.';
        }

        Notification::make()
            ->title("{$saved} baris disimpan, ".count($skipped).' baris dilewati')
            ->body(implode('<br>', $lines))
            ->warning()
            ->persistent()
            ->send();
    }
}
