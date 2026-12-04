<x-filament-widgets::widget>
    <div style="display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 8px; margin-bottom: 16px;">
        <div>
            <h2 style="margin: 0; font-size: 18px; font-weight: 700;">Rekap Pemantauan Seluruh OPD</h2>
            <p style="margin: 4px 0 0; font-size: 13px; color: var(--gray-500);">
                Ringkasan data tahun {{ $tahun }} untuk seluruh dinas/OPD. Klik "Lihat data" untuk membuka tabel lengkapnya.
            </p>
        </div>
        <span style="font-size: 12px; font-weight: 600; color: var(--gray-500);">Per {{ now()->translatedFormat('d F Y') }}</span>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
        @foreach ($kartu as $k)
            <x-filament::section>
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                    <x-filament::icon :icon="$k['ikon']" style="width: 20px; height: 20px; color: var(--primary-600);" />
                    <span style="font-size: 14px; font-weight: 700;">{{ $k['judul'] }}</span>
                </div>

                <div style="font-size: 28px; font-weight: 800; line-height: 1;">{{ $k['angka'] }}</div>
                <div style="margin-top: 4px; font-size: 12px; color: var(--gray-500);">{{ $k['keterangan'] }}</div>

                <div style="margin-top: 16px; display: grid; gap: 10px;">
                    @foreach ($k['baris'] as [$label, $jumlah, $persen, $warna])
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 12.5px; margin-bottom: 4px;">
                                <span>{{ $label }}</span>
                                <span style="font-weight: 600;">{{ $jumlah }} <span style="color: var(--gray-500); font-weight: 500;">({{ $persen }}%)</span></span>
                            </div>
                            <div style="height: 6px; border-radius: 999px; background: rgba(127, 127, 127, .18); overflow: hidden;"
                                role="progressbar" aria-label="{{ $label }}" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
                                <div style="height: 100%; width: {{ $persen }}%; border-radius: 999px; background: var(--{{ $warna }}-500);"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if (! empty($k['catatan']))
                    <p style="margin: 12px 0 0; font-size: 12px; color: var(--gray-500);">{{ $k['catatan'] }}</p>
                @endif

                <div style="margin-top: 16px;">
                    <x-filament::link :href="$k['tautan']" size="sm" icon="heroicon-m-arrow-right" icon-position="after"
                        :target="($k['tautanBaru'] ?? false) ? '_blank' : null">
                        Lihat data
                    </x-filament::link>
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-widgets::widget>
