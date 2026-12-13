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

// mengambil id editor, id jasa, dan id kategori jasa
$id_editor = $_SESSION['id_editor'];
$id_jasa = (int) ($_GET['id'] ?? 0);
$id_kategori_jasa = (int) ($_GET['id_kategori_jasa'] ?? 0);

// memeriksa validitas id jasa dan kategori
if ($id_jasa <= 0 || $id_kategori_jasa <= 0) {
    die('Data jasa tidak valid.');
}

// mengambil data jasa berdasarkan id jasa, editor, dan kategori
$stmt = $pdo->prepare("
    select *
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
    die('Data jasa tidak ditemukan.');
}

// membuat token csrf jika belum tersedia
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// menyiapkan path gambar jasa yang tersimpan
$gambar_awal = !empty($jasa['portofolio'])
    ? '../../' . $jasa['portofolio']
    : '';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <!-- pengaturan dasar halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Jasa</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="edit.css">
    <link rel="stylesheet" href="../../theme/theme.css">

</head>

<body>

    <!-- container utama halaman -->
    <div class="container">

        <!-- kartu form edit jasa -->
        <div class="form-card">

            <!-- header form edit jasa -->
            <div class="form-header">

                <h1>Edit Jasa</h1>

            </div>

            <!-- form untuk mengubah data jasa -->
            <form action="proses_edit.php" method="POST" enctype="multipart/form-data">

                <!-- menyimpan id jasa -->
                <input
                    type="hidden"
                    name="id_jasa"
                    value="<?= $id_jasa ?>"
                >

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

                <!-- bagian tombol untuk mengganti gambar jasa -->
                <div class="form-top-row">

                    <div class="form-group upload-group">

                        <label for="gambar" class="upload-btn">
                            Ganti Portofolio
                        </label>

                        <input
                            type="file"
                            id="gambar"
                            name="gambar"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            hidden
                        >

                    </div>

                </div>

                <!-- informasi format dan ukuran maksimal gambar -->
                <small class="upload-info">
                    Format JPG, JPEG, dan PNG. Maksimal 5 MB.
                </small>

                <!-- preview gambar jasa -->
                <div class="portfolio-list" id="preview-container">

                    <img
                        src="<?= e($gambar_awal) ?>"
                        alt="Portofolio <?= e($jasa['nama_jasa']) ?>"
                        class="preview-image"
                        id="preview-image"
                        style="<?= $gambar_awal ? '' : 'display: none;' ?>"
                    >

                    <p
                        id="gambar-kosong"
                        style="<?= $gambar_awal ? 'display: none;' : '' ?>"
                    >
                        Belum ada gambar portofolio.
                    </p>

                </div>

                <!-- input untuk mengubah nama jasa -->
                <div class="form-group">

                    <input
                        type="text"
                        id="nama_jasa"
                        name="nama_jasa"
                        maxlength="100"
                        value="<?= e($jasa['nama_jasa']) ?>"
                        placeholder="Nama Jasa"
                        required
                    >

                </div>

                <!-- baris input harga dan estimasi pengerjaan -->
                <div class="form-row">

                    <!-- input untuk mengubah harga jasa -->
                    <div class="form-group">

                        <input
                            type="number"
                            id="harga"
                            name="harga"
                            min="1"
                            max="2147483647"
                            step="1"
                            value="<?= e($jasa['harga_jasa']) ?>"
                            placeholder="Harga Jasa"
                            required
                        >

                    </div>

                    <!-- input untuk mengubah estimasi pengerjaan -->
                    <div class="form-group">

                        <input
                            type="text"
                            id="estimasi_pengerjaan"
                            name="estimasi_pengerjaan"
                            maxlength="30"
                            value="<?= e($jasa['estimasi_pengerjaan']) ?>"
                            placeholder="Estimasi Pengerjaan"
                            required
                        >

                    </div>

                </div>

                <!-- input untuk mengubah deskripsi jasa -->
                <div class="form-group">

                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="5"
                        placeholder="Deskripsi Jasa"
                    ><?= e($jasa['deskripsi_jasa']) ?></textarea>

                </div>

                <!-- tombol untuk menyimpan perubahan data jasa -->
                <div class="form-actions">

                    <button type="submit" class="submit-btn">
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- lightbox untuk menampilkan gambar dalam ukuran besar -->
    <div class="lightbox" id="lightbox">

        <!-- pembungkus gambar dan tombol tutup -->
        <div class="lightbox-wrapper">

            <!-- tempat menampilkan gambar yang diperbesar -->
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

    <!-- fitur preview gambar dan lightbox -->
    <script>

        // mengambil elemen yang digunakan untuk preview gambar
        const inputGambar = document.getElementById('gambar');
        const previewImage = document.getElementById('preview-image');
        const gambarKosong = document.getElementById('gambar-kosong');

        // mengambil elemen lightbox dan gambar yang diperbesar
        const lightbox = document.getElementById('lightbox');
        const gambarPenuh = document.getElementById('gambar-penuh');

        // mengambil path gambar awal dari php
        const gambarAwal = <?= json_encode($gambar_awal) ?>;

        let urlGambar = null;

        // menampilkan preview ketika gambar diganti
        inputGambar.addEventListener('change', function() {

            const file = this.files[0];

            // menghapus url gambar sementara sebelumnya
            if (urlGambar) {
                URL.revokeObjectURL(urlGambar);
                urlGambar = null;
            }

            // mengembalikan gambar awal jika tidak ada file dipilih
            if (!file) {

                previewImage.src = gambarAwal;
                previewImage.style.display = gambarAwal ? 'block' : 'none';

                gambarKosong.style.display = gambarAwal ? 'none' : 'block';

                return;
            }

            // membuat url sementara untuk menampilkan gambar baru
            urlGambar = URL.createObjectURL(file);

            previewImage.src = urlGambar;
            previewImage.style.display = 'block';

            gambarKosong.style.display = 'none';

        });

        // membuka lightbox ketika gambar diklik
        previewImage.addEventListener('click', function() {

            if (this.src) {
                bukaGambar(this.src);
            }

        });

        // menampilkan gambar dalam ukuran besar
        function bukaGambar(src) {

            gambarPenuh.src = src;
            lightbox.style.display = 'flex';

            // mencegah halaman bergulir
            document.body.style.overflow = 'hidden';

        }

        // menutup lightbox melalui tombol x
        function tutupGambar() {

            lightbox.style.display = 'none';
            gambarPenuh.removeAttribute('src');

            // mengaktifkan kembali halaman agar bisa bergulir
            document.body.style.overflow = '';

        }

        // menutup lightbox menggunakan tombol escape
        document.addEventListener('keydown', function(event) {

            if (event.key === 'Escape' && lightbox.style.display === 'flex') {
                tutupGambar();
            }

        });

        // membersihkan url gambar sementara sebelum meninggalkan halaman
        window.addEventListener('beforeunload', function() {

            if (urlGambar) {
                URL.revokeObjectURL(urlGambar);
            }

        });

    </script>

    <!-- menghubungkan javascript tema -->
    <script src="../../theme/theme.js"></script>

</body>

</html>