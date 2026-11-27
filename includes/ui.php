<?php
declare(strict_types=1);

const BULAN_ID = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function ico(string $nama, int $ukuran = 18): string
{
    $paths = [
        'bell'    => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'check'   => '<path d="M5 12l5 5L20 7"/>',
        'file'    => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/>',
        'file-x' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 12l6 6m0-6-6 6"/>',
        'alert'   => '<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17v.5"/>',
        'info'    => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.5"/>',
        'inbox'   => '<path d="M4 13l2-8h12l2 8"/><path d="M4 13v6h16v-6h-5l-1 2h-4l-1-2z"/>',
        'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'back'    => '<path d="M15 6l-6 6 6 6"/>',
    ];
    $isi = $paths[$nama] ?? '';
    return '<svg width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $isi . '</svg>';
}

function tgl(?string $waktu, bool $denganJam = false): string
{
    if ($waktu === null || $waktu === '') {
        return '-';
    }
    try {
        $d = new DateTimeImmutable($waktu);
    } catch (Throwable $e) {
        return e($waktu);
    }
    $teks = $d->format('j') . ' ' . BULAN_ID[(int) $d->format('n')] . ' ' . $d->format('Y');
    return $denganJam ? $teks . ', ' . $d->format('H:i') : $teks;
}

function kelasStatus(string $status): string
{
    return match ($status) {
        'Menunggu Verifikasi', 'Diverifikasi' => 'b-info',
        'Menunggu Approval'                   => 'b-warn',
        'Disetujui'                           => 'b-ok',
        'Ditolak'                             => 'b-err',
        'Selesai'                             => 'b-done',
        default                               => 'b-mute',
    };
}

function badgeStatus(string $status): string
{
    return '<span class="badge ' . kelasStatus($status) . '">' . e($status) . '</span>';
}

function inisial(string $nama): string
{
    $nama = trim(preg_replace('/,.*$/', '', $nama) ?? $nama);
    $kata = preg_split('/\s+/', $nama) ?: [];
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        $hasil .= preg_match('/^./u', $k, $m) ? strtoupper($m[0]) : '';
    }
    return $hasil !== '' ? $hasil : '?';
}

function namaDepan(string $nama): string
{
    $kata = preg_split('/\s+/', trim($nama)) ?: [];
    return $kata[0] ?? $nama;
}

function stepper(string $status, bool $butuhApproval): string
{
    if (in_array($status, ['Ditolak', 'Dibatalkan'], true)) {
        return '';
    }
    $tahap = $butuhApproval
        ? ['Diajukan', 'Diverifikasi', 'Menunggu approval', 'Disetujui', 'Selesai']
        : ['Diajukan', 'Diverifikasi', 'Selesai'];
    $peta = $butuhApproval
        ? ['Menunggu Verifikasi' => 0, 'Diverifikasi' => 1, 'Menunggu Approval' => 2, 'Disetujui' => 3, 'Selesai' => 4]
        : ['Menunggu Verifikasi' => 0, 'Diverifikasi' => 1, 'Selesai' => 2];
    $posisi = $peta[$status] ?? 0;
    $akhir = count($tahap) - 1;
    $html = '<div class="stepper">';
    foreach ($tahap as $i => $nama) {
        $kelas = $i < $posisi || ($status === 'Selesai') ? 'done' : ($i === $posisi ? 'now' : '');
        $html .= '<div class="st ' . $kelas . '"><span class="st-dot">' . ($kelas === 'done' ? ico('check', 14) : $i + 1)
            . '</span>' . e($nama) . '</div>';
        if ($i < $akhir) {
            $html .= '<div class="st-line ' . ($i < $posisi || $status === 'Selesai' ? 'done' : '') . '"></div>';
        }
    }
    return $html . '</div>';
}

function infoSla(array $p): array
{
    // Mengembalikan [label, kelas badge] berdasarkan deadline dan penanda SLA.
    if (!in_array($p['status'], ['Menunggu Verifikasi', 'Diverifikasi', 'Menunggu Approval', 'Disetujui'], true)) {
        return ['-', ''];
    }
    $deadline = new DateTimeImmutable((string) $p['deadlineSLA']);
    if (new DateTimeImmutable('now') > $deadline) {
        return ['Terlambat', 'b-err'];
    }
    return KalenderKerja::hitungSisaHariKerja(new DateTimeImmutable('now'), $deadline) <= 1 ? ['Mendekati Deadline', 'b-warn'] : ['Aman', 'b-ok'];
}
