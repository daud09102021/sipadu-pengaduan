<?php
session_start();
require_once 'config/Database.php';
require_once 'models/Pengguna.php';
require_once 'models/Pengaduan.php';

$db = Database::getInstance();
$action = $_GET['action'] ?? 'login';
$user = isset($_SESSION['user_id']) ? $db->getPengguna($_SESSION['user_id']) : null;

// --- PROSES LOGIN (HASH) ---
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $pass = $_POST['password'];

    $stmt = $db->getPdo()->prepare("SELECT * FROM pengguna WHERE email = ?");
    $stmt->execute([$email]);
    $userLogin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($userLogin && password_verify($pass, $userLogin['password'])) {
        $_SESSION['user_id'] = $userLogin['id'];
        header("Location: index.php?action=dashboard");
        exit;
    } else {
        $error = "Email / Password salah!";
    }
}

// --- PROSES REGISTER ---
if ($action === 'proses_register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $peran = $_POST['peran'];
    
    // Hash password
    $pass_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Cek apakah email sudah ada di database
    $stmt = $db->getPdo()->prepare("SELECT * FROM pengguna WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        // JIKA EMAIL SUDAH ADA:
        $error_register = "Email sudah terdaftar! Silakan gunakan email lain atau login.";
        
        // PENTING: Ubah action menjadi 'register' agar halaman tetap di form daftar
        $action = 'register'; 
        
    } else {
        // JIKA EMAIL BELUM ADA (Proses Simpan):
        $dataUser = [
            'nama' => $nama,
            'email' => $email,
            'password' => $pass_hash,
            'peran' => $peran
        ];
        
        if ($db->simpanPengguna($dataUser)) {
            header("Location: index.php?registered=1");
            exit;
        } else {
            $error_register = "Terjadi kesalahan sistem. Gagal mendaftar.";
            $action = 'register';
        }
    }
}
// --- LOGOUT ---
if ($action === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Proteksi Halaman
if (!$user && $action !== 'login' && $action !== 'register' && $action !== 'proses_register') {
    header("Location: index.php");
    exit;
}

// --- SIMPAN PENGADUAN (UPLOAD GAMBAR) ---
if ($action === 'simpan_pengaduan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $idBaru = "PG" . strtoupper(uniqid());
    $nama_file = null;

    if (isset($_FILES['bukti_gambar']) && $_FILES['bukti_gambar']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['bukti_gambar']['tmp_name'];
        $file_name = $_FILES['bukti_gambar']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($file_ext, ['jpg', 'jpeg', 'png']) && $_FILES['bukti_gambar']['size'] < 2000000) {
            $nama_file = $idBaru . "_" . time() . "." . $file_ext;
            $path_upload = __DIR__ . "/uploads/" . $nama_file;
            move_uploaded_file($file_tmp, $path_upload);
        }
    }

    $data = [
        'id' => $idBaru,
        'id_mahasiswa' => $user['id'],
        'kategori' => $_POST['kategori'],
        'deskripsi' => $_POST['deskripsi'],
        'status' => 'Baru',
        'tanggapan' => '-',
        'bukti_gambar' => $nama_file
    ];

    $db->simpanPengaduan($data);
    header("Location: index.php?action=dashboard&success=1");
    exit;
}

// --- UBAH STATUS (OBSERVER) ---
if ($action === 'ubah_status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id_pengaduan'];
    $statusBaru = $_POST['status'];
    $tanggapan = $_POST['tanggapan'];

    $dataLama = $db->getPengaduan($id);
    $dataLama['status'] = $statusBaru;
    $dataLama['tanggapan'] = $tanggapan;

    $pengaduanObj = new Pengaduan($dataLama);
    $pengaduanObj->attachObserver(new PencatatNotifikasi());
    $pengaduanObj->setStatus($statusBaru, $tanggapan);

    $db->updatePengaduan($id, $statusBaru, $tanggapan);
    header("Location: index.php?action=dashboard&success=1");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Sistem Pengaduan Mahasiswa</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php if (!$user): ?>
        <?php if ($action === 'register'): ?>
            <!-- HALAMAN REGISTER -->
            <div class="login-container">
                <h2>Daftar Akun</h2>
                <?php if (isset($error_register)) echo "<p class='error'>$error_register</p>"; ?>
                <form method="POST" action="index.php?action=proses_register">
                    <input type="text" name="nama" placeholder="Nama Lengkap" required>
                    <input type="email" name="email" placeholder="Email Aktif" required>
                    <input type="password" name="password" placeholder="Password (min. 6 karakter)" required minlength="6">
                    <select name="peran" required>
                        <option value="" disabled selected>-- Daftar Sebagai --</option>
                        <option value="mahasiswa">Mahasiswa</option>
                        <option value="staf">Staf Akademik</option>
                    </select>
                    <button type="submit">Daftar Sekarang</button>
                </form>
                <p style="margin-top: 15px; font-size: 14px;">
                    Sudah punya akun? <a href="index.php" style="color: #2563eb; font-weight: bold;">Login di sini</a>
                </p>
            </div>
        <?php else: ?>
            <!-- HALAMAN LOGIN -->
            <div class="login-container">
                <h2>Login Sistem</h2>
                <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
                <?php if (isset($_GET['registered'])) echo "<p style='color:green; font-size:14px; font-weight:bold;'>Pendaftaran Berhasil! Silakan Login.</p>"; ?>
                <form method="POST" action="index.php?action=login">
                    <input type="email" name="email" placeholder="Email Kampus" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <button type="submit">Masuk</button>
                </form>
                <p style="margin-top: 15px; font-size: 14px;">
                    Belum punya akun? <a href="index.php?action=register" style="color: #2563eb; font-weight: bold;">Daftar di sini</a>
                </p>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- NAVBAR -->
        <nav>
            <div><?= $user['nama'] ?> (<?= $user['peran'] ?>)</div>
            <a href="index.php?action=logout">Logout</a>
        </nav>

        <div class="container">
            <?php if (isset($_GET['success'])) echo "<div class='alert success'>Berhasil diproses!</div>"; ?>

            <!-- DASHBOARD MAHASISWA -->
            <?php if ($user['peran'] === 'mahasiswa'):
                $mahasiswa = new Mahasiswa($user);
                $semua = $db->getAllPengaduan();
                $pengaduanSaya = array_filter($semua, fn($p) => $p['id_mahasiswa'] === $user['id']);
                $notifs = $db->getNotifikasi($user['id']);
            ?>
                <h2>Halo, <?= $mahasiswa->getNama() ?></h2>
                <p><?= $mahasiswa->getRoleInfo() ?></p>

                <div class="grid-2">
                    <div class="card">
                        <h3>Buat Pengaduan Baru</h3>
                        <form method="POST" action="index.php?action=simpan_pengaduan" enctype="multipart/form-data">
                            <select name="kategori" required>
                                <option value="Akademik">Akademik</option>
                                <option value="Fasilitas">Fasilitas</option>
                                <option value="Administrasi">Administrasi</option>
                            </select>
                            <textarea name="deskripsi" rows="4" placeholder="Jelaskan masalah Anda..." required></textarea>

                            <label style="font-size: 12px; color: #666; margin-top: 5px; display: block;">Upload Bukti Gambar (Opsional, Max 2MB):</label>
                            <input type="file" name="bukti_gambar" accept="image/jpeg, image/png, image/jpg">

                            <button type="submit">Kirim Laporan</button>
                        </form>
                    </div>

                    <div class="card">
                        <h3>Notifikasi Anda</h3>
                        <?php if (empty($notifs)): ?>
                            <p>Belum ada notifikasi.</p>
                            <?php else: foreach ($notifs as $n): ?>
                                <div class="notif-box">
                                    <p><?= $n['pesan'] ?></p>
                                    <small><?= date('H:i', strtotime($n['waktu'])) ?></small>
                                </div>
                        <?php endforeach;
                        endif; ?>
                    </div>
                </div>

                <div class="card" style="margin-top: 20px;">
                    <h3>Riwayat Pengaduan</h3>
                    <table>
                        <tr>
                            <th>Bukti</th>
                            <th>ID</th>
                            <th>Kategori</th>
                            <th>Deskripsi</th>
                            <th>Status</th>
                            <th>Tanggapan</th>
                        </tr>
                        <?php if (empty($pengaduanSaya)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center;">Belum ada pengaduan.</td>
                            </tr>
                            <?php else: foreach ($pengaduanSaya as $p): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($p['bukti_gambar'])): ?>
                                            <a href="./uploads/<?= $p['bukti_gambar'] ?>" target="_blank">
                                                <img src="./uploads/<?= $p['bukti_gambar'] ?>" alt="Bukti" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                            </a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $p['id'] ?></td>
                                    <td><?= $p['kategori'] ?></td>
                                    <td><?= $p['deskripsi'] ?></td>
                                    <td><span class="badge <?= strtolower($p['status']) ?>"><?= $p['status'] ?></span></td>
                                    <td><?= $p['tanggapan'] ?? '-' ?></td>
                                </tr>
                        <?php endforeach;
                        endif; ?>
                    </table>
                </div>

                <!-- DASHBOARD STAF -->
            <?php elseif ($user['peran'] === 'staf'):
                $staf = new StafAkademik($user);
                $semua = $db->getAllPengaduan();
            ?>
                <h2>Dashboard Pengelolaan</h2>
                <p><?= $staf->getRoleInfo() ?></p>

                <div class="card">
                    <table>
                        <tr>
                            <th>ID</th>
                            <th>Mahasiswa</th>
                            <th>Kategori</th>
                            <th>Deskripsi</th>
                            <th>Bukti</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                        <?php foreach ($semua as $p):
                            $mhs = $db->getPengguna($p['id_mahasiswa']);
                        ?>
                            <tr>
                                <td><?= $p['id'] ?></td>
                                <td><?= $mhs['nama'] ?></td>
                                <td><?= $p['kategori'] ?></td>
                                <td><?= $p['deskripsi'] ?></td>
                                <td>
                                    <?php if (!empty($p['bukti_gambar'])): ?>
                                        <a href="./uploads/<?= $p['bukti_gambar'] ?>" target="_blank">
                                            <img src="./uploads/<?= $p['bukti_gambar'] ?>" alt="Bukti" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= strtolower($p['status']) ?>"><?= $p['status'] ?></span></td>
                                <td>
                                    <form method="POST" action="index.php?action=ubah_status" class="inline-form">
                                        <input type="hidden" name="id_pengaduan" value="<?= $p['id'] ?>">
                                        <select name="status">
                                            <option value="Baru" <?= $p['status'] == 'Baru' ? 'selected' : '' ?>>Baru</option>
                                            <option value="Diproses" <?= $p['status'] == 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                                            <option value="Selesai" <?= $p['status'] == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                        </select>
                                        <input type="text" name="tanggapan" placeholder="Tulis tanggapan..." value="<?= $p['tanggapan'] ?? '' ?>" required>
                                        <button type="submit">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</body>

</html>