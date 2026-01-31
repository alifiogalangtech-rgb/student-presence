<?php
include 'config.php';

if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: siswa.php");
    }
    exit();
}
?>
<?php 
include 'config.php'; 

// Cek session di paling atas (Pastikan session_start() ada di config.php)
if (isset($_SESSION['user'])) {
    header("Location: " . ($_SESSION['user']['role'] == 'admin' ? 'admin.php' : 'siswa.php'));
    exit;
}

$error = "";
if (isset($_POST['login'])) {
    $u = mysqli_real_escape_string($conn, $_POST['username']); 
    $p = $_POST['password']; // Password dari input user
    
    $res = mysqli_query($conn, "SELECT * FROM users WHERE username='$u'");
    
    if ($row = mysqli_fetch_assoc($res)) {
        // PERUBAHAN DISINI: Membandingkan teks langsung
        if ($p === $row['password']) { 
            $_SESSION['user'] = $row;
            header("Location: " . ($row['role'] == 'admin' ? 'admin.php' : 'siswa.php'));
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Login - Presensi GPS</title>
</head>
<body class="bg-slate-100 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded-3xl shadow-xl w-full max-w-sm border border-slate-200">
        <div class="text-center mb-8">
            <div class="bg-blue-600 w-16 h-16 rounded-2xl mx-auto flex items-center justify-center shadow-lg shadow-blue-200 mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <h2 class="text-2xl font-extrabold text-slate-800">E-Presensi RPL</h2>
            <p class="text-slate-500 text-sm mt-1">Silahkan masuk ke akun Anda</p>
        </div>

        <?php if($error): ?>
            <div class="bg-red-50 text-red-600 p-3 rounded-xl text-sm mb-4 border border-red-100 text-center font-medium">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1 ml-1">Username</label>
                <input type="text" name="username" placeholder="Masukkan username" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none transition" required>
            </div>
            <div class="mb-6">
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1 ml-1">Password</label>
                <input type="password" name="password" placeholder="••••••••" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none transition" required>
            </div>
            <button name="login" class="w-full bg-blue-600 hover:bg-blue-700 text-white p-4 rounded-xl font-bold shadow-lg shadow-blue-200 transition-all active:scale-95">
                Masuk Sekarang
            </button>
        </form>
        
        <p class="text-center text-slate-400 text-xs mt-8">E-Presensi RPL SMKN 2 Tenggalek &copy; 2026</p>
    </div>
</body>
</html>