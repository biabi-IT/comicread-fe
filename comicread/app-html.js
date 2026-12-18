const API = "api.php";

function html(strings, ...values) {
  return strings.reduce(
    (markup, segment, index) => markup + segment + (values[index] ?? ""),
    "",
  );
}
const $ = (s, r = document) => r.querySelector(s);
const esc = (v) =>
  String(v ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
async function api(action, data = {}) {
  if (window.location.protocol === "file:") {
    throw Error(
      "Buka Comic Read melalui http://localhost/PBLIF11/comicread/login.html agar PHP dan MySQL berjalan.",
    );
  }

  const res = await fetch(API, {
    method: "POST",
    credentials: "same-origin",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ action, ...data }),
  });
  const responseText = await res.text();
  let out;

  try {
    out = JSON.parse(responseText);
  } catch {
    throw Error(
      "Server tidak menjalankan PHP untuk api.php. Jalankan aplikasi melalui Laragon atau XAMPP, bukan dengan membuka file HTML langsung.",
    );
  }

  if (!out.ok) throw Error(out.message || "Terjadi kesalahan.");
  return out.data;
}
function note(message, type = "success") {
  const box = $("#notice");
  if (box)
    box.innerHTML = html`<div
      class="alert alert-${type} alert-dismissible fade show"
    >
      ${esc(message)}<button class="btn-close" data-bs-dismiss="alert"></button>
    </div>`;
}
function loginView() {
  document.title = "Masuk · Comic Read";
  $("#app").innerHTML = html`<a class="brand auth-brand" href="index.html">
      <span class="brand-mark">CR</span>
      <span>Comic<span class="text-yellow">Read</span> </span>
    </a>
    <div class="eyebrow mt-5">RUANG BACA PRIBADI</div>
    <h1 class="auth-title">Comic Read</h1>
    <p class="text-muted mb-4">Masuk untuk mengelola koleksi komikmu.</p>
    <div id="notice"></div>
    ${location.search.includes("daftar=berhasil") ? '<div class="alert alert-warning">Akun berhasil dibuat. Silakan masuk.</div>' : ""}
    <form id="loginForm">
      <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> wajib diisi.</p>
      <div class="mb-3">
        <label class="form-label">Email<span class="required-mark" aria-hidden="true"> *</span></label>
        <input class="form-control" type="email" name="email" required />
      </div>
      <div class="mb-4">
        <label class="form-label">Password<span class="required-mark" aria-hidden="true"> *</span></label>
        <input class="form-control" type="password" name="password" required />
      </div>
      <button class="btn btn-yellow w-100">Masuk</button>
    </form>
    <p class="auth-foot">
      Belum punya akun? <a href="register.html">Daftar terlebih dahulu</a>
    </p>`;
  $("#loginForm").addEventListener("submit", async (e) => {
    e.preventDefault();
    const d = Object.fromEntries(new FormData(e.target));
    try {
      await api("login", d);
      location.href = "dashboard.html";
    } catch (err) {
      note(err.message, "danger");
    }
  });
}
function registerView() {
  document.title = "Daftar · Comic Read";
  $("#app").innerHTML = html`<a class="brand auth-brand" href="index.html">
      <span class="brand-mark">CR</span>
      <span>Comic<span class="text-yellow">Read</span> </span>
    </a>
    <h1 class="auth-title">Buat akun Comic Read</h1>
    <p class="text-muted mb-4">Daftarkan akun untuk mengelola koleksi.</p>
    <div id="notice"></div>
    <form id="registerForm">
      <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> wajib diisi.</p>
      <div class="mb-3">
        <label class="form-label">Nama<span class="required-mark" aria-hidden="true"> *</span></label>
        <input class="form-control" name="nama" required />
      </div>
      <div class="mb-3">
        <label class="form-label">Email<span class="required-mark" aria-hidden="true"> *</span></label>
        <input class="form-control" type="email" name="email" required />
      </div>
      <div class="mb-3">
        <label class="form-label">Password (minimal 6 karakter)<span class="required-mark" aria-hidden="true"> *</span></label>
        <input
          class="form-control"
          type="password"
          name="password"
          minlength="6"
          required
        />
      </div>
      <div class="mb-4">
        <label class="form-label">Ulangi password<span class="required-mark" aria-hidden="true"> *</span></label>
        <input
          class="form-control"
          type="password"
          name="konfirmasi"
          minlength="6"
          required
        />
      </div>
      <button class="btn btn-yellow w-100">Daftar</button>
    </form>
    <p class="auth-foot">Sudah punya akun? <a href="index.html">Masuk</a></p>`;
  $("#registerForm").addEventListener("submit", async (e) => {
    e.preventDefault();
    const d = Object.fromEntries(new FormData(e.target));
    if (d.password !== d.konfirmasi)
      return note("Konfirmasi password tidak sama.", "danger");
    try {
      await api("register", d);
      location.href = "index.html?daftar=berhasil";
    } catch (err) {
      note(err.message, "danger");
    }
  });
}
const links = [
  ["dashboard", "Dashboard", "dashboard.html"],
  ["genre", "Genre", "genre.html"],
  ["koleksi", "Koleksi", "koleksi.html"],
  ["teman", "Teman", "teman.html"],
  ["peminjaman", "Peminjaman", "peminjaman.html"],
  ["laporan", "Laporan", "laporan.html"],
];
function shell(page, nama) {
  const title = (links.find((x) => x[0] === page) || [])[1] || "Dashboard";
  document.title = title + " · Comic Read";
  $("#app").outerHTML = html`<div id="app">
    <div class="app-shell">
      <header class="global-nav">
        <a class="brand" href="dashboard.html">
          <span>Comic <span class="global-yellow">Read</span> </span>
        </a>
        <div class="global-user">
          <span class="avatar">${esc(nama.slice(0, 1).toUpperCase())}</span>
          <span>${esc(nama)}</span>
          <a href="#" id="logoutBtn">Keluar ↗</a>
        </div>
      </header>
      <aside class="sidebar">
        <div class="side-label">MENU</div>
        <nav class="nav flex-column">
          ${links
            .map(
              (x) =>
                html`<a
                  class="nav-link ${x[0] === page ? "active" : ""}"
                  href="${x[2]}"
                >
                  <span class="nav-dot"> </span>${x[1]}</a
                >`,
            )
            .join("")}
        </nav>
      </aside>
      <main class="main-area">
        <header class="topbar">
          <div>
            <div class="eyebrow">RUANG BACA PRIBADI</div>
            <h1>${title}</h1>
          </div>
          <div class="topbar-right">Koleksi cerita, tertata rapi.</div>
        </header>
        <section class="page-content">
          <div id="notice"></div>
          <div id="content">Memuat…</div>
        </section>
      </main>
    </div>
  </div>`;
  $("#logoutBtn").onclick = async (e) => {
    e.preventDefault();
    try {
      await api("logout");
      location.href = "index.html";
    } catch (_) {
      location.href = "index.html";
    }
  };
}
function header(eyebrow, title, desc = "", button = "") {
  return html`<div class="section-heading">
    <div>
      <div class="eyebrow">${eyebrow}</div>
      <h2>${title}</h2>
      ${desc ? `<p>${desc}</p>` : ""}
    </div>
    ${button}
  </div>`;
}
function statCard(label, value, caption = "data tercatat", icon = "◈") {
  return html`<div class="col-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-top">
        <span>${label}</span>
        <span class="stat-icon">${icon}</span>
      </div>
      <div class="stat-number">${value}</div>
      <div class="stat-caption">${caption}</div>
    </div>
  </div>`;
}
function toolbar(placeholder, count) {
  return html`<div class="toolbar">
    <div class="search-wrap">
      <span>⌕</span>
      <input
        id="tableSearch"
        class="form-control"
        placeholder="${placeholder}"
      />
    </div>
    <span class="muted-small">${count}</span>
  </div>`;
}
function table(headers, rows, empty) {
  return html`<div class="table-card">
    <div class="table-responsive">
      <table class="table align-middle searchable-table">
        <thead>
          <tr>
            ${headers.map((h) => html`<th>${h}</th>`).join("")}
          </tr>
        </thead>
        <tbody>
          ${
            rows ||
            `<tr>
        <td colspan="${headers.length}" class="empty-state">${empty}</td>
        </tr>`
          }
        </tbody>
      </table>
    </div>
  </div>`;
}
function searchRows() {
  const input = $("#tableSearch");
  if (input)
    input.oninput = () =>
      document
        .querySelectorAll(".searchable-table tbody tr")
        .forEach(
          (r) =>
            (r.hidden = !r.innerText
              .toLocaleLowerCase("id")
              .includes(input.value.toLocaleLowerCase("id"))),
        );
}
function openModal(title, fields, record, values, onSave) {
  const host = document.createElement("div");
  host.className = "modal fade";
  host.innerHTML = html`<div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form>
        <div class="modal-header">
          <h5 class="modal-title">${title}</h5>
          <button
            type="button"
            class="btn-close"
            data-bs-dismiss="modal"
          ></button>
        </div>
        <div class="modal-body">
          <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> wajib diisi.</p>
          ${record?.id ? `<input type="hidden" name="id" value="${record.id}">` : ""}${fields}
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">
            Batal
          </button>
          <button class="btn btn-dark">Simpan</button>
        </div>
      </form>
    </div>
  </div>`;
  document.body.append(host);
  const modal = new bootstrap.Modal(host);
  host.querySelectorAll("[name]").forEach((el) => {
    if (values && values[el.name] != null) el.value = values[el.name];
  });
  host.querySelector("form").onsubmit = async (e) => {
    e.preventDefault();
    try {
      await onSave(Object.fromEntries(new FormData(e.target)));
      modal.hide();
      host.addEventListener("hidden.bs.modal", () => host.remove(), {
        once: true,
      });
      await renderCurrent();
    } catch (err) {
      note(err.message, "danger");
    }
  };
  modal.show();
}
let currentPage = "dashboard";
async function renderCurrent() {
  const page = currentPage;
  const c = $("#content");
  if (!c) return;
  if (page === "dashboard") {
    const d = await api("dashboard");
    const cards = [
      statCard("Jumlah Koleksi", d.koleksi, "jilid tersimpan", "▤"),
      statCard("Jumlah Genre", d.genre, "jenis cerita", "◈"),
      statCard("Jumlah Teman", d.teman, "teman membaca", "◎"),
      statCard("Buku Dipinjam", d.dipinjam, "sedang dibagikan", "↗"),
    ].join("");
    const rows = d.loans
      .map(
        (loan) =>
          html`<tr>
            <td class="fw-semibold">${esc(loan.judul)}</td>
            <td>${esc(loan.teman)}</td>
            <td>${esc(loan.tanggal_pinjam)}</td>
            <td><span class="status-pill borrowed">Dipinjam</span></td>
          </tr>`,
      )
      .join("");

    c.innerHTML = html`<div class="welcome-row">
        <div>
          <div class="eyebrow">RINGKASAN PERPUSTAKAAN</div>
          <h2>Halo, ${esc(window.crName)} <span>✦</span></h2>
          <p>Ini yang sedang terjadi di koleksi komikmu.</p>
        </div>
        <a href="koleksi.html" class="btn btn-yellow">+ Tambah koleksi</a>
      </div>
      <div class="row g-3 mb-4">${cards}</div>
      ${header("AKTIVITAS TERBARU", "Peminjaman aktif", "", '<a href="peminjaman.html" class="text-link">Lihat semua →</a>')}
      ${table(
        ["JUDUL", "DIPINJAM OLEH", "TANGGAL PINJAM", "STATUS"],
        rows,
        "Belum ada peminjaman aktif.",
      )}`;
    return;
  }
  if (page === "genre") {
    const rows = await api("genres");
    const pageHeader = header(
      "ATUR KATEGORI BACAAN",
      "Genre komik",
      "Kelompokkan koleksi berdasarkan dunia ceritanya.",
      '<button class="btn btn-yellow" id="addBtn">+ Tambah genre</button>',
    );
    const searchBar = toolbar("Cari genre…", rows.length + " genre terdaftar");
    const genreRows = rows
      .map(
        (genre, index) =>
          html`<tr>
            <td>#${index + 1}</td>
            <td class="fw-semibold">${esc(genre.nama_genre)}</td>
            <td>${genre.jumlah_koleksi} komik</td>
            <td class="text-end">
              <button class="btn btn-sm btn-light" data-edit="${index}">
                Edit
              </button>
              <button
                class="btn btn-sm btn-outline-danger"
                data-delete="${genre.id}"
              >
                Hapus
              </button>
            </td>
          </tr>`,
      )
      .join("");
    const genreTable = table(
      ["ID", "NAMA GENRE", "JUMLAH KOLEKSI", "AKSI"],
      genreRows,
      "Belum ada genre.",
    );
    c.innerHTML = html`${pageHeader}${searchBar}${genreTable}`;
    searchRows();
    $("#addBtn").onclick = () => genreModal();
    c.querySelectorAll("[data-edit]").forEach(
      (b) => (b.onclick = () => genreModal(rows[b.dataset.edit])),
    );
    c.querySelectorAll("[data-delete]").forEach(
      (b) =>
        (b.onclick = async () => {
          if (confirm("Hapus genre ini beserta semua koleksi dan riwayat peminjaman terkait? Tindakan ini tidak dapat dibatalkan."))
            try {
              await api("delete_genre", { id: b.dataset.delete });
              await renderCurrent();
            } catch (e) {
              note(e.message, "danger");
            }
        }),
    );
    return;
  }
  if (page === "teman") {
    const rows = await api("friends");
    const pageHeader = header(
      "BAGIKAN CERITA FAVORIT",
      "Teman membaca",
      "Kelola teman yang bisa meminjam koleksimu.",
      '<button class="btn btn-yellow" id="addBtn">+ Tambah teman</button>',
    );
    const searchBar = toolbar(
      "Cari nama atau nomor HP…",
      rows.length + " teman",
    );
    const friendRows = rows
      .map(
        (friend, index) =>
          html`<tr>
            <td>#${index + 1}</td>
            <td class="fw-semibold">${esc(friend.nama)}</td>
            <td>${esc(friend.no_hp)}</td>
            <td class="text-end">
              <button class="btn btn-sm btn-light" data-edit="${index}">
                Edit
              </button>
              <button
                class="btn btn-sm btn-outline-danger"
                data-delete="${friend.id}"
              >
                Hapus
              </button>
            </td>
          </tr>`,
      )
      .join("");
    const friendTable = table(
      ["ID", "NAMA", "NO. HP", "AKSI"],
      friendRows,
      "Belum ada teman.",
    );
    c.innerHTML = html`${pageHeader}${searchBar}${friendTable}`;
    searchRows();
    $("#addBtn").onclick = () => friendModal();
    c.querySelectorAll("[data-edit]").forEach(
      (b) => (b.onclick = () => friendModal(rows[b.dataset.edit])),
    );
    c.querySelectorAll("[data-delete]").forEach(
      (b) =>
        (b.onclick = async () => {
          if (confirm("Hapus teman ini beserta riwayat peminjamannya? Tindakan ini tidak dapat dibatalkan."))
            try {
              await api("delete_friend", { id: b.dataset.delete });
              await renderCurrent();
            } catch (e) {
              note(e.message, "danger");
            }
        }),
    );
    return;
  }
  if (page === "koleksi") {
    const [rows, genres] = await Promise.all([
      api("collections"),
      api("genres"),
    ]);
    const opts = genres
      .map((g) => html`<option value="${g.id}">${esc(g.nama_genre)}</option>`)
      .join("");
    const pageHeader = header(
      "SEMUA CERITA DALAM SATU TEMPAT",
      "Koleksi komik",
      "Kelola jilid, kondisi, dan kategori bacaanmu.",
      '<button class="btn btn-yellow" id="addBtn">+ Tambah koleksi</button>',
    );
    const searchBar = toolbar(
      "Cari judul, penulis, genre…",
      rows.length + " judul tersimpan",
    );
    const collectionRows = rows
      .map(
        (r, i) =>
          html`<tr>
            <td>
              <b>${esc(r.judul)}</b><br />
              <small class="text-muted">${esc(r.penulis)}</small>
            </td>
            <td>Vol. ${r.volume}</td>
            <td>${r.tahun}</td>
            <td>${esc(r.kondisi)}</td>
            <td><span class="genre-tag">${esc(r.nama_genre)}</span></td>
            <td>
              <span
                class="status-pill ${r.status === "Tersedia" ? "available" : "borrowed"}"
              >
                ${esc(r.status)}
              </span>
            </td>
            <td class="text-end text-nowrap">
              <button class="btn btn-sm btn-light" data-edit="${i}">
                Edit
              </button>
              <button
                class="btn btn-sm btn-outline-danger"
                data-delete="${r.id}"
              >
                Hapus
              </button>
            </td>
          </tr>`,
      )
      .join("");
    const collectionTable = table(
      [
        "JUDUL / PENULIS",
        "VOLUME",
        "TAHUN",
        "KONDISI",
        "GENRE",
        "STATUS",
        "AKSI",
      ],
      collectionRows,
      "Belum ada koleksi.",
    );
    c.innerHTML = html`${pageHeader}${searchBar}${collectionTable}`;
    searchRows();
    $("#addBtn").onclick = () => collectionModal(null, opts);
    c.querySelectorAll("[data-edit]").forEach(
      (b) => (b.onclick = () => collectionModal(rows[b.dataset.edit], opts)),
    );
    c.querySelectorAll("[data-delete]").forEach(
      (b) =>
        (b.onclick = async () => {
          if (confirm("Hapus koleksi ini beserta riwayat peminjamannya? Tindakan ini tidak dapat dibatalkan."))
            try {
              await api("delete_collection", { id: b.dataset.delete });
              await renderCurrent();
            } catch (e) {
              note(e.message, "danger");
            }
        }),
    );
    return;
  }
  if (page === "peminjaman") {
    const d = await api("loans");
    c.innerHTML = html`${header("CATAT BACAAN YANG DIBAGIKAN", "Peminjaman", "Pantau buku yang sedang dipinjam temanmu.")}
      <div class="table-card mb-3">
        <form id="borrowForm" class="p-3 row g-2 align-items-end">
          <div class="col-12"><p class="required-note mb-1">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> wajib diisi.</p></div>
          <div class="col-md-4">
            <label class="form-label">Koleksi<span class="required-mark" aria-hidden="true"> *</span></label>
            <select name="collection_id" class="form-select" required>
              <option value="">Pilih koleksi tersedia</option>
              ${d.collections.map((x) => html`<option value="${x.id}">${esc(x.judul)} — Vol. ${x.volume}</option>`).join("")}
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Teman<span class="required-mark" aria-hidden="true"> *</span></label>
            <select name="friend_id" class="form-select" required>
              <option value="">Pilih teman</option>
              ${d.friends.map((x) => html`<option value="${x.id}">${esc(x.nama)}</option>`).join("")}
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Tanggal Pinjam<span class="required-mark" aria-hidden="true"> *</span></label>
            <input
              type="date"
              name="tanggal_pinjam"
              class="form-control"
              value="${new Date().toISOString().slice(0, 10)}"
              required
            />
          </div>
          <div class="col-md-2">
            <button class="btn btn-yellow w-100">Simpan</button>
          </div>
        </form>
      </div>
      ${toolbar("Cari judul atau nama teman…", d.loans.filter((x) => x.status === "Dipinjam").length + " peminjaman aktif")}${table(
        [
          "JUDUL",
          "TEMAN",
          "TANGGAL PINJAM",
          "TANGGAL KEMBALI",
          "STATUS",
          "AKSI",
        ],
        d.loans
          .map(
            (r) =>
              html`<tr>
                <td class="fw-semibold">${esc(r.judul)}</td>
                <td>${esc(r.teman)}</td>
                <td>${r.tanggal_pinjam}</td>
                <td>${r.tanggal_kembali || "—"}</td>
                <td>
                  <span
                    class="status-pill ${r.status === "Dipinjam" ? "borrowed" : "available"}"
                    >${r.status}</span
                  >
                </td>
                <td class="text-end">
                  ${r.status === "Dipinjam" ? `<button class="btn btn-sm btn-dark" data-return="${r.id}">Pengembalian</button>` : "Selesai"}
                </td>
              </tr>`,
          )
          .join(""),
        "Belum ada riwayat peminjaman.",
      )}`;
    searchRows();
    $("#borrowForm").onsubmit = async (e) => {
      e.preventDefault();
      try {
        await api("borrow", Object.fromEntries(new FormData(e.target)));
        note("Peminjaman berhasil disimpan.");
        await renderCurrent();
      } catch (err) {
        note(err.message, "danger");
      }
    };
    c.querySelectorAll("[data-return]").forEach(
      (b) =>
        (b.onclick = async () => {
          if (confirm("Catat buku sudah dikembalikan?"))
            try {
              await api("return", { id: b.dataset.return });
              await renderCurrent();
            } catch (err) {
              note(err.message, "danger");
            }
        }),
    );
    return;
  }
  if (page === "laporan") {
    const d = await api("report");
    const pageHeader = header(
      "ANGKA DAN RIWAYAT KOLEKSI",
      "Laporan",
      "Ringkasan aktivitas ruang baca komikmu.",
    );
    const summaryCards = [
      statCard("Total Genre", d.stats.genre),
      statCard("Total Koleksi", d.stats.koleksi),
      statCard("Total Teman", d.stats.teman),
      statCard("Total Peminjaman", d.stats.peminjaman),
    ].join("");
    const loanRows = d.loans
      .map(
        (loan) =>
          html`<tr>
            <td class="fw-semibold">${esc(loan.judul)}</td>
            <td>${esc(loan.teman)}</td>
            <td>${loan.tanggal_pinjam}</td>
            <td>${loan.tanggal_kembali || "—"}</td>
            <td>
              <span
                class="status-pill ${loan.status === "Dipinjam" ? "borrowed" : "available"}"
              >
                ${esc(loan.status)}
              </span>
            </td>
          </tr>`,
      )
      .join("");
    const loanTable = table(
      ["JUDUL", "TEMAN", "TANGGAL PINJAM", "TANGGAL KEMBALI", "STATUS"],
      loanRows,
      "Belum ada data peminjaman.",
    );

    c.innerHTML = html`${pageHeader}
      <div class="row g-3 mb-4">${summaryCards}</div>
      ${header("SEMUA TRANSAKSI", "Riwayat peminjaman")} ${loanTable}`;
    return;
  }
}
function genreModal(r) {
  const fields = html`<div class="mb-3">
    <label class="form-label">Nama Genre<span class="required-mark" aria-hidden="true"> *</span></label>
    <input class="form-control" name="nama_genre" required />
  </div>`;
  openModal(
    r ? "Edit genre" : "Tambah genre",
    fields,
    r,
    { id: r?.id || "", nama_genre: r?.nama_genre || "" },
    (d) => api("save_genre", d),
  );
}
function friendModal(r) {
  const fields = html`<div class="mb-3">
      <label class="form-label">Nama<span class="required-mark" aria-hidden="true"> *</span></label>
      <input class="form-control" name="nama" required />
    </div>
    <div class="mb-3">
      <label class="form-label">No HP<span class="required-mark" aria-hidden="true"> *</span></label>
      <input class="form-control" name="no_hp" required />
    </div>`;
  openModal(
    r ? "Edit teman" : "Tambah teman",
    fields,
    r,
    { id: r?.id || "", nama: r?.nama || "", no_hp: r?.no_hp || "" },
    (d) => api("save_friend", d),
  );
}
function collectionModal(r, opts) {
  const fields = html`<div class="mb-3">
      <label class="form-label">Judul<span class="required-mark" aria-hidden="true"> *</span></label>
      <input class="form-control" name="judul" required />
    </div>
    <div class="mb-3">
      <label class="form-label">Penulis<span class="required-mark" aria-hidden="true"> *</span></label>
      <input class="form-control" name="penulis" required />
    </div>
    <div class="row">
      <div class="col">
        <label class="form-label">Volume<span class="required-mark" aria-hidden="true"> *</span></label>
        <input
          class="form-control mb-3"
          name="volume"
          type="number"
          min="1"
          required
        />
      </div>
      <div class="col">
        <label class="form-label">Tahun<span class="required-mark" aria-hidden="true"> *</span></label>
        <input
          class="form-control mb-3"
          name="tahun"
          type="number"
          min="1900"
          max="${new Date().getFullYear()}"
          required
        />
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label">Kondisi</label>
      <select class="form-select" name="kondisi">
        <option>Sangat Baik</option>
        <option>Baik</option>
        <option>Cukup</option>
        <option>Rusak</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Genre<span class="required-mark" aria-hidden="true"> *</span></label>
      <select class="form-select" name="genre_id" required>
        ${opts}
      </select>
    </div>`;
  openModal(
    r ? "Edit koleksi" : "Tambah koleksi",
    fields,
    r,
    {
      id: r?.id || "",
      judul: r?.judul || "",
      penulis: r?.penulis || "",
      volume: r?.volume || 1,
      tahun: r?.tahun || new Date().getFullYear(),
      kondisi: r?.kondisi || "Baik",
      genre_id: r?.genre_id || "",
    },
    (d) => api("save_collection", d),
  );
}
async function start() {
  if (window.location.protocol === "file:") {
    const fileName = window.location.pathname.split(/[\\/]/).pop();
    const appUrl = new URL(
      fileName || "login.html",
      "http://localhost/PBLIF11/comicread/",
    );
    window.location.replace(appUrl.href);
    return;
  }

  const page = document.body.dataset.page || "dashboard";
  if (page === "login") {
    loginView();
    return;
  }
  if (page === "register") {
    registerView();
    return;
  }
  currentPage = page;
  try {
    const me = await api("me");
    window.crName = me.nama;
    shell(page, me.nama);
    await renderCurrent();
  } catch (_) {
    location.href = "index.html";
  }
}
document.addEventListener("DOMContentLoaded", start);
