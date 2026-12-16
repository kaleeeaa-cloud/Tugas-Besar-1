const ROLES = {
  admin: {
    n: "Administrator",
    d: "Kelola data & pengguna",
    v: ["dash", "master", "orders", "monitor", "qc", "report"]
  },
  manager: {
    n: "Production Manager",
    d: "Awasi aktivitas produksi",
    v: ["dash", "orders", "monitor", "report"]
  },
  operator: {
    n: "Production Operator",
    d: "Catat perkembangan produksi",
    v: ["dash", "monitor"]
  },
  qc: {
    n: "Quality Control",
    d: "Periksa kualitas produk",
    v: ["dash", "qc", "report"]
  }
};
//Di sinilah hampir seluruh tampilan web dirakit secara dinamis lewat JavaScript (konsep Single Page Application sederhana).Setiap kali kamu klik peran (Administrator, Production Manager, dll.) atau pindah tab menu (Dashboard, Data Master, Perintah Produksi), halaman tidak memuat ulang (refresh) dari nol—melainkan script.js yang mengganti isi di dalam <div id="root"> secara instan sambil mengambil data terbaru dari backend (api/state).
const VN = {
  dash: "Dashboard",
  master: "Data Master",
  orders: "Perintah Produksi",
  monitor: "Monitoring Produksi",
  qc: "Quality Control",
  report: "Laporan Produksi"
};

let S = { products: [], machines: [], operators: [], orders: [] },
    user = null,
    view = "dash";

const $ = s => document.querySelector(s);

const api = async (path, method = "GET", body = null) => {
  const response = await fetch(`${window.MAYORA_API}/${path}`, {
    method,
    headers: body ? { "Content-Type": "application/json" } : {},
    body: body ? JSON.stringify(body) : undefined
  });
  const data = await response.json();
  if (!response.ok) throw new Error(data.error || "Permintaan ke server gagal");
  return data;
};

async function update(work, render) {
  try {
    await work();
    S = await api("state");
    render();
    return true;
  } catch (error) {
    toast(error.message || "Permintaan ke server gagal");
    return false;
  }
}

const esc = t => String(t).replace(/[&<>"]/g, c => ({
  "&": "&amp;",
  "<": "&lt;",
  ">": "&gt;",
  '"': "&quot;"
}[c]));

const SL = {
  Pending: "Pending",
  InProgress: "In Progress",
  QC: "Quality Check",
  Completed: "Completed"
};

const badge = s => `<span class="badge ${s}">${SL[s]}</span>`;

const pct = (a, b) => b ? Math.min(100, Math.round(a / b * 100)) : 0;

const bar = (a, b) => `<div class="bar"><i style="width:${pct(a, b)}%"></i></div><small>${a}/${b} (${pct(a, b)}%)</small>`;

function toast(m) {
  const t = $("#toast");
  t.textContent = m;
  t.style.display = "block";
  clearTimeout(toast.h);
  toast.h = setTimeout(() => t.style.display = "none", 2200);
}

function login() {
  $("#root").innerHTML = `
    <div class="login">
      <div class="lcard">
        <div class="logo">MAY<span>O</span>RA</div>
        <div class="sub">Manufacturing Production Monitoring System</div>
        <p style="margin:0 0 14px;font-size:14px">Pilih peran untuk simulasi:</p>
        <div class="roles">
          ${Object.entries(ROLES).map(([k, r]) => `
            <button class="role" data-r="${k}">
              <b>${r.n}</b>
              <small>${r.d}</small>
            </button>
          `).join("")}
        </div>
      </div>
    </div>
  `;

  document.querySelectorAll(".role").forEach(b => b.onclick = () => {
    user = b.dataset.r;
    view = "dash";
    shell();
  });
}

async function shell() {
  try {
    S = await api("state");
  } catch (error) {
    toast(error.message || "Tidak dapat terhubung ke server");
    return;
  }

  const r = ROLES[user];
  $("#root").innerHTML = `
    <div class="app">
      <aside>
        <div class="logo">MAY<span>O</span>RA</div>
        ${r.v.map(v => `<button class="nav ${v === view ? "on" : ""}" data-v="${v}">${VN[v]}</button>`).join("")}
        <div class="who">
          Masuk sebagai<br>
          <b>${r.n}</b><br>
          <button id="out">Keluar</button>
        </div>
      </aside>
      <main>
        <div class="top">
          <div>
            <h2>${VN[view]}</h2>
            <p>Mayora · ${r.n}</p>
          </div>
          <div id="act"></div>
        </div>
        <div id="c"></div>
      </main>
    </div>
  `;

  document.querySelectorAll(".nav").forEach(b => b.onclick = () => {
    view = b.dataset.v;
    shell();
  });

  $("#out").onclick = () => {
    user = null;
    login();
  };

  ({ dash, master, orders, monitor, qc, report })[view]();
}

function dash() {
  const o = S.orders,
        sum = k => o.reduce((a, x) => a + x[k], 0);
  const cnt = s => o.filter(x => x.status === s).length;

  $("#c").innerHTML = `
    <div class="grid">
      <div class="stat"><small>Total Perintah</small><b>${o.length}</b></div>
      <div class="stat"><small>Sedang Berjalan</small><b>${cnt("InProgress")}</b></div>
      <div class="stat"><small>Unit Diproduksi</small><b>${sum("produced")}</b></div>
      <div class="stat"><small>Tingkat Lolos QC</small><b>${pct(sum("pass"), sum("inspected"))}%</b></div>
    </div>
    <div class="card">
      <h3>Progres Produksi</h3>
      <div class="scroll">
        <table>
          <tr>
            <th>No</th>
            <th>Produk</th>
            <th>Mesin</th>
            <th>Progres</th>
            <th>Status</th>
          </tr>
          ${o.map(x => `
            <tr>
              <td>${x.id}</td>
              <td>${esc(x.product)}</td>
              <td>${esc(x.machine)}</td>
              <td>${bar(x.produced, x.target)}</td>
              <td>${badge(x.status)}</td>
            </tr>
          `).join("") || `<tr><td colspan="5" class="empty">Belum ada perintah produksi.</td></tr>`}
        </table>
      </div>
    </div>
    <div class="card">
      <h3>Penggunaan Mesin</h3>
      <div class="scroll">
        <table>
          <tr>
            <th>Mesin</th>
            <th>Kondisi</th>
          </tr>
          ${S.machines.map(m => {
            const a = o.find(x => x.machine === m.name && x.status === "InProgress");
            return `
              <tr>
                <td>${esc(m.name)}</td>
                <td>${a ? `<span class="badge InProgress">Berjalan · ${a.id}</span>` : `<span class="badge Pending">Idle</span>`}</td>
              </tr>
            `;
          }).join("")}
        </table>
      </div>
    </div>
  `;
}

function master() {
  const block = (t, k) => `
    <div class="card">
      <h3>${t}</h3>
      <form data-k="${k}">
        <label>Nama<input required name="n"></label>
        <button class="btn">Tambah</button>
      </form>
      <div class="scroll">
        <table style="margin-top:10px">
          ${S[k].map(x => `
            <tr>
              <td>${esc(x.name)}</td>
              <td style="text-align:right">
                <button class="btn s g" data-d="${k}:${x.id}">Hapus</button>
              </td>
            </tr>
          `).join("")}
        </table>
      </div>
    </div>
  `;

  $("#c").innerHTML = block("Data Produk", "products") +
                      block("Data Mesin Produksi", "machines") +
                      block("Data Operator", "operators");

  document.querySelectorAll("form[data-k]").forEach(f => f.onsubmit = e => {
    e.preventDefault();
    update(() => api(`master/${f.dataset.k}`, "POST", { name: f.n.value.trim() }), master)
      .then(ok => { if (ok) toast("Data ditambahkan"); });
  });

  document.querySelectorAll("[data-d]").forEach(b => b.onclick = () => {
    const [k, id] = b.dataset.d.split(":");
    update(() => api(`master/${k}/${id}`, "DELETE"), master);
  });
}

function orders() {
  const opt = a => a.map(x => `<option value="${x.id}">${esc(x.name)}</option>`).join("");
  const can = user === "admin" || user === "manager";

  $("#c").innerHTML = (can ? `
    <div class="card">
      <h3>Buat Perintah Produksi</h3>
      <form id="f">
        <label>Produk<select name="p" required>${opt(S.products)}</select></label>
        <label>Target (unit)<input type="number" min="1" name="t" required></label>
        <label>Mesin<select name="m" required>${opt(S.machines)}</select></label>
        <label>Operator<select name="o" required>${opt(S.operators)}</select></label>
        <label>Jadwal selesai<input type="date" name="d" required></label>
        <button class="btn">Buat Order</button>
      </form>
    </div>
  ` : "") + `
    <div class="card">
      <h3>Daftar Perintah</h3>
      <div class="scroll">
        <table>
          <tr>
            <th>No</th>
            <th>Produk</th>
            <th>Target</th>
            <th>Mesin</th>
            <th>Operator</th>
            <th>Jadwal</th>
            <th>Status</th>
          </tr>
          ${S.orders.map(x => `
            <tr>
              <td>${x.id}</td>
              <td>${esc(x.product)}</td>
              <td>${x.target}</td>
              <td>${esc(x.machine)}</td>
              <td>${esc(x.operator)}</td>
              <td>${x.due}</td>
              <td>${badge(x.status)}</td>
            </tr>
          `).join("") || `<tr><td colspan="7" class="empty">Belum ada order.</td></tr>`}
        </table>
      </div>
    </div>
  `;

  const f = $("#f");
  if (f) f.onsubmit = e => {
    e.preventDefault();
    update(() => api("orders", "POST", {
      product_id: +f.p.value,
      target: +f.t.value,
      machine_id: +f.m.value,
      operator_id: +f.o.value,
      due: f.d.value
    }), orders).then(ok => { if (ok) toast("Perintah produksi dibuat (Pending)"); });
  };
}

function monitor() {
  const can = user === "admin" || user === "operator";

  $("#c").innerHTML = `
    <div class="card">
      <h3>Aktivitas Produksi</h3>
      <div class="scroll">
        <table>
          <tr>
            <th>No</th>
            <th>Produk</th>
            <th>Mesin</th>
            <th>Hasil vs Target</th>
            <th>Status</th>
            ${can ? "<th>Aksi</th>" : ""}
          </tr>
          ${S.orders.map(x => `
            <tr>
              <td>${x.id}</td>
              <td>${esc(x.product)}</td>
              <td>${esc(x.machine)}</td>
              <td>${bar(x.produced, x.target)}</td>
              <td>${badge(x.status)}</td>
              ${can ? `
                <td>
                  ${x.status === "Pending"
                    ? `<button class="btn s" data-s="${x._id}">Mulai</button>`
                    : x.status === "InProgress"
                      ? `<div class="mini"><input type="number" min="1" placeholder="+unit" id="u${x.id}"><button class="btn s" data-a="${x._id}">Catat</button></div>`
                      : "—"
                  }
                </td>
              ` : ""}
            </tr>
          `).join("") || `<tr><td colspan="6" class="empty">Belum ada aktivitas.</td></tr>`}
        </table>
      </div>
    </div>
  `;

  document.querySelectorAll("[data-s]").forEach(b => b.onclick = () => {
    const o = S.orders.find(x => x._id === +b.dataset.s);
    update(() => api(`orders/${o._id}/start`, "POST"), monitor)
      .then(ok => { if (ok) toast(o.id + " dimulai"); });
  });

  document.querySelectorAll("[data-a]").forEach(b => b.onclick = () => {
    const o = S.orders.find(x => x._id === +b.dataset.a),
          n = +$("#u" + o.id).value;
    if (!(n > 0)) return toast("Isi jumlah unit");
    update(() => api(`orders/${o._id}/production`, "POST", { quantity: n }), monitor)
      .then(ok => { if (ok) toast("Hasil produksi dicatat"); });
  });
}

function qc() {
  const can = user === "admin" || user === "qc";
  const wait = x => x.produced - x.inspected;

  $("#c").innerHTML = `
    <div class="card">
      <h3>Pemeriksaan Kualitas</h3>
      <div class="scroll">
        <table>
          <tr>
            <th>No</th>
            <th>Produk</th>
            <th>Diproduksi</th>
            <th>Diperiksa</th>
            <th>Lolos</th>
            <th>Gagal</th>
            ${can ? "<th>Periksa</th>" : ""}
          </tr>
          ${S.orders.filter(x => x.status !== "Pending").map(x => `
            <tr>
              <td>${x.id}</td>
              <td>${esc(x.product)}</td>
              <td>${x.produced}</td>
              <td>${x.inspected}</td>
              <td>${x.pass}</td>
              <td>${x.fail}</td>
              ${can ? `
                <td>
                  ${wait(x) > 0
                    ? `<div class="mini"><input type="number" min="1" max="${wait(x)}" placeholder="diperiksa" id="i${x.id}"><input type="number" min="0" placeholder="gagal" id="g${x.id}"><button class="btn s" data-q="${x._id}">Simpan</button></div>`
                    : "Tidak ada antrean"
                  }
                </td>
              ` : ""}
            </tr>
          `).join("") || `<tr><td colspan="7" class="empty">Belum ada produk untuk diperiksa.</td></tr>`}
        </table>
      </div>
    </div>
  `;

  document.querySelectorAll("[data-q]").forEach(b => b.onclick = () => {
    const o = S.orders.find(x => x._id === +b.dataset.q);
    const i = +$("#i" + o.id).value,
          g = +($("#g" + o.id).value || 0);
    if (!(i > 0) || g < 0 || g > i || i > wait(o)) return toast("Jumlah tidak valid");
    update(() => api(`orders/${o._id}/inspections`, "POST", { inspected: i, failed: g }), qc)
      .then(ok => { if (ok) toast("Hasil QC disimpan"); });
  });
}

function report() {
  $("#c").innerHTML = `
    <div class="card">
      <h3>Ringkasan Hasil Produksi</h3>
      <div class="scroll">
        <table>
          <tr>
            <th>No</th>
            <th>Produk</th>
            <th>Target</th>
            <th>Diproduksi</th>
            <th>Lolos QC</th>
            <th>Gagal QC</th>
            <th>% Lolos</th>
            <th>Status</th>
          </tr>
          ${S.orders.map(x => `
            <tr>
              <td>${x.id}</td>
              <td>${esc(x.product)}</td>
              <td>${x.target}</td>
              <td>${x.produced}</td>
              <td>${x.pass}</td>
              <td>${x.fail}</td>
              <td>${pct(x.pass, x.inspected)}%</td>
              <td>${badge(x.status)}</td>
            </tr>
          `).join("") || `<tr><td colspan="8" class="empty">Belum ada data.</td></tr>`}
        </table>
      </div>
      <p style="margin-top:12px">
        <button class="btn g" id="rs">Reset data contoh</button>
      </p>
    </div>
  `;

  $("#rs").onclick = () => {
    update(() => api("reset", "POST"), report)
      .then(ok => { if (ok) toast("Data contoh dipulihkan"); });
  };
}

login();