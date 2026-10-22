<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class KegiatanStatistik extends Model
{
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'kegiatan_statistik';

    protected $fillable = [
        'id_dinas',
        'nama',
        'jenis',
        'tahun',
    ];

    protected static function booted(): void
    {
        static::created(function (self $kegiatan): void {
            $kegiatan->romantik()->firstOrCreate(
                ['id_kegiatan' => $kegiatan->id],
                [
                    'tahun' => $kegiatan->tahun ?? (int) date('Y'),
                    'status_dinas' => 'belum_diajukan',
                    'status_kominfo' => 'sedang_diperiksa',
                    'status_bps' => 'sedang_diperiksa',
                ]
            );
        });
    }

    public function dinas(): BelongsTo
    {
        return $this->belongsTo(Dinas::class, 'id_dinas');
    }

    public function romantik(): HasOne
    {
        return $this->hasOne(Romantik::class, 'id_kegiatan');
    }

    public function monev(): HasOne
    {
        return $this->hasOne(Monev::class, 'id_kegiatan');
    }
}
