/* ==========================================================================
   RimbaRent — script.js
   Interaksi frontend:
   - mobile menu toggle
   - galeri thumbnail (detail)
   - estimasi rental real-time preview (rental)
   - tahun footer otomatis
   ========================================================================== */
(function () {
  "use strict";

  var rupiah = new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0
  });

  function formatRupiah(n) {
    return rupiah.format(Number.isFinite(n) ? n : 0);
  }

  /* ------------------------------------------------------------------ */
  /* 1. Mobile menu                                                     */
  /* ------------------------------------------------------------------ */
  function initMobileMenu() {
    var toggle = document.querySelector("[data-nav-toggle]");
    var drawer = document.querySelector("[data-nav-drawer]");
    if (!toggle || !drawer) return;

    function close() {
      toggle.setAttribute("aria-expanded", "false");
      drawer.classList.remove("is-open");
    }
    function open() {
      toggle.setAttribute("aria-expanded", "true");
      drawer.classList.add("is-open");
    }

    toggle.addEventListener("click", function () {
      var expanded = toggle.getAttribute("aria-expanded") === "true";
      expanded ? close() : open();
    });

    drawer.addEventListener("click", function (e) {
      if (e.target.closest("a")) close();
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") close();
    });

    window.addEventListener("resize", function () {
      if (window.innerWidth > 992) close();
    });
  }

  /* ------------------------------------------------------------------ */
  /* 2. Galeri thumbnail (detail)                                       */
  /* ------------------------------------------------------------------ */
  function initDetailGallery() {
    var thumbs = document.querySelectorAll("[data-thumb]");
    var main = document.querySelector("[data-detail-image]");
    if (!thumbs.length || !main) return;

    thumbs.forEach(function (thumb) {
      thumb.addEventListener("click", function () {
        var src = thumb.getAttribute("data-thumb");
        main.setAttribute("src", src);
        thumbs.forEach(function (t) { t.classList.remove("is-active"); });
        thumb.classList.add("is-active");
      });
    });
  }

  /* ------------------------------------------------------------------ */
  /* 3. Estimasi rental (real-time preview)                             */
  /* ------------------------------------------------------------------ */
  function initEstimate() {
    var form = document.querySelector("[data-rental-form]");
    if (!form) return;

    var select = form.querySelector("[data-field='alat']");
    var qty = form.querySelector("[data-field='jumlah']");
    var start = form.querySelector("[data-field='mulai']");
    var end = form.querySelector("[data-field='kembali']");

    var outPerDay = document.querySelector("[data-estimate='perday']");
    var outDays = document.querySelector("[data-estimate='days']");
    var outQty = document.querySelector("[data-estimate='qty']");
    var outTotal = document.querySelector("[data-estimate='total']");
    var outName = document.querySelector("[data-estimate='name']");

    function priceOf(option) {
      if (!option) return 0;
      var direct = option.getAttribute("data-price");
      if (direct) return parseInt(direct, 10) || 0;
      var value = option.value || "";
      var parsed = parseInt(value.replace(/[^\d]/g, ""), 10);
      return Number.isFinite(parsed) ? parsed : 0;
    }

    function daysBetween(a, b) {
      if (!a || !b) return 0;
      var d1 = new Date(a);
      var d2 = new Date(b);
      if (isNaN(d1) || isNaN(d2)) return 0;
      var diff = Math.round((d2 - d1) / 86400000);
      return diff > 0 ? diff : 0;
    }

    function update() {
      var option = select && select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
      var perDay = priceOf(option);
      var qtyVal = qty ? Math.max(1, parseInt(qty.value, 10) || 1) : 1;
      var days = daysBetween(start && start.value, end && end.value);
      var total = perDay * qtyVal * days;

      if (outPerDay) outPerDay.textContent = perDay ? formatRupiah(perDay) : "—";
      if (outQty) outQty.textContent = qty ? qtyVal + " unit" : "—";
      if (outDays) outDays.textContent = days ? days + " hari" : "—";
      if (outTotal) outTotal.textContent = total ? formatRupiah(total) : formatRupiah(0);
      if (outName) {
        var label = option && option.value ? option.textContent.trim() : "—";
        outName.textContent = label || "—";
      }
    }

    [select, qty, start, end].forEach(function (el) {
      if (!el) return;
      el.addEventListener("input", update);
      el.addEventListener("change", update);
    });

    // Sinkronkan tanggal minimum
    if (start && end) {
      var today = new Date().toISOString().split("T")[0];
      if (!start.min) start.min = today;
      start.addEventListener("change", function () {
        if (!end.min || end.min < start.value) end.min = start.value;
        if (end.value && end.value < start.value) end.value = start.value;
        update();
      });
    }

    update();
  }

  /* ------------------------------------------------------------------ */
  /* 4. Tahun footer otomatis                                           */
  /* ------------------------------------------------------------------ */
  function initYear() {
    var el = document.querySelector("[data-year]");
    if (el) el.textContent = String(new Date().getFullYear());
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMobileMenu();
    initDetailGallery();
    initEstimate();
    initYear();
  });
})();
