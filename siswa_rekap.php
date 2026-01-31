<?php 
include 'config.php'; 

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$uid = $_SESSION['user']['id'];
$nama_user = $_SESSION['user']['nama_lengkap'];

// =======================
// DATA KELAS
// =======================
$q_kelas = mysqli_query($conn, "
    SELECT k.tingkat, k.jurusan, k.rombel
    FROM users u
    JOIN kelas k ON u.kelas_id = k.id
    WHERE u.id = '$uid'
    LIMIT 1
");
$data_kelas = mysqli_fetch_assoc($q_kelas);

$kelas   = $data_kelas ? $data_kelas['tingkat']: '-';
$jurusan = $data_kelas ? $data_kelas['jurusan'].' '.$data_kelas['rombel'] : '-';

// =======================
// FILTER BULAN
// =======================
$bulan_ini = date('m');
$tahun_ini = date('Y');

$riwayat_lengkap = [];
$total_hadir = 0;
$total_izin  = 0;

// =======================
// DATA ABSENSI
// =======================
$q_hadir = mysqli_query($conn, "
    SELECT tgl_absen, jam_masuk, status 
    FROM absensi 
    WHERE user_id='$uid' 
    AND MONTH(tgl_absen)='$bulan_ini' 
    AND YEAR(tgl_absen)='$tahun_ini'
");

while ($r = mysqli_fetch_assoc($q_hadir)) {

    $jam_masuk = new DateTime($r['jam_masuk']);
    $batas     = new DateTime('07:00:00');

    if ($jam_masuk > $batas) {

        $selisih = $batas->diff($jam_masuk);
        $menit_terlambat = ($selisih->h * 60) + $selisih->i;

        $riwayat_lengkap[$r['tgl_absen']] = [
            'tipe'  => 'TERLAMBAT',
            'info'  => 'Masuk ' . $r['jam_masuk'] . ' · Terlambat ' . $menit_terlambat . ' menit',
            'color' => 'rose'
        ];

    } else {

        $riwayat_lengkap[$r['tgl_absen']] = [
            'tipe'  => 'HADIR',
            'info'  => 'Masuk ' . $r['jam_masuk'],
            'color' => 'emerald'
        ];
    }

    $total_hadir++;
}

// =======================
// DATA IZIN
// =======================
$q_izin = mysqli_query($conn, "
    SELECT tgl_mulai, tgl_selesai, alasan 
    FROM izin 
    WHERE user_id='$uid' 
    AND (
        MONTH(tgl_mulai)='$bulan_ini' 
        OR MONTH(tgl_selesai)='$bulan_ini'
    )
");

while ($r = mysqli_fetch_assoc($q_izin)) {

    $begin = new DateTime($r['tgl_mulai']);
    $end   = new DateTime($r['tgl_selesai']);
    $end->modify('+1 day');

    $interval  = new DateInterval('P1D');
    $daterange = new DatePeriod($begin, $interval, $end);

    foreach ($daterange as $date) {
        if ($date->format('m') == $bulan_ini) {
            $tgl = $date->format('Y-m-d');

            $riwayat_lengkap[$tgl] = [
                'tipe'  => 'IZIN',
                'info'  => $r['alasan'],
                'color' => 'amber'
            ];

            $total_izin++;
        }
    }
}

// =======================
// URUTKAN TANGGAL TERBARU
// =======================
krsort($riwayat_lengkap);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Rekap Kehadiran - SMKN 2 Trenggalek</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-100 font-sans antialiased flex flex-col md:flex-row min-h-screen">

<!-- Sidebar Desktop -->
<aside class="hidden md:flex w-72 bg-blue-600 text-white flex-col px-6 py-8 shadow-2xl">
    <div class="flex flex-col items-center text-center gap-4 mb-10">
        <div class="w-24 h-24 bg-white rounded-[2rem] flex items-center justify-center border-8 border-blue-500/40 shadow-xl">
            <i data-lucide="graduation-cap" class="w-14 h-14 text-blue-600"></i>
        </div>
        <div class="inline-flex items-center gap-2 bg-white/10 px-5 py-2 rounded-full border border-white/20 backdrop-blur-md">
            <i data-lucide="school" class="w-4 h-4 text-blue-100"></i>
            <span class="text-white text-[11px] font-black uppercase tracking-[0.25em]">
                SMKN 2 Trenggalek
            </span>
        </div>
        <h1 class="font-black text-lg uppercase tracking-tight leading-tight"><?= $nama_user ?></h1>
        <div class="flex gap-3 mt-1">
            <div class="bg-blue-900/40 px-4 py-2 rounded-xl border border-white/10 min-w-[90px]">
                <p class="text-[9px] font-black text-blue-200 uppercase tracking-widest">Kelas</p>
                <p class="text-white text-sm font-black uppercase"><?= $kelas ?></p>
            </div>
            <div class="bg-blue-900/40 px-4 py-2 rounded-xl border border-white/10 min-w-[90px]">
                <p class="text-[9px] font-black text-blue-200 uppercase tracking-widest">Jurusan</p>
                <p class="text-white text-sm font-black uppercase"><?= $jurusan ?></p>
            </div>
        </div>
    </div>

    <nav class="flex flex-col gap-2 text-sm font-black uppercase tracking-widest">
        <a href="siswa.php" class="<?= $halaman == 'siswa.php' ? 'bg-white/20' : 'hover:bg-white/10' ?> px-5 py-4 rounded-2xl">Absensi</a>
        <a href="izin_siswa.php" class="<?= $halaman == 'izin_siswa.php' ? 'bg-white/20' : 'hover:bg-white/10' ?> px-5 py-4 rounded-2xl">Izin</a>
        <a href="siswa_rekap.php" class="<?= $halaman == 'siswa_rekap.php' ? 'bg-white/20' : 'hover:bg-white/10' ?> px-5 py-4 rounded-2xl">Rekap</a>
    </nav>

    <div class="flex-1"></div>

    <a href="logout.php" class="flex items-center gap-3 mt-8 bg-rose-500 px-5 py-4 rounded-2xl font-black shadow-lg">
        <i data-lucide="power"></i> Logout
    </a>
</aside>

<!-- Mobile Navbar -->
<nav class="md:hidden bg-blue-600 text-white p-4 flex justify-between items-center sticky top-0 z-50">
    <span class="font-black text-lg">Rekap</span>
    <button id="mobileMenuBtn" class="p-2 rounded bg-blue-500">
        <i data-lucide="menu" class="w-6 h-6"></i>
    </button>
</nav>
<div id="mobileMenu" class="hidden md:hidden bg-blue-700 text-white p-4 space-y-2">
    <a href="siswa.php" class="block py-2 px-4 rounded hover:bg-blue-600">Absensi</a>
    <a href="izin_siswa.php" class="block py-2 px-4 rounded hover:bg-blue-600">Izin</a>
    <a href="siswa_rekap.php" class="block py-2 px-4 rounded hover:bg-blue-600">Rekap</a>
    <a href="logout.php" class="block py-2 px-4 rounded text-rose-400 hover:bg-rose-500/10">Logout</a>
</div>

<main class="flex-1 p-4 md:p-8 overflow-y-auto">
    <div class="max-w-6xl mx-auto space-y-8">

        <!-- Statistik Hadir/Izin -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 md:gap-6">
            <div class="bg-white p-4 md:p-6 rounded-[2rem] text-center shadow-xl shadow-slate-200/50 border border-white">
                <p class="text-[10px] font-black text-slate-400 uppercase mb-1 tracking-[0.2em]">Hadir</p>
                <h2 class="text-3xl md:text-4xl font-black text-emerald-500 leading-none"><?= $total_hadir ?></h2>
                <p class="text-[8px] font-bold text-slate-300 uppercase mt-1 md:mt-2">Hari</p>
            </div>

            <div class="bg-white p-4 md:p-6 rounded-[2rem] text-center shadow-xl shadow-slate-200/50 border border-white">
                <p class="text-[10px] font-black text-slate-400 uppercase mb-1 tracking-[0.2em]">Izin</p>
                <h2 class="text-3xl md:text-4xl font-black text-amber-500 leading-none"><?= $total_izin ?></h2>
                <p class="text-[8px] font-bold text-slate-300 uppercase mt-1 md:mt-2">Hari</p>
            </div>
        </div>

        <!-- Log Aktivitas -->
        <div class="bg-white p-4 md:p-6 rounded-[2rem] shadow-xl shadow-slate-200/50 border border-white">
            <div class="flex justify-between items-center mb-4 md:mb-6 px-2">
                <h3 class="font-black text-slate-700 text-[11px] uppercase flex items-center gap-2 tracking-[0.1em]">
                    <i data-lucide="calendar-range" class="w-5 h-5 text-blue-600"></i> Log Aktivitas
                </h3>
                <span class="text-[10px] md:text-[11px] font-black text-blue-600 uppercase tracking-widest bg-blue-50 px-2 md:px-3 py-1 rounded-full border border-blue-100">
                    <?= date('F Y') ?>
                </span>
            </div>

            <div class="space-y-2 md:space-y-3">
                <?php if(empty($riwayat_lengkap)): ?>
                    <div class="text-center py-10 md:py-16 bg-slate-50 rounded-[2rem] border-2 border-dashed border-slate-100">
                        <i data-lucide="database-zap" class="w-8 h-8 md:w-10 md:h-10 mx-auto mb-2 text-slate-200"></i>
                        <p class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-widest">Data belum tersedia</p>
                    </div>
                <?php else: ?>
                    <?php foreach($riwayat_lengkap as $tanggal => $data): 
                        $isHadir = ($data['tipe'] == 'HADIR');
                        $color = $isHadir ? 'emerald' : 'amber';
                        $icon = $isHadir ? 'check-circle' : 'clock';
                    ?>
                    <div class="flex flex-col sm:flex-row items-center gap-3 sm:gap-4 bg-slate-50 p-4 md:p-5 rounded-[2rem] border border-slate-100 shadow-sm transition-all active:scale-[0.97]">
                        <div class="w-14 h-14 md:w-16 md:h-16 bg-white rounded-2xl flex flex-col items-center justify-center shadow-sm border border-slate-100 flex-shrink-0">
                            <span class="text-lg md:text-xl font-black text-slate-800 leading-none"><?= date('d', strtotime($tanggal)) ?></span>
                            <span class="text-[9px] md:text-[10px] font-black text-slate-400 uppercase mt-0.5"><?= date('M', strtotime($tanggal)) ?></span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 overflow-hidden">
                                <span class="text-<?= $color ?>-600 text-[9px] md:text-[10px] font-black uppercase tracking-widest px-2 py-0.5 bg-<?= $color ?>-100 rounded shrink-0">
                                    <?= $data['tipe'] ?>
                                </span>
                                <span class="text-slate-700 bg-slate-100 text-[9px] md:text-[10px] font-bold px-2.5 py-0.5 rounded-full shrink-0">
                                    <?= $data['info'] ?>
                                </span>
                            </div>
                        </div>
                        <div class="text-<?= $color ?>-500 opacity-40 mt-2 sm:mt-0">
                            <i data-lucide="<?= $icon ?>" class="w-6 h-6 md:w-7 md:h-7"></i>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script>
lucide.createIcons();

// Mobile menu toggle
const btnMenu = document.getElementById('mobileMenuBtn');
const mobileMenu = document.getElementById('mobileMenu');
btnMenu.addEventListener('click', ()=> mobileMenu.classList.toggle('hidden'));
</script>
</body>
</html>
