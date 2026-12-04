<?php

namespace App\Support;

use App\Models\Dinas;
use App\Models\KegiatanStatistik;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Template Excel untuk fitur import. Dibuat saat diunduh supaya daftar OPD dan
 * data kegiatan selalu mengikuti isi database terbaru.
 */
class ImportTemplate
{
    protected const MAX_ROWS = 1000;

    protected const STATUS_ROMANTIK = [
        'status_dinas' => ['Belum Diajukan', 'Sudah Diajukan', 'Belum Diperbaiki', 'Sudah Diperbaiki'],
        'status_kominfo' => ['Belum Diperiksa', 'Sedang Diperiksa', 'Disetujui'],
        'status_bps' => ['Belum Diperiksa', 'Sedang Diperiksa', 'Perlu Perbaikan', 'Disetujui'],
    ];

    protected const STATUS_METADATA = [
        'status_dinas' => ['Belum Menyusun', 'Sudah Menyusun'],
        'status_kominfo' => ['Belum Diajukan', 'Disetujui', 'Draft', 'Submit', 'Sudah Diperbaiki'],
        'status_bps' => ['Belum Diperiksa', 'Sedang Diperiksa', 'Perlu Perbaikan', 'Disetujui'],
    ];

    /** Format sama dengan file "Identifikasi Kegiatan Statistik Sektoral OPD Bantul" dari BPS. */
    public static function kegiatan(): StreamedResponse
    {
        [$book, $sheet, $opdRange] = static::start('Identifikasi', [
            ['No', 6],
            ['K/L/Pemda', 26],
            ['Judul Kegiatan Statistik', 50],
            ['Periode Kegiatan', 16],
            ['Waktu Kegiatan Terakhir', 14],
            ['Unit Kerja Produsen Data', 45],
            ["Cara Pengumpulan Data\n1. Pendataan Lengkap/Sensus;\n2. Survei;\n3. Kompilasi Produk Administrasi;\n4. Cara lain sesuai perkembangan TI", 30],
            ['Data/Indikator Utama yang Dihasilkan', 40],
            ["Apakah Data pada Kolom H termasuk Data Prioritas?\n1. Ya\n2. Tidak", 22],
            ["Pemanfaatan Data pada Kolom H\n1. Khusus Internal Instansi\n2. Terbatas (Eksternal Instansi yang bisa akses hanya terbatas)\n3. Terbuka (untuk Publik)", 30],
        ]);

        static::listValidation($sheet, 'F', $opdRange, strict: false);
        static::listValidation($sheet, 'G', '"1,2,3,4"');
        static::listValidation($sheet, 'I', '"1,2"');
        static::listValidation($sheet, 'J', '"1,2,3"');

        static::guide($book, [
            'Template ini mengikuti format file Identifikasi Kegiatan Statistik Sektoral OPD Bantul dari BPS.',
            'Isi data mulai baris 2. Jangan mengubah urutan kolom dan jangan menggabungkan (merge) sel.',
            'Kolom yang dibaca sistem: C (Judul Kegiatan Statistik), F (Unit Kerja Produsen Data), dan G (Cara Pengumpulan Data).',
            'Unit Kerja dipilih dari dropdown agar namanya sesuai sheet "Referensi OPD". Nama OPD ditulis berbeda (misalnya "Bagian Hukum Sekretariat Daerah" atau "RSUD ...") tetap dikenali.',
            'Cara Pengumpulan: 1 = Pendataan Lengkap/Sensus, 2 = Survei, 3 = Kompilasi Produk Administrasi. Kode 4 belum didukung sistem dan akan dilaporkan sebagai baris yang dilewati.',
            'Tahun identifikasi diisi pada form Import di aplikasi, bukan di file ini.',
            'Mengimpor file yang sama dua kali tidak membuat data ganda; kegiatan dengan dinas, judul, dan tahun yang sama akan diperbarui.',
            'Romantik dan Metadata untuk setiap kegiatan dibuat otomatis setelah import.',
        ]);

        return static::download($book, 'template_identifikasi_kegiatan_statistik.xlsx');
    }

    /** Satu file per sesi pembinaan; daftar OPD sudah terisi, cukup ubah kolom Hadir. */
    public static function kehadiran(): StreamedResponse
    {
        [$book, $sheet, $opdRange] = static::start('Kehadiran', [
            ['Kode Instansi', 16],
            ['Nama OPD', 60],
            ['Hadir', 12],
        ]);

        $row = 2;
        foreach (static::opdList() as $dinas) {
            $sheet->setCellValueExplicit("A{$row}", (string) $dinas->instansi_code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("B{$row}", $dinas->nama);
            $sheet->setCellValue("C{$row}", 'Tidak');
            $row++;
        }
        static::listValidation($sheet, 'C', '"Ya,Tidak"');

        static::guide($book, [
            'Gunakan satu file untuk satu sesi pembinaan.',
            'Daftar OPD sudah terisi. Ubah kolom Hadir menjadi "Ya" untuk OPD yang hadir (bawaan: "Tidak").',
            'Unggah file ini pada kolom "Upload Absensi" di form Sesi Pembinaan, lalu klik Simpan.',
            'Mengunggah ulang file untuk sesi yang sama hanya memperbarui status hadir, tidak membuat data ganda.',
        ]);

        return static::download($book, 'template_kehadiran_pembinaan.xlsx');
    }

    public static function romantik(): StreamedResponse
    {
        return static::statusTemplate('romantik', 'Romantik', static::STATUS_ROMANTIK, false);
    }

    public static function metadata(): StreamedResponse
    {
        return static::statusTemplate('metadata', 'Metadata', static::STATUS_METADATA, true);
    }

    /**
     * Template pembaruan status, sudah terisi semua kegiatan pada tahun terbaru beserta statusnya saat ini.
     *
     * @param  array<string, array<int, string>>  $statuses
     */
    protected static function statusTemplate(string $relation, string $title, array $statuses, bool $withJenis): StreamedResponse
    {
        $headers = [['Kode Instansi', 16], ['Nama OPD', 45], ['Judul Kegiatan', 50], ['Tahun', 8]];
        if ($withJenis) {
            $headers[] = ['Jenis Metadata', 16];
        }
        $headers = array_merge($headers, [['Status Dinas', 20], ['Status Kominfo', 20], ['Status BPS', 20]]);

        [$book, $sheet] = static::start($title, $headers);

        $tahun = (int) (KegiatanStatistik::max('tahun') ?? date('Y'));
        $kegiatan = KegiatanStatistik::with(['dinas', 'romantik.metadata'])
            ->where('tahun', $tahun)
            ->get()
            ->sortBy(fn ($k) => [$k->dinas?->nama, $k->nama]);

        $row = 2;
        foreach ($kegiatan as $item) {
            $record = $relation === 'metadata' ? $item->romantik?->metadata : $item->romantik;
            $values = [(string) $item->dinas?->instansi_code, $item->dinas?->nama, $item->nama, $item->tahun];
            if ($withJenis) {
                $values[] = static::label($record?->jenis);
            }
            foreach (array_keys($statuses) as $column) {
                $values[] = static::label($record?->{$column});
            }
            $sheet->fromArray([$values], null, "A{$row}", true);
            $sheet->setCellValueExplicit("A{$row}", $values[0], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $row++;
        }

        $col = $withJenis ? 'F' : 'E';
        if ($withJenis) {
            static::listValidation($sheet, 'E', '"Kegiatan,Variabel,Indikator"');
        }
        foreach ($statuses as $options) {
            static::listValidation($sheet, $col, '"'.implode(',', $options).'"');
            $col++;
        }

        static::guide($book, [
            "File ini sudah berisi seluruh kegiatan tahun {$tahun} beserta status {$title} saat ini.",
            'Ubah hanya kolom status'.($withJenis ? ' dan Jenis Metadata' : '').' melalui dropdown. Jangan mengubah Kode Instansi, Nama OPD, Judul Kegiatan, dan Tahun.',
            'Kolom status yang dikosongkan tidak akan mengubah status yang sudah ada.',
            "{$title} dikenali berdasarkan Kode Instansi/Nama OPD + Judul Kegiatan + Tahun, jadi kegiatan harus sudah ada di sistem (import Identifikasi terlebih dahulu).",
            'Setelah import, aplikasi menampilkan jumlah baris yang berhasil dan daftar baris yang dilewati beserta alasannya.',
        ]);

        return static::download($book, "template_status_{$relation}.xlsx");
    }

    /**
     * @param  array<int, array{0: string, 1: int}>  $headers  judul kolom dan lebarnya
     * @return array{0: Spreadsheet, 1: Worksheet, 2: string}
     */
    protected static function start(string $title, array $headers): array
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle($title);
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        foreach ($headers as $i => [$label, $width]) {
            $col = chr(ord('A') + $i);
            $sheet->setCellValue("{$col}1", $label);
            $sheet->getColumnDimension($col)->setWidth($width);
        }
        $last = chr(ord('A') + count($headers) - 1);
        $sheet->getStyle("A1:{$last}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F3864']],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->freezePane('A2');

        $ref = $book->createSheet()->setTitle('Referensi OPD');
        $ref->fromArray([['Kode Instansi', 'Nama OPD']], null, 'A1');
        $r = 2;
        foreach (static::opdList() as $dinas) {
            $ref->setCellValueExplicit("A{$r}", (string) $dinas->instansi_code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $ref->setCellValue("B{$r}", $dinas->nama);
            $r++;
        }
        $ref->getStyle('A1:B1')->getFont()->setBold(true);
        $ref->getColumnDimension('A')->setWidth(16);
        $ref->getColumnDimension('B')->setWidth(70);

        $book->setActiveSheetIndex(0);

        return [$book, $sheet, "'Referensi OPD'!\$B\$2:\$B\$".max(2, $r - 1)];
    }

    protected static function listValidation(Worksheet $sheet, string $col, string $formula, bool $strict = true): void
    {
        $validation = $sheet->getCell("{$col}2")->getDataValidation();
        $validation->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle($strict ? DataValidation::STYLE_STOP : DataValidation::STYLE_WARNING)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage(true)
            ->setErrorTitle('Nilai tidak valid')
            ->setError($strict ? 'Pilih nilai dari daftar dropdown.' : 'Nama tidak ada di Referensi OPD. Tetap dipakai jika nama tersebut dapat dikenali sistem.')
            ->setFormula1($formula);
        $validation->setSqref("{$col}2:{$col}".static::MAX_ROWS);
    }

    /** @param  array<int, string>  $lines */
    protected static function guide(Spreadsheet $book, array $lines): void
    {
        $sheet = $book->createSheet(1)->setTitle('Petunjuk');
        $sheet->setCellValue('A1', 'Petunjuk Pengisian');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        foreach ($lines as $i => $line) {
            $sheet->setCellValue('A'.($i + 3), ($i + 1).'. '.$line);
        }
        $sheet->getColumnDimension('A')->setWidth(130);
        $sheet->getStyle('A3:A'.(count($lines) + 3))->getAlignment()->setWrapText(true);
    }

    protected static function opdList()
    {
        return Dinas::opd()->orderBy('nama')->get(['instansi_code', 'nama']);
    }

    protected static function label(?string $value): string
    {
        return $value ? Str::of($value)->replace('_', ' ')->title()->value() : '';
    }

    protected static function download(Spreadsheet $book, string $filename): StreamedResponse
    {
        return response()->streamDownload(
            fn () => (new Xlsx($book))->save('php://output'),
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}
