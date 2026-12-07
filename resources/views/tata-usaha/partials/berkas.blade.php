@if ($path)
    @if (\App\Models\SiswaAtribut::berkasGambar($path))
        <img class="siswa-berkas {{ ($ukuran ?? '') === 'besar' ? 'is-besar' : '' }}" src="{{ route('tatausaha.master-siswa.berkas', [$custid, $atributId]) }}" alt="{{ $nama }}">
    @else
        <a class="siswa-berkas-link" href="{{ route('tatausaha.master-siswa.berkas', [$custid, $atributId]) }}">Buka berkas</a>
    @endif
@else
    <span class="siswa-kosong">-</span>
@endif
