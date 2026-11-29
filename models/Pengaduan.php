<?php
require_once 'PencatatNotifikasi.php';

class Pengaduan
{
    private $id;
    private $id_mahasiswa;
    private $kategori;
    private $deskripsi;
    private $status;
    private $tanggapan;
    private $observers = [];

    public function __construct($data)
    {
        $this->id = $data['id'];
        $this->id_mahasiswa = $data['id_mahasiswa'];
        $this->kategori = $data['kategori'];
        $this->deskripsi = $data['deskripsi'];
        $this->status = $data['status'] ?? 'Baru';
        $this->tanggapan = $data['tanggapan'] ?? '';
    }

    public function attachObserver($observer)
    {
        $this->observers[] = $observer;
    }

    public function notifyObservers()
    {
        foreach ($this->observers as $observer) {
            $observer->update($this);
        }
    }

    public function setStatus($status_baru, $tanggapan)
    {
        $this->status = $status_baru;
        $this->tanggapan = $tanggapan;
        $this->notifyObservers();
    }

    public function getId()
    {
        return $this->id;
    }
    public function getIdMahasiswa()
    {
        return $this->id_mahasiswa;
    }
    public function getStatus()
    {
        return $this->status;
    }
    public function getKategori()
    {
        return $this->kategori;
    }
}
