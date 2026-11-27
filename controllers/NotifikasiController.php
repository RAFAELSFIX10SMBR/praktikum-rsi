<?php
declare(strict_types=1);

class NotifikasiController
{
    public function getDaftarNotifikasi(string $nim): array
    {
        return Notifikasi::findByNim($nim);
    }

    public function getBadgeUnreadCount(string $nim): int
    {
        return Notifikasi::countUnread($nim);
    }

    public function readNotifikasi(string $idNotifikasi, string $nim): bool
    {
        return Notifikasi::markAsRead($idNotifikasi, $nim);
    }
}
