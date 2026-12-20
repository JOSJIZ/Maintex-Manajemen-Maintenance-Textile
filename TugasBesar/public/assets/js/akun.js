// Mengelola pendaftaran akun, daftar terdaftar, sesi aktif, dan pemblokiran.
const ACCOUNT_PAGE_LIMIT = 5;
const accountForm = document.getElementById("accountForm");
const accountMessage = document.getElementById("pageMessage");
let accounts = [];
let activeSessions = [];
let showAllAccounts = false;
let showAllSessions = false;

function escapeHtml(value) {
  return String(value ?? "").replace(/[&<>"']/g, (character) => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;"
  })[character]);
}

async function sendAccountAction(action, data = {}) {
  const response = await fetch(`${BASE_URL}api?action=${action}`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(data)
  });
  const result = await response.json();

  if (!response.ok || result.status !== "ok") {
    throw new Error(result.message || "Permintaan akun gagal.");
  }

  return result;
}

function roleName(role) {
  return ({
    admin: "Admin Utama",
    admin_gudang: "Admin Gudang",
    operator: "Operator",
    viewer: "Penonton"
  })[role] || role;
}

function updateShowMore(buttonId, rows, expanded, onToggle) {
  const button = document.getElementById(buttonId);
  button.classList.toggle("hidden", rows.length <= ACCOUNT_PAGE_LIMIT);
  button.textContent = expanded
    ? "Tampilkan lebih sedikit"
    : `Lihat selengkapnya (+${rows.length - ACCOUNT_PAGE_LIMIT} data)`;
  button.onclick = onToggle;
}

function renderAccounts() {
  const rows = showAllAccounts ? accounts : accounts.slice(0, ACCOUNT_PAGE_LIMIT);
  document.getElementById("accountCount").textContent = `${accounts.length} akun`;
  document.getElementById("accountTable").innerHTML = rows.map((account) => `
    <tr>
      <td><strong class="account-name">${escapeHtml(account.name)}</strong><span class="account-contact">${escapeHtml(account.email)}</span><span class="account-contact">${escapeHtml(account.phone || "-")}</span></td>
      <td>${escapeHtml(account.gender || "-")}</td>
      <td>${escapeHtml(account.address || "-")}</td>
      <td><span class="account-role">${escapeHtml(roleName(account.role))}</span></td>
      <td>${Number(account.is_blocked)
        ? `<span class="account-status status-blocked" title="${escapeHtml(account.blocked_reason || "")}">Diblokir</span>`
        : `<span class="account-status status-active">Aktif</span>`}</td>
      <td>
        <div class="row-actions">
          <button type="button" class="button edit-account" data-id="${Number(account.id)}">Edit</button>
          ${account.role === "admin"
            ? ""
            : (Number(account.is_blocked)
              ? `<button type="button" class="button unblock-account" data-id="${Number(account.id)}">Buka blokir</button>`
              : `<button type="button" class="button button-warning block-account" data-id="${Number(account.id)}">Blokir</button>`)}
          <button type="button" class="button button-danger delete-account" data-id="${Number(account.id)}">Hapus</button>
        </div>
      </td>
    </tr>
  `).join("") || '<tr><td colspan="6">Belum ada akun terdaftar.</td></tr>';

  document.querySelectorAll(".edit-account").forEach((button) => {
    button.addEventListener("click", () => beginEdit(Number(button.dataset.id)));
  });
  document.querySelectorAll(".block-account").forEach((button) => {
    button.addEventListener("click", () => blockAccount(Number(button.dataset.id)));
  });
  document.querySelectorAll(".unblock-account").forEach((button) => {
    button.addEventListener("click", () => runAccountAction("unblock_account", Number(button.dataset.id)));
  });
  document.querySelectorAll(".delete-account").forEach((button) => {
    button.addEventListener("click", () => deleteAccount(Number(button.dataset.id)));
  });

  updateShowMore("toggleAccounts", accounts, showAllAccounts, () => {
    showAllAccounts = !showAllAccounts;
    renderAccounts();
  });
}

function renderActiveSessions() {
  const rows = showAllSessions ? activeSessions : activeSessions.slice(0, ACCOUNT_PAGE_LIMIT);
  document.getElementById("activeCount").textContent = `${activeSessions.length} sesi aktif`;
  document.getElementById("activeSessionTable").innerHTML = rows.map((activeSession) => `
    <tr>
      <td>${escapeHtml(activeSession.name)}<br>${escapeHtml(activeSession.email)}</td>
      <td>${escapeHtml(roleName(activeSession.role))}</td>
      <td>${escapeHtml(activeSession.page)}</td>
      <td>${escapeHtml(activeSession.last_seen)}</td>
      <td>${activeSession.role === "admin"
        ? '<span style="color:#64748b; font-size:0.78rem;">Tidak dapat diblokir</span>'
        : `<button type="button" class="button button-warning block-active" data-id="${Number(activeSession.user_id)}">Blokir akun</button>`}</td>
    </tr>
  `).join("") || '<tr><td colspan="5">Belum ada sesi aktif.</td></tr>';

  document.querySelectorAll(".block-active").forEach((button) => {
    button.addEventListener("click", () => blockAccount(Number(button.dataset.id)));
  });

  updateShowMore("toggleActiveSessions", activeSessions, showAllSessions, () => {
    showAllSessions = !showAllSessions;
    renderActiveSessions();
  });
}

async function loadAccounts() {
  try {
    const response = await fetch(`${BASE_URL}api?action=admin_accounts`);
    const result = await response.json();
    if (!response.ok || result.status !== "ok") {
      throw new Error(result.message || "Gagal memuat data akun.");
    }

    accounts = result.accounts || [];
    activeSessions = result.active_sessions || [];
    renderAccounts();
    renderActiveSessions();
    accountMessage.textContent = "";
  } catch (error) {
    accountMessage.textContent = error.message;
  }
}

function beginEdit(id) {
  const account = accounts.find((item) => Number(item.id) === id);
  if (!account) return;

  document.getElementById("accountId").value = account.id;
  document.getElementById("accountName").value = account.name || "";
  document.getElementById("accountEmail").value = account.email || "";
  document.getElementById("accountGender").value = account.gender || "";
  document.getElementById("accountPhone").value = account.phone || "";
  document.getElementById("accountAddress").value = account.address || "";
  document.getElementById("accountRole").value = account.role || "viewer";
  document.getElementById("accountPassword").value = "";
  document.getElementById("accountPassword").required = false;
  document.getElementById("accountFormTitle").textContent = "Edit akun";
  document.getElementById("saveAccountBtn").textContent = "Simpan perubahan";
  document.getElementById("passwordHint").textContent = "(kosongkan jika tidak ingin mengganti)";
  document.getElementById("cancelEditBtn").classList.remove("hidden");
  accountForm.scrollIntoView({ behavior: "smooth", block: "start" });
}

function resetAccountForm() {
  accountForm.reset();
  document.getElementById("accountId").value = "";
  document.getElementById("accountPassword").required = true;
  document.getElementById("accountFormTitle").textContent = "Daftarkan akun";
  document.getElementById("saveAccountBtn").textContent = "Daftarkan akun";
  document.getElementById("passwordHint").textContent = "(minimal 8 karakter)";
  document.getElementById("cancelEditBtn").classList.add("hidden");
}

async function blockAccount(id) {
  const reason = window.prompt("Alasan pemblokiran akun:");
  if (reason === null) return;
  await runAccountAction("block_account", id, { reason });
}

async function deleteAccount(id) {
  if (!window.confirm("Hapus akun ini secara permanen?")) return;
  await runAccountAction("delete_account", id);
}

async function runAccountAction(action, id, extra = {}) {
  try {
    const result = await sendAccountAction(action, { id, ...extra });
    accountMessage.textContent = result.message;
    await loadAccounts();
  } catch (error) {
    accountMessage.textContent = error.message;
  }
}

accountForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  const id = Number(document.getElementById("accountId").value);
  const account = {
    name: document.getElementById("accountName").value.trim(),
    email: document.getElementById("accountEmail").value.trim(),
    gender: document.getElementById("accountGender").value,
    phone: document.getElementById("accountPhone").value.trim(),
    address: document.getElementById("accountAddress").value.trim(),
    role: document.getElementById("accountRole").value,
    password: document.getElementById("accountPassword").value
  };

  try {
    const result = await sendAccountAction(id ? "update_account" : "create_account", {
      ...account,
      ...(id ? { id } : {})
    });
    accountMessage.textContent = result.message;
    resetAccountForm();
    await loadAccounts();
  } catch (error) {
    accountMessage.textContent = error.message;
  }
});

document.getElementById("cancelEditBtn").addEventListener("click", resetAccountForm);
document.getElementById("logoutBtn").addEventListener("click", window.maintexLogout);
loadAccounts();
window.setInterval(loadAccounts, 15000);
