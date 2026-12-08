(function () {
  "use strict";

  const GREEN       = "#1C3924";
  const GOLD        = "#C99813";
  const GOLD_T      = "rgba(216,195,111,0.18)";
  const MODAL_BG    = "#F4EFD7";
  const CHIP_BORDER = "#DDD3AF";

  // ── Y-axis helpers: pick an accurate, human-friendly interval based on
  //    the actual data range instead of a fixed "round to nearest 1000"
  //    step, which made close-together values (e.g. 500–2,000) collapse
  //    into duplicate-looking labels like "₱1k, ₱1k, ₱1k". ──────────────
  function niceStep(maxValue, targetTicks) {
    targetTicks = targetTicks || 5;
    if (!maxValue || maxValue <= 0) return 1;
    const rawStep   = maxValue / targetTicks;
    const magnitude = Math.pow(10, Math.floor(Math.log10(rawStep)));
    const residual  = rawStep / magnitude;
    let niceResidual;
    if (residual > 5) niceResidual = 10;
    else if (residual > 2) niceResidual = 5;
    else if (residual > 1) niceResidual = 2;
    else niceResidual = 1;
    return niceResidual * magnitude;
  }

  function formatPesoTick(v, maxValue) {
    if (maxValue >= 10000) {
      const k = v / 1000;
      const rounded = Math.round(k * 10) / 10;
      return `₱${rounded % 1 === 0 ? rounded.toFixed(0) : rounded.toFixed(1)}k`;
    }
    return `₱${Math.round(v).toLocaleString()}`;
  }

  function pesoYAxis(values) {
    const maxValue = Math.max(0, ...values);
    return {
      ticks: {
        stepSize: niceStep(maxValue),
        callback: (v) => formatPesoTick(v, maxValue),
        font: { family: "Poppins", size: 11 },
        color: "#5A6B5E",
      },
      grid: { color: "rgba(0,0,0,0.05)" },
      beginAtZero: true,
    };
  }

  // ── TREND LINE CHART ───────────────────────────────────────────────────
  let trendChart = null;

  function buildTrendData(mode) {
    if (mode === "weekly") {
      return {
        labels: WEEKLY_DATA.map((w) => {
          const s = new Date(w.week_start), e = new Date(w.week_end);
          const fmt = (d) => `${d.toLocaleString("en",{month:"short"})} ${d.getDate()}`;
          return `${fmt(s)} – ${fmt(e)}`;
        }),
        values: WEEKLY_DATA.map((w) => parseFloat(w.total_sales)),
      };
    } else {
      const mNames = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
      return {
        labels: MONTHLY_DATA.map((m) => mNames[m.mo - 1]),
        values: MONTHLY_DATA.map((m) => parseFloat(m.total_sales)),
      };
    }
  }

  function renderTrendChart(mode) {
    const ctx = document.getElementById("trendChart");
    if (!ctx) return;
    const { labels, values } = buildTrendData(mode);
    if (trendChart) trendChart.destroy();
    trendChart = new Chart(ctx, {
      type: "line",
      data: { labels, datasets: [{ data: values, borderColor: GREEN,
        backgroundColor: GOLD_T, pointBackgroundColor: GREEN,
        pointRadius: 5, pointHoverRadius: 7, tension: 0.3, fill: true, borderWidth: 2 }] },
      options: {
        responsive: true,
        plugins: { legend:{display:false},
          tooltip:{callbacks:{label:(ctx)=>`₱${ctx.parsed.y.toLocaleString()}`}},
          datalabels:false },
        scales: {
          y: pesoYAxis(values),
          x: { ticks:{font:{family:"Poppins",size:11},color:"#5A6B5E"},grid:{display:false} },
        },
      },
    });
  }
  window.switchTrend = (mode) => renderTrendChart(mode);

  // ── SALES PER DAY BAR ──────────────────────────────────────────────────
  let barChart = null;

  function renderBarChart() {
    const ctx = document.getElementById("barChart");
    if (!ctx) return;
    const labels = DAILY_DATA.map((d) => {
      const dt = new Date(d.sale_date + "T00:00:00");
      return `${dt.toLocaleString("en",{month:"short"})} ${dt.getDate()}`;
    });
    const values = DAILY_DATA.map((d) => parseFloat(d.total_sales));
    if (barChart) barChart.destroy();
    barChart = new Chart(ctx, {
      type: "bar",
      data: { labels, datasets: [{ data: values, backgroundColor: GOLD,
        borderRadius: 8, borderSkipped: false, maxBarThickness: 48 }] },
      options: {
        responsive: true,
        plugins: { legend:{display:false},
          tooltip:{callbacks:{label:(ctx)=>`₱${ctx.parsed.y.toLocaleString()}`}},
          datalabels:false },
        scales: {
          y: pesoYAxis(values),
          x: { ticks:{font:{family:"Poppins",size:11},color:"#5A6B5E"},grid:{display:false} },
        },
      },
    });
  }

  // ── SECTION BAR CHART ──────────────────────────────────────────────────
  let sectionBarChart = null;

  function renderSectionBarChart() {
    const ctx = document.getElementById("sectionBarChart");
    if (!ctx) return;
    if (!BAR_DATA || BAR_DATA.length === 0) { ctx.parentElement.style.display = "none"; return; }
    const labels = BAR_DATA.map((d) => {
      const dt = new Date(d.d + "T00:00:00");
      return `${dt.toLocaleString("en",{month:"short"})} ${dt.getDate()}`;
    });
    const values = BAR_DATA.map((d) => parseFloat(d.sales || 0));
    if (sectionBarChart) sectionBarChart.destroy();
    sectionBarChart = new Chart(ctx, {
      type: "bar",
      data: { labels, datasets: [{ data:values, backgroundColor:GOLD,
        borderRadius:6, borderSkipped:false, maxBarThickness:29 }] },
      options: {
        responsive: true,
        plugins: { legend:{display:false},
          tooltip:{callbacks:{label:(ctx)=>`₱${ctx.parsed.y.toLocaleString()}`}},
          datalabels:false },
        scales: {
          y: pesoYAxis(values),
          x: { ticks:{font:{family:"Poppins",size:10},color:"#5A6B5E",maxRotation:0,padding:8},
            grid:{display:false} },
        },
      },
    });
  }

  // Excel export lives in modules/shared/excel-export.js (window.openExcelModal).
 
  // ── FILTER ─────────────────────────────────────────────────────────────
  let selectedOrderType="all", selectedPaymentMethod="all",
      selectedStatus="all", selectedDateFrom="", selectedDateTo="";

  function activateChip(c)   { c.style.background=GOLD; c.style.color="#fff"; c.style.borderColor=GOLD; }
  function deactivateChip(c) { c.style.background="#F8F4E4"; c.style.color=GOLD; c.style.borderColor=CHIP_BORDER; }

  window.filterTable = function () {
    if (document.getElementById("filter-modal-overlay")) return;

    const _urlParams  = new URLSearchParams(window.location.search);
    const _curSection = (_urlParams.get('section') || '').toLowerCase();
    const _showStatus = (_curSection === 'orders' || _curSection === '');

    const overlay = document.createElement("div");
    overlay.id = "filter-modal-overlay";
    overlay.style.cssText = `position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:999999;display:flex;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(2px);`;
    overlay.addEventListener("click",(e)=>{ if(e.target===overlay) closeFilterModal(); });

    overlay.innerHTML = `
      <div style="width:520px;max-width:92vw;background:${MODAL_BG};border-radius:28px;overflow:hidden;box-shadow:0 25px 70px rgba(0,0,0,0.18);font-family:Poppins,sans-serif;">
        <div style="padding:20px 26px 14px;font-size:18px;font-weight:700;color:${GREEN};">Filter</div>
        <div style="height:1px;background:#D9D2B8;"></div>
        <div style="padding:24px 32px 22px;display:flex;flex-direction:column;gap:20px;">
          <div style="display:flex;align-items:center;gap:16px;">
            <div style="font-size:14px;font-weight:600;color:${GREEN};width:140px;">Date</div>
            <div style="flex:1;display:flex;align-items:center;gap:8px;">
              <input type="date" id="filter-date-from" value="${selectedDateFrom}"
                style="flex:1;height:38px;border-radius:10px;border:1.5px solid ${CHIP_BORDER};padding:0 10px;font-family:Poppins,sans-serif;background:white;color:${GREEN};">
              <span style="font-size:12px;color:#777;">to</span>
              <input type="date" id="filter-date-to" value="${selectedDateTo}"
                style="flex:1;height:38px;border-radius:10px;border:1.5px solid ${CHIP_BORDER};padding:0 10px;font-family:Poppins,sans-serif;background:white;color:${GREEN};">
            </div>
          </div>
          <div style="display:flex;align-items:center;gap:16px;">
            <div style="font-size:14px;font-weight:600;color:${GREEN};width:140px;">Order type</div>
            <div style="display:flex;gap:8px;">
              <button class="filter-chip" data-group="order-type" data-value="all">All</button>
              <button class="filter-chip" data-group="order-type" data-value="dine in">Dine in</button>
              <button class="filter-chip" data-group="order-type" data-value="take out">Take out</button>
            </div>
          </div>
          <div style="display:flex;align-items:center;gap:16px;">
            <div style="font-size:14px;font-weight:600;color:${GREEN};width:140px;">Payment</div>
            <div style="display:flex;gap:8px;">
              <button class="filter-chip" data-group="payment" data-value="all">All</button>
              <button class="filter-chip" data-group="payment" data-value="cash">Cash</button>
              <button class="filter-chip" data-group="payment" data-value="gcash">GCash</button>
            </div>
          </div>
          ${_showStatus ? `
          <div style="display:flex;align-items:center;gap:16px;">
            <div style="font-size:14px;font-weight:600;color:${GREEN};width:140px;">Status</div>
            <div style="display:flex;gap:8px;">
              <button class="filter-chip" data-group="status" data-value="all">All</button>
              <button class="filter-chip" data-group="status" data-value="pending">Pending</button>
              <button class="filter-chip" data-group="status" data-value="served">Served</button>
              <button class="filter-chip" data-group="status" data-value="voided">Voided</button>
            </div>
          </div>` : ''}
          <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
            <button onclick="clearFilter()"
              style="height:40px;padding:0 16px;border-radius:999px;border:1.5px solid ${CHIP_BORDER};background:#F8F4E4;color:${GREEN};font-weight:600;cursor:pointer;font-family:Poppins,sans-serif;">↺ Reset</button>
            <button onclick="applyFilter()"
              style="height:40px;padding:0 20px;border:none;border-radius:999px;background:${GREEN};color:white;font-weight:600;cursor:pointer;font-family:Poppins,sans-serif;">Apply</button>
          </div>
        </div>
      </div>`;

    document.body.appendChild(overlay);

    document.querySelectorAll(".filter-chip").forEach((chip)=>{
      chip.style.cssText += `height:36px;min-width:72px;padding:0 12px;border-radius:10px;border:1.5px solid ${CHIP_BORDER};background:#F8F4E4;color:${GOLD};font-family:Poppins,sans-serif;font-size:12px;font-weight:600;cursor:pointer;transition:0.15s ease;`;
      const group=chip.dataset.group, value=chip.dataset.value;
      if ((group==="order-type"&&value===selectedOrderType)||(group==="payment"&&value===selectedPaymentMethod)||(group==="status"&&value===selectedStatus)) activateChip(chip);
      else deactivateChip(chip);
      chip.addEventListener("click",()=>{
        document.querySelectorAll(`.filter-chip[data-group="${group}"]`).forEach((c)=>deactivateChip(c));
        activateChip(chip);
        if (group==="order-type") selectedOrderType=value;
        if (group==="payment")    selectedPaymentMethod=value;
        if (group==="status")     selectedStatus=value;
      });
    });
  };

  window.closeFilterModal = function () { document.getElementById("filter-modal-overlay")?.remove(); };

  window.applyFilter = function () {
    const from=document.getElementById("filter-date-from")?.value||"";
    const to  =document.getElementById("filter-date-to")?.value||"";
    selectedDateFrom=from; selectedDateTo=to;
    getAllTableRows().forEach((row)=>{
      let show=true;
      const dc=row.cells[1], otc=row.cells[2], pc=row.cells[3], sc=row.cells[5];
      if (dc) {
        const parsed=Date.parse(dc.textContent.trim());
        if (!isNaN(parsed)) {
          const rd=new Date(parsed).toISOString().split("T")[0];
          if (from&&rd<from) show=false;
          if (to&&rd>to)     show=false;
        }
      }
      if (selectedOrderType!=="all"     && otc && otc.textContent.trim().toLowerCase()!==selectedOrderType)     show=false;
      if (selectedPaymentMethod!=="all" && pc  && !(pc.textContent.trim().toLowerCase()===selectedPaymentMethod || (pc.textContent.trim().toLowerCase()==="split" && (selectedPaymentMethod==="cash"||selectedPaymentMethod==="gcash"))))  show=false;
      if (selectedStatus!=="all"        && sc  && sc.textContent.trim().toLowerCase()!==selectedStatus)         show=false;
      row.dataset.filtered=show?"1":"0";
    });
    renderTablePage(1); closeFilterModal();
  };

  window.clearFilter = function () {
    selectedOrderType="all"; selectedPaymentMethod="all";
    selectedStatus="all"; selectedDateFrom=""; selectedDateTo="";
    getAllTableRows().forEach((r)=>{ r.dataset.filtered="1"; });
    renderTablePage(1); closeFilterModal();
  };

  // ── TABLE PAGINATION ───────────────────────────────────────────────────
  const TABLE_PER_PAGE=10; let tablePage=1;

  function getAllTableRows() {
    return Array.from(document.querySelectorAll("#orders-table tbody tr"))
      .filter((r)=>!r.querySelector(".table-empty"));
  }

  function renderTablePage(page) {
    tablePage=page;
    const all=getAllTableRows();
    const filtered=all.filter((r)=>r.dataset.filtered!=="0");
    const total=Math.max(1,Math.ceil(filtered.length/TABLE_PER_PAGE));
    if (tablePage>total) tablePage=total;
    const start=(tablePage-1)*TABLE_PER_PAGE, end=start+TABLE_PER_PAGE;
    all.forEach((r)=>(r.style.display="none"));
    filtered.forEach((r,i)=>{ r.style.display=(i>=start&&i<end)?"":"none"; });
    renderPagination(tablePage,total,filtered.length);
  }

  function renderPagination(page,totalPages,total) {
    let container=document.getElementById("orders-table-pagination");
    if (!container) {
      container=document.createElement("div");
      container.id="orders-table-pagination"; container.className="table-pagination";
      document.querySelector(".orders-list-wrap")?.appendChild(container);
    }
    if (totalPages<=1) { container.innerHTML=""; return; }
    const pd=page===1?"disabled":"", nd=page===totalPages?"disabled":"";
    const delta=2; let nums=[];
    for (let i=Math.max(1,page-delta);i<=Math.min(totalPages,page+delta);i++) nums.push(i);
    let btns="";
    if (nums[0]>1) { btns+=`<button class="tpg-btn" data-p="1">1</button>`; if(nums[0]>2) btns+=`<span class="tpg-ellipsis">…</span>`; }
    nums.forEach((p)=>{ btns+=`<button class="tpg-btn ${p===page?"tpg-btn--active":""}" data-p="${p}">${p}</button>`; });
    if (nums[nums.length-1]<totalPages) { if(nums[nums.length-1]<totalPages-1) btns+=`<span class="tpg-ellipsis">…</span>`; btns+=`<button class="tpg-btn" data-p="${totalPages}">${totalPages}</button>`; }
    const showing=total===0?"No orders found":`Showing ${(page-1)*TABLE_PER_PAGE+1}–${Math.min(page*TABLE_PER_PAGE,total)} of ${total} orders`;
    container.innerHTML=`<div class="tpg-info">${showing}</div>
      <div class="tpg-controls">
        <button class="tpg-arrow" id="tpg-prev" ${pd}>&#8592;</button>${btns}
        <button class="tpg-arrow" id="tpg-next" ${nd}>&#8594;</button>
      </div>`;
    container.querySelector("#tpg-prev")?.addEventListener("click",()=>renderTablePage(tablePage-1));
    container.querySelector("#tpg-next")?.addEventListener("click",()=>renderTablePage(tablePage+1));
    container.querySelectorAll(".tpg-btn").forEach((b)=>b.addEventListener("click",()=>renderTablePage(parseInt(b.dataset.p))));
  }

  // ── SIDEBAR ────────────────────────────────────────────────────────────
  window.toggleMonth = function (yr,num) {
    const ch=document.getElementById("mc-"+yr+"-"+num), ar=document.getElementById("ma-"+yr+"-"+num);
    if (!ch) return;
    const open=ch.style.display!=="none";
    ch.style.display=open?"none":"block";
    if (ar) ar.textContent=open?"›":"▾";
  };

  // ── ANNUAL MODAL ───────────────────────────────────────────────────────
  function buildAnnualModal() {
    const overlay=document.createElement("div");
    overlay.id="annual-overlay";
    overlay.style.cssText=`position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:1000;display:flex;align-items:center;justify-content:center;`;
    overlay.addEventListener("click",(e)=>{ if(e.target===overlay) overlay.remove(); });
    const mNames=["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
    const labels=MONTHLY_DATA.map((m)=>mNames[m.mo-1]);
    const values=MONTHLY_DATA.map((m)=>parseFloat(m.total_sales));
    const total=values.reduce((a,b)=>a+b,0);
    overlay.innerHTML=`
      <div style="background:#fff;border-radius:20px;padding:28px 30px;width:560px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,0.2);position:relative;font-family:Poppins,sans-serif;">
        <button onclick="document.getElementById('annual-overlay').remove()" style="position:absolute;top:16px;right:18px;background:none;border:none;font-size:20px;cursor:pointer;color:#888;">✕</button>
        <h2 style="font-size:18px;font-weight:700;color:#1C3924;margin-bottom:4px;">📁 Annual Income — ${SELECTED_YEAR}</h2>
        <p style="font-size:13px;color:#888;margin-bottom:18px;">Total: <strong style="color:#1C3924;">₱${total.toLocaleString()}</strong></p>
        <canvas id="annualChart" height="160"></canvas>
        <div id="annual-month-list" style="margin-top:18px;display:flex;flex-direction:column;gap:6px;max-height:200px;overflow-y:auto;"></div>
      </div>`;
    document.body.appendChild(overlay);
    new Chart(document.getElementById("annualChart"),{
      type:"bar",
      data:{labels,datasets:[{data:values,backgroundColor:GOLD,borderRadius:6,borderSkipped:false,maxBarThickness:36}]},
      options:{
        responsive:true,
        onClick:(e,els)=>{ if(els.length>0){const mo=MONTHLY_DATA[els[0].index].mo;window.location.href=`?page=statistics&sidebar=1&year=${SELECTED_YEAR}&month=${mo}&section=orders`;} },
        plugins:{legend:{display:false},tooltip:{callbacks:{label:(ctx)=>`₱${ctx.parsed.y.toLocaleString()}`,afterLabel:()=>"Click to view orders"}},datalabels:false},
        scales:{y:pesoYAxis(values),x:{ticks:{font:{family:"Poppins",size:11},color:"#5A6B5E"},grid:{display:false}}},
      },
    });
    const list=document.getElementById("annual-month-list");
    MONTHLY_DATA.forEach((m)=>{
      const item=document.createElement("a");
      item.href=`?page=statistics&sidebar=1&year=${SELECTED_YEAR}&month=${m.mo}&section=orders`;
      item.style.cssText=`display:flex;justify-content:space-between;align-items:center;padding:8px 12px;border-radius:10px;background:#fdf9ee;text-decoration:none;border:1px solid #e8e0c8;transition:background 0.15s;`;
      item.innerHTML=`<span style="font-size:13px;font-weight:500;color:#1C3924;">📂 ${mNames[m.mo-1]}</span><span style="font-size:13px;font-weight:700;color:#1C3924;">₱${parseFloat(m.total_sales).toLocaleString()}</span>`;
      item.onmouseover=()=>(item.style.background="#f5edcf"); item.onmouseout=()=>(item.style.background="#fdf9ee");
      list.appendChild(item);
    });
  }

  function initAnnualClick() {
    const el=document.querySelector(".tree-annual");
    if (!el) return;
    el.style.cursor="pointer"; el.style.borderRadius="8px"; el.style.transition="background 0.15s";
    el.addEventListener("mouseenter",()=>(el.style.background="rgba(216,195,111,0.2)"));
    el.addEventListener("mouseleave",()=>(el.style.background=""));
    el.addEventListener("click",buildAnnualModal);
  }

  window.openSidebar  = function () { document.getElementById("stats-sidebar")?.classList.add("stats-sidebar--open"); const b=document.getElementById("open-sidebar"); if(b) b.style.display="none"; };
  window.closeSidebar = function () { document.getElementById("stats-sidebar")?.classList.remove("stats-sidebar--open"); const b=document.getElementById("open-sidebar"); if(b) b.style.display="flex"; };

  // ── PROFILE / CLOCK ────────────────────────────────────────────────────
  const profileBtn=document.getElementById("profile-btn"), dropdown=document.getElementById("profile-dropdown"), logoutBtn=document.getElementById("logout-btn");
  if (profileBtn&&dropdown) { profileBtn.addEventListener("click",(e)=>{ e.stopPropagation(); dropdown.classList.toggle("open"); }); document.addEventListener("click",()=>dropdown.classList.remove("open")); }
  if (logoutBtn) logoutBtn.addEventListener("click",()=>{ window.location.href=logoutBtn.dataset.logoutUrl; });

  function updateClock() {
    const now=new Date();
    const days=["Sunday","Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];
    const months=["January","February","March","April","May","June","July","August","September","October","November","December"];
    let h=now.getHours(); const ampm=h>=12?"PM":"AM"; h=h%12||12;
    const m=String(now.getMinutes()).padStart(2,"0");
    const de=document.getElementById("current-day"), dte=document.getElementById("current-date");
    if (de)  de.textContent=days[now.getDay()];
    if (dte) dte.textContent=`${months[now.getMonth()]} ${now.getDate()}, ${now.getFullYear()} at ${h}:${m} ${ampm}`;
  }
  updateClock(); setInterval(updateClock,1000);

  // ── INIT ───────────────────────────────────────────────────────────────
  if (typeof SIDEBAR_OPEN!=="undefined"&&SIDEBAR_OPEN) { const b=document.getElementById("open-sidebar"); if(b) b.style.display="none"; }
  renderTrendChart("weekly");
  renderBarChart();
  renderSectionBarChart();
  initAnnualClick();
  getAllTableRows().forEach((r)=>{ r.dataset.filtered="1"; });
  renderTablePage(1);

  // ── ORDER OVERVIEW MODAL ───────────────────────────────────────────────
  window.openOrderModal = function (orderData) {
    if (document.getElementById("order-modal-overlay")) return;
    const overlay=document.createElement("div");
    overlay.className="order-modal-overlay"; overlay.id="order-modal-overlay";
    overlay.addEventListener("click",(e)=>{ if(e.target===overlay) closeOrderModal(); });

    const itemsHTML=(orderData.items||[]).map((item)=>`
      <div class="order-item">
        <span>${item.qty}x ${item.name}</span>
        <span>Php ${Number(item.price*item.qty).toLocaleString("en-PH",{minimumFractionDigits:0})}</span>
      </div>`).join("");


    const discountAmt=parseFloat(orderData.discount)||0;
    const refundAmt  =parseFloat(orderData.refund_amount)||0;
    const discountRow=discountAmt>0?`<div class="summary-row"><span>Discount</span><span style="color:#C0392B;font-weight:600;">−Php ${Number(discountAmt).toLocaleString("en-PH",{minimumFractionDigits:0})}</span></div>`:"";
    const refundRow  =refundAmt>0  ?`<div class="summary-row"><span>Refund</span><span style="color:#C0392B;font-weight:600;">−Php ${Number(refundAmt).toLocaleString("en-PH",{minimumFractionDigits:0})}</span></div>`:"";

    const footerLine=orderData.served_at&&orderData.served_at!==orderData.ordered_at
      ?`Ordered: ${orderData.ordered_at} &nbsp;·&nbsp; Served: ${orderData.served_at}`
      :`Ordered: ${orderData.ordered_at}`;

    overlay.innerHTML=`
      <div class="order-modal">
        <div class="order-modal-top">
          <div class="order-number">#${orderData.id}</div>
          <div class="order-date">${orderData.date}</div>
          <div class="order-title">Order Overview</div>
          <div class="order-badges">
            <div class="badge badge-served">${orderData.status}</div>
            <div class="badge badge-dinein">${orderData.type}</div>
          </div>
        </div>
        <div class="order-divider"></div>
        <div class="order-items">${itemsHTML||'<p style="color:#aaa;font-size:13px;text-align:center;">No items found</p>'}</div>
        <div class="order-divider"></div>
        <div class="order-summary">
          <div class="summary-row"><span>Mode of Payment</span><span>${orderData.payment||"—"}</span></div>
          <div class="summary-row"><span>Subtotal</span><span>Php ${Number(orderData.subtotal).toLocaleString("en-PH",{minimumFractionDigits:0})}</span></div>
          ${discountRow}${refundRow}
          <div class="summary-total">
            <span>Total</span>
            <span class="total-amount">Php ${Number(orderData.total).toLocaleString("en-PH",{minimumFractionDigits:2,maximumFractionDigits:2})}</span>
          </div>
        </div>
        <div class="order-footer">${footerLine}</div>
        <div class="order-close-wrap"><button class="order-close-btn" onclick="closeOrderModal()">Close</button></div>
      </div>`;
    document.body.appendChild(overlay);
  };

  window.closeOrderModal = function () { document.getElementById("order-modal-overlay")?.remove(); };

  // ── ROW CLICK HANDLERS ─────────────────────────────────────────────────
  document.querySelectorAll("#orders-table tbody tr").forEach((row)=>{
    if (row.querySelector(".table-empty")) return;
    row.style.cursor="pointer";
    row.addEventListener("click",()=>{
      let items=[];
      try { const raw=row.getAttribute("data-items"); if(raw){const p=JSON.parse(raw);if(Array.isArray(p))items=p.map((i)=>({qty:i.qty,name:i.name,price:i.price}));} } catch(e) {}
      openOrderModal({
        id:                    row.cells[0]?.textContent.trim()||"—",
        date:                  row.cells[1]?.textContent.trim()||"",
        type:                  row.cells[2]?.textContent.trim()||"",
        payment:               row.cells[3]?.textContent.trim()||"",
        status:                row.cells[5]?.textContent.trim()||"",
        items,
        subtotal:              parseFloat(row.getAttribute("data-subtotal")||"0"),
        discount:              parseFloat(row.getAttribute("data-discount")||"0"),
        refund_amount:         parseFloat(row.getAttribute("data-refund-amount")||"0"),
        total:                 parseFloat((row.cells[4]?.textContent||"0").replace(/[₱,\s]/g,"")),
        ordered_at:            row.getAttribute("data-ordered-at")||row.cells[1]?.textContent.trim()||"",
        served_at:             row.getAttribute("data-served-at")||"",
      });
    });
  });

})();