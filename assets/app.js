// Sesuaikan path logo sekolah di sini (kosongkan string ini jika belum ada logo)
const LOGO_SEKOLAH = 'assets/img/logo_sekolah.png';

const state = { user: null, produk: [], kategori: [], keranjang: JSON.parse(localStorage.getItem('kop_cart_v5') || '[]'), pesananAktif: null };

// ===== Mode Malam (Dark Mode) =====
// Satu tombol di navbar (ada di semua "halaman" karena ini aplikasi satu-halaman/SPA),
// cuma gonta-ganti atribut data-theme di <html> lalu menyimpan pilihannya di localStorage.
// Tidak menyentuh fungsi/alur lain sama sekali, murni tampilan.
function terapkanModeMalam(aktif) {
    document.documentElement.setAttribute('data-theme', aktif ? 'dark' : 'light');
    localStorage.setItem('kop_tema', aktif ? 'dark' : 'light');
}
function toggleModeMalam() {
    const aktifSekarang = document.documentElement.getAttribute('data-theme') === 'dark';
    terapkanModeMalam(!aktifSekarang);
}
(function inisialisasiModeMalam() {
    const tersimpan = localStorage.getItem('kop_tema');
    terapkanModeMalam(tersimpan === 'dark');
})();

const $ = (id) => document.getElementById(id);
const formatRp = (n) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(n);
const defaultImg = 'https://placehold.co/400x300/e2e8f0/475569?text=Produk+Koperasi';
const getImg = (src) => (src && src.trim() !== '' ? src : defaultImg);
const iconStatis = (nama) => `<span class="material-symbols-outlined icon-statis">${nama}</span>`;

const SVG_EYE = {
    open: `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`,
    off: `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`
};

// ==================== DIALOG KUSTOM (NOTIFIKASI & KONFIRMASI, IKON GIF) ====================
// showAlert & showConfirm memakai elemen #custom-dialog yang sama, dibangun di atas satu fungsi inti.
function tampilkanDialog(pesan, { judul = '', tipe = 'info', showCancel = false, okText = 'OK' } = {}) {
    return new Promise((resolve) => {
        const modal = $('custom-dialog');
        const titleMap = { success: 'Berhasil', error: 'Perhatian', info: 'Informasi', warning: 'Konfirmasi' };

        $('dialog-icon').innerHTML = `<img src="assets/icon/${titleMap[tipe] ? tipe : 'info'}.gif?t=${Date.now()}" alt="${tipe}" class="dialog-gif">`;
        $('dialog-title').innerText = judul || titleMap[tipe] || 'Informasi';
        $('dialog-message').innerText = pesan;

        const btnCancel = $('dialog-btn-cancel'), btnOk = $('dialog-btn-ok');
        btnCancel.classList.toggle('hidden', !showCancel);
        btnOk.innerText = okText;
        btnOk.className = `btn ${tipe === 'error' ? 'btn-danger' : 'btn-primary'}`;

        modal.classList.remove('hidden');
        btnOk.focus();
        btnOk.onclick = () => { modal.classList.add('hidden'); resolve(true); };
        btnCancel.onclick = () => { modal.classList.add('hidden'); resolve(false); };
    });
}
const showAlert = (pesan, tipe = 'info', judul = '') => tampilkanDialog(pesan, { judul, tipe });
const showConfirm = (pesan, judul = 'Konfirmasi Tindakan') => tampilkanDialog(pesan, { judul, tipe: 'warning', showCancel: true, okText: 'Ya, Lanjutkan' });

// ==================== LOGO & API HELPER ====================

function terapkanLogoSekolah() {
    if (!LOGO_SEKOLAH) return;
    const cssPath = LOGO_SEKOLAH.startsWith('assets/') ? LOGO_SEKOLAH.replace('assets/', '') : LOGO_SEKOLAH;
    document.documentElement.style.setProperty('--logo-url', `url('${cssPath}')`);

    const brandIcon = document.querySelector('.brand-icon');
    if (!brandIcon) return;
    const img = new Image();
    img.src = LOGO_SEKOLAH;
    img.alt = 'Logo Sekolah';
    img.onload = () => { brandIcon.innerHTML = ''; brandIcon.appendChild(img); };
}

async function apiFetch(url, options = {}) {
    const res = await fetch(url, options);
    const text = await res.text();
    try { return JSON.parse(text); } catch { throw new Error(`Respons server tidak valid: ${text}`); }
}
const postJson = (url, data) => apiFetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });

// Form JSON sederhana (tanpa status tombol "sedang memproses") — dipakai utk register, tambah kategori, tambah user admin.
// onSuccess menerima (json, form, payload) — payload adalah data YANG SUDAH DIKIRIM, diambil sebelum form.reset().
function onSubmitJson(formId, url, getPayload, onSuccess) {
    $(formId).addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const payload = getPayload(form);
        const json = await postJson(url, payload);
        await showAlert(json.message, json.status === 'success' ? 'success' : 'error');
        if (json.status === 'success') { form.reset(); await onSuccess?.(json, form, payload); }
    });
}

// Form upload file (FormData) dgn tombol dibuat "sibuk" selama proses — dipakai utk tambah & edit produk.
function onSubmitForm(formId, url, buildFormData, { busy = 'Menyimpan...', onSuccess, errPrefix = 'Gagal memproses' } = {}) {
    $(formId).addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const btn = form.querySelector('button[type="submit"]');
        const idleHtml = btn.innerHTML;
        btn.disabled = true; btn.innerText = busy;
        try {
            const json = await apiFetch(url, { method: 'POST', body: buildFormData(form) });
            await showAlert(json.message, json.status === 'success' ? 'success' : 'error');
            if (json.status === 'success') await onSuccess?.(json, form);
        } catch (err) {
            await showAlert(`${errPrefix}: ${err.message}`, 'error');
        } finally {
            btn.disabled = false; btn.innerHTML = idleHtml;
        }
    });
}

// Konfirmasi lalu jalankan satu panggilan API (tanpa try/catch — sama seperti perilaku asal) — dipakai utk hapus/ubah status.
async function konfirmasiAksi(pesan, apiCall, ...reloads) {
    if (!await showConfirm(pesan)) return;
    const json = await apiCall();
    await showAlert(json.message, json.status === 'success' ? 'success' : 'error');
    if (json.status === 'success') reloads.forEach((fn) => fn());
}

async function init() {
    // try/catch di sini sengaja ditambahkan: jika salah satu langkah di atas gagal
    // (misalnya error tak terduga), katalog produk & kategori tetap akan dicoba dimuat,
    // tidak ikut berhenti total seperti sebelumnya.
    try { terapkanLogoSekolah(); } catch (e) { console.error('Gagal menerapkan logo sekolah:', e); }
    try { await cekSesi(); } catch (e) { console.error('Gagal cek sesi:', e); }
    await loadProduk();
    updateCartUI();
}

async function navigasi(pageId) {
    tutupModalDetail();
    if ((pageId === 'keranjang' || pageId === 'pembayaran') && state.user?.role !== 'siswa') {
        await showAlert('Silakan masuk sebagai Siswa terlebih dahulu.', 'error');
        pageId = 'login';
    }
    document.querySelector('.nav-links')?.classList.toggle('hidden', ['login', 'register'].includes(pageId));
    document.querySelectorAll('.page').forEach((p) => p.classList.remove('active'));
    document.querySelectorAll('.nav-btn').forEach((b) => b.classList.remove('active'));
    $(`page-${pageId}`)?.classList.add('active');
    document.querySelector(`.nav-btn[data-page="${pageId}"]`)?.classList.add('active');
    if (pageId === 'pembayaran' || pageId === 'admin') loadPesanan();
}

// ==================== AUTENTIKASI ====================

function togglePassword(inputId, btnEl) {
    const input = $(inputId);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btnEl.innerHTML = isHidden ? SVG_EYE.off : SVG_EYE.open;
}

async function cekSesi() {
    state.user = (await apiFetch('api/auth.php?action=check')).user;
    updateAuthUI();
}

function updateAuthUI() {
    const isAdmin = state.user?.role === 'admin', isSiswa = state.user?.role === 'siswa';
    const roleLabel = isAdmin ? 'Admin' : 'Siswa';

    document.querySelectorAll('.admin-only').forEach((el) => el.classList.toggle('hidden', !isAdmin));
    document.querySelectorAll('.siswa-logged-in').forEach((el) => el.classList.toggle('hidden', !isSiswa));

    $('auth-area').innerHTML = state.user
        ? `<div class="user-badge-info" title="${state.user.nama_tampilan} (${roleLabel})">
            ${iconStatis('account_circle')}
            <div class="user-meta"><strong class="user-name-text">${state.user.nama_tampilan}</strong><span class="user-role-text">${roleLabel}</span></div>
        </div>
        <button type="button" class="btn btn-danger" onclick="logout()">${iconStatis('logout')}</button>`
        : `<button type="button" class="btn btn-outline-primary" onclick="navigasi('login')">Masuk</button>
        <button type="button" class="btn btn-primary" onclick="navigasi('register')">Daftar</button>`;

    renderKatalog();
}

const isiAkun = (u, p) => { $('login-username').value = u; $('login-password').value = p; };

$('form-login').addEventListener('submit', async (e) => {
    e.preventDefault();
    const json = await postJson('api/auth.php?action=login', { username: $('login-username').value, password: $('login-password').value });

    if (json.status === 'success') {
        state.user = json.user;
        updateAuthUI();
        e.target.reset();
        await showAlert(`Selamat datang, ${state.user.nama_tampilan}! Anda berhasil masuk.`, 'success', 'Login Berhasil');
        navigasi(state.user.role === 'admin' ? 'admin' : 'katalog');
    } else {
        await showAlert(json.message, 'error', 'Gagal Masuk');
    }
});

onSubmitJson('form-register', 'api/auth.php?action=register', () => ({
    nama_tampilan: $('reg-nama').value,
    username: $('reg-username').value,
    password: $('reg-password').value
}), (json, form, payload) => {
    $('login-username').value = payload.username;
    navigasi('login');
});

async function logout() {
    if (!await showConfirm('Apakah Anda yakin ingin keluar dari akun ini?', 'Konfirmasi Keluar')) return;
    tutupModalDetail();
    await apiFetch('api/auth.php?action=logout');
    state.user = null;
    updateAuthUI();
    navigasi('katalog');
}

// ==================== KATALOG & KERANJANG ====================

async function loadProduk() {
    const json = await apiFetch('api/produk.php?action=read_all');
    if (json.status !== 'success') return;

    state.produk = json.produk;
    state.kategori = json.kategori;
    sinkronKeranjang();
    renderDropdownKategori();
    renderKatalog();
    renderAdminProduk();
    renderAdminKategori();
}

// Menyelaraskan keranjang (yang tersimpan permanen di localStorage) dengan data produk
// terbaru dari server setiap kali produk dimuat/diperbarui. Ini mencegah "produk hantu"
// (produk yang sudah dihapus / stoknya habis di database) tetap muncul di keranjang siswa,
// karena sebelumnya keranjang hanya menyimpan salinan nama & harga produk saat ditambahkan,
// tanpa pernah divalidasi ulang terhadap database.
function sinkronKeranjang() {
    if (state.keranjang.length === 0) return;
    const jumlahSebelum = state.keranjang.length;

    state.keranjang = state.keranjang
        .map((item) => {
            const p = state.produk.find((prod) => prod.id == item.id);
            if (!p || p.stok <= 0) return null; // produk sudah dihapus / habis stok
            return {
                ...item,
                nama_produk: p.nama_produk, // ikut sinkron jika nama/harga diubah admin
                harga: parseInt(p.harga),
                qty: Math.min(item.qty, p.stok) // jaga-jaga jika stok berkurang
            };
        })
        .filter(Boolean);

    if (state.keranjang.length !== jumlahSebelum) {
        simpanKeranjang();
    }
}

function renderDropdownKategori() {
    const options = state.kategori.map((k) => `<option value="${k.id}">${k.nama_kategori}</option>`).join('');
    $('filter-kategori').innerHTML = `<option value="all">Semua Kategori</option>${options}`;
    $('prod-kategori').innerHTML = options;
}

function toggleClearPencarian(inputEl) {
    $('btn-clear-pencarian')?.classList.toggle('hidden', !inputEl.value);
}

function clearPencarian() {
    const input = $('cari-produk');
    input.value = '';
    toggleClearPencarian(input);
    input.focus();
    renderKatalog();
}

function renderKatalog() {
    const kat = $('filter-kategori').value;
    const key = $('cari-produk').value.toLowerCase();
    const list = state.produk.filter((p) => (kat === 'all' || p.kategori_id == kat) && p.nama_produk.toLowerCase().includes(key));

    $('grid-katalog').innerHTML = list.map((p) => `
        <div class="produk-card" onclick="bukaDetailProduk(${p.id})" title="Klik untuk melihat detail produk">
            <div class="produk-img-wrap">
                <img src="${getImg(p.gambar)}" alt="${p.nama_produk}" onerror="this.src='${defaultImg}'">
                <span class="stok-pill">Stok: ${p.stok}</span>
            </div>
            <div class="produk-body">
                <div>
                    <span class="kat-tag">${p.nama_kategori}</span>
                    <h3 class="produk-title">${p.nama_produk}</h3>
                    <p class="produk-desc">${p.deskripsi || 'Produk koperasi sekolah.'}</p>
                </div>
                <div class="produk-footer"><span class="produk-price">${formatRp(p.harga)}</span></div>
            </div>
        </div>
    `).join('');
}

async function tambahKeranjang(id) {
    if (!state.user) { await showAlert('Anda belum masuk! Silakan Login atau Daftar akun Siswa terlebih dahulu untuk memilih barang.', 'error'); return navigasi('login'); }
    if (state.user.role !== 'siswa') return showAlert('Akun Admin Koperasi tidak dapat melakukan pembelian.', 'error');

    const p = state.produk.find((item) => item.id == id);
    if (!p || p.stok <= 0) return;

    const ada = state.keranjang.find((c) => c.id == id);
    if (ada) {
        if (ada.qty + 1 > p.stok) return showAlert('Jumlah melebihi sisa stok!', 'error');
        ada.qty++;
    } else {
        state.keranjang.push({ id: p.id, nama_produk: p.nama_produk, harga: parseInt(p.harga), qty: 1, checked: true });
    }
    simpanKeranjang();
    await showAlert(`"${p.nama_produk}" berhasil masuk keranjang.`, 'success', 'Masuk Keranjang');
}

async function ubahQty(idx, delta) {
    const item = state.keranjang[idx];
    const p = state.produk.find((prod) => prod.id == item.id);
    const baru = item.qty + delta;

    if (baru <= 0) state.keranjang.splice(idx, 1);
    else if (p && baru <= p.stok) item.qty = baru;
    else await showAlert('Stok tidak mencukupi.', 'error');

    simpanKeranjang();
}

function simpanKeranjang() {
    localStorage.setItem('kop_cart_v5', JSON.stringify(state.keranjang));
    updateCartUI();
}

const isCek = (item) => item.checked !== false;

function toggleCekItem(idx) {
    state.keranjang[idx].checked = !isCek(state.keranjang[idx]);
    simpanKeranjang();
}

function toggleCekSemua(cb) {
    state.keranjang.forEach((item) => { item.checked = cb.checked; });
    simpanKeranjang();
}

function updateCartUI() {
    const totalQty = state.keranjang.reduce((s, i) => s + i.qty, 0);
    const terpilih = state.keranjang.filter(isCek);
    const totalQtyTerpilih = terpilih.reduce((s, i) => s + i.qty, 0);
    const totalHargaTerpilih = terpilih.reduce((s, i) => s + i.harga * i.qty, 0);

    $('cart-badge').innerText = totalQty;
    $('summary-qty').innerText = `${totalQtyTerpilih} item`;
    $('summary-total').innerText = formatRp(totalHargaTerpilih);

    const listEl = $('list-keranjang');
    if (state.keranjang.length === 0) {
        listEl.innerHTML = '<p style="color:var(--muted);">Keranjang masih kosong. Silakan pilih produk dari katalog.</p>';
        return;
    }

    const semuaTercentang = state.keranjang.every(isCek);
    listEl.innerHTML = `
        <table>
            <thead><tr>
                <th><input type="checkbox" onchange="toggleCekSemua(this)" ${semuaTercentang ? 'checked' : ''}></th>
                <th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th>
            </tr></thead>
            <tbody>
                ${state.keranjang.map((item, idx) => `
                    <tr>
                        <td><input type="checkbox" onchange="toggleCekItem(${idx})" ${isCek(item) ? 'checked' : ''}></td>
                        <td><strong>${item.nama_produk}</strong></td>
                        <td>${formatRp(item.harga)}</td>
                        <td>
                            <span class="qty-stepper">
                                <button type="button" class="btn btn-sm btn-secondary" onclick="ubahQty(${idx}, -1)">-</button>
                                <strong style="margin:0 8px;">${item.qty}</strong>
                                <button type="button" class="btn btn-sm btn-secondary" onclick="ubahQty(${idx}, 1)">+</button>
                            </span>
                        </td>
                        <td>${formatRp(item.harga * item.qty)}</td>
                    </tr>
                `).join('')}
            </tbody>
        </table>
    `;
}

function toggleInfoMetode() {
    const metode = document.querySelector('input[name="metode_bayar"]:checked').value;
    $('info-metode-box').innerHTML = metode === 'Bayar Langsung'
        ? `Setelah checkout, silakan menuju loket <strong>Koperasi</strong> dengan menunjukkan Kode Pesanan lalu klik tombol <strong>Konfirmasi Pembayaran</strong>.`
        : `Silakan transfer ke <strong>Bank Bang 1234-5678-90 (a.n. Koperasi SMK XYZ)</strong> sesuai total tagihan, lalu <strong>unggah bukti transfer</strong> saat konfirmasi.`;
}

async function prosesCheckout() {
    if (state.user?.role !== 'siswa') { await showAlert('Silakan login menggunakan akun Siswa terlebih dahulu untuk checkout.', 'error'); return navigasi('login'); }
    if (state.keranjang.length === 0) return showAlert('Keranjang belanja Anda masih kosong.', 'error');

    const terpilih = state.keranjang.filter(isCek);
    if (terpilih.length === 0) return showAlert('Pilih minimal satu barang yang ingin di-checkout.', 'error');

    const metode = document.querySelector('input[name="metode_bayar"]:checked').value;
    const json = await postJson('api/pesanan.php?action=checkout', { items: terpilih, metode_pembayaran: metode });

    if (json.status === 'success') {
        state.keranjang = state.keranjang.filter((i) => !isCek(i));
        simpanKeranjang();
        await loadProduk();
        navigasi('pembayaran');
        bukaModalKonfirmasi(json.pesanan);
    } else {
        await showAlert(json.message, 'error');
    }
}

// ==================== PEMBAYARAN & UPLOAD BUKTI TRANSFER ====================

function bukaModalKonfirmasi(pesanan) {
    state.pesananAktif = pesanan;
    const isTransfer = pesanan.metode_pembayaran === 'Transfer';

    $('wrap-upload-bukti').classList.toggle('hidden', !isTransfer);
    $('input-bukti-file').value = '';
    $('input-catatan-bayar').value = '';

    const instruksi = isTransfer
        ? 'Transfer ke <strong>Rekening Koperasi: 1234-5678-90 (Bank Simulasi)</strong> lalu unggah bukti transfer di bawah ini.'
        : 'Bayar tunai langsung di loket <strong>Koperasi</strong> sekolah dengan menunjukkan Kode Pesanan.';

    $('modal-konfirmasi-detail').innerHTML = `
        <div class="info-box" style="margin-top:12px;">
            <p>Kode Pesanan: <strong>${pesanan.kode_pesanan}</strong></p>
            <p>Metode: <strong>${pesanan.metode_pembayaran}</strong></p>
            <p>Total Tagihan: <strong style="font-size:1.15rem;">${formatRp(pesanan.total_nominal)}</strong></p>
            <hr style="margin:8px 0; border:0; border-top:1px solid #bfdbfe;">
            <p>${instruksi}</p>
        </div>
    `;
    $('modal-konfirmasi').classList.remove('hidden');
}

const tutupModalKonfirmasi = () => $('modal-konfirmasi').classList.add('hidden');
const tutupModalBukti = () => $('modal-bukti-preview').classList.add('hidden');
const lihatBukti = (url) => { $('img-bukti-preview').src = url; $('modal-bukti-preview').classList.remove('hidden'); };

async function kirimKonfirmasiSiswa() {
    if (!state.pesananAktif) return;

    const isTransfer = state.pesananAktif.metode_pembayaran === 'Transfer';
    const fileInput = $('input-bukti-file');
    if (isTransfer && fileInput.files.length === 0) return showAlert('Silakan upload bukti transfer terlebih dahulu!', 'error');

    const btn = $('btn-submit-konfirmasi');
    btn.disabled = true;
    btn.innerText = 'Mengirim Konfirmasi...';

    try {
        const formData = new FormData();
        formData.append('pesanan_id', state.pesananAktif.id);
        formData.append('catatan', $('input-catatan-bayar').value);
        if (isTransfer && fileInput.files.length > 0) formData.append('bukti_transfer', fileInput.files[0]);

        const json = await apiFetch('api/pesanan.php?action=konfirmasi_siswa', { method: 'POST', body: formData });
        await showAlert(json.message, json.status === 'success' ? 'success' : 'error');
        if (json.status === 'success') { tutupModalKonfirmasi(); await loadPesanan(); }
    } catch (err) {
        await showAlert(`Gagal mengirim konfirmasi: ${err.message}`, 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = `${iconStatis('checklist')} Kirim Konfirmasi`;
    }
}

async function loadPesanan() {
    if (!state.user) return;
    const json = await apiFetch('api/pesanan.php?action=list');
    if (json.status !== 'success') return;

    if (state.user.role === 'siswa') {
        const wrap = $('list-pesanan-siswa');
        if (!wrap) return;
        wrap.innerHTML = json.data.length === 0
            ? '<div class="card"><p>Belum ada transaksi pemesanan.</p></div>'
            : json.data.map((o) => {
                const stClass = 'st-' + o.status_pembayaran.split(' ')[0];
                const orderJson = JSON.stringify(o).replace(/'/g, "&#39;");
                return `
                    <div class="order-card">
                        <div class="order-top">
                            <div><strong>${o.kode_pesanan}</strong> &bull; <small style="color:var(--muted);">${o.created_at}</small></div>
                            <span class="status-badge ${stClass}">${o.status_pembayaran}</span>
                        </div>
                        <div class="order-mid">
                            <p><strong>Barang:</strong> ${o.items.map((i) => `${i.nama_produk} (${i.qty}x)`).join(', ')}</p>
                            <p><strong>Metode Pembayaran:</strong> ${o.metode_pembayaran}</p>
                            ${o.catatan_konfirmasi ? `<p><small>Catatan: "${o.catatan_konfirmasi}"</small></p>` : ''}
                            ${o.bukti_transfer ? `<p style="margin-top:8px;"><button type="button" class="btn btn-sm btn-lihat-bukti" onclick="lihatBukti('${o.bukti_transfer}')">${iconStatis('receipt')} Lihat Bukti Transfer</button></p>` : ''}
                        </div>
                        <div class="order-bot">
                            <span>Total: <strong style="font-size:1.1rem; color:var(--primary);">${formatRp(o.total_nominal)}</strong></span>
                            ${o.status_pembayaran === 'Belum Konfirmasi' ? `
                                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                    <button type="button" class="btn btn-danger" onclick="batalkanPesananSiswa(${o.id}, '${o.kode_pesanan}')">${iconStatis('block')}</button>
                                    <button type="button" class="btn btn-primary" onclick='bukaModalKonfirmasi(${orderJson})'>${iconStatis('payments')} Konfirmasi</button>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                `;
            }).join('');
    } else if (state.user.role === 'admin') {
        const tbody = $('tabel-admin-pesanan');
        if (!tbody) return;
        tbody.innerHTML = json.data.length === 0
            ? '<tr><td colspan="7" style="text-align:center; color:var(--muted);">Belum ada pesanan masuk.</td></tr>'
            : json.data.map((o) => {
                const stClass = 'st-' + o.status_pembayaran.split(' ')[0];
                const aksiMap = {
                    'Belum Konfirmasi': `<small style="color:var(--muted); font-style:italic;">Menunggu konfirmasi siswa</small>`,
                    'Menunggu ACC Admin': `
                        <div style="display:inline-flex; align-items:center; gap:6px; white-space:nowrap;">
                            <button type="button" class="btn btn-sm btn-success" onclick="keputusanAdmin(${o.id}, 'Sudah Di-ACC')">${iconStatis('checklist')} ACC</button>
                            <button type="button" class="btn btn-sm btn-danger" onclick="keputusanAdmin(${o.id}, 'Ditolak')">${iconStatis('block')}</button>
                        </div>`
                };
                return `
                    <tr>
                        <td><strong>${o.kode_pesanan}</strong><br><small>${o.created_at}</small></td>
                        <td>${o.nama_tampilan}</td>
                        <td>${o.items.map((i) => `${i.nama_produk} (${i.qty}x)`).join('<br>')}</td>
                        <td><strong>${formatRp(o.total_nominal)}</strong><br><small>${o.metode_pembayaran}</small></td>
                        <td>
                            ${o.bukti_transfer ? `<button type="button" class="btn btn-sm btn-lihat-bukti" style="margin-bottom:4px;" onclick="lihatBukti('${o.bukti_transfer}')">${iconStatis('receipt')} Lihat bukti</button><br>` : ''}
                            <small>${o.catatan_konfirmasi ? `"${o.catatan_konfirmasi}"` : '-'}</small>
                        </td>
                        <td><span class="status-badge ${stClass}">${o.status_pembayaran}</span></td>
                        <td>${aksiMap[o.status_pembayaran] || `<small style="color:var(--muted);">Selesai diproses</small>`}</td>
                    </tr>
                `;
            }).join('');
    }
}

async function batalkanPesananSiswa(pesananId, kodePesanan) {
    if (!await showConfirm(`Yakin ingin membatalkan pesanan "${kodePesanan}"? Pesanan akan dihapus dan stok produk dikembalikan.`, 'Peringatan Pembatalan')) return;
    try {
        const json = await postJson('api/pesanan.php?action=batal_siswa', { pesanan_id: pesananId });
        await showAlert(json.message, json.status === 'success' ? 'success' : 'error');
        if (json.status === 'success') { await loadPesanan(); await loadProduk(); }
    } catch (err) {
        await showAlert(`Gagal membatalkan pesanan: ${err.message}`, 'error');
    }
}

// ==================== PANEL ADMIN ====================

function switchAdminTab(tabName, btnEl) {
    document.querySelectorAll('.admin-tab-btn').forEach((b) => b.classList.remove('active'));
    btnEl.classList.add('active');
    ['acc', 'produk', 'pembukuan', 'users'].forEach((sec) => $(`admin-sec-${sec}`).classList.toggle('hidden', sec !== tabName));
    if (tabName === 'pembukuan') loadPembukuan();
    if (tabName === 'users') loadUsers();
}

// Kelola User
async function loadUsers() {
    const json = await apiFetch('api/users.php?action=list');
    if (json.status !== 'success') return;

    $('tabel-admin-users').innerHTML = json.data.map((u) => {
        const isSelf = state.user && u.id == state.user.id;
        const badgeRole = u.role === 'admin'
            ? `<span class="status-badge role-admin">${iconStatis('shield_person')} Admin</span>`
            : `<span class="status-badge role-siswa">${iconStatis('school')} Siswa</span>`;

        return `
            <tr>
                <td><strong>${u.nama_tampilan}</strong> ${isSelf ? '<small style="color:var(--primary);">(Anda)</small>' : ''}</td>
                <td><code>${u.username}</code></td>
                <td>${badgeRole}</td>
                <td>${isSelf ? '<small style="color:var(--muted);">Akun Aktif</small>' : `
                    <select style="padding:5px 8px; font-size:0.84rem; width:auto;" onchange="ubahRoleUser(${u.id}, this.value)">
                        <option value="siswa" ${u.role === 'siswa' ? 'selected' : ''}>Siswa</option>
                        <option value="admin" ${u.role === 'admin' ? 'selected' : ''}>Admin</option>
                    </select>`}
                </td>
                <td>${isSelf ? '-' : `<button type="button" class="btn btn-sm btn-danger" onclick="hapusUser(${u.id}, '${u.nama_tampilan}')">${iconStatis('delete')}</button>`}</td>
            </tr>
        `;
    }).join('');
}

onSubmitJson('form-admin-tambah-user', 'api/users.php?action=create', () => ({
    nama_tampilan: $('adm-user-nama').value,
    username: $('adm-user-username').value,
    password: $('adm-user-password').value,
    role: $('adm-user-role').value
}), () => loadUsers());

async function ubahRoleUser(userId, role) {
    const json = await postJson('api/users.php?action=change_role', { user_id: userId, role });
    await showAlert(json.message, json.status === 'success' ? 'success' : 'error');
    loadUsers();
}

const hapusUser = (userId, nama) => konfirmasiAksi(`Yakin ingin menghapus akun "${nama}"?`, () => apiFetch(`api/users.php?action=delete&id=${userId}`), loadUsers);

// Pembukuan
async function loadPembukuan() {
    const json = await apiFetch('api/pembukuan.php?action=list');
    if (json.status !== 'success') return;

    $('buku-total-masuk').innerText = formatRp(json.ringkasan.total_pemasukan);
    $('buku-total-tu').innerText = formatRp(json.ringkasan.total_tunai_tu);
    $('buku-total-transfer').innerText = formatRp(json.ringkasan.total_transfer);
    $('buku-total-trx').innerText = `${json.ringkasan.total_transaksi} Transaksi`;

    $('tabel-pembukuan').innerHTML = json.data.length === 0
        ? '<tr><td colspan="8" style="text-align:center; color:var(--muted);">Belum ada transaksi yang tercatat.</td></tr>'
        : json.data.map((row, idx) => `
            <tr>
                <td>${idx + 1}</td>
                <td>${row.tanggal_catat}</td>
                <td><strong>${row.kode_pesanan}</strong></td>
                <td>${row.nama_siswa}</td>
                <td>${row.keterangan}</td>
                <td>${row.metode_pembayaran}</td>
                <td>${row.admin_acc}</td>
                <td><strong style="color:var(--success);">${formatRp(row.nominal_masuk)}</strong></td>
            </tr>
        `).join('');
}

// Kategori & Produk Admin
function renderAdminKategori() {
    $('list-kategori-admin').innerHTML = state.kategori.map((k) => `
        <span class="kat-chip">${k.nama_kategori}<button type="button" title="Hapus Kategori" onclick="hapusKategori(${k.id}, '${k.nama_kategori}')">&times;</button></span>
    `).join('');
}

onSubmitJson('form-tambah-kategori', 'api/produk.php?action=create_kategori', () => ({ nama_kategori: $('kat-nama-baru').value }), () => loadProduk());

const hapusKategori = (id, nama) => konfirmasiAksi(`Hapus kategori "${nama}"?`, () => apiFetch(`api/produk.php?action=delete_kategori&id=${id}`), loadProduk);
const keputusanAdmin = (pesananId, keputusan) => konfirmasiAksi(`Ubah status pembayaran menjadi "${keputusan}"?`, () => postJson('api/pesanan.php?action=acc_admin', { pesanan_id: pesananId, keputusan }), loadPesanan, loadProduk);

function renderAdminProduk() {
    $('tabel-admin-produk').innerHTML = state.produk.map((p) => `
        <tr>
            <td><img src="${getImg(p.gambar)}" class="thumb-admin" onerror="this.src='${defaultImg}'"></td>
            <td><strong>${p.kode_produk}</strong><br>${p.nama_produk}</td>
            <td>${p.nama_kategori}</td>
            <td><strong>${formatRp(p.harga)}</strong></td>
            <td>${p.stok}</td>
            <td>
                <div style="display:flex; gap:6px;">
                    <button type="button" class="btn btn-sm btn-warning" onclick="bukaModalEditProduk(${p.id})">${iconStatis('edit')}</button>
                    <button type="button" class="btn btn-sm btn-danger" onclick="hapusProduk(${p.id}, '${p.nama_produk}')">${iconStatis('delete')}</button>
                </div>
            </td>
        </tr>
    `).join('');
}

function bukaModalEditProduk(id) {
    const p = state.produk.find((item) => item.id == id);
    if (!p) return;

    $('edit-prod-id').value = p.id;
    $('edit-prod-subtitle').innerText = `${p.kode_produk} — ${p.nama_produk} (${p.nama_kategori})`;
    $('edit-prod-preview').src = getImg(p.gambar);
    $('edit-prod-nama').value = p.nama_produk;
    $('edit-prod-harga').value = p.harga;
    $('edit-prod-stok').value = p.stok;
    $('edit-prod-gambar-file').value = '';
    $('edit-prod-gambar-url').value = '';
    $('edit-prod-deskripsi').value = p.deskripsi || '';

    $('modal-edit-produk').classList.remove('hidden');
}

const tutupModalEditProduk = () => $('modal-edit-produk').classList.add('hidden');

onSubmitForm('form-edit-produk', 'api/produk.php?action=update_produk', () => {
    const fd = new FormData();
    fd.append('id', $('edit-prod-id').value);
    fd.append('nama_produk', $('edit-prod-nama').value);
    fd.append('harga', $('edit-prod-harga').value);
    fd.append('stok', $('edit-prod-stok').value);
    fd.append('gambar_url', $('edit-prod-gambar-url').value);
    fd.append('deskripsi', $('edit-prod-deskripsi').value);
    if ($('edit-prod-gambar-file').files.length > 0) fd.append('gambar_file', $('edit-prod-gambar-file').files[0]);
    return fd;
}, { busy: 'Menyimpan...', errPrefix: 'Gagal memperbarui produk', onSuccess: () => { tutupModalEditProduk(); loadProduk(); } });

onSubmitForm('form-tambah-produk', 'api/produk.php?action=create_produk', (form) => {
    const fd = new FormData();
    fd.append('kode_produk', $('prod-kode').value);
    fd.append('kategori_id', $('prod-kategori').value);
    fd.append('nama_produk', $('prod-nama').value);
    fd.append('harga', $('prod-harga').value);
    fd.append('stok', $('prod-stok').value);
    fd.append('gambar_url', $('prod-gambar-url').value);
    fd.append('deskripsi', $('prod-deskripsi').value);
    if ($('prod-gambar-file').files.length > 0) fd.append('gambar_file', $('prod-gambar-file').files[0]);
    return fd;
}, { busy: 'Menyimpan Produk...', errPrefix: 'Gagal menambahkan produk', onSuccess: (json, form) => { form.reset(); loadProduk(); } });

const hapusProduk = (id, nama) => konfirmasiAksi(`Hapus produk "${nama}"?`, () => apiFetch(`api/produk.php?action=delete_produk&id=${id}`), loadProduk);

// ==================== KUNCI SCROLL HALAMAN SAAT POP-UP (MODAL) TERBUKA ====================
// Begitu ada elemen .modal yang terlihat (class "hidden" dilepas), halaman utama di
// belakangnya dikunci (body.modal-open -> overflow:hidden) agar tidak ikut tergulir;
// yang bisa digulir hanya isi pop-up itu sendiri. Dipasang via MutationObserver supaya
// tidak perlu menyentuh satu per satu fungsi buka/tutup modal yang sudah ada.
function setupModalScrollLock() {
    const perbaruiKunciScroll = () => {
        const adaModalTerbuka = Array.from(document.querySelectorAll('.modal'))
            .some((m) => !m.classList.contains('hidden'));
        document.body.classList.toggle('modal-open', adaModalTerbuka);
    };
    const observer = new MutationObserver(perbaruiKunciScroll);
    document.querySelectorAll('.modal').forEach((m) => {
        observer.observe(m, { attributes: true, attributeFilter: ['class'] });
    });
    perbaruiKunciScroll();
}
setupModalScrollLock();

init();

// ==================== POP-UP DETAIL PRODUK, PEMESANAN & TAMBAH STOK ====================

let produkDetailId = null;

function bukaDetailProduk(id) {
    const p = state.produk.find((item) => item.id == id);
    if (!p) return;

    produkDetailId = p.id;
    const stok = parseInt(p.stok, 10) || 0;
    const harga = parseInt(p.harga, 10) || 0;
    const habis = stok <= 0;
    const isAdmin = state.user?.role === 'admin';

    const keranjangItem = state.keranjang.find((c) => c.id == p.id);
    const sudahDiKeranjang = keranjangItem ? keranjangItem.qty : 0;
    const maksBisaPesan = Math.max(0, stok - sudahDiKeranjang);

    const bagianSiswa = !habis ? (maksBisaPesan > 0 ? `
        <label style="margin-bottom:6px;">Jumlah Pesanan ${sudahDiKeranjang > 0 ? `<small style="color:var(--muted); font-weight:400;">(Sudah di keranjang: ${sudahDiKeranjang})</small>` : ''}:</label>
        <div class="detail-qty-control">
            <button type="button" class="btn btn-secondary btn-qty" onclick="ubahQtyDetail(-1, ${maksBisaPesan}, ${harga})">-</button>
            <input type="number" id="detail-qty" value="1" min="1" max="${maksBisaPesan}" oninput="hitungSubtotalDetail(${maksBisaPesan}, ${harga})">
            <button type="button" class="btn btn-secondary btn-qty" onclick="ubahQtyDetail(1, ${maksBisaPesan}, ${harga})">+</button>
        </div>
        <div class="detail-subtotal-box"><span>Subtotal Pesanan:</span><strong id="detail-subtotal">${formatRp(harga)}</strong></div>
        <div class="detail-action-btns">
            <button type="button" class="btn btn-outline-primary" onclick="prosesPesanDariDetail(false)">${iconStatis('add_shopping_cart')} + Keranjang</button>
            <button type="button" class="btn btn-primary" onclick="prosesPesanDariDetail(true)">${iconStatis('shopping_bag')} Checkout</button>
        </div>
    ` : `
        <div class="info-box" style="margin-bottom:10px;">Seluruh sisa stok produk ini sudah berada di dalam keranjang Anda.</div>
        <button type="button" class="btn btn-primary btn-block" onclick="tutupModalDetail(); navigasi('keranjang');">Lihat Keranjang</button>
    `) : `<button type="button" class="btn btn-secondary btn-block" disabled>Stok Produk Habis</button>`;

    const bagianAdmin = `
        <label style="margin-bottom:6px; color: var(--success);">${iconStatis('inventory')} Jumlah Tambah Stok (Admin):</label>
        <div class="detail-qty-control">
            <button type="button" class="btn btn-secondary btn-qty" onclick="ubahStokAdminDetail(-1, ${stok})">-</button>
            <input type="number" id="detail-tambah-stok" value="1" min="1" oninput="hitungPreviewStokAdmin(${stok})">
            <button type="button" class="btn btn-secondary btn-qty" onclick="ubahStokAdminDetail(1, ${stok})">+</button>
        </div>
        <div class="detail-subtotal-box detail-stok-preview-box"><span>Total Stok Setelah Ditambah:</span><strong id="detail-total-stok-baru">${stok + 1} unit</strong></div>
        <button type="button" id="btn-simpan-stok-cepat" class="btn btn-success btn-block" onclick="simpanTambahStokCepat(${p.id})">${iconStatis('inventory')} Simpan Tambah Stok</button>
    `;

    $('konten-detail-produk').innerHTML = `
        <div class="detail-produk-grid">
            <div class="detail-produk-img"><img src="${getImg(p.gambar)}" alt="${p.nama_produk}" onerror="this.src='${defaultImg}'"></div>
            <div class="detail-produk-info">
                <span class="kat-tag">${p.nama_kategori} &bull; ${p.kode_produk}</span>
                <h3>${p.nama_produk}</h3>
                <div class="detail-harga">${formatRp(harga)}</div>
                <div class="detail-stok ${habis ? 'habis' : ''}">Sisa Stok Saat Ini: <strong>${habis ? 'Habis (0 unit)' : stok + ' unit'}</strong></div>
                <div class="detail-desc-box"><strong>Deskripsi Produk:</strong><br>${p.deskripsi || 'Produk kebutuhan sekolah yang tersedia di Koperasi Sekolah.'}</div>
                ${isAdmin ? bagianAdmin : bagianSiswa}
            </div>
        </div>
    `;
    $('modal-detail-produk').classList.remove('hidden');
}

const tutupModalDetail = () => { $('modal-detail-produk')?.classList.add('hidden'); produkDetailId = null; };

// Naik/turun angka via tombol +/- (selalu clamp & tulis balik ke input) — dipakai utk qty pesanan & tambah stok admin
function stepperInput(inputId, delta, min, max) {
    const input = $(inputId);
    if (!input) return null;
    const val = Math.min(Math.max((parseInt(input.value, 10) || min) + delta, min), max);
    input.value = val;
    return val;
}
function ubahQtyDetail(delta, maxQty, harga) { stepperInput('detail-qty', delta, 1, maxQty); hitungSubtotalDetail(maxQty, harga); }
function ubahStokAdminDetail(delta, stokSaatIni) { stepperInput('detail-tambah-stok', delta, 1, Infinity); hitungPreviewStokAdmin(stokSaatIni); }

// Hitung ulang saat input diketik manual (oninput) — hanya menulis balik ke input saat batas terlampaui, sama seperti versi asal
function hitungSubtotalDetail(maxQty, harga) {
    const input = $('detail-qty');
    if (!input) return;
    let val = parseInt(input.value, 10) || 1;
    if (val < 1) val = 1;
    if (val > maxQty) { val = maxQty; input.value = maxQty; }
    $('detail-subtotal').innerText = formatRp(val * harga);
}
function hitungPreviewStokAdmin(stokSaatIni) {
    const input = $('detail-tambah-stok');
    if (!input) return;
    let val = parseInt(input.value, 10) || 1;
    if (val < 1) { val = 1; input.value = 1; }
    $('detail-total-stok-baru').innerText = `${stokSaatIni + val} unit`;
}

async function prosesPesanDariDetail(langsungCheckout) {
    if (!state.user) { tutupModalDetail(); await showAlert('Anda belum masuk! Silakan Login atau Daftar akun Siswa terlebih dahulu untuk memesan barang.', 'error'); return navigasi('login'); }
    if (state.user.role !== 'siswa') return showAlert('Akun Admin Koperasi tidak dapat melakukan pembelian.', 'error');

    const p = state.produk.find((item) => item.id == produkDetailId);
    if (!p || p.stok <= 0) return;

    const qty = parseInt($('detail-qty').value, 10) || 1;
    const ada = state.keranjang.find((c) => c.id == p.id);
    const qtySekarang = ada ? ada.qty : 0;

    if (qtySekarang + qty > p.stok) return showAlert('Jumlah pesanan melebihi sisa stok yang tersedia!', 'error');

    if (ada) ada.qty += qty;
    else state.keranjang.push({ id: p.id, nama_produk: p.nama_produk, harga: parseInt(p.harga), qty, checked: true });

    simpanKeranjang();
    tutupModalDetail();

    if (langsungCheckout) navigasi('keranjang');
    else await showAlert(`${qty}x "${p.nama_produk}" berhasil ditambahkan ke keranjang.`, 'success', 'Masuk Keranjang');
}

async function simpanTambahStokCepat(id) {
    const p = state.produk.find((item) => item.id == id);
    if (!p) return;

    const tambahan = parseInt($('detail-tambah-stok').value, 10);
    if (isNaN(tambahan) || tambahan < 1) return showAlert('Masukkan jumlah tambahan stok minimal 1.', 'error');

    const btn = $('btn-simpan-stok-cepat');
    btn.disabled = true;
    btn.innerText = 'Menyimpan...';

    try {
        // Memakai endpoint "update_stok" (bukan "update_produk") karena di sini hanya
        // menambah stok, tidak mengubah nama/deskripsi produk. "update_produk" mewajibkan
        // nama_produk diisi (nama hanya boleh diubah dari Panel Admin), sehingga sebelumnya
        // selalu gagal dengan pesan "Nama produk tidak boleh kosong..." saat dipakai di sini.
        const json = await postJson('api/produk.php?action=update_stok', {
            id: p.id,
            harga: parseInt(p.harga, 10),
            stok: (parseInt(p.stok, 10) || 0) + tambahan
        });
        await showAlert(json.message, json.status === 'success' ? 'success' : 'error');
        if (json.status === 'success') { await loadProduk(); bukaDetailProduk(id); }
    } catch (err) {
        await showAlert(`Gagal memperbarui stok: ${err.message}`, 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = `${iconStatis('inventory')} Simpan Tambah Stok`;
    }
}