{{--
    Logo + nama PASEBAN + kepanjangannya.
    $warna  : 'terang' untuk latar gelap (navbar publik, login), 'gelap' untuk latar terang (panel)
    $tinggi : tinggi logo dalam px
--}}
@php
    $warna = $warna ?? 'gelap';
    $tinggi = (int) ($tinggi ?? 36);

    // Kepanjangan dipecah jadi dua baris yang panjangnya seimbang, seperti logo resmi.
    $kata = preg_split('/\s+/', trim((string) setting('app_kepanjangan', ''))) ?: [];
    $barisSub = [implode(' ', $kata)];
    if (count($kata) > 2) {
        $terbaik = null;
        for ($i = 1; $i < count($kata); $i++) {
            $a = implode(' ', array_slice($kata, 0, $i));
            $b = implode(' ', array_slice($kata, $i));
            $selisih = max(mb_strlen($a), mb_strlen($b));
            if ($terbaik === null || $selisih < $terbaik[0]) {
                $terbaik = [$selisih, [$a, $b]];
            }
        }
        $barisSub = $terbaik[1];
    }
@endphp
<span class="pb-brand pb-brand--{{ $warna }}"
    style="display: inline-flex; align-items: center; gap: {{ (int) round($tinggi * 0.32) }}px; line-height: 1; text-decoration: none;">
    <img src="{{ asset('images/logo-paseban.png') }}" alt="Logo {{ setting('app_nama', 'PASEBAN') }}"
        style="height: {{ $tinggi }}px; width: auto; display: block; flex-shrink: 0;">
    <span style="display: flex; flex-direction: column; gap: {{ max(2, (int) round($tinggi * 0.09)) }}px; min-width: 0;">
        <span class="pb-brand-nama"
            style="font-weight: 800; font-size: {{ (int) round($tinggi * 0.6) }}px; letter-spacing: .08em;">{{ setting('app_nama', 'PASEBAN') }}</span>
        @if (filled(setting('app_kepanjangan')))
            <span class="pb-brand-sub"
                style="font-weight: 600; font-size: {{ max(8, (int) round($tinggi * 0.22)) }}px; letter-spacing: .06em; text-transform: uppercase; white-space: nowrap; line-height: 1.25;">{{ $barisSub[0] }}@if (isset($barisSub[1]))<br>{{ $barisSub[1] }}@endif</span>
        @endif
    </span>
</span>
@once
    <style>
        .pb-brand--terang .pb-brand-nama {
            background: linear-gradient(90deg, #6FDBFA 0%, #4FA8FF 55%, #6C7BFF 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .pb-brand--terang .pb-brand-sub { color: rgba(255, 255, 255, .85); }
        .pb-brand--terang { filter: drop-shadow(0 1px 3px rgba(0, 15, 40, .55)); }
        .pb-brand--gelap .pb-brand-nama { color: #002B6A; }
        .pb-brand--gelap .pb-brand-sub { color: #475569; }
        .dark .pb-brand--gelap .pb-brand-nama { color: #fff; }
        .dark .pb-brand--gelap .pb-brand-sub { color: #94a3b8; }
    </style>
@endonce
