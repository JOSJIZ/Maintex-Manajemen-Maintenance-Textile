// Memuat dan merender laporan mesin serta pengajuan barang khusus Admin Utama.
const MAX_VISIBLE_REPORT_ROWS = 5;
const pageMessage = document.getElementById("pageMessage");
let machineReports = [];
let purchaseReports = [];
let showAllMachineReports = false;
let showAllPurchaseReports = false;
let showAllFabricExportReports = false;

function escapeHtml(value) {
  return String(value ?? "").replace(/[&<>"']/g, (character) => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;"
  })[character]);
}

function formatCurrency(value) {
  return `Rp ${Number(value || 0).toLocaleString("id-ID")}`;
}

function updateShowMore(buttonId, rows, expanded, onToggle) {
  const button = document.getElementById(buttonId);
  button.classList.toggle("hidden", rows.length <= MAX_VISIBLE_REPORT_ROWS);
  button.textContent = expanded
    ? "Tampilkan lebih sedikit"
    : `Lihat selengkapnya (+${rows.length - MAX_VISIBLE_REPORT_ROWS} data)`;
  button.onclick = onToggle;
}

function formatCondition(status) {
  const key = String(status || "").toLowerCase();
  if (key === "nyala") return "Nyala";
  if (key === "maintenance") return "Maintenance";
  if (key === "mati") return "Mati";
  return status ? String(status) : "-";
}

function formatEventType(eventType) {
  const map = {
    potong_kain: "Potong Kain",
    ganti_beam: "Ganti Beam",
    ganti_pakan: "Ganti Pakan",
    maintenance: "Maintenance Mesin",
    mati: "Mesin Mati",
    target_potong: "Target Potong Tercapai",
    target_beam: "Beam Habis"
  };
  return map[eventType] || String(eventType || "-");
}

function renderMachineReports() {
  const rows = showAllMachineReports
    ? machineReports
    : machineReports.slice(0, MAX_VISIBLE_REPORT_ROWS);

  document.getElementById("machineReportCount").textContent = `${machineReports.length} laporan`;
  document.getElementById("machineReportTable").innerHTML = rows.map((report) => {
    const kondisi = formatCondition(report.machine_status || report.current_machine_status);
    const detailKode = (report.rpm || report.kain_code || report.beam_code || report.pakan_code)
      ? `<br><small style="color:#64748b">${escapeHtml(report.rpm ?? "-")} RPM &bull; ${escapeHtml(report.kain_code || "-")} / ${escapeHtml(report.beam_code || "-")} / ${escapeHtml(report.pakan_code || "-")}</small>`
      : "";
    return `
    <tr>
      <td>${escapeHtml(report.created_at)}</td>
      <td>${escapeHtml(report.machine_code || `Mesin #${report.machine_id}`)}<br>${escapeHtml(report.machine_model || "")}</td>
      <td>${escapeHtml(formatEventType(report.event_type))}</td>
      <td>${escapeHtml(report.reporter_name)}</td>
      <td><strong>${escapeHtml(kondisi)}</strong>${detailKode}</td>
      <td>${escapeHtml(report.duration_minutes ?? "-")} menit</td>
      <td>${escapeHtml(report.reason || "-")}</td>
    </tr>
  `;
  }).join("") || '<tr><td colspan="7">Belum ada laporan mesin.</td></tr>';

  updateShowMore("toggleMachineReports", machineReports, showAllMachineReports, () => {
    showAllMachineReports = !showAllMachineReports;
    renderMachineReports();
  });
}

function renderPurchaseReports() {
  const rows = showAllPurchaseReports
    ? purchaseReports
    : purchaseReports.slice(0, MAX_VISIBLE_REPORT_ROWS);

  document.getElementById("purchaseReportCount").textContent = `${purchaseReports.length} pengajuan`;
  document.getElementById("purchaseReportTable").innerHTML = rows.map((purchase) => `
    <tr>
      <td>${escapeHtml(purchase.created_at)}</td>
      <td>${escapeHtml(purchase.component_name)}</td>
      <td>${escapeHtml(purchase.qty)} pcs</td>
      <td>${formatCurrency(purchase.total_cost)}</td>
      <td>${escapeHtml(purchase.status || "pengajuan")}</td>
      <td>${escapeHtml(purchase.requested_by || "-")}<br>Gudang: ${escapeHtml(purchase.warehouse_admin_name || purchase.confirmed_by || "-")}</td>
      <td>${escapeHtml(purchase.operator_note || purchase.reason || "-")}<br>${escapeHtml(purchase.warehouse_note || purchase.admin_note || "")}</td>
    </tr>
  `).join("") || '<tr><td colspan="7">Belum ada pengajuan barang.</td></tr>';

  updateShowMore("togglePurchaseReports", purchaseReports, showAllPurchaseReports, () => {
    showAllPurchaseReports = !showAllPurchaseReports;
    renderPurchaseReports();
  });
}

let fabricExports = [];

function formatExportStatus(status) {
  if (status === "terekspor") return "Terekspor (Selesai)";
  if (status === "dikonfirmasi") return "Dikonfirmasi Admin";
  return "Menunggu Konfirmasi";
}

function renderFabricExports(summary = {}) {
  const badge = document.getElementById("fabricStockBadge");
  if (badge) {
    const avail = Number(summary.available_meters ?? 0).toLocaleString("id-ID", { maximumFractionDigits: 2 });
    badge.textContent = `Gudang: ${avail} m`;
  }
  const tbody = document.getElementById("fabricExportReportTable");
  if (!tbody) return;

  const visibleExports = showAllFabricExportReports
    ? fabricExports
    : fabricExports.slice(0, MAX_VISIBLE_REPORT_ROWS);

  tbody.innerHTML = visibleExports.map((ex) => {
    let actionHtml = "-";
    if (ex.status === "menunggu_konfirmasi") {
      actionHtml = `<button type="button" class="button button-primary confirm-export-btn" data-id="${Number(ex.id)}">Konfirmasi</button>`;
    } else if (ex.status === "dikonfirmasi") {
      actionHtml = `<button type="button" class="button complete-export-btn" data-id="${Number(ex.id)}">Selesaikan Ekspor</button>`;
    } else {
      actionHtml = `<span style="color:#15803d; font-weight:700;">Selesai</span>`;
    }
    return `
      <tr>
        <td>${escapeHtml(ex.created_at)}</td>
        <td><strong>${Number(ex.qty_meters || 0).toLocaleString("id-ID", { maximumFractionDigits: 2 })} m</strong></td>
        <td>${escapeHtml(ex.fabric_type)}<br><small style="color:#64748b">${escapeHtml(ex.fabric_code)}</small></td>
        <td>${escapeHtml(ex.company_name)}</td>
        <td><strong>${escapeHtml(ex.country)}</strong><br><small style="color:#64748b">${escapeHtml(ex.destination_address)}</small></td>
        <td>${escapeHtml(ex.requested_by)}<br><span class="account-role" style="margin-top:4px;">${escapeHtml(formatExportStatus(ex.status))}</span>${ex.confirmed_by ? `<br><small style="color:#64748b">Konf: ${escapeHtml(ex.confirmed_by)}</small>` : ""}</td>
        <td>${actionHtml}</td>
      </tr>
    `;
  }).join("") || '<tr><td colspan="7">Belum ada pengajuan ekspor kain.</td></tr>';

  tbody.querySelectorAll(".confirm-export-btn").forEach((btn) => {
    btn.addEventListener("click", async () => {
      try {
        const res = await fetch(`${BASE_URL}api?action=confirm_fabric_export`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ id: Number(btn.dataset.id) })
        });
        const data = await res.json();
        if (!res.ok || data.status !== "ok") throw new Error(data.message || "Gagal mengonfirmasi ekspor.");
        loadAdminReports();
      } catch (err) {
        pageMessage.textContent = err.message;
      }
    });
  });

  tbody.querySelectorAll(".complete-export-btn").forEach((btn) => {
    btn.addEventListener("click", async () => {
      try {
        const res = await fetch(`${BASE_URL}api?action=complete_fabric_export`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ id: Number(btn.dataset.id) })
        });
        const data = await res.json();
        if (!res.ok || data.status !== "ok") throw new Error(data.message || "Gagal menyelesaikan ekspor.");
        loadAdminReports();
      } catch (err) {
        pageMessage.textContent = err.message;
      }
    });
  });

  updateShowMore("toggleFabricExportReports", fabricExports, showAllFabricExportReports, () => {
    showAllFabricExportReports = !showAllFabricExportReports;
    renderFabricExports(summary);
  });
}

async function loadAdminReports() {
  try {
    const response = await fetch(`${BASE_URL}api?action=admin_reports`);
    const result = await response.json();

    if (!response.ok || result.status !== "ok") {
      throw new Error(result.message || "Gagal memuat laporan admin.");
    }

    machineReports = result.machine_reports || [];
    purchaseReports = result.purchase_reports || [];
    fabricExports = result.fabric_exports || [];
    renderMachineReports();
    renderPurchaseReports();
    renderFabricExports(result.fabric_summary || {});
    pageMessage.textContent = "";
  } catch (error) {
    pageMessage.textContent = error.message;
  }
}

document.getElementById("logoutBtn").addEventListener("click", window.maintexLogout);
loadAdminReports();
window.setInterval(loadAdminReports, 30000);
