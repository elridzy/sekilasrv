<?php

// memulai session
session_start();

// memeriksa session editor
if (!isset($_SESSION['editor']) || !isset($_SESSION['id_editor'])) {
    header('Location: ../auth/login.php');
    exit;
}

// menghubungkan halaman dengan database
require_once '../../database/db_koneksi.php';

// memeriksa metode pengiriman data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Akses tidak diizinkan.');
}

// memvalidasi token csrf
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    exit('Permintaan tidak valid.');
}

// mengambil id editor dari session
$id_editor = $_SESSION['id_editor'];

// mengambil id jasa dan id kategori jasa dari form
$id_jasa = (int) ($_POST['id_jasa'] ?? 0);
$id_kategori_jasa = (int) ($_POST['id_kategori_jasa'] ?? 0);

// memeriksa validitas id jasa dan id kategori jasa
if ($id_jasa <= 0 || $id_kategori_jasa <= 0) {
    exit('Data tidak valid.');
}

// mengambil data jasa berdasarkan kepemilikan editor
$stmt = $pdo->prepare("
    select id_jasa, portofolio
    from jasa
    where id_jasa = ?
    and id_editor = ?
    and id_kategori_jasa = ?
");

$stmt->execute([
    $id_jasa,
    $id_editor,
    $id_kategori_jasa
]);

$jasa = $stmt->fetch(PDO::FETCH_ASSOC);

// memeriksa keberadaan data jasa
if (!$jasa) {
    exit('Data jasa tidak ditemukan.');
}

// mengambil path gambar sebelum data jasa dihapus
$gambar = $jasa['portofolio'];

try {

    // memulai transaksi database
    $pdo->beginTransaction();

    // menghapus data jasa berdasarkan kepemilikan editor
    $stmt = $pdo->prepare("
        delete from jasa
        where id_jasa = ?
        and id_editor = ?
        and id_kategori_jasa = ?
    ");

    $stmt->execute([
        $id_jasa,
        $id_editor,
        $id_kategori_jasa
    ]);

    // memastikan data jasa berhasil dihapus
    if ($stmt->rowCount() !== 1) {
        throw new Exception('Data jasa gagal dihapus.');
    }

    // menyimpan perubahan database
    $pdo->commit();

    // menghapus file gambar dari folder penyimpanan
    if (!empty($gambar)) {

        // menentukan lokasi folder gambar yang benar
        $folder_gambar = dirname(__DIR__, 2) . '/editor/portofolio/';

        // mengambil nama file dari path gambar
        $nama_file = basename(str_replace('\\', '/', $gambar));

        // memastikan gambar berasal dari folder portofolio
        if (
            str_starts_with($gambar, 'editor/portofolio/') &&
            $nama_file !== ''
        ) {
            $lokasi_file = $folder_gambar . $nama_file;

            // menghapus gambar jika file masih tersedia
            if (is_file($lokasi_file) && !unlink($lokasi_file)) {
                error_log('Gagal menghapus gambar: ' . $lokasi_file);
            }
        }
    }

    // mengarahkan kembali ke dashboard detail jasa
    header(
        'Location: dashboard.php?id_kategori_jasa=' . $id_kategori_jasa
    );

    exit;

} catch (Throwable $e) {

    // membatalkan transaksi jika terjadi kesalahan
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // mencatat kesalahan ke log server
    error_log($e->getMessage());

    // menampilkan pesan jika penghapusan data gagal
    die('Gagal menghapus data jasa.');
}

?>