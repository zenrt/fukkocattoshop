<?php
session_start();
include 'koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['id_user'])) {
    echo "<script>alert('Ups! Kamu harus login dulu untuk menukar poin.'); window.location='login.php';</script>";
    exit;
}

$id_user = $_SESSION['id_user'];
$id_produk = $_GET['id'];

// Ambil data barang yang mau ditukar
$q_produk = mysqli_query($conn, "SELECT * FROM produk WHERE id_produk='$id_produk' AND harga_poin > 0");
$produk = mysqli_fetch_assoc($q_produk);

// Kalau barangnya diketik manual di URL dan nggak ada, balikin ke index
if (!$produk) {
    echo "<script>alert('Barang tidak ditemukan atau tidak tersedia untuk penukaran poin.'); window.location='index.php';</script>";
    exit;
}

// Ambil koin terbaru milik user
$q_user = mysqli_query($conn, "SELECT poin FROM users WHERE id_user='$id_user'");
$user = mysqli_fetch_assoc($q_user);
$poin_sekarang = $user['poin'];
$harga_poin = $produk['harga_poin'];

// ==========================================
// MESIN PROSES PENUKARAN
// ==========================================
if (isset($_POST['tukar_sekarang'])) {
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);

    // Validasi Ganda: Cek lagi apakah poinnya cukup (takutnya dia inspect element)
    if ($poin_sekarang < $harga_poin) {
        echo "<script>alert('Maaf, poin kamu belum cukup untuk menukar barang ini!');</script>";
    } else {
        // 1. Kurangi poin user di database
        mysqli_query($conn, "UPDATE users SET poin = poin - $harga_poin WHERE id_user='$id_user'");

        // 2. Catat riwayat penukaran ini ke tabel penukaran_poin
        mysqli_query($conn, "INSERT INTO penukaran_poin (id_user, id_produk, poin_digunakan, alamat_pengiriman, status) 
                             VALUES ('$id_user', '$id_produk', '$harga_poin', '$alamat', 'pending')");

        // 3. Kurangi stok barang (opsional, tapi disarankan)
        mysqli_query($conn, "UPDATE produk SET stok = stok - 1 WHERE id_produk='$id_produk'");

        echo "<script>alert('Hore! Berhasil tukar poin. Hadiah kamu akan segera diproses oleh Admin!'); window.location='index.php';</script>";
        exit;
    }
}

include 'header.php'; // Panggil header agar tampilannya senada
?>

<div class="max-w-4xl mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col md:flex-row border border-gray-100">
        
        <!-- Bagian Kiri: Gambar Produk -->
        <div class="md:w-5/12 bg-gradient-to-br from-yellow-50 to-orange-50 p-8 flex flex-col items-center justify-center border-r border-gray-100">
            <h3 class="font-extrabold text-2xl text-gray-800 mb-6 text-center">Detail Hadiah</h3>
            <img src="uploads/<?= $produk['foto'] ?>" class="w-full h-64 object-contain drop-shadow-xl mb-6">
            <h4 class="font-bold text-xl text-center text-gray-800 mb-2"><?= $produk['nama_produk'] ?></h4>
            <p class="text-sm text-gray-500 text-center line-clamp-3"><?= $produk['deskripsi'] ?></p>
        </div>

        <!-- Bagian Kanan: Form Penukaran -->
        <div class="md:w-7/12 p-8 md:p-12">
            <div class="flex items-center gap-3 mb-8 border-b pb-4">
                <i class="fa-solid fa-gift text-3xl text-yellow-500"></i>
                <h2 class="text-3xl font-black text-gray-800 tracking-tight">Konfirmasi Tukar Poin</h2>
            </div>

            <!-- Box Perbandingan Poin -->
            <div class="flex flex-col sm:flex-row gap-4 mb-8">
                <div class="flex-1 bg-gray-50 border border-gray-200 p-4 rounded-2xl">
                    <p class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-1">Poin Kamu Saat Ini</p>
                    <p class="text-2xl font-black text-gray-800"><i class="fa-solid fa-coins text-yellow-500"></i> <?= number_format($poin_sekarang, 0, ',', '.') ?></p>
                </div>
                <div class="flex-1 bg-yellow-50 border border-yellow-200 p-4 rounded-2xl">
                    <p class="text-sm font-bold text-yellow-700 uppercase tracking-wider mb-1">Harga Hadiah</p>
                    <p class="text-2xl font-black text-yellow-600"><i class="fa-solid fa-coins text-yellow-500"></i> <?= number_format($harga_poin, 0, ',', '.') ?></p>
                </div>
            </div>

            <!-- Cek Saldo -->
            <?php if($poin_sekarang < $harga_poin): ?>
                
                <div class="bg-red-50 border-l-4 border-red-500 p-5 rounded-r-xl mb-6">
                    <p class="text-red-700 font-bold flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-xl"></i> Yah, Poin kamu belum cukup!
                    </p>
                    <p class="text-sm text-red-600 mt-1">Kamu butuh <b><?= number_format($harga_poin - $poin_sekarang, 0, ',', '.') ?> poin lagi</b> untuk mendapatkan barang ini. Yuk transaksi lagi untuk kumpulin poinnya!</p>
                </div>
                <a href="index.php" class="block text-center w-full bg-gray-200 text-gray-700 py-4 rounded-xl font-bold hover:bg-gray-300 transition">Kembali ke Beranda</a>
            
            <?php else: ?>

                <!-- Form Jika Poin Cukup -->
                <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-xl mb-8">
                    <p class="text-green-700 font-bold"><i class="fa-solid fa-circle-check"></i> Yey! Poin kamu cukup untuk menukar hadiah ini.</p>
                </div>

                <form method="POST">
                    <div class="mb-6">
                        <label class="block font-bold mb-2 text-gray-700">Alamat Pengiriman Hadiah</label>
                        <textarea name="alamat" rows="3" class="w-full border border-gray-300 p-4 rounded-xl focus:ring-2 focus:ring-yellow-400 outline-none bg-gray-50 focus:bg-white transition" placeholder="Tuliskan alamat lengkap beserta patokan rumahmu agar kurir tidak nyasar..." required></textarea>
                    </div>
                    
                    <button type="submit" name="tukar_sekarang" class="w-full bg-gradient-to-r from-yellow-500 to-orange-500 text-white font-black text-xl py-4 rounded-xl shadow-lg hover:shadow-2xl transition-all transform hover:-translate-y-1">
                        Tukar Sekarang (Potong <?= number_format($harga_poin, 0, ',', '.') ?> Poin)
                    </button>
                </form>

            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>