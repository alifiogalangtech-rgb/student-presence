<?php
// 1. Sertakan config untuk koneksi database
include 'config.php';

// Atur zona waktu agar sinkron dengan waktu lokal
date_default_timezone_set('Asia/Jakarta');

// Pastikan session aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek keamanan sesi
if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Sesi berakhir, silakan login kembali.']);
    exit();
}

// 2. Tangkap data dari POST
$userId    = $_SESSION['user']['id']; 
$image     = $_POST['img'] ?? $_POST['image'] ?? '';
$lat_siswa = $_POST['lat'] ?? '0';
$lng_siswa = $_POST['lng'] ?? '0';
$tgl       = date('Y-m-d');
$jam       = date('H:i:s');

/**
 * LOGIKA RADIUS DIHAPUS
 * Sekarang tidak ada lagi pengecekan getDistance() atau pemblokiran jarak.
 * Siswa bisa absen dari mana saja.
 */

// A. Cek apakah sudah absen hari ini (mencegah double input)
$stmt_cek = $conn->prepare("SELECT id FROM absensi WHERE user_id = ? AND tgl_absen = ?");
$stmt_cek->bind_param("is", $userId, $tgl);
$stmt_cek->execute();
$stmt_cek->store_result(); 

if ($stmt_cek->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Anda sudah melakukan absensi hari ini!']);
    exit();
}

// B. Cek apakah sedang Izin/Sakit (opsional, jika ingin tetap divalidasi)
$stmt_izin = $conn->prepare("SELECT id FROM izin WHERE user_id = ? AND ? BETWEEN tgl_mulai AND tgl_selesai");
$stmt_izin->bind_param("is", $userId, $tgl);
$stmt_izin->execute();
$stmt_izin->store_result();

if ($stmt_izin->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Gagal! Anda sedang dalam masa Izin/Sakit.']);
    exit();
}

// 3. Proses Simpan Foto dan Data
try {
    if (empty($image)) {
        throw new Exception("Kamera tidak menangkap gambar.");
    }

    // Decode foto base64
    $img = str_replace('data:image/jpeg;base64,', '', $image);
    $img = str_replace(' ', '+', $img);
    $data = base64_decode($img);
    
    // Beri nama file yang unik
    $fileName = "absensi_" . $userId . "_" . date('Ymd_His') . ".jpg";
    
    if (!file_exists('uploads')) {
        mkdir('uploads', 0777, true);
    }
    
    file_put_contents("uploads/" . $fileName, $data);

    // 4. Masukkan ke Database
    $stmt_insert = $conn->prepare("INSERT INTO absensi (user_id, tgl_absen, jam_masuk, lokasi_lat, lokasi_long, foto_absen, status) VALUES (?, ?, ?, ?, ?, ?, 'hadir')");
    $stmt_insert->bind_param("isssss", $userId, $tgl, $jam, $lat_siswa, $lng_siswa, $fileName);

    if ($stmt_insert->execute()) {
        echo json_encode([
            'status' => 'success', 
            'ok' => true, // Menambah 'ok' untuk kecocokan dengan script JS Anda
            'message' => 'Absensi berhasil disimpan pada jam ' . $jam
        ]);
    } else {
        // Hapus foto jika database gagal menyimpan
        if(file_exists("uploads/" . $fileName)) unlink("uploads/" . $fileName);
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan ke database.']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Terjadi kesalahan: ' . $e->getMessage()]);
}
?>