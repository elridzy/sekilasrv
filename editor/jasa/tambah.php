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

// mengamankan data sebelum ditampilkan
function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

// mengambil id kategori jasa dari url
$id_kategori_jasa = (int) ($_GET['id_kategori_jasa'] ?? 0);

// memeriksa validitas id kategori jasa
if ($id_kategori_jasa <= 0) {
    die('Kategori jasa tidak valid.');
}

// mengambil nama kategori jasa dari database
$stmt = $pdo->prepare("
    select nama_kategori
    from kategori_jasa
    where id_kategori_jasa = ?
");

$stmt->execute([$id_kategori_jasa]);
$kategori = $stmt->fetch(PDO::FETCH_ASSOC);

// memeriksa keberadaan kategori jasa
if (!$kategori) {
    die('Kategori jasa tidak ditemukan.');
}

// membuat token csrf jika belum tersedia
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// mengambil data input sebelumnya jika proses tambah gagal
$old = $_SESSION['old_jasa'] ?? [];

// membersihkan data sementara dari session
unset($_SESSION['error_jasa'], $_SESSION['old_jasa']);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <!-- mengatur karakter dan tampilan halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Jasa</title>

    <!-- menghubungkan halaman dengan file css -->
    <link rel="stylesheet" href="tambah.css">
    <link rel="stylesheet" href="../../theme/theme.css">

</head>

<body>

    <!-- container utama halaman -->
    <div class="container">

        <!-- kartu form tambah jasa -->
        <div class="form-card">

            <!-- bagian judul form -->
            <div class="form-header">

                <h1>Tambah Jasa</h1>

            </div>

            <!-- form untuk menambahkan data jasa -->
            <form action="proses_tambah.php" method="POST" enctype="multipart/form-data">

                <!-- menyimpan id kategori jasa -->
                <input
                    type="hidden"
                    name="id_kategori_jasa"
                    value="<?= $id_kategori_jasa ?>"
                >

                <!-- menyimpan token csrf -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <!-- bagian tombol upload gambar -->
                <div class="form-top-row">

                    <div class="form-group upload-group">

                        <label for="gambar" class="upload-btn">
                            Upload Portofolio
                        </label>

                        <input
                            type="file"
                            id="gambar"
                            name="gambar"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            required
                            hidden
                        >

                    </div>

                </div>

                <!-- menampilkan informasi format dan ukuran gambar -->
                <small class="upload-info">
                    Format JPG, JPEG, dan PNG. Maksimal 5 MB.
                </small>

                <!-- menampilkan preview gambar yang dipilih -->
                <div class="portfolio-list" id="preview-container" style="display: none;">

                    <img
                        src=""
                        alt="Preview Portofolio"
                        id="preview-image"
                        class="preview-image"
                    >

                </div>

                <!-- input nama jasa -->
                <div class="form-group">

                    <input
                        type="text"
                        id="nama_jasa"
                        name="nama_jasa"
                        maxlength="100"
                        value="<?= e($old['nama_jasa'] ?? '') ?>"
                        placeholder="Nama Jasa"
                        required
                    >

                </div>

                <!-- input harga dan estimasi pengerjaan -->
                <div class="form-row">

                    <!-- input harga jasa -->
                    <div class="form-group form-row-group">

                        <input
                            type="number"
                            id="harga"
                            name="harga"
                            min="0"
                            max="2147483647"
                            step="1"
                            value="<?= e($old['harga'] ?? '') ?>"
                            placeholder="Harga Jasa"
                            required
                        >

                    </div>

                    <!-- input estimasi pengerjaan -->
                    <div class="form-group form-row-group">

                        <input
                            type="text"
                            id="estimasi_pengerjaan"
                            name="estimasi_pengerjaan"
                            maxlength="30"
                            value="<?= e($old['estimasi_pengerjaan'] ?? '') ?>"
                            placeholder="Estimasi Pengerjaan"
                            required
                        >

                    </div>

                </div>

                <!-- input deskripsi jasa -->
                <div class="form-group">

                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="5"
                        placeholder="Deskripsi Jasa"
                    ><?= e($old['deskripsi'] ?? '') ?></textarea>

                </div>

                <!-- bagian tombol simpan jasa -->
                <div class="form-actions">

                    <button type="submit" class="submit-btn">
                        Simpan Jasa
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- tampilan lightbox untuk memperbesar gambar -->
    <div class="lightbox" id="lightbox">

        <!-- pembungkus gambar dan tombol x -->
        <div class="lightbox-wrapper">

            <!-- bagian gambar dalam lightbox -->
            <div class="lightbox-content">

                <img
                    id="gambar-penuh"
                    src=""
                    alt="Gambar Portofolio"
                >

            </div>

            <!-- tombol untuk menutup lightbox -->
            <button
                type="button"
                class="lightbox-close"
                onclick="tutupGambar()"
                aria-label="Tutup preview gambar"
            >
                &times;
            </button>

        </div>

    </div>

    <!-- mengatur preview gambar dan tampilan lightbox -->
    <script>

        // mengambil elemen yang diperlukan dari halaman
        const inputGambar = document.getElementById('gambar');
        const previewContainer = document.getElementById('preview-container');
        const previewImage = document.getElementById('preview-image');
        const lightbox = document.getElementById('lightbox');
        const gambarPenuh = document.getElementById('gambar-penuh');

        let urlGambar = null;

        // menampilkan preview ketika gambar dipilih
        inputGambar.addEventListener('change', function() {

            const file = this.files[0];

            // menghapus url gambar sementara sebelumnya
            if (urlGambar) {
                URL.revokeObjectURL(urlGambar);
                urlGambar = null;
            }

            // menyembunyikan preview jika tidak ada gambar
            if (!file) {
                previewContainer.style.display = 'none';
                previewImage.src = '';
                return;
            }

            // membuat url sementara untuk gambar
            urlGambar = URL.createObjectURL(file);

            previewImage.src = urlGambar;
            previewContainer.style.display = 'flex';

        });

        // membuka lightbox ketika gambar preview diklik
        previewImage.addEventListener('click', function() {
            bukaGambar(this.src);
        });

        // menampilkan gambar dalam ukuran besar
        function bukaGambar(src) {

            gambarPenuh.src = src;
            lightbox.style.display = 'flex';

            // mencegah halaman bergulir selama lightbox terbuka
            document.body.style.overflow = 'hidden';

        }

        // menutup lightbox melalui tombol x
        function tutupGambar() {

            lightbox.style.display = 'none';
            gambarPenuh.removeAttribute('src');

            // mengembalikan fungsi gulir halaman
            document.body.style.overflow = '';

        }

        // menutup lightbox menggunakan tombol escape
        document.addEventListener('keydown', function(event) {

            if (event.key === 'Escape' && lightbox.style.display === 'flex') {
                tutupGambar();
            }

        });

        // membersihkan url gambar sementara sebelum halaman ditutup
        window.addEventListener('beforeunload', function() {

            if (urlGambar) {
                URL.revokeObjectURL(urlGambar);
            }

        });

    </script>

    <!-- menerapkan tema halaman -->
    <script src="../../theme/theme.js"></script>

</body>

</html>