// Mengelola validasi dan autentikasi akun terdaftar pada halaman login MaintEx.
const loginAlert = document.getElementById("loginAlert");

function setFieldState(inputEl, state, errEl, msg) {
  const group = inputEl.closest(".form-group");
  group.classList.remove("is-empty", "is-invalid");
  void group.offsetWidth;
  if (state) group.classList.add(state);
  if (errEl && msg) errEl.textContent = msg;
}

// Menyimpan sesi pengguna lokal lalu membuka halaman dashboard.
function redirectToDashboard(user) {
  localStorage.setItem("maintex_current_user", JSON.stringify(user));
  window.location.href = BASE_URL + "dashboard";
}

// ===== TOGGLE LIHAT / SAMARKAN PASSWORD =====
const toggleLoginPass = document.getElementById("toggleLoginPass");
if (toggleLoginPass) {
  toggleLoginPass.addEventListener("click", () => {
    const passIn = document.getElementById("loginPass");
    const isHidden = passIn.type === "password";
    passIn.type = isHidden ? "text" : "password";
    toggleLoginPass.querySelector(".icon-eye").classList.toggle("hidden", isHidden);
    toggleLoginPass.querySelector(".icon-eye-off").classList.toggle("hidden", !isHidden);
    toggleLoginPass.setAttribute("aria-label", isHidden ? "Sembunyikan password" : "Tampilkan password");
    toggleLoginPass.setAttribute("title", isHidden ? "Sembunyikan password" : "Tampilkan password");
  });
}

// ===== LOGIN PENGGUNA TERDAFTAR =====
document.getElementById("loginForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  if (loginAlert) loginAlert.className = "alert-box";

  const emailIn = document.getElementById("loginEmail");
  const passIn = document.getElementById("loginPass");
  const emailErr = document.getElementById("loginEmailError");
  const passErr = document.getElementById("loginPassError");

  const emailVal = emailIn.value.trim().toLowerCase();
  const passVal = passIn.value;
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  let ok = true;

  if (!emailVal) { setFieldState(emailIn, "is-empty"); ok = false; }
  else if (!emailRegex.test(emailVal)) { setFieldState(emailIn, "is-invalid", emailErr, "Format email tidak valid."); ok = false; }
  else setFieldState(emailIn, null);

  if (!passVal) { setFieldState(passIn, "is-empty"); ok = false; }
  else setFieldState(passIn, null);

  if (!ok) return;

  try {
    const res = await fetch(BASE_URL + "api?action=login", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ email: emailVal, password: passVal })
    });
    const data = await res.json();

    if (data.status === "ok") {
      redirectToDashboard(data.user);
    } else if (data.field === "email") {
      setFieldState(emailIn, "is-invalid", emailErr, data.message);
    } else {
      setFieldState(passIn, "is-invalid", passErr, data.message);
    }
  } catch (err) {
    setFieldState(passIn, "is-invalid", passErr, "Gagal menghubungi server. Coba lagi.");
  }
});
