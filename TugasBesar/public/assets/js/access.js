// Mengirim heartbeat, mengakhiri sesi server, dan mengarahkan akun yang diblokir.
(function () {
  const apiUrl = `${BASE_URL}api`;
  let redirecting = false;

  async function sendHeartbeat() {
    if (redirecting) return;

    try {
      const response = await fetch(`${apiUrl}?action=heartbeat`, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({ page: window.location.pathname })
      });
      const result = await response.json();

      if (!response.ok || result.status !== "ok") {
        redirectToLogin();
        return;
      }

      const savedUser = JSON.parse(localStorage.getItem("maintex_current_user") || "null");
      if (savedUser && result.user && String(savedUser.id) === String(result.user.id)) {
        const roleChanged = savedUser.role !== result.user.role;
        localStorage.setItem("maintex_current_user", JSON.stringify({
          ...savedUser,
          ...result.user
        }));
        if (roleChanged) window.location.reload();
      }
    } catch (error) {
      console.error("Heartbeat sesi gagal:", error);
    }
  }

  function redirectToLogin() {
    if (redirecting) return;
    redirecting = true;
    localStorage.removeItem("maintex_current_user");
    window.location.href = `${BASE_URL}login`;
  }

  window.maintexLogout = async function () {
    try {
      await fetch(`${apiUrl}?action=logout`, { method: "POST" });
    } finally {
      localStorage.removeItem("maintex_current_user");
      window.location.href = `${BASE_URL}login`;
    }
  };

  sendHeartbeat();
  window.setInterval(sendHeartbeat, 15000);
})();
