const BASE_URL = "https://fauzibkpm.web.id"; // contoh: https://namadomain.my.id

// Acara 29 — cegah XSS: escape karakter HTML sebelum render ke innerHTML
function escapeHTML(teks) {
  const div = document.createElement("div");
  div.innerText = teks;
  return div.innerHTML;
}

async function muatDataMahasiswa() {
  const status = document.getElementById("status");
  const tbody = document.querySelector("#tabel-mahasiswa tbody");

  status.textContent = "Memuat data...";

  try {
    const response = await fetch(`${BASE_URL}/mahasiswa`);
    const hasil = await response.json();

    tbody.innerHTML = "";

    if (!hasil.data || hasil.data.length === 0) {
      status.textContent = "Belum ada data";
      return;
    }

    status.textContent = "";
    hasil.data.forEach((mhs) => {
      tbody.innerHTML += `<tr><td>${escapeHTML(mhs.nim)}</td><td>${escapeHTML(mhs.nama)}</td><td>${escapeHTML(mhs.prodi)}</td></tr>`;
    });
  } catch (error) {
    status.textContent = "Gagal memuat data. Periksa koneksi atau server.";
    console.error("Gagal memuat data:", error);
  }
}

document.addEventListener("DOMContentLoaded", muatDataMahasiswa);
