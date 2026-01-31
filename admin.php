<?php 
include 'config.php'; 

// 1. SET WAKTU & PROTEKSI HALAMAN
date_default_timezone_set('Asia/Jakarta'); 
$tgl_sekarang = date('Y-m-d'); 

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$page = 'dashboard'; 

// 2. LOGIKA HAPUS DATA
if (isset($_GET['hapus']) && isset($_GET['type'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    $type = $_GET['type'];
    
    if ($type == 'Hadir') {
        mysqli_query($conn, "DELETE FROM absensi WHERE id = '$id_hapus'");
    } elseif ($type == 'Izin') {
        mysqli_query($conn, "DELETE FROM izin WHERE id = '$id_hapus'");
    }
    
    header("Location: admin.php"); 
    exit();
}

// 3. AMBIL STATISTIK REAL-TIME
$q_total = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE LOWER(role)='siswa'");
$total_siswa = (int)(mysqli_fetch_assoc($q_total)['total'] ?? 0);

$q_hadir = mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) AS total FROM absensi WHERE DATE(tgl_absen) = '$tgl_sekarang'");
$hadir_hari_ini = (int)(mysqli_fetch_assoc($q_hadir)['total'] ?? 0);

$q_izin = mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) AS total FROM izin WHERE '$tgl_sekarang' BETWEEN DATE(tgl_mulai) AND DATE(tgl_selesai)");
$izin_hari_ini = (int)(mysqli_fetch_assoc($q_izin)['total'] ?? 0);

$q_alpa = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM users
    WHERE LOWER(role) = 'siswa'
    AND id NOT IN (SELECT user_id FROM absensi WHERE DATE(tgl_absen) = '$tgl_sekarang')
    AND id NOT IN (SELECT user_id FROM izin WHERE '$tgl_sekarang' BETWEEN DATE(tgl_mulai) AND DATE(tgl_selesai))
");
$alpa_hari_ini = (int)(mysqli_fetch_assoc($q_alpa)['total'] ?? 0);

// Ambil data aktivitas terbaru
$q_log = mysqli_query($conn, "
    SELECT * FROM (
        SELECT 
            a.id,
            u.nama_lengkap,
            a.jam_masuk AS info,
            'Hadir' AS status,
            CONCAT(a.tgl_absen, ' ', a.jam_masuk) AS sort_time
        FROM absensi a
        JOIN users u ON a.user_id = u.id
        WHERE a.tgl_absen = '$tgl_sekarang'

        UNION ALL

        SELECT 
            i.id,
            u.nama_lengkap,
            i.alasan AS info,
            'Izin' AS status,
            i.created_at AS sort_time
        FROM izin i
        JOIN users u ON i.user_id = u.id
        WHERE DATE(i.created_at) = '$tgl_sekarang'
    ) aktivitas
    ORDER BY sort_time DESC
    LIMIT 15
");

// Ambil daftar alpa
$q_alpa_list = mysqli_query($conn, "
    SELECT id, nama_lengkap
    FROM users
    WHERE LOWER(role) = 'siswa'
    AND id NOT IN (SELECT user_id FROM absensi WHERE DATE(tgl_absen) = '$tgl_sekarang')
    AND id NOT IN (SELECT user_id FROM izin WHERE '$tgl_sekarang' BETWEEN DATE(tgl_mulai) AND DATE(tgl_selesai))
    ORDER BY nama_lengkap ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - E-Presensi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .hide-scrollbar::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="bg-slate-50 flex flex-col md:flex-row min-h-screen text-slate-800 font-sans">

    <!-- Sidebar Desktop -->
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

    <!-- Mobile Navbar -->
    <nav class="bg-slate-900 text-white p-4 flex justify-between items-center md:hidden sticky top-0 z-50">
        <span class="font-black text-xl">E-Presensi</span>
        <button id="mobileMenuBtn" class="p-2 rounded bg-blue-600">
            <i data-lucide="menu" class="w-6 h-6"></i>
        </button>
    </nav>
    <div id="mobileMenu" class="hidden bg-slate-800 text-white p-4 space-y-2 md:hidden">
        <a href="admin.php" class="block py-2 px-4 rounded hover:bg-slate-700">Dashboard</a>
        <a href="admin_siswa.php" class="block py-2 px-4 rounded hover:bg-slate-700">Data Siswa</a>
        <a href="admin_kelas.php" class="block py-2 px-4 rounded hover:bg-slate-700">Data Kelas</a>
        <a href="admin_laporan.php" class="block py-2 px-4 rounded hover:bg-slate-700">Laporan</a>
        <a href="logout.php" class="block py-2 px-4 rounded text-rose-400 hover:bg-rose-500/10">Keluar</a>
    </div>

    <main class="flex-1 p-6 md:p-8">

        <!-- Header -->
        <header class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-10 gap-6">
            <div>
                <h2 class="text-3xl font-black mb-2">Dashboard Monitor</h2>
                <p class="text-slate-500"><?= date('l, d F Y') ?></p>
            </div>
            <div class="flex items-center gap-5 bg-white p-3 pr-6 rounded-3xl shadow-sm border border-slate-200">
                <div class="w-14 h-14 bg-blue-600 rounded-2xl flex items-center justify-center text-white text-2xl font-black">
                    <?= strtoupper(substr($_SESSION['user']['nama_lengkap'], 0, 1)) ?>
                </div>
                <div>
                    <p class="text-lg font-black text-slate-800 leading-none"><?= $_SESSION['user']['nama_lengkap'] ?></p>
                    <p class="text-md text-blue-600 font-bold mt-1 capitalize"><?= $_SESSION['user']['role'] ?></p>
                </div>
            </div>
        </header>

        <!-- Dashboard Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6 mb-10">
            <div class="bg-white p-6 sm:p-8 rounded-[2.5rem] shadow-xl border border-slate-100">
                <p class="text-slate-400 text-sm font-black uppercase tracking-widest mb-2">Total Siswa</p>
                <h2 class="text-4xl sm:text-5xl font-black text-slate-800"><?= $total_siswa ?></h2>
            </div>
            <div class="bg-white p-6 sm:p-8 rounded-[2.5rem] shadow-xl border-b-8 border-emerald-500">
                <p class="text-emerald-500 text-sm font-black uppercase tracking-widest mb-2">Hadir</p>
                <h2 class="text-4xl sm:text-5xl font-black text-slate-800"><?= $hadir_hari_ini ?></h2>
            </div>
            <div class="bg-white p-6 sm:p-8 rounded-[2.5rem] shadow-xl border-b-8 border-amber-500">
                <p class="text-amber-500 text-sm font-black uppercase tracking-widest mb-2">Izin</p>
                <h2 class="text-4xl sm:text-5xl font-black text-slate-800"><?= $izin_hari_ini ?></h2>
            </div>
            <div class="bg-white p-6 sm:p-8 rounded-[2.5rem] shadow-xl border-b-8 border-rose-500">
                <p class="text-rose-500 text-sm font-black uppercase tracking-widest mb-2">Alpa</p>
                <h2 class="text-4xl sm:text-5xl font-black text-slate-800"><?= $alpa_hari_ini ?></h2>
            </div>
        </div>

        <!-- Aktivitas Terbaru & Daftar Alpa -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8">

            <!-- Desktop Table -->
            <div class="lg:col-span-2 bg-white rounded-[2.5rem] shadow-xl border border-slate-200 overflow-x-auto hidden sm:block">
                <table class="w-full table-auto">
                    <thead class="bg-slate-50 text-slate-400 text-xs uppercase font-bold border-b">
                        <tr>
                            <th class="p-4 text-center">Nama Siswa</th>
                            <th class="p-4 text-center">Waktu/Info</th>
                            <th class="p-4 text-center">Status</th>
                            <th class="p-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php while($row = mysqli_fetch_assoc($q_log)): ?>
                        <tr class="hover:bg-blue-50/30 transition group">
                            <td class="p-4 text-center font-black text-slate-800"><?= $row['nama_lengkap'] ?></td>
                            <td class="p-4 text-center text-slate-500 font-bold italic"><?= $row['info'] ?></td>
                            <td class="p-4 text-center">
                                <span class="px-4 py-1 <?= $row['status']=='Hadir'?'bg-emerald-100 text-emerald-700 border-emerald-200':'bg-amber-100 text-amber-700 border-amber-200' ?> rounded-lg text-[10px] font-black uppercase border">
                                    <?= $row['status'] ?>
                                </span>
                            </td>
                            <td class="p-4 text-center">
                                <a href="?hapus=<?= $row['id'] ?>&type=<?= $row['status'] ?>" onclick="return confirm('Hapus data ini?')"
                                   class="inline-flex items-center justify-center w-10 h-10 bg-rose-500 text-white rounded-xl hover:bg-rose-700 transition-all shadow-md shadow-rose-500/30">
                                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="lg:col-span-2 bg-white rounded-[2.5rem] shadow-xl border border-slate-200 p-4 sm:hidden flex flex-col gap-4">
                <?php
                mysqli_data_seek($q_log, 0);
                while($row = mysqli_fetch_assoc($q_log)): ?>
                <div class="p-4 bg-slate-50 rounded-2xl shadow-sm">
                    <div class="flex justify-between items-center mb-2">
                        <p class="font-black text-slate-800"><?= $row['nama_lengkap'] ?></p>
                        <a href="?hapus=<?= $row['id'] ?>&type=<?= $row['status'] ?>" onclick="return confirm('Hapus data ini?')"
                           class="w-8 h-8 bg-rose-500 text-white rounded-lg flex items-center justify-center hover:bg-rose-700 transition">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </a>
                    </div>
                    <p class="text-slate-500 text-sm italic mb-1"><?= $row['info'] ?></p>
                    <span class="px-2 py-1 <?= $row['status']=='Hadir'?'bg-emerald-100 text-emerald-700 border-emerald-200':'bg-amber-100 text-amber-700 border-amber-200' ?> rounded-lg text-[10px] font-black uppercase border">
                        <?= $row['status'] ?>
                    </span>
                </div>
                <?php endwhile; ?>
            </div>

            <!-- Daftar Alpa -->
            <div class="bg-white rounded-[2.5rem] shadow-xl border border-slate-200 overflow-y-auto max-h-[400px] sm:max-h-[500px]">
                <div class="p-6 sm:p-8 border-b bg-rose-50/50">
                    <h3 class="text-2xl font-black text-rose-600 flex items-center gap-3">
                        <i data-lucide="user-x"></i> Daftar Alpa
                    </h3>
                </div>
                <div class="p-4 sm:p-6 space-y-3">
                    <?php if(mysqli_num_rows($q_alpa_list) > 0):
                        while($alpa = mysqli_fetch_assoc($q_alpa_list)): ?>
                        <div class="flex items-center justify-between p-4 bg-rose-50 border border-rose-100 rounded-2xl group">
                            <div>
                                <p class="font-black text-slate-800 leading-none"><?= $alpa['nama_lengkap'] ?></p>
                                <p class="text-[10px] text-rose-500 font-bold uppercase tracking-widest mt-1">Tanpa Keterangan</p>
                            </div>
                            <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center shadow-sm text-rose-500 animate-pulse">
                                <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            </div>
                        </div>
                    <?php endwhile; 
                    else: ?>
                        <div class="text-center py-10">
                            <i data-lucide="check-circle-2" class="w-16 h-16 mx-auto text-emerald-400 mb-4"></i>
                            <p class="text-slate-500 font-bold italic">Semua siswa sudah absen/izin!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>

    <script>
        // Toggle Mobile Menu
        const btn = document.getElementById('mobileMenuBtn');
        const menu = document.getElementById('mobileMenu');
        btn.addEventListener('click', () => { menu.classList.toggle('hidden'); });
        lucide.createIcons();
    </script>
</body>
</html>
