@props([
    'rows' => [],
    'withPerubahan' => false,
])

@php
    $kolom = \App\TataUsaha\SiswaInfo::KOLOM;
@endphp

<div class="table-wrap siswa-sheet">
    <table class="data-table">
        <thead>
            <tr>
                @foreach ($kolom as $kode => $label)
                    <th class="{{ $kode === 'NOCUST' ? 'col-nis' : ($kode === 'NMCUST' ? 'col-name' : '') }}">{{ $label }}</th>
                @endforeach
                @if ($withPerubahan)
                    <th class="col-desc">Perubahan</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $baris)
                <tr>
                    @foreach ($kolom as $kode => $label)
                        @php($isi = \App\TataUsaha\SiswaInfo::teks($kode, $baris[$kode] ?? null))
                        @if ($kode === 'NOCUST')
                            <td class="col-nis">{{ $isi }}</td>
                        @elseif ($kode === 'NMCUST')
                            <td class="col-name">{{ $isi }}</td>
                        @elseif ($kode === 'STCUST')
                            <td><span class="siswa-status {{ $isi === 'Aktif' ? 'is-aktif' : ($isi === 'Nonaktif' ? 'is-nonaktif' : '') }}">{{ $isi }}</span></td>
                        @elseif (in_array($kode, ['DESC01', 'DESC04', 'DESC05', 'NUM2ND', 'GENUS', 'TOTPAY'], true))
                            <td class="col-desc">{!! nl2br(e($isi)) !!}</td>
                        @else
                            <td>{{ $isi }}</td>
                        @endif
                    @endforeach
                    @if ($withPerubahan)
                        <td class="col-desc">
                            @forelse (($baris['perubahan'] ?? []) as $ubah)
                                <div>
                                    <strong>{{ $kolom[$ubah['kolom']] ?? $ubah['kolom'] }}</strong>:
                                    {{ ($ubah['lama'] ?? '') !== '' ? $ubah['lama'] : '∅' }}
                                    →
                                    {{ ($ubah['baru'] ?? '') !== '' ? $ubah['baru'] : '∅' }}
                                </div>
                            @empty
                                -
                            @endforelse
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
