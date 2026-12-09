@extends('kesantrian.partials.shell')

@section('title', 'Master Siswa — Tata Usaha')

@section('desk')
    @include('kesantrian.partials.page-head', [
        'kicker' => $current['group'],
        'heading' => $current['label'],
        'summary' => $current['summary'],
    ])

    <section class="panel-block">
        <div class="panel-block-head">
            <h2>Filter Siswa</h2>
        </div>
        <form class="filter-sheet" method="GET" action="{{ route('tatausaha.menu', 'master-siswa') }}">
            <label>
                Unit
                @if ($unitTerkunci !== null)
                    <select disabled>
                        <option>{{ \App\TataUsaha\SiswaInfo::unit($unitTerkunci) }}</option>
                    </select>
                @else
                    <select name="unit">
                        <option value="">Semua unit</option>
                        @foreach ($unitDikenal as $namaUnit)
                            <option value="{{ $namaUnit }}" @selected($unit === $namaUnit)>{{ \App\TataUsaha\SiswaInfo::unit($namaUnit) }}</option>
                        @endforeach
                    </select>
                @endif
            </label>
            <label>
                Status
                <select name="status">
                    <option value="">Semua status</option>
                    <option value="1" @selected($status === '1')>Aktif</option>
                    <option value="0" @selected($status === '0')>Nonaktif</option>
                </select>
            </label>
            <label>
                NIS / Nama Siswa
                <input name="q" value="{{ $cari }}" placeholder="Ketik NIS atau nama santri..." maxlength="70" autocomplete="off">
            </label>
            <label>
                Jumlah data
                <select name="jumlah">
                    @foreach ($pilihanJumlah as $opsi)
                        <option value="{{ $opsi }}" @selected($jumlah === $opsi)>{{ $opsi }} data</option>
                    @endforeach
                </select>
            </label>
            <div class="filter-actions">
                <button type="submit">Tampilkan</button>
            </div>
        </form>
    </section>

    <section class="panel-block">
        <div class="panel-block-head">
            <h2>Data tambahan</h2>
            <div class="panel-block-meta">
                <span class="pill-item">
                    <span class="pill-label">Jenis:</span>
                    <span class="pill-value is-highlight">{{ $atribut->count() }}</span>
                </span>
            </div>
        </div>
        <form class="filter-sheet" method="POST" action="{{ route('tatausaha.master-siswa.atribut.store') }}">
            @csrf
            <label>
                Nama data tambahan
                <input name="nama" value="{{ old('nama') }}" maxlength="80" placeholder="Contoh: Kamar" required>
            </label>
            <label>
                Bentuk
                <select name="jenis">
                    <option value="teks" @selected(old('jenis', 'teks') === 'teks')>Teks</option>
                    <option value="file" @selected(in_array(old('jenis'), ['file', 'foto'], true))>File</option>
                </select>
            </label>
            <div class="filter-actions">
                <button type="submit" class="btn-primary">Tambah</button>
            </div>
        </form>
        @if ($atribut->isNotEmpty())
            <ul class="siswa-jenis">
                @foreach ($atribut as $item)
                    <li>
                        <strong>{{ $item->nama }}</strong>
                        <span>{{ $item->berupaBerkas() ? 'File' : 'Teks' }}</span>
                        <form method="POST" action="{{ route('tatausaha.master-siswa.atribut.destroy', $item->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-row-delete">Hapus</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="panel-block">
        <div class="panel-block-head">
            <h2>Daftar siswa</h2>
            <div class="panel-block-meta">
                <span class="pill-item">
                    <span class="pill-label">Total:</span>
                    <span class="pill-value is-highlight">{{ $siswa->total() }}</span>
                </span>
                <form method="POST" action="{{ route('tatausaha.master-siswa.sync.preview') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn-primary" title="Bandingkan dulu data sumber dengan data lokal">
                        Preview sync
                    </button>
                </form>
            </div>
        </div>
        <p class="siswa-petunjuk">Data induk siswa hanya dari sinkronisasi (bukan input manual). Geser tabel ke samping untuk kolom lainnya. NIS dan nama tetap di tempat.</p>
        <div class="table-wrap siswa-sheet">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        @foreach (\App\TataUsaha\SiswaInfo::KOLOM_ADMIN as $kode => $label)
                            <th class="{{ $kode === 'NOCUST' ? 'col-nis' : ($kode === 'NMCUST' ? 'col-name' : ($kode === 'DESC05' ? 'col-desc' : '')) }}">{{ $label }}</th>
                        @endforeach
                        @foreach ($atribut as $item)
                            <th>{{ $item->nama }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswa as $baris)
                        <tr>
                            <td>{{ $siswa->firstItem() + $loop->index }}</td>
                            @foreach (\App\TataUsaha\SiswaInfo::KOLOM_ADMIN as $kode => $label)
                                @php($isi = \App\TataUsaha\SiswaInfo::teks($kode, $baris->getAttribute($kode)))
                                @if ($kode === 'NMCUST')
                                    <td class="col-name">
                                        <a href="{{ route('tatausaha.master-siswa.show', $baris->CUSTID) }}">{{ $isi }}</a>
                                    </td>
                                @elseif ($kode === 'NOCUST')
                                    <td class="col-nis">{{ $isi }}</td>
                                @elseif ($kode === 'STCUST')
                                    <td><span class="siswa-status {{ $isi === 'Aktif' ? 'is-aktif' : ($isi === 'Nonaktif' ? 'is-nonaktif' : '') }}">{{ $isi }}</span></td>
                                @elseif (in_array($kode, ['DESC04', 'DESC05', 'NUM2ND', 'GENUS', 'updated_sync'], true))
                                    <td class="col-desc">{!! nl2br(e($isi)) !!}</td>
                                @else
                                    <td>{{ $isi }}</td>
                                @endif
                            @endforeach
                            @foreach ($atribut as $item)
                                <td>
                                    @if ($item->berupaBerkas())
                                        @include('tata-usaha.partials.berkas', [
                                            'path' => $nilai[$baris->CUSTID.'-'.$item->id] ?? null,
                                            'custid' => $baris->CUSTID,
                                            'atributId' => $item->id,
                                            'nama' => $item->nama,
                                        ])
                                    @else
                                        {{ $nilai[$baris->CUSTID.'-'.$item->id] ?? '-' }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count(\App\TataUsaha\SiswaInfo::KOLOM_ADMIN) + $atribut->count() + 1 }}" class="text-center empty-state-box">
                                <p style="margin: 8px 0; color: var(--ink-soft); font-size: 14px;">Tidak ada siswa pada filter ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $siswa->links('kesantrian.partials.pagination') }}
    </section>
@endsection
