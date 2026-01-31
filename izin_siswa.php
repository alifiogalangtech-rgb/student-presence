<?php 
include 'config.php'; 

// Proteksi halaman siswa
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$uid = $_SESSION['user']['id'];
$nama_user = $_SESSION['user']['nama_lengkap'];
$tgl_sekarang = date('Y-m-d');
$halaman = basename($_SERVER['PHP_SELF']);

// Proses pengajuan izin
if (isset($_POST['submit_izin'])) {

    $alasan      = $_POST['alasan'];
    $tgl_mulai   = $_POST['tgl_mulai'];
    $tgl_selesai = $_POST['tgl_selesai'];

    // Folder upload
    $folder = "uploads/izin/";
    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    // File upload
    $nama_file = $_FILES['bukti']['name'];
    $tmp_file  = $_FILES['bukti']['tmp_name'];
    $nama_baru = time() . "_" . $nama_file;

    move_uploaded_file($tmp_file, $folder . $nama_baru);

    // Simpan ke database
    mysqli_query($conn, "
        INSERT INTO izin 
        (user_id, alasan, tgl_mulai, tgl_selesai, bukti_file, status_izin)
        VALUES
        ('$uid', '$alasan', '$tgl_mulai', '$tgl_selesai', '$nama_baru', 'Menunggu')
    ");

    header("Location: izin_siswa.php?status=berhasil");
    exit();
}

// Ambil data kelas siswa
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

// Cek apakah sudah absen hari ini
$cek_absen = mysqli_query($conn, "SELECT id FROM absensi WHERE user_id = '$uid' AND tgl_absen = '$tgl_sekarang'");
$sudah_absen = mysqli_num_rows($cek_absen) > 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Pengajuan Izin - SMKN 2 Trenggalek</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<style>
input[type="date"], select { min-height: 55px; }
</style>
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
    <span class="font-black text-lg">E-Izin</span>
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

<main class="flex-1 p-6 md:p-8 overflow-y-auto">
    <div class="max-w-3xl mx-auto">

        <div class="bg-white p-6 md:p-8 rounded-[2rem] shadow-xl shadow-slate-200/50 border border-white space-y-6">

            <div class="flex items-center gap-4 mb-4">
                <div class="w-12 h-12 bg-amber-100 rounded-2xl flex items-center justify-center">
                    <i data-lucide="file-text" class="text-amber-600 w-7 h-7"></i>
                </div>
                <div>
                    <h2 class="text-lg font-black text-slate-700 uppercase tracking-tighter leading-none">Form Detail Izin</h2>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-1">Lengkapi data di bawah</p>
                </div>
            </div>

            <?php if (isset($_GET['status']) && $_GET['status'] === 'berhasil'): ?>
                <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl text-emerald-700 text-xs font-black uppercase tracking-widest">
                    Izin berhasil dikirim
                </div>
            <?php endif; ?>

            <?php if ($sudah_absen): ?>
                <div class="bg-rose-50 border-2 border-dashed border-rose-200 p-6 md:p-8 rounded-[2rem] mb-4 text-center">
                    <i data-lucide="shield-alert" class="text-rose-500 w-16 h-16 mx-auto mb-4"></i>
                    <p class="text-xs text-rose-700 font-black leading-relaxed uppercase tracking-widest">
                        Akses Ditolak!<br>Anda sudah absen hari ini.
                    </p>
                </div>
            <?php else: ?>

                <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-2 ml-1">
                            Alasan Izin
                        </label>
                        <select name="alasan" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-black text-slate-700 focus:ring-2 focus:ring-amber-100 outline-none transition shadow-inner appearance-none" required>
                            <option value="">Pilih alasan</option>
                            <option value="Sakit">Sakit</option>
                            <option value="Keperluan keluarga">Keperluan keluarga</option>
                            <option value="Acara sekolah">Acara sekolah</option>
                            <option value="Keperluan pribadi">Keperluan pribadi</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-2 ml-1">Mulai</label>
                            <input type="date" name="tgl_mulai" id="tgl_mulai" value="<?= $tgl_sekarang ?>" required
                                class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-black text-slate-700 shadow-inner outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-2 ml-1">Selesai</label>
                            <input type="date" name="tgl_selesai" id="tgl_selesai" value="<?= $tgl_sekarang ?>" required
                                class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-black text-slate-700 shadow-inner outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-2 ml-1">Bukti Foto / Surat</label>
                        <div class="group relative flex flex-col items-center justify-center p-6 md:p-10 border-4 border-slate-100 border-dashed rounded-2xl bg-slate-50 hover:bg-amber-50 hover:border-amber-200 transition-all cursor-pointer overflow-hidden shadow-inner">
                            <input type="file" name="bukti" class="absolute inset-0 opacity-0 cursor-pointer z-20" required id="input-file" accept="image/*">
                            <div class="text-center space-y-2 relative z-10" id="upload-placeholder">
                                <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto shadow-md">
                                    <i data-lucide="camera" class="h-8 w-8 text-amber-500"></i>
                                </div>
                                <p class="text-[10px] text-slate-400 font-black uppercase tracking-widest" id="file-name">Ketuk untuk Ambil Foto</p>
                            </div>
                        </div>
                    </div>

                    <button name="submit_izin" class="w-full bg-amber-500 text-white py-4 md:py-5 rounded-2xl md:rounded-[2rem] font-black shadow-xl shadow-amber-200 transition-all active:scale-95 uppercase tracking-[0.2em] text-sm">
                        Kirim Pengajuan
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
lucide.createIcons();

// Mobile menu toggle
const btnMenu = document.getElementById('mobileMenuBtn');
const mobileMenu = document.getElementById('mobileMenu');
btnMenu.addEventListener('click', ()=> mobileMenu.classList.toggle('hidden'));

// File upload display
const inputFile = document.getElementById('input-file');
const fileNameDisp = document.getElementById('file-name');
if(inputFile){
    inputFile.addEventListener('change', function(){
        if(this.files && this.files.length>0){
            fileNameDisp.innerText = "BERKAS: " + this.files[0].name.substring(0,15) + "...";
            fileNameDisp.className="text-[10px] text-amber-600 font-black uppercase tracking-widest";
        }
    });
}

// Date logic
const tglMulai = document.getElementById('tgl_mulai');
const tglSelesai = document.getElementById('tgl_selesai');
if(tglMulai){
    tglMulai.addEventListener('change', function(){ tglSelesai.min = this.value; });
}
</script>
</body>
</html>
