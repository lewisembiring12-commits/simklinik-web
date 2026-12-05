<?php
include 'koneksi.php';
include 'header.php';

if (isset($_POST['bayar'])) {
    $id_kunjungan = (int)$_POST['id_kunjungan'];
    $metode       = mysqli_real_escape_string($conn, $_POST['metode_bayar']);
    $no_invoice   = "INV-" . date('Ymd') . "-" . str_pad($id_kunjungan, 4, "0", STR_PAD_LEFT);

    // Ambil data dokter & tarif konsultasi
    $q_dk = mysqli_query($conn, "SELECT d.id_dokter, d.nama_dokter, d.tarif_konsultasi 
                                 FROM kunjungan k JOIN dokter d ON k.id_dokter = d.id_dokter 
                                 WHERE k.id_kunjungan = $id_kunjungan");
    $dk = mysqli_fetch_assoc($q_dk);

    // Kumpulkan semua item tagihan
    $items = [];
    if ($dk) {
        $items[] = [
            'jenis' => 'Konsultasi',
            'id_ref' => $dk['id_dokter'],
            'deskripsi' => 'Konsultasi ' . $dk['nama_dokter'],
            'qty' => 1,
            'harga' => (float)$dk['tarif_konsultasi']
        ];
    }

    // Ambil tindakan medis jika ada
    $q_tdk = mysqli_query($conn, "SELECT t.* FROM tindakan t 
                                  JOIN pemeriksaan pm ON t.id_pemeriksaan = pm.id_pemeriksaan 
                                  WHERE pm.id_kunjungan = $id_kunjungan");
    while ($td = mysqli_fetch_assoc($q_tdk)) {
        $items[] = [
            'jenis' => 'Tindakan',
            'id_ref' => $td['id_tindakan'],
            'deskripsi' => $td['nama_tindakan'],
            'qty' => (int)$td['jumlah'],
            'harga' => (float)$td['tarif']
        ];
    }

    // Ambil resep obat jika ada
    $q_rsp = mysqli_query($conn, "SELECT r.jumlah, o.id_obat, o.nama_obat, o.harga_satuan 
                                  FROM resep r JOIN obat o ON r.id_obat = o.id_obat 
                                  WHERE r.id_kunjungan = $id_kunjungan");
    while ($rs = mysqli_fetch_assoc($q_rsp)) {
        $items[] = [
            'jenis' => 'Obat',
            'id_ref' => $rs['id_obat'],
            'deskripsi' => $rs['nama_obat'],
            'qty' => (int)$rs['jumlah'],
            'harga' => (float)$rs['harga_satuan']
        ];
    }

    // Hitung total keseluruhan invoice
    $grand_total = 0;
    foreach ($items as $it) {
        $grand_total += ($it['qty'] * $it['harga']);
    }

    // Simpan setiap item ke tabel transaksi
    foreach ($items as $it) {
        $desc = mysqli_real_escape_string($conn, $it['deskripsi']);
        $sql_tr = "INSERT INTO transaksi (no_invoice, id_kunjungan, tanggal_transaksi, jenis_item, id_ref, deskripsi_item, qty, harga_satuan, tanggal_bayar, metode_bayar, jumlah_bayar, uang_diterima, kasir, status_bayar)
                   VALUES ('$no_invoice', $id_kunjungan, NOW(), '{$it['jenis']}', {$it['id_ref']}, '$desc', {$it['qty']}, {$it['harga']}, NOW(), '$metode', $grand_total, $grand_total, 'Admin Kasir', 'Lunas')";
        mysqli_query($conn, $sql_tr);
    }

    echo "<script>alert('Pembayaran Invoice $no_invoice sebesar " . rupiah($grand_total) . " berhasil dicatat!'); window.location='transaksi.php';</script>";
}
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-800">Kasir & Pembayaran Pasien</h2>
    <p class="text-sm text-slate-500">Rekap otomatis biaya konsultasi dokter, tindakan medis, dan resep obat menjadi Invoice lunas.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 h-fit">
        <h3 class="font-bold text-slate-800 mb-4">Proses Pembayaran</h3>
        <form method="POST" class="space-y-4 text-sm">
            <div>
                <label class="block text-slate-600 mb-1">Pilih Kunjungan Selesai (Belum Lunas)</label>
                <select name="id_kunjungan" required class="w-full border border-slate-300 rounded-lg px-3 py-2">
                    <?php
                    $q = mysqli_query($conn, "SELECT k.id_kunjungan, p.no_rekam_medis, p.nama_pasien, d.nama_dokter,
                                              (d.tarif_konsultasi 
                                               + COALESCE((SELECT SUM(t.tarif * t.jumlah) FROM tindakan t JOIN pemeriksaan pm ON t.id_pemeriksaan=pm.id_pemeriksaan WHERE pm.id_kunjungan=k.id_kunjungan),0)
                                               + COALESCE((SELECT SUM(r.jumlah * o.harga_satuan) FROM resep r JOIN obat o ON r.id_obat=o.id_obat WHERE r.id_kunjungan=k.id_kunjungan),0)
                                              ) AS estimasi_total
                                              FROM kunjungan k
                                              JOIN pasien p ON k.id_pasien = p.id_pasien
                                              JOIN dokter d ON k.id_dokter = d.id_dokter
                                              WHERE k.status = 'Selesai' AND k.id_kunjungan NOT IN (SELECT DISTINCT id_kunjungan FROM transaksi)");
                    if (mysqli_num_rows($q) > 0) {
                        while ($r = mysqli_fetch_assoc($q)) {
                            echo "<option value='{$r['id_kunjungan']}'>#{$r['id_kunjungan']} - {$r['nama_pasien']} (Total: " . rupiah($r['estimasi_total']) . ")</option>";
                        }
                    } else {
                        echo "<option value=''>-- Semua kunjungan selesai sudah lunas --</option>";
                    }
                    ?>
                </select>
            </div>
            <div>
                <label class="block text-slate-600 mb-1">Metode Pembayaran</label>
                <select name="metode_bayar" class="w-full border border-slate-300 rounded-lg px-3 py-2">
                    <option value="Tunai">Tunai</option>
                    <option value="QRIS">QRIS</option>
                    <option value="Debit">Debit</option>
                    <option value="BPJS">BPJS</option>
                    <option value="Asuransi">Asuransi</option>
                </select>
            </div>
            <button type="submit" name="bayar" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 rounded-xl transition">Bayar & Terbitkan Invoice</button>
        </form>
    </div>

    <!-- Tabel Ringkasan dari VIEW v_transaksi -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden h-fit">
        <div class="p-5 border-b border-slate-200">
            <h3 class="font-bold text-slate-800">Riwayat Invoice Transaksi</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3">No. Invoice</th>
                        <th class="px-4 py-3">Pasien (RM)</th>
                        <th class="px-4 py-3">Dokter</th>
                        <th class="px-4 py-3">Total Tagihan</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $qt = mysqli_query($conn, "SELECT * FROM v_transaksi ORDER BY tanggal_transaksi DESC");
                    while ($tr = mysqli_fetch_assoc($qt)) {
                        $st_badge = ($tr['status_bayar'] == 'Lunas') ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700';
                        echo "<tr class='hover:bg-slate-50'>
                            <td class='px-4 py-3 font-bold text-blue-600'>" . e($tr['no_invoice']) . "</td>
                            <td class='px-4 py-3 font-semibold'>" . e($tr['nama_pasien']) . " <span class='text-xs text-slate-400 font-normal'>(" . e($tr['no_rekam_medis']) . ")</span></td>
                            <td class='px-4 py-3'>" . e($tr['nama_dokter']) . "</td>
                            <td class='px-4 py-3 font-bold text-emerald-600'>" . rupiah($tr['total_tagihan']) . "</td>
                            <td class='px-4 py-3'><span class='px-2.5 py-1 rounded-full text-xs font-semibold {$st_badge}'>" . e($tr['status_bayar']) . "</span></td>
                        </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div></main></div></body></html>