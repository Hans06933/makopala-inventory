<?php
/**
 * Halaman Manajemen Peralatan (Admin) - Support Multi-Kategori/Divisi
 * Path: admin/peralatan.php
 */
require_once '../config/koneksi.php';

// ==========================================
// 1. PROSES SIMPAN / UPDATE ALAT (MULTI-KATEGORI VIA CHECKBOX)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi          = $_POST['aksi'] ?? '';
    $id_alat       = (int)($_POST['id_alat'] ?? 0);
    $kode_alat     = mysqli_real_escape_string($koneksi, trim($_POST['kode_alat']));
    $nama_alat     = mysqli_real_escape_string($koneksi, trim($_POST['nama_alat']));
    $stok_total    = (int)$_POST['stok_total'];
    $stok_tersedia = (int)$_POST['stok_tersedia'];
    $kondisi       = mysqli_real_escape_string($koneksi, $_POST['kondisi']);
    $keterangan    = mysqli_real_escape_string($koneksi, trim($_POST['keterangan'] ?? ''));

    // AMBIL ARRAY CHECKBOX KATEGORI & GABUNG JADI STRING DIPISAH KOMA
    // Contoh hasil: "RC/Climbing, Caving"
    $kategori_arr    = $_POST['kategori_opt'] ?? [];
    $kategori_string = implode(', ', $kategori_arr);
    $kategori_fix    = mysqli_real_escape_string($koneksi, $kategori_string);

    // PENANGANAN UPLOAD GAMBAR ALAT
    $nama_gambar_db = "";
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $file_tmp   = $_FILES['gambar']['tmp_name'];
        $file_name  = $_FILES['gambar']['name'];
        $ext        = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $ext_allowed= ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($ext, $ext_allowed)) {
            $new_filename = 'alat_' . time() . '_' . rand(100, 999) . '.' . $ext;
            $target_dir   = 'uploads/';
            
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            if (move_uploaded_file($file_tmp, $target_dir . $new_filename)) {
                $nama_gambar_db = 'uploads/' . $new_filename;
            }
        }
    }

    // SIMPAN DATA BARU
    if ($aksi === 'tambah') {
        $query = "INSERT INTO peralatan (kode_alat, nama_alat, gambar, kategori, stok_total, stok_tersedia, kondisi, keterangan) 
                  VALUES ('$kode_alat', '$nama_alat', '$nama_gambar_db', '$kategori_fix', $stok_total, $stok_tersedia, '$kondisi', '$keterangan')";
        mysqli_query($koneksi, $query);
    } 
    // UPDATE DATA EXISTING
    elseif ($aksi === 'edit') {
        if (!empty($nama_gambar_db)) {
            $q_old = mysqli_query($koneksi, "SELECT gambar FROM peralatan WHERE id = $id_alat");
            $d_old = mysqli_fetch_assoc($q_old);
            if (!empty($d_old['gambar']) && file_exists($d_old['gambar'])) {
                unlink($d_old['gambar']);
            }
            $query_img = ", gambar = '$nama_gambar_db'";
        } else {
            $query_img = "";
        }

        $query = "UPDATE peralatan SET 
                    kode_alat = '$kode_alat', 
                    nama_alat = '$nama_alat', 
                    kategori = '$kategori_fix', 
                    stok_total = $stok_total, 
                    stok_tersedia = $stok_tersedia, 
                    kondisi = '$kondisi',
                    keterangan = '$keterangan'
                    $query_img
                  WHERE id = $id_alat";
        mysqli_query($koneksi, $query);
    }

    header("Location: peralatan.php");
    exit;
}

// ==========================================
// 2. PROSES HAPUS ALAT
// ==========================================
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    
    $q_img = mysqli_query($koneksi, "SELECT gambar FROM peralatan WHERE id = $id_hapus");
    $d_img = mysqli_fetch_assoc($q_img);
    if (!empty($d_img['gambar']) && file_exists($d_img['gambar'])) {
        unlink($d_img['gambar']);
    }

    mysqli_query($koneksi, "DELETE FROM peralatan WHERE id = $id_hapus");
    header("Location: peralatan.php");
    exit;
}

// ==========================================
// 3. AMBIL SEMUA DATA ALAT UNTUK TABEL & MODAL
// ==========================================
$result = mysqli_query($koneksi, "SELECT * FROM peralatan ORDER BY nama_alat ASC");
$all_alat = [];
while ($row = mysqli_fetch_assoc($result)) {
    $all_alat[$row['id']] = $row;
}

include 'admin_header.php';
?>

<!-- ======================= ISI KONTEN ======================= -->
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Manajemen Peralatan</h2>
            <p class="text-sm text-slate-500">Kelola peralatan inventaris MAKOPALA beserta alokasi divisinya.</p>
        </div>
        <button onclick="bukaModalTambah()" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-4 py-2.5 rounded-lg shadow-sm transition flex items-center gap-2">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            Tambah Alat Baru
        </button>
    </div>

    <!-- TABEL MANAJEMEN ALAT -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <!-- FITUR PENCARIAN ALAT -->
        <div class="p-4 border-b border-slate-200">
            <div class="relative max-w-md">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input
                    type="text"
                    id="cari-alat"
                    oninput="cariAlat()"
                    placeholder="Cari nama alat, kode, kategori, atau kondisi..."
                    class="w-full pl-10 pr-10 py-2.5 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none"
                >
                <button
                    type="button"
                    onclick="document.getElementById('cari-alat').value=''; cariAlat();"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 text-lg"
                    title="Hapus pencarian"
                >&times;</button>
            </div>
            <p id="hasil-pencarian" class="text-xs text-slate-500 mt-2">Menampilkan semua peralatan.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] tracking-wider">
                    <tr>
                        <th class="py-3 px-4 font-bold">Gambar</th>
                        <th class="py-3 px-4 font-bold">Kode</th>
                        <th class="py-3 px-4 font-bold">Nama Alat</th>
                        <th class="py-3 px-4 font-bold">Divisi / Kategori</th>
                        <th class="py-3 px-4 font-bold text-center">Stok (Tersedia / Total)</th>
                        <th class="py-3 px-4 font-bold text-center">Kondisi</th>
                        <th class="py-3 px-4 font-bold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="daftar-alat" class="divide-y divide-slate-100">
                    <?php if (count($all_alat) > 0): ?>
                        <?php foreach ($all_alat as $alat): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-4 align-middle">
                                    <div class="w-12 h-12 bg-slate-100 rounded-lg overflow-hidden border border-slate-200 flex items-center justify-center">
                                        <?php if (!empty($alat['gambar']) && file_exists($alat['gambar'])): ?>
                                            <img src="<?= $alat['gambar'] ?>" alt="<?= htmlspecialchars($alat['nama_alat']) ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <span class="text-[9px] text-slate-400 font-bold">NO IMG</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-blue-700 align-middle"><?= htmlspecialchars($alat['kode_alat']) ?></td>
                                <td class="py-3 px-4 font-bold text-slate-800 align-middle"><?= htmlspecialchars($alat['nama_alat']) ?></td>
                                <td class="py-3 px-4 align-middle">
                                    <div class="flex flex-wrap gap-1">
                                        <?php 
                                        $kats = explode(',', $alat['kategori']);
                                        foreach ($kats as $k):
                                            $clean_k = trim($k);
                                            if (!empty($clean_k)):
                                        ?>
                                            <span class="bg-blue-50 text-blue-700 text-[10px] font-bold px-2 py-0.5 rounded border border-blue-200"><?= htmlspecialchars($clean_k) ?></span>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center font-bold align-middle">
                                    <span class="text-emerald-600"><?= $alat['stok_tersedia'] ?></span> / <span class="text-slate-600"><?= $alat['stok_total'] ?></span> Unit
                                </td>
                                <td class="py-3 px-4 text-center align-middle">
                                    <?php 
                                    $kondisi = $alat['kondisi'];
                                    $color = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                    if ($kondisi === 'Perlu Perbaikan') $color = 'bg-amber-50 text-amber-700 border-amber-200';
                                    if ($kondisi === 'Rusak') $color = 'bg-rose-50 text-rose-700 border-rose-200';
                                    ?>
                                    <span class="px-2 py-0.5 text-[10px] rounded-full border font-bold <?= $color ?>"><?= $kondisi ?></span>
                                </td>
                                <td class="py-3 px-4 text-center align-middle space-x-1">
                                    <button onclick="bukaModalEdit(<?= $alat['id'] ?>)" class="bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold px-2.5 py-1 rounded transition">Edit</button>
                                    <a href="peralatan.php?hapus=<?= $alat['id'] ?>" onclick="return confirm('Hapus alat ini?')" class="bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold px-2.5 py-1 rounded transition">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada data peralatan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL TAMBAH / EDIT ALAT (CHECKBOX MULTI-DIVISI) -->
<!-- ========================================== -->
<div id="modal-form" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <div class="p-4 bg-slate-50 border-b border-slate-100 flex justify-between items-center">
            <h3 id="modal-title" class="font-bold text-slate-800">Tambah Peralatan</h3>
            <button onclick="tutupModal()" class="text-slate-400 hover:text-rose-500">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        
        <form action="" method="POST" enctype="multipart/form-data" class="flex flex-col overflow-hidden">
            <input type="hidden" name="aksi" id="form-aksi" value="tambah">
            <input type="hidden" name="id_alat" id="form-id">

            <div class="p-5 overflow-y-auto space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kode Alat <span class="text-rose-500">*</span></label>
                        <input type="text" name="kode_alat" id="form-kode" required placeholder="MKP-01" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Alat <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_alat" id="form-nama" required placeholder="Carmantel Statis" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Foto Alat (Opsional)</label>
                        <input type="file" name="gambar" accept="image/*" class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- PENGGANTI DROPDOWN: CHECKBOX UNTUK 2+ KATEGORI -->
                <!-- ========================================== -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Kategori / Divisi <span class="text-rose-500 font-semibold">* (Centang semua divisi yang sesuai)</span>
                    </label>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-2 bg-slate-50 p-3.5 rounded-lg border border-slate-200">
                        <?php 
                        $opsi_kategori = ['Mountaineering', 'Caving', 'RC/Climbing', 'Rafting/ORAD', 'Alat Elektronik', 'Lainnya'];
                        foreach ($opsi_kategori as $kat): 
                        ?>
                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer hover:text-blue-600 bg-white p-2 rounded border border-slate-200">
                                <input type="checkbox" name="kategori_opt[]" value="<?= $kat ?>" class="chk-kategori rounded text-blue-600 focus:ring-blue-500 w-4 h-4">
                                <?= $kat ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Stok Total <span class="text-rose-500">*</span></label>
                        <input type="number" name="stok_total" id="form-stok-total" min="0" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Stok Tersedia <span class="text-rose-500">*</span></label>
                        <input type="number" name="stok_tersedia" id="form-stok-tersedia" min="0" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kondisi <span class="text-rose-500">*</span></label>
                        <select name="kondisi" id="form-kondisi" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                            <option value="Baik">Baik</option>
                            <option value="Perlu Perbaikan">Perlu Perbaikan</option>
                            <option value="Rusak">Rusak</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                    <textarea name="keterangan" id="form-keterangan" rows="2" placeholder="Catatan spesifikasi alat..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                </div>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="tutupModal()" class="px-4 py-2 text-xs font-bold text-slate-600 bg-white border border-slate-300 rounded-lg hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 rounded-lg hover:bg-blue-700 shadow-sm">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- SCRIPT CONTROL MODAL & AUTO CHECKBOX -->
<!-- ========================================== -->
<script>
    const dataAlat = <?= json_encode($all_alat) ?>;

    function bukaModalTambah() {
        document.getElementById('modal-title').innerText = 'Tambah Alat Baru';
        document.getElementById('form-aksi').value = 'tambah';
        document.getElementById('form-id').value = '';
        document.getElementById('form-kode').value = '';
        document.getElementById('form-nama').value = '';
        document.getElementById('form-stok-total').value = '0';
        document.getElementById('form-stok-tersedia').value = '0';
        document.getElementById('form-kondisi').value = 'Baik';
        document.getElementById('form-keterangan').value = '';

        // Kosongkan semua centang checkbox saat membuat alat baru
        document.querySelectorAll('.chk-kategori').forEach(chk => chk.checked = false);

        const modal = document.getElementById('modal-form');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function bukaModalEdit(id) {
        const d = dataAlat[id];
        if (!d) return;

        document.getElementById('modal-title').innerText = 'Edit Data Peralatan';
        document.getElementById('form-aksi').value = 'edit';
        document.getElementById('form-id').value = d.id;
        document.getElementById('form-kode').value = d.kode_alat;
        document.getElementById('form-nama').value = d.nama_alat;
        document.getElementById('form-stok-total').value = d.stok_total;
        document.getElementById('form-stok-tersedia').value = d.stok_tersedia;
        document.getElementById('form-kondisi').value = d.kondisi;
        document.getElementById('form-keterangan').value = d.keterangan ? d.keterangan : '';

        // Centang otomatis checkbox kategori sesuai string dari database (contoh: "Caving, RC/Climbing")
        const katsDB = d.kategori ? d.kategori.split(',').map(s => s.trim()) : [];
        document.querySelectorAll('.chk-kategori').forEach(chk => {
            chk.checked = katsDB.includes(chk.value);
        });

        const modal = document.getElementById('modal-form');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModal() {
        const modal = document.getElementById('modal-form');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // Pencarian alat berdasarkan seluruh teks pada baris tabel
    function cariAlat() {
        const input = document.getElementById('cari-alat');
        const keyword = input.value.toLowerCase().trim();
        const tbody = document.getElementById('daftar-alat');
        const rows = tbody.querySelectorAll('tr');
        let jumlahTampil = 0;

        // Hapus pesan pencarian sebelumnya jika ada
        const pesanLama = document.getElementById('baris-tidak-ditemukan');
        if (pesanLama) pesanLama.remove();

        rows.forEach(row => {
            // Abaikan baris pesan awal "Belum ada data peralatan"
            if (row.cells.length === 1) return;

            const cocok = row.textContent.toLowerCase().includes(keyword);
            row.style.display = cocok ? '' : 'none';

            if (cocok) jumlahTampil++;
        });

        const info = document.getElementById('hasil-pencarian');
        if (rows.length === 0) {
            info.textContent = 'Belum ada data peralatan.';
        } else if (jumlahTampil === 0) {
            info.textContent = 'Tidak ada alat yang cocok dengan pencarian.';
            const tr = document.createElement('tr');
            tr.id = 'baris-tidak-ditemukan';
            tr.innerHTML = '<td colspan="7" class="py-8 text-center text-slate-400">Alat tidak ditemukan. Coba kata kunci lain.</td>';
            tbody.appendChild(tr);
        } else {
            info.textContent = keyword
                ? 'Ditemukan ' + jumlahTampil + ' alat.'
                : 'Menampilkan semua ' + jumlahTampil + ' alat.';
        }
    }
</script>

<?php include 'admin_footer.php'; ?>