/* Loom & Lustre Admin (shared admin, base: PetVerse) — catalogue, content and settings pages */
"use strict";
const disc = x => x.o && x.p && x.o > x.p ? Math.round((x.o - x.p) / x.o * 100) : 0;
const stockCell = x => x.st === undefined || x.st === "" ? '<span class="mu">—</span>' : `<b style="color:${x.st < 10 ? "var(--rd)" : "var(--gr)"}">${x.st}</b>`;
const badges = x => [x.ft && '<span class="tag o">Featured</span>', x.fs && '<span class="tag r">Flash sale</span>', x.nw && '<span class="tag v">New</span>', x.bs && '<span class="tag g">Best seller</span>', x.off && '<span class="tag">Hidden</span>'].filter(Boolean).join(" ");
/* v2.0.16: food products get food words (Pack / weight), no shades or size guide fields */
const FOOD_K = ["organic-food", "chocolates", "snacks", "tea-coffee", "honey-nuts", "gift-hampers"];
function discCalc() { const r = +($("#pf [name=reg]") || {}).value || 0, sl = +($("#pf [name=sale]") || {}).value || 0, el = $("#discL"); if (!el) return;
  if (r > 0 && sl > 0 && sl < r) { const pc = Math.round(100 - sl * 100 / r); el.className = "disc-live on"; el.innerHTML = `<b>${pc}% OFF</b> · কাস্টমার বাঁচাবে ৳${(r - sl).toLocaleString("en-IN")} · সাইটে অটো দেখাবে`; }
  else if (sl > 0 && r > 0 && sl >= r) { el.className = "disc-live bad"; el.textContent = "Sale price must be lower than regular price · সেল দাম রেগুলার দামের চেয়ে কম দিন"; }
  else { el.className = "disc-live"; el.textContent = "Give a sale price to show the discount % automatically · সেল দাম দিলে % নিজে হিসাব হবে"; } }
/* v2.0.21: Discount % box. % typed -> sale price; sale typed -> %. */
function pctApply(fromReg) { const R = $("#pf [name=reg]"), P = $("#pf [name=pct]"), S = $("#pf [name=sale]"); if (!R || !P || !S) return discCalc(); const r = +R.value || 0, pc = +P.value || 0;
  if (fromReg && !P.value) return discCalc();
  if (r > 0 && pc > 0 && pc < 96) S.value = Math.round(r * (100 - pc) / 100); else if (!fromReg && P.value === "") S.value = ""; discCalc() }
function pctFromSale() { const r = +($("#pf [name=reg]") || {}).value || 0, sl = +($("#pf [name=sale]") || {}).value || 0, P = $("#pf [name=pct]"); if (P) P.value = r > 0 && sl > 0 && sl < r ? Math.round(100 - sl * 100 / r) : ""; discCalc() }
function prodKind() { const k = ($("#pf [name=k]") || {}).value || "", food = FOOD_K.includes(k), L = $("#szL"), H = $("#szH"), I = $("#pf [name=sz]"), F = $("#shF");
  if (L) L.innerHTML = food ? "Pack / weight options · প্যাক বা ওজন" : "Available sizes";
  if (H) H.textContent = food ? "Separate with commas, e.g. 100 g, 250 g, 5 pcs. Customer picks one. কমা দিয়ে আলাদা করুন।" : "Separate with commas. Customers choose one when ordering.";
  if (I) I.placeholder = food ? "e.g. 100 g, 250 g, Box of 5" : "e.g. 30 ml, 50 ml, 100 ml";
  if (F) F.style.display = food ? "none" : "" }
function cats() { return (DB.categories || []).slice().sort((a, b) => (a.order || 0) - (b.order || 0)) }
/* v2.0.13: admin works on ONE store at a time: Fashion (normal) or Luxe (lx- categories). Chosen at the top. */
let STORE = (() => { try { return localStorage.getItem("llStore") === "luxe" ? "luxe" : "fashion" } catch (e) { return "fashion" } })();
function isLxK(k) { return String(k || "").startsWith("lx-") }
function inStore(k) { return STORE === "luxe" ? isLxK(k) : !isLxK(k) }
function stCats() { return cats().filter(c => inStore(c.k)) }
function stName() { return STORE === "luxe" ? "Luxe" : "Fashion" }
function banLx(b) { const g = String(b.page || ""); return g === "luxe" || g.startsWith("c/lx-") }
function stPaint() { document.body.classList.toggle("st-luxe", STORE === "luxe"); $$("#storeSw button").forEach(b => b.classList.toggle("on", b.dataset.st === STORE)) }
function setStore(s) { STORE = s === "luxe" ? "luxe" : "fashion"; try { localStorage.setItem("llStore", STORE) } catch (e) { } stPaint(); toast((STORE === "luxe" ? "Luxe store" : "Fashion store") + " · এখন " + (STORE === "luxe" ? "লাক্স" : "ফ্যাশন") + " এডিট করছেন"); const r = (location.hash.slice(1) || "").split("/")[0]; if (r === "product") location.hash = "products"; else route() }
function stBar(what) { return `<div class="st-bar ${STORE}"><b>${STORE === "luxe" ? "◆ Luxe store" : "✦ Fashion store"}</b><span>${what} · এখন শুধু ${STORE === "luxe" ? "লাক্স" : "ফ্যাশন"} স্টোরের জিনিস দেখাচ্ছে। অন্যটা এডিট করতে উপরে <b>${STORE === "luxe" ? "Fashion" : "Luxe"}</b> চাপুন।</span></div>` }
function findProd(id) { const P = DB.products; for (const k in P) { const j = (P[k] || []).findIndex((x, jj) => (x.id || k + jj) === id); if (j > -1) return { k, j, x: P[k][j] } } return null }
function newId() { return "p" + Date.now().toString(36) + Math.random().toString(36).slice(2, 5) }
async function upFile(file) { const fd = new FormData(); fd.append("photo", file); toast("Uploading…"); const j = await api("upload", null, "", fd); if (j.error) { toast(j.error); return null } toast("Image uploaded ✓"); return j.i }
async function pullPhotos(b) {   // v2.0.23: runs in rounds with a progress bar until every online photo is on your own server
  if (!confirm("সব অনলাইন (Pexels) ছবি আপনার নিজের সার্ভারে কপি হবে। এতে সাইট দ্রুত হয় আর ছবি কখনো হারায় না।\n\nসময় লাগবে (প্রায় ৪,০০০ ছবি হলে ২০-৪০ মিনিট) আর হোস্টিং-এ প্রায় ৫০০-৭০০ MB জায়গা লাগবে। এই পেজ খোলা রাখুন। মাঝপথে বন্ধ হলে আবার চাপলে যেখানে থেমেছিল সেখান থেকে চলবে।\n\nশুরু করবেন?")) return;
  b.disabled = true; let done = 0, first = 0, idle = 0, j;
  modal(`<div class="mh"><h3>ছবি নিজের সার্ভারে আনা হচ্ছে…</h3></div><div class="card-b"><div style="height:12px;border-radius:9px;background:#eee;overflow:hidden"><i id="pullBar" style="display:block;height:100%;width:0;background:#16a34a;transition:width .4s"></i></div><p id="pullTx" class="sm" style="margin-top:10px">শুরু হচ্ছে…</p><p class="mu sm">পেজ খোলা রাখুন।</p></div>`);
  for (let r = 0; r < 600; r++) {
    try { j = await api("pull", {}) } catch (e) { j = { error: "connection" } }
    if (j.error) { await new Promise(x => setTimeout(x, 3000)); if (r > 3 && !done) break; continue }
    done += j.new; if (!first) first = done + j.left;
    const pc = first ? Math.round(done * 100 / first) : 100; $("#pullBar") && ($("#pullBar").style.width = pc + "%");
    $("#pullTx") && ($("#pullTx").textContent = `${done} টা ছবি আনা হয়েছে · বাকি ${j.left} টা (${pc}%)` + (j.fail ? ` · ${j.fail} টা পাওয়া যায়নি` : ""));
    if (!j.left) break;
    if (!j.new) { if (++idle > 6) break; await new Promise(x => setTimeout(x, 8000)) } else idle = 0;
  }
  b.disabled = false; closeModal(); toast(j && (j.error || j.left) ? "মাঝপথে থেমেছে, আবার চাপুন (যেখানে থেমেছিল সেখান থেকে চলবে)" : `শেষ ✓ ${done} টা ছবি এখন আপনার সার্ভারে` + (j && j.fail ? ` (${j.fail} টা পাওয়া যায়নি)` : ""));
}

/* ---------- products ---------- */
async function Products(V) {
  title("Product Management"); await load("products", true); await load("categories");
  let q = "", fc = "", fs = "", fb = "", fd = "";
  const DEPT = { women: ["Women", ["westernwear", "ethnic", "footwear", "bags", "jewellery", "watches", "activewear", "sneakers", "eyewear"]], men: ["Men", ["men", "footwear", "sneakers", "watches", "eyewear", "bags"]], kids: ["Kids", ["kids"]], home: ["Home Decor", ["home"]], beauty: ["Beauty", ["lips", "skincare", "makeup", "fragrance", "nails", "body"]], food: ["Food", ["chocolates", "snacks", "tea-coffee", "honey-nuts", "gift-hampers"]] };
  V.innerHTML = stBar("Products") + head(stName() + " products & catalogue", "Prices, stock, badges and photos", `<button class="btn w s" onclick="csvModal()">${ic("down")} Import CSV</button><button class="btn w s" onclick="pullPhotos(this)" title="Copy online photos to your own server and make small fast copies for phones">${ic("image")} Copy photos + make fast</button><a class="btn" href="#product/new">${ic("plus")} Add new product</a>`) +
    `<div class="card"><div class="card-h"><div><h3 id="pcount">Products</h3><p>Use the action buttons to edit or delete</p></div><div class="filters"><input id="pq" type="search" placeholder="🔍 Search name, brand or category · নাম/ব্র্যান্ড লিখে খুঁজুন" autofocus><select id="pc"><option value="">All ${stName()} categories</option>${stCats().map(c => `<option value="${c.k}">${esc(c.name)}</option>`).join("")}</select><select id="ps"><option value="">All stock</option><option value="in">In stock</option><option value="low">Low stock (&lt;10)</option><option value="out">Out of stock</option></select><select id="pb"><option value="">All badges</option><option value="ft">Featured</option><option value="fs">Flash sale</option><option value="nw">New arrival</option><option value="bs">Best seller</option><option value="off">Hidden</option><option value="noprice">No price</option></select></div></div>${STORE === "luxe" ? "" : `<div class="dchips" id="pdc"><button type="button" class="on" data-d="">All</button>${Object.entries(DEPT).map(([k, d]) => `<button type="button" data-d="${k}">${d[0]}</button>`).join("")}</div>`}<div id="plist"></div></div>`;
  const draw = () => {
    const L = allProducts().filter(x => inStore(x._k) && (!fd || DEPT[fd][1].includes(x._k)) && (!q || q.split(/\s+/).every(w => (x.n + " " + x.b + " " + catName(x._k) + " " + x.id).toLowerCase().includes(w))) && (!fc || x._k === fc) && (!fs || (fs === "in" ? (x.st === undefined || x.st === "" || x.st > 0) : fs === "low" ? (x.st !== undefined && x.st !== "" && x.st < 10) : x.st === 0)) && (!fb || (fb === "noprice" ? !x.p : x[fb])));
    $("#pcount").textContent = `${stName()} product list (${L.length})`;
    const shown = L.slice(0, lim);
    $("#plist").innerHTML = L.length ? `<div class="tw"><table class="tbl ptbl"><thead><tr><th>Photo</th><th>Name & brand</th><th>Category</th><th>Price (sale / regular)</th><th>Sizes / options</th><th>Stock</th><th>Badges</th><th>Action</th></tr></thead><tbody>${shown.map(x => `<tr class="prow" data-id="${esc(x.id)}">
      <td>${thumb(x)}</td><td><b>${esc(x.n)}</b><br><span class="mu sm">${esc(x.b)}</span></td><td><span class="tag">${esc(catName(x._k))}</span></td>
      <td>${x.p ? `<b style="color:var(--ac)">${tk(x.p)}</b>${x.o ? ` <s class="mu sm">${tk(x.o)}</s><span class="disc">-${disc(x)}%</span>` : ""}` : '<span class="mu sm">No price</span>'}</td>
      <td class="sm">${esc(x.sz || "—")}</td><td>${stockCell(x)}</td><td>${badges(x)}</td>
      <td><div class="acts"><a class="btn s edit-btn" href="#product/${esc(x.id)}" title="Edit">${ic("edit")} Edit</a><button class="dl" title="Delete" onclick="delProd('${esc(x.id)}')">${ic("trash")}</button></div></td></tr>`).join("")}</tbody></table></div>${L.length > lim ? `<div style="text-align:center;padding:14px"><button type="button" class="btn w" id="pmore">Show more (${L.length - lim} left)</button></div>` : ""}` : '<div class="empty">No products match. Try a shorter word. কিছু পাওয়া যায়নি, ছোট করে লিখে দেখুন।</div>';
    const pm = $("#pmore"); if (pm) pm.onclick = () => { lim += 150; draw() };
    $$("#plist .prow").forEach(r => r.onclick = e => { if (e.target.closest("button,a,input,select")) return; location.hash = "product/" + r.dataset.id });
  };
  let lim = 150;
  $("#pq").oninput = e => { q = e.target.value.toLowerCase().trim(); lim = 150; draw() };
  $$("#pdc button").forEach(b => b.onclick = () => { fd = b.dataset.d; lim = 150; $$("#pdc button").forEach(x => x.classList.toggle("on", x === b)); draw() }); $("#pc").onchange = e => { fc = e.target.value; draw() }; $("#ps").onchange = e => { fs = e.target.value; draw() }; $("#pb").onchange = e => { fb = e.target.value; draw() };
  draw();
}
async function delProd(id) { const f = findProd(id); if (!f || !confirm(`Delete "${f.x.n}"?`)) return; DB.products[f.k].splice(f.j, 1); if (await save("products")) { toast("Deleted ✓"); route() } }

const QUICK_COLORS = { Nude: "#d8a48f", Pink: "#ec7fa5", Rose: "#c9607a", Red: "#c8102e", Ruby: "#9b111e", Coral: "#f2735f", Peach: "#f6b38a", Berry: "#8e2551", Plum: "#6b2a4a", Mauve: "#b07a8c", Brown: "#7a4a34", Black: "#111" };
async function ProductEdit(V, id) {
  await load("products", true); await load("categories"); await load("collections");
  const isNew = !id || id === "new", f = isNew ? null : findProd(id); if (!isNew && !f) { V.innerHTML = '<div class="empty">Product not found.</div>'; return }
  const x = f ? JSON.parse(JSON.stringify(f.x)) : { id: newId(), n: "", b: "" }; const k0 = f ? f.k : (stCats()[0] || cats()[0] || {}).k;
  title(isNew ? "Add new product" : "Edit product");
  let colors = (x.cl || "").split(",").map(s => s.trim()).filter(Boolean);
  let gal = [{ s: x.i ? x.i : (x.r || ""), r: x.r || "", c: x.ic || "", main: 1 }].concat((x.g || []).map(g => ({ s: g.s, c: g.c || "" })));
  const inCols = (DB.collections || []).filter(c => (c.ids || []).includes(x.id)).map(c => c.slug);
  V.innerHTML = head(isNew ? "Add new product" : "Edit product", "Details, photos, size options and price", `<a class="btn w" href="#products">← All products</a>`) + `<form class="card card-b form" id="pf" autocomplete="off">
   <div class="row r31"><div class="fld"><label>Product title *</label><input name="n" required maxlength="160" value="${esc(x.n)}" placeholder="e.g. Maroon Katan Silk Saree"></div><div class="fld"><label>Brand</label><input name="b" maxlength="60" list="brandList" value="${esc(x.b)}" placeholder="Type or pick a brand"><datalist id="brandList">${brandNames().map(b => `<option value="${esc(b)}">`).join("")}</datalist></div></div>
   <div class="box"><div class="lbl" style="margin-bottom:8px">Where should this product show? *</div><div class="row r2"><div class="fld"><label>Category</label><select name="k" onchange="prodKind()">${cats().filter(c => inStore(c.k) || c.k === k0).map(c => `<option value="${c.k}" ${c.k === k0 ? "selected" : ""}>${esc(c.name)}</option>`).join("")}</select><span class="hint">Shows on the homepage in this category.</span></div>
    <div class="fld"><label>Catalog collections <i>(optional)</i></label><div class="chips">${(DB.collections || []).map(c => `<label class="chip"><input type="checkbox" name="col" value="${esc(c.slug)}" ${inCols.includes(c.slug) ? "checked" : ""} style="width:14px;height:14px"> ${esc(c.name)}</label>`).join("") || '<span class="hint">No collections yet. Make them in Catalog Collections.</span>'}</div></div></div></div>
   <div class="row r4 r5"><div class="fld"><label>Regular price (৳) *</label><input name="reg" oninput="pctApply(1)" type="number" min="1" required value="${x.o || x.p || ""}" placeholder="2200"></div><div class="fld"><label>Discount % <i>· ছাড় %</i></label><input name="pct" type="number" min="0" max="95" value="${x.o && x.p < x.o ? Math.round(100 - x.p * 100 / x.o) : ""}" oninput="pctApply()" placeholder="e.g. 20"><span class="hint">Type 20 = sale price sets itself · ২০ লিখলে দাম নিজে বসবে</span></div><div class="fld"><label>Sale price (৳) <i>(optional)</i></label><input name="sale" type="number" min="0" value="${x.o ? x.p : ""}" oninput="pctFromSale()" placeholder="e.g. 1950 if discounted"><span class="disc-live" id="discL"></span></div><div class="fld"><label>Stock <i>(optional)</i></label><input name="st" type="number" min="0" value="${x.st ?? ""}" placeholder="e.g. 50 (empty = not tracked)"></div><div class="fld"><label>Size / label under name <i>(optional)</i></label><input name="t" value="${esc(x.t || "")}" placeholder="e.g. 3.8 g or 30 ml"></div></div>
   <span class="hint" style="margin-top:-8px">Price is needed: customers order on the website.</span>
   <div class="box row r2" style="background:#fff"><div class="fld"><label id="szL">Available sizes</label><input name="sz" value="${esc(x.sz || "")}" placeholder="e.g. 30 ml, 50 ml, 100 ml"><span class="hint" id="szH">Separate with commas. Customers choose one when ordering.</span></div>
    <div class="fld" id="shF"><label>Shades / colours <i>(colour or shade)</i></label><div class="chips" id="clist"></div><div class="chips" style="margin-top:4px"><span class="hint">Quick add:</span>${Object.keys(QUICK_COLORS).map(c => `<button type="button" class="chip" onclick="addColor('${c}')"><i style="background:${QUICK_COLORS[c]}"></i>+ ${c}</button>`).join("")}</div><div class="filters" style="margin-top:6px"><input id="cnew" placeholder="Other colour" style="min-width:0;flex:1"><button type="button" class="btn s" onclick="addColor($('#cnew').value)">+ Add</button></div></div></div>
   <div class="box"><div class="ph" style="margin:0 0 10px"><div><h2 style="font-size:15px">Product images & colour gallery</h2><p>First image is the main photo. Add as many as you like; tag a colour to show the right photo. With 2 or more photos the shop card slides between them by itself.</p></div><span class="tag o">Image 1 required · unlimited gallery</span></div>${fitHint("product")}<label class="gdrop" id="gdrop"><input type="file" accept="image/*" multiple onchange="galMulti(this.files);this.value=''"><b>📷 Add photos · ছবি দিন</b><span>Pick 2 or 3 photos at once (or drop them here). ২-৩টা ছবি একসাথে বেছে নিন বা এখানে টেনে আনুন।</span></label><div class="gstrip" id="gstrip"></div><div id="glist" class="grid" style="gap:12px"></div><button type="button" class="add-more" style="margin-top:12px" onclick="addGal()">+ Add more image</button></div>
   <div class="aibox"><div><b>✦ AI product copywriter</b><small>Writes the short and full description from the title, brand and category in one click</small></div><button type="button" class="btn vi s" onclick="aiWrite(this)">✦ Write with AI</button></div>
   <div class="fld"><label>Short description</label><textarea name="sd" maxlength="600" style="min-height:70px" placeholder="Main benefits in one or two lines">${esc(x.sd || "")}</textarea></div>
   <div class="fld"><label>Full description & specification</label><textarea name="d" maxlength="6000" style="min-height:150px" placeholder="Ingredients, how to use, skin type, size…">${esc(x.d || "")}</textarea></div>
   <div class="chk"><label><input type="checkbox" name="ft" ${x.ft ? "checked" : ""}> Featured</label><label><input type="checkbox" name="fs" ${x.fs ? "checked" : ""}> Flash sale offer</label><label><input type="checkbox" name="nw" ${x.nw ? "checked" : ""}> New arrival</label><label><input type="checkbox" name="bs" ${x.bs ? "checked" : ""}> Best seller</label><label><input type="checkbox" name="off" ${x.off ? "checked" : ""}> Hide from website</label></div>
   <div class="filters"><button class="btn">${ic("check")} ${isNew ? "Publish product" : "Save product"}</button><a class="btn w" href="#products">← Cancel and go back</a></div></form>`;
  const drawColors = () => { $("#clist").innerHTML = colors.length ? colors.map((c, i) => `<span class="chip on"><i style="background:${QUICK_COLORS[c] || "#ccc"}"></i>${esc(c)} <span class="x" onclick="rmColor(${i})">✕</span></span>`).join("") : '<span class="hint">No shades (fine for skincare and perfume)</span>'; drawGal() };
  const drawGal = () => {
    const sg = gal.filter(g => g.s);
    $("#gstrip").innerHTML = sg.length ? `<div class="gs-h"><b>Photo order · ছবির ক্রম</b><span>Drag to change order, or use ← →. The ★ photo shows first on the card. ${sg.length > 1 ? "Card will slide through " + sg.length + " photos by itself." : "Add 1 more photo to make the card slide by itself."}</span></div><div class="gs-l">${gal.map((g, i) => !g.s ? "" : `<div class="gs-i${i === 0 ? " gs-main" : ""}" draggable="true" data-i="${i}"><img src="${esc(imgSrc(g.s))}" alt=""><em>${i === 0 ? "★ Main" : "#" + (i + 1)}</em><div class="gs-b"><button type="button" title="Move left" onclick="galMove(${i},-1)" ${i === 0 ? "disabled" : ""}>←</button>${i ? `<button type="button" title="Make main photo" onclick="galMain(${i})">★</button>` : ""}<button type="button" title="Move right" onclick="galMove(${i},1)" ${i === gal.length - 1 ? "disabled" : ""}>→</button><button type="button" class="x" title="Remove" onclick="rmGal(${i})">✕</button></div></div>`).join("")}${sg.length > 1 ? `<div class="gs-prev" title="How the shop card will look"><div class="gs-card">${sg.map((g, j) => `<img src="${esc(imgSrc(g.s))}" style="animation-delay:${j * 2.6 - 2.6}s;animation-duration:${(sg.length) * 2.6}s" alt="">`).join("")}</div><small>Card preview · কার্ডে এভাবে বদলাবে</small></div>` : ""}</div>` : "";
    $$("#gstrip .gs-i").forEach(el => { el.ondragstart = e => { e.dataTransfer.setData("text/gi", el.dataset.i); el.classList.add("drag") }; el.ondragend = () => el.classList.remove("drag"); el.ondragover = e => e.preventDefault(); el.ondrop = e => { e.preventDefault(); const a = +e.dataTransfer.getData("text/gi"), b = +el.dataset.i; if (isNaN(a) || a === b) return; const [m] = gal.splice(a, 1); gal.splice(b, 0, m); drawGal() } });
    $("#glist").innerHTML = gal.map((g, i) => `<div class="gal"><div class="pv">${g.s ? `<img src="${esc(imgSrc(g.s))}" data-r="${esc(g.r || "")}" onerror="if(this.dataset.r&&this.src!==this.dataset.r)this.src=this.dataset.r">` : "No image"}</div><div class="form" style="gap:8px">
      <div class="filters" style="justify-content:space-between"><b>${i ? "Gallery image #" + (i + 1) : "Main image"}</b>${i ? `<button type="button" class="btn rd s" onclick="rmGal(${i})">${ic("trash")} Remove</button>` : ""}</div>
      <div class="row r2"><input type="file" accept="image/*" onchange="galFile(${i},this)"><input placeholder="…or paste an image link (https://)" value="${esc(/^https?:/.test(g.s) ? g.s : "")}" onchange="galUrl(${i},this.value)"></div>
      ${colors.length ? `<div class="chips"><span class="hint">Colour:</span><button type="button" class="chip ${!g.c ? "on" : ""}" onclick="galColor(${i},'')">All colours</button>${colors.map(c => `<button type="button" class="chip ${g.c === c ? "on" : ""}" onclick="galColor(${i},'${esc(c)}')"><i style="background:${QUICK_COLORS[c] || "#ccc"}"></i>${esc(c)}</button>`).join("")}</div>` : ""}</div></div>`).join("");
  };
  window.addColor = c => { c = (c || "").trim(); if (!c) return; if (c && !colors.includes(c)) colors.push(c); $("#cnew").value = ""; drawColors() };
  window.rmColor = i => { colors.splice(i, 1); drawColors() };
  window.addGal = () => { gal.push({ s: "", c: "" }); drawGal() };
  window.galMove = (i, d) => { const k = i + d; if (k < 0 || k >= gal.length) return; [gal[i], gal[k]] = [gal[k], gal[i]]; drawGal() };
  window.galMain = i => { const [m] = gal.splice(i, 1); gal.unshift(m); drawGal(); toast("Main photo changed ✓ · মেইন ছবি বদলানো হয়েছে") };
  window.galMulti = async files => { const F = [...(files || [])].filter(f => /^image\//.test(f.type)).slice(0, 8); if (!F.length) return; for (const f of F) { const p = await upFit(f, "product"); if (!p) continue; const e = gal.findIndex(g => !g.s); if (e > -1) { gal[e].s = p; gal[e].r = "" } else gal.push({ s: p, c: "" }); drawGal() } toast(F.length + " photo(s) added ✓") };
  { const dz = $("#gdrop"); if (dz) { dz.ondragover = e => { e.preventDefault(); dz.classList.add("on") }; dz.ondragleave = () => dz.classList.remove("on"); dz.ondrop = e => { e.preventDefault(); dz.classList.remove("on"); galMulti(e.dataTransfer.files) } } }
  window.rmGal = i => { gal.splice(i, 1); drawGal() };
  window.galFile = async (i, inp) => { const f0 = inp.files[0]; if (!f0) return; inp.value = ""; const p = await upFit(f0, "product"); if (p) { gal[i].s = p; gal[i].r = ""; drawGal() } };
  window.galUrl = (i, v) => { v = v.trim(); if (v && !/^https:\/\//.test(v)) return toast("Use an https:// link"); gal[i].s = v; gal[i].r = ""; setTimeout(drawGal) };
  window.galColor = (i, c) => { gal[i].c = c; drawGal() };
  drawColors(); prodKind(); discCalc();
  $("#pf").onsubmit = async e => {
    e.preventDefault(); const F = new FormData(e.target), g = k => (F.get(k) || "").toString().trim();
    const reg = +g("reg") || 0, sale = +g("sale") || 0;
    const y = { id: x.id, n: g("n"), b: g("b") }; if (g("t")) y.t = g("t");
    if (sale && reg && sale < reg) { y.p = sale; y.o = reg } else if (reg || sale) y.p = sale || reg;
    if (g("st") !== "") y.st = +g("st"); if (g("sz")) y.sz = g("sz"); if (colors.length) y.cl = colors.join(", "); if (g("sd")) y.sd = g("sd"); if (g("d")) y.d = g("d");
    for (const b of ["ft", "fs", "nw", "bs", "off"]) if (F.get(b)) y[b] = 1;
    const main = gal[0] || {}; if (main.s) { if (/^https?:/.test(main.s)) y.r = main.s; else { y.i = main.s; if (main.r) y.r = main.r } }
    const more = gal.slice(1).filter(q => q.s).map(q => ({ s: q.s, c: q.c || "" })); if (more.length) y.g = more; y.ic = gal[0] && gal[0].c || "";
    const k = g("k"); DB.products[k] = DB.products[k] || [];
    if (f && f.k === k) DB.products[k][f.j] = y; else { if (f) DB.products[f.k].splice(f.j, 1); DB.products[k].unshift(y) }
    const cols = F.getAll("col"); let colChanged = false;
    for (const c of DB.collections || []) { const has = (c.ids || []).includes(y.id), want = cols.includes(c.slug); if (has !== want) { colChanged = true; c.ids = want ? [...(c.ids || []), y.id] : c.ids.filter(i => i !== y.id) } }
    if (!(await save("products"))) return; if (colChanged) await save("collections");
    toast(isNew ? "Product published ✓" : "Product saved ✓"); location.hash = "products";
  };
}
async function aiWrite(b) {
  const F = new FormData($("#pf")); const n = F.get("n"), br = F.get("b"), c = catName(F.get("k")), sz = F.get("sz");
  if (!n) return toast("Write the product title first");
  b.disabled = true; const j = await api("ai", { prompt: `Write product copy in simple English for a Bangladesh beauty and cosmetics shop website called ${(DB.site?.store?.name) || "Loom & Lustre"}. Product: "${n}", brand: "${br}", category: "${c}"${sz ? ", sizes: " + sz : ""}. Return two parts separated by a line with three dashes: first a short description (max 2 sentences), then a full description with 4-6 short bullet points (benefits, skin type or who it is for, how to use, finish or scent). No prices, no medical claims.` }); b.disabled = false;
  let sd, d;
  if (j.text) { [sd, d] = j.text.split(/\n-{3,}\n/); }
  else {   // built-in writer (no API key needed)
    const low = (n + " " + c).toLowerCase(), kind = /lip|gloss|tint/.test(low) ? "lip" : /serum|cream|moist|toner|cleanser|mask|skin|oil|sunscreen/.test(low) ? "skin" : /perfume|edp|edt|mist|fragrance|scent/.test(low) ? "scent" : /nail|polish/.test(low) ? "nail" : /palette|blush|foundation|mascara|liner|highlight|makeup|brush|powder|compact/.test(low) ? "makeup" : "item";
    const T = { lip: [`${n} gives rich, even colour in one swipe and keeps lips comfortable all day.`, [`Smooth, creamy texture that glides on easily`, `Rich colour payoff in one coat`, `Comfortable wear that does not dry out lips`, `Apply from the centre outwards; blot for a softer look`, sz ? `Size: ${sz}` : `Ask us on WhatsApp for shade help`]],
      skin: [`${n} helps your skin look fresh, smooth and healthy with gentle daily care.`, [`Light texture that absorbs quickly`, `Suitable for daily use, morning and night`, `Gentle on skin; patch test before first use`, `Use on clean skin and follow with sunscreen in the day`, `Store in a cool, dry place`]],
      scent: [`${n} is a long lasting fragrance for every mood, from office days to evening plans.`, [`Long lasting scent`, `Spray on pulse points: wrists, neck and behind the ears`, `Do not rub after spraying`, `Keep away from heat and direct sunlight`]],
      nail: [`${n} gives glossy, even colour with a smooth finish.`, [`Quick drying formula`, `Rich colour in two thin coats`, `Use a base coat and top coat for longer wear`, `Close the cap tightly after use`]],
      makeup: [`${n} helps you create a polished look, from soft everyday to bold evening glam.`, [`Easy to blend and build`, `Long wear finish`, `Suitable for daily use`, `Clean brushes and tools regularly`]],
      item: [`${n} from ${((DB.site || {}).store || {}).name || "Loom & Lustre"}: original quality you can trust.`, [`100% original product`, `Checked by hand before delivery`, `Safe for everyday use`, sz ? `Available: ${sz}` : `Ask us on WhatsApp for more details`]] }[kind];
    sd = T[0]; d = T[1].map(s => "• " + s).join("\n");
  }
  $("#pf [name=sd]").value = (sd || "").trim(); $("#pf [name=d]").value = (d || "").trim(); toast(j.text ? "Written by Gemini AI ✓" : "Description written ✓");
}

/* ---------- inventory ---------- */
async function Inventory(V, filter) {
  title("Inventory & Stock"); await load("products", true); let f = filter || "";
  const draw = () => {
    const L = allProducts().filter(x => inStore(x._k)).filter(x => !f || (f === "low" ? x.st !== undefined && x.st !== "" && x.st < 10 : f === "out" ? x.st === 0 : f === "untracked" ? x.st === undefined || x.st === "" : true));
    $("#ilist").innerHTML = L.length ? `<div class="tw"><table class="tbl"><thead><tr><th>Photo</th><th>Product</th><th>Category</th><th>Price</th><th>Stock now</th><th>Update stock</th></tr></thead><tbody>${L.map(x => `<tr><td>${thumb(x)}</td><td><b>${esc(x.n)}</b><br><span class="mu sm">${esc(x.b)}</span></td><td><span class="tag">${esc(catName(x._k))}</span></td><td>${x.p ? tk(x.p) : "—"}</td><td>${stockCell(x)}</td><td><div class="qn"><button type="button" onclick="stk('${esc(x.id)}',-1)">−</button><input type="number" min="0" value="${x.st ?? ""}" placeholder="—" onchange="stkSet('${esc(x.id)}',this.value)"><button type="button" onclick="stk('${esc(x.id)}',1)">+</button></div></td></tr>`).join("")}</tbody></table></div>` : '<div class="empty">Nothing here.</div>';
    $$("#itabs button").forEach(b => b.classList.toggle("on", b.dataset.f === f));
  };
  const all = allProducts().filter(x => inStore(x._k)), n = c => all.filter(c).length;
  V.innerHTML = stBar("Stock") + head(stName() + " inventory & stock", "Change stock quickly. Low-stock items (under 10) show in red and in the bell.", `<button class="btn gr" id="isave" onclick="stkSave()">${ic("check")} Save stock</button>`) +
    `<div class="tabs" id="itabs" style="margin-bottom:14px"><button data-f="">All<small>${all.length}</small></button><button data-f="low">Low stock<small>${n(x => x.st !== undefined && x.st !== "" && x.st < 10)}</small></button><button data-f="out">Out of stock<small>${n(x => x.st === 0)}</small></button><button data-f="untracked">Not tracked<small>${n(x => x.st === undefined || x.st === "")}</small></button></div><div class="card" id="ilist"></div>`;
  $$("#itabs button").forEach(b => b.onclick = () => { f = b.dataset.f; draw() });
  window.stk = (id, d) => { const p = findProd(id); p.x.st = Math.max(0, (+p.x.st || 0) + d); draw() };
  window.stkSet = (id, v) => { const p = findProd(id); if (v === "") delete p.x.st; else p.x.st = Math.max(0, +v) };
  window.stkSave = async () => { if (await save("products")) { toast("Stock saved ✓"); bell() } };
  draw();
}

/* ---------- categories ---------- */
async function Categories(V) {
  title("Categories"); await load("categories", true); await load("products", true);
  const C = stCats();
  V.innerHTML = stBar("Categories") + head(stName() + " categories", `${C.length} categories and their products`, `<button class="btn" onclick="editCat()">${ic("plus")} Add new category</button>`) +
    `<div class="card"><div class="card-h"><div><h3>Existing categories (${C.length})</h3><p>Categories show in the website menu, on the homepage and as filters in the shop.</p></div></div><div class="tw"><table class="tbl"><thead><tr><th>Image</th><th>Category name</th><th>Slug (URL)</th><th>Shows as</th><th>Products</th><th>Order</th><th>Visible</th><th>Action</th></tr></thead><tbody>${C.map(c => `<tr><td>${c.img ? `<img class="th" src="${esc(imgSrc(c.img))}" onerror="this.style.visibility='hidden'">` : '<div class="ph0">—</div>'}</td><td><b>${esc(c.name)}</b></td><td><span class="tag">${esc(c.k)}</span></td><td><span class="tag v">Menu + homepage</span></td><td><span class="tag o">${(DB.products[c.k] || []).length} products</span></td><td>${c.order || 0}</td><td>${c.on === 0 ? '<span class="tag">Hidden</span>' : '<span class="tag g">Yes</span>'}</td><td><div class="acts"><button onclick="editCat('${esc(c.k)}')">${ic("edit")}</button><button class="dl" onclick="delCat('${esc(c.k)}')">${ic("trash")}</button></div></td></tr>`).join("")}</tbody></table></div></div>`;
}
function editCat(k) {
  const c = (DB.categories || []).find(c => c.k === k) || { k: "", name: "", group: "main", img: "", order: (DB.categories || []).length + 1, on: 1 };
  modal(`<div class="mh"><h3>${k ? "Edit category" : "Add new category"}</h3><button class="ic" onclick="closeModal()">✕</button></div><form class="mb form" id="cf">
   <div class="row r2"><div class="fld"><label>Category name *</label><input name="name" required value="${esc(c.name)}" oninput="if(!${!!k})this.form.k.value=(STORE==='luxe'?'lx-':'')+this.value.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'').slice(0,27)"></div><div class="fld"><label>Slug (letters/numbers)</label><input name="k" required pattern="[a-z0-9\-]{2,30}" value="${esc(c.k)}" ${k ? "readonly" : ""}></div></div>
   <div class="row r3"><div class="fld"><label>Shows as</label><select name="group"><option value="main" selected>Menu, homepage and shop</option></select></div><div class="fld"><label>Order</label><input name="order" type="number" value="${c.order || 0}"></div><div class="fld"><label>Visible</label><div style="padding-top:6px">${sw("on", c.on !== 0)}</div></div></div>
   <div class="fld"><label>Image</label>${fitHint("cat")}<div class="row r2"><input type="file" accept="image/*" onchange="upFit(this.files[0],'cat').then(p=>{if(p)this.form.img.value=p});this.value=''"><input name="img" value="${esc(c.img || "")}" placeholder="or image link https://"></div></div>
  </form><div class="mf"><button class="btn w" onclick="closeModal()">Cancel</button><button class="btn" onclick="saveCat('${esc(k || "")}')">Save</button></div>`);
}
async function saveCat(k) {
  const F = new FormData($("#cf")); const c = { k: (F.get("k") || "").toString(), name: F.get("name").toString().trim(), group: F.get("group"), order: +F.get("order") || 0, on: F.get("on") ? 1 : 0, img: F.get("img").toString().trim() };
  if (!k && STORE === "luxe" && !isLxK(c.k)) c.k = ("lx-" + c.k).slice(0, 30);
  if (!k && STORE !== "luxe" && isLxK(c.k)) c.k = c.k.slice(3);
  if (!/^[a-z0-9-]{2,30}$/.test(c.k) || !c.name) return toast("Name and a slug (2-20 letters/numbers) are needed");
  if (!k && (DB.categories || []).some(x => x.k === c.k)) return toast("That slug already exists");
  if (k) Object.assign(DB.categories.find(x => x.k === k), c); else DB.categories.push(c);
  DB.products[c.k] = DB.products[c.k] || [];
  if (await save("categories") && await save("products")) { toast("Category saved ✓"); closeModal(); route() }
}
async function delCat(k) { if ((DB.products[k] || []).length) return toast("Move or delete its products first"); if (!confirm("Delete this category?")) return; DB.categories = DB.categories.filter(c => c.k !== k); delete DB.products[k]; if (await save("categories") && await save("products")) route() }

/* ---------- catalog collections ---------- */
async function Collections(V) {
  title("Catalog Collections"); await load("collections", true); await load("products", true);
  const L = DB.collections || [];
  V.innerHTML = head("Catalog collections", "Hand-picked groups (Bridal Glow, Eid Offer, Gift Sets…) that show on the homepage and have their own page", `<button class="btn" onclick="editCol(-1)">${ic("plus")} New collection</button>`) +
    `<div class="card">${L.length ? `<div class="tw"><table class="tbl"><thead><tr><th>Collection</th><th>Products</th><th>Visible</th><th>Action</th></tr></thead><tbody>${L.map((c, i) => `<tr><td><b>${esc(c.name)}</b><br><span class="mu sm">${esc(c.slug)}</span></td><td><span class="tag o">${(c.ids || []).length} products</span></td><td>${c.on ? '<span class="tag g">Yes</span>' : '<span class="tag">Hidden</span>'}</td><td><div class="acts"><button onclick="editCol(${i})">${ic("edit")}</button><button class="dl" onclick="delCol(${i})">${ic("trash")}</button></div></td></tr>`).join("")}</tbody></table></div>` : '<div class="empty">No collections yet.</div>'}</div>`;
}
function editCol(i) {
  const c = i > -1 ? DB.collections[i] : { name: "", slug: "", ids: [], on: 1 }; const P = allProducts();
  modal(`<div class="mh"><h3>${i > -1 ? "Edit" : "New"} collection</h3><button class="ic" onclick="closeModal()">✕</button></div><form class="mb form" id="colf"><div class="row r31"><div class="fld"><label>Name *</label><input name="name" required value="${esc(c.name)}"></div><div class="fld"><label>Visible</label><div style="padding-top:6px">${sw("on", c.on)}</div></div></div>
   <div class="fld"><label>Products (${(c.ids || []).length} chosen)</label><input placeholder="Search…" oninput="$$('#colp label').forEach(l=>l.hidden=!l.textContent.toLowerCase().includes(this.value.toLowerCase()))"><div class="pick" id="colp">${P.map(x => `<label><input type="checkbox" name="ids" value="${esc(x.id)}" ${(c.ids || []).includes(x.id) ? "checked" : ""}>${esc(x.n)} <span class="mu sm">· ${esc(catName(x._k))}</span></label>`).join("")}</div></div></form>
   <div class="mf"><button class="btn w" onclick="closeModal()">Cancel</button><button class="btn" onclick="saveCol(${i})">Save</button></div>`, true);
}
async function saveCol(i) { const F = new FormData($("#colf")); const name = F.get("name").toString().trim(); if (!name) return toast("Give it a name"); const c = { name, slug: name.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, ""), ids: F.getAll("ids"), on: F.get("on") ? 1 : 0 }; if (i > -1) DB.collections[i] = { ...DB.collections[i], ...c }; else DB.collections.push(c); if (await save("collections")) { toast("Collection saved ✓"); closeModal(); route() } }
async function delCol(i) { if (!confirm("Delete this collection? Products stay in the shop.")) return; DB.collections.splice(i, 1); if (await save("collections")) route() }

/* ---------- reviews ---------- */
async function Reviews(V) {
  title("Customer Reviews"); const R = await load("reviews", true);
  V.innerHTML = head("Customer reviews", "Reviews shown on the homepage", `<button class="btn" onclick="editRev(-1)">${ic("plus")} Add review</button>`) +
    `<div class="card">${R.length ? `<div class="tw"><table class="tbl"><thead><tr><th>Customer</th><th>Review</th><th>Rating</th><th>Visible</th><th>Action</th></tr></thead><tbody>${R.map((r, i) => `<tr><td><b>${esc(r.name)}</b><br><span class="mu sm">${esc(r.pet || "")}</span></td><td style="max-width:420px">${esc(r.text)}${(r.ph || []).length ? `<div style="display:flex;gap:6px;margin-top:6px">${r.ph.map(u => `<a href="../${esc(u)}" target="_blank"><img src="../${esc(u)}" style="width:56px;height:56px;object-fit:cover;border-radius:8px"></a>`).join("")}</div>` : ""}</td><td style="color:#f59e0b">${"★".repeat(r.stars || 5)}</td><td>${r.on ? '<span class="tag g">Yes</span>' : '<span class="tag">Hidden</span>'}</td><td><div class="acts"><button onclick="editRev(${i})">${ic("edit")}</button><button class="dl" onclick="delRev(${i})">${ic("trash")}</button></div></td></tr>`).join("")}</tbody></table></div>` : '<div class="empty">No reviews yet.</div>'}</div>`;
}
function editRev(i) {
  const r = i > -1 ? DB.reviews[i] : { name: "", pet: "", text: "", stars: 5, on: 1 };
  modal(`<div class="mh"><h3>${i > -1 ? "Edit" : "Add"} review</h3><button class="ic" onclick="closeModal()">✕</button></div><form class="mb form" id="rf"><div class="row r2"><div class="fld"><label>Customer name & area</label><input name="name" required value="${esc(r.name)}" placeholder="e.g. Nusrat, Dhanmondi"></div><div class="fld"><label>Product / note</label><input name="pet" value="${esc(r.pet || "")}" placeholder="e.g. Nude Satin Lipstick"></div></div><div class="fld"><label>Review</label><textarea name="text" required>${esc(r.text)}</textarea></div><div class="row r2"><div class="fld"><label>Rating</label><select name="stars">${[5, 4, 3, 2, 1].map(n => `<option ${n === r.stars ? "selected" : ""}>${n}</option>`).join("")}</select></div><div class="fld"><label>Visible</label><div style="padding-top:6px">${sw("on", r.on)}</div></div></div></form><div class="mf"><button class="btn w" onclick="closeModal()">Cancel</button><button class="btn" onclick="saveRev(${i})">Save</button></div>`);
}
async function saveRev(i) { const F = new FormData($("#rf")); const r = { name: F.get("name").trim(), pet: F.get("pet").trim(), text: F.get("text").trim(), stars: +F.get("stars"), on: F.get("on") ? 1 : 0 }; if (!r.name || !r.text) return toast("Name and review are needed"); if (i > -1) DB.reviews[i] = { ...DB.reviews[i], ...r }; else DB.reviews.unshift(r); if (await save("reviews")) { closeModal(); route() } }
async function delRev(i) { if (!confirm("Delete review?")) return; DB.reviews.splice(i, 1); if (await save("reviews")) route() }

/* ---------- hero banners ---------- */
async function Banners(V) {
  title("Banners"); const B = await load("banners", true); const banIn = b => STORE === "luxe" ? banLx(b) : !banLx(b);
  V.innerHTML = stBar("Banners") + head("Banners", "Big banners for the homepage and for every page (Women, Men, each category, Sale, Luxe...). Pick the page in each banner. Homepage slider: 1600 × 500 px. Page banners: 1600 × 560 px. Any photo works, it is cut to fit and you can move it. পেজে ব্যানার না দিলে প্রোডাক্টের ছবি দিয়ে নিজে থেকেই একটা ব্যানার দেখাবে।", `<button class="btn" onclick="editBan(-1)">${ic("plus")} Add banner</button>`) +
    (B.some(banIn) ? `<div class="ban">${B.map((b, i) => !banIn(b) ? "" : `<div class="card"><img src="${esc(imgSrc(b.img))}" alt="" onerror="this.style.opacity=.2"><div class="card-b"><b>${esc(b.title || "Banner " + (i + 1))}</b><p class="mu sm" style="margin:2px 0 10px">${esc((banPages().find(x => x[0] === (b.page || "")) || ["", b.page])[1])} · ${esc(b.link || "No link")} · ${b.on ? "Visible" : "Hidden"}</p><div class="acts"><button onclick="moveBan(${i},-1)" title="Earlier">↑</button><button onclick="moveBan(${i},1)" title="Later">↓</button><button onclick="editBan(${i})">${ic("edit")}</button><button class="dl" onclick="delBan(${i})">${ic("trash")}</button></div></div></div>`).join("")}</div>` : `<div class="card empty">${STORE === "luxe" ? "No Luxe banners yet. The Luxe page now shows its built-in top photo. Add one here to change it (1600 × 670 px). লাক্স পেজের উপরের ছবি বদলাতে এখানে ব্যানার দিন।" : "No banners yet. Add your first banner here."}</div>`);
}
function editBan(i) {
  const b = i > -1 ? DB.banners[i] : { img: "", title: "", link: "shop", on: 1, kicker: "", text: "", btn: "Shop now", dark: 0 };
  modal(`<div class="mh"><h3>${i > -1 ? "Edit" : "Add"} banner</h3><button class="ic" onclick="closeModal()">✕</button></div><form class="mb form" id="bf"><div class="fld"><label>Banner image *</label><div id="bfh">${fitHint(banK(b.page))}</div><div class="row r2"><input type="file" accept="image/*" onchange="upFit(this.files[0],banK(this.form.page.value)).then(p=>{if(p){this.form.img.value=p;$('#bpv').src=imgSrc(p)}});this.value=''"><input name="img" value="${esc(b.img)}" placeholder="or image link https://" oninput="$('#bpv').src=imgSrc(this.value)"></div><img id="bpv" src="${esc(imgSrc(b.img))}" onerror="this.style.opacity=0" onload="this.style.opacity=1" style="width:100%;aspect-ratio:${banR(b.page)};object-fit:cover;border-radius:12px;background:#f3eefa;margin-top:8px" alt=""></div><div class="row r2"><div class="fld"><label>Big title on the banner</label><input name="title" value="${esc(b.title)}"></div><div class="fld"><label>Link when clicked</label><input name="link" value="${esc(b.link)}" placeholder="shop, sale, c/lips or https://…"></div></div><div class="row r2"><div class="fld"><label>Small line above the title</label><input name="kicker" value="${esc(b.kicker || "")}" placeholder="e.g. NEW IN"></div><div class="fld"><label>Button text</label><input name="btn" value="${esc(b.btn || "")}" placeholder="e.g. Shop lips"></div></div><div class="fld"><label>Text under the title</label><input name="text" value="${esc(b.text || "")}"></div><div class="fld"><label>Show on which page · কোন পেজে দেখাবে</label><select name="page" onchange="$('#bfh').innerHTML=fitHint(banK(this.value));$('#bpv').style.aspectRatio=banR(this.value)">${banPages().map(([v, t]) => `<option value="${esc(v)}" ${(b.page || "") === v ? "selected" : ""}>${esc(t)}</option>`).join("")}</select></div><div class="row r2"><div class="fld"><label>Visible</label>${sw("on", b.on)}</div><div class="fld"><label>Dark photo (white text)</label>${sw("dark", b.dark)}</div></div></form><div class="mf"><button class="btn w" onclick="closeModal()">Cancel</button><button class="btn" onclick="saveBan(${i})">Save</button></div>`);
}
async function saveBan(i) { const F = new FormData($("#bf")); const b = { img: F.get("img").trim(), title: F.get("title").trim(), link: F.get("link").trim(), on: F.get("on") ? 1 : 0, kicker: (F.get("kicker") || "").trim(), text: (F.get("text") || "").trim(), btn: (F.get("btn") || "").trim(), dark: F.get("dark") ? 1 : 0, page: F.get("page") || "" }; if (!b.img) return toast("Add an image"); if (i > -1) DB.banners[i] = { ...DB.banners[i], ...b }; else DB.banners.push(b); if (await save("banners")) { closeModal(); route() } }
async function delBan(i) { if (!confirm("Delete banner?")) return; DB.banners.splice(i, 1); if (await save("banners")) route() }
async function moveBan(i, d) { const B = DB.banners, k = i + d; if (k < 0 || k >= B.length) return;[B[i], B[k]] = [B[k], B[i]]; if (await save("banners")) route() }

/* ---------- homepage CMS ---------- */
async function CMS(V) {
  title("Homepage CMS"); const S = await load("site", true); const c = S.cms = S.cms || {}; const P = allProducts().filter(x => x.p);
  V.innerHTML = head("Homepage content", "Edit the words and offers on your homepage") + `<form class="form" id="cmsf">
   <div class="card" hidden><div class="card-h"><h3>Top bar messages</h3></div><div class="card-b form"><div class="fld"><label>Rotating messages (one per line)</label><textarea name="ticker">${esc((c.ticker || []).join("\n"))}</textarea></div><div class="fld"><label>Announcement bar <i>(optional, shows above the header)</i></label><input name="announce" value="${esc(c.announce || "")}" placeholder="e.g. Free delivery on orders over ৳2000 this week!"></div></div></div>
   <div class="card" hidden><div class="card-h"><h3>Deal of the Day</h3></div><div class="card-b row r2"><div class="fld"><label>Product</label><select name="deal">${P.map(x => `<option value="${esc(x.id)}" ${c.deal?.id === x.id ? "selected" : ""}>${esc(x.n)} — ${tk(x.p)}</option>`).join("")}</select></div><div class="fld"><label>Offer ends <i>(empty = midnight every day)</i></label><input type="datetime-local" name="ends" value="${esc(c.deal?.ends || "")}"></div></div></div>
   <div class="card"><div class="card-h"><h3>About us</h3></div><div class="card-b"><div class="fld"><label>About text <i>(empty = keep the current text)</i></label><textarea name="about" style="min-height:130px">${esc(c.about || "")}</textarea></div></div></div>
   ${(c.sections || []).length ? `<div class="card"><div class="card-h"><div><h3>Homepage sections</h3><p>Turn a section on or off, change its heading, and move it up or down</p></div></div><div class="card-b form">${c.sections.map((x, i) => `<div class="secblk" data-i="${i}"><div class="row r31" style="align-items:end"><div class="fld"><label>${esc(x.label)}</label><input name="sec_t_${i}" value="${esc(x.t || "")}" placeholder="Heading"></div><div class="fld"><label>Show · Move</label><div style="padding-top:6px;display:flex;gap:6px;align-items:center">${sw("sec_on_" + i, x.on)}<button type="button" class="btn w s" title="Move up" onclick="secMove(this,-1)">▲</button><button type="button" class="btn w s" title="Move down" onclick="secMove(this,1)">▼</button></div></div></div>${"s" in x ? `<div class="fld" style="margin-top:-6px"><input name="sec_s_${i}" value="${esc(x.s || "")}" placeholder="Small line under the heading"></div>` : ""}</div>`).join("")}</div></div>` : ""}
   <div><button class="btn">${ic("check")} Save homepage</button></div></form>`;
  $("#cmsf").onsubmit = async e => { e.preventDefault(); const F = new FormData(e.target); c.ticker = F.get("ticker").split("\n").map(s => s.trim()).filter(Boolean); c.announce = F.get("announce").trim(); c.deal = { id: F.get("deal"), ends: F.get("ends") }; c.about = F.get("about").trim(); (c.sections || []).forEach((x, i) => { x.on = F.get("sec_on_" + i) ? 1 : 0; x.t = (F.get("sec_t_" + i) || "").trim(); if ("s" in x) x.s = (F.get("sec_s_" + i) || "").trim() }); const so = [...document.querySelectorAll("#cmsf .secblk")].map(d => +d.dataset.i); if (c.sections && so.length === c.sections.length) c.sections = so.map(i => c.sections[i]); if (await save("site")) toast("Homepage saved ✓") };
}

/* ---------- admins & roles ---------- */
async function Admins(V) {
  title("Admin & Roles"); const j = await api("users"); const U = j.data || [];
  V.innerHTML = head("Admins & roles", "Give staff their own login with limited access", `<button class="btn" onclick="editUser()">${ic("plus")} Add admin</button>`) +
    `<div class="grid g3" style="margin-bottom:16px">${[["super", "Super Admin", "Everything, including admins, keys and passwords"], ["manager", "Manager", "Products, orders, banners, homepage, reports and settings (not admins or API keys)"], ["staff", "Staff", "Orders, courier, customers, products and stock only"]].map(r => `<div class="card card-b"><b>${r[1]}</b><p class="mu sm" style="margin:4px 0 0">${r[2]}</p></div>`).join("")}</div>
    <div class="card"><div class="tw"><table class="tbl"><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Last login</th><th>Action</th></tr></thead><tbody>${U.map(u => `<tr><td><b>${esc(u.name || u.u)}</b>${u.u === ME.u ? ' <span class="tag o">You</span>' : ""}</td><td>${esc(u.u)}</td><td><span class="tag v">${ROLE_NAME[u.role] || u.role}</span></td><td>${u.on ? '<span class="tag g">Active</span>' : '<span class="tag r">Blocked</span>'}</td><td class="mu sm">${u.last ? dt(u.last) : "—"}</td><td><div class="acts"><button onclick='editUser(${JSON.stringify(u).replace(/'/g, "&#39;")})'>${ic("edit")}</button>${u.u !== ME.u ? `<button class="dl" onclick="delUser('${esc(u.u)}')">${ic("trash")}</button>` : ""}</div></td></tr>`).join("")}</tbody></table></div></div>`;
}
function editUser(u) {
  const e = !!u; u = u || { u: "", name: "", role: "staff", on: 1 };
  modal(`<div class="mh"><h3>${e ? "Edit admin" : "Add admin"}</h3><button class="ic" onclick="closeModal()">✕</button></div><form class="mb form" id="uf"><div class="row r2"><div class="fld"><label>Name</label><input name="name" value="${esc(u.name)}"></div><div class="fld"><label>Username</label><input name="u" required value="${esc(u.u)}" ${e ? "readonly" : ""} pattern="[a-z0-9_.]{3,30}"></div></div><div class="row r3"><div class="fld"><label>Role</label><select name="role" ${u.u === ME.u ? "disabled" : ""}>${Object.keys(ROLE_NAME).map(r => `<option value="${r}" ${r === u.role ? "selected" : ""}>${ROLE_NAME[r]}</option>`).join("")}</select></div><div class="fld"><label>${e ? "New password <i>(empty = no change)</i>" : "Password (8+)"}</label><input name="pass" type="password" autocomplete="new-password" ${e ? "" : "required minlength=8"}></div><div class="fld"><label>Active</label><div style="padding-top:6px">${sw("on", u.on)}</div></div></div></form><div class="mf"><button class="btn w" onclick="closeModal()">Cancel</button><button class="btn" onclick="saveUser()">Save</button></div>`);
}
async function saveUser() { const F = new FormData($("#uf")); const j = await api("user_save", { u: F.get("u"), name: F.get("name"), role: F.get("role") || ME.role, pass: F.get("pass"), on: !!F.get("on") }); if (j.error) return toast(j.error); toast("Admin saved ✓"); closeModal(); route() }
async function delUser(u) { if (!confirm("Remove admin " + u + "?")) return; const j = await api("user_del", { u }); if (j.error) return toast(j.error); route() }

/* ---------- site settings ---------- */
async function Settings(V, tab = "store") {
  const S = await load("site", true); const T = SETTINGS.find(s => s[0] === tab) || SETTINGS[0]; title("Site Settings · " + T[1]);
  const sec = ["payment", "courier", "sms", "pixel", "seo"].includes(tab) && can("settings") ? (await api("secrets_get")).data || {} : {};
  const set = (o, p) => (S[p] = S[p] || {}, S[p]);
  const quick = `<span class="mu sm">Quick go:</span><a class="btn w s" href="#settings/pixel">${ic("target")} Meta Pixel</a><a class="btn w s" href="#settings/delivery">${ic("truck")} Shipping</a><a class="btn w s" href="#settings/payment">${ic("pay")} Payment</a>`;
  const crumb = `Dashboard › Site settings › <b>${T[1]}</b>`;
  const keyNote = (k) => sec[k] === "__set__" ? '<span class="tag g">Saved</span> <span class="hint">Leave empty to keep the current one</span>' : "";
  let body = "";
  const st = set(S, "store"), dl = set(S, "delivery"), py = set(S, "payment"), seo = set(S, "seo"), px = set(S, "pixel");
  if (tab === "store") body = `<div class="card"><div class="card-h"><div><h3>General store information</h3><p>Shown in the header, footer, contact section and invoices</p></div></div><div class="card-b form">
    <div class="row r2"><div class="fld"><label>Store name</label><input name="store.name" value="${esc(st.name || "Loom & Lustre")}"></div><div class="fld"><label>Tagline</label><input name="store.tagline" value="${esc(st.tagline || "")}"></div></div>
    <div class="row r3"><div class="fld"><label>Phone</label><input name="store.phone" value="${esc(st.phone || "")}"></div><div class="fld"><label>WhatsApp number <i>(with 880)</i></label><input name="store.whatsapp" value="${esc(st.whatsapp || "")}" placeholder="8801XXXXXXXXX"></div><div class="fld"><label>Email</label><input name="store.email" value="${esc(st.email || "")}"></div></div><div class="swrow"><div><b>Show WhatsApp on the website</b><small>Off = no WhatsApp button or links anywhere. Orders always come here to the admin panel. · বন্ধ থাকলে সাইটে কোথাও WhatsApp দেখাবে না</small></div>${sw("store.wa_on", +st.wa_on)}</div>
    <div class="row r2"><div class="fld"><label>Shop address</label><input name="store.address" value="${esc(st.address || "")}"></div><div class="fld"><label>Facebook page link</label><input name="store.facebook" value="${esc(st.facebook || "")}" placeholder="https://facebook.com/…"></div></div>
    <div class="row r2"><div class="fld"><label>Opening hours</label><input name="store.hours" value="${esc(st.hours || "")}"></div><div class="fld"><label>Google Map link <i>(optional)</i></label><input name="store.map" value="${esc(st.map || "")}"></div></div></div></div>`;
  if (tab === "delivery") body = `<div class="card"><div class="card-h"><div><h3>Delivery & shipping</h3><p>Charges are added at checkout automatically</p></div></div><div class="card-b form"><div class="row r3"><div class="fld"><label>Inside Dhaka (৳)</label><input type="number" name="delivery.inside" value="${dl.inside ?? 70}"></div><div class="fld"><label>Outside Dhaka (৳)</label><input type="number" name="delivery.outside" value="${dl.outside ?? 130}"></div><div class="fld"><label>Free delivery over (৳) <i>(0 = never)</i></label><input type="number" name="delivery.free_over" value="${dl.free_over ?? 0}"></div></div><div class="fld"><label>Delivery time note</label><input name="delivery.note" value="${esc(dl.note || "")}"></div><div class="row r2"><div class="fld"><label>1 US Dollar = how many Taka? <i>(for the ৳ / $ switch)</i></label><input type="number" step="0.01" name="delivery.usd" value="${dl.usd ?? 122}"></div><div class="fld"><label>International delivery note <i>(shown to visitors outside Bangladesh)</i></label><input name="delivery.intl" value="${esc(dl.intl || "")}" placeholder="We ship worldwide by DHL in 7 to 12 days. Message us for the charge."></div></div></div></div>`;
  if (tab === "payment") body = `<div class="card"><div class="card-h"><div><h3>Payment settings</h3><p>Choices the customer sees at checkout</p></div></div><div class="card-b form"><div class="swrow"><div><b>Cash on delivery</b><small>Customer pays the rider</small></div>${sw("payment.cod", py.cod !== 0)}</div><div class="row r2"><div class="fld"><label>bKash number <i>(empty = hide bKash)</i></label><input name="payment.bkash" value="${esc(py.bkash || "")}" placeholder="01XXXXXXXXX (Personal / Merchant)"></div><div class="fld"><label>Nagad number <i>(empty = hide Nagad)</i></label><input name="payment.nagad" value="${esc(py.nagad || "")}" placeholder="01XXXXXXXXX"></div></div><div class="row r2"><div class="fld"><label>Rocket number <i>(empty = hide Rocket)</i></label><input name="payment.rocket" value="${esc(py.rocket || "")}" placeholder="01XXXXXXXXXX (12 digit)"></div><div class="fld"><label>Upay number <i>(empty = hide Upay)</i></label><input name="payment.upay" value="${esc(py.upay || "")}" placeholder="01XXXXXXXXX"></div></div><div class="fld"><label>Instructions for mobile payment</label><input name="payment.note" value="${esc(py.note || "")}"></div></div></div><div class="card"><div class="card-h"><div><h3>Online payment (SSLCommerz)</h3><p>One account takes bKash, Nagad, Rocket, Upay and cards. Money goes to your bank.</p></div></div><div class="card-b form"><div class="note">1. Open a merchant account at sslcommerz.com (needs trade licence + bank account). 2. They email you a Store ID and Store password. 3. Paste them here, turn on "Show at checkout", and place one small test order. Without "Live" it runs in sandbox (test) mode.</div><div class="swrow"><div><b>Show "Pay online" at checkout</b><small>Orders stay unpaid until SSLCommerz confirms the payment</small></div>${sw("sec.ssl_on", +sec.ssl_on)}</div><div class="row r2"><div class="fld"><label>Store ID</label><input name="sec.ssl_store" value="${esc(sec.ssl_store || "")}" autocomplete="off"></div><div class="fld"><label>Store password</label><input name="sec.ssl_pass" type="password" autocomplete="new-password" placeholder="${sec.ssl_pass ? "••••••••" : ""}">${keyNote("ssl_pass")}</div></div><div class="swrow"><div><b>Live mode</b><small>Off = sandbox test account, no real money</small></div>${sw("sec.ssl_live", +sec.ssl_live)}</div></div></div>`;
  if (tab === "courier") body = `<div class="card"><div class="card-h"><div><h3>Steadfast courier</h3><p>Send orders to Steadfast from Orders or Courier Hub</p></div><button type="button" class="btn w s" onclick="sfBal(this)">Test connection</button></div><div class="card-b form"><div class="note">Get your API key and secret from the Steadfast merchant panel (API section). Test with one order first.</div><div class="row r2"><div class="fld"><label>API key</label><input name="sec.sf_key" value="${esc(sec.sf_key || "")}" autocomplete="off"></div><div class="fld"><label>Secret key</label><input name="sec.sf_secret" type="password" autocomplete="new-password" placeholder="${sec.sf_secret ? "••••••••" : ""}">${keyNote("sf_secret")}</div></div><div class="fld"><label>API base URL <i>(change only if Steadfast tells you)</i></label><input name="sec.sf_base" value="${esc(sec.sf_base || "https://portal.packzy.com/api/v1")}"></div></div></div>
  <div class="card" style="margin-top:16px"><div class="card-h"><div><h3>Pathao courier</h3><p>পাঠাও এর মার্চেন্ট API · Pathao Merchant panel › Developers API থেকে নিন</p></div><button type="button" class="btn w s" onclick="ptTest(this)">Test connection</button></div><div class="card-b form"><div class="note">Save first, then press Test connection. Store ID is the number of your pickup store in the Pathao merchant panel.</div><div class="row r2"><div class="fld"><label>Client ID</label><input name="sec.pt_client_id" value="${esc(sec.pt_client_id || "")}" autocomplete="off"></div><div class="fld"><label>Client secret</label><input name="sec.pt_client_secret" type="password" autocomplete="new-password" placeholder="${sec.pt_client_secret ? "••••••••" : ""}">${keyNote("pt_client_secret")}</div></div><div class="row r3"><div class="fld"><label>Login email</label><input name="sec.pt_user" value="${esc(sec.pt_user || "")}" autocomplete="off"></div><div class="fld"><label>Login password</label><input name="sec.pt_pass" type="password" autocomplete="new-password" placeholder="${sec.pt_pass ? "••••••••" : ""}">${keyNote("pt_pass")}</div><div class="fld"><label>Store ID</label><input name="sec.pt_store" value="${esc(sec.pt_store || "")}" inputmode="numeric"></div></div><div class="fld"><label>Test mode (sandbox)</label>${sw("sec.pt_sandbox", +sec.pt_sandbox)}</div></div></div>
  <div class="card" style="margin-top:16px"><div class="card-b"><b>Customer tracking · কাস্টমার ট্র্যাকিং</b><p class="mu sm" style="margin:6px 0 0">When an order is sent to Steadfast or Pathao (or you type a tracking ID by hand), the customer sees the live parcel status on the website's Track order page and order page. Status refreshes by itself every 15 minutes. অর্ডার কুরিয়ারে পাঠালে কাস্টমার সাইটের Track order পেজে নিজের পার্সেল কোথায় আছে দেখতে পারবে।</p></div></div>`;
  if (tab === "sms") body = `<div class="card"><div class="card-h"><div><h3>SMS notifications</h3><p>Works with any Bangladeshi SMS gateway (BulkSMSBD, Alpha SMS, SSL Wireless…)</p></div></div><div class="card-b form"><div class="fld"><label>Gateway URL</label><input name="sec.sms_url" placeholder="${sec.sms_url ? "•••••• (saved)" : "https://gateway.example/api?api_key=KEY&number={number}&message={message}"}" autocomplete="off">${keyNote("sms_url")}<span class="hint">Paste your gateway's "send SMS" link. Put <b>{number}</b> where the phone goes and <b>{message}</b> where the text goes.</span></div><div class="fld"><label>Your number for new-order alerts</label><input name="sec.sms_admin" value="${esc(sec.sms_admin || "")}" placeholder="01XXXXXXXXX"></div><div class="swrow"><div><b>SMS customer when an order is placed</b><small>Also alerts your number above</small></div>${sw("sec.sms_on_order", +sec.sms_on_order)}</div><div class="swrow"><div><b>SMS customer when the order status changes</b></div>${sw("sec.sms_on_status", +sec.sms_on_status)}</div><div class="filters"><input id="smsto" placeholder="Test number 01XXXXXXXXX"><button type="button" class="btn w s" onclick="api('sms_test',{to:$('#smsto').value}).then(j=>toast(j.error||(j.ok?'Test SMS sent ✓':'Failed: '+j.msg)))">Send test SMS</button></div></div></div>`;
  if (tab === "pixel") { const ps = can("dashboard") ? await api("stats") : {}; body = `<div class="card"><div class="card-b form"><div class="note g" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap"><div><b>● Server-side tracking ${sec.capi_token === "__set__" && px.id ? "active" : "not set up yet"}</b><br><span class="sm">Last 30 days: <b>${ps.capi?.events || 0}</b> events, ${ps.capi?.ok || 0} accepted by Meta</span></div></div>
    <div class="fld"><label>FACEBOOK PIXEL ID</label><input name="pixel.id" value="${esc(px.id || "")}" placeholder="15-16 digit number"><span class="hint">Enter your Meta Pixel ID to enable tracking on the website.</span></div>
    <div class="fld"><label>CONVERSIONS API ACCESS TOKEN</label><input name="sec.capi_token" type="password" autocomplete="new-password" placeholder="EAAxxxxxxxx…"><span class="hint">Needed for server-side tracking (works even with ad blockers). Make it in Meta Events Manager → Settings → Conversions API.</span>${keyNote("capi_token")}</div>
    <div class="fld"><label>TEST EVENT CODE <span class="tag">OPTIONAL</span></label><input name="sec.capi_test" value="${esc(sec.capi_test || "")}"><span class="hint">From Events Manager → Test events. Remove after testing.</span></div>
    <div class="box sm"><b>Tracked events:</b> PageView, ViewContent, Search, AddToCart, InitiateCheckout, Contact (WhatsApp/Call), Purchase.<br><b>Deduplication:</b> browser and server Purchase share the order number as event ID.<br><b>User matching:</b> phone, first + last name, district, country (all hashed), IP, browser, fbp/fbc cookies.</div></div></div>
    <div class="card" style="margin-top:16px"><div class="card-h"><div><h3>🛍 Product catalogue feed (Facebook / Instagram Shop)</h3><p>All live products update by themselves</p></div></div><div class="card-b form"><div class="fld"><label>Feed link</label><div style="display:flex;gap:8px"><input readonly id="feedU" value="${esc(location.origin + location.pathname.replace(/admin\/.*$/, "") + "feed.xml")}"><button type="button" class="btn w s" onclick="navigator.clipboard.writeText($('#feedU').value);toast('Copied ✓')">Copy</button></div></div>
    <div class="box sm" style="line-height:1.7"><b>কীভাবে লাগাবেন:</b><br>১. business.facebook.com → <b>Commerce Manager</b> → Catalogue বানান (E-commerce)।<br>২. Data sources → <b>Data feed</b> → "Use a URL" → উপরের লিংক বসান → প্রতিদিন (Daily) আপডেট বেছে নিন।<br>৩. Catalogue-এ এই Pixel যুক্ত করুন (Events → Connect)।<br>এরপর <b>Advantage+ catalogue ads</b> চালাতে পারবেন: যে যেটা দেখেছে, তাকে সেটাই দেখাবে। Instagram Shop-ও চালু করা যাবে।</div></div></div>` }
  if (tab === "seo") body = `<div class="card"><div class="card-h"><div><h3>Google SEO & meta tags</h3><p>For Google search and social media previews</p></div></div><div class="card-b form"><div class="fld"><label>Default meta title (SEO title)</label><input name="seo.title" value="${esc(seo.title || "")}" maxlength="70"><span class="hint">Best under 60 characters.</span></div><div class="fld"><label>Default meta description</label><textarea name="seo.desc" maxlength="170" style="min-height:70px">${esc(seo.desc || "")}</textarea></div><div class="fld"><label>Meta keywords</label><input name="seo.keys" value="${esc(seo.keys || "")}"></div><div class="row r2"><div class="fld"><label>Google Analytics 4 ID <i>(G-XXXXXXX)</i></label><input name="seo.ga" value="${esc(seo.ga || "")}"></div><div class="fld"><label>Google Search Console verification code</label><input name="seo.gsv" value="${esc(seo.gsv || "")}" placeholder="the content=\"…\" value"></div></div></div></div>
    <div class="card" style="margin-top:16px"><div class="card-h"><div><h3>✦ AI copilot & copywriter</h3><p>Product descriptions and SEO text</p></div></div><div class="card-b form"><div class="note" style="background:#f6efff;color:#4c1d95">The built-in writer always works without a key. Add a free Google Gemini API key (from Google AI Studio) for smarter AI writing.</div><div class="fld"><label>Google Gemini API key <i>(optional)</i></label><input name="sec.gemini_key" type="password" autocomplete="new-password" placeholder="AIza…">${keyNote("gemini_key")}</div></div></div>`;
  if (tab === "security") { const a = can("settings") ? await api("stats") : {}; body = `<div class="card"><div class="card-h"><h3>Change my password</h3></div><div class="card-b form"><div class="row r3"><div class="fld"><label>Current password</label><input type="password" id="op" autocomplete="current-password"></div><div class="fld"><label>New password (8+)</label><input type="password" id="np" autocomplete="new-password"></div><div class="fld"><label>&nbsp;</label><button type="button" class="btn" onclick="api('pass',{old:$('#op').value,new:$('#np').value}).then(j=>toast(j.error||'Password changed ✓'))">Change password</button></div></div><div class="note y">Security built in: passwords are stored encrypted (bcrypt), login is locked after 8 wrong tries, every change needs a session token, and order data cannot be opened from the web. Forgot the super admin password? Delete <b>reset-admin.txt</b> in cPanel and set up again.</div></div></div>
    ${(a.audit || []).length ? `<div class="card" style="margin-top:16px"><div class="card-h"><h3>Recent admin activity</h3></div><div class="tw"><table class="tbl"><tbody>${a.audit.map(x => `<tr><td class="mu sm">${dt(x.t)}</td><td><b>${esc(x.u)}</b></td><td>${esc(x.w)}</td></tr>`).join("")}</tbody></table></div></div>` : ""}` }
  V.innerHTML = head(T[1], "", quick, crumb) + `<form id="sf" class="form">${body}${tab !== "security" ? `<div><button class="btn dk">${ic("check")} Save ${T[1]}</button></div>` : ""}</form>`;
  $("#sf").onsubmit = async e => {
    e.preventDefault(); const F = new FormData(e.target), secOut = {}; let touchSite = false;
    for (const el of e.target.elements) { if (!el.name) continue; const [grp, key] = el.name.split("."); let v = el.type === "checkbox" ? (el.checked ? 1 : 0) : el.value.trim(); if (el.type === "number") v = +v || 0;
      if (grp === "sec") { if (el.type === "password" && v === "") continue; secOut[key] = v } else { (S[grp] = S[grp] || {})[key] = v; touchSite = true } }
    if (touchSite && !(await save("site"))) return;
    if (Object.keys(secOut).length) { const j = await api("secrets_put", { data: secOut }); if (j.error) return toast(j.error) }
    toast("Saved ✓"); route();
  };
}

/* ---------- Ask AI (top bar) ---------- */
function askAI() {
  modal(`<div class="mh"><h3>✦ Ask AI</h3><button class="ic" onclick="closeModal()">✕</button></div><div class="mb form"><p class="mu" style="margin:0">Quick help for your shop. With a Gemini key (Site Settings › Google SEO) it uses Google AI; otherwise it gives built-in tips.</p>
   <div class="chips">${["Write a Facebook post for an Eid saree offer", "Ideas to sell more this month", "Write an SEO description for my fashion shop", "Reply to a customer asking about delivery time"].map(s => `<button type="button" class="chip" onclick="$('#aiq').value=this.textContent">${s}</button>`).join("")}</div>
   <textarea id="aiq" placeholder="Ask anything about your shop…"></textarea><div><button class="btn vi" onclick="runAI(this)">✦ Ask</button></div><div id="aia" class="box" hidden style="white-space:pre-wrap"></div></div>`);
}
async function runAI(b) {
  const q = $("#aiq").value.trim(); if (!q) return; b.disabled = true; const j = await api("ai", { prompt: "You help an online fashion and beauty shop in Bangladesh called " + (((DB.site || {}).store || {}).name || "Loom & Lustre") + " (women, men and kids fashion, shoes, bags, watches, jewellery, home decor, makeup and skincare from many brands; orders on the website, cash on delivery). Answer briefly in simple English.\n\n" + q }); b.disabled = false;
  const S = (DB.site || {}).store || {};
  const fallback = /facebook|post/i.test(q) ? `✨ Eid offer at ${S.name || "Loom & Lustre"}!\nSarees, three piece, panjabi and more from top brands.\n🚚 Delivery all over Bangladesh · 💵 Cash on delivery\n🛒 Order on our website: ${location.origin}\n#LoomAndLustre #EidCollection #Bangladesh`
    : /seo/i.test(q) ? `${S.name || "Loom & Lustre"} is an online fashion and beauty shop in Bangladesh. Buy sarees, three piece, panjabi, westernwear, shoes, bags, watches, jewellery, makeup and skincare from top brands with fast delivery and cash on delivery all over the country.`
    : /delivery/i.test(q) ? `Thank you for your message! Inside Dhaka we deliver in 1-2 days and outside Dhaka in 2-4 days. Cash on delivery is available. – ${S.name || "Loom & Lustre"}`
    : `Ideas:\n• Make a combo (saree + jewellery, panjabi + shoes) at a special price\n• Post real customer photos on Facebook every week\n• Add a "Flash sale" badge to 3-4 products and pin them in a collection\n• Send an SMS to repeat buyers when their favourite item is back in stock`;
  $("#aia").hidden = false; $("#aia").textContent = j.text || fallback;
}

boot();

/* brand list for the product form: brands already used + the store's brand list (v1.9 multi-brand) */
const LL_BRAND_LIST = ["Loom & Lustre","Nike","Adidas","Puma","Reebok","Skechers","New Balance","Converse","Under Armour","Levi's","H&M","Zara","Mango","Forever 21","Tommy Hilfiger","Lacoste","U.S. Polo Assn.","Uniqlo","Charles & Keith","Aldo","Steve Madden","Casio","Fossil","Daniel Wellington","Ray-Ban","Fastrack","Maybelline","L'Oréal Paris","MAC","The Body Shop","Nivea","Lakmé","Huda Beauty","JBL","Sony","Anker","Baseus","Xiaomi","boAt","Oraimo","Aarong","Yellow","Ecstasy","Richman","Infinity","Sailor","Le Reve","Cats Eye","Dorjibari","Sara Lifestyle","Rang Bangladesh","Kay Kraft","Anjan's","Twelve","Easy Fashion","Bata","Apex","Bay Emporium","Lotto","Otobi","Hatil","Jatra","Gucci","Michael Kors","Coach","Prada","Swarovski","Tissot","Rado"];
function brandNames() { const set = new Set(); Object.values(DB.products || {}).forEach(L => (L || []).forEach(x => { if (x && x.b) set.add(x.b); })); LL_BRAND_LIST.forEach(b => set.add(b)); return [...set].sort((a, b) => a.localeCompare(b)); }

/* pages a banner can be shown on (v1.9.1) */
function banPages() { if (STORE === "luxe") { const X = [["luxe", "Luxe store top photo"]]; (DB.categories || []).filter(c => isLxK(c.k)).forEach(c => X.push(["c/" + c.k, "Luxe category: " + c.name])); return X } const L = [["", "Homepage (slider)"], ["all/women", "Women page"], ["all/men", "Men page"], ["all/kids", "Kids page"], ["all/home", "Home Decor page"], ["all/beauty", "Beauty page"], ["sale", "Sale page"], ["new", "New In page"], ["shop", "All products page"], ["brands", "All brands page"]]; (DB.categories || []).filter(c => !isLxK(c.k)).forEach(c => L.push(["c/" + c.k, "Category: " + c.name])); return L; }

/* ---------- coupons (v1.9.1) ---------- */
async function Coupons(V) {
  title("Coupons"); const C = await load("coupons", true);
  const txt = c => (c.type === "flat" ? "৳" + c.value + " off" : c.value + "% off") + (c.max && c.type !== "flat" ? " up to ৳" + c.max : "") + (c.min ? " on orders over ৳" + c.min : "");
  V.innerHTML = head("Coupons", "Discount codes for customers. Public codes show on product pages and as a green “Get it for ৳…” line on cards. Hidden codes work only if you share them (Facebook, SMS). কুপন কোড বানান, চেকআউটে কাস্টমার কোড দিলে দাম কমে যাবে।", `<button class="btn" onclick="editCp(-1)">${ic("plus")} Add coupon</button>`) +
    (C.length ? `<div class="card"><table class="tbl"><thead><tr><th>Code</th><th>Offer</th><th>Ends</th><th>Shown</th><th>Status</th><th></th></tr></thead><tbody>${C.map((c, i) => `<tr><td><b style="letter-spacing:.05em">${esc(c.code)}</b>${c.note ? `<br><small class="mu">${esc(c.note)}</small>` : ""}</td><td>${esc(txt(c))}</td><td>${c.ends || "No end"}</td><td>${c.hidden ? "Hidden (secret)" : "Public"}</td><td>${c.on ? '<span class="pill ok">On</span>' : '<span class="pill">Off</span>'}</td><td class="acts"><button onclick="editCp(${i})">${ic("edit")}</button><button class="dl" onclick="delCp(${i})">${ic("trash")}</button></td></tr>`).join("")}</tbody></table></div>` : `<div class="card empty">No coupons yet. Add one, for example WELCOME10 for 10% off.</div>`);
}
function editCp(i) {
  const c = i > -1 ? DB.coupons[i] : { code: "", type: "pct", value: 10, min: 0, max: 0, on: 1, hidden: 0, ends: "", note: "" };
  modal(`<div class="mh"><h3>${i > -1 ? "Edit" : "Add"} coupon</h3><button class="ic" onclick="closeModal()">✕</button></div><form class="mb form" id="cpf"><div class="row r2"><div class="fld"><label>Code * (letters and numbers)</label><input name="code" value="${esc(c.code)}" placeholder="WELCOME10" style="text-transform:uppercase" maxlength="30"></div><div class="fld"><label>Type</label><select name="type"><option value="pct" ${c.type !== "flat" ? "selected" : ""}>Percent off (%)</option><option value="flat" ${c.type === "flat" ? "selected" : ""}>Fixed amount off (৳)</option></select></div></div><div class="row r2"><div class="fld"><label>Discount value *</label><input name="value" type="number" min="1" value="${c.value}"></div><div class="fld"><label>Most it can take off (৳, 0 = no limit)</label><input name="max" type="number" min="0" value="${c.max}"></div></div><div class="row r2"><div class="fld"><label>Minimum order (৳, 0 = any)</label><input name="min" type="number" min="0" value="${c.min}"></div><div class="fld"><label>Last day (empty = never ends)</label><input name="ends" type="date" value="${esc(c.ends || "")}"></div></div><div class="fld"><label>Short note (shown when the code does not apply)</label><input name="note" value="${esc(c.note || "")}" placeholder="e.g. For first order"></div><div class="row r2"><div class="fld"><label>Active</label>${sw("on", c.on)}</div><div class="fld"><label>Secret code (do not show on site)</label>${sw("hidden", c.hidden)}</div></div></form><div class="mf"><button class="btn w" onclick="closeModal()">Cancel</button><button class="btn" onclick="saveCp(${i})">Save</button></div>`);
}
async function saveCp(i) { const F = new FormData($("#cpf")); const c = { code: F.get("code").trim().toUpperCase(), type: F.get("type"), value: +F.get("value") || 0, max: +F.get("max") || 0, min: +F.get("min") || 0, ends: F.get("ends") || "", note: F.get("note").trim(), on: F.get("on") ? 1 : 0, hidden: F.get("hidden") ? 1 : 0 }; if (!/^[A-Z0-9_-]{3,30}$/.test(c.code)) return toast("Code: 3 to 30 letters or numbers"); if (c.value < 1) return toast("Add the discount value"); if (c.type === "pct" && c.value > 90) return toast("Percent can be at most 90"); if (DB.coupons.some((x, k) => k !== i && x.code === c.code)) return toast("This code already exists"); if (i > -1) DB.coupons[i] = c; else DB.coupons.push(c); if (await save("coupons")) { toast("Coupon saved ✓"); closeModal(); route() } }
async function delCp(i) { if (!confirm("Delete this coupon?")) return; DB.coupons.splice(i, 1); if (await save("coupons")) route() }

/* ---------- CSV bulk import (v1.9.1) ---------- */
function parseCSV(t) {
  t = t.replace(/^﻿/, ""); const rows = []; let row = [], f = "", q = false;
  const d = (t.split("\n")[0].split(";").length > t.split("\n")[0].split(",").length) ? ";" : ",";
  for (let i = 0; i < t.length; i++) { const c = t[i];
    if (q) { if (c === '"') { if (t[i + 1] === '"') { f += '"'; i++ } else q = false } else f += c }
    else if (c === '"') q = true; else if (c === d) { row.push(f); f = "" } else if (c === "\n" || c === "\r") { if (c === "\r" && t[i + 1] === "\n") i++; row.push(f); f = ""; if (row.some(x => x.trim() !== "")) rows.push(row); row = [] } else f += c }
  row.push(f); if (row.some(x => x.trim() !== "")) rows.push(row);
  const h = (rows.shift() || []).map(x => x.trim().toLowerCase());
  return rows.map(r => Object.fromEntries(h.map((k, i) => [k, (r[i] || "").trim()])));
}
const CSV_COLS = ["sku", "name", "category", "brand", "price", "mrp", "stock", "sizes", "colours", "material", "occasion", "pattern", "images", "short", "description", "tags"];
function csvSample() {
  const ex = [["LL-1001", "Pink Floral Cotton Kurti", "Ethnic Wear", "Aarong", "1890", "2490", "25", "S, M, L, XL", "Pink", "Cotton", "Festive", "Floral", "https://example.com/kurti-1.jpg | https://example.com/kurti-2.jpg", "Soft cotton kurti with floral print", "A light cotton kurti for daily and festive wear.", "kurti, eid"], ["LL-1002", "Men Black Leather Belt", "Belts", "Apex", "990", "1290", "40", "", "Black", "Leather", "Work", "Solid", "", "", "", ""]];
  const q = v => /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v;
  const csv = [CSV_COLS, ...ex].map(r => r.map(q).join(",")).join("\n");
  const a = document.createElement("a"); a.href = URL.createObjectURL(new Blob(["﻿" + csv], { type: "text/csv" })); a.download = "products-sample.csv"; a.click();
}
function csvModal() {
  modal(`<div class="mh"><h3>Import products from CSV</h3><button class="ic" onclick="closeModal()">✕</button></div><div class="mb form"><div class="note">Make the sheet in Excel or Google Sheets, then <b>File › Download › CSV</b>. One product per row. Needed: <b>name</b> and <b>price</b>. Optional: ${CSV_COLS.filter(c => c !== "name" && c !== "price").map(c => `<code>${c}</code>`).join(" ")}. Put many photo links in one cell with <b>|</b> between them. A new category name makes a new category. Same <b>sku</b> again = update that product.<br><br>এক্সেল বা গুগল শিটে বানিয়ে CSV হিসেবে ডাউনলোড করে এখানে দিন। এক লাইনে একটা প্রোডাক্ট। ছবির লিংক দিলে পরে "Copy photos + make fast" চাপুন, ছবি আপনার সার্ভারে চলে আসবে।</div><button type="button" class="btn w s" onclick="csvSample()">${ic("down")} Download sample file</button><div class="fld"><label>Choose CSV file</label><input type="file" accept=".csv,text/csv" onchange="csvRead(this.files[0])"></div><div id="csvPrev"></div></div><div class="mf"><button class="btn w" onclick="closeModal()">Cancel</button><button class="btn" id="csvGo" disabled onclick="csvGo(this)">Import</button></div>`, true);
}
let CSV_ROWS = [];
function csvRead(f) {
  if (!f) return; const r = new FileReader();
  r.onload = () => { CSV_ROWS = parseCSV(String(r.result)); const ok = CSV_ROWS.filter(x => (x.name || x.title) && +(String(x.price || "").replace(/[^0-9]/g, ""))); $("#csvGo").disabled = !ok.length;
    $("#csvPrev").innerHTML = `<p><b>${CSV_ROWS.length}</b> rows found · <b>${ok.length}</b> ready${CSV_ROWS.length - ok.length ? ` · <span style="color:#c0392b">${CSV_ROWS.length - ok.length} without name or price (will be skipped)</span>` : ""}</p><div class="tw"><table class="tbl"><thead><tr><th>Name</th><th>Category</th><th>Brand</th><th>Price</th><th>Photos</th></tr></thead><tbody>${CSV_ROWS.slice(0, 8).map(x => `<tr><td>${esc(x.name || x.title || "—")}</td><td>${esc(x.category || "")}</td><td>${esc(x.brand || "")}</td><td>${esc(x.price || "")}</td><td>${(x.images || x.image || "").split(/[|;]/).filter(Boolean).length}</td></tr>`).join("")}</tbody></table></div>${CSV_ROWS.length > 8 ? `<p class="mu sm">…and ${CSV_ROWS.length - 8} more</p>` : ""}`; };
  r.readAsText(f);
}
async function csvGo(b) {
  b.disabled = true; b.textContent = "Importing…"; let add = 0, upd = 0, skip = [], cats = [];
  for (let i = 0; i < CSV_ROWS.length; i += 500) { const j = await api("import_csv", { rows: CSV_ROWS.slice(i, i + 500) }); if (j.error) { toast(j.error); b.disabled = false; b.textContent = "Import"; return } add += j.added; upd += j.updated; skip = skip.concat(j.skipped.map(n => n + i)); cats = cats.concat(j.new_cats) }
  closeModal(); toast(`Done ✓ ${add} added, ${upd} updated`); alert(`Import finished\n\nAdded: ${add}\nUpdated: ${upd}${skip.length ? "\nSkipped rows (no name or price): " + skip.slice(0, 30).join(", ") : ""}${cats.length ? "\nNew categories made: " + cats.join(", ") + "\n(Open Categories to add a photo for each.)" : ""}\n\nIf you used photo links, press "Copy photos + make fast" now.`); DB.products = null; route();
}

/* ---------- seller applications (v1.9.1) ---------- */
/* v2.0.23: unfinished checkouts. Customer typed name + phone at checkout but did not place the order: call them. */
async function Incomplete(V) {
  title("Incomplete orders"); const j = await api("drafts", null); const L = j.data || [];
  const st = { new: ["কল করা বাকি", "#b45309", "#fff6cc"], called: ["কল করা হয়েছে", "#1d4ed8", "#e8f0ff"], done: ["অর্ডার হয়েছে", "#15803d", "#e7f7ec"] };
  const ago = t => { const m = Math.max(0, Math.round((Date.now() / 1000 - t) / 60)); return m < 60 ? m + " মিনিট আগে" : m < 1440 ? Math.round(m / 60) + " ঘণ্টা আগে" : Math.round(m / 1440) + " দিন আগে" };
  const wa = d => "https://wa.me/88" + d.phone + "?text=" + encodeURIComponent("Hi " + (d.name || "") + ", this is Loom & Lustre. You were ordering " + d.items.map(i => i.name).join(", ") + ". Can we help you finish the order?");
  V.innerHTML = head("Incomplete orders · অসম্পূর্ণ অর্ডার", "যারা চেকআউটে নাম আর নম্বর লিখেছে কিন্তু অর্ডার দেয়নি। কল করুন, অর্ডার নিয়ে নিন। অর্ডার দিলে নিজে থেকেই তালিকা থেকে সরে যায়। ৩০ দিন পরে মুছে যায়।") +
    (L.length ? `<div class="card"><div class="tw"><table class="tbl"><thead><tr><th>কবে</th><th>কাস্টমার</th><th>ঠিকানা</th><th>যা কিনতে চেয়েছিল</th><th>মোট</th><th>অবস্থা</th><th></th></tr></thead><tbody>${L.map(d => { const s = st[d.status] || st.new; return `<tr style="${d.status === "new" ? "background:#fffbea" : ""}"><td class="sm"><b>${ago(d.ts)}</b><br><span class="mu">${dt(d.ts)}</span></td>
      <td><b>${esc(d.name || "—")}</b><br><a href="tel:${esc(d.phone)}">${esc(d.phone)}</a><div style="display:flex;gap:6px;margin-top:6px"><a class="btn s" href="tel:${esc(d.phone)}">${ic("phone")} Call</a><a class="btn w s" target="_blank" href="${wa(d)}">WhatsApp</a></div>${d.last_order ? `<span class="mu sm">আগের অর্ডার: ${esc(d.last_order.code)}</span>` : ""}</td>
      <td class="sm">${esc([d.address, d.thana, d.district].filter(Boolean).join(", ") || "—")}</td>
      <td class="sm">${d.items.map(i => `${esc(i.name)}${i.shade ? ` <span class="mu">(${esc(i.shade)})</span>` : ""} × ${i.qty}`).join("<br>")}</td>
      <td><b>${tk(d.value)}</b></td>
      <td><span class="pill" style="background:${s[2]};color:${s[1]}">${s[0]}</span></td>
      <td><select onchange="api('draft_set',{id:${d.id},status:this.value}).then(()=>route())"><option value="new"${d.status === "new" ? " selected" : ""}>কল করা বাকি</option><option value="called"${d.status === "called" ? " selected" : ""}>কল করা হয়েছে</option><option value="done"${d.status === "done" ? " selected" : ""}>অর্ডার হয়েছে</option></select><button class="btn w s" style="margin-top:6px" onclick="if(confirm('Delete?'))api('draft_set',{id:${d.id},del:1}).then(()=>route())">${ic("trash")}</button></td></tr>` }).join("")}</tbody></table></div></div>` : `<div class="card card-b empty">এখনো কোনো অসম্পূর্ণ অর্ডার নেই। কেউ চেকআউটে নম্বর লিখে অর্ডার না দিলে এখানে দেখাবে।</div>`);
}

async function Sellers(V) {
  title("Seller applications"); const j = await api("partners", null); const L = j.data || [];
  const st = { new: "New", talking: "Talking", approved: "Approved", rejected: "Not now" };
  V.innerHTML = head("Seller applications", "Brands who applied from the “Sell with us” page. Call them, then set the status. যারা আপনার সাইটে বিক্রি করতে চায়, তাদের আবেদন এখানে আসে।") +
    (L.length ? `<div class="card"><div class="tw"><table class="tbl"><thead><tr><th>Brand</th><th>Contact</th><th>Sells</th><th>Link / note</th><th>Date</th><th>Status</th><th></th></tr></thead><tbody>${L.map(p => `<tr><td><b>${esc(p.brand)}</b><br><span class="mu sm">${esc(p.city || "")} · ${esc(p.items || "")} products</span></td><td>${esc(p.name)}<br><a href="tel:${esc(p.phone)}">${esc(p.phone)}</a>${p.email ? `<br><a href="mailto:${esc(p.email)}">${esc(p.email)}</a>` : ""}</td><td class="sm">${esc(p.cats || "")}</td><td class="sm">${p.link ? `<a href="${esc(/^https?:/.test(p.link) ? p.link : "https://" + p.link)}" target="_blank" rel="noopener">${esc(p.link)}</a><br>` : ""}${esc(p.msg || "")}</td><td class="mu sm">${esc(p.created || "")}</td><td><select onchange="api('partner_set',{id:${+p.id},status:this.value}).then(()=>toast('Saved ✓'))">${Object.entries(st).map(([k, t]) => `<option value="${k}" ${p.status === k ? "selected" : ""}>${t}</option>`).join("")}</select></td><td class="acts"><button class="dl" onclick="if(confirm('Delete this application?'))api('partner_set',{id:${+p.id},del:1}).then(()=>route())">${ic("trash")}</button></td></tr>`).join("")}</tbody></table></div></div>` : `<div class="card empty">No applications yet. Share your “Sell with us” page: ${esc(location.origin + location.pathname.replace(/admin\/?.*$/, "sell"))}</div>`);
}

function secMove(b, d) { const r = b.closest(".secblk"), o = d < 0 ? r.previousElementSibling : r.nextElementSibling; if (!o || !o.classList.contains("secblk")) return; d < 0 ? r.parentNode.insertBefore(r, o) : r.parentNode.insertBefore(o, r); r.scrollIntoView({ block: "nearest" }) }

/* ---------- v2.0.9 photo fitter ----------
   Every upload place says which size is best. After choosing a photo the owner sees it inside the exact frame
   the shop uses, can drag / zoom it, and the browser cuts + resizes it before upload (so every photo fits). */
const FIT = {
  product: [4, 5, 1600, "Best size: 1600 × 2000 px (4:5, tall). Keep the product in the middle with a little space around it."],
  cat: [4, 5, 1200, "Best size: 1200 × 1500 px (4:5, tall). Keep the subject in the middle."],
  hero: [16, 5, 1600, "Homepage slider. Best size: 1600 × 500 px (wide). Words sit on the left, so keep the model or product in the middle or right. Phones show only the middle part."],
  page: [20, 7, 1600, "Page banner. Best size: 1600 × 560 px (wide). Words sit on the left, so keep the subject in the middle or right."],
  luxe: [12, 5, 1600, "Luxe store top photo. Best size: 1600 × 670 px (wide). Words sit at the bottom centre, so keep faces and the product in the upper middle."]
};
function banK(v) { return !v ? "hero" : v === "luxe" ? "luxe" : "page"; }
function banR(v) { const f = FIT[banK(v)]; return f[0] + "/" + f[1]; }
function fitHint(k) { return `<div class="fit-h">📐 ${esc(FIT[k][3])} <b>Any photo works:</b> it is cut to this shape automatically and you can move it before it is saved.<br>যেকোনো ছবি দিন, নিজে থেকে মাপমতো কেটে নেবে; সেভের আগে টেনে সরিয়ে ঠিক করতে পারবেন।</div>`; }
function fitFile(file, k) {
  const [rw, rh, maxW] = FIT[k];
  return new Promise(res => {
    const url = URL.createObjectURL(file), im = new Image();
    im.onerror = () => { URL.revokeObjectURL(url); toast("This file is not a photo"); res(null) };
    im.onload = () => {
      const o = document.createElement("div"); o.className = "fit-o";
      o.innerHTML = `<div class="fit-b"><h3>Adjust the photo</h3><p class="mu sm">Drag the photo to move it. Use the slider to zoom. The frame shows exactly what the shop will show.</p><div class="fit-f" style="aspect-ratio:${rw}/${rh};width:min(100%,calc(58vh * ${rw} / ${rh}))"><img src="${url}" alt="" draggable="false"></div><label class="fit-z">Zoom <input type="range" min="1" max="3" step="0.01" value="1"></label><p class="mu sm fit-i"></p><div class="fit-a"><button type="button" class="btn w" data-x>Cancel</button><button type="button" class="btn" data-ok>✓ Use this photo</button></div></div>`;
      document.body.appendChild(o);
      const F = o.querySelector(".fit-f"), I = F.querySelector("img"), Z = o.querySelector("input");
      const fw = F.clientWidth, fh = F.clientHeight, base = Math.max(fw / im.naturalWidth, fh / im.naturalHeight);
      let z = 1, x = 0, y = 0;
      const clamp = () => { const w = im.naturalWidth * base * z, h = im.naturalHeight * base * z; x = Math.min(0, Math.max(fw - w, x)); y = Math.min(0, Math.max(fh - h, y)); I.style.width = w + "px"; I.style.height = h + "px"; I.style.transform = `translate(${x}px,${y}px)` };
      x = (fw - im.naturalWidth * base) / 2; y = (fh - im.naturalHeight * base) / 2; clamp();
      const cw = Math.round(fw / base), small = cw < maxW * 0.6;
      o.querySelector(".fit-i").textContent = `Your photo: ${im.naturalWidth} × ${im.naturalHeight} px.` + (small ? " It is a bit small, it may look soft on big screens." : "");
      Z.oninput = () => { const cx = fw / 2 - x, cy = fh / 2 - y, nz = +Z.value; x = fw / 2 - cx * nz / z; y = fh / 2 - cy * nz / z; z = nz; clamp() };
      let d = null;
      F.onpointerdown = e => { d = [e.clientX - x, e.clientY - y]; F.setPointerCapture(e.pointerId) };
      F.onpointermove = e => { if (!d) return; x = e.clientX - d[0]; y = e.clientY - d[1]; clamp() };
      F.onpointerup = F.onpointercancel = () => { d = null };
      const done = v => { o.remove(); URL.revokeObjectURL(url); res(v) };
      o.querySelector("[data-x]").onclick = () => done(null);
      o.querySelector("[data-ok]").onclick = () => {
        const s = base * z, sx = -x / s, sy = -y / s, sw = fw / s, sh = fh / s;
        const W = Math.min(maxW, Math.round(sw)), H = Math.round(W * rh / rw), c = document.createElement("canvas"); c.width = W; c.height = H;
        const g = c.getContext("2d"); g.fillStyle = "#fff"; g.fillRect(0, 0, W, H); g.imageSmoothingQuality = "high"; g.drawImage(im, sx, sy, sw, sh, 0, 0, W, H);
        c.toBlob(b => done(b), "image/jpeg", 0.9);
      };
    };
    im.src = url;
  });
}
async function upFit(file, k) {
  if (!file) return null;
  if (/gif/i.test(file.type)) return upFile(file);
  const b = await fitFile(file, k); if (!b) return null;
  return upFile(new File([b], (file.name || "photo").replace(/\.\w+$/, "") + ".jpg", { type: "image/jpeg" }));
}
