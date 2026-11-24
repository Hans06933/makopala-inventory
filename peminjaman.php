<?php
/**
 * Halaman Form Pengajuan Peminjaman (User) - Multi Item & Dual Role (Internal/Umum)
 * Path: peminjaman.php
 */
session_start();
require_once 'config/koneksi.php';

// Pastikan User Sudah Login
if (!isset($_SESSION['user_logged']) || $_SESSION['user_logged'] !== true) {
    header("Location: login_user.php");
    exit;
}

$pesan_sukses = "";
$pesan_error  = "";
$no_peminjaman_berhasil = ""; 
$nama_peminjam_berhasil = "";

// Tangkap Informasi Session User
$user_id    = $_SESSION['user_id'] ?? 0;
$user_nama  = $_SESSION['user_nama'] ?? '';
$user_email = $_SESSION['user_email'] ?? '';
$user_tipe  = $_SESSION['user_tipe'] ?? 'Umum'; // 'Internal' atau 'Umum'
$user_nta   = $_SESSION['user_nta'] ?? '';
$user_divisi= $_SESSION['user_divisi'] ?? '';

// ==========================================
// TANGKAP DATA KERANJANG DARI KATALOG
// ==========================================
$keranjang_dari_katalog = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['keranjang_ids'])) {
    foreach ($_POST['keranjang_ids'] as $key => $id) {
        $keranjang_dari_katalog[$id] = (int)$_POST['keranjang_jml'][$key];
    }
} elseif (isset($_GET['alat_id'])) {
    $keranjang_dari_katalog[$_GET['alat_id']] = 1;
}

// ==========================================
// 1. PROSES SUBMIT FORM PEMINJAMAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_pinjam'])) {
    // Menangkap data identitas
    $nama_peminjam      = mysqli_real_escape_string($koneksi, trim($_POST['nama_peminjam']));
    $no_hp              = mysqli_real_escape_string($koneksi, trim($_POST['no_hp']));
    $email              = mysqli_real_escape_string($koneksi, trim($_POST['email'])); 
    $instansi_mapala    = mysqli_real_escape_string($koneksi, trim($_POST['instansi_mapala'])); 
    // Alamat tempat tinggal peminjam dan lokasi kegiatan disimpan terpisah.
    $alamat             = mysqli_real_escape_string($koneksi, trim($_POST['alamat'] ?? ''));
    $tempat_kegiatan    = mysqli_real_escape_string($koneksi, trim($_POST['tempat_kegiatan'] ?? ''));
    $nta_input          = mysqli_real_escape_string($koneksi, trim($_POST['nta'] ?? $user_nta));
    
    // Menangkap data jadwal & alasan
    $tgl_pinjam         = $_POST['tgl_pinjam'];
    $tgl_kegiatan       = $_POST['tgl_kegiatan'];
    $tgl_kembali        = $_POST['tgl_kembali'];
    $alasan_pinjam      = mysqli_real_escape_string($koneksi, trim($_POST['alasan_pinjam']));

    // Ambil data array peralatan
    $id_alat_arr        = $_POST['id_alat'] ?? [];
    $jumlah_pinjam_arr  = $_POST['jumlah_pinjam'] ?? [];

    if (!is_array($id_alat_arr)) {
        $id_alat_arr = [$id_alat_arr];
        $jumlah_pinjam_arr = [$jumlah_pinjam_arr];
    }

    // Upload File (KTP & Surat)
    $file_ktp_name = "";
    $file_surat_name = "";
    $upload_dir = "uploads/";
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    if (isset($_FILES['file_ktp']) && $_FILES['file_ktp']['error'] === UPLOAD_ERR_OK) {
        $ext_ktp = strtolower(pathinfo($_FILES['file_ktp']['name'], PATHINFO_EXTENSION));
        if (in_array($ext_ktp, ['jpg', 'jpeg', 'png', 'pdf'])) {
            $file_ktp_name = "KTP_" . time() . "_" . rand(100,999) . "." . $ext_ktp;
            move_uploaded_file($_FILES['file_ktp']['tmp_name'], $upload_dir . $file_ktp_name);
        } else {
            $pesan_error = "Format KTP/KTM harus JPG, PNG, atau PDF.";
        }
    }

    if (empty($pesan_error) && isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] === UPLOAD_ERR_OK) {
        $ext_surat = strtolower(pathinfo($_FILES['file_surat']['name'], PATHINFO_EXTENSION));
        if (in_array($ext_surat, ['jpg', 'jpeg', 'png', 'pdf'])) {
            $file_surat_name = "SURAT_" . time() . "_" . rand(100,999) . "." . $ext_surat;
            move_uploaded_file($_FILES['file_surat']['tmp_name'], $upload_dir . $file_surat_name);
        } else {
            $pesan_error = "Format Surat Peminjaman harus JPG, PNG, atau PDF.";
        }
    }

    // Validasi Tanggal & Stok
    if (!empty($pesan_error)) {
        // Abaikan
    } else if ($tempat_kegiatan === '') {
        $pesan_error = "Tempat pelaksanaan kegiatan wajib diisi!";
    } else if (strtotime($tgl_kembali) < strtotime($tgl_pinjam)) {
        $pesan_error = "Tanggal pengembalian tidak boleh sebelum tanggal peminjaman!";
    } else if (empty($id_alat_arr) || count($id_alat_arr) == 0 || empty($id_alat_arr[0])) {
        $pesan_error = "Pilih minimal 1 peralatan yang ingin dipinjam!";
    } else {
        $stok_cukup = true;
        foreach ($id_alat_arr as $key => $id_alat) {
            $id_alat = (int)$id_alat;
            $jml_pinjam = (int)$jumlah_pinjam_arr[$key];
            
            $cek_stok = mysqli_query($koneksi, "SELECT stok_tersedia, nama_alat FROM peralatan WHERE id = $id_alat");
            $data_alat = mysqli_fetch_assoc($cek_stok);

            if (!$data_alat || $jml_pinjam <= 0 || $jml_pinjam > $data_alat['stok_tersedia']) {
                $stok_cukup = false;
                $pesan_error = "Stok " . htmlspecialchars($data_alat['nama_alat'] ?? 'Alat') . " tidak mencukupi atau jumlah tidak valid!";
                break;
            }
        }

        if ($stok_cukup) {
            $no_peminjaman = "PINJAM-" . date("Ymd") . "-" . rand(1000, 9999);
            $sukses_insert = true;
            
            foreach ($id_alat_arr as $key => $id_alat) {
                $id_alat = (int)$id_alat;
                $jml_pinjam = (int)$jumlah_pinjam_arr[$key];

                $query_insert = "INSERT INTO peminjaman 
                    (user_id, nomor_peminjaman, jenis_peminjam, nama_peminjam, nim, no_hp, divisi_kepanitiaan, alamat, tempat_kegiatan, file_ktp, file_surat, id_alat, jumlah_pinjam, tgl_pinjam, tgl_kegiatan, tgl_kembali, alasan_pinjam, status) 
                    VALUES 
                    ($user_id, '$no_peminjaman', '$user_tipe', '$nama_peminjam', '$email', '$no_hp', '$instansi_mapala', '$alamat', '$tempat_kegiatan', '$file_ktp_name', '$file_surat_name', $id_alat, $jml_pinjam, '$tgl_pinjam', '$tgl_kegiatan', '$tgl_kembali', '$alasan_pinjam', 'Pending')";
                
                if (!mysqli_query($koneksi, $query_insert)) {
                    $sukses_insert = false;
                    $pesan_error = "Terjadi kesalahan sistem: " . mysqli_error($koneksi);
                    break;
                }
            }

            if ($sukses_insert) {
                unset($_SESSION['keranjang']);
                $pesan_sukses = "Pengajuan peminjaman berhasil dikirim!";
                $no_peminjaman_berhasil = $no_peminjaman; 
                $nama_peminjam_berhasil = $nama_peminjam;
            }
        }
    }
}

// Ambil Data Alat
$query_alat = "SELECT * FROM peralatan WHERE stok_tersedia > 0 ORDER BY nama_alat ASC";
$result_alat = mysqli_query($koneksi, $query_alat);

$list_alat = [];
while ($row = mysqli_fetch_assoc($result_alat)) {
    $list_alat[] = $row;
}

// Ambil Nomor HP Humas untuk WA
$q_hp = mysqli_query($koneksi, "SELECT hp_humas FROM pengaturan LIMIT 1");
$data_hp = mysqli_fetch_assoc($q_hp);
$no_wa_humas = $data_hp['hp_humas'] ?? '087872581011';
$no_wa_clean = preg_replace('/[^0-9]/', '', $no_wa_humas);
if (substr($no_wa_clean, 0, 1) === '0') {
    $no_wa_clean = '62' . substr($no_wa_clean, 1);
}
?>

<?php include 'header.php'; ?>

<main class="flex-1 p-4 md:p-6 bg-slate-50">
    <div class="max-w-4xl mx-auto space-y-6">

        <!-- Header Bar -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-white p-5 rounded-xl shadow-sm border border-slate-200">
            <div class="flex items-center gap-3">
                <a href="peralatan.php" class="p-2.5 bg-slate-100 border border-slate-200 rounded-lg hover:bg-slate-200 transition text-slate-600 shrink-0" title="Kembali ke Katalog">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                </a>
                <div>
                    <h2 class="text-xl md:text-2xl font-bold text-slate-800">Form Pengajuan Peminjaman</h2>
                    <p class="text-xs md:text-sm text-slate-500 mt-0.5">Jalur Peminjaman: <strong class="text-blue-600 font-bold"><?= $user_tipe === 'Internal' ? 'Internal MAKOPALA' : 'Eksternal / Umum' ?></strong></p>
                </div>
            </div>
            
            <span class="px-3 py-1 bg-blue-50 border border-blue-200 text-blue-700 text-xs font-bold rounded-full">
                <?= $user_tipe === 'Internal' ? '🔰 Akun Internal' : '👥 Akun Umum' ?>
            </span>
        </div>

        <?php if ($pesan_error): ?>
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm shadow-sm flex items-start gap-3">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mt-0.5 shrink-0"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <div class="pt-0.5"><?= $pesan_error ?></div>
            </div>
        <?php endif; ?>

        <!-- Form Utama -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-100 bg-slate-50/80 flex items-center gap-3">
                <div class="bg-blue-100 p-2 rounded-lg text-blue-600">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                </div>
                <h3 class="font-bold text-slate-800 text-base md:text-lg">Data Peminjam & Kegiatan</h3>
            </div>

            <form action="" method="POST" enctype="multipart/form-data" class="p-5 md:p-6 space-y-8">
                
                <!-- Section 1: Identitas -->
                <div>
                    <h4 class="text-xs font-bold text-blue-600 uppercase tracking-wider mb-4 flex items-center gap-2">
                        <span class="bg-blue-600 text-white w-5 h-5 rounded-full flex items-center justify-center text-[10px]">1</span>
                        Informasi Pemohon (<?= htmlspecialchars($user_tipe) ?>)
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama_peminjam" required value="<?= htmlspecialchars($user_nama) ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Email / Kontak <span class="text-rose-500">*</span></label>
                            <input type="text" name="email" required value="<?= htmlspecialchars($user_email) ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">No. Handphone / WA <span class="text-rose-500">*</span></label>
                            <input type="text" name="no_hp" required placeholder="0812XXXXXXXX" value="<?= isset($_POST['no_hp']) ? htmlspecialchars($_POST['no_hp']) : '' ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>

                        <?php if ($user_tipe === 'Internal'): ?>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">NO. MKP / NTA</label>
                                <input type="text" name="nta" value="<?= htmlspecialchars($user_nta) ?>" readonly class="w-full px-3.5 py-2.5 border border-blue-200 bg-blue-50 text-blue-900 font-bold rounded-lg text-sm cursor-not-allowed">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Divisi Anggota</label>
                                <input type="text" name="instansi_mapala" value="<?= htmlspecialchars($user_divisi) ?>" readonly class="w-full px-3.5 py-2.5 border border-blue-200 bg-blue-50 text-blue-900 font-bold rounded-lg text-sm cursor-not-allowed">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Tempat Tinggal</label>
                                <input type="text" name="alamat" placeholder="Masukkan alamat tempat tinggal" value="<?= isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : '' ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                        <?php else: ?>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Asal Organisasi / Mapala <span class="text-rose-500">*</span></label>
                                <input type="text" name="instansi_mapala" required placeholder="Contoh: Mapala UI / Umum" value="<?= isset($_POST['instansi_mapala']) ? htmlspecialchars($_POST['instansi_mapala']) : '' ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Tempat Tinggal <span class="text-rose-500">*</span></label>
                                <input type="text" name="alamat" required placeholder="Masukkan alamat tempat tinggal / alamat organisasi" value="<?= isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : '' ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                        <?php endif; ?>

                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Tempat Pelaksanaan Kegiatan <span class="text-rose-500">*</span></label>
                            <input type="text" name="tempat_kegiatan" required maxlength="255" placeholder="Contoh: Gunung Gede, Cianjur, Jawa Barat / Sekretariat MAKOPALA" value="<?= isset($_POST['tempat_kegiatan']) ? htmlspecialchars($_POST['tempat_kegiatan']) : '' ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                            <p class="text-[11px] text-slate-500 mt-1">Isi lokasi kegiatan yang sebenarnya. Data ini akan dicetak pada kolom HARI / TEMPAT Form A5, bukan alamat tempat tinggal.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Upload KTP / SIM <span class="text-rose-500">*</span></label>
                            <input type="file" name="file_ktp" required accept=".jpg,.jpeg,.png,.pdf" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-slate-50 file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-blue-100 file:text-blue-700 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Upload Surat Peminjaman <?= $user_tipe === 'Umum' ? '<span class="text-rose-500">*</span>' : '(Opsional)' ?></label>
                            <input type="file" name="file_surat" <?= $user_tipe === 'Umum' ? 'required' : '' ?> accept=".jpg,.jpeg,.png,.pdf" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-slate-50 file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-blue-100 file:text-blue-700 cursor-pointer">
                        </div>
                    </div>
                </div>

                <hr class="border-slate-100">

                <!-- Section 2: Jadwal -->
                <div>
                    <h4 class="text-xs font-bold text-blue-600 uppercase tracking-wider mb-4 flex items-center gap-2">
                        <span class="bg-blue-600 text-white w-5 h-5 rounded-full flex items-center justify-center text-[10px]">2</span>
                        Jadwal & Tujuan Kegiatan
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-5">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 md:col-span-2">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Tgl Pinjam <span class="text-rose-500">*</span></label>
                                <input type="date" name="tgl_pinjam" required class="w-full px-3 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Tgl Kegiatan <span class="text-rose-500">*</span></label>
                                <input type="date" name="tgl_kegiatan" required class="w-full px-3 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Tgl Kembali <span class="text-rose-500">*</span></label>
                                <input type="date" name="tgl_kembali" required class="w-full px-3 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Kegiatan / Alasan Peminjaman <span class="text-rose-500">*</span></label>
                            <textarea name="alasan_pinjam" rows="3" required placeholder="Sebutkan nama kegiatan atau keperluan penggunaan alat..." class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                        </div>
                    </div>
                </div>

                <hr class="border-slate-100">

                <!-- Section 3: Alat Terpilih -->
                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="text-xs font-bold text-blue-600 uppercase tracking-wider flex items-center gap-2">
                            <span class="bg-blue-600 text-white w-5 h-5 rounded-full flex items-center justify-center text-[10px]">3</span>
                            Alat yang Dipilih
                        </h4>
                        <a href="peralatan.php" class="text-xs text-blue-600 hover:underline font-semibold flex items-center gap-1">
                            Ubah Pilihan Katalog
                        </a>
                    </div>

                    <div class="space-y-3">
                        <?php if (!empty($keranjang_dari_katalog)): ?>
                            <?php foreach ($keranjang_dari_katalog as $id_alat_terpilih => $jml_terpilih): ?>
                                <?php 
                                $nama_alat_terpilih = '';
                                $stok_maksimal = 0;
                                $gambar_alat = '';
                                
                                foreach ($list_alat as $alat) {
                                    if ($alat['id'] == $id_alat_terpilih) {
                                        $nama_alat_terpilih = $alat['nama_alat'];
                                        $stok_maksimal = $alat['stok_tersedia'];
                                        $gambar_alat = $alat['gambar'];
                                        break;
                                    }
                                }
                                
                                $path_fisik = __DIR__ . '/admin/' . $gambar_alat;
                                $path_url = 'admin/' . $gambar_alat;
                                ?>
                                
                                <div class="flex justify-between items-center bg-slate-50 border border-slate-200 p-4 rounded-xl shadow-sm">
                                    <div class="flex items-center gap-4">
                                        <div class="w-14 h-14 bg-white border border-slate-200 rounded-lg overflow-hidden flex items-center justify-center shrink-0">
                                            <?php if (!empty($gambar_alat) && file_exists($path_fisik)): ?>
                                                <img src="<?= $path_url ?>" alt="Foto" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-base text-slate-800"><?= htmlspecialchars($nama_alat_terpilih) ?></h4>
                                            <p class="text-xs text-slate-500 mt-1">Stok sisa: <?= $stok_maksimal ?> unit</p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="bg-blue-600 text-white text-sm font-bold px-4 py-1.5 rounded-lg shadow-sm">
                                            <?= $jml_terpilih ?> Unit
                                        </span>
                                        <input type="hidden" name="id_alat[]" value="<?= $id_alat_terpilih ?>">
                                        <input type="hidden" name="jumlah_pinjam[]" value="<?= $jml_terpilih ?>">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="bg-amber-50 border border-amber-200 p-5 rounded-xl text-sm text-amber-800 flex flex-col items-center text-center">
                                <p class="font-semibold mb-1">Belum Ada Alat yang Dipilih</p>
                                <p>Silakan kembali ke <a href="peralatan.php" class="font-bold underline">Katalog Peralatan</a> terlebih dahulu.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pt-4 flex flex-col-reverse sm:flex-row justify-end gap-3 border-t border-slate-100">
                    <a href="peralatan.php" class="px-6 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg text-sm transition text-center">
                        Batal
                    </a>
                    <button type="submit" name="submit_pinjam" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg text-sm transition shadow-sm flex items-center justify-center gap-2">
                        Kirim Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<!-- Modal Sukses Pengajuan -->
<?php if (!empty($no_peminjaman_berhasil)): ?>
<div id="modal-sukses" class="fixed inset-0 bg-black/60 z-[999] flex items-center justify-center p-4 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden text-center p-6 relative animate-fade-in">
        <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-3">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
        </div>
        
        <h3 class="text-xl font-bold text-slate-800 mb-1">Pengajuan Berhasil!</h3>
        <p class="text-xs text-slate-500 mb-4">Kode Pengajuan Anda:</p>
        
        <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 mb-5">
            <span class="font-mono text-lg font-bold text-blue-700 select-all"><?= $no_peminjaman_berhasil ?></span>
        </div>

        <div class="flex flex-col gap-2">
            <a href="https://wa.me/<?= $no_wa_clean ?>?text=Halo%20Admin%20Perlengkapan%20MAKOPALA%2C%20saya%20*<?= urlencode($nama_peminjam_berhasil) ?>*%20(Peminjam%20<?= urlencode($user_tipe) ?>)%20ingin%20mengonfirmasi%20pengajuan%20peminjaman%20dengan%20kode%20*<?= $no_peminjaman_berhasil ?>*.%20Mohon%20diverifikasi.%20Terima%20kasih." 
               target="_blank" 
               class="w-full bg-[#25D366] hover:bg-[#128C7E] text-white font-bold py-2.5 rounded-xl text-sm transition flex items-center justify-center gap-2 shadow">
                Konfirmasi via WhatsApp
            </a>
            
            <a href="cetak_surat.php?kode=<?= $no_peminjaman_berhasil ?>" target="_blank" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl text-sm transition">
                📄 Cetak Form A5
            </a>
            <a href="index.php" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 rounded-xl text-sm transition">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'footer.php'; ?>