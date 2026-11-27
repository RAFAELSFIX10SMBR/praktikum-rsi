</main>
<div class="footer">Layanan Kemahasiswaan, Fakultas Ilmu Komputer Universitas Brawijaya</div>
<?php if (($_SESSION['user']['peran'] ?? '') === 'Mahasiswa'): ?>
<dialog id="notif-popup" aria-labelledby="notif-title" data-csrf="<?= e(csrfToken()) ?>">
  <div class="pop-head"><h2 id="notif-title">Notifikasi</h2><button type="button" class="btn sec sm" id="notif-close" aria-label="Tutup notifikasi">Tutup</button></div>
  <div id="notif-items" class="pop-list" aria-live="polite"></div>
  <div id="notif-detail" class="pop-body" hidden></div>
</dialog>
<?php endif; ?>
<dialog id="dlg-konfirmasi" aria-labelledby="dlg-judul" aria-describedby="dlg-pesan">
  <h2 id="dlg-judul">Konfirmasi</h2>
  <p id="dlg-pesan"></p>
  <div class="btn-row">
    <button type="button" class="btn sec" data-tutup>Kembali</button>
    <button type="button" class="btn" id="dlg-ya">Lanjutkan</button>
  </div>
</dialog>
</body>
</html>
