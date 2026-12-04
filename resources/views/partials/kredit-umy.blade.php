{{-- Keterangan pengembang. $warna: 'terang' untuk latar gelap, 'gelap' untuk latar terang. --}}
@php $warna = $warna ?? 'gelap'; @endphp
<div class="pb-kredit pb-kredit--{{ $warna }}"
    style="display: flex; align-items: center; gap: 12px; font-size: 13px; line-height: 1.45;">
    <span style="display: inline-flex; flex-shrink: 0; background: #fff; border-radius: 8px; padding: 5px 7px;">
        <img src="{{ asset('images/logo-ti-umy.png') }}" alt="Logo Teknologi Informasi UMY"
            style="height: 34px; width: auto; display: block;">
    </span>
    <span>Dikembangkan oleh mahasiswa Teknologi Informasi<br>Universitas Muhammadiyah Yogyakarta</span>
</div>
@once
    <style>
        .pb-kredit--terang { color: rgba(255, 255, 255, .78); }
        .pb-kredit--gelap { color: #475569; }
        .dark .pb-kredit--gelap { color: #94a3b8; }
    </style>
@endonce
