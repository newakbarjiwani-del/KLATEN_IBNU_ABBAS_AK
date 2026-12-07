@extends('kesantrian.partials.shell')

@section('title', 'Preview Sync Siswa — Tata Usaha')

@section('desk')
    @include('kesantrian.partials.page-head', [
        'kicker' => $current['group'],
        'heading' => 'Preview sync siswa',
        'summary' => 'Bandingkan data sumber dengan data lokal. Baru/berubah ditampilkan lengkap; sama & hanya lokal memakai halaman (semua kolom).',
    ])

    <section class="panel-block">
        <div class="panel-block-head">
            <h2>Ringkasan</h2>
            <div class="panel-block-meta">
                <a href="{{ route('tatausaha.menu', 'master-siswa') }}">Kembali ke daftar</a>
            </div>
        </div>

        <div class="summary-pills" style="display: flex;">
            <div class="pill-item">
                <span class="pill-label">Dibaca sumber</span>
                <strong class="pill-value is-highlight">{{ $preview['dibaca'] }}</strong>
            </div>
            <div class="pill-item">
                <span class="pill-label">Baru</span>
                <strong class="pill-value is-success">{{ $preview['baru'] }}</strong>
            </div>
            <div class="pill-item">
                <span class="pill-label">Berubah</span>
                <strong class="pill-value is-danger">{{ $preview['berubah'] }}</strong>
            </div>
            <div class="pill-item">
                <span class="pill-label">Sudah sama</span>
                <strong class="pill-value">{{ $preview['sama'] }}</strong>
            </div>
            <div class="pill-item">
                <span class="pill-label">Hanya lokal</span>
                <strong class="pill-value">{{ $preview['hanya_lokal'] }}</strong>
            </div>
        </div>

        <div class="sheet-actions" style="margin-top: 16px;">
            <a href="{{ route('tatausaha.menu', 'master-siswa') }}" class="ghost">Batal</a>
            <form method="POST" action="{{ route('tatausaha.master-siswa.sync') }}">
                @csrf
                <button type="submit" class="btn-primary" @disabled($preview['baru'] === 0 && $preview['berubah'] === 0)>
                    Terapkan sync
                </button>
            </form>
        </div>
        @if ($preview['baru'] === 0 && $preview['berubah'] === 0)
            <p class="siswa-petunjuk">Tidak ada data baru atau berubah. Sync tidak perlu dijalankan.</p>
        @else
            <p class="siswa-petunjuk">Tombol terapkan akan menambah {{ $preview['baru'] }} siswa baru dan memperbarui {{ $preview['berubah'] }} siswa yang berbeda. Baris yang sudah sama dibiarkan. Data hanya lokal tidak dihapus.</p>
        @endif
        <p class="siswa-petunjuk">Geser tabel ke samping untuk melihat seluruh kolom.</p>
    </section>

    <section class="panel-block">
        <div class="panel-block-head">
            <h2>Baru ({{ $preview['baru'] }})</h2>
        </div>
        @if ($preview['data_baru'] === [])
            <p class="siswa-petunjuk">Tidak ada siswa baru dari sumber.</p>
        @else
            @include('tata-usaha.partials.sync-siswa-table', ['rows' => $preview['data_baru']])
        @endif
    </section>

    <section class="panel-block">
        <div class="panel-block-head">
            <h2>Berubah ({{ $preview['berubah'] }})</h2>
        </div>
        @if ($preview['data_berubah'] === [])
            <p class="siswa-petunjuk">Tidak ada siswa yang datanya berbeda.</p>
        @else
            @include('tata-usaha.partials.sync-siswa-table', ['rows' => $preview['data_berubah'], 'withPerubahan' => true])
        @endif
    </section>

    <section class="panel-block" id="sama">
        <div class="panel-block-head">
            <h2>Sudah sama ({{ number_format($preview['sama'], 0, ',', '.') }})</h2>
            <div class="panel-block-meta">
                <span>Halaman {{ $preview['sama_halaman'] }} / {{ number_format($preview['sama_total_halaman'], 0, ',', '.') }}</span>
            </div>
        </div>
        @if ($preview['sama'] === 0)
            <p class="siswa-petunjuk">Tidak ada baris yang sudah identik.</p>
        @else
            @include('tata-usaha.partials.sync-siswa-table', ['rows' => $preview['data_sama']])
            <div class="pagination-wrap">
                {{ $samaPaginator->links('kesantrian.partials.pagination') }}
            </div>
            <p class="siswa-petunjuk">{{ count($preview['data_sama']) }} baris di halaman ini (semua kolom). Total {{ number_format($preview['sama'], 0, ',', '.') }} data sama.</p>
        @endif
    </section>

    <section class="panel-block" id="hanya-lokal">
        <div class="panel-block-head">
            <h2>Hanya lokal ({{ number_format($preview['hanya_lokal'], 0, ',', '.') }})</h2>
            <div class="panel-block-meta">
                <span>Halaman {{ $preview['hanya_lokal_halaman'] }} / {{ number_format($preview['hanya_lokal_total_halaman'], 0, ',', '.') }}</span>
            </div>
        </div>
        <p class="siswa-petunjuk">Ada di sistem ini, tidak ada di sumber. Sync tidak menghapus baris ini.</p>
        @if ($preview['hanya_lokal'] === 0)
            <p class="siswa-petunjuk">Tidak ada data hanya-lokal.</p>
        @else
            @include('tata-usaha.partials.sync-siswa-table', ['rows' => $preview['data_hanya_lokal']])
            <div class="pagination-wrap">
                {{ $lokalPaginator->links('kesantrian.partials.pagination') }}
            </div>
            <p class="siswa-petunjuk">{{ count($preview['data_hanya_lokal']) }} baris di halaman ini (semua kolom). Total {{ number_format($preview['hanya_lokal'], 0, ',', '.') }} data hanya lokal.</p>
        @endif
    </section>
@endsection
