<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Statistik Produksi &amp; Gudang — MaintEx</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <link rel="stylesheet" href="<?= base_url('assets/css/statistik.css') ?>" />
</head>
<body data-role="<?= esc($currentUser['role']) ?>">
  <div class="app-shell">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- SIDEBAR NAVIGASI -->
    <aside class="sidebar-nav" id="sidebarNav">
      <div>
        <div class="sidebar-brand">
          <div class="sidebar-logo">MX</div>
          <div>
            <div class="sidebar-brand-title">MAINTEX</div>
            <div class="sidebar-brand-sub">Statistik &amp; Laporan</div>
          </div>
        </div>

        <div class="sidebar-hint-box">
          <?php if (($currentUser['role'] ?? '') === 'viewer'): ?>
            &#8594; Lihat grafik dan output produksi
          <?php else: ?>
            &#8594; Analisis efisiensi produksi, gudang &amp; ekspor Excel (.xlsx)
          <?php endif; ?>
        </div>

        <nav class="nav-list">
          <a href="<?= base_url('dashboard') ?>" class="nav-item">
            <span class="nav-icon">&#127968;</span>
            <span class="nav-text">
              <strong>Dasbor Mesin</strong>
              <small>Monitoring JAT 810 E &amp; 910 E</small>
            </span>
          </a>

          <?php if (($currentUser['role'] ?? '') !== 'viewer'): ?>
          <a href="<?= base_url('keuangan') ?>" class="nav-item">
            <span class="nav-icon">&#128176;</span>
            <span class="nav-text">
              <strong>Keuangan &amp; Stok</strong>
              <small>Pengeluaran, Pembelian &amp; Rusak</small>
            </span>
          </a>
          <?php endif; ?>

          <a href="<?= base_url('statistik') ?>" class="nav-item active">
            <span class="nav-icon">&#128202;</span>
            <span class="nav-text">
              <strong>Statistik &amp; Laporan</strong>
              <small>Grafik Produksi, Gudang &amp; Excel</small>
            </span>
          </a>

          <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
          <a href="<?= base_url('laporan') ?>" class="nav-item">
            <span class="nav-icon">&#128196;</span>
            <span class="nav-text"><strong>Laporan Admin</strong><small>Mesin &amp; pengajuan barang</small></span>
          </a>
          <a href="<?= base_url('akun') ?>" class="nav-item">
            <span class="nav-icon">&#128101;</span>
            <span class="nav-text"><strong>Pendaftaran &amp; Akun</strong><small>Kelola akses pengguna</small></span>
          </a>
          <?php endif; ?>

          <?php if (($currentUser['role'] ?? '') !== 'viewer'): ?>
          <button type="button" class="nav-item" id="navExportExcel">
            <span class="nav-icon">&#128229;</span>
            <span class="nav-text">
              <strong>Export Laporan Excel</strong>
              <small>Unduh file .xlsx lengkap</small>
            </span>
          </button>
          <?php endif; ?>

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

    <!-- KONTEN UTAMA STATISTIK -->
    <div class="main-content">
      <section class="page-screen">
        <header class="topbar">
          <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">&#9776;</button>
            <div class="brand-title">
              <h1>MaintEx — Statistik Produksi &amp; Gudang</h1>
              <p>
                <?php if (($currentUser['role'] ?? '') === 'viewer'): ?>
                  Grafik efisiensi mesin dan output produksi
                <?php else: ?>
                  Efisiensi Mesin, Hasil Produksi, Pendapatan &amp; Laporan Pembelian Komponen
                <?php endif; ?>
              </p>
            </div>
          </div>

          <div class="user-actions">
            <span id="currentUserName" style="font-size:0.86rem; font-weight:600;"></span>
            <span class="role-pill" id="currentUserRolePill"></span>
            <?php if (($currentUser['role'] ?? '') !== 'viewer'): ?>
            <button type="button" class="btn btn-green" id="exportExcelBtn">&#128196; Print / Export Excel (.xlsx)</button>
            <?php endif; ?>
            <button type="button" class="btn btn-outline" id="logoutBtn">Keluar</button>
            <span id="liveClock" class="clock-pill"></span>
          </div>
        </header>

        <!-- FILTER PERIODE MINGGUAN / BULANAN -->
        <div class="filter-bar">
          <div class="period-tabs">
            <button type="button" class="period-btn active" id="btnPeriodWeekly">Tampilan Per Minggu</button>
            <button type="button" class="period-btn" id="btnPeriodMonthly">Tampilan Per Bulan</button>
          </div>
          <div style="font-size:0.82rem; color:#cbd5e1;" id="periodInfoText">
            <?php if (($currentUser['role'] ?? '') === 'viewer'): ?>
              Grafik efisiensi mesin &amp; output produksi Per Minggu.
            <?php else: ?>
              Menampilkan grafik efisiensi mesin, produksi, pendapatan &amp; pembelian komponen <strong>Per Minggu</strong>.
            <?php endif; ?>
          </div>
        </div>

        <!-- KPI RINGKASAN -->
        <div class="summary-grid">
          <div class="summary-card">
            <div class="summary-label">RATA-RATA EFISIENSI MESIN</div>
            <div class="summary-val" style="color:#38bdf8" id="kpiAvgEff">0%</div>
            <div class="summary-sub" id="kpiMachineActive">0 mesin terpantau</div>
          </div>
          <div class="summary-card">
            <div class="summary-label" id="kpiProdLabel">OUTPUT PRODUKSI (MINGGU INI)</div>
            <div class="summary-val" style="color:#34d399" id="kpiProdQty">0 Meter</div>
            <div class="summary-sub" id="kpiProdSub">Estimasi output tenun</div>
          </div>
          <?php if (($currentUser['role'] ?? '') !== 'viewer'): ?>
          <div class="summary-card">
            <div class="summary-label" id="kpiRevLabel">PENDAPATAN PRODUKSI (MINGGU INI)</div>
            <div class="summary-val" style="color:#fbbf24" id="kpiRevenue">Rp 0</div>
            <div class="summary-sub">Tarif produksi Rp 18.500 / meter</div>
          </div>
          <div class="summary-card">
            <div class="summary-label" id="kpiPurLabel">PEMBELIAN KOMPONEN (MINGGU INI)</div>
            <div class="summary-val" style="color:#f87171" id="kpiPurchaseCost">Rp 0</div>
            <div class="summary-sub" id="kpiPurchaseSub">0 item dibeli</div>
          </div>
          <?php endif; ?>
        </div>

        <!-- GRAFIK 1 & 2: EFISIENSI MESIN + PRODUKSI & PENDAPATAN -->
        <div class="charts-grid">
          <div class="section-box">
            <div class="section-header">
              <h2 id="titleEffChart">1. Grafik Efisiensi Mesin (%) — Per Minggu</h2>
              <span class="badge-count">JAT 810 E &amp; 910 E</span>
            </div>
            <div class="chart-wrap">
              <canvas id="efficiencyChart"></canvas>
            </div>
          </div>

          <div class="section-box">
            <div class="section-header">
              <h2 id="titleProdChart">2. Grafik Produksi — Per Minggu</h2>
              <span class="badge-count">Output produksi</span>
            </div>
            <div class="chart-wrap">
              <canvas id="productionChart"></canvas>
            </div>
          </div>
        </div>

        <!-- GRAFIK 3: PEMBELIAN KOMPONEN GUDANG -->
        <?php if (($currentUser['role'] ?? '') !== 'viewer'): ?>
        <div class="section-box">
          <div class="section-header">
            <h2 id="titlePurchaseChart">3. Grafik Pembelian Komponen Gudang — Per Minggu</h2>
            <span class="badge-count" id="badgePurchaseChart">Biaya (Rp) &amp; Qty (pcs)</span>
          </div>
          <div class="chart-wrap">
            <canvas id="purchaseChart"></canvas>
          </div>
        </div>
        <?php endif; ?>

        <!-- TABEL 4: REKAP PRODUKSI & GUDANG PER PERIODE -->
        <?php if (($currentUser['role'] ?? '') !== 'viewer'): ?>
        <div class="section-box">
          <div class="section-header">
            <h2 id="titlePeriodTable">4. Rekapitulasi Efisiensi, Produksi, Pendapatan &amp; Pembelian (Per Minggu)</h2>
            <span class="badge-count" id="badgePeriodTable">0 Periode</span>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Periode</th>
                  <th>Rata-rata Efisiensi</th>
                  <th>Jumlah Produksi (Meter)</th>
                  <th>Pendapatan Produksi (Rp)</th>
                  <th>Total Pembelian Komponen (pcs)</th>
                  <th>Pengeluaran Pembelian (Rp)</th>
                  <th>Selisih Bersih Produksi vs Pembelian</th>
                </tr>
              </thead>
              <tbody id="periodSummaryTable"></tbody>
            </table>
          </div>
          <button type="button" class="btn btn-more hidden" id="togglePeriodRows"></button>
        </div>
        <?php endif; ?>

        <!-- TABEL 5: LAPORAN LENGKAP PEMBELIAN KOMPONEN -->
        <?php if (($currentUser['role'] ?? '') !== 'viewer'): ?>
        <div class="section-box">
          <div class="section-header">
            <h2>5. Laporan Lengkap Pembelian Komponen Gudang</h2>
            <span class="badge-count" id="badgeFullPurchase">0 Transaksi</span>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>No</th>
                  <th>Tanggal, Jam &amp; Tahun</th>
                  <th>Nama Komponen</th>
                  <th>Qty</th>
                  <th>Harga Satuan</th>
                  <th>Total Pengeluaran</th>
                  <th>Operator Peminta</th>
                  <th>Disetujui Admin Gudang</th>
                  <th>Dilaporkan ke Admin Utama</th>
                  <th>Alasan &amp; Keterangan Lengkap</th>
                </tr>
              </thead>
              <tbody id="fullPurchaseTable"></tbody>
            </table>
          </div>
          <button type="button" class="btn btn-more hidden" id="togglePurchaseRows"></button>
        </div>
        <div class="section-box">
          <div class="section-header">
            <h2>6. Laporan Mesin</h2>
            <span class="badge-count" id="machineReportsBadge">0 laporan</span>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Mesin</th>
                  <th>Jenis laporan</th>
                  <th>Pelapor</th>
                  <th>Durasi</th>
                  <th>Keterangan</th>
                </tr>
              </thead>
              <tbody id="machineReportsTable"></tbody>
            </table>
          </div>
          <button type="button" class="btn btn-more hidden" id="toggleMachineReports"></button>
        </div>
        <div class="section-box">
          <div class="section-header">
            <h2>7. Laporan Ekspor Kain</h2>
            <span class="badge-count" id="fabricExportsStatBadge">0 pengajuan</span>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Jumlah Meter</th>
                  <th>Nomor Mesin &amp; Kode Kain</th>
                  <th>Pendapatan Ekspor</th>
                  <th>PT Tujuan</th>
                  <th>Negara &amp; Alamat Tujuan</th>
                  <th>Pelapor &amp; Status</th>
                </tr>
              </thead>
              <tbody id="fabricExportsStatTable"></tbody>
            </table>
          </div>
          <button type="button" class="btn btn-more hidden" id="toggleFabricExportStatBtn"></button>
        </div>
        <?php endif; ?>
      </section>
    </div>
  </div>

  <div class="toast-box hidden" id="toastBox"></div>

  <script>
    const BASE_URL = "<?= rtrim(base_url(), '/') . '/' ?>";
  </script>
  <script src="<?= base_url('assets/js/access.js') ?>"></script>
  <script src="<?= base_url('assets/js/statistik.js') ?>"></script>
</body>
</html>