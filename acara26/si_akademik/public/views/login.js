const BASE_URL = "http://acara26.test/si_akademik/public";

// Redirect jika sudah login
if (localStorage.getItem("token")) {
  window.location.href = "dashboard.html";
}

document.querySelector("#form-login").addEventListener("submit", async (e) => {
  e.preventDefault();
  const pesan = document.getElementById("pesan");
  pesan.textContent = "";

  const username = document.getElementById("username").value;
  const password = document.getElementById("password").value;

  try {
    const res = await fetch(`${BASE_URL}/login`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ username, password }),
    });
    const hasil = await res.json();

    if (hasil.success) {
      localStorage.setItem("token", hasil.data.token);
      localStorage.setItem("role", hasil.data.role);
      window.location.href = "dashboard.html";
    } else {
      pesan.textContent = hasil.message;
    }
  } catch (err) {
    pesan.textContent = "Gagal terhubung ke server.";
  }
});
