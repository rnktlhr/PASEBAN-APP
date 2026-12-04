@extends('layouts.app')

@section('title', setting('app_nama', 'PASEBAN'))
@section('meta_description', setting('app_deskripsi'))
@section('body_class', 'page-home')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ filemtime(public_path('css/home.css')) }}">
@endpush

@section('content')
    @include('partials.home-hero')

    {{-- Summary Cards --}}
    <section style="min-height: 100vh; display: flex; flex-direction: column; justify-content: center; padding: 60px 0;">
        <div class="container">
            <div class="scroll-reveal" style="margin-bottom: 40px;">
                <h2 class="judul-section">Ringkasan Kegiatan Statistik</h2>
                <p class="subjudul-section">Capaian kegiatan statistik sektoral lintas OPD tahun {{ $tahun }}.</p>
            </div>
            <div class="summary-cards-grid">
                @php
                    $cards = [
                        ['icon' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>', 'title' => 'Identifikasi Kegiatan Statistik', 'value' => $totalKegiatan, 'label' => 'kegiatan tahun ini', 'sub' => null, 'url' => route('public.kegiatan')],
                        ['icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><polyline points="9 15 11 17 15 13"/>', 'title' => 'Romantik', 'value' => $romantikDiajukan, 'label' => 'sudah diajukan', 'sub' => ['value' => $romantikBelum, 'label' => 'belum diajukan'], 'url' => route('public.romantik')],
                        ['icon' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>', 'title' => 'Metadata Kegiatan', 'value' => $metaKegiatanDone, 'label' => 'sudah menyusun', 'sub' => ['value' => $metaKegiatanTotal - $metaKegiatanDone, 'label' => 'belum menyusun'], 'url' => route('public.metadata')],
                        ['icon' => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>', 'title' => 'Metadata Variabel', 'value' => $metaVariabelDone, 'label' => 'sudah menyusun', 'sub' => ['value' => $metaVariabelTotal - $metaVariabelDone, 'label' => 'belum menyusun'], 'url' => route('public.metadata')],
                        ['icon' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>', 'title' => 'Metadata Indikator', 'value' => $metaIndikatorDone, 'label' => 'sudah menyusun', 'sub' => ['value' => $metaIndikatorTotal - $metaIndikatorDone, 'label' => 'belum menyusun'], 'url' => route('public.metadata')],
                        ['icon' => '<path d="M21.2 15c.7-1.2 1-2.5.7-3.9-.6-2-2.4-3.5-4.4-3.5h-1.2c-.7-3-3.2-5.2-6.2-5.6-3-.3-5.9 1.3-7.3 4-1.2 2.5-1 6.5.5 8.8m8.7-1.6V21"/><path d="M16 16l-4-4-4 4"/>', 'title' => 'Aliran Data Sedata Sebantul', 'value' => $aliranTayang, 'label' => 'sudah tayang', 'sub' => ['value' => $aliranBelum, 'label' => 'belum tayang'], 'url' => route('public.aliran_data')],
                    ];
                @endphp
                @foreach($cards as $index => $card)
                    <a href="{{ $card['url'] }}" class="kartu-ringkasan scroll-reveal" style="--delay: {{ $index * 80 }}ms;">
                        <div
                            style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                            <div class="kartu-ringkasan__ikon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $card['icon'] !!}</svg>
                            </div>
                            <svg class="kartu-ringkasan__panah" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </div>
                        <h3>{{ $card['title'] }}</h3>
                        <div style="display: flex; gap: 24px; align-items: flex-end; margin-top: 24px;">
                            <div>
                                <span class="kartu-ringkasan__nilai">{{ number_format($card['value'], 0, ',', '.') }}</span>
                                <span
                                    style="font-size: 14px; color: var(--muted); margin-left: 6px; font-weight: 500;">{{ $card['label'] }}</span>
                            </div>
                            @if($card['sub'])
                                <div style="padding-bottom: 4px;">
                                    <span class="angka"
                                        style="font-size: 18px; font-weight: 700; color: var(--muted);">{{ number_format($card['sub']['value'], 0, ',', '.') }}</span>
                                    <span
                                        style="font-size: 13px; color: var(--muted); margin-left: 4px;">{{ $card['sub']['label'] }}</span>
                                </div>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Visualisasi Data Section --}}
    <section style="min-height: 100vh; display: flex; flex-direction: column; justify-content: center; padding: 60px 0;">
        <div class="container">
            <div class="scroll-reveal" style="margin-bottom: 28px;">
                <h2 class="judul-section">Visualisasi Progress Pemantauan</h2>
                <p class="subjudul-section">Klik diagram untuk melihat rincian per dinas.</p>
            </div>
            <div class="scroll-reveal" style="--delay: 100ms;">
                @include('partials.dashboard-charts')
            </div>
        </div>
    </section>

    {{-- Monitoring & Evaluasi Section --}}
    <section
        style="padding: 60px 0; min-height: 100vh; display: flex; flex-direction: column; justify-content: center;">
        <div class="container scroll-reveal">
            <livewire:monev-calendar :tahun-awal="$tahun" />
        </div>
    </section>

    {{-- Pembinaan Section --}}
    <section style="padding: 80px 0;">
        <div class="container">
            <div
                style="background: var(--navy); border-radius: 12px; padding: 44px 48px; display: grid; grid-template-columns: 1.6fr 1fr; gap: 32px; align-items: center; position: relative; overflow: hidden;" class="cards-grid blok-pembinaan">

                <div style="position: relative; color: #fff;">
                    <h2 style="margin: 0; font-size: 38px; font-weight: 800; letter-spacing: -.8px; line-height: 1.15;">
                        Pembinaan Statistik Sektoral {{ setting('org_wilayah') }}</h2>
                    <p
                        style="margin: 14px 0 24px; font-size: 14.5px; line-height: 1.7; color: rgba(255,255,255,.78); max-width: 540px;">
                        Materi dan dokumentasi pembinaan kegiatan statistik sektoral — akses panduan teknis, regulasi, dan
                        modul pelatihan untuk seluruh OPD se-{{ setting('org_wilayah') }}.
                    </p>
                    <a href="{{ setting('pedoman_url') }}" target="_blank" rel="noopener noreferrer" class="w-full-mobile tombol-utama" style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 24px; border-radius: 6px; background: var(--orange); color: #fff; font-weight: 700; font-size: 14px; text-decoration: none;">
                        Masuk Modul Pembinaan <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                            <polyline points="15 3 21 3 21 9" />
                            <line x1="10" y1="14" x2="21" y2="3" />
                        </svg>
                    </a>
                </div>

                <div style="position: relative; display: flex; justify-content: center;">
                    <div
                        style="background: #fff; border-radius: 10px; width: 220px; padding: 18px; box-shadow: 0 12px 32px rgba(0,0,0,.25);">
                        <div
                            style="width: 40px; height: 40px; border-radius: 8px; background: var(--orange-50); color: var(--orange-600); display: grid; place-items: center; margin-bottom: 12px;">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </div>
                        <div
                            style="font-size: 12px; color: var(--muted); font-weight: 600;">
                            Tahun {{ $tahun }}</div>
                        <div
                            style="font-size: 14px; font-weight: 700; color: var(--navy); margin-top: 4px; line-height: 1.3;">
                            Tingkat Kehadiran Pembinaan</div>
                        <div
                            style="margin-top: 14px; height: 4px; background: #eef0f4; border-radius: 2px; overflow: hidden;">
                            <div style="width: {{ $pctKehadiran }}%; height: 100%; background: var(--orange);"></div>
                        </div>
                        <div class="angka"
                            style="font-size: 12px; color: var(--muted); margin-top: 6px;">
                            {{ $totalKehadiran }} dari {{ $maxKehadiran }} kehadiran OPD</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Kegiatan Pendampingan Section --}}
    <section style="min-height: 100vh; display: flex; flex-direction: column; justify-content: center; padding: 60px 0;">
        <div class="container">
            <div style="margin-bottom: 28px;">
                <h2 class="judul-section">Kegiatan Pendampingan</h2>
            </div>
            <style>
                .berita-slider::-webkit-scrollbar { display: none; }
            </style>
            @if($kegiatanPendampingan->isEmpty())
                <div style="padding: 48px 24px; text-align: center; color: var(--muted); background: var(--home-bg); border: 1px dashed var(--home-line); border-radius: 10px;">
                    Belum ada kegiatan pendampingan yang dipublikasikan.
                </div>
            @endif
            <div x-data="{
                    timer: null,
                    start() {
                        if (this.$refs.slider.children.length > 3) {
                            this.timer = setInterval(() => this.next(), 4000);
                        }
                    },
                    pause() { clearInterval(this.timer); },
                    resume() { 
                        clearInterval(this.timer);
                        this.start(); 
                    },
                    next() {
                        const el = this.$refs.slider;
                        if (!el) return;
                        if (el.scrollLeft + el.clientWidth >= el.scrollWidth - 10) {
                            el.scrollTo({ left: 0, behavior: 'smooth' });
                        } else {
                            el.scrollBy({ left: el.children[0].offsetWidth + 20, behavior: 'smooth' });
                        }
                    }
                }" 
                x-init="start()" 
                @mouseenter="pause()" 
                @mouseleave="resume()"
                style="position: relative; margin: 0 -10px;">
                
                <div x-ref="slider" class="berita-slider" style="display: flex; gap: 20px; overflow-x: auto; scroll-snap-type: x mandatory; padding: 10px; scrollbar-width: none; -ms-overflow-style: none;">
                    @foreach($kegiatanPendampingan as $berita)
                        <div style="flex: 0 0 calc(33.333% - 14px); min-width: 300px; scroll-snap-align: start; display: flex;">
                            <a href="{{ route('kegiatan-pendampingan.show', $berita) }}" class="kartu-pendampingan">
                                <div style="height: 180px; background: var(--navy-50); position: relative; overflow: hidden;">
                                    @if($berita->cover_url)
                                        <img src="{{ $berita->cover_url }}" alt="{{ $berita->judul }}" style="width: 100%; height: 100%; object-fit: cover;">
                                    @endif
                                    <div style="position: absolute; top: 14px; left: 14px; padding: 5px 10px; border-radius: 4px; background: var(--orange); color: #fff; font-size: 11px; font-weight: 700; letter-spacing: .3px; z-index: 10;">
                                        {{ ucfirst($berita->kategori) }}</div>
                                </div>
                                <div style="padding: 22px; flex: 1; display: flex; flex-direction: column;">
                                    <div style="font-size: 12.5px; color: var(--muted); margin-bottom: 10px;">
                                        {{ $berita->tanggal->translatedFormat('d F Y') }}</div>
                                    <h3
                                        style="margin: 0; font-size: 16.5px; line-height: 1.35; font-weight: 700; color: var(--navy); letter-spacing: -.2px;">
                                        {{ $berita->judul }}</h3>
                                    <p style="margin: 10px 0 16px; font-size: 13.5px; color: var(--muted); line-height: 1.55; flex: 1;">
                                        {{ Str::limit($berita->ringkasan, 150) }}</p>
                                    <div style="display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: var(--orange-600); margin-top: auto;">
                                        Lihat Detail
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
            <div style="margin-top: 36px; text-align: center;">
                <a href="{{ route('kegiatan-pendampingan.index') }}" class="btn-outline-orange">
                    Lihat Semua Kegiatan Pendampingan
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.0"></script>
@endpush
