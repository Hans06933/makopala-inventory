<?php
/**
 * Halaman Katalog Peralatan (User) - Dengan Sistem Keranjang AJAX
 * Path: peralatan.php
 */
session_start();
require_once 'config/koneksi.php';

// ==========================================
// 1. API KERANJANG (RESPON JSON UNTUK AJAX)
// ==========================================
if (isset($_POST['ajax_action'])) {
    header('Content-Type: application/json; charset=utf-8');

    $id_alat = isset($_POST['id_alat']) ? (int) $_POST['id_alat'] : 0;
    $aksi    = $_POST['ajax_action'] ?? '';
    $jumlah  = isset($_POST['jumlah']) ? (int) $_POST['jumlah'] : 1;

    if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
        $_SESSION['keranjang'] = [];
    }

    $status = 'success';
    $pesan = '';

    if ($id_alat > 0 && in_array($aksi, ['tambah', 'update', 'hapus'], true)) {
        if ($aksi === 'hapus') {
            unset($_SESSION['keranjang'][$id_alat]);
        } elseif ($aksi === 'tambah' || $aksi === 'update') {
            $stmt = mysqli_prepare($koneksi, "SELECT stok_tersedia FROM peralatan WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $id_alat);
                mysqli_stmt_execute($stmt);
                $hasil_stok = mysqli_stmt_get_result($stmt);
                $data_stok = mysqli_fetch_assoc($hasil_stok);
                mysqli_stmt_close($stmt);

                if (!$data_stok) {
                    $status = 'error';
                    $pesan = 'Peralatan tidak ditemukan.';
                } else {
                    $stok = (int) $data_stok['stok_tersedia'];
                    $jumlah_final = ($aksi === 'tambah')
                        ? ((int) ($_SESSION['keranjang'][$id_alat] ?? 0) + max(1, $jumlah))
                        : $jumlah;

                    if ($jumlah_final <= 0) {
                        unset($_SESSION['keranjang'][$id_alat]);
                    } elseif ($jumlah_final > $stok) {
                        $status = 'error';
                        $pesan = "Jumlah melebihi stok tersedia ({$stok} unit).";
                    } else {
                        $_SESSION['keranjang'][$id_alat] = $jumlah_final;
                    }
                }
            } else {
                $status = 'error';
                $pesan = 'Gagal memeriksa stok peralatan.';
            }
        }
    } else {
        $status = 'error';
        $pesan = 'Permintaan keranjang tidak valid.';
    }

    // Ambil ulang data keranjang terbaru agar modal langsung sinkron tanpa reload.
    $alat_terbaru = [];
    $keranjang_session = $_SESSION['keranjang'];

    if (!empty($keranjang_session)) {
        $ids = implode(',', array_map('intval', array_keys($keranjang_session)));
        if ($ids !== '') {
            $q_keranjang_ajax = mysqli_query($koneksi, "SELECT * FROM peralatan WHERE id IN ($ids)");
            if ($q_keranjang_ajax) {
                while ($row_cart = mysqli_fetch_assoc($q_keranjang_ajax)) {
                    $row_cart['jumlah_dipinjam'] = (int) ($keranjang_session[$row_cart['id']] ?? 0);
                    $alat_terbaru[] = $row_cart;
                }
            }
        }
    }

    echo json_encode([
        'status' => $status,
        'pesan' => $pesan,
        'total_item' => array_sum($_SESSION['keranjang']),
        'cart' => $alat_terbaru
    ]);
    exit;
}

// ==========================================
// 2. PROSES PENCARIAN & FILTER KATEGORI
// ==========================================
$keyword = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, trim($_GET['cari'])) : '';
$kategori_filter = isset($_GET['kategori']) ? mysqli_real_escape_string($koneksi, trim($_GET['kategori'])) : '';

$query_alat = "SELECT * FROM peralatan WHERE 1=1";

if (!empty($keyword)) {
    $query_alat .= " AND (nama_alat LIKE '%$keyword%' OR kategori LIKE '%$keyword%')";
}
if (!empty($kategori_filter)) {
    $query_alat .= " AND (kategori LIKE '%$kategori_filter%')";
}

$query_alat .= " GROUP BY id ORDER BY nama_alat ASC";
$result_alat = mysqli_query($koneksi, $query_alat);

// ==========================================
// 3. AMBIL DAFTAR KATEGORI UNIK
// ==========================================
$query_kategori = "SELECT DISTINCT kategori FROM peralatan WHERE kategori IS NOT NULL AND kategori != ''";
$result_kategori = mysqli_query($koneksi, $query_kategori);
$list_kategori_raw = [];

while ($kat = mysqli_fetch_assoc($result_kategori)) {
    $split_kat = preg_split('/[,;]+/', $kat['kategori']);
    foreach ($split_kat as $k) {
        $clean_k = trim($k);
        if (!empty($clean_k) && !in_array($clean_k, $list_kategori_raw)) {
            $list_kategori_raw[] = $clean_k;
        }
    }
}
sort($list_kategori_raw);
$list_kategori = $list_kategori_raw;

// ==========================================
// 4. AMBIL DATA KERANJANG
// ==========================================
$keranjang = $_SESSION['keranjang'] ?? [];
$total_item_keranjang = array_sum($keranjang);

$alat_di_keranjang = [];
if ($total_item_keranjang > 0) {
    $ids = implode(',', array_map('intval', array_keys($keranjang)));
    if (!empty($ids)) {
        $q_keranjang = mysqli_query($koneksi, "SELECT * FROM peralatan WHERE id IN ($ids)");
        while ($row = mysqli_fetch_assoc($q_keranjang)) {
            // Tambahkan jumlah masing-masing ke array agar JS mudah membacanya
            $row['jumlah_dipinjam'] = $keranjang[$row['id']];
            $alat_di_keranjang[] = $row;
        }
    }
}
?>

<!-- INCLUDE HEADER & SIDEBAR -->
<?php include 'header.php'; ?>

<!-- ======================= ISI KONTEN ======================= -->
<main class="flex-1 p-0 md:p-6 bg-slate-50 pb-24 md:pb-6">
    <div class="w-full max-w-7xl mx-auto space-y-0 md:space-y-6">

        <!-- Banner Header -->
        <div class="bg-gradient-to-r from-blue-900 to-slate-900 p-6 md:p-10 rounded-none md:rounded-2xl shadow-lg relative overflow-hidden text-white">
            <div class="relative z-10">
                <h2 class="text-2xl md:text-4xl font-bold mb-2">Katalog Peralatan</h2>
                <p class="text-sm md:text-base text-blue-200 max-w-2xl">Pilih peralatan yang ingin dipinjam, lalu masukkan ke keranjang. Anda dapat meminjam banyak alat sekaligus.</p>
            </div>
        </div>

        <!-- Area Pencarian & Filter -->
        <div class="bg-white md:rounded-xl shadow-sm border-b md:border border-slate-200 p-4 md:p-6 space-y-4">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <form action="" method="GET" class="relative w-full md:w-96">
                    <?php if(!empty($kategori_filter)): ?>
                        <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori_filter) ?>">
                    <?php endif; ?>
                    <input type="text" name="cari" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari nama alat atau kategori..." class="w-full pl-10 pr-10 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </form>
                <div class="text-xs text-slate-500">
                    Menampilkan <strong class="text-slate-800"><?= mysqli_num_rows($result_alat) ?></strong> peralatan
                </div>
            </div>

            <div class="flex gap-2 overflow-x-auto pb-2 scrollbar-hide">
                <a href="peralatan.php<?= !empty($keyword) ? '?cari='.urlencode($keyword) : '' ?>" class="<?= empty($kategori_filter) ? 'bg-blue-600 text-white shadow-md' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?> px-5 py-2 rounded-full text-xs font-bold whitespace-nowrap transition">Semua Alat</a>
                <?php foreach ($list_kategori as $kat): ?>
                    <?php 
                    $url_filter = "peralatan.php?kategori=" . urlencode($kat);
                    if (!empty($keyword)) { $url_filter .= "&cari=" . urlencode($keyword); }
                    ?>
                    <a href="<?= $url_filter ?>" class="<?= ($kategori_filter == $kat) ? 'bg-blue-600 text-white shadow-md' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?> px-5 py-2 rounded-full text-xs font-bold whitespace-nowrap transition">
                        <?= htmlspecialchars($kat) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Grid Katalog Alat -->
        <div class="p-4 md:p-0">
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 md:gap-5">
                <?php if (mysqli_num_rows($result_alat) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result_alat)): 
                        $jml_di_keranjang = $keranjang[$row['id']] ?? 0;
                    ?>
                        <div class="border border-slate-200 rounded-2xl p-3 hover:shadow-xl transition-all duration-300 flex flex-col justify-between bg-white relative h-full">
                            
                            <!-- Badge Stok -->
                            <div class="absolute top-4 left-4 z-10">
                                <?php if ($row['stok_tersedia'] > 0): ?>
                                    <span class="bg-emerald-500 text-white text-[9px] font-bold px-2 py-1 rounded-md shadow-sm">Tersedia</span>
                                <?php else: ?>
                                    <span class="bg-rose-500 text-white text-[9px] font-bold px-2 py-1 rounded-md shadow-sm">Habis</span>
                                <?php endif; ?>
                            </div>

                            <!-- Badge Keranjang (Angka kecil di kanan atas card) -->
                            <div class="absolute top-4 right-4 z-10 <?= $jml_di_keranjang > 0 ? '' : 'hidden' ?>" id="badge-card-<?= $row['id'] ?>">
                                <span class="bg-blue-600 text-white text-[9px] font-bold px-2 py-1 rounded-md shadow-sm" id="badge-text-<?= $row['id'] ?>"><?= $jml_di_keranjang ?>x</span>
                            </div>

                            <div class="flex-grow">
                                <!-- Gambar -->
                                <div class="w-full aspect-square bg-slate-100 rounded-xl mb-3 flex items-center justify-center overflow-hidden relative">
                                    <?php 
                                    $nama_file = $row['gambar'] ?? '';
                                    $path_fisik = __DIR__ . '/admin/' . $nama_file;
                                    $path_url = 'admin/' . $nama_file; 
                                    if (!empty($nama_file) && file_exists($path_fisik)): 
                                    ?>
                                        <img src="<?= $path_url ?>" alt="<?= htmlspecialchars($row['nama_alat']) ?>" class="object-cover w-full h-full">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/300x300?text=<?= urlencode($row['nama_alat']) ?>" alt="<?= htmlspecialchars($row['nama_alat']) ?>" class="object-cover w-full h-full">
                                    <?php endif; ?>
                                </div>
                                
                                <div class="px-1 space-y-1.5">
                                    <div class="flex flex-wrap gap-1">
                                        <?php 
                                        $divisi_list = preg_split('/[,;]+/', $row['kategori']);
                                        foreach ($divisi_list as $div): 
                                            $div_clean = trim($div);
                                            if (!empty($div_clean)):
                                        ?>
                                            <span class="text-[9px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100 inline-block"><?= htmlspecialchars($div_clean) ?></span>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </div>
                                    <h4 class="font-bold text-sm md:text-base text-slate-800 line-clamp-1" title="<?= htmlspecialchars($row['nama_alat']) ?>"><?= htmlspecialchars($row['nama_alat']) ?></h4>
                                </div>
                            </div>
                            
                            <div class="px-1 mt-3">
                                <div class="flex items-center justify-between text-xs mb-3 border-t border-slate-100 pt-3">
                                    <span class="text-slate-500">Sisa Stok</span>
                                    <span class="font-bold <?= $row['stok_tersedia'] > 0 ? 'text-emerald-600' : 'text-rose-600' ?>"><?= $row['stok_tersedia'] ?> Unit</span>
                                </div>
                                
                                <!-- Tombol Tambah ke Keranjang (AJAX) -->
                                <?php if ($row['stok_tersedia'] > 0): ?>
                                    <div class="flex gap-1">
                                        <input type="number" id="input-jml-<?= $row['id'] ?>" min="1" max="<?= $row['stok_tersedia'] ?>" value="1" class="w-12 px-1 py-2 border border-slate-300 rounded-lg text-xs font-bold text-center focus:ring-2 focus:ring-blue-500 outline-none">
                                        <button type="button" onclick="tambahKeranjang(<?= $row['id'] ?>)" class="flex-1 bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white text-xs font-bold py-2 rounded-xl transition border border-blue-100 hover:border-blue-600 flex items-center justify-center gap-1">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                                            Keranjang
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <button disabled class="block w-full text-center bg-slate-100 text-slate-400 text-xs font-bold py-2.5 rounded-xl cursor-not-allowed border border-slate-200">Stok Habis</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-span-full py-16 text-center bg-white rounded-2xl border border-dashed border-slate-300">
                        <p class="text-sm text-slate-500">Peralatan tidak ditemukan.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- ========================================== -->
<!-- TOMBOL KERANJANG MELAYANG (FLOATING CART)  -->
<!-- ========================================== -->
<div id="floating-cart-container" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-40 w-full max-w-md px-4 <?= $total_item_keranjang > 0 ? '' : 'hidden' ?>">
    <button onclick="bukaModalKeranjang()" class="w-full bg-slate-900 hover:bg-black text-white px-6 py-4 rounded-2xl shadow-2xl flex justify-between items-center transition group border border-slate-700">
        <div class="flex items-center gap-3">
            <div class="relative">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-blue-400 group-hover:scale-110 transition"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                <span id="cart-badge-total" class="absolute -top-2 -right-2 bg-rose-500 text-white text-[10px] font-bold w-5 h-5 flex items-center justify-center rounded-full border-2 border-slate-900"><?= $total_item_keranjang ?></span>
            </div>
            <div class="text-left">
                <p class="text-sm font-bold">Lihat Keranjang</p>
                <p class="text-[10px] text-slate-400"><span id="cart-text-total"><?= $total_item_keranjang ?></span> alat dipilih</p>
            </div>
        </div>
        <div class="bg-blue-600 group-hover:bg-blue-500 px-4 py-2 rounded-lg text-sm font-bold transition">
            Lanjut &rarr;
        </div>
    </button>
</div>

<!-- MODAL KERANJANG -->
<div id="modal-keranjang" class="fixed inset-0 bg-black/60 z-[999] hidden items-center justify-center p-4 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[85vh]">
        
        <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="font-bold text-slate-800 text-lg">Keranjang Peminjaman</h3>
            <button onclick="tutupModalKeranjang()" class="text-slate-400 hover:text-rose-500">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        
        <div class="p-5 overflow-y-auto space-y-3 flex-1" id="modal-cart-body">
            <!-- Dirender oleh JavaScript -->
        </div>

        <div class="p-5 border-t border-slate-100 bg-slate-50">
            <form id="form-checkout" action="peminjaman.php" method="POST">
                <div id="checkout-inputs"></div>
                <button type="button" onclick="konfirmasiCheckout()" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl text-sm transition shadow-lg shadow-blue-500/30 flex items-center justify-center gap-2">
                    Lanjut Isi Data Peminjam &rarr;
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // Data PHP dikirim ke JS
    let alatDiKeranjang = <?= json_encode($alat_di_keranjang, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    // ==========================================
    // 1. FUNGSI TAMBAH KE KERANJANG (TANPA RELOAD)
    // ==========================================
    function tambahKeranjang(id_alat) {
        const inputEl = document.getElementById(`input-jml-${id_alat}`);
        const jumlah = inputEl ? inputEl.value : 1;

        const formData = new FormData();
        formData.append('ajax_action', 'tambah');
        formData.append('id_alat', id_alat);
        formData.append('jumlah', jumlah);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                updateUI(data.total_item, id_alat, parseInt(jumlah, 10), 'tambah', data.cart);
                if (inputEl) inputEl.value = 1;
            } else {
                alert(data.pesan || 'Gagal menambahkan alat ke keranjang.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Tidak dapat terhubung ke server. Coba lagi.');
        });
    }

    // ==========================================
    // 2. FUNGSI UPDATE JUMLAH (DI MODAL)
    // ==========================================
    function updateKeranjang(id_alat, jumlahBaru, maxStok) {
        if (jumlahBaru < 0 || jumlahBaru > maxStok) return;

        const formData = new FormData();
        formData.append('ajax_action', 'update');
        formData.append('id_alat', id_alat);
        formData.append('jumlah', jumlahBaru);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                updateUI(data.total_item, id_alat, jumlahBaru, 'update', data.cart);
            } else {
                alert(data.pesan || 'Gagal mengubah jumlah alat.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Tidak dapat terhubung ke server. Coba lagi.');
        });
    }

    // ==========================================
    // 3. FUNGSI HAPUS ITEM (DI MODAL)
    // ==========================================
    function hapusKeranjang(id_alat) {
        const formData = new FormData();
        formData.append('ajax_action', 'hapus');
        formData.append('id_alat', id_alat);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                updateUI(data.total_item, id_alat, 0, 'hapus', data.cart);
            } else {
                alert(data.pesan || 'Gagal menghapus alat dari keranjang.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Tidak dapat terhubung ke server. Coba lagi.');
        });
    }

    // ==========================================
    // 4. FUNGSI UPDATE UI (SINKRONISASI TAMPILAN)
    // ==========================================
    function updateUI(totalItem, idAlat, jumlahBaru, aksi, cartTerbaru) {
        // Gunakan data terbaru dari server supaya alat baru langsung muncul di modal.
        if (Array.isArray(cartTerbaru)) {
            alatDiKeranjang = cartTerbaru;
        }

        document.getElementById('cart-badge-total').innerText = totalItem;
        document.getElementById('cart-text-total').innerText = totalItem;

        const floatingCart = document.getElementById('floating-cart-container');
        if (totalItem > 0) {
            floatingCart.classList.remove('hidden');
        } else {
            floatingCart.classList.add('hidden');
            tutupModalKeranjang();
        }

        // Badge pada setiap kartu selalu mengikuti isi keranjang server.
        document.querySelectorAll('[id^="badge-card-"]').forEach(el => el.classList.add('hidden'));
        alatDiKeranjang.forEach(alat => {
            const badgeCard = document.getElementById(`badge-card-${alat.id}`);
            const badgeText = document.getElementById(`badge-text-${alat.id}`);
            if (badgeCard && badgeText) {
                badgeCard.classList.remove('hidden');
                badgeText.innerText = `${alat.jumlah_dipinjam}x`;
            }
        });

        renderModal();
    }

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[char]));
    }

    // ==========================================
    // 5. FUNGSI RENDER MODAL KERANJANG
    // ==========================================
    function renderModal() {
        const modalBody = document.getElementById('modal-cart-body');
        const checkoutInputs = document.getElementById('checkout-inputs');
        let html = '';
        let inputs = '';

        if (alatDiKeranjang.length === 0) {
            html = '<div class="text-center py-4 text-slate-500 text-sm">Keranjang kosong.</div>';
        } else {
            alatDiKeranjang.forEach(alat => {
                const jml = alat.jumlah_dipinjam;
                const gambar = alat.gambar ? `admin/${encodeURIComponent(alat.gambar).replace(/%2F/g, '/')}` : 'https://via.placeholder.com/100';
                
                html += `
                    <div class="flex items-center justify-between p-3 border border-slate-200 rounded-xl mb-2">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-slate-100 rounded-lg overflow-hidden shrink-0 border border-slate-200">
                                <img src="${gambar}" class="w-full h-full object-cover">
                            </div>
                            <div>
                                <h4 class="font-bold text-sm text-slate-800 line-clamp-1">${escapeHTML(alat.nama_alat)}</h4>
                                <p class="text-[10px] text-slate-500">Maks: ${alat.stok_tersedia} unit</p>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-2">
                            <div class="flex items-center gap-1 bg-slate-50 border border-slate-200 rounded-lg p-1">
                                <button type="button" onclick="updateKeranjang(${alat.id}, ${jml - 1}, ${alat.stok_tersedia})" class="w-6 h-6 flex items-center justify-center text-slate-500 hover:text-rose-500 font-bold rounded">-</button>
                                <span class="w-8 text-center font-bold text-xs text-slate-700">${jml}</span>
                                <button type="button" onclick="updateKeranjang(${alat.id}, ${jml + 1}, ${alat.stok_tersedia})" class="w-6 h-6 flex items-center justify-center text-slate-500 hover:text-blue-500 font-bold rounded" ${jml >= alat.stok_tersedia ? 'disabled' : ''}>+</button>
                            </div>
                            <button type="button" onclick="hapusKeranjang(${alat.id})" class="text-rose-500 hover:bg-rose-50 p-1.5 rounded-lg transition">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            </button>
                        </div>
                    </div>
                `;
                inputs += `<input type="hidden" name="keranjang_ids[]" value="${alat.id}">`;
                inputs += `<input type="hidden" name="keranjang_jml[]" value="${jml}">`;
            });
        }

        modalBody.innerHTML = html;
        checkoutInputs.innerHTML = inputs;
    }

    function bukaModalKeranjang() {
        renderModal();
        document.getElementById('modal-keranjang').classList.remove('hidden');
        document.getElementById('modal-keranjang').classList.add('flex');
    }

    function tutupModalKeranjang() {
        document.getElementById('modal-keranjang').classList.add('hidden');
        document.getElementById('modal-keranjang').classList.remove('flex');
    }

    function konfirmasiCheckout() {
        if (confirm("Yakin ingin mengirim pengajuan dan lanjutkan mengedit?")) {
            document.getElementById('form-checkout').submit();
        }
    }
</script>

<?php include 'footer.php'; ?>