<?php
class PencatatNotifikasi
{
    public function update(Pengaduan $pengaduan)
    {
        $db = Database::getInstance();
        $pesan = "Pengaduan #{$pengaduan->getId()} ({$pengaduan->getKategori()}) diperbarui menjadi: {$pengaduan->getStatus()}";

        // Simpan ke database
        $db->simpanNotifikasi($pengaduan->getIdMahasiswa(), $pesan);
    }
}
