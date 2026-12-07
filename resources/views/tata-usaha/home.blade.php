@extends('kesantrian.partials.shell')

@section('title', 'Dashboard Tata Usaha — Ibnu Abbas Klaten')

@section('desk')
    @include('kesantrian.partials.page-head', [
        'kicker' => 'PPTQ Ibnu Abbas Klaten',
        'heading' => 'Dashboard Tata Usaha',
        'summary' => $account->displayName().'. Pilih menu di samping untuk melihat data induk siswa.',
    ])

    <div class="dashboard-hero-banner">
        <div class="hero-banner-content">
            <div class="hero-banner-tag">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                Portal Administrasi Tata Usaha
            </div>
            <h2>Ahlan wa Sahlan, {{ $account->displayName() }}</h2>
            <p>Lihat data induk siswa dan lengkapi data tambahan, seperti kamar, tanpa menambah kolom pada tabel siswa.</p>
        </div>
        <div class="hero-banner-quick">
            <a href="{{ route('tatausaha.menu', 'master-siswa') }}" class="hero-quick-btn is-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
                Master Siswa
            </a>
        </div>
    </div>

    <div class="desk-board">
        @foreach ($groups as $group => $items)
            <section class="board-card">
                <div class="board-card-head">
                    <h2>{{ $group }}</h2>
                    <span class="board-card-count">{{ count($items) }} Menu</span>
                </div>
                <ul>
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ route('tatausaha.menu', $item['slug']) }}" class="board-item-link">
                                <div class="board-item-content">
                                    <strong>{{ $item['label'] }}</strong>
                                    <small>{{ $item['summary'] }}</small>
                                </div>
                                <span class="board-item-arrow" aria-hidden="true">&rarr;</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
@endsection
