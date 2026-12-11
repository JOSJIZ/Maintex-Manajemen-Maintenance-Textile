// Koordinat Kantor: Gedung Rektorat ULBI, Jl. Sariasih No. 54, Bandung
const KANTOR_LAT = -6.87310;
const KANTOR_LON = 107.57679;
const MAX_RADIUS_METER = 10000;

let dalamRadius = false;
let streamKamera = null;

// 1. Jam Digital Real-time
function updateJam() {
    const now = new Date();
    const el = document.getElementById('jamDigital');
    if (el) {
        el.textContent = now.toLocaleTimeString('id-ID');
    }
}
setInterval(updateJam, 1000);
updateJam();

// 2. Hitung Jarak Haversine (dalam meter)
function hitungJarakMeter(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
        Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

// 3. Pelacakan Lokasi GPS Real-Time
function mulaiPelacakanLokasi() {
    const inputLokasi = document.getElementById('lokasi');
    const statusRadius = document.getElementById('statusRadius');
    if (!inputLokasi || !statusRadius) return;

    if (!navigator.geolocation) {
        inputLokasi.value = 'Browser tidak mendukung GPS';
        statusRadius.textContent = 'GPS tidak didukung di browser ini.';
        statusRadius.className = 'radius-info radius-fail';
        return;
    }

    navigator.geolocation.watchPosition(
        (pos) => {
            const lat = pos.coords.latitude;
            const lon = pos.coords.longitude;
            const jarak = hitungJarakMeter(lat, lon, KANTOR_LAT, KANTOR_LON);

            inputLokasi.value = `${lat.toFixed(6)}, ${lon.toFixed(6)}`;

            if (jarak <= MAX_RADIUS_METER) {
                dalamRadius = true;
                statusRadius.textContent = `Dalam jangkauan (${Math.round(jarak)} m dari ULBI Rektorat - Maks. ${MAX_RADIUS_METER} m)`;
                statusRadius.className = 'radius-info radius-ok';
            } else {
                dalamRadius = false;
                statusRadius.textContent = `Di luar jangkauan (${Math.round(jarak)} m dari ULBI Rektorat - Maks. ${MAX_RADIUS_METER} m)`;
                statusRadius.className = 'radius-info radius-fail';
            }
        },
        () => {
            dalamRadius = false;
            inputLokasi.value = 'Izin lokasi ditolak / tidak tersedia';
            statusRadius.textContent = 'Aktifkan izin lokasi GPS untuk melakukan absensi.';
            statusRadius.className = 'radius-info radius-fail';
        },
        {
            enableHighAccuracy: true,
            maximumAge: 0,
            timeout: 10000
        }
    );
}

// 4. Kamera Depan untuk Foto Wajah
async function mulaiKameraDepan() {
    const video = document.getElementById('videoKamera');
    const statusKamera = document.getElementById('statusKamera');
    if (!video || !statusKamera) return;

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        statusKamera.textContent = 'Kamera tidak didukung di browser ini.';
        return;
    }

    try {
        streamKamera = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user' },
            audio: false
        });
        video.srcObject = streamKamera;
        statusKamera.textContent = 'Kamera depan aktif. Silakan klik "Ambil Foto Wajah".';
    } catch (err) {
        statusKamera.textContent = 'Gagal mengakses kamera depan. Pastikan izin kamera diizinkan.';
    }
}

function setupKamera() {
    const video = document.getElementById('videoKamera');
    const canvas = document.getElementById('canvasFoto');
    const preview = document.getElementById('previewFoto');
    const inputFoto = document.getElementById('foto_wajah');
    const btnAmbil = document.getElementById('btnAmbilFoto');
    const btnUlang = document.getElementById('btnUlangFoto');
    const statusKamera = document.getElementById('statusKamera');
    if (!video || !btnAmbil) return;

    mulaiKameraDepan();

    btnAmbil.addEventListener('click', () => {
        if (!streamKamera) {
            alert('Kamera depan belum aktif.');
            return;
        }
        canvas.width = video.videoWidth || 640;
        canvas.height = video.videoHeight || 480;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
        inputFoto.value = dataUrl;

        preview.src = dataUrl;
        preview.style.display = 'block';
        video.style.display = 'none';
        btnAmbil.style.display = 'none';
        btnUlang.style.display = 'inline-block';
        statusKamera.textContent = 'Foto wajah berhasil diambil.';
    });

    btnUlang.addEventListener('click', () => {
        inputFoto.value = '';
        preview.style.display = 'none';
        video.style.display = 'block';
        btnAmbil.style.display = 'inline-block';
        btnUlang.style.display = 'none';
        statusKamera.textContent = 'Silakan ambil ulang foto wajah Anda.';
    });
}

// 5. Validasi Form Sebelum Submit
function setupFormValidasi() {
    const form = document.getElementById('formAbsensi');
    if (!form) return;

    form.addEventListener('submit', (e) => {
        const foto = document.getElementById('foto_wajah').value;
        if (!dalamRadius) {
            e.preventDefault();
            alert(`Lokasi Anda berada di luar radius maksimal ${MAX_RADIUS_METER} meter dari Gedung Rektorat ULBI!`);
            return;
        }
        if (!foto) {
            e.preventDefault();
            alert('Silakan ambil foto wajah menggunakan kamera depan terlebih dahulu!');
        }
    });
}

// 6. Tampilkan Pesan Alert dari Parameter URL (setelah redirect)
function tampilkanPesanUrl() {
    const params = new URLSearchParams(window.location.search);
    const tipe = params.get('status');
    const teks = params.get('msg');
    const alertBox = document.getElementById('alertBox');

    if (tipe && teks && alertBox) {
        alertBox.className = `alert alert-${tipe}`;
        alertBox.textContent = teks;
        alertBox.style.display = 'block';
        window.history.replaceState({}, document.title, window.location.pathname);
    }
}

// Helper: Buat Link Buka Gambar (.jpg) tanpa menampilkan gambar langsung
function buatLinkFoto(fotoMasuk, fotoPulang) {
    const links = [];
    if (fotoMasuk) {
        links.push(`<a href="${escapeHtml(fotoMasuk)}" target="_blank" class="foto-link">Masuk.jpg</a>`);
    }
    if (fotoPulang) {
        links.push(`<a href="${escapeHtml(fotoPulang)}" target="_blank" class="foto-link">Pulang.jpg</a>`);
    }
    return links.length > 0 ? links.join(' ') : '-';
}

// 7. Muat Log Kehadiran Hari Ini (Maksimal 5 Data) untuk index.html
async function muatLogHariIni() {
    const tbody = document.getElementById('tbodyLogHariIni');
    const judul = document.getElementById('judulLogHariIni');
    if (!tbody) return;

    try {
        const res = await fetch('proses_absen.php?mode=hari_ini');
        const result = await res.json();

        if (result.tanggal_label && judul) {
            judul.textContent = `Log Kehadiran Hari Ini (${result.tanggal_label})`;
        }

        if (!result.data || result.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center-muted">Belum ada data absensi hari ini.</td></tr>';
            return;
        }

        tbody.innerHTML = result.data.map((row) => {
            const badgeClass = row.status_kehadiran === 'Hadir' ? 'bg-hadir' : 'bg-terlambat';
            const linkFoto = buatLinkFoto(row.foto_masuk, row.foto_pulang);
            return `
                <tr>
                    <td>${escapeHtml(row.nip)}</td>
                    <td>${escapeHtml(row.nama_lengkap)}</td>
                    <td>${escapeHtml(row.waktu_masuk_fmt)}</td>
                    <td>${escapeHtml(row.waktu_pulang_fmt)}</td>
                    <td>${linkFoto}</td>
                    <td><span class="badge ${badgeClass}">${escapeHtml(row.status_kehadiran)}</span></td>
                </tr>
            `;
        }).join('');
    } catch (err) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center-muted">Gagal memuat log kehadiran.</td></tr>';
    }
}

// 8. Muat Riwayat Log Kehadiran (Maksimal 5 per halaman) untuk riwayat.html
async function muatRiwayat(halaman = 1, tanggal = '') {
    const tbody = document.getElementById('tbodyRiwayat');
    const pagination = document.getElementById('paginationRiwayat');
    if (!tbody || !pagination) return;

    try {
        const url = `proses_absen.php?mode=riwayat&halaman=${halaman}&tanggal=${encodeURIComponent(tanggal)}`;
        const res = await fetch(url);
        const result = await res.json();

        if (!result.data || result.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center-muted">Tidak ada data log kehadiran.</td></tr>';
        } else {
            tbody.innerHTML = result.data.map((row) => {
                const badgeClass = row.status_kehadiran === 'Hadir' ? 'bg-hadir' : 'bg-terlambat';
                const linkFoto = buatLinkFoto(row.foto_masuk, row.foto_pulang);
                return `
                    <tr>
                        <td>${escapeHtml(row.tanggal_fmt)}</td>
                        <td>${escapeHtml(row.nip)}</td>
                        <td>${escapeHtml(row.nama_lengkap)}</td>
                        <td>${escapeHtml(row.waktu_masuk_fmt)}</td>
                        <td>${escapeHtml(row.waktu_pulang_fmt)}</td>
                        <td>${escapeHtml(row.lokasi_masuk)}</td>
                        <td>${linkFoto}</td>
                        <td><span class="badge ${badgeClass}">${escapeHtml(row.status_kehadiran)}</span></td>
                    </tr>
                `;
            }).join('');
        }

        let pagHtml = '';
        if (result.halaman > 1) {
            pagHtml += `<button type="button" class="page-btn" onclick="muatRiwayat(${result.halaman - 1}, '${escapeHtml(tanggal)}')">&larr; Sebelumnya</button>`;
        }
        pagHtml += `<span class="page-info">Halaman ${result.halaman} dari ${result.total_halaman}</span>`;
        if (result.halaman < result.total_halaman) {
            pagHtml += `<button type="button" class="page-btn" onclick="muatRiwayat(${result.halaman + 1}, '${escapeHtml(tanggal)}')">Lihat Selengkapnya &rarr;</button>`;
        }
        pagination.innerHTML = pagHtml;
    } catch (err) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center-muted">Gagal memuat riwayat absensi.</td></tr>';
    }
}

// 9. Riwayat Login Karyawan (form tetap kosong di awal, admin tidak pernah disimpan)
function setupHalamanLogin() {
    const formLogin = document.getElementById('formLogin');
    if (!formLogin) return;

    const inputNip = document.getElementById('login_nip');
    const inputPass = document.getElementById('login_password');
    const boxRiwayat = document.getElementById('riwayatLoginBox');
    const listRiwayat = document.getElementById('daftarRiwayatLogin');
    const btnHapus = document.getElementById('btnHapusRiwayatLogin');

    // Pastikan tampilan awal kosong
    inputNip.value = '';
    inputPass.value = '';

    const storageKey = 'riwayat_login_tpm';
    let riwayat = [];
    try {
        riwayat = JSON.parse(localStorage.getItem(storageKey)) || [];
    } catch (e) {
        riwayat = [];
    }

    // Tampilkan tombol riwayat hanya untuk akun karyawan yang sudah berhasil login
    if (riwayat.length > 0) {
        boxRiwayat.style.display = 'block';
        listRiwayat.innerHTML = riwayat.map((item, idx) => `
            <button type="button" class="login-history-chip" data-idx="${idx}">
                ${escapeHtml(item.nip)}
            </button>
        `).join('');

        listRiwayat.querySelectorAll('.login-history-chip').forEach((btn) => {
            btn.addEventListener('click', () => {
                const item = riwayat[Number(btn.dataset.idx)];
                if (item) {
                    inputNip.value = item.nip;
                    inputPass.value = item.password;
                }
            });
        });
    }

    if (btnHapus) {
        btnHapus.addEventListener('click', () => {
            localStorage.removeItem(storageKey);
            boxRiwayat.style.display = 'none';
            inputNip.value = '';
            inputPass.value = '';
        });
    }

    // Simpan sementara di sessionStorage; hanya dipindahkan ke localStorage jika login sukses & bukan admin
    formLogin.addEventListener('submit', () => {
        const nipVal = inputNip.value.trim();
        const passVal = inputPass.value;
        if (nipVal && passVal) {
            sessionStorage.setItem('pending_login_tpm', JSON.stringify({ nip: nipVal, password: passVal }));
        }
    });
}

// 10. Cek Sesi Login & Hak Akses Admin di index.html / riwayat.html
async function cekSesiPengguna() {
    try {
        const res = await fetch('proses_login.php?mode=cek_session');
        const data = await res.json();

        if (!data.logged_in) {
            sessionStorage.removeItem('pending_login_tpm');
            window.location.href = 'login.html';
            return null;
        }

        // Jika login baru saja berhasil dan bukan admin, simpan ke riwayat login karyawan
        const pendingRaw = sessionStorage.getItem('pending_login_tpm');
        if (pendingRaw) {
            sessionStorage.removeItem('pending_login_tpm');
            if (data.user && data.user.role !== 'admin') {
                try {
                    const pending = JSON.parse(pendingRaw);
                    const storageKey = 'riwayat_login_tpm';
                    const lama = JSON.parse(localStorage.getItem(storageKey)) || [];
                    const baru = [{ nip: pending.nip, password: pending.password }];
                    lama.forEach((item) => {
                        if (item.nip !== pending.nip) baru.push(item);
                    });
                    localStorage.setItem(storageKey, JSON.stringify(baru.slice(0, 5)));
                } catch (e) {}
            }
        }

        const infoEl = document.getElementById('infoUserLogin');
        if (infoEl && data.user) {
            const roleLabel = data.user.role === 'admin' ? 'Admin' : 'Karyawan';
            infoEl.innerHTML = `Login sebagai: <strong>${escapeHtml(data.user.nama_lengkap)}</strong> (${escapeHtml(data.user.nip)} - ${roleLabel})`;
        }

        // Tampilkan tombol Kelola Data Karyawan hanya untuk Admin
        const menuAdmin = document.getElementById('menuAdminWrap');
        if (menuAdmin && data.user && data.user.role === 'admin') {
            menuAdmin.style.display = 'block';
        }

        // Jika bukan admin, otomatis isi NIP di form absensi
        const inputNipAbsen = document.getElementById('nip');
        if (inputNipAbsen && data.user && data.user.role !== 'admin') {
            inputNipAbsen.value = data.user.nip;
            inputNipAbsen.readOnly = true;
        }

        return data.user;
    } catch (err) {
        return null;
    }
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

document.addEventListener('DOMContentLoaded', async () => {
    tampilkanPesanUrl();

    // Halaman Login (login.html)
    if (document.getElementById('formLogin')) {
        setupHalamanLogin();
        return;
    }

    // Halaman 1 (index.html) & Halaman 2 (riwayat.html) wajib login
    const user = await cekSesiPengguna();
    if (!user) return;

    if (document.getElementById('formAbsensi')) {
        mulaiPelacakanLokasi();
        setupKamera();
        setupFormValidasi();
        muatLogHariIni();
    }

    if (document.getElementById('tbodyRiwayat')) {
        muatRiwayat(1, '');

        const formFilter = document.getElementById('formFilterRiwayat');
        if (formFilter) {
            formFilter.addEventListener('submit', (e) => {
                e.preventDefault();
                const tgl = document.getElementById('filterTanggal').value;
                muatRiwayat(1, tgl);
            });
        }

        const btnReset = document.getElementById('btnResetTanggal');
        if (btnReset) {
            btnReset.addEventListener('click', () => {
                document.getElementById('filterTanggal').value = '';
                muatRiwayat(1, '');
            });
        }
    }
});