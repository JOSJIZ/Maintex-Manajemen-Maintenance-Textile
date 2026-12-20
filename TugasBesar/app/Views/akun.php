<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Pendaftaran &amp; Akun — MaintEx</title>
  <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>" />
</head>
<body>
  <div class="app-shell">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="sidebar-nav" id="sidebarNav">
      <div>
        <div class="sidebar-brand">
          <div class="sidebar-logo">MX</div>
          <div>
            <div class="sidebar-brand-title">MAINTEX</div>
            <div class="sidebar-brand-sub">Area Admin Utama</div>
          </div>
        </div>

        <div class="sidebar-hint-box">
          &#8594; Navigasi cepat monitoring mesin, keuangan, laporan &amp; akun
        </div>

        <nav class="nav-list">
          <a href="<?= base_url('dashboard') ?>" class="nav-item">
            <span class="nav-icon">&#127968;</span>
            <span class="nav-text">
              <strong>Dasbor Mesin</strong>
              <small>Monitoring JAT 810 E &amp; 910 E</small>
            </span>
          </a>

          <a href="<?= base_url('keuangan') ?>" class="nav-item">
            <span class="nav-icon">&#128176;</span>
            <span class="nav-text">
              <strong>Keuangan &amp; Stok</strong>
              <small>Pengeluaran, Pembelian &amp; Rusak</small>
            </span>
          </a>

          <a href="<?= base_url('statistik') ?>" class="nav-item">
            <span class="nav-icon">&#128202;</span>
            <span class="nav-text">
              <strong>Statistik &amp; Laporan</strong>
              <small>Grafik Produksi, Gudang &amp; Excel</small>
            </span>
          </a>

          <a href="<?= base_url('laporan') ?>" class="nav-item">
            <span class="nav-icon">&#128196;</span>
            <span class="nav-text">
              <strong>Laporan Admin</strong>
              <small>Mesin &amp; pengajuan barang</small>
            </span>
          </a>

          <a href="<?= base_url('akun') ?>" class="nav-item active">
            <span class="nav-icon">&#128101;</span>
            <span class="nav-text">
              <strong>Pendaftaran &amp; Akun</strong>
              <small>Peran, status &amp; pemantauan akun</small>
            </span>
          </a>

          <button type="button" class="nav-item" id="navLogout">
            <span class="nav-icon">&#128682;</span>
            <span class="nav-text">
              <strong>Keluar</strong>
              <small>Akhiri sesi pengguna</small>
            </span>
          </button>
        </nav>
      </div>

      <div class="sidebar-footer">
        MaintEx Loom Control &bull; Sesi Aktif
      </div>
    </aside>

    <div class="main-content">
      <main class="admin-page">
        <header class="admin-header">
          <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">&#9776;</button>
            <div>
              <p class="eyebrow">AREA ADMIN UTAMA</p>
              <h1>MaintEx — Pendaftaran &amp; Pemantauan Akun</h1>
              <p>Kelola identitas, peran, status blokir, dan sesi yang sedang aktif.</p>
            </div>
          </div>
          <div class="user-actions">
            <button type="button" class="button button-muted" id="logoutBtn">Keluar</button>
          </div>
        </header>

        <section class="admin-panel">
          <div class="panel-heading">
            <div>
              <h2 id="accountFormTitle">Daftarkan akun</h2>
              <p>Peran Admin Utama hanya diberikan kepada orang yang berwenang.</p>
            </div>
          </div>
          <form class="account-form" id="accountForm">
            <input type="hidden" id="accountId" />
            <label>
              Nama lengkap
              <input type="text" id="accountName" maxlength="160" required />
            </label>
            <label>
              Email
              <input type="email" id="accountEmail" maxlength="190" required />
            </label>
            <label>
              Jenis kelamin
              <select id="accountGender">
                <option value="">Pilih jenis kelamin</option>
                <option value="Laki-laki">Laki-laki</option>
                <option value="Perempuan">Perempuan</option>
                <option value="Lainnya">Lainnya</option>
              </select>
            </label>
            <label>
              Nomor telepon
              <input type="tel" id="accountPhone" maxlength="40" />
            </label>
            <label class="form-wide">
              Alamat
              <textarea id="accountAddress" rows="2" maxlength="1000"></textarea>
            </label>
            <label>
              Peran akun
              <select id="accountRole" required>
                <option value="operator">Operator</option>
                <option value="admin_gudang">Admin Gudang</option>
                <option value="viewer">Penonton (lihat saja)</option>
                <option value="admin">Admin Utama</option>
              </select>
            </label>
            <label>
              Kata sandi <span id="passwordHint">(minimal 8 karakter)</span>
              <input type="password" id="accountPassword" minlength="8" autocomplete="new-password" />
            </label>
            <div class="form-actions form-wide">
              <button type="submit" class="button button-primary" id="saveAccountBtn">Daftarkan akun</button>
              <button type="button" class="button button-muted hidden" id="cancelEditBtn">Batal mengedit</button>
            </div>
          </form>
        </section>

        <section class="admin-panel">
          <div class="panel-heading">
            <div>
              <h2>Akun terdaftar</h2>
              <p>Data identitas dan peran akun yang sudah terdaftar.</p>
            </div>
            <span class="count-badge" id="accountCount">0 akun</span>
          </div>
          <div class="table-scroll account-table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Nama &amp; kontak</th>
                  <th>Jenis kelamin</th>
                  <th>Alamat</th>
                  <th>Peran</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody id="accountTable"></tbody>
            </table>
          </div>
          <button type="button" class="button button-more hidden" id="toggleAccounts"></button>
        </section>

        <section class="admin-panel">
          <div class="panel-heading">
            <div>
              <h2>Pemantauan sesi aktif</h2>
              <p>Daftar diperbarui otomatis. Sesi dianggap aktif jika mengirim tanda aktif dalam 2 menit terakhir.</p>
            </div>
            <span class="count-badge" id="activeCount">0 sesi aktif</span>
          </div>
          <div class="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>Nama akun</th>
                  <th>Peran</th>
                  <th>Halaman yang dibuka</th>
                  <th>Aktivitas terakhir</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody id="activeSessionTable"></tbody>
            </table>
          </div>
          <button type="button" class="button button-more hidden" id="toggleActiveSessions"></button>
        </section>

        <p class="page-message" id="pageMessage" role="status"></p>
      </main>
    </div>
  </div>

  <script>
    const BASE_URL = "<?= rtrim(base_url(), '/') . '/' ?>";
  </script>
  <script src="<?= base_url('assets/js/access.js') ?>"></script>
  <script src="<?= base_url('assets/js/akun.js') ?>"></script>
  <script>
    const sidebarNav = document.getElementById("sidebarNav");
    const sidebarOverlay = document.getElementById("sidebarOverlay");
    document.getElementById("mobileMenuBtn")?.addEventListener("click", () => {
      sidebarNav?.classList.toggle("open");
      sidebarOverlay?.classList.toggle("show");
    });
    sidebarOverlay?.addEventListener("click", () => {
      sidebarNav?.classList.remove("open");
      sidebarOverlay?.classList.remove("show");
    });
    document.getElementById("navLogout")?.addEventListener("click", window.maintexLogout);
  </script>
</body>
</html>
