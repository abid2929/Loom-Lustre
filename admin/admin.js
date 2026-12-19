/* Loom & Lustre Admin (shared admin, base: PetVerse) — core: data layer (server or demo), navigation, dashboard, orders, courier, customers, reports */
"use strict";
const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const tk = n => "৳" + Math.round(Number(n) || 0).toLocaleString("en-IN");
const dt = t => new Date(t * 1000).toLocaleString("en-GB", { day: "2-digit", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" });
const day = t => new Date(t * 1000).toISOString().slice(0, 10);
const I = {
  dash: '<rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/>',
  box: '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>', layers: '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>', book: '<path d="M4 5a2 2 0 0 1 2-2h6v18H6a2 2 0 0 1-2-2zM12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
  stock: '<path d="M3 21V9l9-6 9 6v12"/><path d="M7 21v-8h10v8M7 17h10"/>', cart: '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/>',
  truck: '<path d="M2 6h11v10H2zM13 9h5l3 3v4h-8"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>', users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
  tag: '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="7.5" r="1.5"/>', star: '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>', image: '<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
  cms: '<path d="M4 4h16v6H4zM4 14h7v6H4zM15 14h5v6h-5z"/>', chart: '<path d="M3 20h18M6 16l4-5 4 3 5-7"/>', shield: '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/>',
  gear: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
  ext: '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>', store: '<path d="M4 9h16l-1-5H5zM5 9v11h14V9M9 20v-6h6v6"/>', pay: '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M16 15h2"/>',
  sms: '<path d="M4 5h16v11H8l-4 4z"/>', target: '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>', globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
  dl: '<path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/>', bk: '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
  lock: '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', eye: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>', print: '<path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/>',
  edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m14 6 4 4"/>', trash: '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>', plus: '<path d="M12 5v14M5 12h14"/>', down: '<path d="m6 9 6 6 6-6"/>', bag: '<path d="M5 8h14l-1 12H6zM9 8V6a3 3 0 0 1 6 0v2"/>',
  pin: '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>', calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
  clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>', check: '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>', coins: '<ellipse cx="12" cy="6" rx="7" ry="3"/><path d="M5 6v6c0 1.7 3.1 3 7 3s7-1.3 7-3V6M5 12v6c0 1.7 3.1 3 7 3s7-1.3 7-3v-6"/>',
  alert: '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17v.5"/>', paw: '<circle cx="7" cy="9" r="2"/><circle cx="12" cy="6" r="2"/><circle cx="17" cy="9" r="2"/><path d="M12 12c-3 0-5 3-5 5s2 3 5 3 5-1 5-3-2-5-5-5z"/>', refresh: '<path d="M20 11a8 8 0 1 0-2 5.3M20 4v7h-7"/>', wa: '<path d="M4 20l1.4-4A8 8 0 1 1 8 18.6z"/>', phone: '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>', send: '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/>'
};
const ic = (n, s) => `<svg viewBox="0 0 24 24"${s ? ` style="${s}"` : ""}>${I[n] || ""}</svg>`;
const STATUS = { pending: "Pending", processing: "Processing", shipped: "Shipped", delivered: "Delivered", cancelled: "Cancelled", returned: "Returned" };
const STC = { pending: "#f59e0b", processing: "#7c3aed", shipped: "#2563eb", delivered: "#16a34a", cancelled: "#e23b3b", returned: "#9f1239" };
const ROLE_NAME = { super: "Super Admin", manager: "Manager", staff: "Staff" };
let DEMO = false, CSRF = null, ME = null;
const DB = {};   // cache: products, categories, collections, reviews, banners, site, orders

function toast(t) { const e = $("#toast"); e.textContent = t; e.classList.add("on"); clearTimeout(e._t); e._t = setTimeout(() => e.classList.remove("on"), 2600) }

/* ---------- data layer ---------- */
async function api(a, body, q = "", form) {
  if (DEMO) return Mock.call(a, body, q, form);
  const o = { method: body || form ? "POST" : "GET", headers: {}, credentials: "same-origin" };
  if (CSRF) o.headers["X-PV"] = CSRF;
  if (form) o.body = form; else if (body) { o.headers["Content-Type"] = "application/json"; o.body = JSON.stringify(body) }
  let r; try { r = await fetch("api.php?a=" + a + q, o) } catch (e) { return { error: "Network error" } }
  const j = await r.json().catch(() => ({ error: "Server error " + r.status }));
  if (r.status === 401 && a !== "state") { location.reload() }
  return j;
}
async function load(c, force) { if (DB[c] && !force) return DB[c]; const j = await api("get", null, "&c=" + c); DB[c] = j.data ?? (c === "site" ? {} : (c === "products" ? {} : [])); return DB[c] }
async function save(c) { const j = await api("put", { data: DB[c] }, "&c=" + c); if (j.error) { toast(j.error); return false } return true }
const imgSrc = s => !s ? "" : (/^(https?:|data:)/.test(s) ? s : "../" + s.replace(/^\//, ""));
function thumb(x, cls = "th") { const s = x.i ? imgSrc(x.i) : (x.r || (x.g && x.g[0] && imgSrc(x.g[0].s)) || ""); return s ? `<img class="${cls}" src="${esc(s)}" data-r="${esc(x.r || "")}" onerror="if(this.dataset.r&&this.src!==this.dataset.r){this.src=this.dataset.r}else{var d=document.createElement('div');d.className='ph0';d.textContent=this.alt;this.replaceWith(d)}" alt="${esc((x.b || "").slice(0, 14))}">` : `<div class="ph0">${esc((x.b || "No photo").slice(0, 14))}</div>` }
function allProducts() { const out = []; const P = DB.products || {}; for (const k in P) (P[k] || []).forEach((x, j) => { if (!x.id) x.id = k + j; out.push({ ...x, _k: k, _j: j }) }); return out }
function catName(k) { const c = (DB.categories || []).find(c => c.k === k); return c ? c.name : k }

/* ---------- demo (GitHub Pages / preview): everything in localStorage with sample orders ---------- */
const Mock = {
  key: k => (window.PV_PREFIX || "pvd") + "_" + k,
  get(k, d) { try { const v = localStorage.getItem(this.key(k)); return v ? JSON.parse(v) : d } catch (e) { return d } },
  set(k, v) { try { localStorage.setItem(this.key(k), JSON.stringify(v)) } catch (e) { toast("Browser storage is full") } },
  async seed() {
    for (const c of ["products", "categories", "collections", "reviews", "banners", "site"]) if (this.get(c) == null) {
      let d = null; try { d = await (await fetch("../data/" + c + ".json", { cache: "no-store" })).json() } catch (e) { }
      this.set(c, d ?? (c === "site" || c === "products" ? {} : []));
    }
    if (this.get("orders") == null) { let o = null; try { o = await (await fetch("../data/orders.json", { cache: "no-store" })).json() } catch (e) { } this.set("orders", Array.isArray(o) && o.length ? o : this.fakeOrders()) }
    if (this.get("users") == null) this.set("users", [{ u: "admin", name: "Demo Admin", role: "super", on: 1, last: Date.now() / 1000 }, { u: "rafi", name: "Rafi (Shop)", role: "staff", on: 1 }]);
    if (this.get("secrets") == null) this.set("secrets", { sf_base: "https://portal.packzy.com/api/v1" });
    if (this.get("visits") == null) { const d = {}; for (let i = 0; i < 14; i++) { const t = new Date(Date.now() - i * 864e5).toISOString().slice(0, 10); d[t] = 60 + Math.round(Math.random() * 140) } this.set("visits", d) }
  },
  fakeOrders() {
    const names = ["Tanvir Hasan", "Nusrat Jahan", "Arif Rahman", "Sadia Islam", "Mehedi Hasan", "Farzana Akter", "Rakib Hossain", "Tasnim Ahmed", "Imran Kabir", "Sharmin Sultana", "Fahim Chowdhury", "Lamia Haque"];
    const areas = ["Bashundhara R/A, Block C", "Gulshan 2, Road 45", "Mirpur 10", "Uttara Sector 7", "Dhanmondi 27", "Banani Road 11", "Badda, Merul", "Chattogram, Khulshi", "Sylhet, Zindabazar", "Mohammadpur, Tajmahal Road"];
    const P = allProductsFrom(this.get("products", {})).filter(x => x.p);
    const st = ["delivered", "delivered", "delivered", "shipped", "processing", "pending", "pending", "cancelled"]; const out = [];
    for (let i = 0; i < 46; i++) {
      const t = Math.floor(Date.now() / 1000) - Math.floor(Math.random() * 13 * 86400) - 600; const n = 1 + Math.floor(Math.random() * 3); const items = [];
      for (let k = 0; k < n; k++) { const x = P[Math.floor(Math.random() * P.length)]; if (!x) continue; items.push({ id: x.id, n: x.n, b: x.b, q: 1 + Math.floor(Math.random() * 2), p: x.p, i: x.i || "" }) }
      const sub = items.reduce((a, b) => a + b.q * b.p, 0), area = areas[i % areas.length], out_ = /Chattogram|Sylhet/.test(area);
      const s = i < 3 ? "pending" : st[Math.floor(Math.random() * st.length)];
      out.push({ no: "LL-" + Math.random().toString(16).slice(2, 8).toUpperCase(), t, name: names[i % names.length], phone: "017" + String(11223344 + (i % names.length) * 1234567), address: area, area: out_ ? "out" : "in", note: "", pay: ["cod", "cod", "bkash"][i % 3], items, sub, ship: out_ ? 130 : 70, total: sub + (out_ ? 130 : 70), status: s, src: "website" });
    }
    return out.sort((a, b) => b.t - a.t);
  },
  async call(a, b, q, form) {
    const p = new URLSearchParams(q.replace(/^&/, ""));
    await new Promise(r => setTimeout(r, 120));
    if (a === "state") return { setup: false, me: { u: "admin", name: "Demo Admin", role: "super" }, csrf: "demo" };
    if (a === "get") return { data: this.get(p.get("c"), null) };
    if (a === "put") { this.set(p.get("c"), b.data); return { ok: 1 } }
    if (a === "upload") { const f = form.get("photo"); if (f.size > 500000) return { error: "Demo: please use an image under 500 KB" }; const url = await new Promise(r => { const rd = new FileReader(); rd.onload = () => r(rd.result); rd.readAsDataURL(f) }); return { ok: 1, i: url } }
    if (a === "order_update") { const os = this.get("orders", []); const o = os.find(o => o.no === b.no); if (!o) return { error: "Not found" }; if (b.status && b.status !== o.status) { (o.hist = o.hist || []).push({ t: Date.now() / 1000, s: b.status, u: "admin" }); o.status = b.status } if ("admin_note" in b) o.admin_note = b.admin_note; if ("paid" in b) o.paid = b.paid ? 1 : 0; this.set("orders", os); return { ok: 1 } }
    if (a === "order_add") { const os = this.get("orders", []); const o = b.order; const sub = o.items.reduce((s, i) => s + i.q * i.p, 0); os.unshift({ ...o, no: "LL-" + Math.random().toString(16).slice(2, 8).toUpperCase(), t: Date.now() / 1000, sub, total: sub + (+o.ship || 0), status: "pending" }); this.set("orders", os); return { ok: 1 } }
    if (a === "order_del") { this.set("orders", this.get("orders", []).filter(o => o.no !== b.no)); return { ok: 1 } }
    if (a === "courier_send") { const os = this.get("orders", []); const o = os.find(o => o.no === b.no); o.courier = { by: "steadfast", cid: String(Date.now()).slice(-8), code: "SF" + Math.random().toString(36).slice(2, 9).toUpperCase(), st: "in_review", t: Date.now() / 1000 }; o.status = "shipped"; this.set("orders", os); return { ok: 1, courier: o.courier } }
    if (a === "courier_status") return { ok: 1, status: "in_review" };
    if (a === "courier_balance") return { ok: 1, balance: 2450 };
    if (a === "stats") { const v = this.get("visits", {}); return { days: v, live: 3 + Math.floor(Math.random() * 9), capi: { events: 0, ok: 0 }, audit: [] } }
    if (a === "secrets_get") { const s = this.get("secrets", {}); const o = {}; for (const k of ["capi_token", "capi_test", "sf_key", "sf_secret", "sf_base", "sms_url", "sms_admin", "sms_on_order", "sms_on_status", "gemini_key", "ssl_on", "ssl_store", "ssl_pass", "ssl_live"]) o[k] = ["capi_token", "sf_secret", "gemini_key", "sms_url", "ssl_pass"].includes(k) ? (s[k] ? "__set__" : "") : (s[k] ?? ""); return { data: o } }
    if (a === "secrets_put") { const s = this.get("secrets", {}); for (const k in b.data) { const v = b.data[k]; if (v === "__set__" || (v === "" && ["capi_token", "sf_secret", "gemini_key", "sms_url"].includes(k))) continue; s[k] = v } this.set("secrets", s); return { ok: 1 } }
    if (a === "sms_test") return { ok: true, msg: "Demo: SMS is not really sent." };
    if (a === "users") return { data: this.get("users", []) };
    if (a === "user_save") { const us = this.get("users", []); let u = us.find(x => x.u === b.u); if (!u) { u = { u: b.u }; us.push(u) } Object.assign(u, { name: b.name, role: b.role, on: b.on ? 1 : 0 }); this.set("users", us); return { ok: 1 } }
    if (a === "user_del") { this.set("users", this.get("users", []).filter(x => x.u !== b.u)); return { ok: 1 } }
    if (a === "pass") return { ok: 1 };
    if (a === "pull") return { ok: 1, new: 0, have: 0, fail: 0 };
    if (a === "drafts") return { data: [] };
    if (a === "draft_set") return { ok: 1 };
    if (a === "ai") return { error: "nokey" };
    if (a === "logout") { localStorage.removeItem(Mock.key("orders")); return { ok: 1 } }
    return { error: "Not available in demo" };
  }
};
function allProductsFrom(P) { const o = []; for (const k in P) (P[k] || []).forEach((x, j) => o.push({ ...x, id: x.id || k + j })); return o }

/* ---------- auth & boot ---------- */
async function boot() {
  $("#yr").textContent = new Date().getFullYear();
  let s = null;
  try { const r = await fetch("api.php?a=state", { cache: "no-store", credentials: "same-origin" }); if (r.ok && (r.headers.get("content-type") || "").includes("json")) s = await r.json() } catch (e) { }
  if (!s) { DEMO = true; document.body.classList.add("is-demo"); await Mock.seed(); s = await Mock.call("state", null, "") }
  if (s.me) { ME = s.me; CSRF = s.csrf; return start() }
  $("#login").hidden = false;
  if (s.setup) { $("#loginHint").textContent = "First time: set the admin password (8+ characters)."; $("#loginForm button.btn").textContent = "Save password & sign in" }
  $("#loginForm").onsubmit = async e => {
    e.preventDefault(); const f = new FormData(e.target); $("#loginErr").textContent = "";
    const j = await api("login", { user: "", pass: f.get("pass"), name: "Admin" });
    if (j.error) return $("#loginErr").textContent = j.error;
    ME = j.me; CSRF = j.csrf; $("#login").hidden = true; start();
  };
}
async function logout() { await api("logout", {}); location.hash = ""; location.reload() }
function can(p) { if (!ME) return false; if (ME.role === "super") return true; const R = { manager: ["dashboard", "products", "inventory", "categories", "collections", "orders", "courier", "customers", "reviews", "banners", "cms", "reports", "settings"], staff: ["dashboard", "products", "inventory", "orders", "courier", "customers"] }; return (R[ME.role] || []).includes(p) }

/* ---------- navigation ---------- */
const NAV = [
  ["dashboard", "Dashboard", "dash", "dashboard", "ড্যাশবোর্ড"], ["orders", "Orders", "cart", "orders", "অর্ডার"], ["incomplete", "Incomplete orders", "phone", "orders", "অসম্পূর্ণ অর্ডার"], ["products", "Products", "box", "products", "প্রোডাক্ট"], ["inventory", "Stock", "stock", "inventory", "স্টক"],
  ["categories", "Categories", "layers", "categories", "ক্যাটাগরি"], ["collections", "Collections", "book", "collections", "কালেকশন"], ["banners", "Banners", "image", "banners", "ব্যানার"], ["coupons", "Coupons", "tag", "banners", "কুপন"], ["cms", "Homepage", "cms", "cms", "হোমপেজ"],
  ["courier", "Courier", "truck", "courier", "কুরিয়ার"], ["customers", "Customers", "users", "customers", "কাস্টমার"], ["sellers", "Sellers", "store", "customers", "সেলার আবেদন"], ["reviews", "Reviews", "star", "reviews", "রিভিউ"], ["reports", "Reports", "chart", "reports", "রিপোর্ট"], ["backup", "Backup", "bk", "backup", "ব্যাকআপ"], ["lock", "Site lock", "lock", "lock", "সাইট লক"]
];
const SETTINGS = [["store", "Shop info", "store", "দোকানের তথ্য"], ["delivery", "Delivery charge", "truck", "ডেলিভারি চার্জ"], ["payment", "Payment (Card, bKash, COD)", "pay", "পেমেন্ট"], ["courier", "Courier (Steadfast + Pathao)", "box", "কুরিয়ার (স্টেডফাস্ট + পাঠাও)"], ["sms", "SMS alerts", "sms", "এসএমএস"], ["pixel", "Facebook Pixel", "target", "ফেসবুক পিক্সেল"], ["seo", "Google SEO", "globe", "গুগল এসইও"], ["security", "Password", "lock", "পাসওয়ার্ড"]];
const NL = (en, bn) => `<span class="nt notr">${en}<small>${bn}</small></span>`;
function drawNav() {
  const pend = (DB.orders || []).filter(o => o.status === "pending").length;
  const route = location.hash.slice(1) || "dashboard";
  let h = NAV.filter(n => can(n[3])).map(n => `<a class="nv${route.split("/")[0] === n[0] || (n[0] === "products" && route.startsWith("product")) ? " on" : ""}" href="#${n[0]}">${ic(n[2])}${NL(n[1], n[4])}${n[0] === "orders" && pend ? `<span class="bd">${pend}</span>` : ""}</a>`).join("");
  if (can("settings") || true) {
    const open = route.startsWith("settings");
    h += `<div class="grp${open ? " open" : ""}"><button class="nv${open ? " on" : ""}" onclick="this.parentNode.classList.toggle('open');this.parentNode.classList.toggle('tap')">${ic("gear")}${NL("Settings", "সেটিংস")}<span class="chev">${ic("down", "width:15px;height:15px")}</span></button><div class="sub">${SETTINGS.filter(s => s[0] === "security" || can("settings")).map(s => `<a class="nv${route === "settings/" + s[0] ? " on" : ""}" href="#settings/${s[0]}">${ic(s[2], "width:16px;height:16px")}${NL(s[1], s[3])}</a>`).join("")}</div></div>`;
  }
  h += `<a class="nv store" href="../" target="_blank">${ic("ext")}${NL("View shop", "দোকান দেখুন")}</a>`;
  $("#nav").innerHTML = h;
  $$("#tabbar a[data-r]").forEach(t => t.classList.toggle("on", route.split("/")[0] === t.dataset.r));
  const tb = $("#tbN"); if (tb) { tb.hidden = !pend; tb.textContent = pend }
  if (!can("orders")) { const o = $('#tabbar a[data-r="orders"]'); if (o) o.hidden = true }
}
async function start() {
  $("#app").hidden = false; $("#meName").textContent = ME.name || ME.u; $("#meRole").textContent = ROLE_NAME[ME.role] || ME.role;
  await Promise.all(["products", "categories", "site"].map(c => load(c)));
  if (can("orders")) await load("orders");
  window.onhashchange = route; route(); bell();
}
async function route() {
  document.body.classList.remove("nav-open"); $("#bellPop").hidden = true;
  const [p, a, b] = (location.hash.slice(1) || "dashboard").split("/");
  drawNav(); window.scrollTo(0, 0); if (typeof stPaint === "function") stPaint();
  const V = document.createElement("div"); V.className = "vw"; $("#view").replaceChildren(V); V.innerHTML = '<div class="empty">Loading…</div>';
  const map = { dashboard: Dash, products: Products, product: ProductEdit, categories: Categories, collections: Collections, inventory: Inventory, orders: Orders, incomplete: Incomplete, courier: Courier, customers: Customers, reviews: Reviews, banners: Banners, coupons: Coupons, sellers: Sellers, cms: CMS, reports: Reports, admins: Admins, settings: Settings, backup: Backup, lock: SiteLock };
  const fn = map[p] || Dash; try { await fn(V, a, b) } catch (e) { console.error(e); V.innerHTML = `<div class="card card-b">Something went wrong: ${esc(e.message)}</div>` }
}
function title(t) { $("#pageTitle").textContent = t; document.title = t + " · Loom & Lustre Admin" }
function head(t, sub, right = "", crumb = "") { return `${crumb ? `<div class="crumb">${crumb}</div>` : ""}<div class="ph"><div><h2>${t}</h2>${sub ? `<p>${sub}</p>` : ""}</div><div class="filters">${right}</div></div>` }
function modal(html, wide) { $("#modalBox").className = "modal-box" + (wide ? " wide" : ""); $("#modalBox").innerHTML = html; $("#modal").hidden = false }
function closeModal() { $("#modal").hidden = true }
function sw(name, on, extra = "") { return `<label class="sw"><input type="checkbox" name="${name}" ${on ? "checked" : ""} ${extra}><span></span></label>` }

/* ---------- notifications ---------- */
function bell() {
  const pend = (DB.orders || []).filter(o => o.status === "pending"), low = allProducts().filter(x => x.st !== undefined && x.st !== "" && x.st < 10);
  const n = pend.length + (low.length ? 1 : 0); $("#bellN").hidden = !n; $("#bellN").textContent = n;
  $("#bellPop").innerHTML = (pend.slice(0, 8).map(o => `<a href="#orders/${o.no}">${ic("cart", "color:#b8304b")}<span><b>New order ${esc(o.no)}</b><small>${esc(o.name)} · ${tk(o.total)} · ${dt(o.t)}</small></span></a>`).join("") + (low.length ? `<a href="#inventory/low">${ic("alert", "color:#e23b3b")}<span><b>${low.length} products low in stock</b><small>Less than 10 left</small></span></a>` : "")) || '<div class="empty" style="padding:20px">No new notifications</div>';
}
function toggleBell() { $("#bellPop").hidden = !$("#bellPop").hidden }

/* ---------- dashboard ---------- */
function statusPill(s) { return `<span class="pill st-${s}">${STATUS[s] || s}</span>` }
function quick(k) {
  if (k === "neworder") return newOrder();
  if (k === "pending") { try { sessionStorage.setItem("of", "pending") } catch (e) { } location.hash = "orders"; return }
  if (k === "store") return window.open("../", "_blank");
  location.hash = k;
}
async function Dash(V) {
  title("Dashboard Overview");
  const O = DB.orders || [], P = allProducts(), now = Date.now() / 1000, today = day(now);
  const valid = O.filter(o => !["cancelled", "returned"].includes(o.status));
  const sales = valid.reduce((a, o) => a + o.total, 0), todaySales = valid.filter(o => day(o.t) === today).reduce((a, o) => a + o.total, 0);
  const cnt = s => O.filter(o => o.status === s).length, todayOrders = O.filter(o => day(o.t) === today).length;
  const custs = new Set(O.map(o => o.phone)).size, inStock = P.filter(x => !x.off && (x.st === undefined || x.st === "" || x.st > 0)).length, low = P.filter(x => x.st !== undefined && x.st !== "" && x.st < 10).length;
  const repeat = Object.values(O.reduce((m, o) => (m[o.phone] = (m[o.phone] || 0) + 1, m), {})).filter(n => n > 1).length;
  let st = { days: {}, live: 0 }; if (can("dashboard")) st = await api("stats"); let su = []; if (can("settings")) { try { su = (await api("setup_status")).data || [] } catch (e) { } }
  const todayVis = typeof st.days?.[today] === "number" ? st.days[today] : 0;
  const days = [...Array(7)].map((_, i) => { const d = new Date(Date.now() - (6 - i) * 864e5); return d.toISOString().slice(0, 10) });
  const series = days.map(d => valid.filter(o => day(o.t) === d).reduce((a, o) => a + o.total, 0));
  const last = O[0];
  const hr = new Date().getHours(), greet = hr < 12 ? "Good morning" : hr < 17 ? "Good afternoon" : hr < 21 ? "Good evening" : "Good night";
  const qa = [["product/new", "plus", "New product", "#b8304b", can("products")], ["neworder", "cart", "Manual order", "#7c3aed", can("orders")], ["pending", "clock", "Pending orders", "#f59e0b", can("orders"), cnt("pending")], ["inventory", "stock", "Update stock", "#16a34a", can("inventory"), low || ""], ["banners", "image", "Banners & offers", "#2563eb", can("banners")], ["store", "ext", "View shop", "#c2185b", true]].filter(x => x[4]);
  V.innerHTML = `
  <div class="hello"><div><h2><span>${greet}</span>, ${esc(ME.name || ME.u || "")} 👋</h2><p><span>Today</span>: <b>${todayOrders}</b> <span class="tl">new orders</span> · <b>${tk(todaySales)}</b> <span class="tl">sales</span> · <b>${cnt("pending")}</b> <span class="tl">waiting</span></p></div></div>
  ${setupCard(su)}
  <div class="qa">${qa.map(x => `<button class="qa-b" onclick="quick('${x[0]}')" style="--c:${x[3]}"><i>${ic(x[1])}</i><span>${x[2]}</span>${x[5] ? `<em>${x[5]}</em>` : ""}</button>`).join("")}</div>
  <div class="card card-b" style="margin-bottom:16px"><div class="vis">
   <div style="background:#eef5ff"><div><b style="color:#2563eb">${todayVis.toLocaleString()}</b><small style="color:#2563eb">Unique visitors today</small></div>${ic("users", "color:#2563eb;width:26px;height:26px")}</div>
   <div style="background:#eafaf0"><div><b style="color:#16a34a">${st.live || 0}</b><small style="color:#16a34a">Browsing right now</small></div>${ic("eye", "color:#16a34a;width:26px;height:26px")}</div>
   <div style="background:#f6efff"><div><b style="color:#7c3aed">${repeat}</b><small style="color:#7c3aed">Repeat buyers</small></div>${ic("star", "color:#7c3aed;width:26px;height:26px")}</div></div>
   <div class="feed"><b style="color:#5b21b6">● SHOP ACTIVITY</b><span class="lv">LIVE</span><span>${last ? `Latest order <b>${esc(last.no)}</b> from ${esc(last.name)} (${tk(last.total)}) · ${dt(last.t)}` : "No orders yet. Orders placed on the website appear here."}</span></div></div>
  <div class="grid g4" style="margin-bottom:16px">
   ${statCard("coins", "#fff1e8", "#b8304b", tk(sales), "Total sales", `Today: <b>${tk(todaySales)}</b>`, "#16a34a")}
   ${statCard("bag", "#e9f0ff", "#2563eb", O.length, "Total orders", `Today: <b>${todayOrders}</b>`, "#b8304b")}
   ${statCard("clock", "#fff6e0", "#f59e0b", cnt("pending"), "Pending orders", `Processing: <b>${cnt("processing")}</b>`, "#7c3aed")}
   ${statCard("check", "#e8f8ee", "#16a34a", cnt("delivered"), "Delivered", `Cancelled: <b>${cnt("cancelled")}</b>`, "#e23b3b")}
  </div>
  <div class="grid g4" style="margin-bottom:16px">
   <a class="card mini" href="#products" style="text-decoration:none;color:inherit"><div><small>Total products</small><b>${P.length}</b></div>${ic("paw", "color:#b8304b;width:24px;height:24px")}</a>
   <a class="card mini" href="#inventory" style="text-decoration:none;color:inherit"><div><small>Active in stock</small><b style="color:#16a34a">${inStock}</b></div>${ic("check", "color:#16a34a;width:24px;height:24px")}</a>
   <a class="card mini" href="#inventory/low" style="text-decoration:none;color:inherit"><div><small>Low stock alert (&lt; 10)</small><b>${low}</b></div>${ic("alert", "color:#e23b3b;width:24px;height:24px")}</a>
   <a class="card mini" href="#customers" style="text-decoration:none;color:inherit"><div><small>Customers</small><b>${custs}</b></div>${ic("users", "color:#2563eb;width:24px;height:24px")}</a>
  </div>
  <div class="grid g21" style="margin-bottom:16px">
   <div class="card"><div class="card-h"><div><h3>Daily sales trend (last 7 days)</h3><p>From orders placed, in Taka</p></div><b style="color:var(--ac)">Total: ${tk(series.reduce((a, b) => a + b, 0))}</b></div><div class="card-b">${lineChart(days, series)}</div></div>
   <div class="card"><div class="card-h"><div><h3>Order status ratio</h3><p>All orders by status</p></div></div><div class="card-b">${donut(Object.keys(STATUS).map(s => [STATUS[s], cnt(s), STC[s]]))}</div></div>
  </div>
  <div class="card"><div class="card-h"><div><h3>Recent customer orders</h3><p>View an order, change status or print the invoice</p></div><a class="b" href="#orders" style="color:var(--ac);text-decoration:none">All orders (${O.length}) →</a></div>${orderTable(O.slice(0, 8))}</div>`;
}
function statCard(icn, bg, col, v, l, sub, subc) { return `<div class="card stat"><div class="ico" style="background:${bg};color:${col}">${ic(icn)}</div><div><b>${v}</b><small>${l}</small><em style="color:${subc}">${sub}</em></div></div>` }
function lineChart(labels, vals) {
  const W = 760, H = 280, L = 56, B = 30, T = 14, max = Math.max(1000, ...vals) * 1.15, n = vals.length;
  const x = i => L + i * (W - L - 16) / (n - 1), y = v => T + (H - T - B) * (1 - v / max);
  const pts = vals.map((v, i) => [x(i), y(v)]);
  const path = pts.map((p, i) => { if (!i) return `M${p[0]},${p[1]}`; const q = pts[i - 1], cx = (q[0] + p[0]) / 2; return `C${cx},${q[1]} ${cx},${p[1]} ${p[0]},${p[1]}` }).join(" ");
  let g = ""; for (let i = 0; i <= 5; i++) { const v = max / 5 * i, yy = y(v); g += `<line x1="${L}" x2="${W - 10}" y1="${yy}" y2="${yy}" stroke="#eee"/><text x="${L - 8}" y="${yy + 4}" text-anchor="end" font-size="11" fill="#888">৳${Math.round(v).toLocaleString("en-IN")}</text>` }
  const lab = labels.map((d, i) => `<text x="${x(i)}" y="${H - 8}" text-anchor="middle" font-size="11" fill="#777">${new Date(d).toLocaleDateString("en-GB", { weekday: "short", day: "numeric", month: "short" })}</text>`).join("");
  return `<svg viewBox="0 0 ${W} ${H}" style="width:100%;height:auto;stroke:none;fill:none">${g}<path d="${path} L${x(n - 1)},${H - B} L${L},${H - B}Z" fill="rgba(184,48,75,.12)"/><path d="${path}" stroke="#b8304b" stroke-width="3" fill="none"/>${pts.map((p, i) => `<circle cx="${p[0]}" cy="${p[1]}" r="5" fill="#b8304b"><title>${labels[i]}: ৳${vals[i]}</title></circle>`).join("")}${lab}</svg>`;
}
function donut(parts) {
  const tot = parts.reduce((a, p) => a + p[1], 0) || 1; let a0 = -Math.PI / 2, s = "";
  const R = 90, r = 58, C = 110;
  parts.forEach(([l, v, c]) => { if (!v) return; const a1 = a0 + v / tot * Math.PI * 2 - 0.0001, big = a1 - a0 > Math.PI ? 1 : 0, p = (a, rr) => [C + rr * Math.cos(a), C + rr * Math.sin(a)];
    const [x1, y1] = p(a0, R), [x2, y2] = p(a1, R), [x3, y3] = p(a1, r), [x4, y4] = p(a0, r);
    s += `<path d="M${x1},${y1} A${R},${R} 0 ${big} 1 ${x2},${y2} L${x3},${y3} A${r},${r} 0 ${big} 0 ${x4},${y4}Z" fill="${c}"><title>${l}: ${v}</title></path>`; a0 = a1 + 0.0001 });
  return `<svg viewBox="0 0 220 220" style="width:100%;max-width:260px;height:auto;display:block;margin:0 auto;stroke:none">${s}<text x="110" y="106" text-anchor="middle" font-size="26" font-weight="700" fill="#1d1824">${tot === 1 && !parts.some(p => p[1]) ? 0 : tot}</text><text x="110" y="128" text-anchor="middle" font-size="12" fill="#888">orders</text></svg><div class="legend">${parts.map(p => `<span><i style="background:${p[2]}"></i>${p[0]} (${p[1]})</span>`).join("")}</div>`;
}

/* ---------- orders ---------- */
function orderTable(list, opts = {}) {
  if (!list.length) return '<div class="empty">No orders here yet.</div>';
  const all = DB.orders || [], hist = {};
  all.forEach(o => { const h = hist[o.phone] = hist[o.phone] || { n: 0, ok: 0, bad: 0 }; h.n++; if (o.status === "delivered") h.ok++; if (o.status === "cancelled" || o.status === "returned") h.bad++; });
  const d2 = t => { const d = new Date(typeof t === "number" ? t * 1000 : String(t).replace(" ", "T")); return isNaN(d) ? [esc(t), ""] : [d.toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" }), d.toLocaleTimeString("en-US", { hour: "2-digit", minute: "2-digit" })] };
  const payL = o => o.pay === "cod" ? "COD" : o.pay === "online" ? "Online" : (o.pay || "").replace(/^./, c => c.toUpperCase());
  const leg = list.some(o => o.status === "pending" || o.status === "processing") ? `<div class="oleg"><span><i style="background:#f0b400"></i>Pending · কাজ বাকি</span><span><i style="background:#f7d154"></i>Processing · চলছে, এখনো পাঠানো হয়নি</span><span>Change the status and the yellow goes away · স্ট্যাটাস বদলালে হলুদ চলে যাবে</span></div>` : "";
  return `${leg}<div class="olx">${list.map(o => { const h = hist[o.phone] || { n: 1, ok: 0, bad: 0 }, fin = h.ok + h.bad, pc = fin ? Math.round(h.ok / fin * 100) : null, [dd, tt] = d2(o.t), it = (o.items || [])[0] || {}, more = (o.items || []).length - 1;
    return `<div class="olr os-${esc(o.status)}">
   ${opts.sel ? `<label class="olr-c"><input type="checkbox" class="osel" value="${esc(o.no)}"></label>` : ""}
   <div class="olr-no"><a href="#orders/${esc(o.no)}" onclick="viewOrder('${esc(o.no)}');return false">${esc(o.no)}</a>${o.src && o.src !== "website" ? `<span class="tag">${esc(o.src)}</span>` : ""}</div>
   <div class="olr-im" onclick="viewOrder('${esc(o.no)}')">${it.i ? `<img src="${esc(imgSrc(it.i))}" alt="" loading="lazy" onerror="this.style.visibility='hidden'">` : ""}${more > 0 ? `<b>+${more}</b>` : ""}</div>
   <div class="olr-cu"><b>${esc(o.name)}</b><span class="olr-ad">${ic("pin", "width:13px;height:13px")} ${esc(o.address)}</span><span class="olr-it">${esc(it.n || "")}${it.v ? " · " + esc(it.v) : ""}${it.q > 1 ? " × " + it.q : ""}</span></div>
   <div class="olr-ph"><b>${esc(o.phone)}</b><span><a class="olr-wa" target="_blank" rel="noopener" href="https://wa.me/88${esc(o.phone)}">${ic("wa", "width:14px;height:14px")} Chat</a><a class="olr-call" href="tel:${esc(o.phone)}">${ic("phone", "width:13px;height:13px")} Call</a></span><em class="olr-sr ${pc === null ? "nw" : pc >= 80 ? "ok" : pc >= 50 ? "md" : "bd"}" title="Delivered ${h.ok} of ${fin} finished orders from this number">${pc === null ? (h.n > 1 ? h.n + " orders" : "New customer") : pc + "% delivered"}</em></div>
   <div class="olr-am"><b>${tk(o.total)}</b><span class="olr-pay ${o.pay === "cod" ? "cod" : "mb"}">${esc(payL(o))}${o.trx ? " · " + esc(o.trx) : ""}</span><select onchange="quickOrder('${esc(o.no)}',{paid:this.value==='1'},this)"><option value="0" ${o.paid ? "" : "selected"}>${o.pay === "cod" ? "Due (COD)" : "Not received"}</option><option value="1" ${o.paid ? "selected" : ""}>Paid</option></select></div>
   <div class="olr-dt">${ic("calendar", "width:13px;height:13px")} ${dd}<span>${ic("clock", "width:13px;height:13px")} ${tt}</span></div>
   <div class="olr-st">${statusPill(o.status)}${o.courier ? `<span class="tag v">${esc(o.courier.code || "Courier")}</span>` : ""}<select onchange="quickOrder('${esc(o.no)}',{status:this.value},this)">${Object.keys(STATUS).map(s => `<option value="${s}" ${s === o.status ? "selected" : ""}>${STATUS[s]}</option>`).join("")}</select></div>
   <div class="olr-ac"><button title="View" onclick="viewOrder('${esc(o.no)}')">${ic("eye")}</button>${can("courier") && !o.courier && !["cancelled", "delivered", "returned"].includes(o.status) ? `<button class="g" title="Send to courier" onclick="sendCourier('${esc(o.no)}',this)">${ic("truck")}</button>` : `<button class="g off" title="${o.courier ? "Already sent to courier" : "Courier not needed"}" disabled>${ic("truck")}</button>`}<button title="Print invoice" onclick="invoice('${esc(o.no)}')">${ic("print")}</button></div>
  </div>` }).join("")}</div>`;
}
async function quickOrder(no, ch, el) {
  if (el) el.disabled = true; const j = await api("order_update", { no, ...ch }); if (el) el.disabled = false;
  if (j.error) return toast(j.error); toast("Order updated ✓"); await load("orders", true); bell(); route();
}
async function Orders(V, no) {
  title("Orders"); const O = await load("orders", true); let f = sessionStorage.getItem("of") || "all", q = "";
  const draw = () => {
    const L = O.filter(o => (f === "all" || o.status === f) && (!q || (o.no + o.name + o.phone + o.address).toLowerCase().includes(q)));
    $("#ol").innerHTML = orderTable(L); $$("#otabs button").forEach(b => b.classList.toggle("on", b.dataset.s === f));
  };
  V.innerHTML = head("All orders", "Orders from the website and manual orders (phone / Facebook)", `<input id="oq" placeholder="Search order, name, phone">${can("reports") ? `<a class="btn w s" href="${DEMO ? "#" : "api.php?a=export"}" ${DEMO ? "onclick=\"toast('Demo: CSV export works on the real site');return false\"" : ""}>Export CSV</a>` : ""}<button class="btn" onclick="newOrder()">${ic("plus")} Add manual order</button>`) +
    `<div class="tabs" id="otabs" style="margin-bottom:14px"><button data-s="all">All<small>${O.length}</small></button>${Object.keys(STATUS).map(s => `<button data-s="${s}">${STATUS[s]}<small>${O.filter(o => o.status === s).length}</small></button>`).join("")}</div><div class="card" id="ol"></div>`;
  $$("#otabs button").forEach(b => b.onclick = () => { f = b.dataset.s; sessionStorage.setItem("of", f); draw() });
  $("#oq").oninput = e => { q = e.target.value.toLowerCase().trim(); draw() }; draw();
  if (no) viewOrder(no);
}
function viewOrder(no) {
  const o = (DB.orders || []).find(o => o.no === no); if (!o) return toast("Order not found");
  const site = DB.site || {};
  modal(`<div class="mh"><h3>Order ${esc(o.no)} ${statusPill(o.status)}</h3><button class="ic" onclick="closeModal()">✕</button></div><div class="mb">
   <div class="grid g2" style="gap:18px"><div class="kv"><span>Customer</span><b>${esc(o.name)}</b><span>Phone</span><span style="color:var(--ink)">${esc(o.phone)} · <a href="tel:${esc(o.phone)}">Call</a> · <a target="_blank" rel="noopener" href="https://wa.me/88${esc(o.phone)}">WhatsApp</a></span><span>Address</span><span style="color:var(--ink)">${esc(o.address)} (${o.area === "out" ? "Outside Dhaka" : "Inside Dhaka"})</span><span>Note</span><span style="color:var(--ink)">${esc(o.note || "—")}</span></div>
   <div class="kv"><span>Date</span><span style="color:var(--ink)">${dt(o.t)}</span><span>Payment</span><span style="color:var(--ink)">${o.pay === "cod" ? "Cash on delivery" : esc(o.pay)}${o.trx ? " · TrxID " + esc(o.trx) : ""}</span><span>Source</span><span style="color:var(--ink)">${esc(o.src || "website")}</span>${o.courier ? `<span>Courier</span><span style="color:var(--ink)">${esc(cName(o.courier.by))} · ${esc(o.courier.code)}${o.courier.st ? " · " + esc(o.courier.st) : ""}</span>` : ""}</div></div>
   <table class="tbl" style="margin:16px 0;border:1px solid var(--line);border-radius:12px"><thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead><tbody>${o.items.map(i => `<tr><td>${esc(i.n)}${i.v ? ` <span class="tag">${esc(i.v)}</span>` : ""}</td><td>${i.q}</td><td>${tk(i.p)}</td><td>${tk(i.q * i.p)}</td></tr>`).join("")}
   <tr><td colspan="3" style="text-align:right">Subtotal</td><td>${tk(o.sub)}</td></tr><tr><td colspan="3" style="text-align:right">Delivery</td><td>${tk(o.ship)}</td></tr><tr><td colspan="3" style="text-align:right"><b>Total</b></td><td><b>${tk(o.total)}</b></td></tr></tbody></table>
   <div class="row r3"><div class="fld"><label>Order status</label><select id="ost">${Object.keys(STATUS).map(s => `<option value="${s}" ${s === o.status ? "selected" : ""}>${STATUS[s]}</option>`).join("")}</select></div>
   <div class="fld"><label>Payment received</label><div style="padding-top:6px">${sw("paid", o.paid, 'id="opaid"')}</div></div><div class="fld"><label>Internal note</label><input id="onote" value="${esc(o.admin_note || "")}" placeholder="Only admins see this"></div></div>
   ${(o.hist || []).length ? `<p class="mu sm" style="margin:12px 0 0">History: ${o.hist.map(h => `${STATUS[h.s]} by ${esc(h.u)} (${dt(h.t)})`).join(" → ")}</p>` : ""}
  </div><div class="mf">${can("settings") ? `<button class="btn rd" onclick="delOrder('${esc(o.no)}')">${ic("trash")} Delete</button>` : ""}<span style="flex:1"></span>
   ${can("courier") && !o.courier && !["cancelled", "delivered"].includes(o.status) ? `<button class="btn w" onclick="sendCourier('${esc(o.no)}',this)">${ic("truck")} Send to Steadfast</button><button class="btn w" onclick="sendCourier('${esc(o.no)}',this,'pathao')">${ic("truck")} Send to Pathao</button><button class="btn w" onclick="manualTrk('${esc(o.no)}')">${ic("edit")} Add tracking by hand</button>` : ""}
   <button class="btn w" onclick="editOrder('${esc(o.no)}')">${ic("edit")} Edit order · এডিট</button><button class="btn w" onclick="invoice('${esc(o.no)}')">${ic("print")} Invoice</button><button class="btn" onclick="saveOrder('${esc(o.no)}')">Save changes</button></div>`, true);
}
/* v2.0.21: edit an order: name, phone, district, thana, full address, delivery area/charge, item quantities */
const BD_DISTRICTS = ["Bagerhat","Bandarban","Barguna","Barishal","Bhola","Bogura","Brahmanbaria","Chandpur","Chapainawabganj","Chattogram","Chuadanga","Cox's Bazar","Cumilla","Dhaka","Dinajpur","Faridpur","Feni","Gaibandha","Gazipur","Gopalganj","Habiganj","Jamalpur","Jashore","Jhalokathi","Jhenaidah","Joypurhat","Khagrachhari","Khulna","Kishoreganj","Kurigram","Kushtia","Lakshmipur","Lalmonirhat","Madaripur","Magura","Manikganj","Meherpur","Moulvibazar","Munshiganj","Mymensingh","Naogaon","Narail","Narayanganj","Narsingdi","Natore","Netrokona","Nilphamari","Noakhali","Pabna","Panchagarh","Patuakhali","Pirojpur","Rajbari","Rajshahi","Rangamati","Rangpur","Satkhira","Shariatpur","Sherpur","Sirajganj","Sunamganj","Sylhet","Tangail","Thakurgaon"];
function oeLine(o) {
  if (o.addr) return o.addr;
  let a = String(o.address || "");
  [o.district, o.thana].forEach(x => { if (x && a.toLowerCase().endsWith(", " + x.toLowerCase())) a = a.slice(0, a.length - x.length - 2); });
  return a;
}
function editOrder(no) {
  const o = (DB.orders || []).find(o => o.no === no); if (!o) return toast("Order not found");
  const dl = (DB.site || {}).delivery || {}, dIn = +(dl.inside ?? dl.in ?? 0), dOut = +(dl.outside ?? dl.out ?? 0);
  modal(`<div class="mh"><h3>Edit order ${esc(o.no)} · অর্ডার এডিট</h3><button class="ic" onclick="closeModal()">✕</button></div><form class="mb form oedit" id="oef" onsubmit="return false">
   <div class="row r2"><div class="fld"><label>Customer name · নাম</label><input name="name" value="${esc(o.name)}" required></div><div class="fld"><label>Mobile · মোবাইল</label><input name="phone" value="${esc(o.phone)}" inputmode="tel" required></div></div>
   <div class="row r2"><div class="fld"><label>District · জেলা</label><input name="district" list="oeD" value="${esc(o.district || "")}" placeholder="e.g. Dhaka" autocomplete="off"><datalist id="oeD">${BD_DISTRICTS.map(d => `<option value="${esc(d)}">`).join("")}</datalist></div><div class="fld"><label>Thana / Upazila · থানা</label><input name="thana" value="${esc(o.thana || "")}" placeholder="e.g. Mirpur"></div></div>
   <div class="fld"><label>Full address · পুরো ঠিকানা (house, road, area)</label><textarea name="addr" rows="2" required>${esc(oeLine(o))}</textarea></div>
   <div class="row r2"><div class="fld"><label>Delivery area</label><select name="area" data-in="${dIn}" data-out="${dOut}" onchange="oeArea(this)"><option value="in" ${o.area !== "out" ? "selected" : ""}>Inside Dhaka</option><option value="out" ${o.area === "out" ? "selected" : ""}>Outside Dhaka</option></select></div><div class="fld"><label>Delivery charge (৳)</label><input name="delivery" type="number" min="0" value="${o.ship}"></div></div>
   <div class="fld"><label>Items · পরিমাণ (0 = remove)</label>${o.items.map((i, k) => `<div class="it-q"><span>${esc(i.n)}${i.v ? ` <span class="tag">${esc(i.v)}</span>` : ""}<small>${tk(i.p)} each</small></span><input type="number" min="0" max="50" data-q="${k}" value="${i.q}"></div>`).join("")}</div>
   <p class="mu sm" style="margin:0">Total is worked out again by itself. Stock is put back or taken out when you change a quantity. পরিমাণ বদলালে টোটাল আর স্টক নিজে ঠিক হবে।</p>
  </form><div class="mf"><button class="btn w" onclick="viewOrder('${esc(o.no)}')">Back</button><span style="flex:1"></span><button class="btn" onclick="saveEdit('${esc(o.no)}',this)">Save order · সেভ</button></div>`, true);
}
function oeArea(sel) { const v = +sel.dataset[sel.value === "out" ? "out" : "in"]; if (v > 0) sel.form.delivery.value = v }
async function saveEdit(no, b) {
  const F = new FormData($("#oef")), qty = $$("#oef [data-q]").map(x => +x.value || 0);
  b.disabled = true; const j = await api("order_edit", { no, name: F.get("name"), phone: F.get("phone"), district: F.get("district"), thana: F.get("thana"), addr: F.get("addr"), area: F.get("area"), delivery: +F.get("delivery") || 0, qty }); b.disabled = false;
  if (j.error) return toast(j.error); toast("Order saved ✓"); await load("orders", true); viewOrder(no); route();
}
async function saveOrder(no) {
  const j = await api("order_update", { no, status: $("#ost").value, admin_note: $("#onote").value, paid: $("#opaid").checked });
  if (j.error) return toast(j.error); toast("Order updated ✓"); closeModal(); await load("orders", true); bell(); route();
}
async function delOrder(no) { if (!confirm("Delete order " + no + "? This cannot be undone.")) return; const j = await api("order_del", { no }); if (j.error) return toast(j.error); closeModal(); await load("orders", true); route() }
function cName(b) { return { steadfast: "Steadfast", pathao: "Pathao", redx: "RedX", paperfly: "Paperfly", sundarban: "Sundarban" }[b] || "Courier" }
async function ptTest(b) { b.disabled = true; const j = await api("pathao_test", {}); b.disabled = false; toast(j.error || "Pathao connected ✓") }
function manualTrk(no) { modal(`<div class="mh"><h3>Add tracking · ট্র্যাকিং দিন</h3><button class="ic" onclick="closeModal()">✕</button></div><form class="mb form" id="mtf"><p class="mu sm" style="margin:0">Booked the parcel on the courier's own panel? Type the ID here. The customer will see it on the Track order page.</p><div class="fld"><label>Courier</label><select name="by"><option value="steadfast">Steadfast</option><option value="pathao">Pathao</option><option value="redx">RedX</option><option value="paperfly">Paperfly</option><option value="sundarban">Sundarban</option><option value="other">Other</option></select></div><div class="fld"><label>Tracking code / consignment ID</label><input name="code" required></div></form><div class="mf"><button class="btn w" onclick="closeModal()">Cancel</button><button class="btn" onclick="saveTrk('${esc(no)}')">Save</button></div>`) }
async function saveTrk(no) { const F = new FormData($("#mtf")); const j = await api("courier_manual", { no, by: F.get("by"), code: (F.get("code") || "").trim() }); if (j.error) return toast(j.error); toast("Tracking saved ✓"); closeModal(); await load("orders", true); route() }
async function sendCourier(no, b, by) { by = by || "steadfast"; if (b) b.disabled = true; const j = await api("courier_send", { no, by }); if (b) b.disabled = false; if (j.error) return toast(j.error); toast("Sent to " + cName(by) + " ✓ Tracking: " + (j.courier.tracking_code || j.courier.code || "")); closeModal(); await load("orders", true); route() }
function invoice(no) {
  const o = (DB.orders || []).find(o => o.no === no); if (!o) return; const s = (DB.site || {}).store || {};
  const w = window.open("", "_blank"); if (!w) return toast("Allow pop-ups to print the invoice");
  w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Invoice ${esc(o.no)}</title><style>body{font:14px/1.5 Arial,sans-serif;color:#222;max-width:760px;margin:30px auto;padding:0 20px}.h{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #9e1b34;padding-bottom:14px}.h img{width:64px}h1{margin:0;color:#9e1b34}table{width:100%;border-collapse:collapse;margin:18px 0}th,td{border-bottom:1px solid #ddd;padding:8px;text-align:left}th{background:#f7f0ee}.r{text-align:right}.t{font-size:18px;font-weight:700}.g{display:flex;justify-content:space-between;gap:20px;margin-top:16px}.foot{margin-top:30px;color:#777;font-size:12px;text-align:center}</style></head><body>
   <div class="h"><div style="display:flex;gap:12px;align-items:center"><img src="${location.origin + location.pathname.replace(/admin\/.*$/, "")}assets/img/logo.webp" alt="" style="width:110px"><div><h1>${esc(s.name || "Loom & Lustre")}</h1><div>${esc(s.tagline || "")}</div><div>${esc(s.phone || "")} ${s.email ? "· " + esc(s.email) : ""}</div><div>${esc(s.address || "")}</div></div></div><div class="r"><div class="t">INVOICE</div><div>${esc(o.no)}</div><div>${dt(o.t)}</div></div></div>
   <div class="g"><div><b>Bill to</b><br>${esc(o.name)}<br>${esc(o.phone)}<br>${esc(o.address)}</div><div class="r"><b>Payment</b><br>${o.pay === "cod" ? "Cash on delivery" : esc(o.pay)}${o.paid ? " (Paid)" : ""}<br><b>Status</b><br>${STATUS[o.status]}</div></div>
   <table><thead><tr><th>#</th><th>Product</th><th>Qty</th><th class="r">Price</th><th class="r">Total</th></tr></thead><tbody>${o.items.map((i, k) => `<tr><td>${k + 1}</td><td>${esc(i.n)}${i.v ? " (" + esc(i.v) + ")" : ""}</td><td>${i.q}</td><td class="r">${tk(i.p)}</td><td class="r">${tk(i.p * i.q)}</td></tr>`).join("")}</tbody></table>
   <table style="width:300px;margin-left:auto"><tr><td>Subtotal</td><td class="r">${tk(o.sub)}</td></tr><tr><td>Delivery</td><td class="r">${tk(o.ship)}</td></tr><tr><td class="t">Total</td><td class="r t">${tk(o.total)}</td></tr></table>
   <div class="foot">Thank you for shopping with ${esc(s.name || "Loom & Lustre")}! ${esc(s.tagline || "")}</div><script>onload=()=>setTimeout(()=>print(),300)<\/script></body></html>`);
  w.document.close();
}
function newOrder() {
  const P = allProducts().filter(x => x.p && !x.off); const d = (DB.site || {}).delivery || {};
  modal(`<div class="mh"><h3>Add manual order</h3><button class="ic" onclick="closeModal()">✕</button></div><form class="mb form" id="nof">
   <div class="row r2"><div class="fld"><label>Customer name *</label><input name="name" required></div><div class="fld"><label>Phone *</label><input name="phone" required placeholder="01XXXXXXXXX"></div></div>
   <div class="fld"><label>Address *</label><input name="address" required></div>
   <div class="row r3"><div class="fld"><label>Area</label><select name="area"><option value="in">Inside Dhaka</option><option value="out">Outside Dhaka</option></select></div><div class="fld"><label>Payment</label><select name="pay"><option value="cod">Cash on delivery</option><option value="bkash">bKash</option><option value="nagad">Nagad</option><option value="rocket">Rocket</option><option value="upay">Upay</option></select></div><div class="fld"><label>Order from</label><select name="src"><option>phone</option><option>facebook</option><option>whatsapp</option><option>shop</option></select></div></div>
   <div class="fld"><label>Products</label><div id="noi"></div><button type="button" class="btn w s" style="justify-self:start" onclick="noRow()">${ic("plus")} Add product</button></div>
   <div class="row r2"><div class="fld"><label>Delivery charge (৳)</label><input name="ship" type="number" value="${d.inside ?? 70}"></div><div class="fld"><label>Note</label><input name="note"></div></div>
  </form><div class="mf"><button class="btn w" onclick="closeModal()">Cancel</button><button class="btn" onclick="saveNewOrder()">Create order</button></div>`, true);
  window._noP = P; noRow();
  $("#nof [name=area]").onchange = e => $("#nof [name=ship]").value = e.target.value === "out" ? (d.outside ?? 130) : (d.inside ?? 70);
}
function noRow() { const r = document.createElement("div"); r.className = "row r31"; r.style.marginBottom = "8px"; r.innerHTML = `<select class="nop">${window._noP.map(x => `<option value="${esc(x.id)}">${esc(x.n)} — ${tk(x.p)}</option>`).join("")}</select><input class="noq" type="number" min="1" value="1">`; $("#noi").append(r) }
async function saveNewOrder() {
  const f = new FormData($("#nof")); const items = $$("#noi .row").map(r => { const x = window._noP.find(p => p.id === r.querySelector(".nop").value); return { id: x.id, n: x.n, p: x.p, q: +r.querySelector(".noq").value || 1 } });
  const j = await api("order_add", { order: { ...Object.fromEntries(f), items, ship: +f.get("ship") } }); if (j.error) return toast(j.error);
  toast("Order created ✓"); closeModal(); await load("orders", true); bell(); route();
}

/* ---------- courier hub ---------- */
async function Courier(V) {
  title("Courier Hub"); const O = await load("orders", true);
  const ready = O.filter(o => !o.courier && ["pending", "processing"].includes(o.status)), sent = O.filter(o => o.courier);
  V.innerHTML = head("Courier Hub (Steadfast + Pathao)", "Send orders to the courier in one click and follow their delivery status", `<button class="btn w" onclick="sfBal(this)">${ic("coins")} Check balance</button><a class="btn dk" href="#settings/courier">${ic("gear")} Courier settings</a>`) +
    `<div class="grid g3" style="margin-bottom:16px">${statCard("box", "#fff6e0", "#f59e0b", ready.length, "Ready to send", "Pending + processing", "#7c3aed")}${statCard("truck", "#e9f0ff", "#2563eb", sent.filter(o => o.status === "shipped").length, "On the way", "Sent to courier", "#2563eb")}${statCard("check", "#e8f8ee", "#16a34a", sent.filter(o => o.status === "delivered").length, "Delivered by courier", "", "#16a34a")}</div>
    <div class="card" style="margin-bottom:16px"><div class="card-h"><div><h3>Ready to send</h3><p>Tick orders and send them together</p></div><div class="filters"><button class="btn" onclick="bulkSend(this)">${ic("send")} Send to Steadfast</button><button class="btn w" onclick="bulkSend(this,'pathao')">${ic("send")} Send to Pathao</button></div></div>${orderTable(ready, { sel: 1 })}</div>
    <div class="card"><div class="card-h"><div><h3>Sent to courier</h3><p>Tracking codes and live status</p></div></div>${sent.length ? `<div class="tw"><table class="tbl"><thead><tr><th>Order</th><th>Customer</th><th>COD</th><th>Tracking</th><th>Courier status</th><th>Sent</th><th></th></tr></thead><tbody>${sent.map(o => `<tr><td class="on-no">${esc(o.no)}</td><td>${esc(o.name)}<br><span class="mu sm">${esc(o.phone)}</span></td><td>${tk(o.paid ? 0 : o.total)}</td><td><span class="tag v">${esc(cName(o.courier.by))} · ${esc(o.courier.code)}</span></td><td>${esc(o.courier.st)}</td><td class="mu sm">${dt(o.courier.t)}</td><td><button class="btn w s" onclick="sfStatus('${esc(o.no)}',this)">${ic("refresh")} Update</button></td></tr>`).join("")}</tbody></table></div>` : '<div class="empty">Nothing sent yet.</div>'}</div>`;
}
async function sfBal(b) { b.disabled = true; const j = await api("courier_balance", {}); b.disabled = false; toast(j.error || "Steadfast balance: " + tk(j.balance)) }
async function sfStatus(no, b) { b.disabled = true; const j = await api("courier_status", { no }); b.disabled = false; toast(j.error || "Status: " + j.status); await load("orders", true); route() }
async function bulkSend(b, by) { by = by || "steadfast"; const ids = $$(".osel:checked").map(x => x.value); if (!ids.length) return toast("Tick at least one order"); b.disabled = true; let ok = 0; for (const no of ids) { const j = await api("courier_send", { no, by }); if (j.error) toast(no + ": " + j.error); else ok++ } b.disabled = false; toast(ok + " orders sent ✓"); await load("orders", true); route() }

/* ---------- customers ---------- */
async function Customers(V) {
  title("Customers"); const O = await load("orders", true); const m = {};
  O.forEach(o => { const c = m[o.phone] = m[o.phone] || { name: o.name, phone: o.phone, address: o.address, area: o.area, n: 0, sum: 0, last: 0, first: o.t }; c.n++; if (!["cancelled", "returned"].includes(o.status)) c.sum += o.total; if (o.t > c.last) { c.last = o.t; c.name = o.name; c.address = o.address } c.first = Math.min(c.first, o.t) });
  const L = Object.values(m).sort((a, b) => b.sum - a.sum); let q = "";
  V.innerHTML = head("Customers", `${L.length} customers from your orders`, `<input id="cq" placeholder="Search name or phone">`) + `<div class="card" id="cl"></div>`;
  const draw = () => { const R = L.filter(c => !q || (c.name + c.phone).toLowerCase().includes(q)); $("#cl").innerHTML = R.length ? `<div class="tw"><table class="tbl"><thead><tr><th>Customer</th><th>Address</th><th>Orders</th><th>Total spent</th><th>Type</th><th>Last order</th><th></th></tr></thead><tbody>${R.map(c => `<tr><td><b>${esc(c.name)}</b><br><span class="mu sm">${esc(c.phone)}</span></td><td style="max-width:260px">${esc(c.address)}</td><td>${c.n}</td><td><b>${tk(c.sum)}</b></td><td>${c.n > 2 ? '<span class="tag o">Loyal</span>' : c.n > 1 ? '<span class="tag v">Repeat</span>' : '<span class="tag">New</span>'}</td><td class="mu sm">${dt(c.last)}</td><td><div class="acts"><a href="tel:${esc(c.phone)}" title="Call">${ic("phone")}</a><a href="https://wa.me/88${esc(c.phone)}" target="_blank" rel="noopener" title="WhatsApp">${ic("wa")}</a></div></td></tr>`).join("")}</tbody></table></div>` : '<div class="empty">No customers yet. They appear when orders come in.</div>' };
  $("#cq").oninput = e => { q = e.target.value.toLowerCase(); draw() }; draw();
}

/* ---------- reports ---------- */
async function Reports(V, range) {
  title("Reports & Analytics"); const O = await load("orders", true); const N = +(range || 30), since = Date.now() / 1000 - N * 86400;
  const L = O.filter(o => o.t >= since), valid = L.filter(o => !["cancelled", "returned"].includes(o.status));
  const rev = valid.reduce((a, o) => a + o.total, 0), aov = valid.length ? rev / valid.length : 0, del = L.filter(o => o.status === "delivered").length;
  const days = [...Array(N)].map((_, i) => new Date(Date.now() - (N - 1 - i) * 864e5).toISOString().slice(0, 10)); const byDay = days.map(d => valid.filter(o => day(o.t) === d).reduce((a, o) => a + o.total, 0)); const mx = Math.max(1, ...byDay);
  const prod = {}, cat = {}; valid.forEach(o => o.items.forEach(i => { const p = prod[i.n] = prod[i.n] || { q: 0, s: 0 }; p.q += i.q; p.s += i.q * i.p; const x = allProducts().find(x => x.id === i.id); const c = x ? catName(x._k) : "Other"; cat[c] = (cat[c] || 0) + i.q * i.p }));
  const top = Object.entries(prod).sort((a, b) => b[1].s - a[1].s).slice(0, 10), cats = Object.entries(cat).sort((a, b) => b[1] - a[1]), cmx = Math.max(1, ...cats.map(c => c[1]));
  const inD = valid.filter(o => o.area !== "out").length;
  V.innerHTML = head("Reports & Analytics", "Sales, best sellers and categories", `<div class="tabs">${[7, 30, 90].map(n => `<button class="${n === N ? "on" : ""}" onclick="location.hash='reports/${n}'">Last ${n} days</button>`).join("")}</div>${can("reports") && !DEMO ? `<a class="btn w s" href="api.php?a=export">Export CSV</a>` : ""}`) +
    `<div class="grid g4" style="margin-bottom:16px">${statCard("coins", "#fff1e8", "#b8304b", tk(rev), "Revenue", `${valid.length} orders`, "#16a34a")}${statCard("bag", "#e9f0ff", "#2563eb", tk(aov), "Average order", "", "#2563eb")}${statCard("check", "#e8f8ee", "#16a34a", L.length ? Math.round(del / L.length * 100) + "%" : "0%", "Delivered rate", `${del} delivered`, "#16a34a")}${statCard("truck", "#f6efff", "#7c3aed", valid.length ? Math.round(inD / valid.length * 100) + "%" : "0%", "Inside Dhaka", `${valid.length - inD} outside Dhaka`, "#7c3aed")}</div>
    <div class="card" style="margin-bottom:16px"><div class="card-h"><h3>Sales by day</h3></div><div class="card-b"><div class="bars">${byDay.map((v, i) => `<div style="height:${v / mx * 100}%" data-t="${days[i]}: ৳${v.toLocaleString("en-IN")}"></div>`).join("")}</div></div></div>
    <div class="grid g2"><div class="card"><div class="card-h"><h3>Top products</h3></div>${top.length ? `<div class="tw"><table class="tbl"><thead><tr><th>Product</th><th>Sold</th><th>Sales</th></tr></thead><tbody>${top.map(([n, p]) => `<tr><td>${esc(n)}</td><td>${p.q}</td><td><b>${tk(p.s)}</b></td></tr>`).join("")}</tbody></table></div>` : '<div class="empty">No sales in this period.</div>'}</div>
    <div class="card"><div class="card-h"><h3>Sales by category</h3></div><div class="card-b">${cats.map(([c, v]) => `<div class="hbar"><span>${esc(c)}</span><i style="width:${v / cmx * 100}%"></i><b>${tk(v)}</b></div>`).join("") || '<div class="empty">No sales in this period.</div>'}</div></div></div>`;
}

/* ---------- Backup: download all data ---------- */
function Backup(V) {
  title("Backup");
  const demo = DEMO;
  const card = (full, t, bn, d) => `<div class="card card-b" style="display:grid;gap:10px"><h3 style="margin:0">${t} <small class="notr" style="font-weight:500;color:var(--mu)">· ${bn}</small></h3><p style="margin:0;color:var(--mu)">${d}</p><div><a class="btn" ${demo ? 'onclick="toast(\'Backup works on the real website\');return false" href="#"' : `href="api.php?a=backup${full ? "&full=1" : ""}" download`}>${ic("dl")} Download ${full ? "full site zip" : "data zip"}</a></div></div>`;
  V.innerHTML = head("Download all data", "ব্যাকআপ: সব তথ্য এক ক্লিকে নামিয়ে রাখুন") + `<div class="g2" style="display:grid;grid-template-columns:1fr 1fr;gap:16px">` +
    card(false, "Data backup", "ডাটা ব্যাকআপ", "Orders, products, prices, categories, customers, reviews, settings and every uploaded photo. Small and quick. Do this every week. <span class=notr>প্রতি সপ্তাহে একবার নামিয়ে রাখুন।</span>") +
    card(true, "Full website backup", "পুরো ওয়েবসাইট", "Everything: the data above plus all website files and product photos, in one zip. Use before a big update or if you move to a new hosting. <span class=notr>বড় আপডেট বা হোস্টিং বদলানোর আগে নিন।</span>") +
    `</div><div class="card card-b" style="margin-top:16px;color:var(--mu)">Keep the zip safe (Google Drive or your computer). It has your customers' phone numbers, so do not share it. <span class="notr">জিপ ফাইলে কাস্টমারের নম্বর আছে, কাউকে দেবেন না।</span></div>`;
}

/* ---------- Site lock: password page in front of the shop ---------- */
async function SiteLock(V) {
  title("Site lock");
  const g = DEMO ? { on: false, set: false } : await api("gate_get");
  V.innerHTML = head("Site lock", "সাইট লক: শপ এডিট চলাকালীন সবাই যেন না দেখে") + `<div class="card card-b form" style="max-width:640px;display:grid;gap:14px">
   <div class="note ${g.on ? "y" : "g"}" id="glState"><b>${g.on ? "🔒 LOCKED · লক চালু" : "🔓 OPEN · সবাই দেখতে পারে"}</b><br>${g.on ? "Visitors see a password page first. You (with the password) see the full shop. <span class=notr>ভিজিটর আগে পাসওয়ার্ড পেজ দেখবে।</span>" : "Everyone can see the shop. <span class=notr>সবাই শপ দেখতে পারছে।</span>"}</div>
   <label style="display:flex;align-items:center;gap:10px;font-weight:600"><input type="checkbox" id="glOn" style="width:20px;height:20px" ${g.on ? "checked" : ""}> Lock the website with a password <span class="notr" style="font-weight:400;color:var(--mu)">· পাসওয়ার্ড দিয়ে লক</span></label>
   <div class="fld"><label>New password ${g.set ? "(leave empty to keep the old one)" : ""} <span class="notr">· নতুন পাসওয়ার্ড</span></label><input id="glPass" type="text" autocomplete="off" placeholder="${g.set ? "unchanged" : "e.g. 4+ characters"}"></div>
   <div><button class="btn" id="glSave">${ic("check")} Save · সেভ</button></div>
   <p class="mu sm" style="margin:0">Admin panel always works without this password. Product pages, cart and checkout are all behind the lock while it is on.</p></div>`;
  $("#glSave").onclick = async () => { if (DEMO) return toast("Works on the real website"); const j = await api("gate_save", { on: $("#glOn").checked, pass: $("#glPass").value }); toast(j.error || (j.on ? "Website locked 🔒" : "Website open for everyone 🔓")); if (!j.error) SiteLock(V) };
}

function setupCard(su) {
  if (!Array.isArray(su) || !su.length) return ""; const done = su.filter(x => x[4]).length;
  try { if (done === su.length || localStorage.getItem("ll_setup_hide") === "1") return "" } catch (e) { }
  return `<div class="card setup-c" style="margin-bottom:16px"><div class="card-h"><div><h3>${NL("Finish setting up your shop", "দোকান সেটআপ শেষ করুন")}</h3><p>${done} of ${su.length} done · ${done}/${su.length} সম্পন্ন</p></div><button type="button" class="btn w s" onclick="try{localStorage.setItem('ll_setup_hide','1')}catch(e){};this.closest('.setup-c').remove()">Hide · লুকান</button></div><div class="card-b"><div style="height:6px;background:#eee;border-radius:9px;overflow:hidden;margin-bottom:12px"><i style="display:block;height:100%;width:${Math.round(done * 100 / su.length)}%;background:#16a34a"></i></div><div class="sl">${su.map(x => `<a href="#${x[3]}" style="display:flex;gap:10px;align-items:center;padding:9px 4px;border-bottom:1px solid #f0f0f0;color:inherit;text-decoration:none"><b style="width:22px;height:22px;border-radius:50%;display:grid;place-items:center;font-size:12px;${x[4] ? "background:#16a34a;color:#fff" : "border:2px solid #ccc"}">${x[4] ? "✓" : ""}</b><span style="flex:1${x[4] ? ";color:#888;text-decoration:line-through" : ""}">${esc(x[1])}<small style="display:block;color:#888;text-decoration:none">${esc(x[2])}</small></span>${x[4] ? "" : `<span style="color:#b8304b;font-size:13px">Set up ›</span>`}</a>`).join("")}</div></div></div>`;
}
