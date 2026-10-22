<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Romantik extends Model
{
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'romantik';

    protected $fillable = [
        'id_kegiatan',
        'tahun',
        'status_dinas',
        'status_kominfo',
        'status_bps',
    ];

    protected static function booted(): void
    {
        static::created(function (self $romantik): void {
            $romantik->metadata()->firstOrCreate(
                ['id_romantik' => $romantik->id],
                [
                    'jenis' => 'kegiatan',
                    'tahun' => $romantik->tahun ?? (int) date('Y'),
                    'status_dinas' => 'belum_menyusun',
                    'status_kominfo' => 'belum_diajukan',
                    'status_bps' => 'sedang_diperiksa',
                ]
            );
        });
    }

    public function kegiatanStatistik(): BelongsTo
    {
        return $this->belongsTo(KegiatanStatistik::class, 'id_kegiatan');
    }

    public function metadata(): HasOne
    {
        return $this->hasOne(Metadata::class, 'id_romantik');
    }
}
