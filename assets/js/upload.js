// upload.js — menangani upload AJAX + animasi overlay
document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("uploadForm");
  const overlay = document.getElementById("uploadOverlay");

  if (!form) return;

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    overlay.classList.remove("hidden");

    const formData = new FormData(form);

    try {
      const response = await fetch("berkas/upload-handler.php",{
        method: "POST",
        body: formData,
      });

      const text = await response.text();
      overlay.classList.add("hidden");
      alert(text);
      window.location.reload();
    } catch (error) {
      overlay.classList.add("hidden");
      alert("Terjadi kesalahan saat upload.");
      console.error(error);
    }
  });
});
