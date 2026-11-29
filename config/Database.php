<?php
class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        try {
            // Konfigurasi Laragon (default: root, tanpa password)
            $this->pdo = new PDO('mysql:host=localhost;dbname=sipadu_db', 'root', '');
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("Koneksi Database Gagal: " . $e->getMessage());
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) self::$instance = new Database();
        return self::$instance;
    }

    public function getPdo()
    {
        return $this->pdo;
    }

    // --- FUNGSI PENGGUNA ---
    public function getPengguna($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function simpanPengguna($data)
    {
        $stmt = $this->pdo->prepare("INSERT INTO pengguna (nama, email, password, peran) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$data['nama'], $data['email'], $data['password'], $data['peran']]);
    }

    // --- FUNGSI PENGADUAN ---
    public function getAllPengaduan()
    {
        $stmt = $this->pdo->query("SELECT * FROM pengaduan");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPengaduan($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM pengaduan WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function simpanPengaduan($data)
    {
        $stmt = $this->pdo->prepare("INSERT INTO pengaduan (id, id_mahasiswa, kategori, deskripsi, status, tanggapan, bukti_gambar) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['id'],
            $data['id_mahasiswa'],
            $data['kategori'],
            $data['deskripsi'],
            $data['status'],
            $data['tanggapan'],
            $data['bukti_gambar']
        ]);
    }

    public function updatePengaduan($id, $status, $tanggapan)
    {
        $stmt = $this->pdo->prepare("UPDATE pengaduan SET status = ?, tanggapan = ? WHERE id = ?");
        $stmt->execute([$status, $tanggapan, $id]);
    }

    // --- FUNGSI NOTIFIKASI ---
    public function simpanNotifikasi($userId, $pesan)
    {
        $stmt = $this->pdo->prepare("INSERT INTO notifikasi (user_id, pesan) VALUES (?, ?)");
        $stmt->execute([$userId, $pesan]);
    }

    public function getNotifikasi($userId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM notifikasi WHERE user_id = ? ORDER BY waktu DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
