<?php
include 'koneksi.php';

echo "<div style='font-family: sans-serif; padding: 24px; max-width: 550px; margin: 40px auto; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc;'>";

if ($conn) {
    echo "<h2 style='color: #0d9488; margin-top: 0;'>✅ Berhasil Terhubung ke Database!</h2>";
    echo "<p>Aplikasi PHP sudah terhubung ke database <b>$db</b> di port <b>$port</b>.</p>";
    
    // Cek daftar tabel yang ada di db_klinik
    $result = mysqli_query($conn, "SHOW TABLES");
    if ($result && mysqli_num_rows($result) > 0) {
        echo "<p><b>Daftar tabel yang ditemukan di <code>$db</code>:</b></p><ul>";
        while ($row = mysqli_fetch_row($result)) {
            echo "<li>" . $row[0] . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: #d97706;'>⚠️ Terhubung, tetapi belum ada tabel di dalam database <b>$db</b>.</p>";
    }
} else {
    echo "<h2 style='color: #e11d48; margin-top: 0;'>❌ Gagal Terhubung!</h2>";
    echo "<p>Pesan error: " . mysqli_connect_error() . "</p>";
}

echo "</div>";
?>  