<?php
session_start();
include 'koneksi.php';

// Pastikan yang akses cuma user yang udah login
if (!isset($_SESSION['id_user'])) {
    echo "<script>alert('Harus login dulu!'); window.location='login.php';</script>";
    exit;
}

if (isset($_POST['titip'])) {
    // Tangkap data dari form titip_adopsi.php
    $id_user = $_SESSION['id_user'];
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis']);
    $umur = mysqli_real_escape_string($conn, $_POST['umur']);
    $gender = $_POST['gender'];
    $no_wa = mysqli_real_escape_string($conn, $_POST['no_wa']);
    $alasan = mysqli_real_escape_string($conn, $_POST['alasan']);

    // KUNCI DI SINI: Pastikan huruf kecil semua sesuai filter index.php
    $kategori = 'kucing'; 
    $harga = 0; 
    $status_awal = 'pending'; 

    // Proses Upload Foto
    $foto = $_FILES['foto']['name'];
    $tmp = $_FILES['foto']['tmp_name'];

    // Tambah timestamp biar nama file foto unik
    $nama_foto_baru = time() . '_' . $foto; 
    $path = "uploads/" . $nama_foto_baru;

    if (move_uploaded_file($tmp, $path)) {
        // Eksekusi Simpan ke Tabel Produk
        $query = "INSERT INTO produk 
                 (nama_produk, kategori, harga, foto, umur, jenis_kucing, gender, id_user_owner, no_wa_owner, alasan_rehome, status_produk) 
                 VALUES 
                 ('$nama', '$kategori', '$harga', '$nama_foto_baru', '$umur', '$jenis', '$gender', '$id_user', '$no_wa', '$alasan', '$status_awal')";

        if (mysqli_query($conn, $query)) {
            echo "<script>alert('Pengajuan berhasil! Kucingmu sedang menunggu persetujuan Admin.'); window.location='pesanan_saya.php';</script>";
        } else {
            echo "<script>alert('Gagal simpan ke database: " . mysqli_error($conn) . "'); window.location='titip_adopsi.php';</script>";
        }
    } else {
        echo "<script>alert('Gagal mengunggah foto!'); window.location='titip_adopsi.php';</script>";
    }
}
?>