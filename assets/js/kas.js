// Animasi fade-in untuk tabel kas
document.addEventListener("DOMContentLoaded", () => {
  const table = document.querySelector("#tabel-kas");
  if (table) {
    setTimeout(() => {
      table.classList.add("show");
    }, 200);
  }

  // Alert auto fade out
  const alertBox = document.getElementById("alert-box");
  if (alertBox) {
    setTimeout(() => {
      alertBox.style.opacity = "0";
      alertBox.style.transform = "translateY(-20px)";
      alertBox.style.transition = "all 0.5s ease";
    }, 3000); // auto hilang setelah 3 detik
  }
});
