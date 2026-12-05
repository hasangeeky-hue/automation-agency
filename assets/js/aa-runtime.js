/* Anthropos page runtime. Runs the page templates in the browser: fills the {{ holes }},
   repeats lists, shows or hides blocks, wires clicks, and patches the page in place when
   the state changes (so running animations are not restarted). The same file renders the
   static HTML at build time (node), so what the server sends and what the browser draws agree. */
(function (root, factory) {
  if (typeof module === "object" && module.exports) module.exports = factory();
  else root.AA = factory();
})(typeof self !== "undefined" ? self : this, function () {
  "use strict";
  var EVENTS = { onclick: "click", onchange: "change", onsubmit: "submit", oninput: "input" };

  function esc(s) { return String(s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/"/g, "&quot;"); }

  function look(p, scopes) {
    var parts = p.split(".");
    if (parts[0] === "true") return true;
    if (parts[0] === "false") return false;
    for (var i = scopes.length - 1; i >= 0; i--) {
      if (parts[0] in scopes[i]) {
        var v = scopes[i][parts[0]];
        for (var k = 1; k < parts.length; k++) v = v == null ? undefined : v[parts[k]];
        return v;
      }
    }
    return undefined;
  }

  // index of the close tag matching an element whose open tag ends at `from`
  function closeOf(s, tag, from) {
    var re = new RegExp("<" + tag + "\\b|</" + tag + ">", "g");
    re.lastIndex = from;
    var depth = 1, r;
    while ((r = re.exec(s))) {
      if (r[0].charAt(1) === "/") { if (--depth === 0) return r.index; } else depth++;
    }
    throw new Error("unclosed " + tag);
  }

  function holes(s, scopes, H) {
    s = s.replace(/\s(on[A-Z]\w*)="\{\{\s*([\w.$]+)\s*\}\}"/g, function (m, name, p) {
      var ev = EVENTS[name.toLowerCase()];
      var fn = look(p, scopes);
      if (!ev || typeof fn !== "function") return "";
      H.push(fn);
      return " data-ev-" + ev + '="' + (H.length - 1) + '"';
    });
    return s.replace(/\{\{\s*([\w.$]+)\s*\}\}/g, function (m, p) {
      var v = look(p, scopes);
      if (v === undefined || v === null || typeof v === "function") return "";
      return esc(v);
    });
  }

  function render(s, scopes, H) {
    var out = "";
    var re = /<(sc-for|sc-if)\b([^>]*)>/g;
    var last = 0, r;
    while ((r = re.exec(s))) {
      out += holes(s.slice(last, r.index), scopes, H);
      var end = closeOf(s, r[1], re.lastIndex);
      var inner = s.slice(re.lastIndex, end);
      if (r[1] === "sc-for") {
        var list = look(r[2].match(/list="\{\{\s*([\w.$]+)\s*\}\}"/)[1], scopes) || [];
        var as = r[2].match(/as="(\w+)"/)[1];
        for (var i = 0; i < list.length; i++) {
          var sc = {};
          sc[as] = list[i];
          sc.$index = i;
          out += render(inner, scopes.concat([sc]), H);
        }
      } else if (look(r[2].match(/value="\{\{\s*([\w.$]+)\s*\}\}"/)[1], scopes)) {
        out += render(inner, scopes, H);
      }
      last = end + r[1].length + 3;
      re.lastIndex = last;
    }
    return out + holes(s.slice(last), scopes, H);
  }

  function DCLogic() {}
  DCLogic.prototype.setState = function (o) {
    this.state = Object.assign({}, this.state || {}, o);
    if (this.__update) this.__update();
  };

  // HTML for one component in a given state, plus the list of its event handlers
  function renderString(tpl, inst) {
    var H = [];
    return { html: render(tpl, [inst.renderVals()], H), handlers: H };
  }

  /* ---- browser only below ---- */

  function syncAttrs(a, b) {
    var i, n, v;
    var battrs = b.attributes;
    for (i = 0; i < battrs.length; i++) {
      n = battrs[i].name; v = battrs[i].value;
      if (a.getAttribute(n) !== v) {
        a.setAttribute(n, v);
        if (n === "value" && "value" in a) a.value = v;
      }
    }
    var old = [];
    for (i = 0; i < a.attributes.length; i++) old.push(a.attributes[i].name);
    for (i = 0; i < old.length; i++) {
      n = old[i];
      if (b.hasAttribute(n)) continue;
      if (n === "open" && a.nodeName === "DETAILS") continue; // the visitor opened it, leave it open
      a.removeAttribute(n);
    }
  }

  function morphNode(a, b) {
    if (a.nodeType !== b.nodeType || a.nodeName !== b.nodeName) { a.parentNode.replaceChild(b, a); return; }
    if (a.nodeType === 3 || a.nodeType === 8) { if (a.nodeValue !== b.nodeValue) a.nodeValue = b.nodeValue; return; }
    if (a.nodeType !== 1) return;
    syncAttrs(a, b);
    morphChildren(a, b);
  }

  function morphChildren(a, b) {
    var ac = a.firstChild, bc = b.firstChild, an, bn;
    while (bc) {
      bn = bc.nextSibling;
      if (!ac) a.appendChild(bc);
      else { an = ac.nextSibling; morphNode(ac, bc); ac = an; }
      bc = bn;
    }
    while (ac) { an = ac.nextSibling; a.removeChild(ac); ac = an; }
  }

  var defs = {};
  function define(name, tpl, make) {
    defs[name] = { tpl: tpl, make: make };
    if (typeof document !== "undefined" && document.readyState !== "loading") setTimeout(start, 0);
  }

  function mount(el) {
    var def = defs[el.getAttribute("data-aa")];
    if (!def || el.__aa) return;
    var C = def.make(DCLogic);
    var inst = new C();
    var props = {};
    try { props = JSON.parse(el.getAttribute("data-aa-props") || "{}"); } catch (e) {}
    inst.props = props;
    el.__aa = inst;
    var handlers = [], queued = false;
    function draw() {
      queued = false;
      var r = renderString(def.tpl, inst);
      handlers = r.handlers;
      var t = document.createElement("template");
      t.innerHTML = r.html;
      morphChildren(el, t.content);
    }
    inst.__update = function () {
      if (queued) return;
      queued = true;
      (window.requestAnimationFrame || window.setTimeout)(draw);
    };
    function listen(type, attr) {
      el.addEventListener(type, function (e) {
        var t = e.target && e.target.closest ? e.target.closest("[" + attr + "]") : null;
        if (!t || !el.contains(t)) return;
        var fn = handlers[+t.getAttribute(attr)];
        if (fn) fn.call(inst, e);
      });
    }
    listen("click", "data-ev-click");
    listen("submit", "data-ev-submit");
    listen("input", "data-ev-input");
    listen("input", "data-ev-change"); // a slider reports while it is dragged
    listen("change", "data-ev-change");
    draw();
    if (inst.componentDidMount) inst.componentDidMount();
  }

  function start() {
    var els = document.querySelectorAll("[data-aa]");
    for (var i = 0; i < els.length; i++) {
      try { mount(els[i]); } catch (e) { if (window.console) console.error("AA mount failed", e); }
    }
  }

  if (typeof document !== "undefined") {
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start);
    else setTimeout(start, 0);
  }

  return { define: define, mount: mount, start: start, renderString: renderString, DCLogic: DCLogic };
});
