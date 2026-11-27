<?php
declare(strict_types=1);

class RiwayatPengajuanController
{
    public function getDaftarRiwayat(string $nim): array
    {
        $daftar = Pengajuan::findByNim($nim);
        if (empty($daftar)) {
            return [];
        }
        foreach ($daftar as &$item) {
            $histori = HistoriStatus::findByPengajuanId($item['idPengajuan']);
            $item['tanggalPengajuan'] = !empty($histori)
                ? $histori[0]['waktu']
                : $item['tanggalMasuk'];
        }
        unset($item);
        return $daftar;
    }

    public function getDetailAndHistori(string $idPengajuan, string $nim): array
    {
        $pengajuan = Pengajuan::findById($idPengajuan);
        if ($pengajuan === null || $pengajuan['nim'] !== $nim) {
            return ['berhasil' => false, 'pesan' => 'Pengajuan tidak ditemukan'];
        }
        $pengajuan['syaratSalinanParsed'] = json_decode((string) $pengajuan['syaratSalinan'], true) ?? [];
        $histori = HistoriStatus::findByPengajuanId($idPengajuan);
        $lampiran = Lampiran::getByPengajuan($idPengajuan);
        return [
            'berhasil'  => true,
            'pengajuan' => $pengajuan,
            'histori'   => $histori,
            'lampiran'  => $lampiran,
        ];
    }
}
