{{-- Hero Section --}}
@php
    // Foto gedung BPS diletakkan di public/images/hero-bps-bantul.jpg; tanpa foto, latar navy polos.
    $fotoHero = file_exists(public_path('images/hero-bps-bantul.jpg')) ? asset('images/hero-bps-bantul.jpg') : null;
@endphp
<section class="hero-beranda">
    @if($fotoHero)
        <div class="hero-beranda__foto" style="background-image: url('{{ $fotoHero }}');" aria-hidden="true"></div>
    @endif
    <div class="hero-beranda__lapis" aria-hidden="true"></div>

    <div class="container">
        <div class="hero-beranda__isi">
            <div class="hero-beranda__instansi anim-fade-up delay-1">{{ setting('org_nama') }}</div>

            <h1 class="anim-fade-up delay-2" style="min-height: 1.1em;"
                aria-label="Selamat Datang di {{ setting('app_nama', 'PASEBAN') }}"
                x-data="{ text1: '', text2: '', full1: 'Selamat Datang di ', full2: @js(setting('app_nama', 'PASEBAN')) }"
                x-init="
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { text1 = full1; text2 = full2; return; }
                    setTimeout(() => {
                        let typeLoop = () => {
                            let i = 0, j = 0;
                            text1 = ''; text2 = '';
                            let typeChar = () => {
                                if (i < full1.length) { text1 += full1.charAt(i++); setTimeout(typeChar, Math.random() * 50 + 30); }
                                else if (j < full2.length) { text2 += full2.charAt(j++); setTimeout(typeChar, Math.random() * 80 + 50); }
                                else {
                                    setTimeout(() => {
                                        let delChar = () => {
                                            if (text2.length > 0) { text2 = text2.slice(0, -1); setTimeout(delChar, 20); }
                                            else if (text1.length > 0) { text1 = text1.slice(0, -1); setTimeout(delChar, 20); }
                                            else { setTimeout(typeLoop, 800); }
                                        };
                                        delChar();
                                    }, 5000);
                                }
                            };
                            typeChar();
                        };
                        typeLoop();
                    }, 400);
                "><span x-text="text1"></span><span class="hero-beranda__gradasi" x-text="text2"></span></h1>

            <p class="hero-beranda__deskripsi anim-fade-up delay-3">
                <strong style="color: #fff; font-weight: 600;">{{ setting('app_kepanjangan') }}</strong>, platform
                terpadu {{ setting('org_nama') }} untuk pembinaan, pendampingan, dan monitoring kegiatan statistik sektoral
                di lingkungan Pemerintah {{ setting('org_wilayah') }}.
            </p>

            <div class="hero-beranda__statistik anim-fade-up delay-4">
                <div>
                    <div class="hero-beranda__angka">{{ number_format($totalDinas, 0, ',', '.') }}</div>
                    <div class="hero-beranda__label">OPD terdaftar</div>
                </div>
                <div>
                    <div class="hero-beranda__angka">{{ number_format($totalKegiatan, 0, ',', '.') }}</div>
                    <div class="hero-beranda__label">Kegiatan statistik {{ $tahun }}</div>
                </div>
                <div>
                    <div class="hero-beranda__angka">{{ $tingkatRespon }}%</div>
                    <div class="hero-beranda__label">Tingkat respon</div>
                </div>
            </div>
        </div>
    </div>
</section>
