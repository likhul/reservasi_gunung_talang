@extends('layouts.app')

@section('title', 'Pusat Informasi & Panduan Pendakian | Gunung Talang')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4" data-reveal>
        <div>
            <div class="gt-label-micro mb-1">Pusat Informasi Resmi</div>
            <h1 class="h3 fw-bold mb-1">Panduan Pemesanan &amp; Informasi Pendakian</h1>
            <p class="small text-muted gt-prose mb-0">
                Rujukan resmi alur reservasi, perlengkapan wajib, pertanyaan umum (FAQ), dan prosedur keadaan darurat Gunung Talang.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @guest
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm fw-semibold px-3">Daftar Akun</a>
                <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm fw-semibold px-3">Masuk</a>
            @elseif (! auth()->user()->isPetugas())
                <a href="{{ route('pendaki.reservasi.create') }}" class="btn btn-primary btn-sm fw-semibold px-3">Pesan Tiket Sekarang</a>
            @endguest
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <div class="col-lg-3">
            <ul class="nav nav-pills flex-lg-column gap-2 gt-tabs-scroll" id="pusatInfoTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-semibold w-100 text-lg-start" id="tab-alur-btn" data-bs-toggle="pill" data-bs-target="#tab-alur" type="button" role="tab" aria-controls="tab-alur" aria-selected="true">Alur &amp; Ketentuan</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold w-100 text-lg-start" id="tab-perlengkapan-btn" data-bs-toggle="pill" data-bs-target="#tab-perlengkapan" type="button" role="tab" aria-controls="tab-perlengkapan" aria-selected="false">Perlengkapan &amp; Sampah</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold w-100 text-lg-start" id="tab-faq-btn" data-bs-toggle="pill" data-bs-target="#tab-faq" type="button" role="tab" aria-controls="tab-faq" aria-selected="false">FAQ</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold w-100 text-lg-start" id="tab-darurat-btn" data-bs-toggle="pill" data-bs-target="#tab-darurat" type="button" role="tab" aria-controls="tab-darurat" aria-selected="false">Keadaan Darurat (SOS)</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold w-100 text-lg-start" id="tab-pengumuman-btn" data-bs-toggle="pill" data-bs-target="#tab-pengumuman" type="button" role="tab" aria-controls="tab-pengumuman" aria-selected="false">Pengumuman Jalur</button>
                </li>
            </ul>
        </div>
        <div class="col-lg-9">
            <div class="tab-content" id="pusatInfoContent">
        {{-- Tab 1: Alur & Ketentuan --}}
        <div class="tab-pane fade show active" id="tab-alur" role="tabpanel" aria-labelledby="tab-alur-btn">
            <div class="gt-flow-split mb-4" data-stagger="70">
                <div class="gt-flow-tile">
                    <div class="gt-flow-num gt-num mb-2">01</div>
                    <h2 class="h6 fw-bold mb-1">Daftar &amp; Buat Rombongan</h2>
                    <p class="small text-muted mb-0">Daftar akun, lalu ajak teman satu rombongan menggunakan Kode Unik (minimal 2 orang).</p>
                </div>
                <div class="gt-flow-tile">
                    <div class="gt-flow-num gt-num mb-2">02</div>
                    <h2 class="h6 fw-bold mb-1">Verifikasi &amp; Pembayaran</h2>
                    <p class="small text-muted mb-0">Unggah akta nikah untuk rombongan 2 orang berbeda jenis kelamin, lalu bayar maksimal 24 jam.</p>
                </div>
                <div class="gt-flow-tile">
                    <div class="gt-flow-num gt-num mb-2">03</div>
                    <h2 class="h6 fw-bold mb-1">Check-in &amp; Inventory Log</h2>
                    <p class="small text-muted mb-0">Ketua mengisi daftar barang bawaan sebelum naik, petugas mencocokkan saat check-in.</p>
                </div>
                <div class="gt-flow-tile">
                    <div class="gt-flow-num gt-num mb-2">04</div>
                    <h2 class="h6 fw-bold mb-1">Check-out &amp; Evaluasi</h2>
                    <p class="small text-muted mb-0">Lapor turun di pos mana pun; seluruh barang bawaan diperiksa kembali saat check-out.</p>
                </div>
            </div>

            <section class="card">
                <div class="card-header bg-white fw-semibold">Ketentuan Singkat Pendakian</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3 d-flex flex-column gap-2 text-muted gt-prose">
                        <li><strong class="text-body">Minimal 2 orang</strong> per reservasi dan 1 akun hanya dapat berada pada 1 reservasi aktif di tanggal yang sama lintas jalur.</li>
                        <li><strong class="text-body">Akta nikah wajib</strong> bagi kelompok tepat 2 orang berbeda jenis kelamin.</li>
                        <li><strong class="text-body">Batas pembayaran 24 jam</strong> sejak kode bayar diterbitkan.</li>
                        <li><strong class="text-body">Check-out lintas pos</strong> diperbolehkan di Jalur Aia Batumbuk maupun Jalur Bukik Bulek.</li>
                    </ul>
                </div>
            </section>
        </div>

        {{-- Tab 2: Perlengkapan & Pengendalian Sampah --}}
        <div class="tab-pane fade" id="tab-perlengkapan" role="tabpanel" aria-labelledby="tab-perlengkapan-btn">
            <div class="row g-4">
                <div class="col-lg-6">
                    <section class="card h-100">
                        <div class="card-header bg-white fw-semibold">Perlengkapan Wajib Rombongan</div>
                        <div class="card-body small">
                            <ul class="mb-0 ps-3 d-flex flex-column gap-2 text-muted gt-prose">
                                <li>Tenda tahan air, *sleeping bag*, dan matras sesuai jumlah pendaki.</li>
                                <li>Jaket gunung tahan angin/hujan, jas hujan, senter/headlamp beserta baterai cadangan.</li>
                                <li>Logistik makanan, air minum cukup, serta kotak P3K pribadi/kelompok.</li>
                                <li>Kantong sampah (*trash bag*) wajib untuk membawa turun seluruh sisa kemasan.</li>
                            </ul>
                        </div>
                    </section>
                </div>
                <div class="col-lg-6">
                    <section class="card h-100">
                        <div class="card-header bg-white fw-semibold">Aturan Inventory Log (Anti-Sampah)</div>
                        <div class="card-body small">
                            <ul class="mb-0 ps-3 d-flex flex-column gap-2 text-muted gt-prose">
                                <li>Ketua wajib mencatat daftar barang &amp; kemasan yang berpotensi menjadi sampah sebelum check-in.</li>
                                <li>Petugas mencocokkan barang saat check-in di pos jalur naik.</li>
                                <li>Saat check-out, status <strong class="text-body">Patuh</strong> hanya diberikan jika jumlah barang turun persis sama dengan jumlah naik; selisih dicatat dan dikenakan sanksi sesuai aturan pos.</li>
                            </ul>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        {{-- Tab 3: FAQ --}}
        <div class="tab-pane fade" id="tab-faq" role="tabpanel" aria-labelledby="tab-faq-btn">
            <div class="row g-3 align-items-start">
                <div class="col-lg-8">
                    <div class="accordion" id="faqAccordion">
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq1" aria-expanded="true" aria-controls="faq1">
                            Bagaimana cara menambahkan anggota ke dalam reservasi?
                        </button>
                    </h2>
                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                        <div class="accordion-body small text-muted gt-prose">
                            Setiap calon pendaki wajib mendaftar akun terlebih dahulu untuk mendapatkan <strong>Kode Unik Anggota</strong> di dashboard. Ketua rombongan memasukkan Kode Unik teman-temannya di formulir reservasi (minimal 2 orang termasuk ketua).
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq2" aria-expanded="false" aria-controls="faq2">
                            Kapan akta nikah wajib diunggah dan bagaimana jika ditolak?
                        </button>
                    </h2>
                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body small text-muted gt-prose">
                            Akta nikah wajib diunggah apabila rombongan terdiri dari <strong>tepat 2 orang berbeda jenis kelamin</strong>. Jika ditolak ke-1, ketua diberi waktu <strong>12 jam</strong> untuk mengunggah ulang. Penolakan ke-2 atau melewati 12 jam otomatis membatalkan reservasi dan mengembalikan kuota.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq3" aria-expanded="false" aria-controls="faq3">
                            Bagaimana jika pembayaran ditolak atau anggota berhalangan hadir?
                        </button>
                    </h2>
                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body small text-muted gt-prose">
                            Bukti pembayaran yang ditolak masih boleh diunggah ulang selama batas waktu <strong>24 jam</strong> asli belum habis. Jika saat hari pendakian ada anggota yang tidak berangkat, petugas pos mencatatnya sebagai <em>tidak hadir</em> saat check-in agar tidak menghambat proses check-out rombongan.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq4" aria-expanded="false" aria-controls="faq4">
                            Apakah boleh naik dari Aia Batumbuk lalu turun lewat Bukik Bulek?
                        </button>
                    </h2>
                    <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body small text-muted gt-prose">
                            Boleh. Anda dapat memilih jalur naik dan rencana jalur turun yang berbeda saat pengajuan reservasi, serta melakukan check-out di pos basecamp mana pun.
                        </div>
                    </div>
                    </div>
                </div>
                </div>
                <div class="col-lg-4">
                    <div class="card" style="border-color: var(--gt-danger); background-color: var(--gt-danger-soft);">
                        <div class="card-body small">
                            <div class="fw-bold text-danger mb-1">Panduan Keadaan Darurat</div>
                            <p class="text-muted mb-2">Dalam kondisi tersesat, cedera, atau hipotermia selama pendakian aktif, segera gunakan fitur SOS di detail reservasi Anda.</p>
                            <button type="button" class="btn btn-danger btn-sm rounded-pill w-100 fw-semibold"
                                onclick="document.getElementById('tab-darurat-btn').click();">Lihat Prosedur SOS</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tab 4: Panduan Keadaan Darurat (SOS) --}}
        <div class="tab-pane fade" id="tab-darurat" role="tabpanel" aria-labelledby="tab-darurat-btn">
            <div class="row g-4">
                <div class="col-lg-6">
                    <section class="card h-100" style="border-color: var(--gt-danger);">
                        <div class="card-header text-white fw-semibold" style="background-color: var(--gt-danger);">Tindakan Cepat Kondisi Darurat</div>
                        <div class="card-body small">
                            <ul class="mb-0 ps-3 d-flex flex-column gap-2 text-muted gt-prose">
                                <li><strong class="text-body">Tersesat:</strong> Tetap bersama rombongan, hentikan pergerakan bila jarak pandang buruk, dan catat pos atau penanda jalur terakhir.</li>
                                <li><strong class="text-body">Hipotermia:</strong> Segera ganti pakaian basah dengan pakaian kering, masuk ke tenda/sleeping bag, dan berikan minuman hangat.</li>
                                <li><strong class="text-body">Cedera:</strong> Amankan korban di tempat datar yang aman dari jalur longsor/angin, lakukan pertolongan pertama P3K.</li>
                            </ul>
                        </div>
                    </section>
                </div>
                <div class="col-lg-6">
                    <section class="card h-100">
                        <div class="card-header bg-white fw-semibold">Cara Kerja Tombol SOS di Aplikasi</div>
                        <div class="card-body small">
                            <ul class="mb-0 ps-3 d-flex flex-column gap-2 text-muted gt-prose">
                                <li>Tombol SOS aktif saat status reservasi <strong class="text-body">Pendakian Aktif</strong> dan kehadiran Anda berstatus <em>hadir</em>.</li>
                                <li>Izinkan akses GPS agar koordinat terkirim otomatis; jika sinyal GPS lemah, isi posisi manual (pos/patok terdekat).</li>
                                <li>Laporan SOS langsung diterima oleh <strong>seluruh petugas di kedua basecamp</strong> secara lintas jalur.</li>
                                <li>Jika tertekan tidak sengaja, segera tandai <em>Tidak Sengaja</em> di halaman SOS tanpa menghapus riwayat laporan.</li>
                            </ul>
                        </div>
                    </section>
                </div>
            </div>
        </div>
        {{-- Tab 5: Pengumuman Jalur --}}
        <div class="tab-pane fade" id="tab-pengumuman" role="tabpanel" aria-labelledby="tab-pengumuman-btn">
            @if (isset($pengumumanList) && $pengumumanList->isNotEmpty())
                <div class="d-flex flex-column gap-3">
                    @foreach ($pengumumanList as $pg)
                        <article class="card">
                            <div class="card-body">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                    <div class="small fw-semibold">Jalur {{ $pg->jalur?->nama_jalur ?? '-' }}</div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="gt-badge {{ $pg->status_jalur === 'tutup_sementara' ? 'gt-badge-darurat' : ($pg->status_jalur === 'pembatasan' ? 'gt-badge-menunggu' : 'gt-badge-positif') }}">
                                            {{ str_replace('_', ' ', $pg->status_jalur) }}
                                        </span>
                                        @if ($pg->aktif)
                                            <span class="gt-badge gt-badge-aktif">Aktif</span>
                                        @else
                                            <span class="gt-badge gt-badge-netral">Berakhir</span>
                                        @endif
                                    </div>
                                </div>
                                <h2 class="h6 fw-bold mb-1">{{ $pg->judul }}</h2>
                                <p class="small text-muted gt-prose mb-1">{{ $pg->isi }}</p>
                                <div class="small text-muted gt-num">{{ $pg->created_at?->format('d-m-Y H:i') }} WIB</div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="card">
                    <div class="card-body">
                        @include('partials.empty-state', [
                            'judul' => 'Belum ada pengumuman jalur',
                            'pesan' => 'Saat ini kedua jalur pendakian beroperasi normal tanpa pengumuman khusus.',
                        ])
                    </div>
                </div>
            @endif
        </div>
    </div>
        </div>
    </div>
@endsection
