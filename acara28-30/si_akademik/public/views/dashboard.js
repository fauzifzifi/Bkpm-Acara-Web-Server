const BASE_URL = "https://fauzibkpm.web.id"; // contoh: https://namadomain.my.id

// Acara 29 — cegah XSS: escape karakter HTML sebelum render ke innerHTML
function escapeHTML(teks) {
  const div = document.createElement("div");
  div.innerText = teks;
  return div.innerHTML;
}

const token = localStorage.getItem("token");
const role = localStorage.getItem("role");

if (!token) {
  window.location.href = "login.html";
}

document.getElementById("info-role").textContent = `Login sebagai: ${role}`;

if (role === "admin") {
  document.getElementById("aksi-admin").style.display = "block";
  document.getElementById("kolom-aksi").style.display = "";
}

document.getElementById("btn-logout").addEventListener("click", () => {
  localStorage.removeItem("token");
  localStorage.removeItem("role");
  window.location.href = "login.html";
});

// ── Notifikasi visual (Tugas Mandiri no.1) ─────────────────────
function tampilkanNotifikasi(pesan, tipe = "sukses") {
  const container = document.getElementById("toast-container");
  const toast = document.createElement("div");
  toast.className = `toast toast-${tipe}`;
  toast.textContent = pesan;
  container.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

// ── Validasi sisi View (Tugas Mandiri no.2) ─────────────────────
function validasiForm() {
  let valid = true;
  const field = [
    ["f-nim", "f-nim-error", "NIM wajib diisi"],
    ["f-nama", "f-nama-error", "Nama wajib diisi"],
    ["f-prodi", "f-prodi-error", "Program studi wajib diisi"],
  ];

  field.forEach(([id, errId, pesanKosong]) => {
    const val = document.getElementById(id).value.trim();
    const err = document.getElementById(errId);
    if (!val) {
      err.textContent = pesanKosong;
      err.style.display = "block";
      valid = false;
    } else {
      err.style.display = "none";
    }
  });

  const nim = document.getElementById("f-nim").value.trim();
  if (nim && nim.length !== 9) {
    const err = document.getElementById("f-nim-error");
    err.textContent = "NIM harus 9 digit";
    err.style.display = "block";
    valid = false;
  }

  return valid;
}

// ── Modal form ──────────────────────────────────────────────
function buatModal() {
  const overlay = document.createElement("div");
  overlay.id = "modal-overlay";
  overlay.style.cssText =
    "display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);" +
    "justify-content:center;align-items:center;z-index:999";
  overlay.innerHTML = `
      <div style="background:#fff;padding:28px;border-radius:8px;width:360px">
        <h3 id="modal-judul" style="margin:0 0 16px"></h3>
        <input id="f-nim"   placeholder="NIM (9 digit)"    style="width:100%;box-sizing:border-box;margin-bottom:2px;padding:7px;border:1px solid #ccc;border-radius:4px"><br>
        <span id="f-nim-error" class="f-error"></span>
        <input id="f-nama"  placeholder="Nama"             style="width:100%;box-sizing:border-box;margin-bottom:2px;padding:7px;border:1px solid #ccc;border-radius:4px"><br>
        <span id="f-nama-error" class="f-error"></span>
        <input id="f-prodi" placeholder="Program Studi"    style="width:100%;box-sizing:border-box;margin-bottom:2px;padding:7px;border:1px solid #ccc;border-radius:4px"><br>
        <span id="f-prodi-error" class="f-error"></span>
        <label style="font-size:13px">Foto (JPG/PNG, maks 2MB)</label><br>
        <input id="f-foto" type="file" accept=".jpg,.jpeg,.png" style="margin:6px 0 14px"><br>
        <img id="f-foto-preview" src="" alt="" style="max-width:100%;max-height:120px;display:none;margin-bottom:10px;border-radius:4px"><br>
        <div style="text-align:right">
          <button id="modal-batal"  style="margin-right:8px;padding:7px 16px;border:1px solid #ccc;border-radius:4px;cursor:pointer">Batal</button>
          <button id="modal-simpan" style="padding:7px 16px;background:#1a73e8;color:#fff;border:none;border-radius:4px;cursor:pointer">Simpan</button>
        </div>
      </div>`;
  document.body.appendChild(overlay);

  document.getElementById("modal-batal").addEventListener("click", tutupModal);
  overlay.addEventListener("click", (e) => {
    if (e.target === overlay) tutupModal();
  });

  // Preview foto
  document.getElementById("f-foto").addEventListener("change", (e) => {
    const preview = document.getElementById("f-foto-preview");
    const file = e.target.files[0];
    if (file) {
      preview.src = URL.createObjectURL(file);
      preview.style.display = "block";
    } else {
      preview.style.display = "none";
    }
  });
}

function bukaModal(judul, nim = "", nama = "", prodi = "") {
  document.getElementById("modal-judul").textContent = judul;
  document.getElementById("f-nim").value = nim;
  document.getElementById("f-nama").value = nama;
  document.getElementById("f-prodi").value = prodi;
  document.getElementById("f-foto").value = "";
  document.getElementById("f-foto-preview").style.display = "none";
  ["f-nim-error", "f-nama-error", "f-prodi-error"].forEach((id) => {
    document.getElementById(id).style.display = "none";
  });
  document.getElementById("modal-overlay").style.display = "flex";
}

function tutupModal() {
  document.getElementById("modal-overlay").style.display = "none";
}

buatModal();

// ── Tambah ───────────────────────────────────────────────────
document.getElementById("btn-tambah")?.addEventListener("click", () => {
  bukaModal("Tambah Mahasiswa");
  document.getElementById("modal-simpan").onclick = async () => {
    if (!validasiForm()) return;

    const fd = new FormData();
    fd.append("nim", document.getElementById("f-nim").value);
    fd.append("nama", document.getElementById("f-nama").value);
    fd.append("prodi", document.getElementById("f-prodi").value);
    const fotoFile = document.getElementById("f-foto").files[0];
    if (fotoFile) fd.append("foto", fotoFile);

    const btn = document.getElementById("modal-simpan");
    btn.disabled = true;
    try {
      const res = await fetch(`${BASE_URL}/mahasiswa`, {
        method: "POST",
        headers: { Authorization: `Bearer ${token}` },
        body: fd,
      });
      const hasil = await res.json();
      tampilkanNotifikasi(hasil.message, hasil.success ? "sukses" : "gagal");
      if (hasil.success) {
        tutupModal();
        muatData();
      }
    } catch (err) {
      tampilkanNotifikasi("Gagal menyimpan data.", "gagal");
    } finally {
      btn.disabled = false;
    }
  };
});

// ── Ubah ─────────────────────────────────────────────────────
async function ubah(id) {
  try {
    const res = await fetch(`${BASE_URL}/mahasiswa?id=${id}`);
    const hasil = await res.json();
    const mhs = hasil.data;
    bukaModal("Ubah Mahasiswa", mhs.nim, mhs.nama, mhs.prodi);

    // Tampilkan foto lama jika ada
    if (mhs.foto) {
      const preview = document.getElementById("f-foto-preview");
      preview.src = `${BASE_URL}/uploads/${mhs.foto}`;
      preview.style.display = "block";
    }

    document.getElementById("modal-simpan").onclick = async () => {
      if (!validasiForm()) return;

      const fd = new FormData();
      fd.append("nim", document.getElementById("f-nim").value);
      fd.append("nama", document.getElementById("f-nama").value);
      fd.append("prodi", document.getElementById("f-prodi").value);
      const fotoFile = document.getElementById("f-foto").files[0];
      if (fotoFile) fd.append("foto", fotoFile);

      const btn = document.getElementById("modal-simpan");
      btn.disabled = true;
      try {
        const r = await fetch(`${BASE_URL}/mahasiswa?id=${id}`, {
          method: "PUT",
          headers: { Authorization: `Bearer ${token}` },
          body: fd,
        });
        const h = await r.json();
        tampilkanNotifikasi(h.message, h.success ? "sukses" : "gagal");
        if (h.success) {
          tutupModal();
          muatData();
        }
      } catch (err) {
        tampilkanNotifikasi("Gagal memperbarui data.", "gagal");
      } finally {
        btn.disabled = false;
      }
    };
  } catch (err) {
    tampilkanNotifikasi("Gagal mengambil data.", "gagal");
  }
}

// ── Hapus ─────────────────────────────────────────────────────
async function hapus(id) {
  if (!confirm(`Hapus mahasiswa id=${id}?`)) return;
  try {
    const res = await fetch(`${BASE_URL}/mahasiswa?id=${id}`, {
      method: "DELETE",
      headers: { Authorization: `Bearer ${token}` },
    });
    const hasil = await res.json();
    tampilkanNotifikasi(hasil.message, hasil.success ? "sukses" : "gagal");
    if (hasil.success) muatData();
  } catch (err) {
    tampilkanNotifikasi("Gagal menghapus data.", "gagal");
  }
}

// ── Muat data ─────────────────────────────────────────────────
async function muatData() {
  const status = document.getElementById("status");
  const tbody = document.querySelector("#tabel-mahasiswa tbody");
  status.textContent = "Memuat data...";

  try {
    const res = await fetch(`${BASE_URL}/mahasiswa`);
    const hasil = await res.json();

    document.getElementById("total-mahasiswa").textContent = hasil.data
      ? hasil.data.length
      : 0;

    tbody.innerHTML = "";

    if (!hasil.data || hasil.data.length === 0) {
      status.textContent = "Belum ada data";
      return;
    }

    status.textContent = "";
    hasil.data.forEach((mhs) => {
      const fotoCell = mhs.foto
        ? `<img src="${BASE_URL}/uploads/${mhs.foto}" style="width:40px;height:40px;object-fit:cover;border-radius:4px">`
        : "-";
      const aksiCell =
        role === "admin"
          ? `<td>
                     <button class="btn-ubah"  onclick="ubah(${mhs.id})">Ubah</button>
                     <button class="btn-hapus" onclick="hapus(${mhs.id})">Hapus</button>
                   </td>`
          : "";
      tbody.innerHTML += `<tr>
                    <td>${escapeHTML(mhs.nim)}</td>
                    <td>${escapeHTML(mhs.nama)}</td>
                    <td>${escapeHTML(mhs.prodi)}</td>
                    <td>${fotoCell}</td>
                    ${aksiCell}
                 </tr>`;
    });
  } catch (err) {
    status.textContent = "Gagal memuat data.";
    console.error(err);
  }
}

muatData();
