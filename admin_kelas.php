<?php
include 'config.php';

$page = 'kelas';

// PROTEKSI ADMIN
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// SIMPAN KELAS
if (isset($_POST['simpan'])) {
    $tingkat = mysqli_real_escape_string($conn, $_POST['tingkat']);
    $jurusan = mysqli_real_escape_string($conn, $_POST['jurusan']);
    $rombel  = mysqli_real_escape_string($conn, $_POST['rombel']);

    $cek = mysqli_query($conn, "
        SELECT id FROM kelas 
        WHERE tingkat='$tingkat' 
        AND jurusan='$jurusan' 
        AND rombel='$rombel'
    ");

    if (mysqli_num_rows($cek) == 0) {
        mysqli_query($conn, "
            INSERT INTO kelas (tingkat, jurusan, rombel)
            VALUES ('$tingkat','$jurusan','$rombel')
        ");
    }

    header("Location: admin_kelas.php");
    exit;
}

// AMBIL DATA KELAS
$kelas = mysqli_query($conn, "
    SELECT * FROM kelas
    ORDER BY tingkat, jurusan, rombel
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kelas</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .hide-scrollbar::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="bg-slate-50 flex flex-col md:flex-row min-h-screen text-slate-800 font-sans">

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

<!-- MOBILE MENU TOGGLE -->
<nav id="mobileMenu" class="hidden md:hidden bg-slate-800 text-white p-2 flex flex-col gap-2 overflow-y-auto max-h-[60vh]">
    <a href="admin.php" class="block py-3 px-4 rounded hover:bg-slate-700">Dashboard</a>
    <a href="admin_siswa.php" class="block py-3 px-4 rounded hover:bg-slate-700">Data Siswa</a>
    <a href="admin_kelas.php" class="block py-3 px-4 rounded bg-blue-600 font-bold">Data Kelas</a>
    <a href="admin_laporan.php" class="block py-3 px-4 rounded hover:bg-slate-700">Laporan</a>
    <a href="logout.php" class="block py-3 px-4 rounded text-rose-400 hover:bg-rose-500/10">Keluar</a>
</nav>

<!-- MAIN CONTENT -->
<main class="flex-1 p-6 md:p-8">

    <h1 class="text-3xl font-black mb-2">Manajemen Kelas</h1>
    <p class="text-slate-500 mb-8">Tambah dan kelola data kelas</p>

    <!-- FORM TAMBAH KELAS -->
    <div class="bg-white p-6 rounded-2xl mb-8 border border-slate-200">
        <h2 class="font-bold mb-4">Tambah Kelas</h2>
        <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
            <select name="tingkat" required class="border rounded-xl px-4 py-3">
                <option value="">Tingkat</option>
                <option value="X">X</option>
                <option value="XI">XI</option>
                <option value="XII">XII</option>
            </select>

            <input type="text" name="jurusan" required placeholder="Jurusan (RPL)" class="border rounded-xl px-4 py-3">

            <select name="rombel" required class="border rounded-xl px-4 py-3">
                <option value="">Rombel</option>
                <option value="A">A</option>
                <option value="B">B</option>
                <option value="C">C</option>
            </select>

            <button name="simpan" class="bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700">
                Simpan
            </button>
        </form>
    </div>

    <!-- TABEL DESKTOP -->
    <div class="bg-white rounded-2xl overflow-hidden border hidden sm:block">
        <table class="w-full table-auto">
            <thead class="bg-slate-100 text-slate-500 uppercase text-sm">
                <tr>
                    <th class="p-4 text-center">No</th>
                    <th class="p-4 text-center">Tingkat</th>
                    <th class="p-4 text-center">Jurusan</th>
                    <th class="p-4 text-center">Rombel</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($kelas) > 0): $no=1; ?>
                    <?php while($k = mysqli_fetch_assoc($kelas)): ?>
                    <tr class="border-t hover:bg-slate-50">
                        <td class="p-4 text-center"><?= $no++ ?></td>
                        <td class="p-4 text-center"><?= $k['tingkat'] ?></td>
                        <td class="p-4 text-center"><?= $k['jurusan'] ?></td>
                        <td class="p-4 text-center"><?= $k['rombel'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="p-6 text-center text-slate-400 italic">Belum ada data kelas</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- CARD MOBILE -->
    <div class="sm:hidden flex flex-col gap-4">
        <?php
        mysqli_data_seek($kelas, 0);
        if(mysqli_num_rows($kelas) > 0):
            $no=1;
            while($k = mysqli_fetch_assoc($kelas)): ?>
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200">
            <div class="flex justify-between items-center mb-2">
                <p class="font-black text-slate-800">#<?= $no++ ?> <?= $k['tingkat'] ?> <?= $k['jurusan'] ?> <?= $k['rombel'] ?></p>
            </div>
        </div>
        <?php endwhile; else: ?>
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 text-center text-slate-400 italic">Belum ada data kelas</div>
        <?php endif; ?>
    </div>

</main>

<script>
    lucide.createIcons();

    // Mobile menu toggle
    const mobileBtn = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    mobileBtn.addEventListener('click', () => {
        mobileMenu.classList.toggle('hidden');
    });
</script>
</body>
</html>
