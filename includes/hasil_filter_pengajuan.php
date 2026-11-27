<?php if ($pesanFilter): ?>
  <div class="alert a-err" role="alert"><?= e($pesanFilter) ?></div>
<?php endif; ?>
<?php if (empty($daftarPengajuan)): ?>
  <div class="card empty">
    <div class="empty-ico"><?= ico('inbox', 24) ?></div>
    <h2>Tidak ada pengajuan</h2>
    <p class="muted">Tidak ada data yang sesuai dengan filter yang dipilih.</p>
    <a class="btn sec" data-reset-filter href="verifikasi_pengajuan.php">Hapus filter</a>
  </div>
<?php else: ?>
  <p class="muted small" style="margin-bottom:var(--sp-2)"><?= count($daftarPengajuan) ?> pengajuan ditemukan</p>
  <section class="card" style="padding:0">
    <div class="tbl-wrap">
      <table class="tbl">
        <thead><tr><th>ID pengajuan</th><th>Mahasiswa</th><th>Jenis dokumen</th><th>Batas layanan</th><th>Urgensi</th><th>Status</th><th class="act"></th></tr></thead>
        <tbody>
          <?php foreach ($daftarPengajuan as $row): ?>
            <?php [$labelSla, $kelasSla] = infoSla($row); ?>
            <tr class="<?= $kelasSla === 'b-ok' || $kelasSla === '' ? '' : 'warn' ?>">
              <td class="id"><?= e($row['idPengajuan']) ?></td>
              <td><?= e($row['namaMahasiswa']) ?><div class="muted small"><?= e($row['nim']) ?></div></td>
              <td><?= e($row['namaJenisDokumen']) ?><div class="muted small"><?= ($row['metodePenerimaan'] ?? 'Digital') === 'Fisik' ? 'Fisik + digital' : 'Digital' ?></div></td>
              <td class="num"><?= e(tgl($row['deadlineSLA'])) ?></td>
              <td><?= $row['tingkatUrgensi'] === 'Mendesak' ? '<span class="badge b-err">Mendesak</span>' : 'Normal' ?></td>
              <td><?= badgeStatus($row['status']) ?>
                <?php if ($kelasSla !== '' && $kelasSla !== 'b-ok'): ?><div style="margin-top:4px"><span class="badge <?= $kelasSla ?>"><?= e($labelSla) ?></span></div><?php endif; ?></td>
              <td class="act">
                <div class="act-group">
                  <a class="btn sm <?= $row['status'] === 'Menunggu Verifikasi' ? '' : 'sec' ?>" href="detail_verifikasi.php?id=<?= urlencode($row['idPengajuan']) ?>">
                    <?= $row['status'] === 'Menunggu Verifikasi' ? 'Periksa' : 'Detail' ?></a>
                  <?php if (in_array($row['status'], ['Diverifikasi', 'Disetujui'], true)): ?>
                    <a class="btn sm ok" href="detail_verifikasi.php?id=<?= urlencode($row['idPengajuan']) ?>">Unggah hasil</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

