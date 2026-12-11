<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Absensi Kehadiran - PT. Teuku Persada Makmur</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="company-header">
        <div class="company-name">PT. Teuku Persada Makmur</div>
        <div class="company-location">Lokasi Kantor: Gedung Rektorat ULBI (Radius Maks. 100 Meter)</div>
    </div>

    <div class="user-bar">
        <span id="infoUserLogin">Memuat sesi...</span>
        <a href="proses_login.php?logout=1" class="btn-logout">Logout</a>
    </div>

    <div class="card">
        <h2>Absensi Kehadiran Karyawan</h2>
        <div class="clock" id="jamDigital">00:00:00</div>

        <div id="alertBox" class="alert" style="display: none;"></div>

        <form id="formAbsensi" action="proses_absen.php" method="POST">
            <div class="form-group">
                <label for="nip">Nomor Induk Pegawai (NIP)</label>
                <input type="text" id="nip" name="nip" placeholder="Contoh: EMP001 atau EMP002" required autocomplete="off">
            </div>

            <div class="form-group">
                <label for="lokasi">Lokasi Real-Time (GPS)</label>
                <input type="text" id="lokasi" name="lokasi" readonly placeholder="Mendeteksi lokasi GPS secara real-time...">
                <div id="statusRadius" class="radius-info radius-wait">Menunggu sinyal GPS...</div>
            </div>

            <div class="form-group">
                <label>Foto Wajah (Kamera Depan)</label>
                <div class="camera-box">
                    <video id="videoKamera" autoplay playsinline muted></video>
                    <canvas id="canvasFoto" style="display: none;"></canvas>
                    <img id="previewFoto" alt="Preview Foto Wajah" style="display: none;">
                </div>
                <input type="hidden" id="foto_wajah" name="foto_wajah" required>
                <div class="camera-actions">
                    <button type="button" id="btnAmbilFoto" class="btn-cam">Ambil Foto Wajah</button>
                    <button type="button" id="btnUlangFoto" class="btn-cam-reset" style="display: none;">Foto Ulang</button>
                </div>
                <div id="statusKamera" class="camera-status">Mengaktifkan kamera depan...</div>
            </div>

            <div class="btn-group">
                <button type="submit" name="aksi" value="checkin" class="btn-in">Check-In (Masuk)</button>
                <button type="submit" name="aksi" value="checkout" class="btn-out">Check-Out (Pulang)</button>
            </div>
        </form>
    </div>

    <div class="top-actions" id="menuAdminWrap" style="display: none;">
        <a href="karyawan.php" class="nav-link-btn">
            Kelola Data Karyawan &rarr;
        </a>
    </div>

    <div class="card">
        <h3 id="judulLogHariIni">Log Kehadiran Hari Ini</h3>
        <table>
            <thead>
                <tr>
                    <th>NIP</th>
                    <th>Nama</th>
                    <th>Masuk</th>
                    <th>Pulang</th>
                    <th>Foto</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="tbodyLogHariIni">
                <tr>
                    <td colspan="6" class="text-center-muted">Memuat data absensi hari ini...</td>
                </tr>
            </tbody>
        </table>
        <div class="see-more-wrap">
            <a href="riwayat.html" class="btn-see-more">Lihat Selengkapnya &rarr;</a>
        </div>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>