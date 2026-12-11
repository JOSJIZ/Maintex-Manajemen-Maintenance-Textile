<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem Absensi - PT. Teuku Persada Makmur</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container" style="max-width: 480px;">
    <div class="company-header">
        <div class="company-name">PT. Teuku Persada Makmur</div>
        <div class="company-location">Sistem Absensi & Manajemen Karyawan</div>
    </div>

    <div class="card">
        <h2>Login Akun</h2>

        <div id="alertBox" class="alert" style="display: none;"></div>

        <form id="formLogin" action="proses_login.php" method="POST" autocomplete="off">
            <div class="form-group">
                <label for="login_nip">Email / Username</label>
                <input type="text" id="login_nip" name="nip" placeholder="Masukkan Email atau admin" required autocomplete="off">
            </div>

            <div class="form-group">
                <label for="login_password">Password</label>
                <input type="password" id="login_password" name="password" placeholder="Masukkan password" required autocomplete="new-password">
            </div>

            <button type="submit" class="btn-in" style="width: 100%; margin-top: 8px;">Login</button>
        </form>

        <div id="riwayatLoginBox" class="login-history-box" style="display: none;">
            <div class="login-history-header">
                <span>Riwayat Login Karyawan (Klik untuk isi):</span>
                <button type="button" id="btnHapusRiwayatLogin" class="btn-clear-history">Hapus</button>
            </div>
            <div id="daftarRiwayatLogin" class="login-history-list"></div>
        </div>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>