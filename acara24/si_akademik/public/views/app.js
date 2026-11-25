const BASE_URL = "http://acara24.test/si_akademik/public";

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
      tbody.innerHTML += `<tr><td>${mhs.nim}</td><td>${mhs.nama}</td><td>${mhs.prodi}</td></tr>`;
    });
  } catch (error) {
    status.textContent = "Gagal memuat data. Periksa koneksi atau server.";
    console.error("Gagal memuat data:", error);
  }
}

document.addEventListener("DOMContentLoaded", muatDataMahasiswa);
