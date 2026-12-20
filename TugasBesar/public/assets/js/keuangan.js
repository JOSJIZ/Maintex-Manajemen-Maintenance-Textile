// Mengelola stok komponen, pengajuan pembelian, persetujuan, dan laporan kerusakan.
let currentUser = null;
try {
  currentUser = JSON.parse(localStorage.getItem("maintex_current_user") || "null");
} catch (e) {
  currentUser = null;
}
if (!currentUser) window.location.href = BASE_URL + "login";

const userRole = currentUser?.role || "viewer";
const userName = currentUser?.name || "Pengguna";
const isWarehouseAdmin = userRole === "admin_gudang";
const isMainAdmin = userRole === "admin";
const MAX_VISIBLE = 5;

let showAllLedger = false;
let showAllPurchases = false;
let showAllDamaged = false;
let showAllStock = false;

let componentsCache = [];
let purchasesCache = [];
let damagedCache = [];
let fabricSummaryCache = {};
let fabricStockByCodeCache = [];
let fabricExportsCache = [];

const rp = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");

function formatDateTimeID(raw) {
  if (!raw) return "Waktu tidak tercatat";
  const dt = new Date(String(raw).replace(" ", "T"));
  if (Number.isNaN(dt.getTime())) return String(raw);
  const tgl = dt.toLocaleDateString("id-ID", {
    weekday: "short", day: "2-digit", month: "short", year: "numeric"
  });
  const jam = dt.toLocaleTimeString("id-ID", {
    hour: "2-digit", minute: "2-digit", second: "2-digit"
  });
  return `${tgl} • ${jam} WIB`;
}

const sidebarNav = document.getElementById("sidebarNav");
const sidebarOverlay = document.getElementById("sidebarOverlay");
document.getElementById("mobileMenuBtn").addEventListener("click", () => {
  sidebarNav.classList.toggle("open");
  sidebarOverlay.classList.toggle("show");
});
sidebarOverlay.addEventListener("click", () => {
  sidebarNav.classList.remove("open");
  sidebarOverlay.classList.remove("show");
});
sidebarNav.querySelectorAll("a.nav-item, button.nav-item").forEach((el) => {
  el.addEventListener("click", () => {
    if (window.innerWidth <= 900) {
      sidebarNav.classList.remove("open");
      sidebarOverlay.classList.remove("show");
    }
  });
});

document.getElementById("currentUserName").textContent = userName;
const pill = document.getElementById("currentUserRolePill");
const roleMap = {
  admin: ["ADMIN UTAMA", "role-pill admin"],
  admin_gudang: ["ADMIN GUDANG", "role-pill admin_gudang"],
  operator: ["OPERATOR", "role-pill operator"],
  viewer: ["PENONTON", "role-pill viewer"]
};
const [roleLabel, roleClass] = roleMap[userRole] || ["PENGGUNA", "role-pill viewer"];
pill.textContent = roleLabel;
pill.className = roleClass;

function logoutUser() {
  window.maintexLogout();
}
document.getElementById("logoutBtn").addEventListener("click", logoutUser);
document.getElementById("navLogout").addEventListener("click", logoutUser);

function showToast(msg) {
  const t = document.getElementById("toastBox");
  t.textContent = msg;
  t.classList.remove("hidden");
  setTimeout(() => t.classList.add("hidden"), 3000);
}

// Modal untuk pengajuan, persetujuan, laporan admin, dan komponen rusak.
const purchaseModal = document.getElementById("purchaseModal");
const warehouseApproveModal = document.getElementById("warehouseApproveModal");
const reportAdminModal = document.getElementById("reportAdminModal");
const damagedModal = document.getElementById("damagedModal");
const confirmDamagedModal = document.getElementById("confirmDamagedModal");

function findComponentPrice(componentName) {
  const target = String(componentName || "").trim().toLowerCase();
  if (!target) return 0;
  const found = componentsCache.find((c) => String(c.name || "").trim().toLowerCase() === target);
  return found ? Number(found.unit_price || 0) : 0;
}

function calcTotal() {
  const qty = Number(document.getElementById("prQty").value || 0);
  const unit = Number(document.getElementById("prUnitPrice").value || 0);
  document.getElementById("prCost").value = qty * unit;
}

// Mengisi identitas pengguna pada formulir dan menampilkan modal terkait.
document.getElementById("prQty").addEventListener("input", calcTotal);
document.getElementById("prUnitPrice").addEventListener("input", calcTotal);

function openPurchaseModal() {
  document.getElementById("prRequester").value = userName;
  calcTotal();
  purchaseModal.classList.remove("hidden");
}

function openDamagedModal() {
  document.getElementById("dmReporter").value = userName;
  damagedModal.classList.remove("hidden");
}

document.getElementById("openPurchaseBtn").addEventListener("click", openPurchaseModal);
document.getElementById("navOpenPurchase").addEventListener("click", openPurchaseModal);
document.getElementById("closePurchaseModal").addEventListener("click", () => purchaseModal.classList.add("hidden"));

document.getElementById("openDamagedBtn").addEventListener("click", openDamagedModal);
document.getElementById("navOpenDamaged").addEventListener("click", openDamagedModal);
document.getElementById("closeDamagedModal").addEventListener("click", () => damagedModal.classList.add("hidden"));

document.getElementById("closeWaModal").addEventListener("click", () => warehouseApproveModal.classList.add("hidden"));
document.getElementById("closeRaModal").addEventListener("click", () => reportAdminModal.classList.add("hidden"));
document.getElementById("closeCdmModal").addEventListener("click", () => confirmDamagedModal.classList.add("hidden"));

window.openWarehouseApprove = (id) => {
  if (!isWarehouseAdmin) {
    return showToast("Hanya Admin Gudang yang boleh mengisi persetujuan Admin Gudang!");
  }
  document.getElementById("waPurchaseId").value = id;
  document.getElementById("waAdminName").value = userName;
  document.getElementById("waNote").value = "";
  warehouseApproveModal.classList.remove("hidden");
};

window.openReportToAdmin = (id) => {
  if (!isWarehouseAdmin && !isMainAdmin) {
    return showToast("Hanya Admin Gudang atau Admin Utama yang dapat melaporkan ke Admin Utama!");
  }
  document.getElementById("raPurchaseId").value = id;
  document.getElementById("raReporterName").value = userName;
  document.getElementById("raTargetAdmin").value = "Admin Utama";
  document.getElementById("raNote").value = "";
  reportAdminModal.classList.remove("hidden");
};

window.openConfirmDamaged = (id) => {
  if (!isWarehouseAdmin) {
    return showToast("Hanya Admin Gudang yang boleh memproses & mengonfirmasi komponen rusak!");
  }
  document.getElementById("cdmId").value = id;
  document.getElementById("cdmName").value = userName;
  document.getElementById("cdmNote").value = "";
  confirmDamagedModal.classList.remove("hidden");
};

window.confirmComponentArrived = async (id) => {
  if (!isWarehouseAdmin && !isMainAdmin) {
    return showToast("Hanya Admin Gudang atau Admin Utama yang boleh mengonfirmasi komponen tiba!");
  }
  const item = purchasesCache.find((p) => Number(p.id) === Number(id));
  if (!item) return showToast("Data pengajuan tidak ditemukan.");

  const qty = Number(item.qty || 0);
  const unitPrice = Number(item.unit_price || (qty ? Number(item.total_cost || 0) / qty : 0));
  const compName = String(item.component_name || "").trim();

  let res = await fetch(BASE_URL + "api?action=confirm_arrival", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      id: Number(id),
      component_name: compName,
      qty,
      unit_price: unitPrice,
      confirmed_by: userName
    })
  });
  let out = await res.json();

  if (out.status === "error") {
    const existing = componentsCache.find((c) => String(c.name || "").trim().toLowerCase() === compName.toLowerCase());
    if (existing) {
      const fdUpd = new FormData();
      fdUpd.append("id", existing.id);
      fdUpd.append("stock", Number(existing.stock || 0) + qty);
      res = await fetch(BASE_URL + "api?action=update_stock", { method: "POST", body: fdUpd });
      out = await res.json();
    } else {
      const code = "CMP-" + String(compName).replace(/[^A-Za-z0-9]/g, "").slice(0, 6).toUpperCase() + "-" + Number(id);
      const fdAdd = new FormData();
      fdAdd.append("code", code);
      fdAdd.append("name", compName);
      fdAdd.append("stock", qty);
      fdAdd.append("unit_price", unitPrice);
      res = await fetch(BASE_URL + "api?action=add_component", { method: "POST", body: fdAdd });
      out = await res.json();
    }
    if (out.status === "error") return showToast(out.message);
  }

  showToast(`Komponen tiba dikonfirmasi (+${qty} pcs ke stok).`);
  loadFinance();
};

// Helper status dan jumlah item untuk daftar transaksi yang dapat diperluas.
function isArrived(p) {
  const st = String(p.status || "").toLowerCase();
  return Boolean(p.arrived_at || p.arrival_confirmed_by || st === "tiba" || st === "selesai");
}

function updateToggleButton(btnId, totalCount, isExpanded, onToggle) {
  const btn = document.getElementById(btnId);
  if (totalCount <= MAX_VISIBLE) {
    btn.classList.add("hidden");
    return;
  }
  btn.classList.remove("hidden");
  const sisa = totalCount - MAX_VISIBLE;
  btn.textContent = isExpanded
    ? `Tampilkan Lebih Sedikit (${MAX_VISIBLE} terbaru)`
    : `Lihat Selengkapnya (+${sisa} data lainnya)`;
  btn.onclick = onToggle;
}

function renderLedger() {
  const visiblePurchases = showAllLedger ? purchasesCache : purchasesCache.slice(0, MAX_VISIBLE);
  document.getElementById("ledgerBadge").textContent = `${purchasesCache.length} Item`;

  document.getElementById("expenseDetailTable").innerHTML = visiblePurchases.map((p) => {
    const unitPrice = Number(p.unit_price || (p.qty ? Number(p.total_cost || 0) / Number(p.qty) : 0));
    const whAdmin = p.warehouse_admin_name || p.confirmed_by || "";
    const reportedAdmin = p.report_to_admin || "";
    const waktu = formatDateTimeID(p.created_at);
    const arrived = isArrived(p);

    return `
      <tr>
        <td>
          <strong>${p.component_name}</strong><br>
          <small style="color:#64748b">Qty: ${p.qty} pcs</small><br>
          <small style="color:#2563eb; font-weight:600;">&#128339; ${waktu}</small>
        </td>
        <td>${rp(unitPrice)} / pcs</td>
        <td><strong style="color:#059669">${rp(p.total_cost)}</strong></td>
        <td>
          <strong>${p.requested_by || "-"}</strong><br>
          <small style="color:#64748b">Pelapor</small>
        </td>
        <td>
          ${whAdmin
            ? `<strong>${whAdmin}</strong><br><small style="color:#15803d">Menyetujui Gudang</small>`
            : `<span style="color:#b45309; font-weight:600;">Menunggu Admin Gudang</span>`}
        </td>
        <td>
          <span class="status-pill ${arrived ? "pill-done" : (whAdmin ? "pill-done" : "pill-pending")}">${arrived ? "Komponen Tiba" : (whAdmin ? "Disetujui Gudang" : (p.status || "pengajuan"))}</span>
          <div style="margin-top:6px; font-size:0.78rem; color:#334155;">
            <strong>Dilaporkan ke Admin Utama:</strong> ${reportedAdmin ? `Admin Utama (${reportedAdmin})` : "Belum dilaporkan ke Admin Utama"}<br>
            <strong>Keterangan:</strong> ${p.operator_note || p.reason || "-"}
            ${p.warehouse_note ? `<br><strong>Ket. Admin Gudang:</strong> ${p.warehouse_note}` : ""}
          </div>
        </td>
      </tr>
    `;
  }).join("") || `<tr><td colspan="6">Belum ada data pengeluaran pembelian.</td></tr>`;

  updateToggleButton("toggleLedgerBtn", purchasesCache.length, showAllLedger, () => {
    showAllLedger = !showAllLedger;
    renderLedger();
  });
}

// Menampilkan pengajuan pembelian beserta tombol yang sesuai hak akses.
function renderPurchases() {
  const visiblePurchases = showAllPurchases ? purchasesCache : purchasesCache.slice(0, MAX_VISIBLE);
  document.getElementById("purchaseBadge").textContent = purchasesCache.length;

  document.getElementById("purchaseList").innerHTML = visiblePurchases.map((p) => {
    const unitPrice = Number(p.unit_price || (p.qty ? Number(p.total_cost || 0) / Number(p.qty) : 0));
    const whAdmin = p.warehouse_admin_name || p.confirmed_by || "";
    const alreadyApprovedByWarehouse = Boolean(whAdmin);
    const alreadyReportedToMainAdmin = Boolean(p.report_to_admin);
    const arrived = isArrived(p);
    const waktu = formatDateTimeID(p.created_at);

    const canShowWarehouseApproveBtn = isWarehouseAdmin && !alreadyApprovedByWarehouse;
    const canShowArriveBtn = (isWarehouseAdmin || isMainAdmin) && alreadyApprovedByWarehouse && !arrived;
    const canShowReportAdminBtn = (isWarehouseAdmin || isMainAdmin) && alreadyApprovedByWarehouse && !alreadyReportedToMainAdmin;

    return `
      <div class="item-card">
        <div class="item-top">
          <div>
            <div class="item-title">${p.component_name} (${p.qty} pcs)</div>
            <div class="item-date">&#128339; ${waktu}</div>
            <div class="price-highlight">${rp(p.total_cost)}</div>
            <div class="price-breakdown">Harga Satuan: ${rp(unitPrice)} / pcs &times; ${p.qty} pcs</div>
          </div>
          <span class="status-pill ${arrived || alreadyApprovedByWarehouse ? "pill-done" : "pill-pending"}">${arrived ? "Komponen Tiba" : (alreadyApprovedByWarehouse ? "Disetujui Admin Gudang" : (p.status || "pengajuan"))}</span>
        </div>
        <div class="meta-grid">
          <div><span>Nama Pelapor</span><strong>${p.requested_by || "-"}</strong></div>
          <div><span>Nama Admin Gudang</span><strong>${whAdmin || "Belum disetujui Admin Gudang"}</strong></div>
          <div><span>Dilaporkan ke Admin Utama</span><strong>${p.report_to_admin ? `Admin Utama — ${p.report_to_admin}` : "Belum dilaporkan ke Admin Utama"}</strong></div>
        </div>
        <div class="note-box">
          <strong>Keterangan (Wajib):</strong> ${p.operator_note || p.reason || "-"}
          ${p.warehouse_note ? `<br><strong>Keterangan Admin Gudang (${whAdmin}):</strong> ${p.warehouse_note}` : ""}
          ${p.admin_note ? `<br><strong>Catatan Laporan Admin Utama:</strong> ${p.admin_note}` : ""}
        </div>
        <div class="card-actions">
          ${canShowWarehouseApproveBtn ? `<button type="button" class="btn btn-amber" onclick="openWarehouseApprove(${p.id})">Setujui (Admin Gudang)</button>` : ""}
          ${canShowArriveBtn ? `<button type="button" class="btn btn-green" onclick="confirmComponentArrived(${p.id})">Konfirmasi Komponen Tiba</button>` : ""}
          ${canShowReportAdminBtn ? `<button type="button" class="btn btn-blue" onclick="openReportToAdmin(${p.id})">Laporkan ke Admin Utama</button>` : ""}
        </div>
      </div>
    `;
  }).join("") || "<p>Belum ada pengajuan pembelian.</p>";

  updateToggleButton("togglePurchaseBtn", purchasesCache.length, showAllPurchases, () => {
    showAllPurchases = !showAllPurchases;
    renderPurchases();
  });
}

function renderDamaged() {
  const visibleDamaged = showAllDamaged ? damagedCache : damagedCache.slice(0, MAX_VISIBLE);
  document.getElementById("damagedBadge").textContent = damagedCache.length;

  document.getElementById("damagedList").innerHTML = visibleDamaged.map((d) => {
    const confirmed = Boolean(d.confirmed_by);
    const canShowConfirmBtn = isWarehouseAdmin && !confirmed;
    const waktu = formatDateTimeID(d.created_at);

    return `
      <div class="item-card">
        <div class="item-top">
          <div>
            <div class="item-title">${d.component_name} (${d.qty} pcs)</div>
            <div class="item-date">&#128339; ${waktu}</div>
            <div class="price-breakdown">Harga Satuan: ${rp(d.unitPrice)} | Total Komponen yang Rusak: <strong>${d.qty} pcs</strong> (${rp(d.loss)})</div>
          </div>
          <span class="status-pill ${confirmed ? "pill-done" : "pill-danger"}">${confirmed ? "Dikonfirmasi" : (d.status || "proses")}</span>
        </div>
        <div class="meta-grid">
          <div><span>Nama Pelapor</span><strong>${d.reported_by || "-"}</strong></div>
          <div><span>Nama Admin Gudang</span><strong>${d.confirmed_by || "Belum diproses Admin Gudang"}</strong></div>
          <div><span>Dilaporkan ke Admin Utama</span><strong>${confirmed ? `Admin Utama (Terdata oleh ${d.confirmed_by})` : "Menunggu konfirmasi Admin Gudang"}</strong></div>
          <div><span>Lama Pemakaian</span><strong>${d.usage_duration || "-"}</strong></div>
        </div>
        <div class="note-box">
          <strong>Keterangan Kerusakan (Wajib):</strong> ${d.keterangan || d.cause || "-"}
          ${d.warehouse_confirm_note ? `<br><strong>Keterangan Admin Gudang (${d.confirmed_by}):</strong> ${d.warehouse_confirm_note}` : ""}
        </div>
        ${canShowConfirmBtn ? `<div class="card-actions"><button type="button" class="btn btn-green" onclick="openConfirmDamaged(${d.id})">Konfirmasi Admin Gudang</button></div>` : ""}
      </div>
    `;
  }).join("") || "<p>Belum ada laporan komponen rusak.</p>";

  updateToggleButton("toggleDamagedBtn", damagedCache.length, showAllDamaged, () => {
    showAllDamaged = !showAllDamaged;
    renderDamaged();
  });
}

// Memperbarui tabel pemantauan jumlah stok dan nilai persediaan.
function renderStockMonitor() {
  document.getElementById("stockBadge").textContent = `${componentsCache.length} Komponen`;
  const visibleComponents = showAllStock
    ? componentsCache
    : componentsCache.slice(0, MAX_VISIBLE);
  document.getElementById("stockMonitorTable").innerHTML = visibleComponents.map((c) => {
    const stock = Number(c.stock || 0);
    const unitPrice = Number(c.unit_price || 0);
    return `
      <tr>
        <td><strong>${c.code || "-"}</strong></td>
        <td><strong>${c.name || "-"}</strong></td>
        <td><span class="status-pill ${stock > 0 ? "pill-done" : "pill-danger"}">${stock} pcs</span></td>
        <td>${rp(unitPrice)}</td>
        <td><strong style="color:#059669">${rp(stock * unitPrice)}</strong></td>
      </tr>
    `;
  }).join("") || `<tr><td colspan="5">Belum ada stok komponen tercatat di gudang.</td></tr>`;

  updateToggleButton("toggleStockBtn", componentsCache.length, showAllStock, () => {
    showAllStock = !showAllStock;
    renderStockMonitor();
  });
}

async function loadFinance() {
  const res = await fetch(BASE_URL + "api?action=get_finance");
  const data = await res.json();

  componentsCache = data.components || [];
  purchasesCache = data.purchases || [];
  const rawDamaged = data.damaged || [];

  damagedCache = rawDamaged.map((d) => {
    const qty = Number(d.qty || 0);
    const unitPrice = Number(d.unit_price || 0) || findComponentPrice(d.component_name);
    const loss = Number(d.total_loss || 0) || (qty * unitPrice);
    return { ...d, qty, unitPrice, loss };
  });

  const stockVal = componentsCache.reduce((s, c) => s + (Number(c.stock || 0) * Number(c.unit_price || 0)), 0);
  const prTotal = purchasesCache.reduce((s, p) => s + Number(p.total_cost || 0), 0);
  const prPend = purchasesCache
    .filter((p) => !isArrived(p))
    .reduce((s, p) => s + Number(p.total_cost || 0), 0);
  const dmLoss = damagedCache.reduce((s, d) => s + d.loss, 0);

  document.getElementById("statStockValue").textContent = rp(stockVal);
  document.getElementById("statStockCount").textContent = `${componentsCache.length} jenis komponen`;
  document.getElementById("statPurchaseTotal").textContent = rp(prTotal);
  document.getElementById("statPurchaseCount").textContent = `${purchasesCache.length} pengajuan tercatat`;
  document.getElementById("statPendingCost").textContent = rp(prPend);
  document.getElementById("statDamagedLoss").textContent = rp(dmLoss);
  document.getElementById("statDamagedCount").textContent = `${damagedCache.length} laporan kerusakan`;

  renderLedger();
  renderPurchases();
  renderDamaged();
  renderStockMonitor();
}

// ===== FORMULIR PENGAJUAN DAN PERSETUJUAN =====
document.getElementById("purchaseForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const note = document.getElementById("prNote").value.trim();
  if (!note) return showToast("Keterangan wajib diisi!");

  const fd = new FormData();
  fd.append("component_name", document.getElementById("prName").value.trim());
  fd.append("qty", document.getElementById("prQty").value);
  fd.append("unit_price", document.getElementById("prUnitPrice").value);
  fd.append("total_cost", document.getElementById("prCost").value);
  fd.append("operator_note", note);
  fd.append("requested_by", userName);
  if (document.getElementById("prPhoto").files[0]) {
    fd.append("photo", document.getElementById("prPhoto").files[0]);
  }

  const res = await fetch(BASE_URL + "api?action=add_purchase", { method: "POST", body: fd });
  const out = await res.json();
  if (out.status === "error") return showToast(out.message);

  e.target.reset();
  purchaseModal.classList.add("hidden");
  showToast("Pengajuan pembelian berhasil disimpan.");
  loadFinance();
});

document.getElementById("warehouseApproveForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!isWarehouseAdmin) return showToast("Hanya Admin Gudang yang diizinkan menyetujui!");

  const note = document.getElementById("waNote").value.trim();
  if (!note) return showToast("Keterangan persetujuan wajib diisi!");

  const fd = new FormData();
  fd.append("id", document.getElementById("waPurchaseId").value);
  fd.append("warehouse_admin_name", userName);
  fd.append("warehouse_note", note);

  const res = await fetch(BASE_URL + "api?action=approve_warehouse_purchase", { method: "POST", body: fd });
  const out = await res.json();
  if (out.status === "error") return showToast(out.message);

  e.target.reset();
  warehouseApproveModal.classList.add("hidden");
  showToast("Persetujuan Admin Gudang tersimpan.");
  loadFinance();
});

document.getElementById("reportAdminForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const note = document.getElementById("raNote").value.trim();
  if (!note) return showToast("Keterangan laporan ke Admin Utama wajib diisi!");

  const fd = new FormData();
  fd.append("id", document.getElementById("raPurchaseId").value);
  fd.append("warehouse_admin_name", userName);
  fd.append("report_to_admin", note);
  fd.append("admin_note", note);

  const res = await fetch(BASE_URL + "api?action=report_to_admin_purchase", { method: "POST", body: fd });
  const out = await res.json();
  if (out.status === "error") return showToast(out.message);

  e.target.reset();
  reportAdminModal.classList.add("hidden");
  showToast("Laporan berhasil diteruskan ke Admin Utama.");
  loadFinance();
});

document.getElementById("damagedForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const ket = document.getElementById("dmKeterangan").value.trim();
  if (!ket) return showToast("Keterangan kerusakan wajib diisi!");

  const fd = new FormData();
  fd.append("component_name", document.getElementById("dmName").value.trim());
  fd.append("qty", document.getElementById("dmQty").value);
  fd.append("unit_price", document.getElementById("dmUnitPrice").value);
  fd.append("usage_duration", document.getElementById("dmUsage").value.trim());
  fd.append("keterangan", ket);
  fd.append("reported_by", userName);
  if (document.getElementById("dmPhoto").files[0]) {
    fd.append("photo", document.getElementById("dmPhoto").files[0]);
  }

  const res = await fetch(BASE_URL + "api?action=add_damaged", { method: "POST", body: fd });
  const out = await res.json();
  if (out.status === "error") return showToast(out.message);

  e.target.reset();
  damagedModal.classList.add("hidden");
  showToast("Laporan komponen rusak tersimpan.");
  loadFinance();
});

document.getElementById("confirmDamagedForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  if (!isWarehouseAdmin) return showToast("Hanya Admin Gudang yang diizinkan mengonfirmasi!");

  const note = document.getElementById("cdmNote").value.trim();
  if (!note) return showToast("Keterangan konfirmasi wajib diisi!");

  const fd = new FormData();
  fd.append("id", document.getElementById("cdmId").value);
  fd.append("confirmed_by", userName);
  fd.append("warehouse_confirm_note", note);

  const res = await fetch(BASE_URL + "api?action=confirm_damaged", { method: "POST", body: fd });
  const out = await res.json();
  if (out.status === "error") return showToast(out.message);

  e.target.reset();
  confirmDamagedModal.classList.add("hidden");
  showToast("Konfirmasi Admin Gudang tersimpan & stok diperbarui.");
  loadFinance();
});

function updateClock() {
  const now = new Date();
  const tgl = now.toLocaleDateString("id-ID", { weekday: "short", day: "2-digit", month: "short", year: "numeric" });
  const jam = now.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit", second: "2-digit" });
  document.getElementById("liveClock").textContent = `${tgl} | ${jam}`;
}
updateClock();
setInterval(updateClock, 1000);

loadFinance();

// ==========================================
// PENGATURAN & EKSPOR KAIN GUDANG
// ==========================================
const exportFabricModal = document.getElementById("exportFabricModal");
const openExportFabricBtn = document.getElementById("openExportFabricBtn");
const closeExportFabricModal = document.getElementById("closeExportFabricModal");
const exportFabricForm = document.getElementById("exportFabricForm");

if (openExportFabricBtn && exportFabricModal) {
  openExportFabricBtn.addEventListener("click", () => exportFabricModal.classList.remove("hidden"));
}
if (closeExportFabricModal && exportFabricModal) {
  closeExportFabricModal.addEventListener("click", () => exportFabricModal.classList.add("hidden"));
}
if (exportFabricModal) {
  exportFabricModal.addEventListener("click", (e) => {
    if (e.target === exportFabricModal) exportFabricModal.classList.add("hidden");
  });
}

function escapeEx(value) {
  return String(value ?? "").replace(/[&<>"']/g, (ch) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
  })[ch]);
}

function formatExportStatusLabel(status) {
  if (status === "terekspor") return "Terekspor (Selesai)";
  if (status === "dikonfirmasi") return "Dikonfirmasi Admin";
  return "Menunggu Konfirmasi";
}

async function loadFabricExports() {
  try {
    const res = await fetch(BASE_URL + "api?action=get_fabric_exports");
    const data = await res.json();
    if (!res.ok || data.status !== "ok") return;

    const summary = data.summary || {};
    const availEl = document.getElementById("statFabricAvailable");
    const subEl = document.getElementById("statFabricSub");
    const badgeEl = document.getElementById("fabricExportBadge");
    const tbody = document.getElementById("fabricExportTable");
    const stockCodeBadge = document.getElementById("fabricStockCodeBadge");
    const stockCodeTbody = document.getElementById("fabricStockCodeTable");
    const stockByCode = data.stock_by_code || [];
    const exportsList = data.exports || [];

    fabricSummaryCache = summary;
    fabricStockByCodeCache = stockByCode;
    fabricExportsCache = exportsList;

    if (stockCodeBadge) {
      stockCodeBadge.textContent = `${stockByCode.length} Kode Kain`;
    }
    if (stockCodeTbody) {
      stockCodeTbody.innerHTML = stockByCode.map((row) => `
        <tr>
          <td><strong>${escapeEx(row.fabric_code)}</strong></td>
          <td>${escapeEx(row.machine_number || row.fabric_type)}</td>
          <td>${Number(row.produced_meters || 0).toLocaleString("id-ID", { maximumFractionDigits: 2 })} m</td>
          <td style="color:#dc2626;">${Number(row.exported_meters || 0).toLocaleString("id-ID", { maximumFractionDigits: 2 })} m</td>
          <td style="color:#15803d; font-weight:700;">${Number(row.available_meters || 0).toLocaleString("id-ID", { maximumFractionDigits: 2 })} m</td>
        </tr>
      `).join("") || '<tr><td colspan="5">Belum ada stok kain di gudang.</td></tr>';
    }

    if (availEl) {
      availEl.textContent = `${Number(summary.available_meters || 0).toLocaleString("id-ID", { maximumFractionDigits: 2 })} m`;
    }
    if (subEl) {
      subEl.textContent = `${Number(summary.exported_meters || 0).toLocaleString("id-ID", { maximumFractionDigits: 2 })} m sudah diekspor`;
    }
    if (badgeEl) {
      badgeEl.textContent = `${exportsList.length} Pengajuan`;
    }
    renderFabricExportsTable();
  } catch (err) {
    console.error("Gagal memuat ekspor kain:", err);
  }
}

let showAllFabricExports = false;

function renderFabricExportsTable() {
  const tbody = document.getElementById("fabricExportTable");
  if (!tbody) return;
  const exportsList = fabricExportsCache || [];
  const visibleExports = showAllFabricExports ? exportsList : exportsList.slice(0, MAX_VISIBLE);

  tbody.innerHTML = visibleExports.map((ex) => {
    let actionHtml = "-";
    if (ex.status === "menunggu_konfirmasi" && isMainAdmin) {
      actionHtml = `<button type="button" class="btn btn-blue btn-confirm-ex" data-id="${Number(ex.id)}">Konfirmasi</button>`;
    } else if (ex.status === "dikonfirmasi" && (isMainAdmin || isWarehouseAdmin)) {
      actionHtml = `<button type="button" class="btn btn-green btn-complete-ex" data-id="${Number(ex.id)}">Ekspor Kain</button>`;
    } else if (ex.status === "terekspor") {
      actionHtml = `<span style="color:#15803d; font-weight:700;">Selesai</span>`;
    } else {
      actionHtml = `<span style="color:#64748b; font-size:0.78rem;">Menunggu Admin Utama</span>`;
    }

    return `
      <tr>
        <td>${escapeEx(formatDateTimeID(ex.created_at))}</td>
        <td><strong>${Number(ex.qty_meters || 0).toLocaleString("id-ID", { maximumFractionDigits: 2 })} m</strong></td>
        <td>${escapeEx(ex.fabric_type)}<br><small style="color:#64748b">${escapeEx(ex.fabric_code)}</small></td>
        <td>${escapeEx(ex.company_name)}</td>
        <td><strong>${escapeEx(ex.country)}</strong><br><small style="color:#64748b">${escapeEx(ex.destination_address)}</small></td>
        <td>${escapeEx(ex.requested_by)}<br><small style="color:#2563eb; font-weight:700;">${escapeEx(formatExportStatusLabel(ex.status))}</small>${ex.confirmed_by ? `<br><small style="color:#64748b">Konf: ${escapeEx(ex.confirmed_by)}</small>` : ""}</td>
        <td>${actionHtml}</td>
      </tr>
    `;
  }).join("") || '<tr><td colspan="7">Belum ada pengaturan / pengajuan ekspor kain.</td></tr>';

  tbody.querySelectorAll(".btn-confirm-ex").forEach((btn) => {
    btn.addEventListener("click", async () => {
      const resC = await fetch(BASE_URL + "api?action=confirm_fabric_export", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id: Number(btn.dataset.id) })
      });
      const outC = await resC.json();
      showToast(outC.message || "Ekspor dikonfirmasi.");
      loadFabricExports();
    });
  });

  tbody.querySelectorAll(".btn-complete-ex").forEach((btn) => {
    btn.addEventListener("click", async () => {
      const resE = await fetch(BASE_URL + "api?action=complete_fabric_export", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id: Number(btn.dataset.id) })
      });
      const outE = await resE.json();
      showToast(outE.message || "Ekspor selesai.");
      loadFabricExports();
    });
  });

  updateToggleButton("toggleFabricExportBtn", exportsList.length, showAllFabricExports, () => {
    showAllFabricExports = !showAllFabricExports;
    renderFabricExportsTable();
  });
}

if (exportFabricForm) {
  exportFabricForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    const payload = {
      qty_meters: document.getElementById("exQtyMeters").value,
      fabric_type: document.getElementById("exFabricType").value.trim(),
      fabric_code: document.getElementById("exFabricCode").value.trim(),
      company_name: document.getElementById("exCompanyName").value.trim(),
      country: document.getElementById("exCountry").value.trim(),
      destination_address: document.getElementById("exAddress").value.trim(),
      notes: document.getElementById("exNotes").value.trim()
    };

    const qtyNum = Number(payload.qty_meters || 0);
    const codeRow = (fabricStockByCodeCache || []).find(
      (r) => String(r.fabric_code || "").trim().toUpperCase() === payload.fabric_code.toUpperCase()
    );
    if (!codeRow) {
      return showToast(`Tidak bisa ekspor: kode kain ${payload.fabric_code} tidak ada di stok gudang.`);
    }
    const availCode = Number(codeRow.available_meters || 0);
    if (qtyNum > availCode) {
      return showToast(
        `Tidak bisa ekspor ${qtyNum.toLocaleString("id-ID")} m: stok kode kain ${payload.fabric_code} hanya ${availCode.toLocaleString("id-ID", { maximumFractionDigits: 2 })} m.`
      );
    }

    const res = await fetch(BASE_URL + "api?action=add_fabric_export", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    });
    const out = await res.json();
    if (!res.ok || out.status !== "ok") {
      return showToast(out.message || "Gagal mengajukan ekspor kain.");
    }

    exportFabricForm.reset();
    exportFabricModal?.classList.add("hidden");
    showToast(out.message || "Pengajuan ekspor kain berhasil dikirim ke Admin Utama.");
    loadFabricExports();
  });
}

loadFabricExports();

// ==========================================
// EXPORT LAPORAN EXCEL KEUANGAN & GUDANG
// ==========================================
function exportFinanceToExcel() {
  if (typeof XLSX === "undefined") {
    return showToast("Library Excel sedang dimuat, silakan coba beberapa detik lagi.");
  }

  const now = new Date();
  const exportedAtText = now.toLocaleString("id-ID", {
    weekday: "long", day: "2-digit", month: "long", year: "numeric",
    hour: "2-digit", minute: "2-digit", second: "2-digit"
  }) + " WIB";
  const pad2 = (n) => String(n).padStart(2, "0");
  const fileStamp = `${now.getFullYear()}-${pad2(now.getMonth() + 1)}-${pad2(now.getDate())}_${pad2(now.getHours())}-${pad2(now.getMinutes())}`;

  const wb = XLSX.utils.book_new();

  // Sheet 1: Info & Ringkasan
  XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet([{
    "Judul Laporan": "Laporan Keuangan & Stok Gudang MaintEx",
    "Tanggal & Waktu Ekspor": exportedAtText,
    "Dicetak Oleh": userName,
    "Nilai Stok Gudang": document.getElementById("statStockValue")?.textContent || "Rp 0",
    "Total Pengeluaran Pembelian": document.getElementById("statPurchaseTotal")?.textContent || "Rp 0",
    "Biaya Proses / Belum Selesai": document.getElementById("statPendingCost")?.textContent || "Rp 0",
    "Nilai Komponen Rusak": document.getElementById("statDamagedLoss")?.textContent || "Rp 0",
    "Total Kain Tersedia (m)": Number(fabricSummaryCache.available_meters || 0),
    "Total Kain Diekspor (m)": Number(fabricSummaryCache.exported_meters || 0)
  }]), "Info & Ringkasan");

  // Sheet 2: Rincian & Pengajuan Pembelian
  const purchaseRows = (purchasesCache || []).map((p, idx) => ({
    "No": idx + 1,
    "Waktu": formatDateTimeID(p.created_at),
    "Nama Barang": p.component_name || "-",
    "Qty (pcs)": Number(p.qty || 0),
    "Harga Satuan (Rp)": Number(p.unit_price || 0),
    "Total Pengeluaran (Rp)": Number(p.total_cost || 0),
    "Status": p.status || "pengajuan",
    "Pelapor": p.requested_by || "-",
    "Admin Gudang": p.warehouse_admin_name || p.confirmed_by || "-",
    "Dilaporkan ke Admin Utama": p.report_to_admin || "-",
    "Keterangan Operator": p.operator_note || p.reason || "-",
    "Keterangan Gudang": p.warehouse_note || "-"
  }));
  XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(purchaseRows), "Pembelian Komponen");

  // Sheet 3: Daftar Komponen Rusak
  const damagedRows = (damagedCache || []).map((d, idx) => ({
    "No": idx + 1,
    "Waktu": formatDateTimeID(d.created_at),
    "Nama Komponen": d.component_name || "-",
    "Qty (pcs)": Number(d.qty || 0),
    "Harga Satuan (Rp)": Number(d.unit_price || 0),
    "Total Nilai Rusak (Rp)": Number(d.qty || 0) * Number(d.unit_price || 0),
    "Lama Pemakaian": d.usage_duration || "-",
    "Pelapor": d.reported_by || "-",
    "Status": d.status || "-",
    "Keterangan": d.keterangan || d.reason || "-"
  }));
  XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(damagedRows), "Komponen Rusak");

  // Sheet 4: Stok Komponen Gudang
  const stockRows = (componentsCache || []).map((c, idx) => ({
    "No": idx + 1,
    "Kode": c.code || "-",
    "Nama Komponen": c.name || "-",
    "Stok Saat Ini (pcs)": Number(c.stock || 0),
    "Harga Satuan (Rp)": Number(c.unit_price || 0),
    "Nilai Stok (Rp)": Number(c.stock || 0) * Number(c.unit_price || 0)
  }));
  XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(stockRows), "Stok Komponen");

  // Sheet 5: Stok Kain Gudang per Kode & Nomor Mesin
  const fabricStockRows = (fabricStockByCodeCache || []).map((row, idx) => ({
    "No": idx + 1,
    "Kode Kain": row.fabric_code || "-",
    "Nomor Mesin": row.machine_number || row.fabric_type || "-",
    "Total Produksi (m)": Number(row.produced_meters || 0),
    "Sudah Diekspor (m)": Number(row.exported_meters || 0),
    "Stok Tersedia (m)": Number(row.available_meters || 0)
  }));
  XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(fabricStockRows), "Stok Kain Gudang");

  // Sheet 6: Laporan Ekspor Kain
  const exportRows = (fabricExportsCache || []).map((ex, idx) => ({
    "No": idx + 1,
    "Waktu Pengajuan": formatDateTimeID(ex.created_at),
    "Jumlah Meter (m)": Number(ex.qty_meters || 0),
    "Nomor Mesin": ex.fabric_type || "-",
    "Kode Kain": ex.fabric_code || "-",
    "PT Tujuan": ex.company_name || "-",
    "Negara Tujuan": ex.country || "-",
    "Alamat Tujuan": ex.destination_address || "-",
    "Pelapor": ex.requested_by || "-",
    "Status": formatExportStatusLabel(ex.status),
    "Dikonfirmasi Admin": ex.confirmed_by || "-",
    "Waktu Ekspor": ex.exported_at ? formatDateTimeID(ex.exported_at) : "-",
    "Keterangan": ex.notes || "-"
  }));
  XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(exportRows), "Ekspor Kain");

  XLSX.writeFile(wb, `Laporan_Keuangan_MaintEx_${fileStamp}.xlsx`);
  showToast(`Laporan Excel Keuangan (${fileStamp}) berhasil diunduh!`);
}

const exportFinanceExcelBtn = document.getElementById("exportFinanceExcelBtn");
if (exportFinanceExcelBtn) {
  exportFinanceExcelBtn.addEventListener("click", exportFinanceToExcel);
}