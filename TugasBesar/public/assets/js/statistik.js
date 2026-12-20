// Menyiapkan grafik, rekap periode, dan ekspor laporan statistik MaintEx.
const currentUser = JSON.parse(localStorage.getItem("maintex_current_user") || "null");
    if (!currentUser) window.location.href = BASE_URL + "login";
    const isViewer = document.body.dataset.role === "viewer";

    const PRICE_PER_METER = 18500;
    let currentPeriodMode = "weekly"; // "weekly" | "monthly"

    let machinesData = [];
    let componentsData = [];
    let purchasesData = [];
    let damagedData = [];
    let periodMetrics = [];
    let machineReportsData = [];
    let fabricExportsData = [];
    let showAllMachineReports = false;
    let showAllFabricExports = false;
    let showAllPeriodRows = false;
    let showAllPurchaseRows = false;

    let efficiencyChartInstance = null;
    let productionChartInstance = null;
    let purchaseChartInstance = null;

    const rp = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");

    function formatDateTimeID(raw) {
      if (!raw) return "-";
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

    // ===== NAVIGASI DAN IDENTITAS PENGGUNA =====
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

    document.getElementById("currentUserName").textContent = currentUser.name;
    const pill = document.getElementById("currentUserRolePill");
    const roleMap = {
      admin: ["ADMIN UTAMA", "role-pill admin"],
      admin_gudang: ["ADMIN GUDANG", "role-pill admin_gudang"],
      operator: ["OPERATOR", "role-pill operator"],
      viewer: ["PENONTON", "role-pill viewer"]
    };
    const [roleLabel, roleClass] = roleMap[currentUser.role] || ["PENGGUNA", "role-pill viewer"];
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
      setTimeout(() => t.classList.add("hidden"), 3200);
    }

    // ===== HELPER FORMAT PERIODE =====
    function getWeekKey(dateObj) {
      const d = new Date(Date.UTC(dateObj.getFullYear(), dateObj.getMonth(), dateObj.getDate()));
      const dayNum = d.getUTCDay() || 7;
      d.setUTCDate(d.getUTCDate() + 4 - dayNum);
      const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
      const weekNo = Math.ceil((((d - yearStart) / 86400000) + 1) / 7);
      return `${d.getUTCFullYear()}-W${String(weekNo).padStart(2, "0")}`;
    }

    function getWeekLabel(dateObj) {
      const d = new Date(dateObj);
      const day = d.getDay();
      const diffToMonday = d.getDate() - day + (day === 0 ? -6 : 1);
      const monday = new Date(d.setDate(diffToMonday));
      const sunday = new Date(monday);
      sunday.setDate(monday.getDate() + 6);
      const fmt = (x) => x.toLocaleDateString("id-ID", { day: "2-digit", month: "short" });
      return `Minggu (${fmt(monday)} - ${fmt(sunday)} ${sunday.getFullYear()})`;
    }

    function getMonthKey(dateObj) {
      return `${dateObj.getFullYear()}-${String(dateObj.getMonth() + 1).padStart(2, "0")}`;
    }

    function getMonthLabel(dateObj) {
      return dateObj.toLocaleDateString("id-ID", { month: "long", year: "numeric" });
    }

    // Menggabungkan waktu operasi aktual dari server dengan pembelian per periode.
    function buildAnalytics(mode, sourcePeriods = periodMetrics) {
      const buckets = sourcePeriods.map((period) => ({
        key: period.key,
        label: period.label,
        eff: Number(period.efficiency || 0),
        prodMeters: Number(period.production || 0),
        exportedMeters: Number(period.exported_meters || 0),
        revenue: Number(period.exported_meters || 0) * PRICE_PER_METER,
        purchaseQty: 0,
        purchaseCost: 0
      }));
      const bucketMap = new Map(buckets.map((bucket) => [bucket.key, bucket]));

      purchasesData.forEach((purchase) => {
        const date = new Date(String(purchase.created_at || "").replace(" ", "T"));
        if (Number.isNaN(date.getTime())) return;

        const key = mode === "weekly" ? getWeekKey(date) : getMonthKey(date);
        const bucket = bucketMap.get(key);
        if (!bucket) return;

        bucket.purchaseQty += Number(purchase.qty || 0);
        bucket.purchaseCost += Number(purchase.total_cost || 0);
      });

      return buckets;
    }

    function escapeHtml(value) {
      return String(value ?? "").replace(/[&<>"']/g, (character) => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"
      })[character]);
    }

    function renderMachineReports() {
      const visibleReports = showAllMachineReports
        ? machineReportsData
        : machineReportsData.slice(0, 5);
      document.getElementById("machineReportsBadge").textContent = `${machineReportsData.length} laporan`;
      document.getElementById("machineReportsTable").innerHTML = visibleReports.map((report) => `
        <tr>
          <td>${escapeHtml(formatDateTimeID(report.created_at))}</td>
          <td>${escapeHtml(report.machine_code || `Mesin #${report.machine_id}`)}</td>
          <td>${escapeHtml(report.event_type)}</td>
          <td>${escapeHtml(report.reporter_name)}</td>
          <td>${escapeHtml(report.duration_minutes ?? "-")} menit</td>
          <td>${escapeHtml(report.reason || "-")}</td>
        </tr>
      `).join("") || '<tr><td colspan="6">Belum ada laporan mesin.</td></tr>';

      updateStatisticsToggle("toggleMachineReports", machineReportsData, showAllMachineReports, () => {
        showAllMachineReports = !showAllMachineReports;
        renderMachineReports();
      });
    }

    function renderFabricExportsStat() {
      const tbody = document.getElementById("fabricExportsStatTable");
      const badge = document.getElementById("fabricExportsStatBadge");
      if (!tbody || !badge) return;

      const visibleExports = showAllFabricExports
        ? fabricExportsData
        : fabricExportsData.slice(0, 5);
      badge.textContent = `${fabricExportsData.length} pengajuan`;

      tbody.innerHTML = visibleExports.map((ex) => {
        const qty = Number(ex.qty_meters || 0);
        const isDone = ex.status === "terekspor";
        const rev = isDone ? qty * PRICE_PER_METER : 0;
        const statusLabel = isDone
          ? "Terekspor (Selesai)"
          : (ex.status === "dikonfirmasi" ? "Dikonfirmasi Admin" : "Menunggu Konfirmasi");
        const statusColor = isDone ? "#15803d" : "#2563eb";
        return `
          <tr>
            <td style="white-space:nowrap;">${escapeHtml(formatDateTimeID(ex.created_at))}</td>
            <td><strong>${qty.toLocaleString("id-ID", { maximumFractionDigits: 2 })} m</strong></td>
            <td>${escapeHtml(ex.fabric_type || "-")}<br><small style="color:#64748b">${escapeHtml(ex.fabric_code || "-")}</small></td>
            <td><strong style="color:${isDone ? "#059669" : "#64748b"}">${rp(rev)}</strong></td>
            <td>${escapeHtml(ex.company_name || "-")}</td>
            <td><strong>${escapeHtml(ex.country || "-")}</strong><br><small style="color:#64748b">${escapeHtml(ex.destination_address || "-")}</small></td>
            <td>${escapeHtml(ex.requested_by || "-")}<br><small style="color:${statusColor}; font-weight:700;">${escapeHtml(statusLabel)}</small>${ex.confirmed_by ? `<br><small style="color:#64748b">Konf: ${escapeHtml(ex.confirmed_by)}</small>` : ""}</td>
          </tr>
        `;
      }).join("") || '<tr><td colspan="7">Belum ada laporan ekspor kain.</td></tr>';

      updateStatisticsToggle("toggleFabricExportStatBtn", fabricExportsData, showAllFabricExports, () => {
        showAllFabricExports = !showAllFabricExports;
        renderFabricExportsStat();
      });
    }

    function updateStatisticsToggle(buttonId, rows, expanded, onToggle) {
      const button = document.getElementById(buttonId);
      if (!button) return;
      button.classList.toggle("hidden", rows.length <= 5);
      button.textContent = expanded
        ? "Tampilkan lebih sedikit (5 terbaru)"
        : `Lihat selengkapnya (+${rows.length - 5} data)`;
      button.onclick = onToggle;
    }

    // Memperbarui KPI, grafik, dan tabel sesuai periode yang sedang dipilih.
    function renderChartsAndTables() {
      const isWeekly = currentPeriodMode === "weekly";
      const periodWord = isWeekly ? "Per Minggu" : "Per Bulan";
      const buckets = buildAnalytics(currentPeriodMode);
      const latestBucket = buckets[buckets.length - 1] || {
        eff: 0,
        prodMeters: 0,
        revenue: 0,
        purchaseQty: 0,
        purchaseCost: 0
      };

      const periodInfo = document.getElementById("periodInfoText");
      periodInfo.textContent = isViewer
        ? `Output produksi aktual ${periodWord.toLowerCase()}.`
        : `Menampilkan efisiensi mesin, produksi, pendapatan & pembelian komponen ${periodWord}.`;

      const efficiencyTitle = document.getElementById("titleEffChart");
      if (efficiencyTitle) {
        efficiencyTitle.textContent = `1. Grafik Efisiensi Mesin (%) — ${periodWord}`;
      }

      document.getElementById("titleProdChart").textContent = isViewer
        ? `2. Grafik Output Produksi — ${periodWord}`
        : `2. Grafik Jumlah Produksi & Pendapatan — ${periodWord}`;

      const purchaseTitle = document.getElementById("titlePurchaseChart");
      if (purchaseTitle) {
        purchaseTitle.textContent = `3. Grafik Pembelian Komponen Gudang — ${periodWord}`;
        document.getElementById("badgePurchaseChart").textContent = "Biaya (Rp) & Qty (pcs)";
      }

      const periodTableTitle = document.getElementById("titlePeriodTable");
      if (periodTableTitle) {
        periodTableTitle.textContent = `4. Rekapitulasi Efisiensi, Produksi, Pendapatan & Pembelian (${periodWord})`;
      }

      const averageEfficiency = document.getElementById("kpiAvgEff");
      if (averageEfficiency) averageEfficiency.textContent = `${latestBucket.eff}%`;

      const activeMachineCount = document.getElementById("kpiMachineActive");
      if (activeMachineCount) {
        activeMachineCount.textContent = isViewer
          ? `Periode: ${latestBucket.label}`
          : `${machinesData.length} unit mesin terpantau`;
      }

      document.getElementById("kpiProdLabel").textContent = isWeekly ? "OUTPUT PRODUKSI (MINGGU INI)" : "OUTPUT PRODUKSI (BULAN INI)";
      document.getElementById("kpiProdQty").textContent = `${latestBucket.prodMeters.toLocaleString("id-ID")} Meter`;
      document.getElementById("kpiProdSub").textContent = `Periode: ${latestBucket.label}`;

      const revenueLabel = document.getElementById("kpiRevLabel");
      if (revenueLabel) {
        revenueLabel.textContent = isWeekly ? "PENDAPATAN PRODUKSI (MINGGU INI)" : "PENDAPATAN PRODUKSI (BULAN INI)";
        document.getElementById("kpiRevenue").textContent = rp(latestBucket.revenue);
      }

      const purchaseLabel = document.getElementById("kpiPurLabel");
      if (purchaseLabel) {
        purchaseLabel.textContent = isWeekly ? "PEMBELIAN KOMPONEN (MINGGU INI)" : "PEMBELIAN KOMPONEN (BULAN INI)";
        document.getElementById("kpiPurchaseCost").textContent = rp(latestBucket.purchaseCost);
        document.getElementById("kpiPurchaseSub").textContent = `${latestBucket.purchaseQty} pcs dibeli pada periode ini`;
      }

      const labels = buckets.map((b) => b.label);

      // 1. Chart Efisiensi Mesin
      if (document.getElementById("efficiencyChart")) {
        if (efficiencyChartInstance) efficiencyChartInstance.destroy();
        efficiencyChartInstance = new Chart(document.getElementById("efficiencyChart"), {
          type: "line",
          data: {
            labels,
            datasets: [{
              label: "Efisiensi Rata-rata Mesin (%)",
              data: buckets.map((b) => b.eff),
              borderColor: "#2563eb",
              backgroundColor: "rgba(37, 99, 235, 0.16)",
              borderWidth: 3,
              tension: 0.35,
              fill: true,
              pointRadius: 5
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
              y: { min: 0, max: 100, ticks: { callback: (v) => v + "%" } }
            }
          }
        });
      }

      // 2. Chart Produksi & Pendapatan
      if (productionChartInstance) productionChartInstance.destroy();
      const productionDatasets = [{
        label: "Jumlah Produksi (Meter)",
        data: buckets.map((b) => b.prodMeters),
        backgroundColor: "rgba(16, 185, 129, 0.8)",
        borderRadius: 6,
        yAxisID: "y"
      }];
      const productionScales = {
        y: {
          type: "linear",
          position: "left",
          title: { display: true, text: "Meter" }
        }
      };

      if (!isViewer) {
        productionDatasets.push({
          label: "Pendapatan Produksi (Rp)",
          data: buckets.map((b) => b.revenue),
          type: "line",
          borderColor: "#f59e0b",
          backgroundColor: "#f59e0b",
          borderWidth: 3,
          tension: 0.3,
          yAxisID: "y1"
        });
        productionScales.y1 = {
          type: "linear",
          position: "right",
          grid: { drawOnChartArea: false },
          ticks: { callback: (v) => "Rp " + (v / 1000000).toFixed(0) + " Jt" }
        };
      }

      productionChartInstance = new Chart(document.getElementById("productionChart"), {
        type: "bar",
        data: {
          labels,
          datasets: productionDatasets
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: productionScales
        }
      });

      // 3. Chart Pembelian Komponen
      if (document.getElementById("purchaseChart")) {
        if (purchaseChartInstance) purchaseChartInstance.destroy();
        purchaseChartInstance = new Chart(document.getElementById("purchaseChart"), {
          type: "bar",
          data: {
            labels,
            datasets: [
              {
                label: "Total Pengeluaran Pembelian (Rp)",
                data: buckets.map((b) => b.purchaseCost),
                backgroundColor: "rgba(239, 68, 68, 0.82)",
                borderRadius: 6,
                yAxisID: "y"
              },
              {
                label: "Jumlah Komponen Dibeli (pcs)",
                data: buckets.map((b) => b.purchaseQty),
                type: "line",
                borderColor: "#2563eb",
                backgroundColor: "#2563eb",
                borderWidth: 3,
                tension: 0.3,
                yAxisID: "y1"
              }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
              y: {
                type: "linear",
                position: "left",
                ticks: { callback: (v) => "Rp " + (v / 1000000).toFixed(1) + " Jt" }
              },
              y1: {
                type: "linear",
                position: "right",
                grid: { drawOnChartArea: false },
                title: { display: true, text: "Qty (pcs)" }
              }
            }
          }
        });
      }

      // 4. Tabel Rekapitulasi Periode
      const periodTable = document.getElementById("periodSummaryTable");
      if (periodTable) {
        const visibleBuckets = showAllPeriodRows ? buckets : buckets.slice(0, 5);
        document.getElementById("badgePeriodTable").textContent = `${buckets.length} Periode`;
        periodTable.innerHTML = visibleBuckets.map((b) => {
          const net = b.revenue - b.purchaseCost;
        return `
          <tr>
            <td><strong>${escapeHtml(b.label)}</strong></td>
            <td><span class="status-pill pill-done">${b.eff}%</span></td>
            <td>${Number(b.prodMeters).toLocaleString("id-ID")} m</td>
            <td><strong style="color:#059669">${rp(b.revenue)}</strong></td>
            <td>${Number(b.purchaseQty).toLocaleString("id-ID")} pcs</td>
            <td><strong style="color:#dc2626">${rp(b.purchaseCost)}</strong></td>
            <td><strong style="color:${net >= 0 ? "#2563eb" : "#dc2626"}">${rp(net)}</strong></td>
          </tr>
        `;
        }).join("");
        updateStatisticsToggle("togglePeriodRows", buckets, showAllPeriodRows, () => {
          showAllPeriodRows = !showAllPeriodRows;
          renderChartsAndTables();
        });
      }

      // 5. Tabel Laporan Lengkap Pembelian Komponen
      const fullPurchaseTable = document.getElementById("fullPurchaseTable");
      if (fullPurchaseTable) {
        const visiblePurchases = showAllPurchaseRows ? purchasesData : purchasesData.slice(0, 5);
        document.getElementById("badgeFullPurchase").textContent = `${purchasesData.length} Transaksi`;
        fullPurchaseTable.innerHTML = visiblePurchases.map((p, idx) => {
          const unitPrice = Number(p.unit_price || (p.qty ? Number(p.total_cost || 0) / Number(p.qty) : 0));
          const whAdmin = p.warehouse_admin_name || p.confirmed_by || "Belum disetujui";
          const repAdmin = p.report_to_admin ? `Admin Utama (${p.report_to_admin})` : "Belum dilaporkan";

        return `
          <tr>
            <td>${idx + 1}</td>
            <td style="white-space:nowrap;">${formatDateTimeID(p.created_at)}</td>
            <td><strong>${escapeHtml(p.component_name)}</strong></td>
            <td>${escapeHtml(p.qty)} pcs</td>
            <td>${rp(unitPrice)}</td>
            <td><strong style="color:#059669">${rp(p.total_cost)}</strong></td>
            <td>${escapeHtml(p.requested_by || "-")}</td>
            <td>${escapeHtml(whAdmin)}</td>
            <td>${escapeHtml(repAdmin)}</td>
            <td>
              <strong>Alasan:</strong> ${escapeHtml(p.reason || "-")}<br>
              <strong>Ket. Operator:</strong> ${escapeHtml(p.operator_note || "-")}
              ${p.warehouse_note ? `<br><strong>Ket. Gudang:</strong> ${escapeHtml(p.warehouse_note)}` : ""}
            </td>
          </tr>
        `;
        }).join("") || `<tr><td colspan="10">Belum ada data pembelian komponen.</td></tr>`;
        updateStatisticsToggle("togglePurchaseRows", purchasesData, showAllPurchaseRows, () => {
          showAllPurchaseRows = !showAllPurchaseRows;
          renderChartsAndTables();
        });
      }

      if (!isViewer) {
        renderMachineReports();
        renderFabricExportsStat();
      }
    }

    // ===== EKSPOR LAPORAN EXCEL =====
    async function exportReportToExcel() {
      if (typeof XLSX === "undefined") {
        return showToast("Library Excel sedang dimuat, silakan coba beberapa detik lagi.");
      }

      const wb = XLSX.utils.book_new();
      const [weeklyResponse, monthlyResponse, exportsResponse] = await Promise.all([
        fetch(`${BASE_URL}api?action=machine_statistics&mode=weekly`),
        fetch(`${BASE_URL}api?action=machine_statistics&mode=monthly`),
        fetch(`${BASE_URL}api?action=get_fabric_exports`)
      ]);
      const weeklyMetrics = await weeklyResponse.json();
      const monthlyMetrics = await monthlyResponse.json();
      const exportsJson = exportsResponse.ok ? await exportsResponse.json() : {};

      if (!weeklyResponse.ok || !monthlyResponse.ok) {
        return showToast("Gagal memuat data statistik untuk ekspor.");
      }

      const now = new Date();
      const exportedAtText = now.toLocaleString("id-ID", {
        weekday: "long", day: "2-digit", month: "long", year: "numeric",
        hour: "2-digit", minute: "2-digit", second: "2-digit"
      }) + " WIB";
      const pad2 = (n) => String(n).padStart(2, "0");
      const fileStamp = `${now.getFullYear()}-${pad2(now.getMonth() + 1)}-${pad2(now.getDate())}_${pad2(now.getHours())}-${pad2(now.getMinutes())}`;

      const weeklyBuckets = buildAnalytics("weekly", weeklyMetrics.periods || []);
      const monthlyBuckets = buildAnalytics("monthly", monthlyMetrics.periods || []);
      const activeBuckets = currentPeriodMode === "weekly" ? weeklyBuckets : monthlyBuckets;
      const fabricExportsList = exportsJson.exports || [];
      const fabricSummary = exportsJson.summary || {};

      const avgEff = activeBuckets.length
        ? Number((activeBuckets.reduce((s, b) => s + Number(b.eff || 0), 0) / activeBuckets.length).toFixed(2))
        : 0;
      const totalProdAllMachines = machinesData.reduce((s, m) => s + Number(m.total_kain || 0), 0);
      const totalPeriodProd = activeBuckets.reduce((s, b) => s + Number(b.prodMeters || 0), 0);
      const totalExportedMeters = Number(fabricSummary.exported_meters ?? activeBuckets.reduce((s, b) => s + Number(b.exportedMeters || 0), 0));
      const totalRevenue = totalExportedMeters * PRICE_PER_METER;
      const totalExpense = purchasesData.reduce((s, p) => s + Number(p.total_cost || 0), 0);
      const netProfit = totalRevenue - totalExpense;

      const buildPeriodSheetRows = (buckets, periodTitle) => {
        const rows = buckets.map((b) => ({
          [periodTitle]: b.label,
          "Efisiensi Mesin (%)": Number(b.eff || 0),
          "Output Produksi (Meter)": Number(b.prodMeters || 0),
          "Total Kain Diekspor (Meter)": Number(b.exportedMeters || 0),
          "Keuntungan / Pendapatan Ekspor (Rp)": Number(b.revenue || 0),
          "Komponen Dibeli (pcs)": Number(b.purchaseQty || 0),
          "Pengeluaran Pembelian (Rp)": Number(b.purchaseCost || 0),
          "Selisih Bersih / Laba Rugi (Rp)": Number(b.revenue || 0) - Number(b.purchaseCost || 0)
        }));
        const sumProd = buckets.reduce((s, b) => s + Number(b.prodMeters || 0), 0);
        const sumExp = buckets.reduce((s, b) => s + Number(b.exportedMeters || 0), 0);
        const sumRev = buckets.reduce((s, b) => s + Number(b.revenue || 0), 0);
        const sumQty = buckets.reduce((s, b) => s + Number(b.purchaseQty || 0), 0);
        const sumCost = buckets.reduce((s, b) => s + Number(b.purchaseCost || 0), 0);
        const periodAvgEff = buckets.length
          ? Number((buckets.reduce((s, b) => s + Number(b.eff || 0), 0) / buckets.length).toFixed(2))
          : 0;
        rows.push({
          [periodTitle]: "TOTAL / RATA-RATA",
          "Efisiensi Mesin (%)": periodAvgEff,
          "Output Produksi (Meter)": Number(sumProd.toFixed(2)),
          "Total Kain Diekspor (Meter)": Number(sumExp.toFixed(2)),
          "Keuntungan / Pendapatan Ekspor (Rp)": sumRev,
          "Komponen Dibeli (pcs)": sumQty,
          "Pengeluaran Pembelian (Rp)": sumCost,
          "Selisih Bersih / Laba Rugi (Rp)": sumRev - sumCost
        });
        return rows;
      };

      // Sheet 1: Info & Ringkasan KPI
      XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet([
        { "Indikator": "Judul Laporan", "Nilai": "Laporan Statistik Produksi, Ekspor & Keuangan MaintEx" },
        { "Indikator": "Tanggal & Waktu Ekspor", "Nilai": exportedAtText },
        { "Indikator": "Periode Tampilan Aktif", "Nilai": currentPeriodMode === "weekly" ? "Mingguan" : "Bulanan" },
        { "Indikator": "Dicetak Oleh", "Nilai": currentUser?.name || "Pengguna" },
        { "Indikator": "Tarif Kain per Meter (Rp)", "Nilai": PRICE_PER_METER },
        { "Indikator": "Rata-rata Efisiensi Mesin (%)", "Nilai": avgEff },
        { "Indikator": "Output Produksi Periode Aktif (Meter)", "Nilai": Number(totalPeriodProd.toFixed(2)) },
        { "Indikator": "Total Produksi Semua Mesin (Meter)", "Nilai": Number(totalProdAllMachines.toFixed(2)) },
        { "Indikator": "Total Kain Sudah Diekspor (Meter)", "Nilai": Number(totalExportedMeters.toFixed(2)) },
        { "Indikator": "Keuntungan / Pendapatan Ekspor (Rp)", "Nilai": totalRevenue },
        { "Indikator": "Total Pengeluaran Pembelian (Rp)", "Nilai": totalExpense },
        { "Indikator": "Selisih Bersih / Laba Rugi (Rp)", "Nilai": netProfit },
        { "Indikator": "Catatan Pendapatan", "Nilai": "Dihitung hanya dari kain berstatus terekspor (selesai diekspor)" }
      ]), "Info & Ringkasan");

      // Sheet 2: Rekap Mingguan (Data Grafik)
      XLSX.utils.book_append_sheet(
        wb,
        XLSX.utils.json_to_sheet(buildPeriodSheetRows(weeklyBuckets, "Periode Mingguan")),
        "Statistik Mingguan"
      );

      // Sheet 3: Rekap Bulanan (Data Grafik)
      XLSX.utils.book_append_sheet(
        wb,
        XLSX.utils.json_to_sheet(buildPeriodSheetRows(monthlyBuckets, "Periode Bulanan")),
        "Statistik Bulanan"
      );

      // Sheet 4: Output & Efisiensi per Mesin
      const machineRows = machinesData.map((m, idx) => ({
        "No": idx + 1,
        "Nomor Mesin": m.code || m.name || m.machine_code || "-",
        "Tipe Mesin": m.model || "-",
        "Kode Kain": m.kain_code || "-",
        "Status": m.status || "-",
        "RPM": Number(m.rpm || 0),
        "Efisiensi (%)": Number(m.efficiency || 0),
        "Downtime (jam/24j)": Number(m.downtime_hours || 0),
        "Total Produksi Kain (Meter)": Number(m.total_kain || 0),
        "Kain Sedang Diproses (Meter)": Number(m.kain_proses || 0),
        "Beam Diproses (Meter)": Number(m.beam_diproses || 0),
        "Target Beam (Meter)": Number(m.target_beam || 0)
      }));
      XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(machineRows), "Output & Efisiensi Mesin");

      // Sheet 5: Laporan Pengeluaran Pembelian Komponen
      const purchaseRows = purchasesData.map((p, idx) => {
        const unitPrice = Number(p.unit_price || (p.qty ? Number(p.total_cost || 0) / Number(p.qty) : 0));
        return {
          "No": idx + 1,
          "Tanggal, Jam & Tahun": formatDateTimeID(p.created_at),
          "Nama Komponen": p.component_name,
          "Jumlah (pcs)": Number(p.qty || 0),
          "Harga Satuan (Rp)": unitPrice,
          "Total Pengeluaran (Rp)": Number(p.total_cost || 0),
          "Operator Peminta": p.requested_by || "-",
          "Disetujui Admin Gudang": p.warehouse_admin_name || p.confirmed_by || "Belum disetujui",
          "Dilaporkan ke Admin Utama": p.report_to_admin || "Belum dilaporkan",
          "Alasan": p.reason || "-",
          "Keterangan Operator": p.operator_note || "-",
          "Keterangan Admin Gudang": p.warehouse_note || "-"
        };
      });
      if (purchaseRows.length) {
        purchaseRows.push({
          "No": "",
          "Tanggal, Jam & Tahun": "TOTAL PENGELUARAN",
          "Nama Komponen": "",
          "Jumlah (pcs)": purchasesData.reduce((s, p) => s + Number(p.qty || 0), 0),
          "Harga Satuan (Rp)": "",
          "Total Pengeluaran (Rp)": totalExpense,
          "Operator Peminta": "",
          "Disetujui Admin Gudang": "",
          "Dilaporkan ke Admin Utama": "",
          "Alasan": "",
          "Keterangan Operator": "",
          "Keterangan Admin Gudang": ""
        });
      }
      XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(purchaseRows), "Laporan Pembelian");

      // Sheet 6: Laporan Total Kain yang Sudah Diekspor
      const exportRows = fabricExportsList.map((ex, idx) => {
        const qty = Number(ex.qty_meters || 0);
        const isDone = ex.status === "terekspor";
        return {
          "No": idx + 1,
          "Waktu Pengajuan": formatDateTimeID(ex.created_at),
          "Nomor Mesin": ex.fabric_type || "-",
          "Kode Kain": ex.fabric_code || "-",
          "Jumlah Meter (m)": qty,
          "Pendapatan Ekspor (Rp)": isDone ? qty * PRICE_PER_METER : 0,
          "PT Tujuan": ex.company_name || "-",
          "Negara Tujuan": ex.country || "-",
          "Alamat Tujuan": ex.destination_address || "-",
          "Pelapor": ex.requested_by || "-",
          "Status": ex.status === "terekspor" ? "Terekspor (Selesai)" : (ex.status === "dikonfirmasi" ? "Dikonfirmasi Admin" : "Menunggu Konfirmasi"),
          "Dikonfirmasi Admin": ex.confirmed_by || "-",
          "Waktu Ekspor": ex.exported_at ? formatDateTimeID(ex.exported_at) : "-"
        };
      });
      if (exportRows.length) {
        const doneQty = fabricExportsList
          .filter((ex) => ex.status === "terekspor")
          .reduce((s, ex) => s + Number(ex.qty_meters || 0), 0);
        exportRows.push({
          "No": "",
          "Waktu Pengajuan": "TOTAL SUDAH DIEKSPOR",
          "Nomor Mesin": "",
          "Kode Kain": "",
          "Jumlah Meter (m)": Number(doneQty.toFixed(2)),
          "Pendapatan Ekspor (Rp)": doneQty * PRICE_PER_METER,
          "PT Tujuan": "",
          "Negara Tujuan": "",
          "Alamat Tujuan": "",
          "Pelapor": "",
          "Status": "Selesai",
          "Dikonfirmasi Admin": "",
          "Waktu Ekspor": ""
        });
      }
      XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(exportRows), "Laporan Ekspor Kain");

      XLSX.writeFile(wb, `Laporan_Statistik_MaintEx_${fileStamp}.xlsx`);
      showToast(`Laporan Excel (${fileStamp}) berhasil diunduh!`);
    }

    const exportExcelButton = document.getElementById("exportExcelBtn");
    const navExportExcelButton = document.getElementById("navExportExcel");
    if (exportExcelButton) {
      exportExcelButton.addEventListener("click", exportReportToExcel);
    }
    if (navExportExcelButton) {
      navExportExcelButton.addEventListener("click", exportReportToExcel);
    }

    // ===== FILTER PERIODE DAN PEMUATAN DATA =====
    const btnWeekly = document.getElementById("btnPeriodWeekly");
    const btnMonthly = document.getElementById("btnPeriodMonthly");

    btnWeekly.addEventListener("click", () => {
      currentPeriodMode = "weekly";
      btnWeekly.classList.add("active");
      btnMonthly.classList.remove("active");
      loadStatistics();
    });

    btnMonthly.addEventListener("click", () => {
      currentPeriodMode = "monthly";
      btnMonthly.classList.add("active");
      btnWeekly.classList.remove("active");
      loadStatistics();
    });

    async function loadStatistics() {
      try {
        const requests = [
          fetch(`${BASE_URL}api?action=machine_statistics&mode=${currentPeriodMode}`)
        ];
        if (!isViewer) {
          requests.push(
            fetch(`${BASE_URL}api?action=get_machines`),
            fetch(`${BASE_URL}api?action=get_finance`),
            fetch(`${BASE_URL}api?action=get_machine_reports`),
            fetch(`${BASE_URL}api?action=get_fabric_exports`)
          );
        }

        const responses = await Promise.all(requests);
        const results = await Promise.all(responses.map((response) => response.json()));
        if (responses.some((response) => !response.ok) || results.some((result) => result.status !== "ok")) {
          throw new Error(results.find((result) => result.status !== "ok")?.message || "Gagal memuat data statistik.");
        }

        periodMetrics = results[0].periods || [];
        if (!isViewer) {
          machinesData = results[1].machines || [];
          componentsData = results[2].components || [];
          purchasesData = results[2].purchases || [];
          damagedData = results[2].damaged || [];
          machineReportsData = results[3].machine_reports || [];
          fabricExportsData = results[4].exports || [];
        }

        renderChartsAndTables();
      } catch (error) {
        showToast(error.message || "Gagal memuat data statistik dari server.");
      }
    }

    function updateClock() {
      const now = new Date();
      const tgl = now.toLocaleDateString("id-ID", { weekday: "short", day: "2-digit", month: "short", year: "numeric" });
      const jam = now.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit", second: "2-digit" });
      document.getElementById("liveClock").textContent = `${tgl} | ${jam}`;
    }
    updateClock();
    setInterval(updateClock, 1000);

    loadStatistics();