/* Site glue, loaded on every page:
   1. the menu in the header (two drop-down menus, and the phone menu),
   2. the consultation pop-up (the short form at the bottom of a page hands over its two answers;
      every "Book a free consultation" link opens the pop-up itself, see inc/consultation.php),
   3. the contact form (result message, topic chosen from the link that led here). */
(function () {
  var hd = document.querySelector("[data-aa-hd]");

  /* ----- 1. menu ----- */
  function closeMenus(except) {
    if (!hd) return;
    var open = hd.querySelectorAll(".aa-dd[data-open]");
    for (var i = 0; i < open.length; i++) {
      if (open[i] === except) continue;
      open[i].removeAttribute("data-open");
      open[i].querySelector(".aa-top").setAttribute("aria-expanded", "false");
    }
  }
  function closeAll() {
    closeMenus(null);
    if (!hd) return;
    hd.removeAttribute("data-open");
    var b = hd.querySelector(".aa-burger");
    if (b) b.setAttribute("aria-expanded", "false");
  }
  if (hd) {
    // mark the page we are on
    var here = location.pathname.replace(/\/+$/, "") || "/";
    var links = hd.querySelectorAll("a[href]");
    for (var i = 0; i < links.length; i++) {
      var href = links[i].getAttribute("href");
      if (href.charAt(0) !== "/" || href.indexOf("#") !== -1) continue;
      if ((href.replace(/\/+$/, "") || "/") !== here || here === "/") continue;
      links[i].setAttribute("aria-current", "page");
      var dd = links[i].closest(".aa-dd");
      if (dd) dd.querySelector(".aa-top").setAttribute("aria-current", "page");
    }
    document.addEventListener("click", function (e) {
      var t = e.target;
      if (!t || !t.closest) return;
      var top = t.closest(".aa-dd > .aa-top");
      if (top && hd.contains(top)) {
        var dd = top.parentNode, was = dd.hasAttribute("data-open");
        closeMenus(dd);
        if (was) dd.removeAttribute("data-open"); else dd.setAttribute("data-open", "");
        top.setAttribute("aria-expanded", was ? "false" : "true");
        return;
      }
      var burger = t.closest(".aa-burger");
      if (burger && hd.contains(burger)) {
        var on = hd.hasAttribute("data-open");
        closeAll();
        if (!on) { hd.setAttribute("data-open", ""); burger.setAttribute("aria-expanded", "true"); }
        return;
      }
      // a link was followed, or the click landed outside the header: put the menus away
      if (!hd.contains(t) || t.closest("a")) closeAll();
    });
    document.addEventListener("keydown", function (e) {
      if (e.key !== "Escape") return;
      var open = hd.querySelector(".aa-dd[data-open] > .aa-top") || (hd.hasAttribute("data-open") ? hd.querySelector(".aa-burger") : null);
      if (!open) return;
      closeAll();
      try { open.focus(); } catch (err) {}
    });
  }

  /* ----- 2. consultation pop-up ----- */
  function openConsult(src) {
    if (window.aaOpenConsult) { window.aaOpenConsult({ source: src }); return; }
    var b = document.createElement("button");
    b.type = "button";
    b.hidden = true;
    b.setAttribute("data-open-consult", "");
    b.setAttribute("data-src", src);
    document.body.appendChild(b);
    b.click();
    document.body.removeChild(b);
  }
  document.addEventListener("submit", function (e) {
    var f = e.target;
    if (!f || !f.closest) return;
    if (f.hasAttribute("data-aa-contact") || f.hasAttribute("data-aa-book")) {
      var t = f.querySelector('[name="ct_t"],[name="sb_t"]');
      if (t) t.value = String(Math.round((Date.now() - loaded) / 1000));
      return;
    }
    if (!f.closest("#consult")) return;
    e.preventDefault();
    var modal = document.getElementById("consultModal");
    if (!modal) return;
    var biz = f.querySelector("#biz"), mail = f.querySelector("#mail");
    var mBiz = modal.querySelector('[name="cf_biz"]'), mMail = modal.querySelector('[name="cf_email"]');
    if (mBiz && biz && biz.value) mBiz.value = biz.value;
    if (mMail && mail && mail.value) mMail.value = mail.value;
    openConsult("closing form");
  });

  /* ----- 3. contact form ----- */
  var loaded = Date.now();
  var form = document.querySelector("[data-aa-contact]");
  if (form) {
    var q;
    try { q = new URLSearchParams(location.search); } catch (err) { q = null; }
    var sent = q ? q.get("sent") : null;
    if (sent !== null) {
      var note = form.querySelector('[data-aa-note="' + sent.replace(/[^a-z0-9]/g, "") + '"]');
      if (note) note.hidden = false;
    }
    var topic = q ? q.get("topic") : null, sel = form.querySelector('[name="ct_topic"]');
    if (topic && sel) {
      for (var j = 0; j < sel.options.length; j++) if (sel.options[j].value === topic) sel.selectedIndex = j;
    }
  }

  /* ----- 4. service book form ----- */
  var book = document.querySelector("[data-aa-book]");
  if (book) {
    var bq;
    try { bq = new URLSearchParams(location.search); } catch (err) { bq = null; }
    var res = bq ? bq.get("book") : null;
    // ?for=<slug> from a family page or a trade link picks that line of work; only a value the list offers is taken.
    var fam = bq ? bq.get("for") : null, fsel = book.querySelector('[name="sb_for"]');
    if (fam && fsel) {
      for (var k = 0; k < fsel.options.length; k++) if (fsel.options[k].value === fam) fsel.selectedIndex = k;
    }
    if (res !== null) {
      var bn = book.querySelector('[data-aa-note="' + res.replace(/[^a-z0-9]/g, "") + '"]');
      if (bn) bn.hidden = false;
    }
  }
})();
