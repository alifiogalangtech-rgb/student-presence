<?php 
include 'config.php';
date_default_timezone_set('Asia/Jakarta');

// PROTEKSI HALAMAN
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$uid        = $_SESSION['user']['id'];
$nama_user = $_SESSION['user']['nama_lengkap'];
$tgl_sekarang = date('Y-m-d');
$halaman = basename($_SERVER['PHP_SELF']);

// AMBIL DATA KELAS SISWA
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

// CEK DOUBLE ABSEN
$cek_absen = mysqli_query($conn, "
    SELECT id FROM absensi 
    WHERE user_id = '$uid' 
    AND tgl_absen = '$tgl_sekarang'
");
$sudah_absen = mysqli_num_rows($cek_absen) > 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Presensi Siswa - SMKN 2 Trenggalek</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/webcamjs/1.0.26/webcam.min.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
    #my_camera { width: 100% !important; height: auto !important; aspect-ratio: 4/3; border-radius: 2rem; overflow: hidden; }
    #my_camera video { width: 100% !important; height: 100% !important; object-fit: cover; border-radius: 2rem; }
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
    <span class="font-black text-lg">E-Presensi</span>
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
    <div class="max-w-xl mx-auto space-y-6">

        <!-- ===================== -->
        <!-- MOBILE LAYOUT -->
        <!-- ===================== -->
        <div class="md:hidden space-y-6">

            <!-- CARD IDENTITAS + STATUS -->
            <div class="bg-white rounded-[2.75rem] border border-slate-200 shadow-xl p-6">

                <!-- INFO SISWA -->
                <div class="flex flex-col items-center text-center gap-4 mb-6">
                    <div class="w-20 h-20 bg-slate-50 rounded-[1.75rem] flex items-center justify-center border-4 border-blue-500/30 shadow-inner">
                        <i data-lucide="graduation-cap" class="w-10 h-10 text-blue-600"></i>
                    </div>

                    <div class="inline-flex items-center gap-2 bg-slate-100 px-5 py-2 rounded-full border border-slate-200">
                        <i data-lucide="school" class="w-4 h-4 text-slate-500"></i>
                        <span class="text-slate-600 text-[11px] font-black uppercase tracking-[0.25em]">
                            SMKN 2 Trenggalek
                        </span>
                    </div>

                    <h1 class="font-black text-lg uppercase tracking-tight text-slate-800">
                        <?= htmlspecialchars($nama_user) ?>
                    </h1>

                    <div class="flex gap-3">
                        <div class="bg-slate-50 px-4 py-2 rounded-xl border border-slate-200 min-w-[90px]">
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Kelas</p>
                            <p class="text-slate-800 text-sm font-black uppercase">
                                <?= htmlspecialchars($kelas) ?>
                            </p>
                        </div>
                        <div class="bg-slate-50 px-4 py-2 rounded-xl border border-slate-200 min-w-[90px]">
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Jurusan</p>
                            <p class="text-slate-800 text-sm font-black uppercase">
                                <?= htmlspecialchars($jurusan) ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- STATUS -->
                <div class="status-jarak text-center font-black text-[10px] p-4 rounded-2xl uppercase tracking-widest border
                    <?= $sudah_absen
                        ? 'bg-emerald-50 border-emerald-200 text-emerald-600'
                        : 'bg-slate-100 border-slate-200 text-slate-400'
                    ?>">
                    <?= $sudah_absen ? '✔️ SUDAH ABSEN HARI INI' : 'MENCARI LOKASI GPS...' ?>
                </div>
            </div>

        </div>

        <!-- ===================== -->
        <!-- DESKTOP LAYOUT -->
        <!-- ===================== -->
        <div class="hidden md:block">

            <!-- STATUS PRESENSI -->
            <div class="status-jarak text-center font-black text-[10px] mb-5 p-4 rounded-3xl bg-slate-100 uppercase tracking-widest border border-slate-200 text-slate-400">
                <?= $sudah_absen ? '⚠️ SUDAH ABSEN HARI INI' : 'Mencari Lokasi GPS...' ?>
            </div>

        </div>

        <!-- ===================== -->
        <!-- AREA KAMERA / MAP -->
        <!-- (SAMA UNTUK MOBILE & DESKTOP) -->
        <!-- ===================== -->

        <?php if (!$sudah_absen): ?>
            <div id="my_camera"
                class="rounded-[2.5rem] overflow-hidden mb-5 border-4 border-slate-50 shadow-inner bg-slate-200 relative">
                <div class="absolute inset-0 border border-white/30 pointer-events-none rounded-[2.5rem]"></div>
            </div>

            <div id="map"
                class="h-40 sm:h-48 rounded-[2rem] mb-6 border border-slate-100 shadow-inner"></div>

            <button id="btn-absen" onclick="prosesAbsen()" disabled
                class="w-full bg-slate-300 text-white py-6 sm:py-4 rounded-[2.5rem] font-black shadow-lg transition-all active:scale-95 uppercase tracking-[0.2em] text-sm">
                Kirim Presensi
            </button>
        <?php else: ?>
            <div class="bg-emerald-50 border-2 border-dashed border-emerald-200 p-8 rounded-[2.5rem] text-center">
                <div class="w-20 h-20 bg-emerald-500 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg shadow-emerald-200">
                    <i data-lucide="check" class="text-white w-12 h-12"></i>
                </div>
                <h2 class="text-emerald-800 font-black text-xl mb-1 uppercase tracking-tight">
                    Presensi Berhasil
                </h2>
                <p class="text-[10px] text-emerald-600 font-bold uppercase tracking-[0.2em]">
                    Data anda sudah tersimpan hari ini
                </p>
            </div>
        <?php endif; ?>

    </div>
</main>

<script>
    lucide.createIcons();

    const isSudahAbsen = <?= json_encode($sudah_absen) ?>;
    let lat = null, lng = null;

    const btnAbsen = document.getElementById('btn-absen');

    const btnMenu = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    if (btnMenu) {
        btnMenu.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });
    }

    if (!isSudahAbsen) {

        Webcam.set({
            width: 800,
            height: 600,
            dest_width: 800,
            dest_height: 600,
            image_format: 'jpeg',
            jpeg_quality: 90,
            constraints: { facingMode: 'user' }
        });
        Webcam.attach('#my_camera');

        if (navigator.geolocation) {
            navigator.geolocation.watchPosition(
                position => {
                    lat = position.coords.latitude;
                    lng = position.coords.longitude;

                    // MAP
                    if (!window.map_init) {
                        window.map_init = L.map('map', {
                            zoomControl: false,
                            attributionControl: false
                        }).setView([lat, lng], 17);

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png')
                            .addTo(window.map_init);

                        window.marker = L.marker([lat, lng]).addTo(window.map_init);
                    } else {
                        window.marker.setLatLng([lat, lng]);
                        window.map_init.setView([lat, lng]);
                    }

                    document.querySelectorAll('.status-jarak').forEach(el => {
                        el.innerHTML = `✅ LOKASI TERDETEKSI<br>${lat.toFixed(6)}, ${lng.toFixed(6)}`;
                        el.className = `
                            status-jarak
                            text-center font-black text-xs p-4 rounded-3xl
                            bg-emerald-50 text-emerald-600 border border-emerald-200
                            uppercase tracking-widest
                        `;
                    });

                    if (btnAbsen) {
                        btnAbsen.disabled = false;
                        btnAbsen.className = `
                            w-full bg-blue-600 text-white py-6 sm:py-4
                            rounded-[2.5rem] font-black shadow-xl
                            shadow-blue-200 uppercase tracking-[0.2em]
                            text-sm active:scale-95 transition-all
                        `;
                    }
                },
                error => {
                    document.querySelectorAll('.status-jarak').forEach(el => {
                        el.innerHTML = '❌ GPS TIDAK AKTIF / IZIN DITOLAK';
                        el.className = `
                            status-jarak
                            text-center font-black text-xs p-4 rounded-3xl
                            bg-rose-50 text-rose-600 border border-rose-200
                            uppercase tracking-widest
                        `;
                    });
                },
                { enableHighAccuracy: true }
            );
        }
    }

    function prosesAbsen() {
        if (isSudahAbsen) {
            Swal.fire({
                icon: 'warning',
                title: 'GAGAL',
                text: 'Anda sudah absen hari ini!'
            });
            return;
        }

        if (!lat || !lng) {
            Swal.fire({
                icon: 'error',
                title: 'GPS BELUM SIAP',
                text: 'Lokasi belum terdeteksi'
            });
            return;
        }

        Webcam.snap(data_uri => {
            Swal.fire({
                title: 'Menyimpan Presensi',
                html: 'Mohon tunggu...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            const fd = new FormData();
            fd.append('img', data_uri);
            fd.append('lat', lat);
            fd.append('lng', lng);

            fetch('proses.php', {
                method: 'POST',
                body: fd
            })
            .then(res => res.json())
            .then(res => {
                if (res.ok === true) {
                    Swal.fire({
                        icon: 'success',
                        title: 'BERHASIL!',
                        text: res.msg,
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#2563eb',
                        customClass: { popup: 'rounded-[2.5rem]' }
                    }).then(() => window.location.reload());
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'GAGAL!',
                        text: res.msg
                    });
                }
            })
            .catch(() => {
                Swal.fire({
                    icon: 'error',
                    title: 'ERROR',
                    text: 'Server tidak merespon'
                });
            });
        });
    }
</script>

</body>
</html>
