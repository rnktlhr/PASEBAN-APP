<?php

namespace App\Models;

use App\Helpers\HtmlSanitizer;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class KegiatanPendampingan extends Model
{
    use LogsActivity;

    protected $table = 'kegiatan_pendampingan';

    protected $fillable = [
        'judul',
        'tanggal',
        'kategori',
        'gambar',
        'ringkasan',
        'narasi',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->isDirty('narasi') && $model->narasi !== null) {
                $model->narasi = HtmlSanitizer::clean($model->narasi);
            }
        });
    }

    /**
     * URL gambar utama (cover) yang konsisten di seluruh halaman:
     * memprioritaskan gambar cover yang di-upload pada kolom `gambar`,
     * lalu fallback ke gambar pertama di dalam `narasi` bila `gambar` kosong.
     */
    public function getCoverUrlAttribute(): ?string
    {
        if (filled($this->gambar)) {
            $path = str_replace('\\', '/', trim((string) $this->gambar));

            if (preg_match('#^https?://#i', $path)) {
                return $path;
            }

            $path = preg_replace('#^/?storage/#i', '', ltrim($path, '/'));

            return asset('storage/' . $path);
        }

        if (filled($this->narasi) && preg_match('/<img[^>]+src=[\'"](?P<src>[^\'"]+)[\'"]/i', (string) $this->narasi, $match)) {
            $candidate = trim($match['src'] ?? '');
            if ($candidate !== '') {
                if (preg_match('#^(https?://|/)#i', $candidate)) {
                    return $candidate;
                }

                $candidate = preg_replace('#^/?storage/#i', '', ltrim($candidate, '/'));

                return asset('storage/' . $candidate);
            }
        }

        return null;
    }

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }
}
