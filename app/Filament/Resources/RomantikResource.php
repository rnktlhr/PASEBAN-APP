<?php

namespace App\Filament\Resources;

use App\Enums\StatusBps;
use App\Enums\StatusDinas;
use App\Enums\StatusKominfo;
use App\Filament\Resources\RomantikResource\Pages;
use App\Models\Romantik;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RomantikResource extends Resource
{
    protected static ?string $model = Romantik::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-check';
    protected static ?string $pluralModelLabel = 'Romantik';
    protected static string | \UnitEnum | null $navigationGroup = 'Pemantauan';
    protected static ?string $navigationLabel = 'Romantik';
    protected static ?int $navigationSort = 2;
    protected static bool $isScopedToTenant = false;

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->isAdmin() || $user->isKominfo() || $user->isBappeda() || $user->isDinas());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->isAdmin() || $user->isKominfo()) {
            return true;
        }
        return $user->isDinas() && (int) $record->kegiatanStatistik?->id_dinas === (int) $user->id_dinas;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Schema $form): Schema
    {
        $user = auth()->user();
        return $form->components([
            Forms\Components\Select::make('id_kegiatan')
                ->label('Kegiatan Statistik')
                ->relationship(
                    name: 'kegiatanStatistik',
                    titleAttribute: 'nama',
                    modifyQueryUsing: fn (Builder $query, ?Model $record): Builder => $query->whereDoesntHave(
                        'romantik',
                        fn (Builder $q) => $record ? $q->whereKeyNot($record->getKey()) : $q
                    ),
                )
                ->unique(table: Romantik::class, column: 'id_kegiatan', ignoreRecord: true)
                ->validationMessages([
                    'unique' => 'Kegiatan statistik ini sudah memiliki data Romantik.',
                ])
                ->searchable()
                ->preload()
                ->required()
                ->disabled(fn () => ! $user?->isAdmin()),
            Forms\Components\TextInput::make('tahun')
                ->numeric()
                ->required()
                ->disabled(fn () => ! $user?->isAdmin()),
            Forms\Components\Select::make('status_dinas')
                ->options(StatusDinas::options())
                ->required()
                ->disabled(fn () => ! ($user?->isAdmin() || $user?->isDinas())),
            Forms\Components\Select::make('status_kominfo')
                ->options(StatusKominfo::romantikOptions())
                ->required()
                ->disabled(fn () => ! ($user?->isAdmin() || $user?->isKominfo())),
            Forms\Components\Select::make('status_bps')
                ->options(StatusBps::options())
                ->required()
                ->disabled(fn () => ! $user?->isAdmin()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('kegiatanStatistik.dinas.nama')
                    ->label('Dinas / OPD')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('kegiatanStatistik.nama')
                    ->label('Kegiatan')
                    ->limit(40)
                    ->wrap()
                    ->searchable(),
                Tables\Columns\TextColumn::make('tahun')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\SelectColumn::make('status_dinas')
                    ->options(StatusDinas::options())
                    ->disabled(fn (?Model $record) => ! (
                        auth()->user()?->isAdmin()
                        || (auth()->user()?->isDinas() && (int) $record?->kegiatanStatistik?->id_dinas === (int) auth()->user()?->id_dinas)
                    )),
                Tables\Columns\SelectColumn::make('status_kominfo')
                    ->options(StatusKominfo::romantikOptions())
                    ->disabled(fn () => ! (auth()->user()?->isAdmin() || auth()->user()?->isKominfo())),
                Tables\Columns\SelectColumn::make('status_bps')
                    ->options(StatusBps::options())
                    ->disabled(fn () => ! auth()->user()?->isAdmin()),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('id_dinas')
                    ->label('Dinas / OPD')
                    ->options(fn () => \App\Models\Dinas::orderBy('nama')->pluck('nama', 'id')->toArray())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('kegiatanStatistik', fn (Builder $q) => $q->where('id_dinas', $data['value']))
                        : $query)
                    ->searchable()
                    ->visible(fn (): bool => ! (auth()->user()?->isDinas() ?? false)),
                Tables\Filters\SelectFilter::make('status_bps')
                    ->options(StatusBps::options()),
            ])
            ->actions([
                \Filament\Actions\EditAction::make()
                    ->visible(fn (Model $record): bool => static::canEdit($record)),
                \Filament\Actions\DeleteAction::make()
                    ->visible(fn (Model $record): bool => static::canDelete($record)),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => static::canDeleteAny()),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('kegiatanStatistik.dinas');
        $user = auth()->user();
        if ($user?->isDinas() && $user->id_dinas) {
            $query->whereHas('kegiatanStatistik', fn ($q) => $q->where('id_dinas', $user->id_dinas));
        }
        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRomantik::route('/'),
            'edit' => Pages\EditRomantik::route('/{record}/edit'),
        ];
    }
}
