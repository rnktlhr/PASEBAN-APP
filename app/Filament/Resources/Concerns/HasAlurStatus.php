<?php

namespace App\Filament\Resources\Concerns;

use App\Enums\StatusBps;
use App\Enums\StatusDinas;
use App\Enums\StatusKominfo;
use App\Support\AlurStatus;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Kolom status Romantik/Metadata di tabel. Label status yang boleh diubah pengguna
 * dapat diklik dan membuka pop-up konfirmasi. Semua perubahan melewati AlurStatus.
 */
trait HasAlurStatus
{
    private const LABEL_KOLOM = [
        'status_dinas' => 'Status Dinas',
        'status_kominfo' => 'Status Kominfo',
        'status_bps' => 'Status BPS',
    ];

    protected static function kolomStatus(string $kolom): TextColumn
    {
        $bisa = fn (Model $record): bool => static::dapatMengubahKolom($record, $kolom);

        return TextColumn::make($kolom)
            ->label(self::LABEL_KOLOM[$kolom])
            ->badge()
            ->formatStateUsing(fn ($state) => static::labelStatus($kolom, static::nilaiString($state)))
            ->color(fn ($state) => static::enumStatus($kolom, $state)?->color() ?? 'gray')
            // Penanda bahwa label dapat diklik: ikon pensil dan keterangan saat kursor diarahkan.
            ->icon(fn (Model $record): ?string => $bisa($record) ? 'heroicon-m-pencil-square' : null)
            ->iconPosition(IconPosition::After)
            ->tooltip(fn (Model $record): ?string => $bisa($record) ? 'Klik untuk mengubah status' : null)
            ->disabledClick(fn (Model $record): bool => ! $bisa($record))
            ->action(static::aksiUbahKolom($kolom));
    }

    /**
     * Pop-up untuk satu kolom status: status saat ini dan pilihan status berikutnya.
     */
    protected static function aksiUbahKolom(string $kolom): Action
    {
        $label = self::LABEL_KOLOM[$kolom];

        return Action::make('ubah_' . $kolom)
            ->visible(fn (?Model $record): bool => $record !== null && static::dapatMengubahKolom($record, $kolom))
            ->modalHeading('Ubah ' . $label)
            ->modalDescription(fn (Model $record): string => $record->kegiatanStatistik?->nama ?? '')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(fn (Model $record): array => ['status' => static::nilaiStatus($record)[$kolom]])
            ->form(fn (Model $record): array => [
                Forms\Components\Placeholder::make('saat_ini')
                    ->label($label . ' saat ini')
                    ->content(static::labelStatus($kolom, static::nilaiStatus($record)[$kolom])),
                Forms\Components\Select::make('status')
                    ->label('Ubah menjadi')
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->required()
                    ->options(AlurStatus::opsi($record, $kolom, auth()->user())),
            ])
            ->action(fn (Model $record, array $data) => static::simpanUbahStatus($record, [$kolom => $data['status']]));
    }

    public static function dapatMengubahKolom(Model $record, string $kolom): bool
    {
        $user = auth()->user();

        return AlurStatus::pemilikKolom($user, $record, $kolom)
            && AlurStatus::tujuan($record, $kolom, $user) !== [];
    }

    /**
     * Menerapkan perubahan status berurutan (Dinas, Kominfo, BPS). Jika satu ditolak,
     * semuanya dibatalkan.
     *
     * @param  array<string, string>  $data
     */
    protected static function simpanUbahStatus(Model $record, array $data): void
    {
        $user = auth()->user();
        $lama = static::nilaiStatus($record);
        $diubah = array_filter(AlurStatus::KOLOM, fn ($kolom) => filled($data[$kolom] ?? null) && $data[$kolom] !== $lama[$kolom]);

        if ($diubah === []) {
            Notification::make()->title('Tidak ada status yang diubah')->info()->send();

            return;
        }

        try {
            DB::transaction(function () use ($record, $data, $diubah, $user) {
                foreach ($diubah as $kolom) {
                    if (! AlurStatus::terapkan($record, $kolom, $data[$kolom], $user)) {
                        throw new \RuntimeException('Perubahan status ditolak.');
                    }
                }
            });
        } catch (\RuntimeException) {
            $record->refresh();
            Notification::make()
                ->title('Status tidak dapat diubah')
                ->body('Perubahan ini tidak sesuai urutan alur atau bukan kewenangan Anda.')
                ->danger()
                ->send();

            return;
        }

        $baru = static::nilaiStatus($record->refresh());
        $rincian = [];
        foreach (AlurStatus::KOLOM as $kolom) {
            if ($baru[$kolom] !== $lama[$kolom]) {
                $rincian[] = self::LABEL_KOLOM[$kolom] . ': ' . static::labelStatus($kolom, $lama[$kolom]) . ' → ' . static::labelStatus($kolom, $baru[$kolom]);
            }
        }

        Notification::make()
            ->title('Status berhasil diubah')
            ->body(implode("\n", $rincian))
            ->success()
            ->send();
    }

    /**
     * @return array<string, string>
     */
    protected static function nilaiStatus(Model $record): array
    {
        $nilai = [];
        foreach (AlurStatus::KOLOM as $kolom) {
            $nilai[$kolom] = static::nilaiString($record->getAttribute($kolom));
        }

        return $nilai;
    }

    private static function nilaiString($v): string
    {
        return $v instanceof \BackedEnum ? (string) $v->value : (string) $v;
    }

    protected static function enumStatus(string $kolom, $state): StatusDinas|StatusKominfo|StatusBps|null
    {
        if ($state instanceof \BackedEnum) {
            return $state;
        }

        return match ($kolom) {
            'status_dinas' => StatusDinas::tryFrom((string) $state),
            'status_kominfo' => StatusKominfo::tryFrom((string) $state),
            'status_bps' => StatusBps::tryFrom((string) $state),
        };
    }

    protected static function labelStatus(string $kolom, ?string $nilai): string
    {
        return static::enumStatus($kolom, $nilai)?->label() ?? (string) $nilai;
    }
}
