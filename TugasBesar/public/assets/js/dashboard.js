// Mengelola dashboard mesin, hak akses, status mesin, dan animasi produksi.
const currentUser = JSON.parse(localStorage.getItem("maintex_current_user") || "null");
if (!currentUser) window.location.href = BASE_URL + "login";

let machines = [];
let activeFilter = "all";
let isEmergencyActive = false;

const sidebarNav = document.getElementById("sidebarNav");
const sidebarOverlay = document.getElementById("sidebarOverlay");
const mobileMenuBtn = document.getElementById("mobileMenuBtn");

function setSidebarOpen(open) {
  sidebarNav.classList.toggle("open", open);
  sidebarOverlay.classList.toggle("show", open);
}

// Menutup navigasi samping setelah pengguna memilih menu pada layar kecil.
mobileMenuBtn.addEventListener("click", () => {
  setSidebarOpen(!sidebarNav.classList.contains("open"));
});

sidebarOverlay.addEventListener("click", () => setSidebarOpen(false));

sidebarNav.querySelectorAll("a.nav-item, button.nav-item").forEach((el) => {
  el.addEventListener("click", () => {
    if (window.innerWidth <= 900) setSidebarOpen(false);
  });
});

document.getElementById("currentUserName").textContent = currentUser.name;
const pill = document.getElementById("currentUserRolePill");
const addBtn = document.getElementById("openAddMachineBtn");
const navAddMachine = document.getElementById("navAddMachine");
const emergencyGlobalBtn = document.getElementById("globalEmergencyBtn");
const navEmergency = document.getElementById("navEmergency");
const notice = document.getElementById("roleNotice");

if (currentUser.role === "admin") {
  pill.textContent = "ADMIN";
  pill.className = "role-pill admin";
  addBtn.classList.remove("hidden");
  navAddMachine.classList.remove("hidden");
  emergencyGlobalBtn.classList.remove("hidden");
  navEmergency.classList.remove("hidden");
  notice.textContent = "Mode Admin (Bebas Tanpa Aturan): Tambah mesin, nyalakan/hentikan mesin, potong kain, atau gunakan Emergency Stop.";
} else if (currentUser.role === "admin_gudang") {
  pill.textContent = "ADMIN GUDANG";
  pill.className = "role-pill admin_gudang";
  notice.textContent = "Mode Admin Gudang: Buka menu Keuangan & Stok untuk mengelola stok komponen dan konfirmasi pembelian.";
} else if (currentUser.role === "operator") {
  pill.textContent = "OPERATOR";
  pill.className = "role-pill operator";
  emergencyGlobalBtn.classList.remove("hidden");
  navEmergency.classList.remove("hidden");
  notice.textContent = "Mode Operator: Klik blok mesin untuk menyalakan kembali mesin, potong kain, melaporkan kondisi, atau Emergency Stop.";
} else {
  pill.textContent = "PENONTON (HANYA LIHAT)";
  pill.className = "role-pill viewer";
  notice.textContent = "Mode Penonton: Anda hanya dapat melihat kondisi dan data mesin tanpa mengubah apa pun.";
}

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

// Menghasilkan media mesin; gunakan ilustrasi SVG bila tidak ada gambar atau video.
function renderMachineMedia(m) {
  if (m.media_type === "video" && m.media_url) {
    const mediaSrc = !m.media_url.startsWith("http") && !m.media_url.startsWith("/") ? BASE_URL + m.media_url : m.media_url;
    return `<video src="${mediaSrc}" autoplay loop muted playsinline></video>`;
  }
  if (m.media_type === "image" && m.media_url) {
    const mediaSrcImg = !m.media_url.startsWith("http") && !m.media_url.startsWith("/") ? BASE_URL + m.media_url : m.media_url;
    return `<img src="${mediaSrcImg}" alt="${m.code}" />`;
  }
  return `
    <svg viewBox="0 0 180 100" fill="none">
      <rect x="18" y="34" width="144" height="52" rx="6" fill="#1e293b"/>
      <rect x="26" y="42" width="128" height="22" rx="3" fill="#334155"/>
      <line x1="30" y1="48" x2="150" y2="48" stroke="#93c5fd" stroke-width="2" stroke-dasharray="4 3"/>
      <line x1="30" y1="54" x2="150" y2="54" stroke="#bfdbfe" stroke-width="2" stroke-dasharray="4 3"/>
      <g class="loom-shuttle"><rect x="78" y="45" width="24" height="12" rx="4" fill="#38bdf8"/></g>
      <g class="loom-wheel"><circle cx="38" cy="76" r="9" fill="#475569" stroke="#cbd5e1" stroke-width="2"/></g>
      <g class="loom-wheel"><circle cx="142" cy="76" r="9" fill="#475569" stroke="#cbd5e1" stroke-width="2"/></g>
      <rect x="44" y="18" width="92" height="14" rx="7" fill="#64748b"/>
    </svg>
  `;
}

function formatStatusText(s) {
  return s === "nyala" ? "Nyala" : s === "maintenance" ? "Maintenance" : "Mati";
}

async function fetchMachines() {
  const res = await fetch(BASE_URL + "api?action=get_machines");
  const data = await res.json();
  if (data.status === "ok") {
    machines = data.machines;
    renderDashboard();
  }
}

// Menyimpan perubahan progres produksi dan status mesin ke API.
async function saveMachineProgress(m) {
  await fetch(BASE_URL + "api?action=auto_progress", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      id: m.id,
      total_kain: Math.round(Number(m.total_kain)),
      kain_proses: Number(m.kain_proses),
      beam_diproses: Number(m.beam_diproses),
      status: m.status
    })
  });
}

async function updateMachineStatus(id, status) {
  const res = await fetch(BASE_URL + "api?action=update_machine", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ id, status })
  });
  return res.json();
}

// ===== EMERGENCY STOP GLOBAL =====
async function triggerEmergencyAll() {
  isEmergencyActive = !isEmergencyActive;

  if (isEmergencyActive) {
    for (const m of machines) {
      if (m.status !== "mati") {
        m.status = "mati";
        await updateMachineStatus(m.id, "mati");
      }
    }
    emergencyGlobalBtn.classList.add("emergency-active");
    emergencyGlobalBtn.textContent = "EMERGENCY AKTIF!";
    showToast("DARURAT! Seluruh mesin dihentikan seketika.");
  } else {
    emergencyGlobalBtn.classList.remove("emergency-active");
    emergencyGlobalBtn.textContent = "EMERGENCY STOP";
    showToast("Status Emergency dimatikan. Mesin dapat dinyalakan kembali.");
  }

  renderDashboard();
}

emergencyGlobalBtn.addEventListener("click", triggerEmergencyAll);
navEmergency.addEventListener("click", triggerEmergencyAll);

function renderDashboard() {
  document.getElementById("countAll").textContent = machines.length;
  document.getElementById("countNyala").textContent = machines.filter((m) => m.status === "nyala").length;
  document.getElementById("countMaint").textContent = machines.filter((m) => m.status === "maintenance").length;
  document.getElementById("countMati").textContent = machines.filter((m) => m.status === "mati").length;

  const grid = document.getElementById("machineGrid");
  const filtered = activeFilter === "all" ? machines : machines.filter((m) => m.status === activeFilter);

  grid.innerHTML = filtered.map((m) => `
    <div class="machine-card status-${m.status}" data-id="${m.id}">
      <div class="machine-visual">
        <span class="machine-code-tag">${m.code}</span>
        <span class="status-pill"><span class="lamp ${m.status}"></span>${formatStatusText(m.status)}</span>
        ${renderMachineMedia(m)}
      </div>
      <div class="machine-body">
        <div class="machine-title">${m.code}</div>
        <div class="machine-model">${m.model}</div>
        <div class="machine-quick-stats">
          <div class="stat-item"><span>Efisiensi</span><strong>${m.efficiency}%</strong></div>
          <div class="stat-item"><span>RPM</span><strong>${m.rpm} RPM</strong></div>
          <div class="stat-item"><span>Kain Proses</span><strong id="kain-${m.id}">${Number(m.kain_proses).toFixed(2)} / ${m.target_potong} m</strong></div>
          <div class="stat-item"><span>Beam Diproses</span><strong id="beam-${m.id}">${Number(m.beam_diproses).toFixed(2)} / ${m.target_beam} m</strong></div>
        </div>
        <div class="card-footer-actions">
          <span style="font-size:0.74rem; color:#2563eb; font-weight:600;">Klik untuk detail &rarr;</span>
          ${currentUser.role === "admin" ? `<button type="button" class="btn-card-delete" data-del="${m.id}">Hapus</button>` : ""}
        </div>
      </div>
    </div>
  `).join("");

  grid.querySelectorAll(".machine-card").forEach((card) => {
    card.addEventListener("click", () => openMachineDetail(card.dataset.id));
  });

  grid.querySelectorAll(".btn-card-delete").forEach((btn) => {
    btn.addEventListener("click", async (e) => {
      e.stopPropagation();
      await fetch(BASE_URL + "api?action=delete_machine", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id: btn.dataset.del })
      });
      await fetchMachines();
      showToast("Mesin dihapus dari database.");
    });
  });
}

// Memfilter kartu mesin berdasarkan status yang dipilih pada kartu ringkasan.
document.getElementById("summaryGrid").querySelectorAll(".summary-card").forEach((card) => {
  card.addEventListener("click", () => {
    document.querySelectorAll(".summary-card").forEach((c) => c.classList.remove("active-filter"));
    card.classList.add("active-filter");
    activeFilter = card.dataset.filter;
    renderDashboard();
  });
});

const detailModal = document.getElementById("detailModal");

// Menyiapkan detail mesin dan kontrol sesuai peran pengguna saat ini.
function openMachineDetail(id) {
  const m = machines.find((item) => String(item.id) === String(id));
  if (!m) return;

  document.getElementById("modalTitle").textContent = `Mesin ${m.code}`;
  document.getElementById("detailMediaBox").innerHTML = `
    <span class="status-pill"><span class="lamp ${m.status}"></span>${formatStatusText(m.status)}</span>
    ${renderMachineMedia(m)}
  `;

  document.getElementById("detailList").innerHTML = `
    <div class="detail-row"><span class="d-label">Nomor Mesin</span><span class="d-val">${m.code}</span></div>
    <div class="detail-row"><span class="d-label">Tipe / Jenis Mesin</span><span class="d-val">${m.model}</span></div>
    <div class="detail-row"><span class="d-label">Kode Kain</span><span class="d-val">${m.kain_code}</span></div>
    <div class="detail-row"><span class="d-label">Kode Pakan</span><span class="d-val">${m.pakan_code}</span></div>
    <div class="detail-row"><span class="d-label">Kode Beam</span><span class="d-val">${m.beam_code}</span></div>
    <div class="detail-row"><span class="d-label">Efisiensi Mesin</span><span class="d-val">${m.efficiency}% (Downtime: ${m.downtime_hours} jam / 24 jam)</span></div>
    <div class="detail-row"><span class="d-label">RPM</span><span class="d-val">${m.rpm} RPM</span></div>
    <div class="detail-row"><span class="d-label">Total Kain Sudah Diproduksi</span><span class="d-val">${m.total_kain} meter</span></div>
    <div class="detail-row"><span class="d-label">Kain Sedang Diproduksi &amp; Target Potong</span><span class="d-val">${Number(m.kain_proses).toFixed(2)} m / Target ${m.target_potong} m</span></div>
    <div class="detail-row"><span class="d-label">Beam Sudah Diproses &amp; Batas Habis</span><span class="d-val">${Number(m.beam_diproses).toFixed(2)} m / Batas ${m.target_beam} m</span></div>
    <div class="detail-row column-row">
      <span class="d-label">Kondisi &amp; Keterangan Lengkap Mesin</span>
      <span class="d-val">${m.keterangan || "-"}<br><br><strong>Riwayat Laporan:</strong><br>${(m.reports || []).join("<br>") || "-"}</span>
    </div>
  `;

  const panel = document.getElementById("modalActionPanel");
  const isOperatorOrAdmin = currentUser.role === "admin" || currentUser.role === "operator";

  if (isOperatorOrAdmin) {
    const resumeBtnHTML = m.status !== "nyala"
      ? `<button type="button" class="btn-resume" id="resumeMachineBtn">&#9654; Nyalakan Mesin Lagi (Lanjut Produksi)</button>`
      : "";
    const cutBtnHTML = Number(m.kain_proses) > 0
      ? `<button type="button" class="btn-cut" id="cutClothNowBtn">&#9986; Potong Kain (${Number(m.kain_proses).toFixed(2)} m)</button>`
      : "";
    const emergencyBtnHTML = `<button type="button" class="btn-emergency ${m.status === "mati" ? "emergency-active" : ""}" style="flex:1;" id="modalEmergencyBtn">EMERGENCY MESIN INI</button>`;

    let roleFormHTML = "";
    if (currentUser.role === "admin") {
      roleFormHTML = `
        <div style="font-size:0.86rem; font-weight:700; color:#1e3a8a; margin-bottom:10px;">Kontrol Penuh Admin (Bebas Tanpa Aturan)</div>
        <div class="grid-2col">
          <div class="form-group"><label>Tipe Mesin</label><input type="text" id="admModel" value="${m.model}"></div>
          <div class="form-group"><label>Status / Lampu</label>
            <select id="admStatus">
              <option value="nyala" ${m.status === "nyala" ? "selected" : ""}>Nyala (Hijau)</option>
              <option value="maintenance" ${m.status === "maintenance" ? "selected" : ""}>Maintenance (Kuning)</option>
              <option value="mati" ${m.status === "mati" ? "selected" : ""}>Mati (Merah)</option>
            </select>
          </div>
          <div class="form-group"><label>Kode Kain</label><input type="text" id="admKain" value="${m.kain_code}"></div>
          <div class="form-group"><label>Kode Pakan</label><input type="text" id="admPakan" value="${m.pakan_code}"></div>
          <div class="form-group"><label>Kode Beam</label><input type="text" id="admBeam" value="${m.beam_code}"></div>
          <div class="form-group"><label>Efisiensi otomatis (24 jam)</label><input type="number" step="0.1" id="admEff" value="${m.efficiency}" readonly></div>
          <div class="form-group"><label>RPM</label><input type="number" id="admRpm" value="${m.rpm}"></div>
          <div class="form-group"><label>Total Kain (m)</label><input type="number" id="admTotalKain" value="${m.total_kain}"></div>
          <div class="form-group"><label>Kain Proses (m)</label><input type="number" step="0.01" id="admProses" value="${Number(m.kain_proses).toFixed(2)}"></div>
          <div class="form-group"><label>Beam Diproses (m)</label><input type="number" step="0.01" id="admBeamProc" value="${Number(m.beam_diproses).toFixed(2)}"></div>
        </div>
        <div class="form-group"><label>Keterangan Lengkap Mesin</label><textarea id="admKet" rows="2">${m.keterangan || ""}</textarea></div>
        <button type="button" class="btn-primary" id="admSaveBtn">Simpan Semua Perubahan</button>
        <button type="button" class="btn-danger" id="admDeleteBtn">Hapus Mesin Ini</button>
      `;
    } else {
      roleFormHTML = `
        <div style="font-size:0.86rem; font-weight:700; color:#b45309; margin-bottom:10px;">Laporan Kondisi Mesin (Operator)</div>
        <div class="grid-2col">
          <div class="form-group"><label>Ganti RPM (Maks 1000)</label><input type="number" id="opRpm" min="100" max="1000" value="${m.rpm}"></div>
          <div class="form-group"><label>Ganti Kode Kain</label><input type="text" id="opKain" value="${m.kain_code}"></div>
          <div class="form-group"><label>Ganti Kode Beam</label><input type="text" id="opBeam" value="${m.beam_code}"></div>
          <div class="form-group"><label>Ganti Kode Pakan</label><input type="text" id="opPakan" value="${m.pakan_code}"></div>
        </div>
        <div class="form-group"><label>Jenis Laporan / Kejadian Mesin</label>
          <select id="opEvent">
            <option value="potong_kain">Potong Kain (Sesuai Hasil Proses) &rarr; Gudang</option>
            <option value="ganti_pakan">Ganti Benang Pakan</option>
            <option value="ganti_beam">Ganti Beam Baru (5.000m)</option>
            <option value="maintenance">Maintenance Mesin</option>
            <option value="mati">Mesin Mati (Wajib Isi Alasan)</option>
          </select>
        </div>
        <div class="form-group"><label>Berapa Lama Waktu Pengerjaan (Menit)</label><input type="number" id="opDuration" min="1" value="5" /></div>
        <div class="form-group"><label>Alasan / Keterangan Kondisi Lengkap</label><textarea id="opReason" rows="2" placeholder="Isi alasan mesin mati atau catatan kondisi..."></textarea></div>
        <button type="button" class="btn-primary" id="opSubmitBtn">Kirim Laporan Operator</button>
      `;
    }

    panel.className = "action-panel";
    panel.innerHTML = `<div class="quick-control-row">${resumeBtnHTML}${cutBtnHTML}${emergencyBtnHTML}</div>` + roleFormHTML;

    const resumeBtn = document.getElementById("resumeMachineBtn");
    if (resumeBtn) {
      resumeBtn.addEventListener("click", async () => {
        if (Number(m.beam_diproses) >= Number(m.target_beam)) {
          showToast("Beam sudah habis 5.000m! Ganti beam baru terlebih dahulu.");
          return;
        }
        if (Number(m.kain_proses) >= Number(m.target_potong)) {
          showToast("Kain sudah mencapai target potong! Klik Potong Kain dulu.");
          return;
        }
        isEmergencyActive = false;
        emergencyGlobalBtn.classList.remove("emergency-active");
        emergencyGlobalBtn.textContent = "EMERGENCY STOP";

        m.status = "nyala";
        await updateMachineStatus(m.id, "nyala");
        await fetchMachines();
        openMachineDetail(m.id);
        showToast(`${m.code} dinyalakan kembali dan melanjutkan produksi!`);
      });
    }

    const cutBtn = document.getElementById("cutClothNowBtn");
    if (cutBtn) {
      cutBtn.addEventListener("click", async () => {
        const prevStatus = m.status;
        const hasilPotong = Math.round(Number(m.kain_proses));
        m.total_kain = Number(m.total_kain) + hasilPotong;
        m.kain_proses = 0;
        m.status = "maintenance";
        await saveMachineProgress(m);
        await fetch(BASE_URL + "api?action=report_operator", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            id: m.id,
            reporter_name: currentUser.name,
            machine_status: prevStatus,
            rpm: m.rpm,
            kain_code: m.kain_code,
            beam_code: m.beam_code,
            pakan_code: m.pakan_code,
            event_type: "potong_kain",
            duration_minutes: 5,
            reason: `Potong kain ${hasilPotong} meter & simpan ke gudang`
          })
        });
        await updateMachineStatus(m.id, "maintenance");
        await fetchMachines();
        openMachineDetail(m.id);
        showToast(`Potong kain ${hasilPotong} meter selesai & masuk laporan admin. Mesin berhenti (Maintenance).`);
      });
    }

    // ===== EMERGENCY STOP UNTUK MESIN TERPILIH =====
    const modalEmBtn = document.getElementById("modalEmergencyBtn");
    if (modalEmBtn) {
      modalEmBtn.addEventListener("click", async () => {
        m.status = "mati";
        await updateMachineStatus(m.id, "mati");
        await fetchMachines();
        openMachineDetail(m.id);
        showToast(`EMERGENCY STOP: Hanya mesin ${m.code} yang dihentikan!`);
      });
    }

    if (currentUser.role === "admin") {
      document.getElementById("admSaveBtn").addEventListener("click", async () => {
        await fetch(BASE_URL + "api?action=update_admin", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            id: m.id,
            model: document.getElementById("admModel").value.trim(),
            status: document.getElementById("admStatus").value,
            kain_code: document.getElementById("admKain").value.trim(),
            pakan_code: document.getElementById("admPakan").value.trim(),
            beam_code: document.getElementById("admBeam").value.trim(),
            efficiency: document.getElementById("admEff").value,
            rpm: document.getElementById("admRpm").value,
            total_kain: document.getElementById("admTotalKain").value,
            kain_proses: document.getElementById("admProses").value,
            beam_diproses: document.getElementById("admBeamProc").value,
            keterangan: document.getElementById("admKet").value.trim()
          })
        });
        await fetchMachines();
        openMachineDetail(m.id);
        showToast(`Data ${m.code} berhasil diperbarui.`);
      });

      document.getElementById("admDeleteBtn").addEventListener("click", async () => {
        await fetch(BASE_URL + "api?action=delete_machine", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ id: m.id })
        });
        detailModal.classList.add("hidden");
        await fetchMachines();
        showToast(`Mesin ${m.code} dihapus.`);
      });
    } else {
      const opEvent = document.getElementById("opEvent");
      const opDur = document.getElementById("opDuration");
      opEvent.addEventListener("change", () => {
        if (opEvent.value === "potong_kain" || opEvent.value === "ganti_pakan") opDur.value = 5;
        else if (opEvent.value === "ganti_beam") opDur.value = 60;
        else opDur.value = 30;
      });

      document.getElementById("opSubmitBtn").addEventListener("click", async () => {
        const ev = opEvent.value;
        const reason = document.getElementById("opReason").value.trim();
        if (ev === "mati" && !reason) { showToast("Harap isi alasan mengapa mesin mati!"); return; }

        const prevStatus = m.status;
        let finalReason = reason;

        if (ev === "potong_kain") {
          const hasilPotong = Math.round(Number(m.kain_proses));
          m.total_kain = Number(m.total_kain) + hasilPotong;
          m.kain_proses = 0;
          await saveMachineProgress(m);
          finalReason = `Potong kain ${hasilPotong} m & simpan ke gudang${reason ? " — " + reason : ""}`;
        } else if (ev === "ganti_beam") {
          const beamSebelumnya = Number(m.beam_diproses).toFixed(2);
          const sisaKain = Math.round(Number(m.kain_proses));
          if (sisaKain > 0) {
            m.total_kain = Number(m.total_kain) + sisaKain;
            m.kain_proses = 0;
          }
          m.beam_diproses = 0;
          await saveMachineProgress(m);
          finalReason = `Ganti beam baru (sebelumnya ${beamSebelumnya} m${sisaKain > 0 ? ", sisa " + sisaKain + " m masuk total kain gudang" : ""})${reason ? " — " + reason : ""}`;
        }

        const targetStatus = ev === "mati" ? "mati" : "maintenance";
        m.status = targetStatus;

        await fetch(BASE_URL + "api?action=report_operator", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            id: m.id,
            reporter_name: currentUser.name,
            machine_status: prevStatus,
            rpm: document.getElementById("opRpm").value,
            kain_code: document.getElementById("opKain").value.trim(),
            beam_code: document.getElementById("opBeam").value.trim(),
            pakan_code: document.getElementById("opPakan").value.trim(),
            event_type: ev,
            duration_minutes: opDur.value,
            reason: finalReason
          })
        });
        await updateMachineStatus(m.id, targetStatus);
        await fetchMachines();
        openMachineDetail(m.id);
        showToast(targetStatus === "mati"
          ? `Laporan tersimpan: ${m.code} masuk ke Mesin Mati (Lampu Merah).`
          : `Laporan tersimpan: ${m.code} berhenti & masuk ke Maintenance (Lampu Kuning).`);
      });
    }
  } else {
    panel.className = "action-panel locked";
    panel.textContent = "Mode Penonton / Gudang — Anda hanya dapat melihat informasi mesin ini.";
  }

  detailModal.classList.remove("hidden");
}

document.getElementById("closeDetailModal").addEventListener("click", () => detailModal.classList.add("hidden"));
detailModal.addEventListener("click", (e) => { if (e.target === detailModal) detailModal.classList.add("hidden"); });

const addModal = document.getElementById("addMachineModal");

// Modal ini hanya dapat dibuka dan dikirim oleh admin utama.
function openAddMachineModal() {
  if (currentUser.role === "admin") addModal.classList.remove("hidden");
}

addBtn.addEventListener("click", openAddMachineModal);
navAddMachine.addEventListener("click", openAddMachineModal);
document.getElementById("closeAddModal").addEventListener("click", () => addModal.classList.add("hidden"));
addModal.addEventListener("click", (e) => { if (e.target === addModal) addModal.classList.add("hidden"); });

document.getElementById("addMachineForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  if (currentUser.role !== "admin") return;

  const formData = new FormData();
  formData.append("code", document.getElementById("newCode").value.trim());
  formData.append("model", document.getElementById("newModel").value);
  formData.append("status", document.getElementById("newStatus").value);
  formData.append("kain_code", document.getElementById("newKainCode").value.trim());
  formData.append("pakan_code", document.getElementById("newPakanCode").value.trim());
  formData.append("beam_code", document.getElementById("newBeamCode").value.trim());
  formData.append("rpm", document.getElementById("newRpm").value);
  formData.append("efficiency", document.getElementById("newEff").value);
  formData.append("keterangan", document.getElementById("newDesc").value.trim());

  const file = document.getElementById("newMedia").files[0];
  if (file) formData.append("media", file);

  await fetch(BASE_URL + "api?action=add_machine", { method: "POST", body: formData });
  document.getElementById("addMachineForm").reset();
  addModal.classList.add("hidden");
  await fetchMachines();
  showToast("Mesin baru tersimpan ke database!");
});

// Memperbarui jam lokal yang ditampilkan pada bilah atas.
function updateClock() {
  const now = new Date();
  const tgl = now.toLocaleDateString("id-ID", { weekday: "short", day: "2-digit", month: "short", year: "numeric" });
  const jam = now.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit", second: "2-digit" });
  document.getElementById("liveClock").textContent = `${tgl} | ${jam}`;
}
updateClock();
setInterval(updateClock, 1000);

let lastTick = Date.now();
let saveCounter = 0;

setInterval(() => {
  const now = Date.now();
  const dtSec = (now - lastTick) / 1000;
  lastTick = now;
  saveCounter += dtSec;

  machines.forEach((m) => {
    if (m.status !== "nyala") return;

    const meterPerDetik = (Number(m.rpm) / 1000) * (220 / 18000);
    const tambah = meterPerDetik * dtSec;

    m.kain_proses = Number(m.kain_proses) + tambah;
    m.beam_diproses = Number(m.beam_diproses) + tambah;

    if (m.kain_proses >= Number(m.target_potong)) {
      m.kain_proses = Number(m.target_potong);
      m.status = "maintenance";
      saveMachineProgress(m);
      updateMachineStatus(m.id, "maintenance");
      if (currentUser.role === "admin" || currentUser.role === "operator") {
        fetch(BASE_URL + "api?action=report_operator", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            id: m.id,
            reporter_name: currentUser.name,
            machine_status: "nyala",
            rpm: m.rpm,
            kain_code: m.kain_code,
            beam_code: m.beam_code,
            pakan_code: m.pakan_code,
            event_type: "target_potong",
            duration_minutes: 0,
            reason: `Kain mencapai target potong ${m.target_potong} m — mesin berhenti otomatis untuk dipotong operator.`
          })
        });
      }
      renderDashboard();
      showToast(`${m.code} otomatis berhenti (Maintenance): Kain mencapai target potong ${m.target_potong} m!`);
      return;
    }

    if (m.beam_diproses >= Number(m.target_beam)) {
      m.beam_diproses = Number(m.target_beam);
      m.status = "maintenance";
      saveMachineProgress(m);
      updateMachineStatus(m.id, "maintenance");
      if (currentUser.role === "admin" || currentUser.role === "operator") {
        fetch(BASE_URL + "api?action=report_operator", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            id: m.id,
            reporter_name: currentUser.name,
            machine_status: "nyala",
            rpm: m.rpm,
            kain_code: m.kain_code,
            beam_code: m.beam_code,
            pakan_code: m.pakan_code,
            event_type: "target_beam",
            duration_minutes: 0,
            reason: `Beam mencapai batas ${m.target_beam} m — mesin berhenti otomatis untuk ganti beam baru.`
          })
        });
      }
      renderDashboard();
      showToast(`${m.code} otomatis berhenti (Maintenance): Beam mencapai batas ${m.target_beam} m!`);
      return;
    }

    const kainEl = document.getElementById(`kain-${m.id}`);
    const beamEl = document.getElementById(`beam-${m.id}`);
    if (kainEl) kainEl.textContent = `${m.kain_proses.toFixed(2)} / ${m.target_potong} m`;
    if (beamEl) beamEl.textContent = `${m.beam_diproses.toFixed(2)} / ${m.target_beam} m`;
  });

  if (saveCounter >= 10) {
    saveCounter = 0;
    machines.forEach((m) => {
      if (m.status === "nyala") saveMachineProgress(m);
    });
  }
}, 1000);

fetchMachines();