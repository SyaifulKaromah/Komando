<script>
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.delete-file').forEach(btn => {
    btn.addEventListener('click', async function(e) {
      e.preventDefault();
      if (!confirm('Hapus file ini?')) return;

      const id = this.dataset.id;
      const card = this.closest('.file-card');

      try {
        const response = await fetch('pages/berkas/hapus-berkas.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: new URLSearchParams({ id })
        });

        const result = await response.text();

        if (result.trim() === 'ok') {
          card.classList.add('opacity-50');
          setTimeout(() => card.remove(), 300);
        } else if (result.trim() === 'notfound') {
          alert('File tidak ditemukan di database.');
        } else {
          alert('Gagal menghapus file.');
        }
      } catch (err) {
        alert('Terjadi kesalahan koneksi ke server.');
      }
    });
  });
});
</script>
