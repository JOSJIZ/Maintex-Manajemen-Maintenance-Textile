<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Log Kehadiran - PT. Teuku Persada Makmur</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="company-header">
        <div class="company-name">PT. Teuku Persada Makmur</div>
        <div class="company-location">Riwayat Log Kehadiran Karyawan</div>
    </div>

    <div class="user-bar">
        <span id="infoUserLogin">Memuat sesi...</span>
        <a href="proses_login.php?logout=1" class="btn-logout">Logout</a>
    </div>

    <div class="nav-bar">
        <h2>Riwayat Log Kehadiran</h2>
        <a href="index.html">&larr; Kembali ke Form Absensi</a>
    </div>

    <div class="card">
        <form id="formFilterRiwayat" class="filter-bar">
            <div class="form-group">
                <label for="filterTanggal">Filter Tanggal (Kemarin / Sebelumnya)</label>
                <input type="date" id="filterTanggal" name="tanggal">
            </div>
            <button type="submit" class="btn-simpan" style="margin-top: 0;">Tampilkan</button>
            <button type="button" id="btnResetTanggal" class="btn-batal" style="margin-left: 0; border: none; cursor: pointer;">Reset</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>NIP</th>
                    <th>Nama</th>
                    <th>Masuk</th>
                    <th>Pulang</th>
                    <th>Lokasi</th>
                    <th>Foto</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="tbodyRiwayat">
                <tr>
                    <td colspan="8" class="text-center-muted">Memuat riwayat absensi...</td>
                </tr>
            </tbody>
        </table>

        <div class="pagination" id="paginationRiwayat"></div>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>