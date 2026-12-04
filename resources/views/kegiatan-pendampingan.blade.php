@extends('layouts.app')

@section('content')
<section style="background: linear-gradient(135deg, var(--navy) 0%, var(--navy-900) 60%, #021a3d 100%); color: #fff; padding: 60px 0 40px; position: relative; overflow: hidden;">
    <div class="container" style="position: relative; z-index: 10;">
        <a href="{{ route('home') }}" style="display: inline-flex; align-items: center; gap: 6px; color: rgba(255,255,255,.7); text-decoration: none; font-size: 14px; margin-bottom: 20px; transition: .2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.7)'">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Kembali ke Beranda
        </a>
        <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; flex-wrap: wrap;">
            <div>
                <h1 style="margin: 0 0 10px; font-size: 32px; font-weight: 800; letter-spacing: -.5px;">Semua Kegiatan Pendampingan</h1>
                <p style="margin: 0; color: rgba(255,255,255,.7); font-size: 15px; max-width: 600px;">Arsip seluruh kegiatan pendampingan, pembinaan, dan sesi pendampingan statistik sektoral.</p>
            </div>
            <form method="GET" action="{{ route('kegiatan-pendampingan.index') }}" style="display: flex; align-items: center; gap: 10px;">
                <label for="filter-tahun" style="font-size: 13.5px; font-weight: 600; color: rgba(255,255,255,.85);">Tahun:</label>
                <select id="filter-tahun" name="tahun" onchange="this.form.submit()" class="styled-select" style="padding: 10px 36px 10px 14px; border: 1px solid rgba(255,255,255,.25); border-radius: 8px; font-size: 13.5px; font-weight: 600; color: var(--navy); background-color: #fff; cursor: pointer; outline: none; min-width: 140px;">
                    <option value="">Semua Tahun</option>
                    @foreach($availableYears ?? [date('Y')] as $y)
                        <option value="{{ $y }}" @selected((int) ($tahun ?? 0) === (int) $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>
</section>

<section style="padding: 60px 0; background: var(--bg); min-height: 50vh;">
    <div class="container">
        @if($kegiatanPendampingan->isEmpty())
            <div style="background: #fff; border: 1px solid var(--line); border-radius: 16px; padding: 48px 24px; text-align: center; color: var(--muted); box-shadow: var(--shadow-sm);">
                <div style="font-size: 16px; font-weight: 700; color: var(--navy); margin-bottom: 6px;">Belum ada kegiatan pendampingan</div>
                <div style="font-size: 14px;">Tidak ditemukan dokumentasi kegiatan pendampingan untuk tahun yang dipilih.</div>
            </div>
        @else
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 30px;">
                @foreach($kegiatanPendampingan as $berita)
                <a href="{{ route('kegiatan-pendampingan.show', $berita) }}" style="text-decoration: none; color: inherit; border-radius: 16px; overflow: hidden; background: #fff; border: 1px solid var(--line); box-shadow: var(--shadow-sm); cursor: pointer; display: flex; flex-direction: column; transition: transform .3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow .3s cubic-bezier(0.4, 0, 0.2, 1);" onmouseover="this.style.transform='translateY(-12px)'; this.style.boxShadow='0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)';" onmouseout="this.style.transform='none'; this.style.boxShadow='var(--shadow-sm)';">
                    <div style="height: 240px; background: linear-gradient(135deg, var(--navy), var(--teal)); position: relative;">
                        @if($berita->cover_url)
                            <img src="{{ $berita->cover_url }}" alt="{{ $berita->judul }}" style="width: 100%; height: 100%; object-fit: cover;">
                        @endif
                        <div style="position: absolute; top: 14px; left: 14px; padding: 5px 10px; border-radius: 4px; background: var(--teal); color: #fff; font-size: 11px; font-weight: 700; letter-spacing: .3px; z-index: 10;">{{ ucfirst($berita->kategori) }}</div>
                    </div>
                    <div style="padding: 22px; flex: 1; display: flex; flex-direction: column;">
                        <div class="mono" style="font-size: 11px; color: var(--muted); letter-spacing: .8px; margin-bottom: 10px;">{{ $berita->tanggal->format('d M Y') }}</div>
                        <h3 style="margin: 0; font-size: 16.5px; line-height: 1.35; font-weight: 700; color: var(--navy); letter-spacing: -.2px;">{{ $berita->judul }}</h3>
                        <p style="margin: 10px 0 16px; font-size: 13.5px; color: var(--muted); line-height: 1.55; flex: 1;">{{ Str::limit($berita->ringkasan, 150) }}</p>
                        <div style="display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: var(--orange-600); margin-top: auto;">
                            Lihat Detail
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>

            <div style="margin-top: 40px; display: flex; justify-content: center;">
                {{ $kegiatanPendampingan->links('partials.pagination') }}
            </div>
        @endif
    </div>
</section>
@endsection
