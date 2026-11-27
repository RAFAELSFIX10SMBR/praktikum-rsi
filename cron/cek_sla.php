<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/init.php';

$sla = new SLAController();
$hasil = $sla->jalankanPengecekanSLA();

if (PHP_SAPI === 'cli') {
    echo "[{$hasil['waktuCek']}] SLA Checked: {$hasil['diperiksa']}, Updated: {$hasil['diperbarui']}, Failed: {$hasil['gagal']}" . PHP_EOL;
}
