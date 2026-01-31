<?php

// 1. Session & Config
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'config.php';
date_default_timezone_set('Asia/Jakarta');

// 2. Validasi login
if (!isset($_SESSION['user']['id'])) {
    echo json_encode(['ok' => false, 'msg' => 'Session habis. Silakan login ulang.']);
    exit;
}

// 3. Validasi data wajib
if (
    empty($_POST['img']) ||
    empty($_POST['lat']) ||
    empty($_POST['lng'])
) {
    echo json_encode(['ok' => false, 'msg' => 'Data tidak lengkap (kamera atau lokasi gagal).']);
    exit;
}

// 4. Variabel utama
$uid       = $_SESSION['user']['id'];
$img       = $_POST['img'];
$lat       = $_POST['lat'];
$lng       = $_POST['lng'];
$tgl       = date('Y-m-d');
$jam       = date('H:i:s');

// 5. Cegah absen dobel (1x per hari)
$cek = mysqli_query(
    $conn,
    "SELECT id FROM absensi WHERE user_id='$uid' AND tgl_absen='$tgl' LIMIT 1"
);

if (mysqli_num_rows($cek) > 0) {
    echo json_encode(['ok' => false, 'msg' => 'Anda sudah melakukan absensi hari ini.']);
    exit;
}

// 6. Tentukan status hadir / terlambat
$batas_jam = '07:00:00';
$status    = ($jam > $batas_jam) ? 'terlambat' : 'hadir';

// 7. Decode foto base64
$img = str_replace('data:image/jpeg;base64,', '', $img);
$img = str_replace(' ', '+', $img);
$data = base64_decode($img);

if ($data === false) {
    echo json_encode(['ok' => false, 'msg' => 'Gagal memproses foto.']);
    exit;
}

// 8. Folder upload
$folder = 'uploads/';
if (!file_exists($folder)) {
    mkdir($folder, 0777, true);
}

// 9. Nama file
$fname = 'ABSEN_' . $uid . '_' . date('Ymd_His') . '_' . uniqid() . '.jpg';

// 10. Simpan file
if (!file_put_contents($folder . $fname, $data)) {
    echo json_encode(['ok' => false, 'msg' => 'Gagal menyimpan foto ke server.']);
    exit;
}

// 11. Simpan ke database
$sql = "
    INSERT INTO absensi 
    (user_id, tgl_absen, jam_masuk, lokasi_lat, lokasi_long, foto_absen, status)
    VALUES
    ('$uid', '$tgl', '$jam', '$lat', '$lng', '$fname', '$status')
";

if (mysqli_query($conn, $sql)) {

    echo json_encode([
        'ok'     => true,
        'status' => $status,
        'msg'    => $status === 'terlambat'
            ? 'Absensi berhasil, namun Anda tercatat TERLAMBAT.'
            : 'Absensi berhasil. Terima kasih sudah tepat waktu.'
    ]);

} else {

    // rollback foto
    unlink($folder . $fname);

    echo json_encode([
        'ok'  => false,
        'msg' => 'Gagal menyimpan data absensi: ' . mysqli_error($conn)
    ]);
}
