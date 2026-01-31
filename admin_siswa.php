<?php
session_start();
include 'config.php';

$page = 'siswa';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

/* ===================== DATA KELAS ===================== */
$kelas = mysqli_query($conn, "SELECT * FROM kelas ORDER BY tingkat, jurusan, rombel");

/* ===================== SIMPAN/UPDATE SISWA ===================== */
if (isset($_POST['simpan_siswa'])) {
    $id       = $_POST['id'] ?? '';
    $nama     = mysqli_real_escape_string($conn, $_POST['nama']);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $kelas_id = $_POST['kelas_id'];
    $alamat   = mysqli_real_escape_string($conn, $_POST['alamat']);
    $password = $_POST['password'];

    if ($id == '') {
        mysqli_query($conn, "
            INSERT INTO users (username, password, nama_lengkap, jenis_kelamin, kelas_id, alamat, role)
            VALUES ('$username', '$password', '$nama', '$jenis_kelamin', '$kelas_id', '$alamat', 'siswa')
        ");
    } else {
        $q = "UPDATE users SET username='$username', nama_lengkap='$nama', jenis_kelamin='$jenis_kelamin', kelas_id='$kelas_id', alamat='$alamat'";
        if (!empty($password)) { $q .= ", password='$password'"; }
        $q .= " WHERE id='$id'";
        mysqli_query($conn, $q);
    }

    header("Location: admin_siswa.php");
    exit;
}

/* ===================== HAPUS SISWA ===================== */
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM izin WHERE user_id = '$id'");
    mysqli_query($conn, "DELETE FROM absensi WHERE user_id = '$id'");
    mysqli_query($conn, "DELETE FROM users WHERE id = '$id'");
    header("Location: admin_siswa.php");
    exit;
}

/* ===================== AMBIL DATA SISWA ===================== */
$siswa = mysqli_query($conn, "
    SELECT u.*, k.tingkat, k.jurusan, k.rombel
    FROM users u
    JOIN kelas k ON u.kelas_id = k.id
    WHERE u.role='siswa'
    ORDER BY u.nama_lengkap ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Siswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .hide-scrollbar::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="bg-slate-50 flex flex-col md:flex-row min-h-screen text-slate-800">

<!-- SIDEBAR DESKTOP -->
<aside class="w-72 bg-slate-900 h-screen sticky top-0 text-white p-8 flex flex-col hidden md:flex">
    <div class="flex items-center gap-4 mb-12">
        <div class="bg-blue-600 p-3 rounded-2xl shadow-xl shadow-blue-500/20">
            <i data-lucide="shield-check" class="w-8 h-8 text-white"></i>
        </div>
        <span class="text-2xl font-black tracking-tight">E-Presensi</span>
    </div>
    <nav class="space-y-4 flex-1">
        <a href="admin.php" class="flex items-center gap-4 p-4 rounded-2xl text-lg font-semibold transition <?= ($page == 'dashboard') ? 'bg-blue-600 shadow-lg text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
            <i data-lucide="layout-dashboard"></i> Dashboard
        </a>
        <a href="admin_siswa.php" class="flex items-center gap-4 p-4 rounded-2xl text-lg font-semibold transition <?= ($page == 'siswa') ? 'bg-blue-600 shadow-lg text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
            <i data-lucide="users"></i> Data Siswa
        </a>
        <a href="admin_kelas.php" class="flex items-center gap-4 p-4 rounded-2xl text-lg font-semibold transition <?= ($page == 'kelas') ? 'bg-blue-600 shadow-lg' : 'text-slate-400 hover:bg-slate-800' ?>">
            <i data-lucide="school"></i> Data Kelas
        </a>
        <a href="admin_laporan.php" class="flex items-center gap-4 p-4 rounded-2xl text-lg font-semibold transition <?= ($page == 'laporan') ? 'bg-blue-600 shadow-lg text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
            <i data-lucide="clipboard-list"></i> Laporan
        </a>
    </nav>
    <a href="logout.php" class="flex items-center gap-4 text-rose-400 p-4 text-lg font-bold hover:bg-rose-500/10 rounded-2xl transition border-t border-slate-800 mt-auto">
        <i data-lucide="log-out"></i> Keluar
    </a>
</aside>

<!-- HEADER MOBILE -->
<header class="md:hidden bg-slate-900 text-white p-4 sticky top-0 z-50 flex justify-between items-center">
    <span class="font-black text-xl">E-Presensi</span>
    <button id="mobileMenuBtn" class="p-2 rounded bg-blue-600">
        <i data-lucide="menu" class="w-6 h-6"></i>
    </button>
</header>

<!-- MOBILE MENU -->
<nav id="mobileMenu" class="hidden md:hidden bg-slate-800 text-white p-2 flex flex-col gap-2">
    <a href="admin.php" class="block py-3 px-4 rounded hover:bg-slate-700">Dashboard</a>
    <a href="admin_siswa.php" class="block py-3 px-4 rounded bg-blue-600 font-bold">Data Siswa</a>
    <a href="admin_kelas.php" class="block py-3 px-4 rounded hover:bg-slate-700">Data Kelas</a>
    <a href="admin_laporan.php" class="block py-3 px-4 rounded hover:bg-slate-700">Laporan</a>
    <a href="logout.php" class="block py-3 px-4 rounded text-rose-400 hover:bg-rose-500/10">Keluar</a>
</nav>

<!-- MAIN CONTENT -->
<main class="flex-1 p-6 md:p-8">

    <div class="flex flex-col sm:flex-row justify-between items-start mb-6 gap-4">
        <div>
            <h2 class="text-3xl font-black mb-2">Manajemen Siswa</h2>
            <p class="text-slate-500">Tambah dan kelola data siswa</p>
        </div>
        <button onclick="openModal()" class="bg-blue-600 text-white px-6 py-3 rounded-xl font-bold">
            Tambah Siswa
        </button>
    </div>

    <!-- TABEL DESKTOP -->
    <div class="bg-white rounded-3xl overflow-hidden border hidden sm:block">
        <table class="w-full">
            <thead class="bg-slate-100 text-slate-500 uppercase text-sm">
                <tr>
                    <th class="p-4 text-center">Nama</th>
                    <th class="p-4 text-center">Jenis Kelamin</th>
                    <th class="p-4 text-center">Kelas</th>
                    <th class="p-4 text-center">Alamat</th>
                    <th class="p-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while($s = mysqli_fetch_assoc($siswa)): ?>
                <tr class="border-t hover:bg-slate-50">
                    <td class="p-4 text-center"><?= htmlspecialchars($s['nama_lengkap']) ?></td>
                    <td class="p-4 text-center"><?= $s['jenis_kelamin'] ?></td>
                    <td class="p-4 text-center"><?= $s['tingkat'] ?> <?= $s['jurusan'] ?> <?= $s['rombel'] ?></td>
                    <td class="p-4 text-center text-sm text-slate-600"><?= nl2br(htmlspecialchars($s['alamat'])) ?></td>
                    <td class="p-4 text-center">
                        <button onclick='editSiswa(<?= json_encode($s, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="bg-blue-100 text-blue-700 px-4 py-2 rounded-lg font-bold hover:bg-blue-200 transition">Edit</button>
                        <button onclick="return confirm('Hapus siswa?') && (window.location='?hapus=<?= $s['id'] ?>')" class="bg-rose-100 text-rose-700 px-4 py-2 rounded-lg font-bold hover:bg-rose-200 transition ml-2">Hapus</button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- CARD MOBILE -->
    <div class="sm:hidden flex flex-col gap-4">
        <?php mysqli_data_seek($siswa,0); while($s = mysqli_fetch_assoc($siswa)): ?>
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200">
            <p class="font-black text-slate-800 mb-1"><?= $s['nama_lengkap'] ?></p>
            <p class="text-slate-500 text-sm mb-1"><?= $s['jenis_kelamin'] ?> - <?= $s['tingkat'] ?> <?= $s['jurusan'] ?> <?= $s['rombel'] ?></p>
            <p class="text-slate-600 text-sm mb-2"><?= nl2br(htmlspecialchars($s['alamat'])) ?></p>
            <div class="flex gap-2">
                <button onclick='editSiswa(<?= json_encode($s, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="bg-blue-100 text-blue-700 px-4 py-2 rounded-lg font-bold hover:bg-blue-200 transition flex-1">Edit</button>
                <button onclick="return confirm('Hapus siswa?') && (window.location='?hapus=<?= $s['id'] ?>')" class="bg-rose-100 text-rose-700 px-4 py-2 rounded-lg font-bold hover:bg-rose-200 transition flex-1">Hapus</button>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

</main>

<!-- MODAL -->
<div id="modal" class="fixed inset-0 bg-black/40 hidden items-center justify-center">
    <div class="bg-white rounded-3xl w-full max-w-lg p-8">
        <h2 id="modalTitle" class="text-2xl font-black mb-6">Tambah Siswa</h2>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="id" id="id">
            <input type="text" name="nama" id="nama" placeholder="Nama Lengkap" class="w-full border rounded-xl p-3" required>
            <input type="text" name="username" id="username" placeholder="NIS / Username" class="w-full border rounded-xl p-3" required>
            <select name="jenis_kelamin" id="jenis_kelamin" class="w-full border rounded-xl p-3" required>
                <option value="">Pilih Jenis Kelamin</option>
                <option value="Laki-laki">Laki-laki</option>
                <option value="Perempuan">Perempuan</option>
            </select>
            <select name="kelas_id" id="kelas_id" class="w-full border rounded-xl p-3" required>
                <option value="">Pilih Kelas</option>
                <?php mysqli_data_seek($kelas,0); while($k=mysqli_fetch_assoc($kelas)): ?>
                    <option value="<?= $k['id'] ?>"><?= $k['tingkat'] ?> <?= $k['jurusan'] ?> <?= $k['rombel'] ?></option>
                <?php endwhile; ?>
            </select>
            <textarea name="alamat" id="alamat" placeholder="Alamat Lengkap" class="w-full border rounded-xl p-3" rows="3" required></textarea>
            <input type="password" name="password" id="password" placeholder="Password (kosongkan saat edit)" class="w-full border rounded-xl p-3">
            <div class="flex gap-3 pt-4">
                <button type="submit" name="simpan_siswa" class="bg-blue-600 text-white flex-1 py-3 rounded-xl font-bold">Simpan</button>
                <button type="button" onclick="closeModal()" class="bg-slate-200 flex-1 py-3 rounded-xl font-bold">Batal</button>
            </div>
        </form>
    </div>
</div>

<script>
    lucide.createIcons();
    const modal = document.getElementById('modal');
    const modalTitle = document.getElementById('modalTitle');
    const id = document.getElementById('id');
    const nama = document.getElementById('nama');
    const username = document.getElementById('username');
    const kelas_id = document.getElementById('kelas_id');
    const password = document.getElementById('password');
    const alamat = document.getElementById('alamat');

    function openModal(){ modal.classList.remove('hidden'); modal.classList.add('flex'); modalTitle.innerText='Tambah Siswa'; }
    function closeModal(){ modal.classList.add('hidden'); }
    function editSiswa(d){
        openModal();
        modalTitle.innerText = 'Edit Siswa';
        id.value = d.id;
        nama.value = d.nama_lengkap;
        username.value = d.username;
        kelas_id.value = d.kelas_id;
        password.value = '';
        alamat.value = d.alamat;
        jenis_kelamin.value = d.jenis_kelamin;
    }

    // Mobile menu toggle
    const mobileBtn = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    mobileBtn.addEventListener('click', () => mobileMenu.classList.toggle('hidden'));
</script>
</body>
</html>
