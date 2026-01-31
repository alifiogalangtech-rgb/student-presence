<?php 
include 'config.php'; 

// Proteksi Halaman
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$page = 'laporan'; // Identitas halaman

// Filter Tanggal
$tgl_awal  = $_GET['tgl_awal']  ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-t');

if (isset($_GET['this_month'])) {
    $tgl_awal  = date('Y-m-01');
    $tgl_akhir = date('Y-m-t');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Rekap - E-Presensi</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<style>
@media print {
    .no-print { display: none !important; }
    .print-area { width: 100%; margin: 0; padding: 0; box-shadow: none; border: none; }
    body { background: white; }
}
.hide-scrollbar::-webkit-scrollbar { display: none; }
</style>
</head>
<body class="bg-slate-50 flex flex-col md:flex-row min-h-screen">

<!-- SIDEBAR DESKTOP -->
<aside class="w-72 bg-slate-900 h-screen sticky top-0 text-white p-8 flex flex-col hidden md:flex no-print">
    <div class="flex items-center gap-4 mb-12">
        <div class="bg-blue-600 p-3 rounded-2xl shadow-xl shadow-blue-500/20">
            <i data-lucide="shield-check" class="w-8 h-8"></i>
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
    <a href="logout.php" class="flex items-center gap-4 text-rose-400 p-4 text-lg font-bold hover:bg-rose-500/10 rounded-2xl transition border-t border-slate-800">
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
<nav id="mobileMenu" class="hidden md:hidden bg-slate-800 text-white p-2 flex flex-col gap-2 no-print">
    <a href="admin.php" class="block py-3 px-4 rounded hover:bg-slate-700">Dashboard</a>
    <a href="admin_siswa.php" class="block py-3 px-4 rounded hover:bg-slate-700">Data Siswa</a>
    <a href="admin_kelas.php" class="block py-3 px-4 rounded hover:bg-slate-700">Data Kelas</a>
    <a href="admin_laporan.php" class="block py-3 px-4 rounded bg-blue-600 font-bold">Laporan</a>
    <a href="logout.php" class="block py-3 px-4 rounded text-rose-400 hover:bg-rose-500/10">Keluar</a>
</nav>

<!-- MAIN CONTENT -->
<main class="flex-1 p-4 md:p-8 print-area">

    <header class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
        <div>
            <h2 class="text-3xl font-black mb-2">Rekapitulasi Absensi</h2>
            <p class="text-slate-500 font-medium">Periode: <?= date('d M Y', strtotime($tgl_awal)) ?> s/d <?= date('d M Y', strtotime($tgl_akhir)) ?></p>
        </div>
        <div class="no-print">
            <button onclick="window.print()" class="flex items-center gap-2 bg-slate-800 text-white px-6 py-3 rounded-2xl font-bold hover:bg-black transition shadow-xl">
                <i data-lucide="printer" class="w-5 h-5"></i> Cetak Laporan
            </button>
        </div>
    </header>

    <!-- FILTER -->
    <div class="no-print bg-white p-6 rounded-[2rem] shadow-sm border border-slate-200 mb-8">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
            <div>
                <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Tanggal Mulai</label>
                <input type="date" name="tgl_awal" value="<?= $tgl_awal ?>" class="w-full p-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-blue-500 transition font-bold">
            </div>
            <div>
                <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Tanggal Selesai</label>
                <input type="date" name="tgl_akhir" value="<?= $tgl_akhir ?>" class="w-full p-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-blue-500 transition font-bold">
            </div>
            <button type="submit" name="this_month" value="1" class="bg-blue-600 text-white p-4 rounded-2xl font-black hover:bg-blue-700 transition shadow-lg shadow-blue-200 uppercase tracking-wider">
                Tampilkan Data
            </button>
        </form>
    </div>

    <!-- ABSENSI TABLE / CARD -->
    <div class="mb-10">
        <!-- Desktop Table -->
        <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-200 overflow-hidden hidden sm:block">
            <div class="p-8 border-b border-slate-100 bg-slate-50/50">
                <h3 class="font-black text-xl text-slate-800 flex items-center gap-3">
                    <i data-lucide="list-checks" class="text-emerald-500"></i> Log Kehadiran Hadir
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/80">
                        <tr class="text-slate-400 text-[11px] uppercase font-black tracking-widest border-b">
                            <th class="p-6">Nama Siswa</th>
                            <th class="p-6">Tanggal Absen</th>
                            <th class="p-6">Waktu Masuk</th>
                            <th class="p-6 no-print">Titik Lokasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php
                        $q = mysqli_query($conn, "SELECT a.*, u.nama_lengkap FROM absensi a JOIN users u ON a.user_id = u.id WHERE a.tgl_absen BETWEEN '$tgl_awal' AND '$tgl_akhir' ORDER BY a.tgl_absen DESC, a.jam_masuk DESC");
                        if(mysqli_num_rows($q) > 0):
                            while($row = mysqli_fetch_assoc($q)):
                        ?>
                        <?php
                        $batas = strtotime('07:00:00');
                        $jamMasuk = strtotime($row['jam_masuk']);

                        $menitTerlambat = 0;
                        if ($row['status'] === 'terlambat' && $jamMasuk > $batas) {
                            $menitTerlambat = floor(($jamMasuk - $batas) / 60);
                        }
                        ?>
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="p-6 font-black text-slate-800"><?= $row['nama_lengkap'] ?></td>
                            <td class="p-6 text-slate-600 font-bold"><?= date('d F Y', strtotime($row['tgl_absen'])) ?></td><td class="p-6">
                                <?php if ($row['status'] === 'terlambat'): ?>
                                    <span class="bg-rose-100 text-rose-700 px-3 py-1 rounded-lg font-mono font-bold">
                                        <?= $row['jam_masuk'] ?>
                                        <span class="text-[10px] ml-1 font-black uppercase">
                                            (Terlambat <?= $menitTerlambat ?> menit)
                                        </span>
                                    </span>
                                <?php else: ?>
                                    <span class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-lg font-mono font-bold">
                                        <?= $row['jam_masuk'] ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="p-6 no-print">
                                <a href="https://www.google.com/maps?q=<?= $row['lokasi_lat'] ?>,<?= $row['lokasi_long'] ?>" target="_blank" class="inline-flex items-center gap-2 text-blue-600 font-bold hover:text-blue-800 transition">
                                    <i data-lucide="map-pin" class="w-4 h-4"></i> Maps
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="4" class="p-20 text-center text-slate-400 font-bold italic">Tidak ada data kehadiran ditemukan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Card -->
        <div class="sm:hidden flex flex-col gap-4">
            <?php mysqli_data_seek($q,0); while($row = mysqli_fetch_assoc($q)): ?>
            <?php
            $batas = strtotime('07:00:00');
            $jamMasuk = strtotime($row['jam_masuk']);

            $menitTerlambat = 0;
            if ($row['status'] === 'terlambat' && $jamMasuk > $batas) {
                $menitTerlambat = floor(($jamMasuk - $batas) / 60);
            }
            ?>

            <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 space-y-1">
                <p class="font-black text-slate-800"><?= $row['nama_lengkap'] ?></p>
                <p class="text-slate-500 text-sm flex items-center gap-2">
                    <?= date('d M Y', strtotime($row['tgl_absen'])) ?>
                    <span class="font-mono font-bold"><?= $row['jam_masuk'] ?></span>
                    <?php if ($row['status'] === 'terlambat'): ?>
                        <span class="bg-rose-100 text-rose-700 px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider">
                            Terlambat <?= $menitTerlambat ?> m
                        </span>
                    <?php else: ?>
                        <span class="bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider">
                            Hadir
                        </span>
                    <?php endif; ?>
                </p>
                <p class="no-print">
                    <a href="https://www.google.com/maps?q=<?= $row['lokasi_lat'] ?>,<?= $row['lokasi_long'] ?>"
                    target="_blank"
                    class="inline-flex items-center gap-2 text-blue-600 font-bold text-sm hover:underline">
                        <i data-lucide="map-pin" class="w-4 h-4"></i> Maps
                    </a>
                </p>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- IZIN TABLE / CARD -->
    <div>
        <!-- Desktop Table -->
        <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-200 overflow-hidden hidden sm:block">
            <div class="p-8 border-b border-slate-100 bg-amber-50/30">
                <h3 class="font-black text-xl text-slate-800 flex items-center gap-3">
                    <i data-lucide="file-warning" class="text-amber-500"></i> Rekap Izin & Sakit
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/80">
                        <tr class="text-slate-400 text-[11px] uppercase font-black tracking-widest border-b">
                            <th class="p-6">Nama Siswa</th>
                            <th class="p-6">Rentang Tanggal</th>
                            <th class="p-6">Alasan</th>
                            <th class="p-6 no-print">Lampiran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php
                        $qi = mysqli_query($conn, "
                            SELECT i.*, u.nama_lengkap 
                            FROM izin i
                            JOIN users u ON i.user_id = u.id
                            WHERE (
                                (i.tgl_mulai BETWEEN '$tgl_awal' AND '$tgl_akhir')
                                OR
                                (i.tgl_selesai BETWEEN '$tgl_awal' AND '$tgl_akhir')
                                OR
                                ('$tgl_awal' BETWEEN i.tgl_mulai AND i.tgl_selesai)
                            )
                            ORDER BY i.tgl_mulai DESC
                        ");
                        if(mysqli_num_rows($qi) > 0):
                            while($row = mysqli_fetch_assoc($qi)):
                        ?>
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="p-6 font-black text-slate-800"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                            <td class="p-6 text-slate-600 font-bold">
                                <div class="flex flex-col">
                                    <span><?= date('d M Y', strtotime($row['tgl_mulai'])) ?></span>
                                    <span class="text-[10px] text-slate-400">sampai</span>
                                    <span><?= date('d M Y', strtotime($row['tgl_selesai'])) ?></span>
                                </div>
                            </td>
                            <td class="p-6">
                                <span class="bg-amber-100 text-amber-700 px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider border border-amber-200">
                                    <?= htmlspecialchars($row['alasan']) ?>
                                </span>
                            </td>
                            <td class="p-6 no-print">
                                <?php if (!empty($row['bukti_file'])): ?>
                                    <a href="uploads/<?= htmlspecialchars($row['bukti_file']) ?>" target="_blank" class="inline-flex items-center gap-2 text-blue-600 font-bold hover:underline">
                                        <i data-lucide="download-cloud" class="w-4 h-4"></i> Bukti
                                    </a>
                                <?php else: ?>
                                    <span class="text-slate-300 italic text-sm">No File</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="4" class="p-20 text-center text-slate-400 font-bold italic">Data izin tidak ditemukan pada periode ini.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Card -->
        <div class="sm:hidden flex flex-col gap-4">
            <?php mysqli_data_seek($qi,0); while($row = mysqli_fetch_assoc($qi)): ?>
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200">
                <p class="font-black text-slate-800 mb-1"><?= htmlspecialchars($row['nama_lengkap']) ?></p>
                <p class="text-slate-500 text-sm mb-1"><?= date('d M Y', strtotime($row['tgl_mulai'])) ?> sampai <?= date('d M Y', strtotime($row['tgl_selesai'])) ?></p>
                <p class="mb-1">
                    <span class="bg-amber-100 text-amber-700 px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider border border-amber-200"><?= htmlspecialchars($row['alasan']) ?></span>
                </p>
                <p class="mb-1 no-print">
                    <?php if (!empty($row['bukti_file'])): ?>
                        <a href="uploads/<?= htmlspecialchars($row['bukti_file']) ?>" target="_blank" class="inline-flex items-center gap-2 text-blue-600 font-bold hover:underline">
                            <i data-lucide="download-cloud" class="w-4 h-4"></i> Bukti
                        </a>
                    <?php else: ?>
                        <span class="text-slate-300 italic text-sm">No File</span>
                    <?php endif; ?>
                </p>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</main>

<script>
lucide.createIcons();

// Mobile menu toggle
const mobileBtn = document.getElementById('mobileMenuBtn');
const mobileMenu = document.getElementById('mobileMenu');
mobileBtn.addEventListener('click', () => mobileMenu.classList.toggle('hidden'));
</script>
</body>
</html>
