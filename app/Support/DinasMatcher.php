<?php

namespace App\Support;

use App\Models\Dinas;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Mencocokkan teks unit kerja dari file Excel (kode instansi, nama, atau singkatan)
 * dengan data dinas. Nama pada file identifikasi BPS sering berbeda tulisan dengan
 * nama dari API Sedata, misalnya "Bagian Hukum Sekretariat Daerah" vs "Bagian Hukum",
 * atau "RSUD Panembahan Senopati" vs "Rumah Sakit Umum Daerah Panembahan Senopati".
 */
class DinasMatcher
{
    /** @var Collection<int, array{dinas: Dinas, key: string}>|null */
    protected ?Collection $index = null;

    public function find(?string $identifier): ?Dinas
    {
        $identifier = trim((string) $identifier);
        if ($identifier === '') {
            return null;
        }

        $byCode = Dinas::where('instansi_code', $identifier)->first();
        if ($byCode) {
            return $byCode;
        }

        $bySingkatan = Dinas::whereRaw('LOWER(singkatan) = ?', [Str::lower($identifier)])->get();
        if ($bySingkatan->count() === 1) {
            return $bySingkatan->first();
        }

        $key = static::normalize($identifier);
        if ($key === '') {
            return null;
        }

        $index = $this->index();

        $exact = $index->firstWhere('key', $key);
        if ($exact) {
            return $exact['dinas'];
        }

        // Nama di database terkandung utuh di teks file (atau sebaliknya). Ambil yang paling panjang
        // dan minimal dua kata, supaya "Dinas" saja tidak mencocokkan semua dinas.
        $candidates = $index->filter(function (array $item) use ($key) {
            return str_word_count($item['key']) >= 2
                && (str_contains(" {$key} ", " {$item['key']} ") || str_contains(" {$item['key']} ", " {$key} "));
        });

        return $candidates->sortByDesc(fn (array $item) => strlen($item['key']))->first()['dinas'] ?? null;
    }

    public static function normalize(string $name): string
    {
        $name = Str::lower(Str::ascii($name));
        $name = preg_replace('/\brsud\b/', 'rumah sakit umum daerah', $name);
        $name = preg_replace('/\bkab\.?\s+bantul\b|\bkabupaten\s+bantul\b|\bsekretariat\s+daerah\b|\bsetda\b/', ' ', $name);
        $name = preg_replace('/[^a-z0-9]+/', ' ', $name);

        return trim(preg_replace('/\s+/', ' ', $name));
    }

    /** @return Collection<int, array{dinas: Dinas, key: string}> */
    protected function index(): Collection
    {
        return $this->index ??= Dinas::all()->map(fn (Dinas $dinas) => [
            'dinas' => $dinas,
            'key' => static::normalize($dinas->nama),
        ]);
    }
}
