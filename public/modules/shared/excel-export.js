(function () {
  "use strict";

  // ══════════════════════════════════════════════════════════════════════
  //  EXCEL EXPORT (shared by the branch Statistics page and the owner dashboard)
  //  Page globals: EXCEL_ENDPOINT (required), EXCEL_MERGE (owner: all-branch
  //  workbook; the server decides what is allowed), SELECTED_YEAR / SELECTED_MONTH.
  // ══════════════════════════════════════════════════════════════════════
  const AJAX_URL = (typeof EXCEL_ENDPOINT !== "undefined") ? EXCEL_ENDPOINT : "/statistics/report";

  window.openExcelModal = function () {
    if (document.getElementById("excel-year-picker")) return;

    const currentYear  = typeof SELECTED_YEAR  !== "undefined" ? SELECTED_YEAR  : new Date().getFullYear();
    const currentMonth = typeof SELECTED_MONTH !== "undefined" ? SELECTED_MONTH : new Date().getMonth() + 1;

    const mNames = ["January","February","March","April","May","June",
                    "July","August","September","October","November","December"];

    const yearOptions = [2024,2025,2026,2027,2028].map((y) =>
      `<option value="${y}" ${y===currentYear?"selected":""}>${y}</option>`).join("");

    const overlay = document.createElement("div");
    overlay.id = "excel-year-picker";
    overlay.style.cssText = `position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:999999;display:flex;align-items:center;justify-content:center;padding:20px;`;
    overlay.addEventListener("click",(e)=>{ if(e.target===overlay) overlay.remove(); });

    overlay.innerHTML = `
      <div style="background:#F4EFD7;border-radius:24px;padding:28px 32px;width:380px;
        font-family:Poppins,sans-serif;box-shadow:0 20px 60px rgba(0,0,0,0.2);">
        <h3 style="margin:0 0 6px;color:#1C3924;font-size:17px;">📊 Export Excel Report</h3>
        <p style="margin:0 0 20px;font-size:13px;color:#888;">Choose year and optionally filter by month</p>

        <label style="font-size:13px;font-weight:600;color:#1C3924;display:block;margin-bottom:6px;">Year</label>
        <select id="ep-year" style="width:100%;margin-bottom:16px;padding:10px 14px;border-radius:12px;
          border:1.5px solid #DDD3AF;font-family:Poppins,sans-serif;font-size:13px;background:white;color:#1C3924;outline:none;">
          ${yearOptions}
        </select>

        <label style="font-size:13px;font-weight:600;color:#1C3924;display:block;margin-bottom:6px;">
          Month
          <span style="font-weight:400;color:#888;font-size:12px;">(optional)</span>
        </label>

        <div id="ep-month-dropdown" style="position:relative;margin-bottom:16px;">
          <button id="ep-month-btn" type="button" style="width:100%;padding:10px 14px;border-radius:12px;
            border:1.5px solid #DDD3AF;font-family:Poppins,sans-serif;font-size:13px;
            background:white;color:#1C3924;outline:none;cursor:pointer;text-align:left;
            display:flex;justify-content:space-between;align-items:center;">
            <span id="ep-month-label">${currentMonth === 0 ? "All months" : mNames[currentMonth - 1]}</span>
            <span style="font-size:10px;color:#888;">▼</span>
          </button>
          <div id="ep-month-list" style="display:none;position:absolute;top:calc(100% + 4px);left:0;right:0;
            background:white;border:1.5px solid #DDD3AF;border-radius:12px;overflow:hidden;
            z-index:999;box-shadow:0 8px 24px rgba(0,0,0,0.12);">
            <div style="max-height:160px;overflow-y:auto;scrollbar-width:thin;">
              ${[{v:0,l:"All months"}, ...mNames.map((n,i)=>({v:i+1,l:n}))]
                .map(opt => `<div class="ep-month-opt" data-value="${opt.v}"
                  style="padding:10px 14px;font-family:Poppins,sans-serif;font-size:13px;color:#1C3924;
                  cursor:pointer;background:${opt.v===currentMonth?'#f5edcf':'white'};
                  font-weight:${opt.v===currentMonth?'600':'400'};">
                  ${opt.l}</div>`).join('')}
            </div>
          </div>
        </div>
        <input type="hidden" id="ep-month" value="${currentMonth}">

        <div style="display:flex;gap:10px;justify-content:flex-end;">
          <button onclick="document.getElementById('excel-year-picker').remove()"
            style="padding:10px 18px;border-radius:999px;border:1.5px solid #DDD3AF;
            background:#F8F4E4;color:#1C3924;font-weight:600;cursor:pointer;font-family:Poppins,sans-serif;">Cancel</button>
          <button id="ep-download-btn"
            style="padding:10px 22px;border-radius:999px;border:none;background:#1C3924;
            color:white;font-weight:600;cursor:pointer;font-family:Poppins,sans-serif;">Download</button>
        </div>
      </div>`;

    document.body.appendChild(overlay);

    // ── Month dropdown ──────────────────────────────────────────────────
    const monthBtn    = document.getElementById("ep-month-btn");
    const monthList   = document.getElementById("ep-month-list");
    const monthHidden = document.getElementById("ep-month");
    const monthLbl    = document.getElementById("ep-month-label");

    monthBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      const isOpen = monthList.style.display !== "none";
      monthList.style.display = isOpen ? "none" : "block";
      monthBtn.querySelector("span:last-child").textContent = isOpen ? "▼" : "▲";
    });

    monthList.querySelectorAll(".ep-month-opt").forEach((opt) => {
      opt.addEventListener("mouseover", () => { opt.style.background = "#fdf9ee"; });
      opt.addEventListener("mouseout",  () => {
        opt.style.background = parseInt(opt.dataset.value) === parseInt(monthHidden.value) ? "#f5edcf" : "white";
      });
      opt.addEventListener("click", () => {
        const val = parseInt(opt.dataset.value);
        monthHidden.value = val;
        monthLbl.textContent = val === 0 ? "All months" : mNames[val - 1];
        monthList.querySelectorAll(".ep-month-opt").forEach((o) => {
          const isSelected = parseInt(o.dataset.value) === val;
          o.style.background = isSelected ? "#f5edcf" : "white";
          o.style.fontWeight = isSelected ? "600"     : "400";
        });
        monthList.style.display = "none";
        monthBtn.querySelector("span:last-child").textContent = "▼";
      });
    });

    document.addEventListener("click", function closeMD(e) {
      if (!document.getElementById("ep-month-dropdown")?.contains(e.target)) {
        if (monthList) monthList.style.display = "none";
        if (monthBtn) monthBtn.querySelector("span:last-child").textContent = "▼";
        document.removeEventListener("click", closeMD);
      }
    });

    // ── Download button ─────────────────────────────────────────────────
    document.getElementById("ep-download-btn").addEventListener("click", () => {
      const year  = parseInt(document.getElementById("ep-year").value);
      const month = parseInt(document.getElementById("ep-month").value);
      const merge = (typeof EXCEL_MERGE !== "undefined" && EXCEL_MERGE) ? 1 : 0;
      const btn   = document.getElementById("ep-download-btn");
      btn.disabled = true; btn.textContent = "Preparing...";

      fetch(`${AJAX_URL}?excel_report=1&year=${year}&month=${month}&filter_month=${month}&merge=${merge}`, {
        headers: { "X-Requested-With": "XMLHttpRequest" },
      })
      .then((r) => {
        return r.text().then((text) => {
          if (!r.ok) throw new Error(`HTTP ${r.status}: ${text.substring(0, 200)}`);
          try { return JSON.parse(text); }
          catch (e) { throw new Error("Server returned non-JSON: " + text.substring(0, 300)); }
        });
      })
      .then((data) => {
        if (data.error) throw new Error(data.error);
        buildAllSheetsExcel(data, year, month);
        document.getElementById("excel-year-picker")?.remove();
      })
      .catch((err) => {
        console.error("Excel error:", err);
        btn.disabled = false; btn.textContent = "Download";
        alert("Failed to generate report: " + err.message);
      });
    });
  };

  // ── Format date string ─────────────────────────────────────────────────
  function formatDate(dateStr) {
    if (!dateStr || dateStr === "—") return "—";
    const d = new Date(dateStr.includes("-") && dateStr.length <= 10
      ? dateStr + "T00:00:00"
      : dateStr);
    if (isNaN(d)) return dateStr;
    return d.toLocaleDateString("en-PH", { month:"long", day:"numeric", year:"numeric" });
  }

  function ucfirst(str) { return str ? str.charAt(0).toUpperCase()+str.slice(1) : ""; }
  function fmtMoney(val) {
    return parseFloat(val||0).toLocaleString('en-PH', {minimumFractionDigits:0, maximumFractionDigits:2});
  }

  // ── Build Excel workbook ───────────────────────────────────────────────
  function buildAllSheetsExcel(data, year, filterMonth) {
    const wb    = XLSX.utils.book_new();
    const mFull = ["January","February","March","April","May","June",
                   "July","August","September","October","November","December"];
    // NOTE: dailyMonth can legitimately be 0 ("All Months"), so we must check
    // for undefined/null explicitly instead of using `||`, which treats 0 as falsy
    // and used to silently fall back to the real current month.
    const dailyMonth = (data.daily_month !== undefined && data.daily_month !== null)
      ? data.daily_month
      : (data.month !== undefined && data.month !== null ? data.month : new Date().getMonth() + 1);

    function makeSheet(titleText, headers, rows, colWidths, statusColIdx) {
      function safeCell(v) {
        if (v === null || v === undefined || v === "") return { v: "", t: "s" };
        if (typeof v === "number") return { v, t: "n" };
        return { v: String(v), t: "s" };
      }
      const safeRows = rows.map(row => row.map(safeCell));
      const aoa = [[titleText], [], headers, ...safeRows];
      const ws  = XLSX.utils.aoa_to_sheet(aoa);
      ws["!cols"]   = colWidths.map((w)=>({wch:w}));
      ws["!merges"] = [{s:{r:0,c:0},e:{r:0,c:headers.length-1}}];

      const range = XLSX.utils.decode_range(ws["!ref"]);
      for (let R=range.s.r; R<=range.e.r; R++) {
        for (let C=range.s.c; C<=range.e.c; C++) {
          const addr = XLSX.utils.encode_cell({r:R,c:C});
          if (!ws[addr]) ws[addr]={v:"",t:"s"};
          if (!ws[addr].s) ws[addr].s={};
          ws[addr].s.border = {
            top:{style:"thin",color:{rgb:"D0C8A0"}},bottom:{style:"thin",color:{rgb:"D0C8A0"}},
            left:{style:"thin",color:{rgb:"D0C8A0"}},right:{style:"thin",color:{rgb:"D0C8A0"}},
          };
          ws[addr].s.font      = {name:"Calibri",sz:11};
          ws[addr].s.alignment = {vertical:"center"};
          if (R===0) {
            ws[addr].s.fill      = {fgColor:{rgb:"1C3924"}};
            ws[addr].s.font      = {name:"Calibri",sz:13,bold:true,color:{rgb:"FFFFFF"}};
            ws[addr].s.alignment = {horizontal:"center",vertical:"center"};
          } else if (R===2) {
            ws[addr].s.fill      = {fgColor:{rgb:"1C3924"}};
            ws[addr].s.font      = {name:"Calibri",sz:11,bold:true,color:{rgb:"FFFFFF"}};
            ws[addr].s.alignment = {horizontal:"center",vertical:"center",wrapText:true};
          } else if (R>2) {
            ws[addr].s.fill      = {fgColor:{rgb:R%2===0?"FFFBEF":"FFFFFF"}};
            ws[addr].s.alignment = {horizontal:"center",vertical:"center",wrapText:true};
            if (statusColIdx!==null && C===statusColIdx) {
              const val=(ws[addr].v||"").toString().toLowerCase();
              if (val==="served")  { ws[addr].s.font={name:"Calibri",sz:11,bold:true,color:{rgb:"2D6A2D"}}; ws[addr].s.fill={fgColor:{rgb:"EFFAD4"}}; }
              if (val==="pending") { ws[addr].s.font={name:"Calibri",sz:11,bold:true,color:{rgb:"A88A20"}}; ws[addr].s.fill={fgColor:{rgb:"FFF8DC"}}; }
              if (val==="voided")  { ws[addr].s.font={name:"Calibri",sz:11,bold:true,color:{rgb:"980E0E"}}; ws[addr].s.fill={fgColor:{rgb:"FFE8E8"}}; }
            }
          }
        }
      }
      ws["!rows"]=[];
      for (let R=range.s.r; R<=range.e.r; R++) {
        if (R===0) ws["!rows"][R]={hpt:28};
        else if (R===2) ws["!rows"][R]={hpt:22};
        else ws["!rows"][R]={hpt:18};
      }
      return ws;
    }

    const isMerged    = data.merged || false;
    const filterLabel = filterMonth>0 ? ` — ${mFull[filterMonth-1]} ${year}` : ` — ${year}`;
    const mergeLabel  = isMerged ? " [All Branches]" : "";

    // ── SHEET 1: ORDERS (merged includes Branch column) ─────────────────
    const orderHeaders = isMerged
      ? ["Branch","Order ID","Beeper #","Items","Order Type","Payment",
         "Subtotal","Discount","Refund","Total","Change",
         "Status","Date Ordered","Date Served"]
      : ["Order ID","Beeper #","Items","Order Type","Payment",
         "Subtotal","Discount","Refund","Total","Change",
         "Status","Date Ordered","Date Served"];

    const orderRows = (data.orders||[]).map((o)=>{
      const base = [
        o.id, o.beeper_number, o.items_str||"",
        ({"dine-in":"Dine In","take-out":"Take Out","delivery":"Delivery","pick-up":"Pick Up"}[o.order_type] || ucfirst(o.order_type)),
        ucfirst(o.payment_method),
        fmtMoney(o.subtotal||0),
        fmtMoney(o.discount||0),
        fmtMoney(o.refund_amount||0),
        fmtMoney(o.total||0),
        fmtMoney(o.change_amount||0),
        ucfirst(o.status),
        o.created_at ? formatDate(o.created_at.split(" ")[0]) : "—",
        o.served_at  ? formatDate(o.served_at.split(" ")[0])  : "—",
      ];
      return isMerged ? [o.branch_name || "—", ...base] : base;
    });

    const orderColWidths = isMerged
      ? [20,10,10,40,12,12,20,20,14,12,12,12,12,12,12,22,22]
      : [10,10,40,12,12,20,20,14,12,12,12,12,12,12,22,22];

    const ws1 = makeSheet(
      `TWIST & ROLL POS — Orders${filterLabel}${mergeLabel}`,
      orderHeaders, orderRows, orderColWidths, isMerged ? 14 : 13
    );
    XLSX.utils.book_append_sheet(wb, ws1, "Orders");

    // ── PER-BRANCH SHEETS (merge mode only) ───────────────────────────
    if (isMerged && data.branches_data && data.branches_data.length > 0) {
      const branchOnlyHeaders = [
        "Order ID","Beeper #","Items","Order Type","Payment",
        "Subtotal","Discount","Total","Status","Date Ordered","Date Served"
      ];
      data.branches_data.forEach((branch) => {
        const bRows = (branch.orders||[]).map((o)=>[
          o.id, o.beeper_number, o.items_str||"",
          ({"dine-in":"Dine In","take-out":"Take Out","delivery":"Delivery","pick-up":"Pick Up"}[o.order_type] || ucfirst(o.order_type)),
          ucfirst(o.payment_method),
          fmtMoney(o.subtotal||0),
          fmtMoney(o.discount||0),
          fmtMoney(o.total||0),
          ucfirst(o.status),
          o.created_at ? formatDate(o.created_at.split(" ")[0]) : "—",
          o.served_at  ? formatDate(o.served_at.split(" ")[0])  : "—",
        ]);
        // Sheet name max 31 chars
        const sheetName = branch.branch_name.substring(0, 31);
        const bws = makeSheet(
          `${branch.branch_name} — Orders${filterLabel}`,
          branchOnlyHeaders, bRows,
          [10,10,40,12,12,12,12,12,12,22,22], 8
        );
        XLSX.utils.book_append_sheet(wb, bws, sheetName);
      });
    }

    // ── SHEET 2: DAILY SUMMARY ────────────────────────────────────────
    const dailyHeaders = ["Date","Total Orders","Served","Voided","Total Sales (₱)","Total Discounts (₱)"];
    const dailyRows = (data.daily||[]).map((d)=>[
      formatDate(d.d),
      parseInt(d.total_orders||0), parseInt(d.served||0), parseInt(d.voided||0),
      fmtMoney(d.total_sales||0), fmtMoney(d.total_discounts||0),
    ]);
    const dailySummaryLabel = dailyMonth > 0
      ? `${mFull[dailyMonth-1]} ${year}`
      : `All Months ${year}`;
    const ws2 = makeSheet(
      `TWIST & ROLL POS — Daily Summary — ${dailySummaryLabel}${mergeLabel}`,
      dailyHeaders, dailyRows, [22,14,10,10,18,20], null
    );
    XLSX.utils.book_append_sheet(wb, ws2, "Daily Summary");

    // ── SHEET 3: WEEKLY ───────────────────────────────────────────────
    const weeklyHeaders = ["Week #","Week Start","Week End","Total Orders","Served","Voided","Total Sales (₱)","Total Discounts (₱)"];
    const weeklyRows = (data.weekly||[]).map((w,i)=>[
      i+1, formatDate(w.week_start), formatDate(w.week_end),
      parseInt(w.total_orders||0), parseInt(w.served||0), parseInt(w.voided||0),
      fmtMoney(w.total_sales||0), fmtMoney(w.total_discounts||0),
    ]);
    const ws3 = makeSheet(
      `TWIST & ROLL POS — Weekly Summary${filterLabel}${mergeLabel}`,
      weeklyHeaders, weeklyRows, [8,22,22,14,10,10,18,20], null
    );
    XLSX.utils.book_append_sheet(wb, ws3, "Weekly Summary");

    // ── SHEET 4: MONTHLY ──────────────────────────────────────────────
    const monthlyHeaders = ["Month","Total Orders","Served","Voided","Total Sales (₱)","Total Discounts (₱)","Avg Order (₱)"];
    const byMo = {};
    (data.monthly||[]).forEach((m)=>{ byMo[parseInt(m.mo)]=m; });
    const monthlyFull = [];
    for (let mo=1; mo<=12; mo++) {
      const m=byMo[mo];
      monthlyFull.push(m
        ? [mFull[mo-1],parseInt(m.total_orders||0),parseInt(m.served||0),
           parseInt(m.voided||0),fmtMoney(m.total_sales||0),fmtMoney(m.total_discounts||0),fmtMoney(m.avg_order||0)]
        : [mFull[mo-1],0,0,0,'0','0','0']
      );
    }
    const ws4 = makeSheet(
      `TWIST & ROLL POS — Monthly Summary — ${year}${mergeLabel}`,
      monthlyHeaders, monthlyFull, [14,14,10,10,18,20,16], null
    );
    XLSX.utils.book_append_sheet(wb, ws4, "Monthly Summary");

    // ── SHEET 5: ANNUAL ───────────────────────────────────────────────
    const annualHeaders = ["Year","Total Orders","Served","Voided","Total Sales (₱)","Total Discounts (₱)"];
    const annualRows = (data.annual||[]).map((a)=>[
      a.yr, parseInt(a.total_orders||0), parseInt(a.served||0),
      parseInt(a.voided||0), fmtMoney(a.total_sales||0), fmtMoney(a.total_discounts||0),
    ]);
    const ws5 = makeSheet(
      `TWIST & ROLL POS — Annual Summary${mergeLabel}`,
      annualHeaders, annualRows, [10,14,10,10,18,20], null
    );
    XLSX.utils.book_append_sheet(wb, ws5, "Annual Summary");

    // ── SHEET 6: TOP ITEMS ────────────────────────────────────────────
    const topHeaders = ["Rank","Item Name","Total Qty Sold","Total Revenue (₱)"];
    const topRows = (data.top_items||[]).map((item,i)=>[
      i+1, item.name, parseInt(item.total_qty||0), fmtMoney(item.total_revenue||0),
    ]);
    const topItemsLabel = dailyMonth > 0
      ? `${mFull[dailyMonth-1]} ${year}`
      : `All Months ${year}`;
    const ws6 = makeSheet(
      `TWIST & ROLL POS — Top Items — ${topItemsLabel}${mergeLabel}`,
      topHeaders, topRows, [8,30,16,20], null
    );
    XLSX.utils.book_append_sheet(wb, ws6, "Top Items");

    // ── DOWNLOAD ──────────────────────────────────────────────────────
    const d=new Date();
    const ds=`${d.getFullYear()}${String(d.getMonth()+1).padStart(2,"0")}${String(d.getDate()).padStart(2,"0")}`;
    const monthSuffix=filterMonth>0?`_${mFull[filterMonth-1]}`:"";
    const mergeSuffix=isMerged?"_AllBranches":"";
    XLSX.writeFile(wb, `TwistandRoll_Report_${year}${monthSuffix}${mergeSuffix}_${ds}.xlsx`);
  }

})();
