<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koperasi Sekolah — SMK XYZ</title>
    <link rel="icon" type="image/png" href="assets/img/logo_sekolah.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=storefront,shopping_cart,payments,admin_panel_settings,account_circle,shield_person,school,receipt,print,refresh,checklist,block,delete,edit,search,logout,privacy_tip,add_shopping_cart,shopping_bag,inventory,arrow_back,visibility,dark_mode,light_mode,close" />
    <link rel="stylesheet" href="assets/style.css">
    <script>
        // Diterapkan sedini mungkin (sebelum body dirender) supaya tidak ada "kedipan"
        // ke tema terang dulu kalau pengguna sebelumnya sudah memilih mode malam.
        if (localStorage.getItem('kop_tema') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>
</head>
<body>

<!-- NAVBAR -->
<header class="navbar no-print">
    <div class="container nav-flex">
        <div class="brand" onclick="navigasi('katalog')">
            <div class="brand-icon">
                <img src="assets/img/logo_sekolah.png" alt="Logo Sekolah">
            </div>
            <div>
                <h1>Koperasi Sekolah</h1>
                <span>SMK XYZ</span>
            </div>
        </div>

        <nav class="nav-links">
            <button onclick="navigasi('katalog')" class="nav-btn active" data-page="katalog">
                <span class="material-symbols-outlined icon-statis">storefront</span> Katalog Produk
            </button>
            <button onclick="navigasi('keranjang')" class="nav-btn siswa-logged-in hidden" data-page="keranjang">
                <span class="material-symbols-outlined icon-statis">shopping_cart</span> Keranjang <span class="badge-count" id="cart-badge">0</span>
            </button>
            <button onclick="navigasi('pembayaran')" class="nav-btn siswa-logged-in hidden" data-page="pembayaran">
                <span class="material-symbols-outlined icon-statis">payments</span> Pembayaran Saya
            </button>
            <button onclick="navigasi('admin')" class="nav-btn admin-only hidden" data-page="admin">
                <span class="material-symbols-outlined icon-statis">admin_panel_settings</span> Panel Admin
            </button>
            <button onclick="navigasi('privasi')" class="nav-btn" data-page="privasi" >
                <span class="material-symbols-outlined icon-statis">privacy_tip</span> Kebijakan Privasi
            </button>
        </nav>

        <div class="auth-box">
            <button type="button" class="theme-toggle-btn no-print" id="btn-toggle-tema" onclick="toggleModeMalam()" title="Ganti mode terang/gelap">
                <span class="material-symbols-outlined icon-mode-terang">light_mode</span>
                <span class="material-symbols-outlined icon-mode-gelap">dark_mode</span>
            </button>
            <div class="auth-box" id="auth-area">
                <button type="button" class="btn btn-outline-primary" onclick="navigasi('login')">Masuk</button>
                <button type="button" class="btn btn-primary" onclick="navigasi('register')">Daftar</button>
            </div>
        </div>
    </div>
</header>

<main class="container main-wrap">

<!-- HALAMAN KEBIJAKAN PRIVASI & KETENTUAN PENGGUNAAN -->
<section id="page-privasi" class="page">
    <div class="top-bar">
        <div>
            <h2>Kebijakan Privasi & Ketentuan Penggunaan</h2>
            <p class="subtitle">Pedoman transparansi pengelolaan data dan aturan penggunaan sistem simulasi Koperasi Sekolah</p>
        </div>
    </div>

    <div class="card privasi-card">
        <div class="info-box">
            <strong>Pemberitahuan Simulasi Pembelajaran:</strong> Sistem informasi <strong>Koperasi Sekolah</strong> ini dikembangkan sebagai proyek praktik mata kuliah <em>E-Business System</em>. Seluruh produk, harga, kode transaksi, dan metode pembayaran bersifat <strong>simulasi akademik (bukan transaksi uang sungguhan)</strong>.
        </div>

        <!-- BAGIAN I: KEBIJAKAN PRIVASI -->
        <h3 style="margin-bottom: 14px; padding-bottom: 8px; border-bottom: 2px solid var(--border); color: var(--text);">
            I. Kebijakan Privasi (Privacy Policy)
        </h3>

        <div class="privasi-section">
            <h3>1. Data yang Dikumpulkan (Minimisasi Data)</h3>
            <p>Sistem hanya mengumpulkan data terbatas yang diperlukan untuk menjalankan alur simulasi pemesanan koperasi, yaitu:</p>
            <ul>
                <li><strong>Data Akun Simulasi:</strong> Nama tampilan (nama panggilan/inisial), username, peran pengguna (<em>Siswa</em> atau <em>Admin</em>), dan kata sandi terenkripsi.</li>
                <li><strong>Data Transaksi Simulasi:</strong> Daftar barang yang dipesan, jumlah pembelian, pilihan metode pembayaran (<em>Bayar Langsung di Koperasi</em> atau <em>Transfer Bank/E-Wallet</em>), serta unggahan gambar bukti transfer simulasi.</li>
                <li><strong>Pembatasan Data Sensitif:</strong> Sistem <strong>tidak mengumpulkan</strong> data pribadi sensitif warga sekolah seperti NISN, NIK, nomor telepon pribadi, alamat rumah, nilai akademik, maupun data rekening asli.</li>
            </ul>
        </div>

        <div class="privasi-section">
            <h3>2. Tujuan Penggunaan Data</h3>
            <ul>
                <li>Memverifikasi identitas dan hak akses pengguna saat masuk (<em>login</em>) ke dalam aplikasi.</li>
                <li>Memproses pemesanan barang, menghitung total pembayaran, dan memperbarui jumlah stok produk secara otomatis.</li>
                <li>Mendukung proses verifikasi pembayaran oleh Admin Koperasi serta pencatatan rekapitulasi pembukuan simulasi.</li>
            </ul>
        </div>

        <div class="privasi-section">
            <h3>3. Keamanan dan Perlindungan Data Pengguna</h3>
            <ul>
                <li><strong>Enkripsi Kata Sandi:</strong> Kata sandi pengguna diamankan menggunakan algoritma <em>one-way password hashing</em> sehingga tidak tersimpan dalam bentuk teks biasa.</li>
                <li><strong>Keamanan Basis Data:</strong> Seluruh interaksi ke database MySQL menggunakan <em>PDO Prepared Statements</em> dan validasi input sisi server untuk mencegah manipulasi data.</li>
                <li><strong>Pembatasan Hak Akses:</strong> Pengaturan sesi (<em>PHP Session</em>) memisahkan hak akses sehingga pengguna <em>Siswa</em> tidak dapat mengakses fitur pengelolaan stok, ACC pembayaran, maupun pembukuan milik <em>Admin</em>.</li>
            </ul>
        </div>

        <div class="privasi-section">
            <h3>4. Penyimpanan Data dan Hak Pengguna</h3>
            <p>Seluruh data akun dan transaksi hanya disimpan pada server pengujian lokal selama masa evaluasi perkuliahan berlangsung dan tidak dibagikan kepada pihak ketiga. Pengguna berhak membatalkan pesanan yang belum dikonfirmasi pembayaran serta meminta penghapusan akun simulasinya kepada Admin setelah kegiatan pengujian selesai.</p>
        </div>

        <!-- BAGIAN II: KETENTUAN PENGGUNAAN -->
        <h3 style="margin: 24px 0 14px; padding-bottom: 8px; border-bottom: 2px solid var(--border); color: var(--text);">
            II. Ketentuan Penggunaan (Terms of Use)
        </h3>

        <div class="privasi-section">
            <h3>1. Ruang Lingkup Penggunaan Sistem</h3>
            <ul>
                <li>Aplikasi ini hanya diperuntukkan bagi keperluan demonstrasi, simulasi transaksi, dan pengujian evaluasi pembelajaran.</li>
                <li>Sistem ini tidak digunakan untuk transaksi keuangan nyata dan tidak menggantikan sistem operasional resmi sekolah.</li>
            </ul>
        </div>

        <div class="privasi-section">
            <h3>2. Kewajiban dan Larangan Pengguna</h3>
            <ul>
                <li>Pengguna wajib menggunakan identitas simulasi (nama/username) yang sopan dan tidak mencantumkan data pribadi asli yang bersifat rahasia.</li>
                <li>Pengguna dilarang mengunggah file non-gambar, file berbahaya, atau konten yang melanggar norma/hak cipta pada fitur unggah bukti pembayaran.</li>
                <li>Pengguna dilarang melakukan tindakan perusakan sistem, eksploitasi celah keamanan di luar skenario pengujian, atau penyalahgunaan akun milik pengguna lain.</li>
            </ul>
        </div>

        <div class="privasi-section">
            <h3>3. Etika Konten dan Hak Kekayaan Intelektual</h3>
            <p>Komponen ikon antarmuka menggunakan pustaka terbuka <em>Google Material Symbols Outlined</em>. Penggunaan nama, identitas, serta foto produk dalam simulasi ini telah mengikuti ketentuan observasi terbatas dan digunakan semata-mata untuk kepentingan edukasi.</p>
        </div>
    </div>
</section>

    <!-- 1. HALAMAN KATALOG PRODUK -->
    <section id="page-katalog" class="page active">
        <div class="top-bar">
            <div>
                <h2>Katalog Produk Koperasi</h2>
                <p class="subtitle">Pilih kebutuhan sekolah dan lakukan pemesanan dengan mudah.</p>
            </div>
            <div class="search-filter">
                <select id="filter-kategori" onchange="renderKatalog()">
                    <option value="all">Semua Kategori</option>
                </select>
                <div class="search-input-row">
                    <div class="input-icon-wrap">
                        <span class="material-symbols-outlined input-icon-left">search</span>
                        <input type="text" id="cari-produk" placeholder="Cari nama barang..." oninput="toggleClearPencarian(this); if(!this.value) renderKatalog()">
                        <span class="material-symbols-outlined input-icon-clear hidden" id="btn-clear-pencarian" onclick="clearPencarian()" title="Hapus pencarian">close</span>
                    </div>
                    <button type="button" class="btn btn-primary" onclick="renderKatalog()">Cari</button>
                </div>
            </div>
        </div>
        <div id="grid-katalog" class="produk-grid"></div>   
    </section>

    <!-- MODAL DETAIL PRODUK & PEMESANAN CEPAT -->
    <div id="modal-detail-produk" class="modal hidden" onclick="if(event.target === this) tutupModalDetail()">
        <div class="modal-card modal-detail-card">
            <button type="button" class="modal-close" onclick="tutupModalDetail()">&times;</button>
            <div id="konten-detail-produk"></div>
        </div>
    </div>

    <!-- 2. HALAMAN KERANJANG & CHECKOUT -->
    <section id="page-keranjang" class="page">
        <div class="top-bar">
            <div>
                <h2>Keranjang & Checkout</h2>
                <p class="subtitle">Periksa kembali barang belanjaan Anda sebelum melakukan pembayaran</p>
            </div>
        </div>

        <div class="checkout-layout">
            <div class="card">
                <h3>Daftar Barang Dipilih</h3>
                <div id="list-keranjang"></div>
            </div>

            <div class="card summary-card">
                <h3>Ringkasan Pembayaran</h3>
                <div class="summary-line">
                    <span>Total Barang</span>
                    <strong id="summary-qty">0 item</strong>
                </div>
                <div class="summary-line total-line">
                    <span>Total Bayar</span>
                    <strong id="summary-total">Rp 0</strong>
                </div>

                <div class="form-group" style="margin-top: 18px;">
                    <label>Pilih Metode Pembayaran:</label>
                    <div class="payment-methods">
                        <label class="pay-option">
                            <input type="radio" name="metode_bayar" value="Bayar Langsung" checked onchange="toggleInfoMetode()">
                            <div>
                                <strong>Bayar Langsung</strong>
                                <small>Bayar tunai di loket Koperasi sekolah</small>
                            </div>
                        </label>
                        <label class="pay-option">
                            <input type="radio" name="metode_bayar" value="Transfer" onchange="toggleInfoMetode()">
                            <div>
                                <strong>Transfer Bank / E-Wallet</strong>
                                <small>Transfer dan unggah bukti pembayaran</small>
                            </div>
                        </label>
                    </div>
                </div>

                <div id="info-metode-box" class="info-box">
                    Setelah checkout, silakan menuju loket <strong>Koperasi</strong> dengan menunjukkan Kode Pesanan lalu klik tombol <strong>Konfirmasi Pembayaran</strong>
                </div>

                <button type="button" class="btn btn-success btn-block btn-lg" onclick="prosesCheckout()">
                    <span class="material-symbols-outlined icon-statis">checklist</span> Checkout Sekarang
                </button>
            </div>
        </div>
    </section>

    <!-- 3. HALAMAN PEMBAYARAN & KONFIRMASI (SISWA) -->
    <section id="page-pembayaran" class="page">
        <div class="top-bar">
            <div>
                <h2>Pembayaran & Status Pesanan Saya</h2>
                <p class="subtitle">Lakukan pembayaran sesuai metode yang dipilih dan kirim konfirmasi agar di-ACC oleh Admin</p>
            </div>
            <button type="button" class="btn btn-secondary" onclick="loadPesanan()">
                <span class="material-symbols-outlined icon-statis">refresh</span>
            </button>
        </div>

        <div id="list-pesanan-siswa"></div>
    </section>

    <!-- 4A. HALAMAN LOGIN -->
    <section id="page-login" class="page">
        <div class="auth-single-wrap">
            <div class="card auth-card">
                <div class="login-header">
                    <div class="login-icon">
                        <span class="material-symbols-outlined" style="font-size: 2.6rem; color: var(--primary);">account_circle</span>
                    </div>
                    <h2>Akses Akun Anda</h2>
                    <p>Silakan masuk menggunakan akun Koperasi Sekolah Anda</p>
                </div>

                <form id="form-login">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" id="login-username" placeholder="Masukkan username..." required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <div class="password-wrap">
                            <input type="password" id="login-password" placeholder="Masukkan password..." required>
                            <button type="button" class="toggle-pass-btn" onclick="togglePassword('login-password', this)" aria-label="Lihat Password">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk Sekarang</button>
                </form>

                <div class="auth-switch-footer">
                    Belum punya akun? <a href="#" onclick="event.preventDefault(); navigasi('register')">Daftar Akun Siswa di sini</a>
                </div>
            </div>
        </div>
    </section>

    <!-- 4B. HALAMAN DAFTAR AKUN -->
    <section id="page-register" class="page">
        <div class="auth-single-wrap">
            <div class="card auth-card">
                <div class="login-header">
                    <div class="login-icon">
                        <span class="material-symbols-outlined" style="font-size: 2.6rem; color: var(--success);">school</span>
                    </div>
                    <h2>Daftar Akun Baru</h2>
                    <p>Buat akun baru untuk berbelanja di Koperasi Sekolah</p>
                </div>

                <form id="form-register">
                    <div class="form-group">
                        <label>Nama Lengkap / Tampilan</label>
                        <input type="text" id="reg-nama" placeholder="Contoh: Roger Tarumingi" required>
                    </div>
                    <div class="form-group">
                        <label>Username (Min. 4 karakter)</label>
                        <input type="text" id="reg-username" minlength="4" placeholder="Contoh: roger22" required>
                    </div>
                    <div class="form-group">
                        <label>Password (Min. 5 karakter)</label>
                        <div class="password-wrap">
                            <input type="password" id="reg-password" minlength="5" placeholder="Buat password..." required>
                            <button type="button" class="toggle-pass-btn" onclick="togglePassword('reg-password', this)" aria-label="Lihat Password">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success btn-block btn-lg">Daftar Sekarang</button>
                </form>

                <div class="auth-switch-footer">
                    Sudah memiliki akun? <a href="#" onclick="event.preventDefault(); navigasi('login')">Masuk di sini</a>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. DASHBOARD ADMIN -->
    <section id="page-admin" class="page">
        <div class="top-bar no-print">
            <div>
                <h2>Panel Admin</h2>
                <p class="subtitle">Kelola pembayaran, produk & kategori, pembukuan, dan hak akses pengguna</p>
            </div>
        </div>

        <div class="admin-tabs no-print">
            <button type="button" class="admin-tab-btn active" onclick="switchAdminTab('acc', this)">ACC Pembayaran</button>
            <button type="button" class="admin-tab-btn" onclick="switchAdminTab('produk', this)">Produk & Kategori</button>
            <button type="button" class="admin-tab-btn" onclick="switchAdminTab('pembukuan', this)">Pembukuan</button>
            <button type="button" class="admin-tab-btn" onclick="switchAdminTab('users', this)">Kelola User</button>
        </div>

        <!-- TAB ADMIN 1: KELOLA & ACC PEMBAYARAN -->
        <div id="admin-sec-acc" class="admin-section active">
            <div class="card">
                <div class="card-header-flex">
                    <h3>Daftar Pembayaran Masuk</h3>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="loadPesanan()">
                        <span class="material-symbols-outlined icon-statis">refresh</span>
                    </button>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode & Waktu</th>
                                <th>Siswa</th>
                                <th>Barang Pesanan</th>
                                <th>Metode & Nominal</th>
                                <th>Bukti & Catatan</th>
                                <th>Status</th>
                                <th>Tindakan Admin</th>
                            </tr>
                        </thead>
                        <tbody id="tabel-admin-pesanan"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB ADMIN 2: KELOLA KATEGORI & PRODUK -->
        <div id="admin-sec-produk" class="admin-section hidden">
            <div class="admin-produk-grid">
                <div>
                    <div class="card" style="margin-bottom: 20px;">
                        <h3>Kelola Kategori Produk</h3>
                        <form id="form-tambah-kategori" class="form-row" style="margin-bottom: 14px;">
                            <input type="text" id="kat-nama-baru" placeholder="Nama kategori baru..." required>
                            <button type="submit" class="btn btn-primary">+ Tambah Kategori</button>
                        </form>
                        <div id="list-kategori-admin" class="kategori-chips"></div>
                    </div>

                    <div class="card">
                        <h3>Tambah Produk Baru</h3>
                        <form id="form-tambah-produk" enctype="multipart/form-data">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Kategori</label>
                                    <select id="prod-kategori" required></select>
                                </div>
                                <div class="form-group">
                                    <label>Kode Barang</label>
                                    <input type="text" id="prod-kode" placeholder="Contoh: ATK-03" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Nama Produk</label>
                                <input type="text" id="prod-nama" placeholder="Nama barang..." required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Harga (Rp)</label>
                                    <input type="number" id="prod-harga" min="100" placeholder="5000" required>
                                </div>
                                <div class="form-group">
                                    <label>Stok</label>
                                    <input type="number" id="prod-stok" min="1" placeholder="20" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Upload Gambar Produk (JPG/PNG/WEBP)</label>
                                <input type="file" id="prod-gambar-file" accept="image/png, image/jpeg, image/webp">
                            </div>
                            <div class="form-group">
                                <label>Atau Link URL Gambar (Opsional)</label>
                                <input type="text" id="prod-gambar-url" placeholder="https://... (kosongkan jika sudah upload file)">
                            </div>
                            <div class="form-group">
                                <label>Deskripsi Singkat</label>
                                <textarea id="prod-deskripsi" rows="2" placeholder="Keterangan produk..."></textarea>
                            </div>
                            <button type="submit" id="btn-tambah-produk" class="btn btn-primary btn-block">+ Simpan Produk</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <h3>Daftar Produk Koperasi</h3>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Gambar</th>
                                    <th>Kode & Nama</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tabel-admin-produk"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB ADMIN 3: PEMBUKUAN KEUANGAN -->
        <div id="admin-sec-pembukuan" class="admin-section hidden">
            <div class="rekap-grid">
                <div class="rekap-card">
                    <span>Total Pemasukan (Di-ACC)</span>
                    <strong id="buku-total-masuk" style="color: var(--success);">Rp 0</strong>
                </div>
                <div class="rekap-card">
                    <span>Tunai via Loket TU</span>
                    <strong id="buku-total-tu" style="color: var(--primary);">Rp 0</strong>
                </div>
                <div class="rekap-card">
                    <span>Masuk via Transfer</span>
                    <strong id="buku-total-transfer" style="color: #7c3aed;">Rp 0</strong>
                </div>
                <div class="rekap-card">
                    <span>Jumlah Transaksi Sah</span>
                    <strong id="buku-total-trx">0 Transaksi</strong>
                </div>
            </div>

            <div class="card">
                <div class="card-header-flex">
                    <h3>Buku Kas / Catatan Transaksi Koperasi</h3>
                    <div class="no-print" style="display:flex; gap:8px;">
                        <button type="button" class="btn btn-sm btn-secondary" onclick="loadPembukuan()">
                            <span class="material-symbols-outlined icon-statis">refresh</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">
                            <span class="material-symbols-outlined icon-statis">print</span>
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal & Waktu ACC</th>
                                <th>Kode Transaksi</th>
                                <th>Nama Siswa</th>
                                <th>Rincian Barang Terjual</th>
                                <th>Metode</th>
                                <th>Admin ACC</th>
                                <th>Nominal Masuk</th>
                            </tr>
                        </thead>
                        <tbody id="tabel-pembukuan"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB ADMIN 4: KELOLA USER & ROLE -->
        <div id="admin-sec-users" class="admin-section hidden">
            <div class="admin-produk-grid">
                <div class="card">
                    <h3>Tambah Pengguna Baru</h3>
                    <p class="subtitle" style="margin-bottom:14px;">Admin dapat membuat akun baru dan menentukan perannya sebagai Siswa atau Admin.</p>
                    <form id="form-admin-tambah-user">
                        <div class="form-group">
                            <label>Nama Lengkap / Tampilan</label>
                            <input type="text" id="adm-user-nama" placeholder="Contoh: Roger Tarumingi" required>
                        </div>
                        <div class="form-group">
                            <label>Username (Min. 4 karakter)</label>
                            <input type="text" id="adm-user-username" minlength="4" placeholder="Contoh: siti_tu" required>
                        </div>
                        <div class="form-group">
                            <label>Password (Min. 8 karakter)</label>
                            <input type="text" id="adm-user-password" minlength="8" placeholder="Buat password..." required>
                        </div>
                        <div class="form-group">
                            <label>Tetapkan Role</label>
                            <select id="adm-user-role" required>
                                <option value="siswa">Siswa</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">+ Tambah Pengguna</button>
                    </form>
                </div>

                <div class="card">
                    <div class="card-header-flex">
                        <h3>Daftar Seluruh Pengguna Terdaftar</h3>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="loadUsers()">
                            <span class="material-symbols-outlined icon-statis">refresh</span>
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Tampilan</th>
                                    <th>Username</th>
                                    <th>Role Saat Ini</th>
                                    <th>Ubah Role</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tabel-admin-users"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<!-- FOOTER COPYRIGHT -->
<footer class="site-footer no-print">
    <div class="container footer-flex">
        <div>
            <strong>&copy; 2026 Koperasi Sekolah — SMK XYZ</strong>
            <p>Sistem E-Business Terintegrasi • Proyek Pembelajaran Mata Kuliah E-Business System</p>
        </div>
    </div>
</footer>

<!-- MODAL KONFIRMASI PEMBAYARAN SISWA -->
<div id="modal-konfirmasi" class="modal hidden">
    <div class="modal-card">
        <button type="button" class="modal-close" onclick="tutupModalKonfirmasi()">&times;</button>
        <h3>Konfirmasi Pembayaran</h3>
        <div id="modal-konfirmasi-detail"></div>

        <div id="wrap-upload-bukti" class="form-group hidden" style="margin-top:14px;">
            <label>Upload Bukti Transfer <span style="color:var(--danger);">*</span></label>
            <input type="file" id="input-bukti-file" accept="image/png, image/jpeg, image/webp">
            <small style="color:var(--muted);">Format JPG/PNG/WEBP sebagai pendukung verifikasi Admin.</small>
        </div>

        <div class="form-group" style="margin-top:12px;">
            <label>Catatan Pembayaran (Opsional)</label>
            <input type="text" id="input-catatan-bayar" placeholder="Contoh: Sudah bayar ke loket Koperasi / Transfer a.n. Andi">
        </div>

        <button type="button" id="btn-submit-konfirmasi" class="btn btn-success btn-block btn-lg" onclick="kirimKonfirmasiSiswa()">
            <span class="material-symbols-outlined icon-statis">checklist</span> Kirim Konfirmasi
        </button>
    </div>
</div>

<!-- MODAL PREVIEW GAMBAR BUKTI TRANSFER -->
<div id="modal-bukti-preview" class="modal hidden">
    <div class="modal-card" style="max-width: 540px; text-align: center;">
        <button type="button" class="modal-close" onclick="tutupModalBukti()">&times;</button>
        <h3 style="margin-bottom: 12px;">Bukti Transfer</h3>
        <img id="img-bukti-preview" src="" alt="Bukti Transfer" style="max-width: 100%; max-height: 70vh; border-radius: 8px; border: 1px solid var(--border);">
    </div>
</div>

<!-- MODAL EDIT PRODUK ADMIN (HARGA, STOK & GAMBAR OPSIONAL) -->
<div id="modal-edit-produk" class="modal hidden">
    <div class="modal-card">
        <button type="button" class="modal-close" onclick="tutupModalEditProduk()">&times;</button>
        <h3>Edit Produk</h3>
        <p id="edit-prod-subtitle" class="subtitle" style="margin-bottom: 14px;"></p>

        <form id="form-edit-produk" enctype="multipart/form-data">
            <input type="hidden" id="edit-prod-id">
            <div class="edit-preview-box">
                <img id="edit-prod-preview" src="" alt="Preview">
                <small>Gambar produk saat ini. Biarkan kolom gambar di bawah kosong jika tidak ingin mengganti.</small>
            </div>

            <div class="form-group">
                <label>Nama Produk</label>
                <input type="text" id="edit-prod-nama" placeholder="Nama barang..." required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="number" id="edit-prod-harga" min="100" required>
                </div>
                <div class="form-group">
                    <label>Stok</label>
                    <input type="number" id="edit-prod-stok" min="0" required>
                </div>
            </div>

            <div class="form-group">
                <label>Ganti Gambar Produk (Opsional — JPG/PNG/WEBP)</label>
                <input type="file" id="edit-prod-gambar-file" accept="image/png, image/jpeg, image/webp">
            </div>

            <div class="form-group">
                <label>Atau Link URL Gambar Baru (Opsional)</label>
                <input type="text" id="edit-prod-gambar-url" placeholder="https://... (kosongkan jika tidak diganti)">
            </div>

            <div class="form-group">
                <label>Deskripsi Singkat</label>
                <textarea id="edit-prod-deskripsi" rows="2" placeholder="Keterangan produk..."></textarea>
            </div>

            <div class="modal-footer-actions">
                <button type="button" class="btn btn-secondary" onclick="tutupModalEditProduk()">Batal</button>
                <button type="submit" id="btn-simpan-edit-produk" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- CUSTOM MODAL NOTIFIKASI & KONFIRMASI (DINAMIS GIF) -->
<div id="custom-dialog" class="modal hidden" style="z-index: 999;">
    <div class="modal-card dialog-box">
        <div id="dialog-icon" class="dialog-icon"></div>
        <h3 id="dialog-title">Pemberitahuan</h3>
        <p id="dialog-message" class="dialog-msg"></p>
        <div id="dialog-actions" class="dialog-actions">
            <button type="button" id="dialog-btn-cancel" class="btn btn-secondary hidden">Batal</button>
            <button type="button" id="dialog-btn-ok" class="btn btn-primary">OK</button>
        </div>
    </div>
</div>

<script src="assets/app.js"></script>
</body>
</html>