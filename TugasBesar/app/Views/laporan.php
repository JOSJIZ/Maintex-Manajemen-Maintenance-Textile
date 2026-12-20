<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Laporan Admin — MaintEx</title>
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

          <a href="<?= base_url('laporan') ?>" class="nav-item active">
            <span class="nav-icon">&#128196;</span>
            <span class="nav-text">
              <strong>Laporan Admin</strong>
              <small>Mesin &amp; pengajuan barang</small>
            </span>
          </a>

          <a href="<?= base_url('akun') ?>" class="nav-item">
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
              <h1>MaintEx — Laporan Admin</h1>
              <p>Laporan kejadian mesin dan seluruh pengajuan barang.</p>
            </div>
          </div>
          <div class="user-actions">
            <button type="button" class="button button-muted" id="logoutBtn">Keluar</button>
          </div>
        </header>

        <section class="admin-panel">
          <div class="panel-heading">
            <div>
              <h2>Laporan Mesin</h2>
              <p>Catatan operator/admin tentang kondisi dan pekerjaan mesin.</p>
            </div>
            <span class="count-badge" id="machineReportCount">0 laporan</span>
          </div>
          <div class="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Mesin</th>
                  <th>Jenis laporan</th>
                  <th>Pelapor</th>
                  <th>Kondisi mesin saat buat laporan</th>
                  <th>Durasi</th>
                  <th>Keterangan</th>
                </tr>
              </thead>
              <tbody id="machineReportTable"></tbody>
            </table>
          </div>
          <button type="button" class="button button-more hidden" id="toggleMachineReports"></button>
        </section>

        <section class="admin-panel">
          <div class="panel-heading">
            <div>
              <h2>Pengajuan Barang</h2>
              <p>Riwayat permintaan, persetujuan gudang, dan laporan kepada admin.</p>
            </div>
            <span class="count-badge" id="purchaseReportCount">0 pengajuan</span>
          </div>
          <div class="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Barang</th>
                  <th>Jumlah</th>
                  <th>Total</th>
                  <th>Status</th>
                  <th>Pemohon / Gudang</th>
                  <th>Keterangan</th>
                </tr>
              </thead>
              <tbody id="purchaseReportTable"></tbody>
            </table>
          </div>
          <button type="button" class="button button-more hidden" id="togglePurchaseReports"></button>
        </section>

        <section class="admin-panel">
          <div class="panel-heading">
            <div>
              <h2>Laporan Ekspor Kain</h2>
              <p>Pengajuan ekspor kain dari Admin Gudang untuk dikonfirmasi Admin Utama.</p>
            </div>
            <span class="count-badge" id="fabricStockBadge">Gudang: 0 m</span>
          </div>
          <div class="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Jumlah Meter</th>
                  <th>Nomor Mesin &amp; Kode Kain</th>
                  <th>PT Tujuan</th>
                  <th>Negara &amp; Alamat Tujuan</th>
                  <th>Pelapor &amp; Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody id="fabricExportReportTable"></tbody>
            </table>
          </div>
          <button type="button" class="button button-more hidden" id="toggleFabricExportReports"></button>
        </section>

        <p class="page-message" id="pageMessage" role="status"></p>
      </main>
    </div>
  </div>

  <script>
    const BASE_URL = "<?= rtrim(base_url(), '/') . '/' ?>";
  </script>
  <script src="<?= base_url('assets/js/access.js') ?>"></script>
  <script src="<?= base_url('assets/js/laporan.js') ?>"></script>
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
