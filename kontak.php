<?php
/**
 * Halaman Kontak Pengurus Perlengkapan & Humas MAKOPALA
 * Path: kontak.php
 *
 * Catatan: Nomor telepon di-hardcode manual di bawah (tidak ambil dari tabel pengaturan).
 */

session_start();
require_once 'config/koneksi.php';

// ============================================================
// KONFIGURASI KONTAK (EDIT MANUAL DI SINI)
// Format bebas: boleh pakai 08..., 628..., spasi, atau strip.
// ============================================================
$kontak = [
    'koord' => [
        'nama'  => 'Asbak',            // ganti sesuai nama Koordinator
        'nta'   => 'MKP.44-632-SP',            // ganti sesuai NTA
        'label' => 'Koord. Perlengkapan',
        'badge' => 'Utama',
        'warna' => 'blue',
        'desk'  => 'Bertanggung jawab atas persetujuan (ACC) peminjaman alat, pengecekan kondisi fisik, dan serah terima di sekretariat.',
        'hp'    => '087872581011',             // <-- NOMOR KOORDINATOR
    ],
    'anggota' => [
        'nama'  => 'Staf Divisi Logistik',
        'nta'   => 'MAKOPALA UBL',
        'label' => 'Anggota Perlengkapan',
        'badge' => 'Operasional',
        'warna' => 'emerald',
        'desk'  => 'Kontak alternatif untuk menanyakan ketersediaan stok harian, jadwal piket sekretariat, dan pengembalian alat.',
        'hp'    => '08989868438',              // <-- NOMOR ANGGOTA
    ],
    'humas' => [
        'nama'  => 'Hubungan Masyarakat',
        'nta'   => 'MAKOPALA UBL',
        'label' => 'Humas MAKOPALA',
        'badge' => 'Eksternal',
        'warna' => 'amber',
        'desk'  => 'Layanan informasi dan administrasi surat-menyurat khusus untuk organisasi luar, Mapala tamu, atau peminjam umum.',
        'hp'    => '087872581011',             // <-- NOMOR HUMAS
    ],
];

// Helper: format nomor HP (08...) -> link WhatsApp (628...)
function formatWaLink(string $nomor): string {
    $clean = preg_replace('/[^0-9]/', '', $nomor);
    if (substr($clean, 0, 1) === '0') {
        $clean = '62' . substr($clean, 1);
    }
    return $clean;
}

// Helper: format tampilan nomor (08xx-xxxx-xxxx)
function formatHpTampil(string $nomor): string {
    $clean = preg_replace('/[^0-9]/', '', $nomor);
    if (strlen($clean) >= 10) {
        return substr($clean, 0, 4) . '-' . substr($clean, 4, 4) . '-' . substr($clean, 8);
    }
    return $clean;
}

// Nama user untuk template pesan WA
$nama_user  = $_SESSION['user_nama'] ?? 'Calon Peminjam';
$tipe_user  = isset($_SESSION['user_tipe']) ? ' (' . $_SESSION['user_tipe'] . ')' : '';
$sapaan_wa  = urlencode("Halo Pengurus MAKOPALA, saya *{$nama_user}*{$tipe_user} ingin bertanya terkait peminjaman inventaris peralatan.");

// Precompute WA link tiap kontak
foreach ($kontak as $key => $k) {
    $kontak[$key]['wa_link']    = 'https://wa.me/' . formatWaLink($k['hp']) . '?text=' . $sapaan_wa;
    $kontak[$key]['hp_tampil']  = formatHpTampil($k['hp']);
}

include 'header.php';
?>

<main class="flex-1 p-4 md:p-8 bg-slate-50">
    <div class="max-w-5xl mx-auto space-y-8">

        <!-- Header Halaman -->
        <div class="bg-white p-6 md:p-8 rounded-2xl shadow-sm border border-slate-200 text-center relative overflow-hidden">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-blue-600 text-xs font-bold mb-3">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                Pusat Bantuan & Konfirmasi
            </div>
            <h1 class="text-2xl md:text-3xl font-bold text-slate-800">Kontak Perlengkapan & Humas</h1>
            <p class="text-sm text-slate-500 max-w-2xl mx-auto mt-2 leading-relaxed">
                Butuh informasi ketersediaan alat, konsultasi spesifikasi teknis, atau ingin mengonfirmasi pengajuan peminjaman? Silakan hubungi pengurus kami melalui WhatsApp di bawah ini.
            </p>
        </div>

        <!-- Grid Kartu Kontak -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

            <?php foreach ($kontak as $k):
                $warna = $k['warna'];
                $badgeClass = match($warna) {
                    'blue'    => 'bg-blue-100 text-blue-700',
                    'emerald' => 'bg-emerald-100 text-emerald-700',
                    'amber'   => 'bg-amber-100 text-amber-700',
                    default   => 'bg-slate-100 text-slate-700',
                };
                $iconBg = match($warna) {
                    'blue'    => 'bg-blue-50 text-blue-600',
                    'emerald' => 'bg-emerald-50 text-emerald-600',
                    'amber'   => 'bg-amber-50 text-amber-600',
                    default   => 'bg-slate-50 text-slate-600',
                };
                $namaClass = match($warna) {
                    'blue'    => 'text-blue-600',
                    'emerald' => 'text-emerald-600',
                    'amber'   => 'text-amber-600',
                    default   => 'text-slate-600',
                };
                $icon = match($k['label']) {
                    'Koord. Perlengkapan'   => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>',
                    'Anggota Perlengkapan'  => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line>',
                    default                 => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>',
                };
            ?>
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 hover:border-<?= $warna ?>-300 hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <span class="<?= $badgeClass ?> text-[11px] font-bold px-3 py-1 rounded-full"><?= htmlspecialchars($k['badge']) ?></span>
                        <div class="w-10 h-10 <?= $iconBg ?> rounded-xl flex items-center justify-center">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><?= $icon ?></svg>
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800"><?= htmlspecialchars($k['label']) ?></h3>
                    <p class="text-sm font-semibold <?= $namaClass ?> mt-0.5"><?= htmlspecialchars($k['nama']) ?></p>
                    <p class="text-xs text-slate-400 font-mono mt-0.5"><?= htmlspecialchars($k['nta']) ?></p>

                    <p class="text-xs text-slate-500 mt-4 leading-relaxed"><?= htmlspecialchars($k['desk']) ?></p>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100">
                    <div class="text-xs font-mono text-slate-600 mb-3 text-center bg-slate-50 py-1.5 rounded-lg border border-slate-200">
                        <?= htmlspecialchars($k['hp_tampil']) ?>
                    </div>
                    <a href="<?= $k['wa_link'] ?>" target="_blank" rel="noopener"
                       class="w-full bg-[#25D366] hover:bg-[#1ebe5d] text-white font-bold py-2.5 px-4 rounded-xl text-xs transition flex items-center justify-center gap-2 shadow-sm">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
                        Chat WhatsApp
                    </a>
                </div>
            </div>
            <?php endforeach; ?>

        </div>

        <!-- Informasi Lokasi Sekretariat & Jam Operasional -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 bg-slate-100 text-slate-700 rounded-xl flex items-center justify-center shrink-0">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-base">Sekretariat MAKOPALA Universitas Budi Luhur</h4>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Jl. Ciledug Raya, Petukangan Utara, Kec. Pesanggrahan, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12260
                    </p>
                    <div class="flex flex-wrap gap-3 mt-3 text-[11px] font-semibold text-slate-600">
                        <span class="bg-slate-100 px-2.5 py-1 rounded-md">🕒 Senin - Jumat: 10.00 - 20.00 WIB</span>
                        <span class="bg-slate-100 px-2.5 py-1 rounded-md">📅 Sabtu - Minggu: Sesuai Janji Temu</span>
                    </div>
                </div>
            </div>

            <a href="peralatan.php" class="px-5 py-2.5 bg-slate-900 hover:bg-black text-white text-xs font-bold rounded-xl transition shrink-0">
                Lihat Katalog Alat &rarr;
            </a>
        </div>

    </div>
</main>

<?php include 'footer.php'; ?>