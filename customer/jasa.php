<?php

// menghubungkan database
require_once '../database/db_koneksi.php';

// fungsi untuk mengamankan output
function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

// mengambil id kategori dari url
$id_kategori_jasa = filter_input(
    INPUT_GET,
    'id_kategori_jasa',
    FILTER_VALIDATE_INT
);

// memvalidasi id kategori
if (!$id_kategori_jasa || $id_kategori_jasa <= 0) {
    die('Kategori jasa tidak valid.');
}

// mengambil data kategori
$stmt = $pdo->prepare("
    select id_kategori_jasa, nama_kategori
    from kategori_jasa
    where id_kategori_jasa = ?
");

$stmt->execute([$id_kategori_jasa]);
$kategori = $stmt->fetch(PDO::FETCH_ASSOC);

// memeriksa keberadaan kategori
if (!$kategori) {
    die('Kategori jasa tidak ditemukan.');
}

// menambah jumlah kunjungan kategori
$stmt = $pdo->prepare("
    select tambah_kunjungan(?)
");

$stmt->execute([$id_kategori_jasa]);

// mengambil nomor whatsapp dan username instagram editor
$stmt = $pdo->query("
    select no_wa, username_ig
    from editor
    order by id_editor desc
    limit 1
");

$editor = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

// mengubah nomor whatsapp ke format link
$nomor_wa_link = preg_replace('/\D+/', '', $editor['no_wa'] ?? '');

if (str_starts_with($nomor_wa_link, '0')) {
    $nomor_wa_link = '62' . substr($nomor_wa_link, 1);
} elseif (str_starts_with($nomor_wa_link, '8')) {
    $nomor_wa_link = '62' . $nomor_wa_link;
}

// menyiapkan username instagram untuk link
$username_ig = ltrim(trim($editor['username_ig'] ?? ''), '@');

// mengambil data jasa berdasarkan kategori melalui view
$stmt = $pdo->prepare("
    select
        id_jasa,
        nama_jasa,
        deskripsi_jasa,
        harga_jasa,
        estimasi_pengerjaan,
        portofolio
    from view_informasi_jasa
    where id_kategori_jasa = ?
    order by id_jasa desc
");

$stmt->execute([$id_kategori_jasa]);
$data_jasa = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <!-- pengaturan halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Katalog Jasa</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="jasa.css">
    <link rel="stylesheet" href="../theme/theme.css">

</head>

<body>

    <!-- container utama -->
    <div class="container">

        <!-- layout halaman detail jasa -->
        <div class="dashboard-layout">

            <!-- panel informasi halaman -->
            <aside class="action-header">

                <!-- informasi judul dan kategori jasa -->
                <div class="page-header">

                    <h1>Katalog Jasa</h1>

                    <p>
                        Kategori: <?= e($kategori['nama_kategori']) ?>
                    </p>

                </div>

                <!-- kelompok tombol di sebelah kanan -->
                <div class="action-buttons">

                    <!-- tombol kembali ke kategori jasa -->
                    <a href="kategori_jasa.php" class="back-btn">
                        Kategori Jasa
                    </a>

                    <?php if (!empty($nomor_wa_link)): ?>

                        <!-- tombol whatsapp editor -->
                        <a
                            href="https://wa.me/<?= e($nomor_wa_link) ?>"
                            class="whatsapp-btn"
                            target="_blank"
                            rel="noopener noreferrer"
                        >

                            <!-- logo whatsapp -->
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                width="18"
                                height="18"
                                fill="currentColor"
                                aria-hidden="true"
                            >
                                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.46 1.33 4.96L2 22l5.27-1.38a9.9 9.9 0 0 0 4.77 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.85 9.85 0 0 0 12.04 2zm0 18.15a8.2 8.2 0 0 1-4.18-1.14l-.3-.18-3.13.82.84-3.05-.2-.31a8.2 8.2 0 0 1-1.26-4.38c0-4.54 3.69-8.23 8.24-8.23 2.2 0 4.27.86 5.82 2.41a8.18 8.18 0 0 1 2.41 5.83c0 4.54-3.7 8.23-8.24 8.23zm4.52-6.17c-.25-.13-1.48-.73-1.71-.81-.23-.08-.4-.13-.57.13-.17.25-.65.81-.8.98-.15.17-.3.19-.55.06-.25-.13-1.05-.39-2-.1-.74-.66-1.23-1.48-1.38-1.73-.15-.25-.02-.39.11-.52.11-.11.25-.3.38-.44.13-.15.17-.25.25-.42.08-.17.04-.31-.02-.44-.06-.13-.57-1.37-.78-1.88-.2-.49-.41-.42-.57-.43h-.49c-.17 0-.44.06-.67.31-.23.25-.88.86-.88 2.1s.9 2.44 1.03 2.61c.13.17 1.77 2.71 4.3 3.8.6.26 1.07.42 1.44.54.6.19 1.15.16 1.58.1.48-.07 1.48-.61 1.69-1.2.21-.59.21-1.09.15-1.2-.06-.11-.23-.17-.48-.3z"/>
                            </svg>

                            <span>WhatsApp Editor</span>

                        </a>

                    <?php endif; ?>

                    <?php if (!empty($username_ig)): ?>

                        <!-- tombol instagram editor -->
                        <a
                            href="https://www.instagram.com/<?= e(rawurlencode($username_ig)) ?>/"
                            class="instagram-btn"
                            target="_blank"
                            rel="noopener noreferrer"
                        >

                            <!-- logo instagram -->
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                width="18"
                                height="18"
                                fill="currentColor"
                                aria-hidden="true"
                            >
                                <path d="M7.8 2h8.4A5.8 5.8 0 0 1 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8A5.8 5.8 0 0 1 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2zm0 2A3.8 3.8 0 0 0 4 7.8v8.4A3.8 3.8 0 0 0 7.8 20h8.4a3.8 3.8 0 0 0 3.8-3.8V7.8A3.8 3.8 0 0 0 16.2 4H7.8zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6zm5.25-3.5a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5z"/>
                            </svg>

                            <span>Instagram Editor</span>

                        </a>

                    <?php endif; ?>

                </div>

            </aside>

            <!-- bagian utama daftar jasa -->
            <main class="portfolio-content">

                <!-- kolom pencarian jasa -->
                <div class="search-row">

                    <input
                        type="text"
                        id="search-input"
                        class="search-input"
                        placeholder="🔍 Cari jasa"
                        autocomplete="off"
                    >

                </div>

                <?php if (empty($data_jasa)): ?>

                    <!-- pesan jika belum ada jasa -->
                    <div class="empty-message" id="empty-message">

                        <h3>Jasa belum tersedia</h3>

                    </div>

                <?php else: ?>

                    <!-- pesan jika jasa tidak ditemukan -->
                    <div
                        class="empty-message"
                        id="search-empty"
                        style="display: none;"
                    >

                        <h3>Jasa tidak ditemukan</h3>

                    </div>

                    <!-- daftar seluruh kartu jasa -->
                    <div class="service-list" id="service-list">

                        <?php foreach ($data_jasa as $jasa): ?>

                            <?php
                            // menyiapkan harga untuk pencarian
                            $harga_asli = (string) $jasa['harga_jasa'];

                            $harga_format = number_format(
                                (float) $jasa['harga_jasa'],
                                0,
                                ',',
                                '.'
                            );
                            ?>

                            <!-- kartu informasi detail jasa -->
                            <div
                                class="service-card"
                                data-nama="<?= e($jasa['nama_jasa']) ?>"
                                data-harga="<?= e($harga_asli . ' ' . $harga_format . ' rp ' . 'rp ' . $harga_format) ?>"
                                data-estimasi="<?= e($jasa['estimasi_pengerjaan']) ?>"
                            >

                                <!-- gambar portofolio jasa -->
                                <div class="portfolio-section">

                                    <?php if (!empty($jasa['portofolio'])): ?>

                                        <div class="portfolio-list">

                                            <img
                                                src="../<?= e($jasa['portofolio']) ?>"
                                                alt="Portofolio <?= e($jasa['nama_jasa']) ?>"
                                                onclick="bukaGambar(this.src)"
                                            >

                                        </div>

                                    <?php else: ?>

                                        <p>Belum ada gambar portofolio.</p>

                                    <?php endif; ?>

                                </div>

                                <!-- menampilkan nama jasa -->
                                <div class="service-header">

                                    <h3><?= e($jasa['nama_jasa']) ?></h3>

                                </div>

                                <!-- menampilkan informasi detail jasa -->
                                <div class="service-info">

                                    <?php if (!empty(trim($jasa['deskripsi_jasa'] ?? ''))): ?>

                                        <p>

                                            <!-- tombol untuk membuka deskripsi jasa -->
                                            <button
                                                type="button"
                                                class="read-more-btn"
                                                data-deskripsi="<?= e($jasa['deskripsi_jasa']) ?>"
                                                onclick="bukaDeskripsi(this)"
                                            >
                                                Deskripsi Jasa
                                            </button>

                                        </p>

                                    <?php endif; ?>

                                    <!-- menampilkan harga jasa -->
                                    <p>

                                        <strong>Harga Jasa:</strong><br>

                                        Rp <?= $harga_format ?>

                                    </p>

                                    <!-- menampilkan estimasi pengerjaan -->
                                    <p>

                                        <strong>Estimasi Pengerjaan:</strong><br>

                                        <?= e($jasa['estimasi_pengerjaan']) ?>

                                    </p>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </main>

        </div>

    </div>

    <!-- popup untuk menampilkan deskripsi jasa secara lengkap -->
    <div class="description-modal" id="description-modal">

        <!-- kotak isi deskripsi -->
        <div class="description-modal-content">

            <!-- tombol untuk menutup popup deskripsi -->
            <button
                type="button"
                class="description-modal-close"
                onclick="tutupDeskripsi()"
                aria-label="Tutup deskripsi"
            >
                &times;
            </button>

            <!-- judul popup deskripsi -->
            <h2 class="description-modal-title">
                Deskripsi Jasa
            </h2>

            <!-- tempat menampilkan deskripsi lengkap -->
            <div
                class="description-modal-body"
                id="deskripsi-lengkap"
            ></div>

        </div>

    </div>

    <!-- lightbox untuk memperbesar gambar -->
    <div class="lightbox" id="lightbox">

        <!-- pembungkus gambar dan tombol tutup -->
        <div class="lightbox-wrapper">

            <!-- gambar preview -->
            <div class="lightbox-content">

                <img
                    src=""
                    alt="Preview gambar portofolio"
                    id="gambar-besar"
                >

            </div>

            <!-- tombol untuk menutup gambar -->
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

    <!-- fitur pencarian jasa, popup deskripsi, dan lightbox -->
    <script>

        // mengambil elemen yang digunakan untuk pencarian
        const searchInput = document.getElementById('search-input');
        const serviceCards = document.querySelectorAll('.service-card');
        const searchEmpty = document.getElementById('search-empty');
        const serviceList = document.getElementById('service-list');

        // menjalankan fitur pencarian jasa
        if (searchInput && serviceList && searchEmpty) {

            searchInput.addEventListener('input', function () {

                // mengambil kata kunci pencarian
                const kataKunci = this.value.toLowerCase().trim();

                // menghitung jumlah jasa yang ditemukan
                let jumlahDitemukan = 0;

                // memeriksa informasi setiap jasa
                serviceCards.forEach(function (card) {

                    const namaJasa = (card.dataset.nama || '').toLowerCase();
                    const hargaJasa = (card.dataset.harga || '').toLowerCase();
                    const estimasi = (card.dataset.estimasi || '').toLowerCase();

                    // memeriksa kecocokan nama, harga, dan estimasi
                    const cocok =
                        namaJasa.includes(kataKunci) ||
                        hargaJasa.includes(kataKunci) ||
                        estimasi.includes(kataKunci);

                    if (cocok) {

                        // menampilkan kartu jasa yang sesuai
                        card.style.display = 'flex';

                        jumlahDitemukan++;

                    } else {

                        // menyembunyikan kartu jasa yang tidak sesuai
                        card.style.display = 'none';

                    }

                });

                // menampilkan pesan jika jasa tidak ditemukan
                if (jumlahDitemukan === 0) {

                    serviceList.style.visibility = 'hidden';
                    searchEmpty.style.display = 'block';

                } else {

                    serviceList.style.visibility = 'visible';
                    searchEmpty.style.display = 'none';

                }

            });

        }

        // mengambil elemen popup deskripsi
        const descriptionModal = document.getElementById('description-modal');
        const deskripsiLengkap = document.getElementById('deskripsi-lengkap');

        // menampilkan popup deskripsi jasa
        function bukaDeskripsi(tombol) {

            // mengambil isi deskripsi dari tombol
            const deskripsi = tombol.dataset.deskripsi;

            // menampilkan deskripsi lengkap
            deskripsiLengkap.textContent = deskripsi;

            // menampilkan popup deskripsi
            descriptionModal.style.display = 'flex';

            // mencegah halaman bergulir
            document.body.style.overflow = 'hidden';

        }

        // menutup popup deskripsi
        function tutupDeskripsi() {

            descriptionModal.style.display = 'none';

            // mengaktifkan kembali halaman
            document.body.style.overflow = '';

            // mengosongkan isi deskripsi popup
            deskripsiLengkap.textContent = '';

        }

        // mengambil elemen lightbox dan gambar
        const lightbox = document.getElementById('lightbox');
        const gambarBesar = document.getElementById('gambar-besar');

        // menampilkan gambar dalam ukuran besar
        function bukaGambar(sumber) {

            gambarBesar.src = sumber;
            lightbox.style.display = 'flex';

            // mencegah halaman bergulir
            document.body.style.overflow = 'hidden';

        }

        // menutup tampilan gambar yang diperbesar
        function tutupGambar() {

            lightbox.style.display = 'none';
            gambarBesar.removeAttribute('src');

            // mengaktifkan kembali halaman
            document.body.style.overflow = '';

        }

        // menutup popup atau lightbox menggunakan tombol escape
        document.addEventListener('keydown', function (event) {

            if (event.key === 'Escape') {

                // memeriksa apakah popup deskripsi sedang terbuka
                if (descriptionModal.style.display === 'flex') {

                    tutupDeskripsi();

                }

                // memeriksa apakah lightbox sedang terbuka
                else if (lightbox.style.display === 'flex') {

                    tutupGambar();

                }

            }

        });

    </script>

    <!-- menerapkan tema yang tersimpan -->
    <script src="../theme/theme.js"></script>

</body>

</html>