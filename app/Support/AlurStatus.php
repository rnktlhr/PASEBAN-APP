<?php

namespace App\Support;

use App\Enums\StatusBps;
use App\Enums\StatusDinas;
use App\Enums\StatusKominfo;
use App\Models\Metadata;
use App\Models\Romantik;
use App\Models\User;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;

/**
 * Aturan perubahan status Romantik dan Metadata.
 *
 * Kolom Dinas dapat diubah oleh Dinas/Bappeda pemilik kegiatan dan oleh Diskominfo;
 * kolom Kominfo oleh Diskominfo; kolom BPS oleh Admin BPS. Selain Admin, perubahan
 * mengikuti urutan alur: status boleh mundur selama pihak berikutnya belum memproses,
 * dan setelah BPS menyetujui seluruh status terkunci. Admin BPS memegang kendali
 * penuh sehingga dapat mengubah kolom mana pun ke status apa pun kapan saja.
 */
class AlurStatus
{
    public const KOLOM = ['status_dinas', 'status_kominfo', 'status_bps'];

    /**
     * Status tujuan yang boleh dipilih pengguna dari status saat ini.
     *
     * @return array<int, string>
     */
    public static function tujuan(Model $record, string $kolom, ?User $user = null): array
    {
        $user ??= auth()->user();
        $sekarang = static::nilai($record)[array_search($kolom, self::KOLOM, true)];

        if ($user?->isAdmin()) {
            return array_values(array_diff(array_keys(static::semuaOpsi($record, $kolom)), [$sekarang]));
        }

        [$dinas, $kominfo, $bps] = static::nilai($record);

        if ($bps === 'disetujui') {
            return [];
        }

        $aturan = $record instanceof Metadata
            ? static::aturanMetadata($dinas, $kominfo, $bps)
            : static::aturanRomantik($dinas, $kominfo, $bps);

        return array_keys(array_filter($aturan[$kolom][$sekarang] ?? []));
    }

    public static function boleh(Model $record, string $kolom, ?string $baru, ?User $user = null): bool
    {
        return $baru !== null && in_array($baru, static::tujuan($record, $kolom, $user), true);
    }

    /**
     * Pilihan dropdown: status saat ini ditambah status tujuan yang boleh dipilih.
     *
     * @return array<string, string>
     */
    public static function opsi(Model $record, string $kolom, ?User $user = null): array
    {
        $sekarang = static::nilai($record)[array_search($kolom, self::KOLOM, true)];

        return array_intersect_key(
            static::semuaOpsi($record, $kolom),
            array_flip(array_merge([$sekarang], static::tujuan($record, $kolom, $user))),
        );
    }

    /**
     * Seluruh status yang ada di database untuk kolom tersebut.
     *
     * @return array<string, string>
     */
    public static function semuaOpsi(Model $record, string $kolom): array
    {
        return match ($kolom) {
            'status_dinas' => $record instanceof Metadata ? StatusDinas::metadataOptions() : StatusDinas::romantikOptions(),
            'status_kominfo' => $record instanceof Metadata ? StatusKominfo::metadataOptions() : StatusKominfo::romantikOptions(),
            'status_bps' => StatusBps::options(),
        };
    }

    /**
     * Apakah pengguna berwenang mengubah kolom status pada kegiatan ini.
     */
    public static function pemilikKolom(?User $user, Model $record, string $kolom): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $kegiatanSendiri = ($user->isDinas() || $user->isBappeda())
            && (int) $record->kegiatanStatistik?->id_dinas === (int) $user->id_dinas;

        return match ($kolom) {
            'status_dinas' => $user->isKominfo() || $kegiatanSendiri,
            'status_kominfo' => $user->isKominfo(),
            default => false,
        };
    }

    /**
     * Ubah status beserta efek lanjutannya. Mengembalikan false jika tidak diizinkan.
     */
    public static function terapkan(Model $record, string $kolom, ?string $baru, ?User $user): bool
    {
        if (! static::pemilikKolom($user, $record, $kolom) || ! static::boleh($record, $kolom, $baru, $user)) {
            return false;
        }

        $record->{$kolom} = $baru;

        // Romantik: BPS meminta perbaikan, berkas kembali ke Dinas.
        if ($record instanceof Romantik && $kolom === 'status_bps' && $baru === 'perlu_perbaikan') {
            $record->status_dinas = 'belum_diperbaiki';
        }

        $record->save();

        return true;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    protected static function nilai(Model $record): array
    {
        return array_map(
            fn ($kolom) => ($v = $record->getAttribute($kolom)) instanceof BackedEnum ? $v->value : (string) $v,
            self::KOLOM,
        );
    }

    /**
     * Romantik: Dinas mengajukan → Kominfo memeriksa dan menyetujui → BPS memeriksa.
     * Bila BPS meminta perbaikan, Dinas memperbaiki lalu langsung kembali ke BPS.
     */
    protected static function aturanRomantik(string $dinas, string $kominfo, string $bps): array
    {
        return [
            'status_dinas' => [
                'belum_diajukan' => ['sudah_diajukan' => true],
                'sudah_diajukan' => ['belum_diajukan' => $kominfo === 'belum_diperiksa'],
                'belum_diperbaiki' => ['sudah_diperbaiki' => $bps === 'perlu_perbaikan'],
                'sudah_diperbaiki' => ['belum_diperbaiki' => $bps === 'perlu_perbaikan'],
            ],
            'status_kominfo' => [
                'belum_diperiksa' => ['sedang_diperiksa' => $dinas === 'sudah_diajukan'],
                'sedang_diperiksa' => ['disetujui' => true, 'belum_diperiksa' => $bps === 'belum_diperiksa'],
                'disetujui' => ['sedang_diperiksa' => $bps === 'belum_diperiksa'],
            ],
            'status_bps' => [
                'belum_diperiksa' => ['sedang_diperiksa' => $kominfo === 'disetujui'],
                'sedang_diperiksa' => ['disetujui' => true, 'perlu_perbaikan' => true, 'belum_diperiksa' => $dinas === 'sudah_diajukan'],
                'perlu_perbaikan' => ['sedang_diperiksa' => $dinas === 'sudah_diperbaiki'],
            ],
        ];
    }

    /**
     * Metadata: Dinas menyusun → Kominfo menyetujui, menyiapkan (Draft), menyerahkan (Submit)
     * → BPS memeriksa. Bila BPS meminta perbaikan, Kominfo yang memperbaiki.
     */
    protected static function aturanMetadata(string $dinas, string $kominfo, string $bps): array
    {
        return [
            'status_dinas' => [
                'belum_menyusun' => ['sudah_menyusun' => true],
                'sudah_menyusun' => ['belum_menyusun' => $kominfo === 'belum_diajukan'],
            ],
            'status_kominfo' => [
                'belum_diajukan' => ['disetujui' => $dinas === 'sudah_menyusun'],
                'disetujui' => ['draft' => true, 'belum_diajukan' => $bps === 'belum_diperiksa'],
                'draft' => ['submit' => true, 'disetujui' => $bps === 'belum_diperiksa'],
                'submit' => ['draft' => $bps === 'belum_diperiksa', 'sudah_diperbaiki' => $bps === 'perlu_perbaikan'],
                'sudah_diperbaiki' => ['submit' => $bps === 'perlu_perbaikan'],
            ],
            'status_bps' => [
                'belum_diperiksa' => ['sedang_diperiksa' => in_array($kominfo, ['submit', 'sudah_diperbaiki'], true)],
                'sedang_diperiksa' => ['disetujui' => true, 'perlu_perbaikan' => true, 'belum_diperiksa' => $kominfo === 'submit'],
                'perlu_perbaikan' => ['sedang_diperiksa' => $kominfo === 'sudah_diperbaiki'],
            ],
        ];
    }
}
