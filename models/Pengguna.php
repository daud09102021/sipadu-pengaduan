<?php
abstract class Pengguna
{
    protected $id;
    protected $nama;
    protected $email;
    protected $password;

    public function __construct($data)
    {
        $this->id = $data['id'];
        $this->nama = $data['nama'];
        $this->email = $data['email'];
        $this->password = $data['password'];
    }

    public function getId()
    {
        return $this->id;
    }
    public function getNama()
    {
        return $this->nama;
    }
    abstract public function getRoleInfo();
}

class Mahasiswa extends Pengguna
{
    private $nim;
    private $jurusan;

    public function __construct($data)
    {
        parent::__construct($data);
        // Gunakan ?? agar tidak error jika data NULL (baru register)
        $this->nim = $data['nim'] ?? 'Belum diisi';
        $this->jurusan = $data['jurusan'] ?? 'Belum diisi';
    }

    public function getRoleInfo()
    {
        return "Mahasiswa - NIM: {$this->nim}";
    }
}

class StafAkademik extends Pengguna
{
    private $jabatan;

    public function __construct($data)
    {
        parent::__construct($data);
        $this->jabatan = $data['jabatan'] ?? 'Staf Umum';
    }

    public function getRoleInfo()
    {
        return "Staf - {$this->jabatan}";
    }
}
