const BASE_URL = "http://acara25.test/si_akademik/public";

// Guard: redirect jika tidak ada token
const token = localStorage.getItem("token");
const role = localStorage.getItem("role");

if (!token) {
  window.location.href = "login.html";
}

// Tampilkan info role
document.getElementById("info-role").textContent = `Login sebagai: ${role}`;

// Tampilkan elemen khusus admin
if (role === "admin") {
  document.getElementById("aksi-admin").style.display = "block";
  document.getElementById("kolom-aksi").style.display = "";
}

// Logout
document.getElementById("btn-logout").addEventListener("click", () => {
  localStorage.removeItem("token");
  localStorage.removeItem("role");
  window.location.href = "login.html";
});

// Muat data mahasiswa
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
      const aksiCell =
        role === "admin"
          ? `<td>
                     <button class="btn-ubah" onclick="ubah(${mhs.id})">Ubah</button>
                     <button class="btn-hapus" onclick="hapus(${mhs.id})">Hapus</button>
                   </td>`
          : "";
      tbody.innerHTML += `<tr>
                    <td>${mhs.nim}</td>
                    <td>${mhs.nama}</td>
                    <td>${mhs.prodi}</td>
                    ${aksiCell}
                 </tr>`;
    });
  } catch (err) {
    status.textContent = "Gagal memuat data.";
    console.error(err);
  }
}

// Stub fungsi aksi (admin only)
function ubah(id) {
  alert(`Ubah mahasiswa id=${id} — implementasi form berikutnya`);
}

async function hapus(id) {
  if (!confirm(`Hapus mahasiswa id=${id}?`)) return;
  try {
    const res = await fetch(`${BASE_URL}/mahasiswa?id=${id}`, {
      method: "DELETE",
      headers: { Authorization: `Bearer ${token}` },
    });
    const hasil = await res.json();
    alert(hasil.message);
    if (hasil.success) muatData();
  } catch (err) {
    alert("Gagal menghapus data.");
  }
}

document.getElementById("btn-tambah")?.addEventListener("click", () => {
  alert("Form tambah — implementasi berikutnya");
});

muatData();
