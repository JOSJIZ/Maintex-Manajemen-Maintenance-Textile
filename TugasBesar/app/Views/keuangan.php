<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Keuangan &amp; Stok — MaintEx</title>
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <link rel="stylesheet" href="<?= base_url('assets/css/keuangan.css') ?>" />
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
            <div class="sidebar-brand-sub">Keuangan &amp; Logistik</div>
          </div>
        </div>

        <div class="sidebar-hint-box">
          &#8594; Navigasi cepat monitoring mesin, keuangan, statistik &amp; aksi darurat
        </div>

        <nav class="nav-list">
          <a href="<?= base_url('dashboard') ?>" class="nav-item">
            <span class="nav-icon">&#127968;</span>
            <span class="nav-text">
              <strong>Dasbor Mesin</strong>
              <small>Monitoring JAT 810 E &amp; 910 E</small>
            </span>
          </a>

          <a href="<?= base_url('keuangan') ?>" class="nav-item active">
            <span class="nav-icon">&#128176;</span>
            <span class="nav-text">
              <strong>Keuangan &amp; Stok</strong>
              <small>Pengeluaran, Pembelian &amp; Rusak</small>
            </span>
          </a>

          <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
          <a href="<?= base_url('statistik') ?>" class="nav-item">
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
            <span class="nav-text"><strong>Laporan Admin</strong><small>Mesin &amp; pengajuan barang</small></span>
          </a>
          <a href="<?= base_url('akun') ?>" class="nav-item">
            <span class="nav-icon">&#128101;</span>
            <span class="nav-text"><strong>Pendaftaran &amp; Akun</strong><small>Kelola akses pengguna</small></span>
          </a>
          <?php endif; ?>

          <button type="button" class="nav-item" id="navOpenPurchase">
            <span class="nav-icon">&#10133;</span>
            <span class="nav-text">
              <strong>Ajukan Pembelian</strong>
              <small>Input barang, harga &amp; keterangan</small>
            </span>
          </button>

          <button type="button" class="nav-item" id="navOpenDamaged">
            <span class="nav-icon">&#9888;&#65039;</span>
            <span class="nav-text">
              <strong>Lapor Komponen Rusak</strong>
              <small>Catat kerusakan &amp; stok gudang</small>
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

    <div class="main-content">
      <section class="page-screen">
        <header class="topbar">
          <div class="topbar-left">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">&#9776;</button>
            <div class="brand-title">
              <h1>MaintEx — Keuangan &amp; Stok Suku Cadang</h1>
              <p>Rincian Harga Barang, Pengeluaran, Persetujuan &amp; Kerusakan</p>
            </div>
          </div>

          <div class="user-actions">
            <span id="currentUserName" style="font-size:0.86rem; font-weight:600;"></span>
            <span class="role-pill" id="currentUserRolePill"></span>
            <?php if (in_array(($currentUser['role'] ?? ''), ['admin', 'admin_gudang'], true)): ?>
            <button type="button" class="btn btn-green" id="exportFinanceExcelBtn">&#128196; Export Excel (.xlsx)</button>
            <button type="button" class="btn btn-green" id="openExportFabricBtn">+ Ekspor Kain</button>
            <?php endif; ?>
            <button type="button" class="btn btn-blue" id="openPurchaseBtn">+ Ajukan Pembelian</button>
            <button type="button" class="btn btn-red" id="openDamagedBtn">+ Lapor Komponen Rusak</button>
            <button type="button" class="btn btn-outline" id="logoutBtn">Keluar</button>
            <span id="liveClock" class="clock-pill"></span>
          </div>
        </header>

        <div class="summary-grid">
          <div class="summary-card">
            <div class="summary-label">NILAI STOK GUDANG</div>
            <div class="summary-val" style="color:#38bdf8" id="statStockValue">Rp 0</div>
            <div class="summary-sub" id="statStockCount">0 jenis komponen</div>
          </div>
          <div class="summary-card">
            <div class="summary-label">TOTAL PENGELUARAN PEMBELIAN</div>
            <div class="summary-val" style="color:#34d399" id="statPurchaseTotal">Rp 0</div>
            <div class="summary-sub" id="statPurchaseCount">0 pengajuan tercatat</div>
          </div>
          <div class="summary-card">
            <div class="summary-label">BIAYA PROSES / BELUM SELESAI</div>
            <div class="summary-val" style="color:#fbbf24" id="statPendingCost">Rp 0</div>
            <div class="summary-sub">Status pengajuan / diproses</div>
          </div>
          <div class="summary-card">
            <div class="summary-label">NILAI KOMPONEN RUSAK</div>
            <div class="summary-val" style="color:#f87171" id="statDamagedLoss">Rp 0</div>
            <div class="summary-sub" id="statDamagedCount">0 laporan kerusakan</div>
          </div>
          <div class="summary-card">
            <div class="summary-label">TOTAL KAIN DI GUDANG</div>
            <div class="summary-val" style="color:#a78bfa" id="statFabricAvailable">0 m</div>
            <div class="summary-sub" id="statFabricSub">0 m sudah diekspor</div>
          </div>
        </div>

        <div class="section-box">
          <div class="section-header">
            <h2>1. Rincian Barang, Harga Satuan, Pengeluaran &amp; Persetujuan</h2>
            <span class="badge-count" id="ledgerBadge">0 Item</span>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Nama Barang &amp; Waktu</th>
                  <th>Harga Satuan</th>
                  <th>Total Pengeluaran</th>
                  <th>Nama Pelapor</th>
                  <th>Nama Admin Gudang</th>
                  <th>Dilaporkan ke Admin Utama &amp; Keterangan</th>
                </tr>
              </thead>
              <tbody id="expenseDetailTable"></tbody>
            </table>
          </div>
          <button type="button" class="btn btn-more hidden" id="toggleLedgerBtn"></button>
        </div>

        <div class="section-box">
          <div class="section-header">
            <h2>2. Daftar Pengajuan Pembelian</h2>
            <span class="badge-count" id="purchaseBadge">0</span>
          </div>
          <div id="purchaseList"></div>
          <button type="button" class="btn btn-more hidden" id="togglePurchaseBtn"></button>
        </div>

        <div class="section-box">
          <div class="section-header">
            <h2>3. Daftar Komponen Rusak</h2>
            <span class="badge-count" id="damagedBadge">0</span>
          </div>
          <div id="damagedList"></div>
          <button type="button" class="btn btn-more hidden" id="toggleDamagedBtn"></button>
        </div>

        <div class="section-box">
          <div class="section-header">
            <h2>4. Pantauan Stok Komponen Gudang</h2>
            <span class="badge-count" id="stockBadge">0 Komponen</span>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Kode</th>
                  <th>Nama Komponen</th>
                  <th>Stok Saat Ini</th>
                  <th>Harga Satuan</th>
                  <th>Nilai Stok</th>
                </tr>
              </thead>
              <tbody id="stockMonitorTable"></tbody>
            </table>
          </div>
          <button type="button" class="btn btn-more hidden" id="toggleStockBtn"></button>
        </div>

        <div class="section-box">
          <div class="section-header">
            <h2>5. Stok Kain Gudang per Nomor Mesin &amp; Kode Kain</h2>
            <span class="badge-count" id="fabricStockCodeBadge">0 Kode Kain</span>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Kode Kain</th>
                  <th>Nomor Mesin</th>
                  <th>Total Produksi (m)</th>
                  <th>Sudah Diekspor (m)</th>
                  <th>Stok Tersedia (m)</th>
                </tr>
              </thead>
              <tbody id="fabricStockCodeTable"></tbody>
            </table>
          </div>
        </div>

        <div class="section-box">
          <div class="section-header">
            <h2>6. Pengaturan &amp; Laporan Ekspor Kain Gudang</h2>
            <span class="badge-count" id="fabricExportBadge">0 Pengajuan</span>
          </div>
          <div class="table-wrap">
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
              <tbody id="fabricExportTable"></tbody>
            </table>
          </div>
          <button type="button" class="btn btn-more hidden" id="toggleFabricExportBtn"></button>
        </div>
      </section>
    </div>
  </div>

  <div class="modal-backdrop hidden" id="purchaseModal">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Ajukan Pembelian Komponen</h3>
        <button type="button" class="modal-close" id="closePurchaseModal">&times;</button>
      </div>
      <form id="purchaseForm" enctype="multipart/form-data">
        <div class="form-group">
          <label>Nama Pelapor <span class="req">*</span></label>
          <input type="text" id="prRequester" class="readonly-field" readonly required />
        </div>
        <div class="form-group">
          <label>Nama Barang <span class="req">*</span></label>
          <input type="text" id="prName" placeholder="Contoh: Main Nozzle Toyota JAT 810 E" required />
        </div>
        <div class="form-group">
          <label>Jumlah (pcs) <span class="req">*</span></label>
          <input type="number" id="prQty" min="1" value="1" required />
        </div>
        <div class="form-group">
          <label>Harga Satuan Barang (Rp) <span class="req">*</span></label>
          <input type="number" id="prUnitPrice" min="1" placeholder="Contoh: 480000" required />
        </div>
        <div class="form-group">
          <label>Total Pengeluaran (Rp) <span class="req">*</span></label>
          <input type="number" id="prCost" class="readonly-field" readonly required />
        </div>
        <div class="form-group">
          <label>Keterangan (Wajib Diisi) <span class="req">*</span></label>
          <textarea id="prNote" rows="3" placeholder="Wajib isi keperluan, spesifikasi barang, dan keterangan..." required></textarea>
        </div>
        <div class="form-group">
          <label>Foto Barang</label>
          <input type="file" id="prPhoto" accept="image/*" />
        </div>
        <button type="submit" class="btn btn-blue" style="width:100%; justify-content:center;">Simpan Pengajuan</button>
      </form>
    </div>
  </div>

  <div class="modal-backdrop hidden" id="warehouseApproveModal">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Persetujuan Admin Gudang</h3>
        <button type="button" class="modal-close" id="closeWaModal">&times;</button>
      </div>
      <form id="warehouseApproveForm">
        <input type="hidden" id="waPurchaseId" />
        <div class="form-group">
          <label>Nama Admin Gudang yang Menyetujui <span class="req">*</span></label>
          <input type="text" id="waAdminName" class="readonly-field" readonly required />
        </div>
        <div class="form-group">
          <label>Keterangan Persetujuan Gudang (Wajib Diisi) <span class="req">*</span></label>
          <textarea id="waNote" rows="3" placeholder="Wajib isi keterangan pengecekan stok fisik &amp; persetujuan Admin Gudang..." required></textarea>
        </div>
        <button type="submit" class="btn btn-green" style="width:100%; justify-content:center;">Setujui Pengajuan</button>
      </form>
    </div>
  </div>

  <div class="modal-backdrop hidden" id="reportAdminModal">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Laporkan ke Admin Utama</h3>
        <button type="button" class="modal-close" id="closeRaModal">&times;</button>
      </div>
      <form id="reportAdminForm">
        <input type="hidden" id="raPurchaseId" />
        <div class="form-group">
          <label>Pelapor ke Admin Utama <span class="req">*</span></label>
          <input type="text" id="raReporterName" class="readonly-field" readonly required />
        </div>
        <div class="form-group">
          <label>Tujuan Laporan <span class="req">*</span></label>
          <input type="text" id="raTargetAdmin" value="Admin Utama" class="readonly-field" readonly required />
        </div>
        <div class="form-group">
          <label>Keterangan Laporan ke Admin Utama (Wajib Diisi) <span class="req">*</span></label>
          <textarea id="raNote" rows="3" placeholder="Wajib isi rincian laporan dan kebutuhan persetujuan Admin Utama..." required></textarea>
        </div>
        <button type="submit" class="btn btn-blue" style="width:100%; justify-content:center;">Kirim Laporan ke Admin Utama</button>
      </form>
    </div>
  </div>

  <div class="modal-backdrop hidden" id="damagedModal">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Lapor Komponen Rusak</h3>
        <button type="button" class="modal-close" id="closeDamagedModal">&times;</button>
      </div>
      <form id="damagedForm" enctype="multipart/form-data">
        <div class="form-group">
          <label>Nama Pelapor <span class="req">*</span></label>
          <input type="text" id="dmReporter" class="readonly-field" readonly required />
        </div>
        <div class="form-group">
          <label>Nama Barang <span class="req">*</span></label>
          <input type="text" id="dmName" placeholder="Contoh: Weft Feeler Sensor JAT 910" required />
        </div>
        <div class="form-group">
          <label>Jumlah (pcs) <span class="req">*</span></label>
          <input type="number" id="dmQty" min="1" value="1" required />
        </div>
        <div class="form-group">
          <label>Harga Satuan Barang (Rp) <span class="req">*</span></label>
          <input type="number" id="dmUnitPrice" min="0" placeholder="Contoh: 890000" required />
        </div>
        <div class="form-group">
          <label>Lama Pemakaian <span class="req">*</span></label>
          <input type="text" id="dmUsage" placeholder="Contoh: 6 bulan / 2.800 jam" required />
        </div>
        <div class="form-group">
          <label>Keterangan Kerusakan (Wajib Diisi) <span class="req">*</span></label>
          <textarea id="dmKeterangan" rows="3" placeholder="Wajib isi penyebab dan keterangan lengkap kondisi barang rusak..." required></textarea>
        </div>
        <div class="form-group">
          <label>Foto Bukti Kerusakan</label>
          <input type="file" id="dmPhoto" accept="image/*" />
        </div>
        <button type="submit" class="btn btn-red" style="width:100%; justify-content:center;">Kirim Laporan Rusak</button>
      </form>
    </div>
  </div>

  <div class="modal-backdrop hidden" id="confirmDamagedModal">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Konfirmasi Komponen Rusak (Admin Gudang)</h3>
        <button type="button" class="modal-close" id="closeCdmModal">&times;</button>
      </div>
      <form id="confirmDamagedForm">
        <input type="hidden" id="cdmId" />
        <div class="form-group">
          <label>Nama Admin Gudang yang Memproses &amp; Mengonfirmasi <span class="req">*</span></label>
          <input type="text" id="cdmName" class="readonly-field" readonly required />
        </div>
        <div class="form-group">
          <label>Keterangan Konfirmasi Gudang (Wajib Diisi) <span class="req">*</span></label>
          <textarea id="cdmNote" rows="3" placeholder="Wajib isi keterangan hasil pemeriksaan fisik &amp; pengurangan stok..." required></textarea>
        </div>
        <button type="submit" class="btn btn-green" style="width:100%; justify-content:center;">Konfirmasi Barang Rusak</button>
      </form>
    </div>
  </div>

  <div class="modal-backdrop hidden" id="exportFabricModal">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Pengaturan Ekspor Kain</h3>
        <button type="button" class="modal-close" id="closeExportFabricModal">&times;</button>
      </div>
      <form id="exportFabricForm">
        <div class="form-group">
          <label>Jumlah Meter Kain (m) <span class="req">*</span></label>
          <input type="number" id="exQtyMeters" min="0.01" step="0.01" placeholder="Contoh: 220" required />
        </div>
        <div class="form-group">
          <label>Nomor Mesin <span class="req">*</span></label>
          <input type="text" id="exFabricType" placeholder="Contoh: LOOM-01" required />
        </div>
        <div class="form-group">
          <label>Kode Kain <span class="req">*</span></label>
          <input type="text" id="exFabricCode" placeholder="Contoh: KN-TWL-01" required />
        </div>
        <div class="form-group">
          <label>Nama PT Tujuan <span class="req">*</span></label>
          <input type="text" id="exCompanyName" placeholder="Contoh: PT Textile Global Jaya" required />
        </div>
        <div class="form-group">
          <label>Negara Tujuan <span class="req">*</span></label>
          <input type="text" id="exCountry" placeholder="Contoh: Jepang" required />
        </div>
        <div class="form-group">
          <label>Alamat Tujuan Lengkap <span class="req">*</span></label>
          <textarea id="exAddress" rows="2" placeholder="Masukkan alamat lengkap tujuan ekspor..." required></textarea>
        </div>
        <div class="form-group">
          <label>Keterangan Tambahan</label>
          <textarea id="exNotes" rows="2" placeholder="Opsional: jadwal pengiriman / nomor kontainer..."></textarea>
        </div>
        <button type="submit" class="btn btn-green" style="width:100%; justify-content:center;">Ajukan Ekspor ke Admin Utama</button>
      </form>
    </div>
  </div>

  <div class="toast-box hidden" id="toastBox"></div>

  <script>
    const BASE_URL = "<?= rtrim(base_url(), '/') . '/' ?>";
  </script>
  <script src="<?= base_url('assets/js/access.js') ?>"></script>
  <script src="<?= base_url('assets/js/keuangan.js') ?>"></script>
</body>
</html>