<?php
include 'koneksi.php';
include 'header.php';

if (isset($_POST['simpan_periksa'])) {
    $id_kunjungan   = (int)$_POST['id_kunjungan'];
    $td_sistol      = $_POST['td_sistol'] !== '' ? (int)$_POST['td_sistol'] : "NULL";
    $td_diastol     = $_POST['td_diastol'] !== '' ? (int)$_POST['td_diastol'] : "NULL";
    $suhu           = $_POST['suhu'] !== '' ? (float)$_POST['suhu'] : "NULL";
    $berat_badan    = $_POST['berat_badan'] !== '' ? (float)$_POST['berat_badan'] : "NULL";
    $tinggi_badan   = $_POST['tinggi_badan'] !== '' ? (float)$_POST['tinggi_badan'] : "NULL";
    $diagnosa_kerja = mysqli_real_escape_string($conn, $_POST['diagnosa_kerja']);
    $rencana_terapi = mysqli_real_escape_string($conn, $_POST['rencana_terapi']);
    $vonis          = mysqli_real_escape_string($conn, $_POST['vonis']);

    // 1. Simpan ke tabel pemeriksaan
    $sql_pm = "INSERT INTO pemeriksaan (id_kunjungan, td_sistol, td_diastol, suhu, berat_badan, tinggi_badan, diagnosa_kerja, rencana_terapi, vonis, prognosis)
               VALUES ($id_kunjungan, $td_sistol, $td_diastol, $suhu, $berat_badan, $tinggi_badan, '$diagnosa_kerja', '$rencana_terapi', '$vonis', 'Baik')";
    mysqli_query($conn, $sql_pm);
    $id_pemeriksaan = mysqli_insert_id($conn);

    // 2. Simpan ke tabel diagnosa (ICD-10)
    $kode_icd = mysqli_real_escape_string($conn, $_POST['kode_icd10'] ?: 'Z00.0');
    mysqli_query($conn, "INSERT INTO diagnosa (id_kunjungan, kode_icd10, nama_penyakit, jenis_diagnosa) 
                         VALUES ($id_kunjungan, '$kode_icd', '$diagnosa_kerja', 'Primer')");

    // 3. Jika dokter memilih tindakan medis/lab
    if (!empty($_POST['id_tindakan_master'])) {
        $id_tdk = (int)$_POST['id_tindakan_master'];
        $m_tdk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM tindakan WHERE id_tindakan = $id_tdk"));
        if ($m_tdk) {
            mysqli_query($conn, "INSERT INTO tindakan (id_pemeriksaan, kode_tindakan, nama_tindakan, kategori, tarif, jumlah)
                                 VALUES ($id_pemeriksaan, '{$m_tdk['kode_tindakan']}', '{$m_tdk['nama_tindakan']}', '{$m_tdk['kategori']}', '{$m_tdk['tarif']}', 1)");
        }
    }

    // 4. Jika dokter meresepkan obat (Trigger trg_kurangi_stok_obat otomatis mengurangi stok!)
    if (!empty($_POST['id_obat']) && (int)$_POST['jumlah'] > 0) {
        $id_obat      = (int)$_POST['id_obat'];
        $jumlah       = (int)$_POST['jumlah'];
        $aturan_pakai = mysqli_real_escape_string($conn, $_POST['aturan_pakai']);
        mysqli_query($conn, "INSERT INTO resep (id_kunjungan, id_obat, jumlah, aturan_pakai) 
                             VALUES ($id_kunjungan, $id_obat, $jumlah, '$aturan_pakai')");
    }

    // 5. Update status kunjungan menjadi Selesai
    mysqli_query($conn, "UPDATE kunjungan SET status = 'Selesai' WHERE id_kunjungan = $id_kunjungan");
    echo "<script>alert('Pemeriksaan, Diagnosa & Resep tersimpan! Silakan lanjut ke menu Kasir.'); window.location='transaksi.php';</script>";
}
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-800">Pemeriksaan Dokter & Pemberian Resep</h2>
    <p class="text-sm text-slate-500">Input tanda vital, diagnosa ICD-10, tindakan penunjang, dan resep obat (stok berkurang otomatis via trigger).</p>
</div>

<div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 max-w-3xl">
    <form method="POST" class="space-y-4 text-sm">
        <div>
            <label class="block text-slate-600 font-medium mb-1">Pilih Antrean Kunjungan (Status: Menunggu)</label>
            <select name="id_kunjungan" required class="w-full border border-slate-300 rounded-lg px-3 py-2.5">
                <?php
                $qk = mysqli_query($conn, "SELECT k.id_kunjungan, k.no_antrian, p.no_rekam_medis, p.nama_pasien, p.alergi, k.keluhan, d.nama_dokter 
                                           FROM kunjungan k 
                                           JOIN pasien p ON k.id_pasien=p.id_pasien 
                                           JOIN dokter d ON k.id_dokter=d.id_dokter
                                           WHERE k.status IN ('Menunggu','Diperiksa') ORDER BY k.id_kunjungan ASC");
                if (mysqli_num_rows($qk) > 0) {
                    while ($k = mysqli_fetch_assoc($qk)) {
                        $alergi_txt = $k['alergi'] ? " [ALERGI: {$k['alergi']}]" : "";
                        echo "<option value='{$k['id_kunjungan']}'>Antrian #{$k['no_antrian']} - {$k['nama_pasien']} ({$k['no_rekam_medis']}){$alergi_txt} | Keluhan: {$k['keluhan']}</option>";
                    }
                } else {
                    echo "<option value=''>-- Tidak ada antrean menunggu --</option>";
                }
                ?>
            </select>
        </div>

        <!-- Tanda Vital -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            <div>
                <label class="block text-xs text-slate-500 mb-1">TD Sistol (mmHg)</label>
                <input type="number" name="td_sistol" placeholder="120" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white">
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">TD Diastol (mmHg)</label>
                <input type="number" name="td_diastol" placeholder="80" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white">
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">Suhu (°C)</label>
                <input type="number" step="0.1" name="suhu" placeholder="36.8" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white">
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">Berat (kg)</label>
                <input type="number" step="0.1" name="berat_badan" placeholder="65" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white">
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">Tinggi (cm)</label>
                <input type="number" step="0.1" name="tinggi_badan" placeholder="170" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-slate-600 mb-1">Kode ICD-10</label>
                <input type="text" name="kode_icd10" placeholder="mis. J06.9" class="w-full border border-slate-300 rounded-lg px-3 py-2">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-slate-600 mb-1">Diagnosa Kerja</label>
                <input type="text" name="diagnosa_kerja" required placeholder="mis. Infeksi Saluran Pernapasan Akut" class="w-full border border-slate-300 rounded-lg px-3 py-2">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <label class="block text-slate-600 mb-1">Rencana Terapi / Edukasi</label>
                <input type="text" name="rencana_terapi" required placeholder="mis. Istirahat cukup dan minum obat teratur" class="w-full border border-slate-300 rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-slate-600 mb-1">Vonis / Keputusan</label>
                <select name="vonis" class="w-full border border-slate-300 rounded-lg px-3 py-2">
                    <option value="Rawat Jalan">Rawat Jalan</option>
                    <option value="Kontrol Ulang">Kontrol Ulang</option>
                    <option value="Sembuh">Sembuh</option>
                    <option value="Rujuk">Rujuk</option>
                </select>
            </div>
        </div>

        <!-- Tindakan Medis Opsional -->
        <div>
            <label class="block text-slate-600 mb-1">Tindakan Medis / Laboratorium (Opsional)</label>
            <select name="id_tindakan_master" class="w-full border border-slate-300 rounded-lg px-3 py-2">
                <option value="">-- Tanpa Tindakan Tambahan --</option>
                <?php
                $qt = mysqli_query($conn, "SELECT * FROM tindakan WHERE id_pemeriksaan IS NULL AND status_aktif = 1");
                while ($t = mysqli_fetch_assoc($qt)) {
                    echo "<option value='{$t['id_tindakan']}'>[{$t['kode_tindakan']}] {$t['nama_tindakan']} ({$t['kategori']} - " . rupiah($t['tarif']) . ")</option>";
                }
                ?>
            </select>
        </div>

        <!-- Resep Obat -->
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-100">
            <div class="sm:col-span-2">
                <label class="block text-slate-600 mb-1">Resep Obat</label>
                <select name="id_obat" class="w-full border border-slate-300 rounded-lg px-3 py-2">
                    <option value="">-- Tanpa Obat --</option>
                    <?php
                    $qo = mysqli_query($conn, "SELECT * FROM obat WHERE stok > 0 ORDER BY nama_obat ASC");
                    while ($o = mysqli_fetch_assoc($qo)) {
                        echo "<option value='{$o['id_obat']}'>{$o['nama_obat']} (Stok: {$o['stok']} | " . rupiah($o['harga_satuan']) . ")</option>";
                    }
                    ?>
                </select>
            </div>
            <div>
                <label class="block text-slate-600 mb-1">Jumlah</label>
                <input type="number" name="jumlah" value="10" min="1" class="w-full border border-slate-300 rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-slate-600 mb-1">Aturan Pakai</label>
                <input type="text" name="aturan_pakai" value="3 x 1 sesudah makan" class="w-full border border-slate-300 rounded-lg px-3 py-2">
            </div>
        </div>

        <button type="submit" name="simpan_periksa" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-2.5 rounded-xl transition">Selesaikan Pemeriksaan</button>
    </form>
</div>

</div></main></div></body></html>