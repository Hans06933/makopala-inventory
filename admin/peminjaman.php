<?php
/**
 * Halaman Manajemen & Approval Peminjaman Peralatan (Admin)
 * Path: admin/peminjaman.php
 */

session_start();
require_once '../config/koneksi.php';

// Cek Login Admin (sesuaikan dengan sistem autentikasi)
if (!isset($_SESSION['admin_logged']) && !isset($_SESSION['user_logged'])) {
    // Tetap mengikuti sistem autentikasi sebelumnya.
}

$pesan_sukses = "";
$pesan_error  = "";

// ==========================================
// 1. PROSES UPDATE PENGATURAN KOORDINATOR & CP
// ==========================================
if (isset($_POST['simpan_pengaturan'])) {
    $nama_k = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['nama_koord'] ?? '')
    );

    $nta_k = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['nta_koord'] ?? '')
    );

    $hp_h = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['hp_humas'] ?? '')
    );

    $hp_k = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['hp_koord'] ?? '')
    );

    $hp_a = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['hp_anggota'] ?? '')
    );

    $q_set = "UPDATE pengaturan SET
                nama_koord = '$nama_k',
                nta_koord = '$nta_k',
                hp_humas = '$hp_h',
                hp_koord = '$hp_k',
                hp_anggota = '$hp_a'
              WHERE id = 1";

    if (mysqli_query($koneksi, $q_set)) {
        $pesan_sukses = "Pengaturan data Koordinator & Contact Person berhasil diperbarui!";
    } else {
        $pesan_error = "Gagal memperbarui pengaturan: " . mysqli_error($koneksi);
    }
}

// ==========================================
// 2. PROSES UPDATE SPESIFIKASI BARANG PER ITEM
// ==========================================
if (isset($_POST['update_spesifikasi'])) {
    $id_peminjaman_item = (int) ($_POST['id_item'] ?? 0);

    $spesifikasi_text = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['spesifikasi'] ?? '')
    );

    if ($id_peminjaman_item > 0) {
        $q_spesifikasi = "
            UPDATE peminjaman
            SET spesifikasi = '$spesifikasi_text'
            WHERE id = $id_peminjaman_item
        ";

        if (mysqli_query($koneksi, $q_spesifikasi)) {
            $pesan_sukses = "Spesifikasi peralatan berhasil diperbarui!";
        } else {
            $pesan_error = "Gagal memperbarui spesifikasi: " . mysqli_error($koneksi);
        }
    } else {
        $pesan_error = "ID item peminjaman tidak valid.";
    }
}

// ==========================================
// 3. PROSES UPDATE STATUS PEMINJAMAN
//    ACC / TOLAK / KEMBALIKAN
// ==========================================
if (isset($_POST['update_status'])) {
    $kode_peminjaman = trim($_POST['nomor_peminjaman'] ?? '');
    $status_baru = trim($_POST['status_baru'] ?? '');

    $status_valid = [
        'Pending',
        'Disetujui',
        'Ditolak',
        'Selesai'
    ];

    if ($kode_peminjaman === '') {
        $pesan_error = "Nomor peminjaman tidak boleh kosong.";
    } elseif (!in_array($status_baru, $status_valid, true)) {
        $pesan_error = "Status peminjaman tidak valid.";
    } else {
        $kode_sql = mysqli_real_escape_string(
            $koneksi,
            $kode_peminjaman
        );

        $transaksi_aktif = false;

        try {
            // Mulai transaksi database.
            mysqli_begin_transaction($koneksi);
            $transaksi_aktif = true;

            /*
             * Kunci baris peminjaman selama proses berlangsung.
             * Tabel peminjaman dan peralatan sebaiknya menggunakan InnoDB.
             */
            $q_items = mysqli_query(
                $koneksi,
                "SELECT id, id_alat, jumlah_pinjam, status
                 FROM peminjaman
                 WHERE nomor_peminjaman = '$kode_sql'
                 FOR UPDATE"
            );

            if (!$q_items) {
                throw new Exception(
                    "Gagal mengambil data peminjaman: " . mysqli_error($koneksi)
                );
            }

            if (mysqli_num_rows($q_items) === 0) {
                throw new Exception("Data peminjaman tidak ditemukan.");
            }

            $items = [];
            $status_lama_transaksi = null;

            while ($item = mysqli_fetch_assoc($q_items)) {
                $items[] = $item;

                if ($status_lama_transaksi === null) {
                    $status_lama_transaksi = $item['status'];
                }
            }

            $status_lama = $status_lama_transaksi;

            /*
             * Jika status tidak berubah, tidak perlu memproses stok lagi.
             */
            if ($status_baru === $status_lama) {
                mysqli_commit($koneksi);
                $transaksi_aktif = false;

                $pesan_sukses = "Status peminjaman <strong>"
                    . htmlspecialchars($kode_peminjaman, ENT_QUOTES, 'UTF-8')
                    . "</strong> tetap <strong>"
                    . htmlspecialchars($status_baru, ENT_QUOTES, 'UTF-8')
                    . "</strong>.";
            } else {
                /*
                 * Barang yang sudah disetujui tidak boleh langsung ditolak.
                 * Selesaikan pengembalian terlebih dahulu.
                 */
                if (
                    $status_lama === 'Disetujui'
                    && $status_baru === 'Ditolak'
                ) {
                    throw new Exception(
                        "Peminjaman sudah disetujui. Proses pengembalian terlebih dahulu sebelum status diubah."
                    );
                }

                /*
                 * Barang yang sudah disetujui tidak boleh dikembalikan
                 * menjadi Pending karena stok sudah dipotong.
                 */
                if (
                    $status_lama === 'Disetujui'
                    && $status_baru === 'Pending'
                ) {
                    throw new Exception(
                        "Peminjaman yang sudah disetujui tidak dapat diubah kembali menjadi Pending."
                    );
                }

                /*
                 * Transaksi yang sudah selesai tidak boleh diproses ulang.
                 */
                if ($status_lama === 'Selesai') {
                    throw new Exception(
                        "Peminjaman yang sudah selesai tidak dapat diubah statusnya lagi."
                    );
                }

                /*
                 * A. ACC / DISETUJUI
                 * Potong stok hanya ketika status sebelumnya bukan Disetujui.
                 */
                if (
                    $status_baru === 'Disetujui'
                    && $status_lama !== 'Disetujui'
                ) {
                    foreach ($items as $item) {
                        $id_alat = (int) $item['id_alat'];
                        $jumlah = (int) $item['jumlah_pinjam'];

                        if ($id_alat <= 0 || $jumlah <= 0) {
                            throw new Exception(
                                "Data alat atau jumlah peminjaman tidak valid."
                            );
                        }

                        /*
                         * Kurangi stok hanya jika stok mencukupi.
                         * Ini mencegah stok menjadi negatif.
                         */
                        $q_stok = mysqli_query(
                            $koneksi,
                            "UPDATE peralatan
                             SET stok_tersedia = stok_tersedia - $jumlah
                             WHERE id = $id_alat
                               AND stok_tersedia >= $jumlah"
                        );

                        if (!$q_stok) {
                            throw new Exception(
                                "Gagal memperbarui stok peralatan: "
                                . mysqli_error($koneksi)
                            );
                        }

                        if (mysqli_affected_rows($koneksi) !== 1) {
                            throw new Exception(
                                "Stok alat tidak mencukupi atau data alat tidak ditemukan. Periksa stok sebelum menyetujui peminjaman."
                            );
                        }
                    }
                }

                /*
                 * B. KEMBALIKAN / SELESAI
                 * Tambahkan stok kembali hanya jika sebelumnya Disetujui.
                 */
                if (
                    $status_baru === 'Selesai'
                    && $status_lama === 'Disetujui'
                ) {
                    foreach ($items as $item) {
                        $id_alat = (int) $item['id_alat'];
                        $jumlah = (int) $item['jumlah_pinjam'];

                        if ($id_alat <= 0 || $jumlah <= 0) {
                            throw new Exception(
                                "Data alat atau jumlah pengembalian tidak valid."
                            );
                        }

                        $q_stok = mysqli_query(
                            $koneksi,
                            "UPDATE peralatan
                             SET stok_tersedia = stok_tersedia + $jumlah
                             WHERE id = $id_alat"
                        );

                        if (!$q_stok) {
                            throw new Exception(
                                "Gagal mengembalikan stok peralatan: "
                                . mysqli_error($koneksi)
                            );
                        }

                        if (mysqli_affected_rows($koneksi) !== 1) {
                            throw new Exception(
                                "Data peralatan tidak ditemukan saat mengembalikan stok."
                            );
                        }
                    }
                }

                /*
                 * C. TOLAK
                 * Penolakan dari Pending tidak mengubah stok.
                 *
                 * D. UPDATE STATUS
                 * Seluruh item dengan nomor peminjaman yang sama
                 * akan mendapatkan status yang sama.
                 */
                $q_update = mysqli_query(
                    $koneksi,
                    "UPDATE peminjaman
                     SET status = '" . mysqli_real_escape_string(
                        $koneksi,
                        $status_baru
                    ) . "'
                     WHERE nomor_peminjaman = '$kode_sql'"
                );

                if (!$q_update) {
                    throw new Exception(
                        "Gagal memperbarui status peminjaman: "
                        . mysqli_error($koneksi)
                    );
                }

                // Simpan perubahan stok dan status secara bersamaan.
                mysqli_commit($koneksi);
                $transaksi_aktif = false;

                $pesan_sukses = "Status peminjaman <strong>"
                    . htmlspecialchars($kode_peminjaman, ENT_QUOTES, 'UTF-8')
                    . "</strong> berhasil diubah menjadi <strong>"
                    . htmlspecialchars($status_baru, ENT_QUOTES, 'UTF-8')
                    . "</strong>!";
            }
        } catch (Throwable $e) {
            if ($transaksi_aktif) {
                mysqli_rollback($koneksi);
            }

            $pesan_error = $e->getMessage();
        }
    }
}

// ==========================================
// 4. AMBIL DATA PENGATURAN DAN TRANSAKSI
// ==========================================

$q_set_curr = mysqli_query(
    $koneksi,
    "SELECT * FROM pengaturan LIMIT 1"
);

$setting = $q_set_curr
    ? (mysqli_fetch_assoc($q_set_curr) ?: [])
    : [];

$setting = array_merge(
    [
        'nama_koord' => 'Pengurus Perlengkapan',
        'nta_koord'  => 'MKP.21.012',
        'hp_humas'   => '087872581011',
        'hp_koord'   => '081234567890',
        'hp_anggota' => '089876543210'
    ],
    $setting
);

// Query transaksi dikelompokkan berdasarkan nomor peminjaman.
$query = "
    SELECT
        p.*,
        u.nta,
        u.divisi AS divisi_user,
        COUNT(p.id) AS total_item
    FROM peminjaman p
    LEFT JOIN users u ON p.user_id = u.id
    GROUP BY p.nomor_peminjaman
    ORDER BY p.id DESC
";

$result = mysqli_query($koneksi, $query);

include 'admin_header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">

    <!-- HEADER & TOMBOL PENGATURAN -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">
                Persetujuan & Data Peminjaman
            </h2>

            <p class="text-sm text-slate-500 mt-1">
                Kelola persetujuan sewa/pinjam alat untuk Anggota Internal dan Eksternal.
            </p>
        </div>

        <button
            type="button"
            onclick="bukaModalPengaturan()"
            class="px-4 py-2.5 bg-slate-900 hover:bg-black text-white text-xs font-bold rounded-xl transition shadow flex items-center gap-2"
        >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="3"></circle>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>

            Pengaturan Koordinator & CP
        </button>
    </div>

    <!-- NOTIFIKASI SUKSES -->
    <?php if ($pesan_sukses): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm shadow-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>

                <div><?= $pesan_sukses ?></div>
            </div>

            <button
                type="button"
                onclick="this.parentElement.remove()"
                class="text-emerald-500 font-bold"
            >&times;</button>
        </div>
    <?php endif; ?>

    <!-- NOTIFIKASI ERROR -->
    <?php if ($pesan_error): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm shadow-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>

                <div><?= htmlspecialchars($pesan_error, ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <button
                type="button"
                onclick="this.parentElement.remove()"
                class="text-rose-500 font-bold"
            >&times;</button>
        </div>
    <?php endif; ?>

    <!-- TABEL MANAJEMEN PEMINJAMAN -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">

                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4 font-bold">Kode / Tgl</th>
                        <th class="py-3.5 px-4 font-bold">Identitas Pemohon</th>
                        <th class="py-3.5 px-4 font-bold">Jalur</th>
                        <th class="py-3.5 px-4 font-bold">Detail Barang & Spesifikasi</th>
                        <th class="py-3.5 px-4 font-bold">Jadwal Kegiatan</th>
                        <th class="py-3.5 px-4 font-bold text-center">Status</th>
                        <th class="py-3.5 px-4 font-bold text-center">Aksi / Output</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    <?php if ($result && mysqli_num_rows($result) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <?php
                            $kode_trans = $row['nomor_peminjaman'];
                            $kode_trans_sql = mysqli_real_escape_string(
                                $koneksi,
                                $kode_trans
                            );

                            $is_internal = (
                                ($row['jenis_peminjam'] ?? '') === 'Internal'
                            );

                            // Ambil detail barang untuk transaksi ini.
                            $q_detail = mysqli_query(
                                $koneksi,
                                "SELECT
                                    p.id AS id_peminjaman_item,
                                    p.jumlah_pinjam,
                                    p.spesifikasi,
                                    a.nama_alat,
                                    a.kategori
                                 FROM peminjaman p
                                 LEFT JOIN peralatan a ON p.id_alat = a.id
                                 WHERE p.nomor_peminjaman = '$kode_trans_sql'"
                            );
                            ?>

                            <tr class="hover:bg-slate-50/80 transition">

                                <!-- KODE DAN TANGGAL -->
                                <td class="py-4 px-4 align-top">
                                    <span class="font-mono font-bold text-blue-600 block text-xs">
                                        <?= htmlspecialchars($kode_trans, ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                    <span class="text-[10px] text-slate-400 block mt-1">
                                        Dibuat:
                                        <?= !empty($row['tgl_pinjam'])
                                            ? date('d/m/Y', strtotime($row['tgl_pinjam']))
                                            : '-' ?>
                                    </span>
                                </td>

                                <!-- IDENTITAS PEMOHON -->
                                <td class="py-4 px-4 align-top">
                                    <strong class="text-slate-800 block text-sm">
                                        <?= htmlspecialchars($row['nama_peminjam'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                    </strong>

                                    <?php if ($is_internal): ?>

                                        <span class="text-xs text-blue-700 font-semibold block">
                                            NO. MKP:
                                            <?= htmlspecialchars(
                                                $row['nta'] ?: ($row['nim'] ?: '-'),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="text-xs text-slate-600 block">
                                            Org:
                                            <?= htmlspecialchars(
                                                $row['divisi_kepanitiaan'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>

                                    <?php endif; ?>

                                    <span class="text-[11px] text-slate-500 block mt-0.5">
                                        HP/WA:
                                        <?= htmlspecialchars($row['no_hp'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                    <!-- PREVIEW LAMPIRAN KTP/SURAT -->
                                    <div class="flex flex-wrap gap-2 mt-2">

                                        <?php if (!empty($row['file_ktp'])): ?>

                                            <a
                                                href="../uploads/<?= rawurlencode(basename($row['file_ktp'])) ?>"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-[10px] bg-slate-100 hover:bg-slate-200 text-slate-700 px-2 py-0.5 rounded border border-slate-200 font-semibold"
                                            >
                                                KTP/SIM 📄
                                            </a>

                                        <?php endif; ?>

                                        <?php if (!empty($row['file_surat'])): ?>

                                            <a
                                                href="../uploads/<?= rawurlencode(basename($row['file_surat'])) ?>"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-[10px] bg-slate-100 hover:bg-slate-200 text-slate-700 px-2 py-0.5 rounded border border-slate-200 font-semibold"
                                            >
                                                Surat 📑
                                            </a>

                                        <?php endif; ?>

                                    </div>
                                </td>

                                <!-- JALUR PEMINJAMAN -->
                                <td class="py-4 px-4 align-top">

                                    <?php if ($is_internal): ?>

                                        <span class="bg-blue-100 text-blue-800 text-[10px] font-bold px-2.5 py-1 rounded-full border border-blue-200 inline-block">
                                            Internal
                                        </span>

                                    <?php else: ?>

                                        <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2.5 py-1 rounded-full border border-amber-200 inline-block">
                                            Eksternal/Umum
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- DETAIL BARANG & SPESIFIKASI -->
                                <td class="py-4 px-4 align-top space-y-2">

                                    <?php if ($q_detail && mysqli_num_rows($q_detail) > 0): ?>

                                        <?php while ($d_item = mysqli_fetch_assoc($q_detail)): ?>

                                            <div class="p-2 bg-slate-50 rounded-lg border border-slate-200 text-xs space-y-1">

                                                <div class="flex justify-between gap-3 font-bold text-slate-800">
                                                    <span>
                                                        <?= htmlspecialchars($d_item['nama_alat'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                                    </span>

                                                    <span class="text-blue-600 whitespace-nowrap">
                                                        <?= (int) $d_item['jumlah_pinjam'] ?> Unit
                                                    </span>
                                                </div>

                                                <!-- FORM EDIT SPESIFIKASI -->
                                                <form
                                                    action=""
                                                    method="POST"
                                                    class="flex gap-1 pt-1"
                                                >
                                                    <input
                                                        type="hidden"
                                                        name="id_item"
                                                        value="<?= (int) $d_item['id_peminjaman_item'] ?>"
                                                    >

                                                    <input
                                                        type="text"
                                                        name="spesifikasi"
                                                        value="<?= htmlspecialchars(
                                                            $d_item['spesifikasi'] ?: ($d_item['kategori'] ?? ''),
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>"
                                                        placeholder="Set Spesifikasi A5..."
                                                        class="flex-1 min-w-0 px-2 py-1 border border-slate-300 rounded text-[10px] focus:outline-none focus:ring-1 focus:ring-blue-500 bg-white"
                                                    >

                                                    <button
                                                        type="submit"
                                                        name="update_spesifikasi"
                                                        value="1"
                                                        class="bg-slate-700 hover:bg-slate-800 text-white text-[9px] font-bold px-2 py-1 rounded"
                                                        title="Simpan Spesifikasi"
                                                    >
                                                        Simpan
                                                    </button>
                                                </form>

                                            </div>

                                        <?php endwhile; ?>

                                    <?php else: ?>

                                        <span class="text-xs text-slate-400">
                                            Detail barang tidak tersedia.
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- JADWAL KEGIATAN -->
                                <td class="py-4 px-4 align-top text-xs leading-relaxed">

                                    <div>
                                        <strong class="text-slate-600">Kegiatan:</strong>
                                        <?= htmlspecialchars($row['alasan_pinjam'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                    </div>

                                    <div class="text-[11px] text-slate-500 mt-1">
                                        📅
                                        <?= !empty($row['tgl_pinjam'])
                                            ? date('d/m/Y', strtotime($row['tgl_pinjam']))
                                            : '-' ?>

                                        s.d

                                        <?= !empty($row['tgl_kembali'])
                                            ? date('d/m/Y', strtotime($row['tgl_kembali']))
                                            : '-' ?>
                                    </div>

                                </td>

                                <!-- STATUS -->
                                <td class="py-4 px-4 text-center align-top">

                                    <?php
                                    $st = $row['status'] ?? 'Pending';

                                    $badge = 'bg-slate-100 text-slate-600 border-slate-300';

                                    if ($st === 'Pending') {
                                        $badge = 'bg-amber-50 text-amber-600 border-amber-200';
                                    }

                                    if ($st === 'Disetujui') {
                                        $badge = 'bg-emerald-50 text-emerald-600 border-emerald-200';
                                    }

                                    if ($st === 'Ditolak') {
                                        $badge = 'bg-rose-50 text-rose-600 border-rose-200';
                                    }

                                    if ($st === 'Selesai') {
                                        $badge = 'bg-blue-50 text-blue-600 border-blue-200';
                                    }
                                    ?>

                                    <span class="px-2.5 py-1 text-[10px] rounded-full border font-bold block mb-2 <?= $badge ?>">
                                        <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                    <!-- FORM STATUS MANUAL -->
                                    <form action="" method="POST" class="inline-block">

                                        <input
                                            type="hidden"
                                            name="nomor_peminjaman"
                                            value="<?= htmlspecialchars($kode_trans, ENT_QUOTES, 'UTF-8') ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="update_status"
                                            value="1"
                                        >

                                        <select
                                            name="status_baru"
                                            onchange="konfirmasiStatus(this)"
                                            class="text-[11px] border border-slate-300 rounded px-2 py-1 bg-white font-semibold cursor-pointer max-w-full"
                                        >
                                            <option
                                                value="Pending"
                                                <?= $st === 'Pending' ? 'selected' : '' ?>
                                            >
                                                Pending
                                            </option>

                                            <option
                                                value="Disetujui"
                                                <?= $st === 'Disetujui' ? 'selected' : '' ?>
                                            >
                                                Setujui (ACC)
                                            </option>

                                            <option
                                                value="Ditolak"
                                                <?= $st === 'Ditolak' ? 'selected' : '' ?>
                                            >
                                                Tolak
                                            </option>

                                            <option
                                                value="Selesai"
                                                <?= $st === 'Selesai' ? 'selected' : '' ?>
                                            >
                                                Selesai (Dikembalikan)
                                            </option>
                                        </select>

                                        <noscript>
                                            <button
                                                type="submit"
                                                class="mt-1 bg-slate-700 text-white px-2 py-1 rounded"
                                            >
                                                Update
                                            </button>
                                        </noscript>

                                    </form>

                                </td>

                                <!-- AKSI / OUTPUT -->
                                <td class="py-4 px-4 text-center align-top">

                                    <div class="flex flex-col gap-2 min-w-[125px]">

                                        <!-- TOMBOL ACC DAN TOLAK -->
                                        <?php if ($st === 'Pending'): ?>

                                            <form
                                                action=""
                                                method="POST"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menyetujui peminjaman ini? Stok alat akan dikurangi.');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="nomor_peminjaman"
                                                    value="<?= htmlspecialchars($kode_trans, ENT_QUOTES, 'UTF-8') ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="status_baru"
                                                    value="Disetujui"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="update_status"
                                                    value="1"
                                                >

                                                <button
                                                    type="submit"
                                                    class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3 py-2 rounded-xl transition shadow-sm inline-flex items-center justify-center gap-1"
                                                >
                                                    ✓ ACC
                                                </button>
                                            </form>

                                            <form
                                                action=""
                                                method="POST"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menolak peminjaman ini?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="nomor_peminjaman"
                                                    value="<?= htmlspecialchars($kode_trans, ENT_QUOTES, 'UTF-8') ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="status_baru"
                                                    value="Ditolak"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="update_status"
                                                    value="1"
                                                >

                                                <button
                                                    type="submit"
                                                    class="w-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold px-3 py-2 rounded-xl transition shadow-sm inline-flex items-center justify-center gap-1"
                                                >
                                                    ✕ Tolak
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                        <!-- TOMBOL KEMBALIKAN -->
                                        <?php if ($st === 'Disetujui'): ?>

                                            <form
                                                action=""
                                                method="POST"
                                                onsubmit="return confirm('Konfirmasi bahwa semua barang pada peminjaman ini sudah dikembalikan? Stok akan ditambahkan kembali.');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="nomor_peminjaman"
                                                    value="<?= htmlspecialchars($kode_trans, ENT_QUOTES, 'UTF-8') ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="status_baru"
                                                    value="Selesai"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="update_status"
                                                    value="1"
                                                >

                                                <button
                                                    type="submit"
                                                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-3 py-2 rounded-xl transition shadow-sm inline-flex items-center justify-center gap-1"
                                                >
                                                    ↩ Kembalikan
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                        <!-- TOMBOL FORM A5 -->
                                        <a
                                            href="../cetak_surat.php?kode=<?= rawurlencode($kode_trans) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="w-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3 py-2 rounded-xl transition shadow-sm inline-flex items-center justify-center gap-1"
                                        >
                                            📄 Form A5
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                Belum ada transaksi peminjaman.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL PENGATURAN KOORDINATOR & CONTACT PERSON -->
<!-- ========================================== -->

<div
    id="modal-pengaturan"
    class="fixed inset-0 bg-black/60 z-[999] hidden items-center justify-center p-4 backdrop-blur-sm"
>
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col">

        <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="font-bold text-slate-800 text-base">
                Pengaturan Form A5 & Contact Person
            </h3>

            <button
                type="button"
                onclick="tutupModalPengaturan()"
                class="text-slate-400 hover:text-rose-500 text-xl font-bold"
            >
                &times;
            </button>
        </div>

        <form action="" method="POST" class="p-5 space-y-4 text-xs">

            <!-- IDENTITAS KOORDINATOR -->
            <div class="space-y-3 p-3 bg-blue-50/50 border border-blue-100 rounded-xl">

                <h4 class="font-bold text-blue-900 uppercase tracking-wider text-[11px]">
                    Identitas Koordinator Perlengkapan
                </h4>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        Nama Koordinator Perlengkapan
                    </label>

                    <input
                        type="text"
                        name="nama_koord"
                        required
                        value="<?= htmlspecialchars($setting['nama_koord'], ENT_QUOTES, 'UTF-8') ?>"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                    >
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        NO. MKP / NTA Koordinator
                    </label>

                    <input
                        type="text"
                        name="nta_koord"
                        required
                        value="<?= htmlspecialchars($setting['nta_koord'], ENT_QUOTES, 'UTF-8') ?>"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                    >
                </div>

            </div>

            <!-- CONTACT PERSON -->
            <div class="space-y-3 p-3 bg-slate-50 border border-slate-200 rounded-xl">

                <h4 class="font-bold text-slate-800 uppercase tracking-wider text-[11px]">
                    Daftar Contact Person (Form A5 Eksternal)
                </h4>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        No. HP Humas MAKOPALA
                    </label>

                    <input
                        type="text"
                        name="hp_humas"
                        required
                        value="<?= htmlspecialchars($setting['hp_humas'], ENT_QUOTES, 'UTF-8') ?>"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                    >
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        No. HP Koord. Perlengkapan
                    </label>

                    <input
                        type="text"
                        name="hp_koord"
                        required
                        value="<?= htmlspecialchars($setting['hp_koord'], ENT_QUOTES, 'UTF-8') ?>"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                    >
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        No. HP Anggota Perlengkapan
                    </label>

                    <input
                        type="text"
                        name="hp_anggota"
                        required
                        value="<?= htmlspecialchars($setting['hp_anggota'], ENT_QUOTES, 'UTF-8') ?>"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                    >
                </div>

            </div>

            <!-- TOMBOL MODAL -->
            <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">

                <button
                    type="button"
                    onclick="tutupModalPengaturan()"
                    class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg transition"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    name="simpan_pengaturan"
                    value="1"
                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg transition"
                >
                    Simpan Pengaturan
                </button>

            </div>

        </form>
    </div>
</div>

<script>
    function bukaModalPengaturan() {
        const modal = document.getElementById('modal-pengaturan');

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModalPengaturan() {
        const modal = document.getElementById('modal-pengaturan');

        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    /*
     * Konfirmasi ketika admin mengubah status melalui dropdown.
     * Jika dibatalkan, dropdown kembali ke status sebelumnya.
     */
    function konfirmasiStatus(selectElement) {
        const form = selectElement.form;
        const statusAwal = selectElement.querySelector(
            'option[selected]'
        )?.value || 'Pending';

        const statusBaru = selectElement.value;

        if (statusAwal === statusBaru) {
            return;
        }

        let pesan = 'Ubah status peminjaman menjadi ' + statusBaru + '?';

        if (statusBaru === 'Disetujui') {
            pesan = 'Setujui peminjaman ini? Stok alat akan dikurangi.';
        } else if (statusBaru === 'Ditolak') {
            pesan = 'Tolak peminjaman ini?';
        } else if (statusBaru === 'Selesai') {
            pesan = 'Konfirmasi barang sudah dikembalikan? Stok akan ditambahkan kembali.';
        }

        if (confirm(pesan)) {
            form.submit();
        } else {
            selectElement.value = statusAwal;
        }
    }
</script>

<?php include 'admin_footer.php'; ?>