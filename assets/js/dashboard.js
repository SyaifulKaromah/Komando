// Sidebar toggle for mobile
document.addEventListener('DOMContentLoaded', function() {
  const sidebar = document.getElementById('sidebar');
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebarClose = document.getElementById('sidebarClose');

  // Pastikan sidebar tidak tertutup di layar besar
  function handleResize() {
    if (window.innerWidth >= 1024) {
      sidebar.classList.remove('-translate-x-full'); // tampil di desktop
    } else {
      sidebar.classList.add('-translate-x-full'); // tersembunyi di mobile
    }
  }

  // Jalankan saat load pertama kali
  handleResize();
  // Jalankan lagi saat window di-resize
  window.addEventListener('resize', handleResize);

  // Buka sidebar (mobile)
  if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function() {
      sidebar.classList.remove('-translate-x-full');
    });
  }

  // Tutup sidebar (mobile)
  if (sidebarClose) {
    sidebarClose.addEventListener('click', function() {
      sidebar.classList.add('-translate-x-full');
    });
  }
});
