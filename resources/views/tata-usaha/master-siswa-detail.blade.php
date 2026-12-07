@extends('kesantrian.partials.shell')

@section('title', 'Detail Siswa — Tata Usaha')

@section('desk')
    @include('kesantrian.partials.page-head', [
        'kicker' => $current['group'],
        'heading' => \App\TataUsaha\SiswaInfo::teks('NMCUST', $santri->NMCUST),
        'summary' => 'Data penting di atas. Isi data tambahan di kartu bawah, lalu simpan sekali.',
    ])

    <section class="panel-block">
        <div class="panel-block-head">
            <h2>Ringkasan</h2>
            <div class="panel-block-meta">
                <a href="{{ route('tatausaha.menu', 'master-siswa') }}">Kembali ke daftar</a>
            </div>
        </div>
        <div class="siswa-ringkas">
            @foreach (['NOCUST' => 'NIS', 'CODE02' => 'Unit', 'DESC02' => 'Kelas', 'DESC03' => 'Kelompok', 'STCUST' => 'Status'] as $kode => $label)
                @php($isi = \App\TataUsaha\SiswaInfo::teks($kode, $santri->getAttribute($kode)))
                <div>
                    <span>{{ $label }}</span>
                    @if ($kode === 'STCUST')
                        <strong class="siswa-status {{ $isi === 'Aktif' ? 'is-aktif' : ($isi === 'Nonaktif' ? 'is-nonaktif' : '') }}">{{ $isi }}</strong>
                    @else
                        <strong>{{ $isi }}</strong>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    <section class="panel-block">
        <div class="panel-block-head">
            <h2>Data induk</h2>
        </div>
        <dl class="siswa-info">
            @foreach ($kolom as $kode => $label)
                <div class="{{ $kode === 'DESC05' ? 'is-lebar' : '' }}">
                    <dt>{{ $label }}</dt>
                    <dd>{!! nl2br(e(\App\TataUsaha\SiswaInfo::teks($kode, $santri->getAttribute($kode)))) !!}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="panel-block">
        <div class="panel-block-head">
            <h2>Data tambahan</h2>
        </div>
        @if ($atribut->isEmpty())
            <p class="siswa-petunjuk">Belum ada data tambahan. Tambahkan jenisnya dari daftar Master Siswa.</p>
        @else
            @foreach ($atribut as $item)
                @if ($nilai->get($item->id) !== null)
                    <form id="hapus-nilai-{{ $item->id }}" method="POST" action="{{ route('tatausaha.master-siswa.nilai.destroy', [$santri->CUSTID, $nilai->get($item->id)->id]) }}">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            @endforeach
            <form method="POST" action="{{ route('tatausaha.master-siswa.nilai.store', $santri->CUSTID) }}" enctype="multipart/form-data">
                @csrf
                <div class="siswa-isi">
                    @foreach ($atribut as $item)
                        <article class="siswa-isi-card">
                            <header>
                                <strong>{{ $item->nama }}</strong>
                                <span>{{ $item->berupaBerkas() ? 'File' : 'Teks' }}</span>
                                @if ($nilai->get($item->id) !== null)
                                    <button type="submit" class="btn-row-delete" form="hapus-nilai-{{ $item->id }}">Hapus</button>
                                @endif
                            </header>
                            @if ($item->berupaBerkas())
                                @include('tata-usaha.partials.berkas', [
                                    'path' => $nilai->get($item->id)?->nilai,
                                    'custid' => $santri->CUSTID,
                                    'atributId' => $item->id,
                                    'nama' => $item->nama,
                                    'ukuran' => 'besar',
                                ])
                                <input type="file" name="berkas[{{ $item->id }}]">
                            @else
                                <input name="nilai[{{ $item->id }}]" value="{{ old('nilai.'.$item->id, $nilai->get($item->id)?->nilai ?? '') }}" maxlength="100" placeholder="Isi {{ $item->nama }}">
                            @endif
                        </article>
                    @endforeach
                </div>
                <div class="siswa-simpan">
                    <button type="submit" class="btn-primary">Simpan data tambahan</button>
                </div>
            </form>
        @endif
    </section>
@endsection
