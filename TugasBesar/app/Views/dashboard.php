<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard — MaintEx</title>
  <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>" />
</head>
<body>
  <div class="app-shell">
    <!-- OVERLAY UNTUK MOBILE -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- SIDEBAR NAVIGASI KIRI (MODEL MENU + SUB-KETERANGAN) -->
    <aside class="sidebar-nav" id="sidebarNav">
      <div>
        <div class="sidebar-brand">
          <div class="sidebar-logo">MX</div>
          <div>
            <div class="sidebar-brand-title">MAINTEX</div>
            <div class="sidebar-brand-sub">Navigasi Sistem &amp; Mesin</div>
          </div>
        </div>

        <div class="sidebar-hint-box">
          &#8594; Navigasi cepat monitoring mesin, keuangan &amp; aksi darurat
        </div>

        <nav class="nav-list">
          <a href="<?= base_url('dashboard') ?>" class="nav-item active" id="navDashboard">
            <span class="nav-icon">&#127968;</span>
            <span class="nav-text">
              <strong>Dasbor Mesin</strong>
              <small>Monitoring JAT 810 E &amp; 910 E</small>
            </span>
          </a>

          <?php if (($currentUser['role'] ?? '') !== 'viewer'): ?>
          <a href="<?= base_url('keuangan') ?>" class="nav-item" id="navFinance">
            <span class="nav-icon">&#128176;</span>
            <span class="nav-text">
              <strong>Keuangan &amp; Stok</strong>
              <small>Pengeluaran, Pembelian &amp; Rusak</small>
            </span>
          </a>
          <?php endif; ?>

          <?php if (in_array($currentUser['role'] ?? '', ['admin', 'viewer'], true)): ?>
          <a href="<?= base_url('statistik') ?>" class="nav-item" id="navStatistics">
            <span class="nav-icon">&#128202;</span>
            <span class="nav-text">
              <strong>Statistik &amp; Laporan</strong>
              <small>Grafik Produksi, Gudang &amp; Excel</small>
            </span>
          </a>
          <?php endif; ?>

          <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
          <a href="<?= base_url('laporan') ?>" class="nav-item">
            <span class="nav-icon">&#128196;</span>
            <span class="nav-text">
              <strong>Laporan Admin</strong>
              <small>Laporan mesin &amp; pengajuan barang</small>
            </span>
          </a>
          <a href="<?= base_url('akun') ?>" class="nav-item">
            <span class="nav-icon">&#128101;</span>
            <span class="nav-text">
              <strong>Pendaftaran &amp; Akun</strong>
              <small>Peran, status &amp; pemantauan akun</small>
            </span>
          </a>
          <?php endif; ?>

          <button type="button" class="nav-item hidden" id="navAddMachine">
            <span class="nav-icon">&#10133;</span>
            <span class="nav-text">
              <strong>Tambah Mesin</strong>
              <small>Registrasi unit mesin baru</small>
            </span>
          </button>

          <button type="button" class="nav-item danger-item hidden" id="navEmergency">
            <span class="nav-icon">&#9888;&#65039;</span>
            <span class="nav-text">
              <strong>Emergency Stop</strong>
              <small>Hentikan seluruh mesin darurat</small>
            </span>
          </button>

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

    <!-- KONTEN UTAMA DASBOR -->
    <div class="main-content">
      <section class="dash-screen">
        <header class="dash-topbar">
          <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">&#9776;</button>
            <div class="dash-brand">
              <h1>MaintEx — Monitoring Mesin Tenun</h1>
              <p>Toyota Air-Jet Loom JAT 810 E &amp; JAT 910 E</p>
            </div>
          </div>
          <div class="dash-user-bar">
            <span id="currentUserName" style="font-size:0.86rem; font-weight:600;"></span>
            <span class="role-pill" id="currentUserRolePill"></span>
            <button type="button" class="btn-add-machine hidden" id="openAddMachineBtn">+ Tambah Mesin</button>
            <button type="button" class="btn-emergency hidden" id="globalEmergencyBtn">EMERGENCY STOP</button>
            <button type="button" class="btn-logout" id="logoutBtn">Keluar</button>
            <span id="liveClock" class="clock-pill"></span>
          </div>
        </header>

        <div class="summary-grid" id="summaryGrid">
          <div class="summary-card active-filter" data-filter="all">
            <div class="summary-label">Total Mesin</div>
            <div class="summary-val c-all" id="countAll">0</div>
          </div>
          <div class="summary-card" data-filter="nyala">
            <div class="summary-label">Mesin Nyala</div>
            <div class="summary-val c-run" id="countNyala">0</div>
          </div>
          <div class="summary-card" data-filter="maintenance">
            <div class="summary-label">Maintenance</div>
            <div class="summary-val c-maint" id="countMaint">0</div>
          </div>
          <div class="summary-card" data-filter="mati">
            <div class="summary-label">Mesin Mati</div>
            <div class="summary-val c-stop" id="countMati">0</div>
          </div>
        </div>

        <div class="role-notice" id="roleNotice"></div>
        <div class="machine-grid" id="machineGrid"></div>
      </section>
    </div>
  </div>

  <!-- MODAL DETAIL MESIN -->
  <div class="modal-backdrop hidden" id="detailModal">
    <div class="modal-card">
      <div class="modal-header">
        <h2 id="modalTitle" style="font-size:1.2rem;">Detail Mesin</h2>
        <button type="button" class="modal-close" id="closeDetailModal">&times;</button>
      </div>
      <div class="detail-media-box" id="detailMediaBox"></div>
      <div class="detail-list" id="detailList"></div>
      <div class="action-panel" id="modalActionPanel"></div>
    </div>
  </div>

  <!-- MODAL TAMBAH MESIN (ADMIN) -->
  <div class="modal-backdrop hidden" id="addMachineModal">
    <div class="modal-card">
      <div class="modal-header">
        <div>
          <h2 style="font-size:1.2rem;">Tambah Mesin Baru (Khusus Admin)</h2>
          <p style="font-size:0.8rem; color:#64748b;">Dapat memakai foto atau video animasi mesin</p>
        </div>
        <button type="button" class="modal-close" id="closeAddModal">&times;</button>
      </div>

      <form id="addMachineForm">
        <div class="grid-2col">
          <div class="form-group"><label>Nomor Mesin</label><input type="text" id="newCode" placeholder="LOOM-05" required /></div>
          <div class="form-group"><label>Tipe / Jenis Mesin</label>
            <select id="newModel">
              <option value="Toyota JAT 810 E">Toyota JAT 810 E</option>
              <option value="Toyota JAT 910 E">Toyota JAT 910 E</option>
            </select>
          </div>
        </div>
        <div class="form-group"><label>Upload Foto atau Video Mesin (Opsional)</label><input type="file" id="newMedia" accept="image/*,video/*" /></div>
        <div class="grid-2col">
          <div class="form-group"><label>Kode Kain</label><input type="text" id="newKainCode" placeholder="KN-TWL-05" required /></div>
          <div class="form-group"><label>Kode Pakan</label><input type="text" id="newPakanCode" placeholder="PK-C40-05" required /></div>
          <div class="form-group"><label>Kode Beam</label><input type="text" id="newBeamCode" placeholder="BM-810-05" required /></div>
          <div class="form-group"><label>RPM Mesin</label><input type="number" id="newRpm" value="950" required /></div>
          <div class="form-group"><label>Kondisi Awal</label>
            <select id="newStatus">
              <option value="nyala">Nyala (Lampu Hijau)</option>
              <option value="maintenance">Maintenance (Lampu Kuning)</option>
              <option value="mati">Mati (Lampu Merah)</option>
            </select>
          </div>
          <div class="form-group"><label>Efisiensi Awal (%)</label><input type="number" id="newEff" step="0.01" value="100" required /></div>
        </div>
        <div class="form-group"><label>Kondisi / Keterangan Lengkap Mesin</label><textarea id="newDesc" rows="2"></textarea></div>
        <button type="submit" class="btn-primary">Simpan Mesin Baru</button>
      </form>
    </div>
  </div>

  <div class="toast-box hidden" id="toastBox"></div>

  <script>
    const BASE_URL = "<?= rtrim(base_url(), '/') . '/' ?>";
  </script>
  <script src="<?= base_url('assets/js/access.js') ?>"></script>
  <script src="<?= base_url('assets/js/dashboard.js') ?>"></script>
</body>
</html>