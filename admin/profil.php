<?php
// Pastikan session berjalan
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/koneksi.php';

$pesan = "";
$error = "";

// AMBIL ID DARI SESSION (Jangan gunakan default ID 1 kecuali terpaksa)
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
$id_admin = (int)$_SESSION['admin_id']; 

// Ambil data admin yang SEDANG LOGIN berdasarkan ID session
$query_admin = mysqli_query($koneksi, "SELECT * FROM admin WHERE id = $id_admin");
$admin = mysqli_fetch_assoc($query_admin);

if (!$admin) {
    die("Data akun tidak ditemukan di database.");
}

// ==========================================
// PROSES UPDATE PROFIL
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = mysqli_real_escape_string($koneksi, trim($_POST['nama_lengkap']));
    $username     = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    
    $pass_lama       = trim($_POST['pass_lama'] ?? '');
    $pass_baru       = trim($_POST['pass_baru'] ?? '');
    $konfirmasi_pass = trim($_POST['konfirmasi_pass'] ?? '');

    // Handle Upload Foto Profil
    $nama_file_foto = "";
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
        $file_tmp   = $_FILES['foto_profil']['tmp_name'];
        $file_name  = $_FILES['foto_profil']['name'];
        $file_size  = $_FILES['foto_profil']['size'];
        $ext        = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $valid_ext  = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (!in_array($ext, $valid_ext)) {
            $error = "Format foto harus JPG, JPEG, PNG, atau WEBP!";
        } elseif ($file_size > 2 * 1024 * 1024) { // Max 2MB
            $error = "Ukuran foto terlalu besar! Maksimal 2MB.";
        } else {
            $nama_file_foto = "admin_" . time() . "." . $ext;
            $upload_dir     = "../assets/img/";
            
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            move_uploaded_file($file_tmp, $upload_dir . $nama_file_foto);
        }
    }

    if (empty($error)) {
        // Logika Cek Ganti Password
        if (!empty($pass_lama) || !empty($pass_baru) || !empty($konfirmasi_pass)) {
            
            if (empty($pass_lama)) {
                $error = "Password lama wajib diisi jika ingin mengganti password!";
            } elseif (!password_verify($pass_lama, $admin['password'])) {
                $error = "Password lama yang Anda masukkan salah!";
            } elseif (empty($pass_baru) || empty($konfirmasi_pass)) {
                $error = "Password baru dan konfirmasi tidak boleh kosong!";
            } elseif ($pass_baru !== $konfirmasi_pass) {
                $error = "Konfirmasi password baru tidak cocok!";
            } else {
                $hashed_password = password_hash($pass_baru, PASSWORD_DEFAULT);
                $query_pass_sql = ", password = '$hashed_password'";
            }
        } else {
            $query_pass_sql = ""; 
        }

        if (empty($error)) {
            $query_foto_sql = "";
            if (!empty($nama_file_foto)) {
                // Hapus foto lama jika ada
                if (!empty($admin['foto']) && file_exists("../assets/img/" . $admin['foto'])) {
                    unlink("../assets/img/" . $admin['foto']);
                }
                $query_foto_sql = ", foto = '$nama_file_foto'";
                $_SESSION['admin_foto'] = $nama_file_foto;
            }

            $query_update = "UPDATE admin SET nama_lengkap = '$nama_lengkap', username = '$username' $query_foto_sql $query_pass_sql WHERE id = $id_admin";

            if (mysqli_query($koneksi, $query_update)) {
                $_SESSION['admin_nama'] = $nama_lengkap;
                $_SESSION['admin_username'] = $username;
                $pesan = "Profil berhasil diperbarui!";
                
                // Refresh data
                $query_admin = mysqli_query($koneksi, "SELECT * FROM admin WHERE id = $id_admin");
                $admin = mysqli_fetch_assoc($query_admin);
            } else {
                $error = "Gagal memperbarui profil: " . mysqli_error($koneksi);
            }
        }
    }
}
?>

<!-- INCLUDE HEADER ADMIN -->
<?php include 'admin_header.php'; ?>

<!-- ======================= ISI KONTEN ======================= -->
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Judul Halaman -->
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Pengaturan Profil</h2>
        <p class="text-sm text-slate-500 mt-1">Kelola informasi akun, ubah foto profil, dan perbarui keamanan password Anda.</p>
    </div>

    <!-- Notifikasi -->
    <?php if ($pesan): ?>
        <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-lg text-sm shadow-sm flex items-center gap-3">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            <?= $pesan ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 rounded-lg text-sm shadow-sm flex items-center gap-3">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <!-- Card Form -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <form action="" method="POST" enctype="multipart/form-data" class="p-5 md:p-6 space-y-8">
            
            <!-- Section 1: Foto & Data Diri -->
            <div class="flex flex-col md:flex-row gap-6 md:gap-8 items-start">
                
                <!-- Bagian Foto -->
                <div class="w-full md:w-1/3 flex flex-col items-center p-4 bg-slate-50 rounded-xl border border-slate-100">
                    <div class="w-28 h-28 rounded-full bg-gradient-to-br from-blue-500 to-blue-700 border-4 border-white shadow-lg overflow-hidden flex items-center justify-center font-bold text-white text-4xl mb-4">
                        <?php if (!empty($admin['foto']) && file_exists("../assets/img/" . $admin['foto'])): ?>
                            <img src="../assets/img/<?= htmlspecialchars($admin['foto']) ?>" alt="Foto Profil" class="w-full h-full object-cover">
                        <?php else: ?>
                            <?= strtoupper(substr($admin['nama_lengkap'] ?? 'A', 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">Ganti Foto Profil</label>
                    <input type="file" name="foto_profil" class="w-full text-xs text-slate-500 file:mr-2 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-100 file:text-blue-700 hover:file:bg-blue-200 cursor-pointer transition">
                    <p class="text-[10px] text-slate-400 mt-2 text-center">Format: JPG, PNG, WEBP.<br>Maksimal 2MB.</p>
                </div>

                <!-- Bagian Data Teks -->
                <div class="w-full md:w-2/3 space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2 mb-4">Informasi Akun</h3>
                    
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" required value="<?= htmlspecialchars($admin['nama_lengkap'] ?? '') ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Username Login</label>
                        <input type="text" name="username" required value="<?= htmlspecialchars($admin['username'] ?? '') ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white">
                    </div>
                </div>
            </div>

            <hr class="border-slate-100">

            <!-- Section 2: Ubah Password -->
            <div>
                <div class="mb-4">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-blue-600"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        Ubah Password (Opsional)
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">Kosongkan <b>ketiga kolom</b> di bawah ini jika Anda hanya ingin mengubah nama/username tanpa mengganti password.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Password Lama</label>
                        <input type="password" name="pass_lama" placeholder="••••••••" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Password Baru</label>
                        <input type="password" name="pass_baru" placeholder="••••••••" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Konfirmasi Password Baru</label>
                        <input type="password" name="konfirmasi_pass" placeholder="••••••••" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white">
                    </div>
                </div>
            </div>

            <!-- Tombol Simpan -->
            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit" class="w-full md:w-auto bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-8 rounded-lg text-sm transition shadow-sm flex items-center justify-center gap-2">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>

</div>

<?php
// Panggil Footer Admin
include 'admin_footer.php';
?>