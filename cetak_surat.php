<?php
/**
 * Halaman Cetak Surat Peminjaman (A5 Presisi - Terakomodasi Revisi Eksternal & Internal)
 * Path: cetak_surat.php
 */
session_start();
require_once 'config/koneksi.php';

$kode = isset($_GET['kode']) ? mysqli_real_escape_string($koneksi, trim($_GET['kode'])) : '';

if (empty($kode)) {
    die("Kode peminjaman tidak ditemukan.");
}

// 1. Ambil Data Pengaturan (Nama Koord, NTA Koord, Contact Persons)
$q_set = mysqli_query($koneksi, "SELECT * FROM pengaturan LIMIT 1");
$setting = mysqli_fetch_assoc($q_set) ?: [
    'nama_koord' => 'Pengurus Perlengkapan',
    'nta_koord'  => 'MKP.21.012',
    'hp_humas'   => '087872581011',
    'hp_koord'   => '081234567890',
    'hp_anggota' => '089876543210'
];

// 2. Ambil Data Peminjaman & Peralatan
$query = "SELECT p.*, a.nama_alat, a.kategori, u.nta 
          FROM peminjaman p 
          LEFT JOIN peralatan a ON p.id_alat = a.id 
          LEFT JOIN users u ON p.user_id = u.id 
          WHERE p.nomor_peminjaman = '$kode'";
$result = mysqli_query($koneksi, $query);

if (!$result || mysqli_num_rows($result) === 0) {
    die("Data peminjaman tidak ditemukan.");
}

$items = [];
while ($row = mysqli_fetch_assoc($result)) {
    $items[] = $row;
}

$d = $items[0];
$jenis = $d['jenis_peminjam'] ?? 'Umum'; // 'Internal' atau 'Umum'

// Helper Hari Bahasa Indonesia
function getHariIndo($dateStr) {
    $days = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];
    $dayName = date('l', strtotime($dateStr));
    return $days[$dayName] ?? $dayName;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Peminjaman <?= htmlspecialchars($kode) ?></title>
    <style>
        /* PENGATURAN KERTAS A5 */
        @page {
            size: A5 portrait;
            margin: 6mm;
        }
        
        * {
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            margin: 0;
            padding: 0;
            background: #fff;
            color: #000;
            font-size: 8.5pt;
            line-height: 1.2;
        }

        .page-a5 {
            width: 148mm;
            min-height: 210mm;
            margin: 0 auto;
            padding: 6mm;
            background: #fff;
            position: relative;
        }

        .no-print {
            text-align: right;
            margin-bottom: 10px;
        }

        .btn-print {
            padding: 6px 16px;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            font-size: 11px;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }

        /* STYLES FORM INTERNAL */
        .internal-header-bar {
            background-color: #000 !important;
            color: #ffffff !important;
            text-align: center;
            font-size: 8.5pt;
            font-weight: bold;
            padding: 4px 0;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .table-identitas-internal {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        .table-identitas-internal td {
            padding: 1.5px 0;
            vertical-align: top;
        }
        .line-underline {
            border-bottom: 1px solid #000;
            display: inline-block;
            min-height: 13px;
            width: 95%;
        }

        .box-ketentuan-internal {
            margin-top: 6px;
            font-size: 7pt;
        }
        .box-ketentuan-internal ul {
            margin: 2px 0;
            padding-left: 14px;
        }
        .box-ketentuan-internal li {
            margin-bottom: 1px;
        }

        .grid-2-tabel {
            display: flex;
            gap: 6px;
            margin-top: 6px;
        }
        .col-tabel {
            flex: 1;
        }
        .tbl-inv-internal {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
        }
        .tbl-inv-internal th, .tbl-inv-internal td {
            border: 1px solid #000;
            padding: 2px 4px;
            height: 17px;
        }
        .tbl-inv-internal th {
            background: #000 !important;
            color: #fff !important;
            text-align: center;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* STYLES FORM EKSTERNAL / UMUM */
        .header-eksternal {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .logo-title-box img {
            max-height: 48px;
            width: auto;
            object-fit: contain;
        }
        
        .box-no-register {
            display: flex;
            align-items: center;
            gap: 4px;
            font-weight: bold;
            font-size: 9.5pt;
        }
        .kotak-no {
            border: 1.5px solid #000;
            border-radius: 4px;
            padding: 2px 6px;
            font-family: monospace;
            font-size: 9.5pt;
            letter-spacing: 2px;
        }

        .table-identitas-eksternal {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
            margin-bottom: 6px;
        }
        .table-identitas-eksternal td {
            padding: 1.5px 0;
            vertical-align: middle;
        }

        .tbl-inv-eksternal {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
            margin-bottom: 6px;
        }
        .tbl-inv-eksternal th, .tbl-inv-eksternal td {
            border: 1px solid #000;
            padding: 2px 4px;
            height: 17px;
        }
        .tbl-inv-eksternal th {
            background: #000 !important;
            color: #fff !important;
            text-align: center;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .bottom-section-eksternal {
            display: flex;
            justify-content: space-between;
            font-size: 6.8pt;
            margin-top: 4px;
        }
        .ketentuan-eksternal {
            width: 60%;
        }
        .ketentuan-eksternal ol {
            margin: 2px 0;
            padding-left: 12px;
        }
        .ketentuan-eksternal li {
            margin-bottom: 1px;
        }

        .kanan-eksternal {
            width: 37%;
            text-align: right;
        }
        .box-kembali {
            border: 1.5px solid #000;
            padding: 3px;
            margin-top: 4px;
            text-align: left;
            font-size: 6.5pt;
            font-weight: bold;
        }
        .box-kembali-inner {
            height: 14px;
            border: 1px solid #ccc;
            margin-top: 1px;
            background: #fafafa;
        }

        .cp-box {
            margin-top: 4px;
            border: 1px dashed #000;
            padding: 3px 5px;
            font-size: 6pt;
            line-height: 1.2;
            text-align: left;
        }

        .ttd-wrapper {
            margin-top: 12px;
            display: flex;
            justify-content: space-between;
            text-align: center;
            font-size: 8pt;
        }
        .ttd-col {
            width: 45%;
        }
        .ttd-space {
            height: 48px;
        }

        @media print {
            .no-print { display: none !important; }
            .page-a5 {
                width: 100%;
                margin: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <div class="page-a5">
        <div class="no-print">
            <button onclick="window.print()" class="btn-print">🖨️ Cetak Form A5 / Simpan PDF</button>
        </div>

        <?php if ($jenis === 'Internal'): ?>
            <!-- TEMPLATE 1: INTERNAL -->
            <div class="internal-header-bar">
                * FORM KHUSUS ANGGOTA | PEMINJAMAN INVENTARIS MAKOPALA *
            </div>

            <table class="table-identitas-internal">
                <tr>
                    <td width="16%"><strong>IDENTITAS PEMOHON</strong></td>
                    <td width="2%"></td>
                    <td width="32%"></td>
                    <td width="50%" rowspan="5" style="vertical-align: top; padding-left: 10px;">
                        Mengajukan permohonan peminjaman inventaris Makopala untuk keperluan:<br>
                        <strong>NAMA KEGIATAN :</strong><br>
                        <span class="line-underline" style="width: 100%; font-weight: bold;"><?= htmlspecialchars($d['alasan_pinjam']) ?></span><br><br>
                        TANGGAL :<br>
                        <div style="display: flex; gap: 5px; font-size: 8pt; margin-top: 2px;">
                            <span><?= date('d/m/Y', strtotime($d['tgl_pinjam'])) ?></span> s.d 
                            <span><?= date('d/m/Y', strtotime($d['tgl_kembali'])) ?></span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>NAMA</td>
                    <td>:</td>
                    <td><span class="line-underline"><?= htmlspecialchars($d['nama_peminjam']) ?></span></td>
                </tr>
                <tr>
                    <td>NO. MKP</td>
                    <td>:</td>
                    <td><span class="line-underline"><?= htmlspecialchars($d['nta'] ?: $d['nim'] ?: '-') ?></span></td>
                </tr>
                <tr>
                    <td>NO. HANDPHONE</td>
                    <td>:</td>
                    <td><span class="line-underline"><?= htmlspecialchars($d['no_hp']) ?></span></td>
                </tr>
                <tr>
                    <td>HARI / TEMPAT</td>
                    <td>:</td>
                    <td><span class="line-underline"><?= getHariIndo($d['tgl_kegiatan']) ?> / <?= htmlspecialchars($d['tempat_kegiatan'] ?? '-') ?></span></td>
                </tr>
            </table>

            <div style="margin-top: 6px; font-size: 8pt;">
                Bersama Ini saya sertakan pula Biaya Perawatan Inventaris Makopala Sejumlah : <strong>Rp. ___________________</strong>
            </div>

            <div class="box-ketentuan-internal">
                <strong>DAN SAYA BERSEDIA MEMATUHI KETENTUAN SEBAGAI BERIKUT :</strong>
                <ul>
                    <li>Form peminjaman diajukan oleh Anggota Makopala.</li>
                    <li>Peminjam bertanggung jawab atas barang yang dipinjamnya.</li>
                    <li>Mengembalikan barang yang dipinjam harus dalam keadaan bersih dan seperti kondisi semula.</li>
                    <li>Kehilangan dan atau kerusakan barang yang dipinjam menjadi tanggung jawab peminjam <em>(bersedia melakukan penggantian dengan spesifikasi yang sama)</em>.</li>
                    <li><strong>SETIAP PEMINJAM DIANGGAP SETUJU DENGAN KETENTUAN YANG BERLAKU.</strong></li>
                </ul>
            </div>

            <!-- TABEL 2 KOLOM -->
            <div class="grid-2-tabel">
                <?php 
                $half = ceil(count($items) / 2);
                $kolom1 = array_slice($items, 0, max($half, 10));
                $kolom2 = array_slice($items, max($half, 10));
                ?>
                <div class="col-tabel">
                    <table class="tbl-inv-internal">
                        <thead>
                            <tr>
                                <th width="12%">NO</th>
                                <th>NAMA INVENTARIS</th>
                                <th width="22%">JUMLAH</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php for($i = 0; $i < 10; $i++): 
                                $it = $kolom1[$i] ?? null;
                            ?>
                            <tr>
                                <td class="text-center"><?= $it ? ($i + 1) : '' ?></td>
                                <td><?= $it ? htmlspecialchars($it['nama_alat']) : '' ?></td>
                                <td class="text-center"><?= $it ? $it['jumlah_pinjam'].' Unit' : '' ?></td>
                            </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>

                <div class="col-tabel">
                    <table class="tbl-inv-internal">
                        <thead>
                            <tr>
                                <th width="12%">NO</th>
                                <th>NAMA INVENTARIS</th>
                                <th width="22%">JUMLAH</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php for($i = 0; $i < 10; $i++): 
                                $it = $kolom2[$i] ?? null;
                            ?>
                            <tr>
                                <td class="text-center"><?= $it ? ($i + 11) : '' ?></td>
                                <td><?= $it ? htmlspecialchars($it['nama_alat']) : '' ?></td>
                                <td class="text-center"><?= $it ? $it['jumlah_pinjam'].' Unit' : '' ?></td>
                            </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="ttd-wrapper">
                <div class="ttd-col">
                    Koord. Perlengkapan,<br>
                    <div class="ttd-space"></div>
                    <strong><?= htmlspecialchars($setting['nta_koord']) ?></strong><br>
                    <span style="font-size:7pt;">( <?= htmlspecialchars($setting['nama_koord']) ?> )</span>
                </div>
                <div class="ttd-col">
                    Hormat saya,<br>
                    <div class="ttd-space"></div>
                    <strong>MKP. <?= htmlspecialchars($d['nta'] ?: '_____ - _____') ?></strong><br>
                    <span style="font-size:7pt;">( <?= htmlspecialchars($d['nama_peminjam']) ?> )</span>
                </div>
            </div>

        <?php else: ?>
            <!-- TEMPLATE 2: EKSTERNAL / UMUM -->
            <div class="header-eksternal">
                <div class="logo-title-box">
                    <?php 
                    $path_logo = 'uploads/kop_peminjaman_alat.png';
                    if (!file_exists($path_logo)) {
                        $path_logo = 'uploads/kop_peminjaman_alat.jpg';
                    }
                    if (file_exists($path_logo)): 
                    ?>
                        <img src="<?= $path_logo ?>" alt="Kop Header MAKOPALA">
                    <?php else: ?>
                        <div style="font-weight: bold; font-size: 11pt;">BUKTI PEMINJAMAN INVENTARIS MAKOPALA</div>
                    <?php endif; ?>
                </div>
                <div class="box-no-register">
                    NO. <span class="kotak-no"><?= substr($d['nomor_peminjaman'], -4) ?></span>
                </div>
            </div>

            <table class="table-identitas-eksternal">
                <tr>
                    <td width="18%">NM. PEMINJAM</td>
                    <td width="2%">:</td>
                    <td width="35%"><span class="line-underline"><?= htmlspecialchars($d['nama_peminjam']) ?></span></td>
                    <td width="18%">ALAMAT</td>
                    <td width="2%">:</td>
                    <td width="25%"><span class="line-underline"><?= htmlspecialchars($d['alamat']) ?></span></td>
                </tr>
                <tr>
                    <td>HARI / TEMPAT</td>
                    <td>:</td>
                    <td colspan="4"><span class="line-underline"><?= getHariIndo($d['tgl_kegiatan']) ?> / <?= htmlspecialchars($d['tempat_kegiatan'] ?? '-') ?></span></td>
                </tr>
                <tr>
                    <td>HANDPHONE</td>
                    <td>:</td>
                    <td><span class="line-underline"><?= htmlspecialchars($d['no_hp']) ?></span></td>
                    <td>TUJUAN PEMINJAMAN</td>
                    <td>:</td>
                    <td><span class="line-underline"><?= htmlspecialchars($d['alasan_pinjam']) ?></span></td>
                </tr>
                <tr>
                    <td>FOTO KTP / SIM</td>
                    <td>:</td>
                    <td>YA [ <span class="font-bold">✓</span> ] &nbsp; TIDAK [ &nbsp; ]</td>
                    <td>TGL PEMINJAMAN</td>
                    <td>:</td>
                    <td><span class="line-underline"><?= date('d/m/Y', strtotime($d['tgl_pinjam'])) ?></span></td>
                </tr>
                <tr>
                    <td>ASAL ORGANISASI</td>
                    <td>:</td>
                    <td><span class="line-underline"><?= htmlspecialchars($d['divisi_kepanitiaan']) ?></span></td>
                    <td>TGL PENGEMBALIAN</td>
                    <td>:</td>
                    <td><span class="line-underline"><?= date('d/m/Y', strtotime($d['tgl_kembali'])) ?></span></td>
                </tr>
            </table>

            <!-- TABEL INVENTARIS EKSTERNAL -->
            <table class="tbl-inv-eksternal">
                <thead>
                    <tr>
                        <th width="6%">NO</th>
                        <th width="42%">NAMA INVENTARIS</th>
                        <th width="15%">JUMLAH</th>
                        <th width="37%">SPESIFIKASI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $max_rows = 9;
                    for ($i = 0; $i < $max_rows; $i++): 
                        $it = $items[$i] ?? null;
                        
                        // LOGIKA SPESIFIKASI AMAN
                        $spesifikasi_val = '';
                        if ($it) {
                            if (!empty($it['spesifikasi'])) {
                                $spesifikasi_val = $it['spesifikasi'];
                            } else {
                                $spesifikasi_val = $it['kategori'];
                            }
                        }
                    ?>
                    <tr>
                        <td class="text-center"><?= $it ? ($i + 1) : '' ?></td>
                        <td><?= $it ? htmlspecialchars($it['nama_alat']) : '' ?></td>
                        <td class="text-center"><?= $it ? $it['jumlah_pinjam'].' Unit' : '' ?></td>
                        <td><?= $it ? htmlspecialchars($spesifikasi_val) : '' ?></td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>

            <div class="bottom-section-eksternal">
                <div class="ketentuan-eksternal">
                    <strong>KETENTUAN :</strong>
                    <ol>
                        <li>Peminjam menyertakan Foto Identitas yang Berlaku (KTP / SIM) saat melakukan peminjaman.</li>
                        <li>Periksalah terlebih dahulu barang-barang yang dipinjam sebelum meninggalkan sekretariat Makopala.</li>
                        <li>Peminjam bertanggung jawab atas barang yang dipinjamnya.</li>
                        <li>Mengembalikan barang yang dipinjam harus dalam keadaan bersih dan seperti kondisi semula.</li>
                        <li>Keterlambatan pengembalian barang akan dikenakan denda Rp. 5000 / hari keterlambatan / item barang.</li>
                        <li>Kehilangan dan atau kerusakan barang yang dipinjam menjadi tanggung jawab peminjam.</li>
                        <li><strong>Setiap peminjam dianggap setuju dengan ketentuan yang berlaku.</strong></li>
                    </ol>

                    <div class="box-kembali">
                        TELAH DIKEMBALIKAN TANGGAL
                        <div class="box-kembali-inner"></div>
                        KONDISI BARANG YANG DIPINJAM
                        <div class="box-kembali-inner"></div>
                    </div>

                    <div class="cp-box">
                        <strong>CONTACT PERSON (MAKOPALA):</strong><br>
                        • Humas: <?= htmlspecialchars($setting['hp_humas']) ?><br>
                        • Koord. Perlengkapan: <?= htmlspecialchars($setting['hp_koord']) ?><br>
                        • Anggota Perlengkapan: <?= htmlspecialchars($setting['hp_anggota']) ?>
                    </div>
                </div>

                <div class="kanan-eksternal">
                    <div style="font-size: 8pt; font-weight: bold; margin-bottom: 8px;">
                        BIAYA PERAWATAN :<br>
                        <span style="font-size: 10pt;">Rp. ________________</span>
                    </div>

                    <div class="ttd-wrapper" style="flex-direction: column; gap: 15px; text-align: center;">
                        <div>
                            <strong>Hormat Saya,</strong>
                            <div class="ttd-space"></div>
                            <u><strong><?= htmlspecialchars($d['nama_peminjam']) ?></strong></u><br>
                            Peminjam
                        </div>

                        <div>
                            <strong>Koord. Perlengkapan,</strong>
                            <div class="ttd-space"></div>
                            <u><strong><?= htmlspecialchars($setting['nama_koord']) ?></strong></u><br>
                            <strong><?= htmlspecialchars($setting['nta_koord']) ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>