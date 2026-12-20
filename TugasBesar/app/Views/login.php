<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login — MaintEx</title>
  <link rel="stylesheet" href="<?= base_url('assets/css/login.css') ?>" />
</head>
<body>
  <div class="auth-wrapper">
    <!-- CARD LOGIN -->
    <div class="auth-card" id="loginCard">
      <div class="brand-header">
        <h1>MaintEx</h1>
        <p>Sistem Manajemen Pemeliharaan Mesin Tekstil</p>
        <span class="machine-badge">Toyota JAT 810 E &amp; JAT 910 E</span>
      </div>

      <div class="alert-box" id="loginAlert"></div>

      <form id="loginForm" novalidate>
        <div class="form-group">
          <label for="loginEmail">Email</label>
          <input type="email" id="loginEmail" placeholder="Masukkan email terdaftar" />
          <span class="status-msg empty-text">Email masih kosong.</span>
          <span class="status-msg error-text" id="loginEmailError">Format email tidak valid.</span>
        </div>

        <div class="form-group">
          <label for="loginPass">Password</label>
          <div class="password-wrapper">
            <input type="password" id="loginPass" placeholder="••••••••" />
            <button type="button" class="toggle-password" id="toggleLoginPass" aria-label="Tampilkan password" title="Tampilkan password">
              <svg class="icon-eye" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
              <svg class="icon-eye-off hidden" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-5.94"></path>
                <path d="M9.9 4.24A10.94 10.94 0 0 1 12 5c7 0 11 7 11 7a21.82 21.82 0 0 1-3.17 4.19"></path>
                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                <line x1="1" y1="1" x2="23" y2="23"></line>
              </svg>
            </button>
          </div>
          <span class="status-msg empty-text">Password belum diisi.</span>
          <span class="status-msg error-text" id="loginPassError">Password salah.</span>
        </div>

        <button type="submit" class="btn-primary">Masuk ke Dashboard</button>
      </form>

      <p class="switch-text">Akses khusus akun terdaftar. Hubungi Admin Utama untuk pembuatan akun.</p>
      <p class="footer-copy">&copy; 2026 MaintEx. Toyota Textile Machinery.</p>
    </div>
  </div>

  <script>
    const BASE_URL = "<?= rtrim(base_url(), '/') . '/' ?>";
  </script>
  <script src="<?= base_url('assets/js/login.js') ?>"></script>
</body>
</html>
