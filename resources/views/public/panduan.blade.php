@extends('layouts.app')

@section('title', 'Panduan Penggunaan — Paseban')

@php
    $peran = [
        'publik' => [
            'label' => 'Pengunjung Umum',
            'ringkas' => 'Masyarakat dan instansi yang ingin melihat data tanpa masuk (login).',
            'masuk' => null,
            'langkah' => [
                ['Buka menu Pemantauan', 'Pilih <b>Identifikasi Kegiatan</b>, <b>Romantik</b>, <b>Metadata</b>, atau <b>Aliran Data</b> untuk melihat rekap seluruh dinas/OPD.'],
                ['Saring data', 'Gunakan pilihan tahun, kolom pencarian, dan filter dinas/OPD pada tabel.'],
                ['Unduh data', 'Tekan tombol unduh di atas tabel untuk menyimpan data dalam bentuk Excel atau PDF.'],
                ['Lihat jadwal kegiatan', 'Menu <b>Monitoring Evaluasi</b> menampilkan jadwal pelaksanaan kegiatan statistik dalam bentuk kalender.'],
                ['Lihat pembinaan', 'Menu <b>Pembinaan</b> berisi kegiatan pendampingan, rekap kehadiran pembinaan, dan materi yang dapat diunduh.'],
            ],
        ],
        'dinas' => [
            'label' => 'Dinas / OPD',
            'ringkas' => 'Produsen data yang mendaftarkan kegiatan statistik dan mengajukan Romantik serta Metadata.',
            'masuk' => '/dinas/login',
            'langkah' => [
                ['Masuk', 'Buka alamat <b>/dinas/login</b> lalu masuk dengan akun yang diberikan Admin BPS.'],
                ['Daftarkan kegiatan', 'Menu <b>Kegiatan Statistik</b> → tombol <b>Buat</b>. Isi data kegiatan OPD Anda. Data Romantik dan Metadata kegiatan itu dibuat otomatis.'],
                ['Ajukan Romantik', 'Menu <b>Romantik</b> → klik label <b>Status Dinas</b> (yang bertanda pensil) → pilih <b>Sudah Diajukan</b> → <b>Simpan</b>.'],
                ['Perbaiki bila diminta', 'Jika BPS meminta perbaikan, Status Dinas berubah menjadi <b>Belum Diperbaiki</b>. Perbaiki rancangan, lalu ubah menjadi <b>Sudah Diperbaiki</b>.'],
                ['Laporkan Metadata', 'Setelah metadata kegiatan selesai disusun, buka menu <b>Metadata</b> → klik <b>Status Dinas</b> → pilih <b>Sudah Menyusun</b>.'],
                ['Pantau perkembangan', 'Lihat Status Kominfo dan Status BPS di tabel. Anda hanya melihat dan mengubah data milik OPD Anda.'],
            ],
        ],
        'bappeda' => [
            'label' => 'Bappeda',
            'ringkas' => 'OPD perencana yang memantau seluruh data dan mengelola kegiatan statistiknya sendiri.',
            'masuk' => '/dinas/login',
            'langkah' => [
                ['Masuk', 'Buka alamat <b>/dinas/login</b> lalu masuk dengan akun Bappeda.'],
                ['Pantau dari dasbor', 'Dasbor menampilkan <b>Rekap Pemantauan Seluruh OPD</b>: Kegiatan Statistik, Romantik, Metadata, Aliran Data, dan Monev. Tekan <b>Lihat data</b> untuk membuka tabel lengkap.'],
                ['Kelola kegiatan Bappeda', 'Di menu Kegiatan Statistik, Romantik, dan Metadata, tab <b>Kegiatan Bappeda</b> berisi kegiatan milik Bappeda. Tambah kegiatan dan ubah Status Dinas seperti langkah Dinas / OPD.'],
                ['Lihat data seluruh OPD', 'Tab <b>Semua OPD</b> menampilkan data seluruh dinas/OPD. Data OPD lain hanya dapat dilihat.'],
                ['Lihat Monev', 'Menu <b>Monitoring &amp; Evaluasi</b> dapat dilihat, tetapi tidak dapat diubah.'],
            ],
        ],
        'kominfo' => [
            'label' => 'Diskominfo',
            'ringkas' => 'Memeriksa Romantik, menyiapkan Metadata, dan mengelola jadwal Monev.',
            'masuk' => '/dinas/login',
            'langkah' => [
                ['Masuk', 'Buka alamat <b>/dinas/login</b> lalu masuk dengan akun Diskominfo.'],
                ['Kelola kegiatan', 'Menu <b>Kegiatan Statistik</b>: tambah dan ubah kegiatan seluruh OPD. Gunakan pencarian atau <b>Filter Dinas / OPD</b> untuk mencari data.'],
                ['Periksa Romantik', 'Setelah OPD mengajukan, klik <b>Status Kominfo</b> → <b>Sedang Diperiksa</b>, lalu <b>Disetujui</b>. Bila OPD belum mengajukan, Anda dapat mengubah Status Dinas menjadi <b>Sudah Diajukan</b> atas nama OPD.'],
                ['Siapkan Metadata', 'Setelah OPD <b>Sudah Menyusun</b>, ubah Status Kominfo berurutan: <b>Disetujui</b> → <b>Draft</b> → <b>Submit</b>. Bila BPS meminta perbaikan, perbaiki lalu ubah menjadi <b>Sudah Diperbaiki</b>.'],
                ['Kelola Monev', 'Menu <b>Monitoring &amp; Evaluasi</b>: tambah dan ubah jadwal pelaksanaan kegiatan.'],
            ],
        ],
        'admin' => [
            'label' => 'Admin BPS',
            'ringkas' => 'Pembina statistik sektoral yang memeriksa akhir dan mengelola seluruh sistem.',
            'masuk' => '/admin/login',
            'langkah' => [
                ['Masuk', 'Buka alamat <b>/admin/login</b> lalu masuk dengan akun Admin BPS.'],
                ['Periksa Romantik dan Metadata', 'Klik <b>Status BPS</b> → <b>Sedang Diperiksa</b>, lalu <b>Disetujui</b> atau <b>Perlu Perbaikan</b>. Admin dapat mengubah semua kolom status kapan saja, termasuk setelah disetujui.'],
                ['Kelola data master', 'Menu <b>Pengguna</b> dan <b>Dinas / OPD</b> untuk akun dan daftar instansi. Data kegiatan dapat diimpor dari Excel.'],
                ['Kelola pembinaan', 'Menu <b>Sesi Pembinaan</b>, <b>Pustaka Materi</b>, dan <b>Kegiatan Pendampingan</b> untuk konten yang tampil di halaman publik.'],
                ['Pengaturan sistem', 'Menu <b>Aliran Data</b>, <b>Pengaturan Sistem</b>, dan log aktivitas. Hanya Admin yang dapat menghapus data.'],
            ],
        ],
    ];

    $alur = [
        'Romantik' => [
            ['Dinas / OPD', 'Sudah Diajukan'],
            ['Diskominfo', 'Sedang Diperiksa → Disetujui'],
            ['BPS', 'Sedang Diperiksa → Disetujui'],
        ],
        'Metadata' => [
            ['Dinas / OPD', 'Sudah Menyusun'],
            ['Diskominfo', 'Disetujui → Draft → Submit'],
            ['BPS', 'Sedang Diperiksa → Disetujui'],
        ],
    ];
    $perbaikan = [
        'Romantik' => 'Bila BPS memilih <b>Perlu Perbaikan</b>, Status Dinas menjadi <b>Belum Diperbaiki</b>. Setelah OPD mengubahnya menjadi <b>Sudah Diperbaiki</b>, BPS memeriksa kembali.',
        'Metadata' => 'Bila BPS memilih <b>Perlu Perbaikan</b>, Diskominfo memperbaiki lalu mengubah Status Kominfo menjadi <b>Sudah Diperbaiki</b>, kemudian BPS memeriksa kembali.',
    ];

    $faq = [
        ['Bagaimana cara mendapatkan akun?', 'Akun Dinas / OPD, Bappeda, dan Diskominfo dibuatkan oleh Admin BPS. Hubungi Admin BPS bila belum memiliki akun.'],
        ['Saya lupa kata sandi. Apa yang harus dilakukan?', 'Hubungi Admin BPS untuk mengatur ulang kata sandi akun Anda.'],
        ['Mengapa label status tidak bisa diklik?', 'Label status hanya bisa diklik (bertanda pensil) jika kolom itu wewenang Anda dan sudah tiba gilirannya menurut alur. Contohnya, Diskominfo baru bisa memeriksa setelah OPD mengajukan. Setelah BPS menyetujui, data terkunci untuk semua pihak kecuali Admin BPS.'],
        ['Mengapa pilihan status yang muncul hanya sedikit?', 'Pilihan mengikuti urutan alur, sehingga status tidak bisa melompati tahap. Misalnya, Diskominfo harus memilih Sedang Diperiksa sebelum Disetujui.'],
        ['Apakah pengajuan yang salah bisa dibatalkan?', 'Bisa, selama pihak berikutnya belum mulai memproses. Contohnya, OPD dapat mengembalikan Romantik ke Belum Diajukan selama Diskominfo belum mulai memeriksa.'],
        ['Mengapa saya tidak bisa menghapus data?', 'Penghapusan data hanya dapat dilakukan Admin BPS agar riwayat data tetap terjaga. Hubungi Admin BPS bila ada data yang perlu dihapus.'],
        ['Apa arti "Sudah Diajukan" di halaman Romantik publik?', 'Jumlah kegiatan yang Romantiknya sudah diajukan OPD, termasuk yang sedang dalam perbaikan.'],
        ['Apakah satu kegiatan bisa memiliki beberapa metadata?', 'Tidak. Satu kegiatan statistik memiliki satu metadata, dengan jenis kegiatan, variabel, atau indikator.'],
        ['Dari mana data Aliran Data berasal?', 'Data Aliran Data diambil dari portal Sedata Sebantul dan diperbarui oleh Admin BPS.'],
        ['Apakah data di halaman publik sama dengan di panel?', 'Ya. Halaman publik menampilkan data yang sama dengan panel, sehingga perubahan status langsung terlihat.'],
    ];

    $diminta = request()->query('peran');
    $aktif = is_string($diminta) && array_key_exists($diminta, $peran) ? $diminta : 'publik';
@endphp

@section('content')
    <div class="container" style="padding: 40px 32px 64px;">
        <div style="margin-bottom: 28px;">
            <h1 style="font-size: 28px; font-weight: 800; color: var(--navy); margin: 0 0 8px;">Panduan Penggunaan</h1>
            <p style="color: var(--muted); font-size: 15px; margin: 0; max-width: 720px;">
                Langkah penggunaan {{ setting('app_nama', 'PASEBAN') }} untuk setiap peran, alur status Romantik dan
                Metadata, serta jawaban atas pertanyaan yang sering diajukan.
            </p>
        </div>

        {{-- Langkah per peran --}}
        <section x-data="{ peran: @js($aktif) }" aria-labelledby="judul-langkah" style="margin-bottom: 40px;">
            <h2 id="judul-langkah" style="font-size: 20px; font-weight: 800; color: var(--navy); margin: 0 0 14px;">Langkah per Peran</h2>

            <div role="tablist" aria-label="Pilih peran" class="panduan-tabs">
                @foreach ($peran as $kunci => $p)
                    <button type="button" role="tab" id="tab-{{ $kunci }}" aria-controls="panel-{{ $kunci }}"
                        :aria-selected="peran === '{{ $kunci }}'" :tabindex="peran === '{{ $kunci }}' ? 0 : -1"
                        @click="peran = '{{ $kunci }}'" class="panduan-tab" :class="{ 'aktif': peran === '{{ $kunci }}' }">
                        {{ $p['label'] }}
                    </button>
                @endforeach
            </div>

            @foreach ($peran as $kunci => $p)
                <div role="tabpanel" id="panel-{{ $kunci }}" aria-labelledby="tab-{{ $kunci }}"
                    x-show="peran === '{{ $kunci }}'" @if ($kunci !== $aktif) x-cloak @endif class="panduan-kartu">
                    <div style="display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; align-items: flex-start; margin-bottom: 18px;">
                        <div>
                            <div style="font-size: 18px; font-weight: 800; color: var(--navy);">{{ $p['label'] }}</div>
                            <div style="font-size: 14px; color: var(--muted); margin-top: 4px;">{{ $p['ringkas'] }}</div>
                        </div>
                        @if ($p['masuk'])
                            <a href="{{ url($p['masuk']) }}" class="panduan-tombol">Masuk sebagai {{ $p['label'] }} →</a>
                        @endif
                    </div>
                    <ol class="panduan-langkah">
                        @foreach ($p['langkah'] as $i => [$judul, $isi])
                            <li>
                                <span class="panduan-nomor" aria-hidden="true">{{ $i + 1 }}</span>
                                <div>
                                    <div style="font-weight: 700; color: var(--ink);">{{ $judul }}</div>
                                    <div style="font-size: 14px; color: var(--muted); margin-top: 2px; line-height: 1.6;">{!! $isi !!}</div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </section>

        {{-- Alur status --}}
        <section aria-labelledby="judul-alur" style="margin-bottom: 40px;">
            <h2 id="judul-alur" style="font-size: 20px; font-weight: 800; color: var(--navy); margin: 0 0 6px;">Alur Status</h2>
            <p style="color: var(--muted); font-size: 14px; margin: 0 0 14px;">Status diubah berurutan. Setiap pihak hanya dapat mengubah kolomnya sendiri setelah tahap sebelumnya selesai.</p>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px;">
                @foreach ($alur as $nama => $tahap)
                    <div class="panduan-kartu" style="margin: 0;">
                        <div style="font-size: 16px; font-weight: 800; color: var(--navy); margin-bottom: 14px;">{{ $nama }}</div>
                        <ol class="panduan-alur">
                            @foreach ($tahap as [$pihak, $status])
                                <li>
                                    <span style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--orange);">{{ $pihak }}</span>
                                    <span style="font-weight: 600; color: var(--ink);">{{ $status }}</span>
                                </li>
                            @endforeach
                        </ol>
                        <p style="margin: 14px 0 0; font-size: 13.5px; color: var(--muted); line-height: 1.6;">{!! $perbaikan[$nama] !!}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- FAQ --}}
        <section aria-labelledby="judul-faq">
            <h2 id="judul-faq" style="font-size: 20px; font-weight: 800; color: var(--navy); margin: 0 0 14px;">Pertanyaan yang Sering Diajukan</h2>
            <div class="panduan-kartu" style="padding: 4px 20px;">
                @foreach ($faq as [$tanya, $jawab])
                    <details class="panduan-faq">
                        <summary>{{ $tanya }}</summary>
                        <p>{{ $jawab }}</p>
                    </details>
                @endforeach
            </div>
            <p style="margin: 16px 0 0; font-size: 14px; color: var(--muted);">
                Pertanyaan lain dapat disampaikan ke {{ setting('org_nama') }}
                @if (setting('org_email'))
                    melalui <a href="mailto:{{ setting('org_email') }}" style="color: var(--navy); font-weight: 600;">{{ setting('org_email') }}</a>
                @endif
            </p>
        </section>
    </div>
@endsection

@push('styles')
    <style>
        [x-cloak] { display: none !important; }
        .panduan-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
        .panduan-tab {
            padding: 9px 16px; border-radius: 999px; border: 1px solid var(--line); background: #fff;
            font: inherit; font-size: 14px; font-weight: 600; color: var(--ink); cursor: pointer;
        }
        .panduan-tab:hover { border-color: var(--navy); }
        .panduan-tab.aktif { background: var(--navy); border-color: var(--navy); color: #fff; }
        .panduan-tab:focus-visible, .panduan-tombol:focus-visible, .panduan-faq summary:focus-visible {
            outline: 3px solid var(--orange); outline-offset: 2px;
        }
        .panduan-kartu {
            background: #fff; border: 1px solid var(--line); border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);
        }
        .panduan-tombol {
            display: inline-block; padding: 9px 16px; border-radius: 8px; background: var(--orange); color: #fff;
            font-size: 14px; font-weight: 700; text-decoration: none; white-space: nowrap;
        }
        .panduan-langkah { list-style: none; margin: 0; padding: 0; display: grid; gap: 16px; }
        .panduan-langkah li { display: flex; gap: 14px; align-items: flex-start; }
        .panduan-nomor {
            flex-shrink: 0; width: 28px; height: 28px; border-radius: 50%; background: #e8eef7; color: var(--navy);
            display: grid; place-items: center; font-weight: 800; font-size: 13px;
        }
        .panduan-alur { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; counter-reset: alur; }
        .panduan-alur li {
            display: flex; flex-direction: column; gap: 2px; padding: 10px 14px; border-left: 3px solid var(--navy);
            background: #f8f9fb; border-radius: 0 8px 8px 0;
        }
        .panduan-faq { border-bottom: 1px solid var(--line); }
        .panduan-faq:last-child { border-bottom: 0; }
        .panduan-faq summary {
            padding: 16px 0; font-weight: 700; color: var(--ink); cursor: pointer; list-style: none;
            display: flex; justify-content: space-between; gap: 12px;
        }
        .panduan-faq summary::-webkit-details-marker { display: none; }
        .panduan-faq summary::after { content: '+'; font-size: 20px; line-height: 1; color: var(--navy); }
        .panduan-faq[open] summary::after { content: '−'; }
        .panduan-faq p { margin: 0 0 16px; font-size: 14px; color: var(--muted); line-height: 1.65; }
        @media (max-width: 640px) {
            .panduan-kartu { padding: 18px; }
            .panduan-tombol { white-space: normal; }
        }
    </style>
@endpush
