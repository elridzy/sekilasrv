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

// mengarahkan kembali ke halaman tambah jika terjadi kesalahan
function kembaliDenganError($id_kategori_jasa, $old = [])
{
    $_SESSION['old_jasa'] = $old;

    header('Location: tambah.php?id_kategori_jasa=' . $id_kategori_jasa);
    exit;
}

// memeriksa metode pengiriman data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Akses tidak diizinkan.');
}

// mengambil id editor dan id kategori jasa dari session dan form
$id_editor = $_SESSION['id_editor'];
$id_kategori_jasa = (int) ($_POST['id_kategori_jasa'] ?? 0);

// mengambil data nama, deskripsi, harga, dan estimasi pengerjaan
$nama_jasa = trim($_POST['nama_jasa'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');

$harga_input = $_POST['harga'] ?? '';
$harga = is_string($harga_input) ? trim($harga_input) : '';

$estimasi_input = $_POST['estimasi_pengerjaan'] ?? '';
$estimasi = is_string($estimasi_input) ? trim($estimasi_input) : '';

// menyimpan input agar dapat ditampilkan kembali jika terjadi kesalahan
$old = [
    'nama_jasa' => $nama_jasa,
    'deskripsi' => $deskripsi,
    'harga' => $harga,
    'estimasi_pengerjaan' => $estimasi
];

// memvalidasi token csrf
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// memeriksa kelengkapan dan panjang nama jasa
if (
    $id_kategori_jasa <= 0 ||
    $nama_jasa === '' ||
    mb_strlen($nama_jasa) > 100
) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// memeriksa format harga agar tidak bernilai negatif
if (preg_match('/^-\d+$/D', $harga)) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// memeriksa format harga agar hanya berisi angka
if (!preg_match('/^\d+$/D', $harga)) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// memeriksa batas maksimum harga yang diperbolehkan
$harga_normal = ltrim($harga, '0');

if ($harga_normal === '') {
    $harga_normal = '0';
}

if (
    strlen($harga_normal) > 10 ||
    (
        strlen($harga_normal) === 10 &&
        strcmp($harga_normal, '2147483647') > 0
    )
) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// mengubah harga menjadi tipe integer
$harga_db = (int) $harga_normal;

// memeriksa kelengkapan dan panjang estimasi pengerjaan
if (
    $estimasi === '' ||
    mb_strlen($estimasi) > 30
) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// menyimpan estimasi pengerjaan sebagai teks
$estimasi_db = $estimasi;

// memeriksa keberadaan kategori jasa di database
$stmt = $pdo->prepare("
    select id_kategori_jasa
    from kategori_jasa
    where id_kategori_jasa = ?
");

$stmt->execute([$id_kategori_jasa]);

if (!$stmt->fetch()) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// memeriksa keberadaan input file gambar
if (!isset($_FILES['gambar'])) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// memeriksa batas ukuran upload dari konfigurasi server
if (
    $_FILES['gambar']['error'] === UPLOAD_ERR_INI_SIZE ||
    $_FILES['gambar']['error'] === UPLOAD_ERR_FORM_SIZE
) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// memeriksa apakah gambar sudah dipilih
if ($_FILES['gambar']['error'] === UPLOAD_ERR_NO_FILE) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// memeriksa status upload gambar
if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// membatasi ukuran gambar maksimal 5 mb
if ($_FILES['gambar']['size'] > 5 * 1024 * 1024) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// menentukan lokasi folder upload dan path penyimpanan database
$folder_upload = __DIR__ . '/../portofolio/';
$folder_database = 'editor/portofolio/';

// membuat folder upload jika belum tersedia
if (!is_dir($folder_upload)) {
    if (!mkdir($folder_upload, 0755, true) && !is_dir($folder_upload)) {
        kembaliDenganError($id_kategori_jasa, $old);
    }
}

// mengambil lokasi file sementara
$tmp_file = $_FILES['gambar']['tmp_name'];

// memastikan file berasal dari proses upload
if (!is_uploaded_file($tmp_file)) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// memeriksa ekstensi file gambar
$ekstensi_asli = strtolower(
    pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION)
);

if (!in_array($ekstensi_asli, ['jpg', 'jpeg', 'png'], true)) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// memeriksa tipe mime gambar
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($tmp_file);

// menentukan format gambar yang diperbolehkan
$format = [
    'image/jpeg' => ['jpg', 'jpeg'],
    'image/png' => ['png']
];

// memastikan ekstensi file sesuai dengan tipe mime
if (
    !isset($format[$mime]) ||
    !in_array($ekstensi_asli, $format[$mime], true)
) {
    kembaliDenganError($id_kategori_jasa, $old);
}

// membuat nama file gambar secara acak
$ekstensi = $ekstensi_asli;
$nama_baru = bin2hex(random_bytes(16)) . '.' . $ekstensi;

// menentukan lokasi penyimpanan gambar
$tujuan = $folder_upload . $nama_baru;
$path_database = $folder_database . $nama_baru;

// memproses penyimpanan data jasa ke database
try {

    // memulai transaksi database
    $pdo->beginTransaction();

    // memindahkan gambar ke folder upload
    if (!move_uploaded_file($tmp_file, $tujuan)) {
        throw new Exception('Gagal menyimpan gambar portofolio.');
    }

    // memasukkan data jasa baru ke database
    $stmt = $pdo->prepare("
        insert into jasa (
            id_kategori_jasa,
            id_editor,
            nama_jasa,
            deskripsi_jasa,
            harga_jasa,
            estimasi_pengerjaan,
            portofolio
        )
        values (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $id_kategori_jasa,
        $id_editor,
        $nama_jasa,
        $deskripsi,
        $harga_db,
        $estimasi_db,
        $path_database
    ]);

    // menyimpan perubahan database
    $pdo->commit();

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

    // menghapus file gambar jika penyimpanan data gagal
    if (isset($tujuan) && is_file($tujuan)) {
        unlink($tujuan);
    }

    // mencatat kesalahan ke log server
    error_log($e->getMessage());

    // mengarahkan kembali ke halaman tambah
    kembaliDenganError($id_kategori_jasa, $old);
}

?>