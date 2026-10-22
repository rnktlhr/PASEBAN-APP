<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class MateriPembinaan extends Model
{
    use LogsActivity;

    protected $table = 'materi_pembinaan';

    protected $fillable = [
        'judul',
        'tanggal',
        'file_path',
        'link_url',
        'ukuran_file',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $materi): void {
            if (blank($materi->ukuran_file) && filled($materi->file_path) && Storage::disk('public')->exists($materi->file_path)) {
                $bytes = Storage::disk('public')->size($materi->file_path);
                if ($bytes >= 1048576) {
                    $materi->ukuran_file = number_format($bytes / 1048576, 1) . ' MB';
                } elseif ($bytes >= 1024) {
                    $materi->ukuran_file = number_format($bytes / 1024, 0) . ' KB';
                } else {
                    $materi->ukuran_file = $bytes . ' B';
                }
            }
        });
    }

    public function getJenisAttribute(): string
    {
        if (filled($this->file_path)) {
            $ext = strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION));

            return match ($ext) {
                'mp4', 'webm', 'mov', 'avi' => 'VIDEO',
                'doc', 'docx' => 'DOCX',
                'ppt', 'pptx' => 'PPTX',
                default => 'PDF',
            };
        }

        if (filled($this->link_url)) {
            return 'VIDEO';
        }

        return 'PDF';
    }

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }
}
