{{-- Tata letak login dua kolom untuk panel Admin dan panel Dinas. --}}
<x-filament-panels::layout.base :livewire="$livewire ?? null">
    <div class="pl-wrap">
        <aside class="pl-kiri">
            <div class="pl-cahaya" aria-hidden="true"></div>

            <a href="{{ url('/') }}" class="pl-brand">
                @include('partials.brand-paseban', ['warna' => 'terang', 'tinggi' => 52])
            </a>

            <div class="pl-teks">
                <h1>Pantau pengajuan Romantik, Metadata, dan Monev kegiatan statistik dalam satu tempat.</h1>
                <p>
                    @if (filament()->getId() === 'admin')
                        Panel Admin {{ setting('org_nama', 'BPS Kabupaten Bantul') }}.
                    @else
                        Untuk Dinas/OPD, Diskominfo, dan Bappeda Kabupaten Bantul bersama {{ setting('org_nama', 'BPS Kabupaten Bantul') }}.
                    @endif
                </p>
            </div>
        </aside>

        <section class="pl-kanan">
            <div class="pl-atas">
                <a href="{{ url('/') }}">Kembali ke beranda</a>
            </div>

            <main class="pl-form">
                {{ $slot }}
            </main>

            <div class="pl-bawah">
                @include('partials.kredit-umy', ['warna' => 'gelap'])
            </div>
        </section>
    </div>

    <style>
        .pl-wrap { min-height: 100vh; display: grid; grid-template-columns: minmax(0, 46%) minmax(0, 1fr); }
        /* Warna utama halaman login mengikuti warna PASEBAN (biru navy), sama untuk semua panel */
        .pl-wrap {
            --primary-50: #eef4ff; --primary-100: #dbe7ff; --primary-200: #bcd2ff; --primary-300: #8fb3fb;
            --primary-400: #5b8df0; --primary-500: #2f66d6; --primary-600: #1a4bb0; --primary-700: #0f3a8c;
            --primary-800: #002B6A; --primary-900: #001d49; --primary-950: #00122e;
        }
        .pl-kiri {
            position: relative; overflow: hidden; color: #fff;
            background: linear-gradient(150deg, #002B6A 0%, #001d49 100%);
            padding: 48px 56px 96px; display: flex; flex-direction: column; justify-content: center; gap: 56px;
        }
        .pl-cahaya {
            position: absolute; inset: 0; pointer-events: none;
            background:
                radial-gradient(520px 380px at 85% 15%, rgba(140, 60, 255, .28), transparent 70%),
                radial-gradient(520px 420px at 10% 95%, rgba(0, 190, 255, .22), transparent 70%);
        }
        .pl-kiri > * { position: relative; }
        .pl-brand { display: inline-flex; text-decoration: none; }
        .pl-teks h1 { font-size: 34px; line-height: 1.25; font-weight: 700; letter-spacing: -.01em; max-width: 520px; margin: 0; }
        .pl-teks p { margin: 18px 0 0; font-size: 15px; line-height: 1.6; color: rgba(255, 255, 255, .78); max-width: 480px; }

        .pl-kanan { display: flex; flex-direction: column; padding: 32px 56px; }
        .pl-atas { text-align: right; font-size: 14px; }
        .pl-atas a { color: #475569; text-decoration: none; }
        .pl-atas a:hover { color: #002B6A; text-decoration: underline; }
        .dark .pl-atas a { color: #94a3b8; }
        .pl-form { flex: 1; display: flex; align-items: center; justify-content: center; padding: 32px 0; }
        .pl-form > * { width: 100%; max-width: 420px; }
        .pl-form .fi-simple-header { align-items: flex-start; text-align: left; }
        .pl-form .fi-simple-header-heading { font-size: 30px; }
        .pl-form .fi-simple-header-subheading { text-align: left; }
        .pl-form .fi-btn.fi-color-primary { background: #0f3a8c; color: #fff; }
        .pl-form .fi-btn.fi-color-primary:hover { background: #002B6A; }
        .pl-bawah { border-top: 1px solid rgba(148, 163, 184, .35); padding-top: 18px; max-width: 420px; width: 100%; margin: 0 auto; }

        @media (max-width: 900px) {
            .pl-wrap { grid-template-columns: 1fr; }
            .pl-kiri { padding: 28px 24px; gap: 0; }
            .pl-teks { display: none; }
            .pl-kanan { padding: 20px 24px 96px; }
            .pl-form { padding: 16px 0 28px; }
        }
    </style>
</x-filament-panels::layout.base>
