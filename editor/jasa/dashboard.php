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

// mengambil id editor dan id kategori jasa
$id_editor = $_SESSION['id_editor'];
$id_kategori_jasa = (int) ($_GET['id_kategori_jasa'] ?? 0);

// memeriksa validitas id kategori jasa
if ($id_kategori_jasa <= 0) {
    die('Kategori jasa tidak valid.');
}

// membuat token csrf jika belum tersedia
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// memproses perubahan data kontak editor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrf_token = $_POST['csrf_token'] ?? '';

    // memeriksa validitas token keamanan
    if (!is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        die('Token keamanan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';

    // memproses penyimpanan nomor whatsapp
    if ($aksi === 'whatsapp') {

        $no_wa = trim($_POST['no_wa'] ?? '');

        if (!preg_match('/^\+?[0-9]{8,15}$/', $no_wa)) {
            header("Location: dashboard.php?id_kategori_jasa=$id_kategori_jasa");
            exit;
        }

        $stmt = $pdo->prepare("
            update editor
            set no_wa = ?
            where id_editor = ?
        ");

        $stmt->execute([$no_wa, $id_editor]);

    // memproses penyimpanan username instagram
    } elseif ($aksi === 'instagram') {

        $username_ig = ltrim(trim($_POST['username_ig'] ?? ''), '@');

        if (!preg_match('/^[A-Za-z0-9._]{1,30}$/', $username_ig)) {
            header("Location: dashboard.php?id_kategori_jasa=$id_kategori_jasa");
            exit;
        }

        $stmt = $pdo->prepare("
            update editor
            set username_ig = ?
            where id_editor = ?
        ");

        $stmt->execute([$username_ig, $id_editor]);
    }

    // mengarahkan kembali ke dashboard setelah penyimpanan
    header("Location: dashboard.php?id_kategori_jasa=$id_kategori_jasa");
    exit;
}

// mengambil nama kategori jasa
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

// mengambil nomor whatsapp dan username instagram editor
$stmt = $pdo->prepare("
    select no_wa, username_ig
    from editor
    where id_editor = ?
");

$stmt->execute([$id_editor]);
$editor = $stmt->fetch(PDO::FETCH_ASSOC);

// memeriksa keberadaan data editor
if (!$editor) {
    die('Data editor tidak ditemukan.');
}

// mengambil seluruh data jasa berdasarkan kategori dan editor
$stmt = $pdo->prepare("
    select
        id_jasa,
        id_kategori_jasa,
        id_editor,
        nama_jasa,
        deskripsi_jasa,
        harga_jasa,
        estimasi_pengerjaan,
        portofolio,
        tanggal_upload
    from jasa
    where id_kategori_jasa = ?
    and id_editor = ?
    order by id_jasa desc
");

$stmt->execute([
    $id_kategori_jasa,
    $id_editor
]);

$data_jasa = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <!-- pengaturan dasar halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Jasa</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="dashboard.css">

    <!-- mengatur posisi dan ukuran tombol tutup popup -->
    <style>
        .description-modal-content {
            position: relative;
        }

        .description-modal-close {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 36px;
            height: 36px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            line-height: 1;
            cursor: pointer;
        }
    </style>

</head>

<body>

    <!-- container utama halaman -->
    <div class="container">

        <!-- pembungkus panel pengelolaan dan daftar jasa -->
        <div class="dashboard-layout">

            <!-- panel pengelolaan bagian atas -->
            <aside class="action-header">

                <!-- informasi halaman dan kategori jasa -->
                <div class="page-header">

                    <h1>Kelola Jasa</h1>

                    <p>Kategori: <?= e($kategori['nama_kategori']) ?></p>

                </div>

                <!-- tombol untuk menambahkan jasa -->
                <a
                    href="tambah.php?id_kategori_jasa=<?= $id_kategori_jasa ?>"
                    class="add-btn"
                >
                    Tambah Jasa
                </a>

                <!-- form untuk menyimpan nomor whatsapp editor -->
                <form method="POST" class="whatsapp-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="aksi"
                        value="whatsapp"
                    >

                    <!-- kolom input nomor whatsapp -->
                    <div class="contact-input-wrapper">

                        <!-- ikon whatsapp -->
                        <span class="contact-icon whatsapp-icon" aria-hidden="true">

                            <svg viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12.04 2C6.53 2 2.05 6.48 2.05 11.99c0 1.76.46 3.48 1.34 5L2 22l5.15-1.35a9.96 9.96 0 0 0 4.89 1.28h.01c5.51 0 9.99-4.48 9.99-9.99A9.92 9.92 0 0 0 19.1 4.9 9.93 9.93 0 0 0 12.04 2zm0 18.23h-.01a8.27 8.27 0 0 1-4.21-1.15l-.3-.18-3.06.8.82-2.98-.2-.31a8.24 8.24 0 0 1-1.27-4.42c0-4.55 3.7-8.25 8.25-8.25 2.2 0 4.27.86 5.82 2.41a8.2 8.2 0 0 1 2.42 5.83c0 4.55-3.7 8.25-8.25 8.25zm4.53-6.18c-.25-.12-1.48-.73-1.71-.81-.23-.08-.4-.12-.56.12-.17.25-.65.81-.8.98-.15.17-.3.19-.55.06-.25-.12-1.05-.39-2-.1-.74-.68-1.24-1.52-1.38-1.77-.14-.25-.02-.38.1-.5.11-.1.25-.27.37-.41.12-.14.16-.25.25-.42.08-.16.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.08 0 1.23.89 2.42 1.01 2.59.12.17 1.75 2.67 4.24 3.74.59.25 1.05.4 1.41.51.59.19 1.12.16 1.54.1.47-.07 1.48-.61 1.69-1.2.21-.59.21-1.1.15-1.2-.06-.1-.23-.16-.48-.29z"/>
                            </svg>

                        </span>

                        <input
                            type="tel"
                            id="no_wa"
                            name="no_wa"
                            placeholder="No WA Editor"
                            value="<?= e($editor['no_wa'] ?? '') ?>"
                            pattern="\+?[0-9]{8,15}"
                            maxlength="16"
                            required
                        >

                    </div>

                    <button type="submit" class="whatsapp-btn">
                        Simpan
                    </button>

                </form>

                <!-- form untuk menyimpan username instagram editor -->
                <form method="POST" class="instagram-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="aksi"
                        value="instagram"
                    >

                    <!-- kolom input username instagram -->
                    <div class="contact-input-wrapper">

                        <!-- ikon instagram -->
                        <span class="contact-icon instagram-icon" aria-hidden="true">

                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="18" height="18" rx="5"/>
                                <circle cx="12" cy="12" r="4"/>
                                <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                            </svg>

                        </span>

                        <input
                            type="text"
                            id="username_ig"
                            name="username_ig"
                            placeholder="Instagram Editor"
                            value="<?= e($editor['username_ig'] ?? '') ?>"
                            maxlength="30"
                            required
                        >

                    </div>

                    <button type="submit" class="instagram-btn">
                        Simpan
                    </button>

                </form>

                <!-- tombol untuk melihat halaman customer -->
                <a
                    href="../../customer/jasa.php?id_kategori_jasa=<?= $id_kategori_jasa ?>"
                    class="customer-btn"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Cek Halaman Customer
                </a>

                <!-- tombol untuk keluar dari akun editor -->
                <a
                    href="../auth/proses_logout.php"
                    class="logout-btn"
                    onclick="return confirm('Apakah anda ingin logout?')"
                >
                    Logout
                </a>

            </aside>

            <!-- bagian utama daftar jasa -->
            <main class="portfolio-content">

                <!-- kolom pencarian jasa -->
                <div class="search-row">

                    <input
                        type="text"
                        id="search-input"
                        class="search-input"
                        placeholder="🔍 Cari jasa yang ingin dikelola"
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
                        id="no-results"
                        style="display: none;"
                    >

                        <h3>Jasa tidak ditemukan</h3>

                    </div>

                    <!-- daftar seluruh kartu jasa -->
                    <div class="service-list" id="service-list">

                        <?php foreach ($data_jasa as $jasa): ?>

                            <?php
                            // menyiapkan format tanggal untuk pencarian
                            $tanggal_upload = date(
                                'd-m-Y',
                                strtotime($jasa['tanggal_upload'])
                            );

                            $tanggal_iso = date(
                                'Y-m-d',
                                strtotime($jasa['tanggal_upload'])
                            );
                            ?>

                            <!-- kartu informasi detail jasa -->
                            <div
                                class="service-card"
                                data-nama="<?= e($jasa['nama_jasa']) ?>"
                                data-harga="<?= e($jasa['harga_jasa']) ?>"
                                data-estimasi="<?= e($jasa['estimasi_pengerjaan']) ?>"
                                data-tanggal="<?= e($tanggal_upload) ?>"
                                data-tanggal-iso="<?= e($tanggal_iso) ?>"
                            >

                                <!-- gambar portofolio jasa -->
                                <div class="portfolio-section">

                                    <?php if (!empty($jasa['portofolio'])): ?>

                                        <div class="portfolio-list">

                                            <img
                                                src="../../<?= e($jasa['portofolio']) ?>"
                                                alt="Portofolio <?= e($jasa['nama_jasa']) ?>"
                                                class="preview-image"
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

                                            <button
                                                type="button"
                                                class="read-more-btn"
                                                data-deskripsi="<?= e($jasa['deskripsi_jasa']) ?>"
                                                onclick="bukaDeskripsi(this)"
                                            >
                                                Lihat Deskripsi Jasa
                                            </button>

                                        </p>

                                    <?php endif; ?>

                                    <p>

                                        <strong>Harga Jasa:</strong><br>

                                        Rp <?= number_format((float) $jasa['harga_jasa'], 0, ',', '.') ?>

                                    </p>

                                    <p>

                                        <strong>Estimasi Pengerjaan:</strong><br>

                                        <?= e($jasa['estimasi_pengerjaan']) ?>

                                    </p>

                                    <p>

                                        <strong>Tanggal Upload:</strong><br>

                                        <?= e($tanggal_upload) ?>

                                    </p>

                                </div>

                                <!-- tombol untuk mengedit dan menghapus jasa -->
                                <div class="service-actions">

                                    <a
                                        href="edit.php?id=<?= (int) $jasa['id_jasa'] ?>&id_kategori_jasa=<?= $id_kategori_jasa ?>"
                                        class="edit-btn"
                                    >
                                        Edit
                                    </a>

                                    <!-- form untuk menghapus jasa -->
                                    <form
                                        action="proses_hapus.php"
                                        method="POST"
                                        onsubmit="return confirm('Apakah anda ingin menghapus jasa ini?')"
                                    >

                                        <input
                                            type="hidden"
                                            name="id_jasa"
                                            value="<?= (int) $jasa['id_jasa'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id_kategori_jasa"
                                            value="<?= $id_kategori_jasa ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>"
                                        >

                                        <button type="submit" class="delete-btn">
                                            Hapus
                                        </button>

                                    </form>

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

    <!-- lightbox untuk menampilkan gambar dalam ukuran besar -->
    <div class="lightbox" id="lightbox">

        <!-- pembungkus gambar dan tombol tutup -->
        <div class="lightbox-wrapper">

            <!-- tempat menampilkan gambar yang diperbesar -->
            <div class="lightbox-content">

                <img
                    src=""
                    alt=""
                    id="gambar-besar"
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

    <!-- fitur pencarian jasa, popup deskripsi, dan lightbox -->
    <script>

        // mengambil elemen yang digunakan untuk pencarian
        const searchInput = document.getElementById('search-input');
        const serviceCards = document.querySelectorAll('.service-card');
        const noResults = document.getElementById('no-results');
        const serviceList = document.getElementById('service-list');

        // menjalankan fitur pencarian jasa secara langsung
        if (searchInput && serviceList && noResults) {

            searchInput.addEventListener('input', function () {

                // mengambil kata kunci pencarian
                const kataKunci = this.value.toLowerCase().trim();

                // mengambil angka dari kata kunci pencarian
                const angkaKataKunci = kataKunci.replace(/\D/g, '');

                // menghitung jumlah jasa yang ditemukan
                let jumlahDitemukan = 0;

                // memeriksa informasi setiap jasa
                serviceCards.forEach(function (card) {

                    const namaJasa = card.dataset.nama.toLowerCase();
                    const hargaJasa = card.dataset.harga;
                    const estimasiJasa = card.dataset.estimasi.toLowerCase();
                    const tanggalJasa = card.dataset.tanggal;
                    const tanggalIso = card.dataset.tanggalIso;

                    // memeriksa kecocokan nama jasa
                    const cocokNama = namaJasa.includes(kataKunci);

                    // memeriksa kecocokan harga jasa
                    const cocokHarga = angkaKataKunci !== '' &&
                        hargaJasa.includes(angkaKataKunci);

                    // memeriksa kecocokan estimasi pengerjaan
                    const cocokEstimasi = estimasiJasa.includes(kataKunci);

                    // memeriksa kecocokan tanggal upload
                    const cocokTanggal =
                        tanggalJasa.includes(kataKunci) ||
                        tanggalIso.includes(kataKunci);

                    // menampilkan kartu jika salah satu informasi cocok
                    if (
                        kataKunci === '' ||
                        cocokNama ||
                        cocokHarga ||
                        cocokEstimasi ||
                        cocokTanggal
                    ) {

                        card.style.display = 'flex';
                        jumlahDitemukan++;

                    } else {

                        card.style.display = 'none';

                    }

                });

                // menampilkan pesan jika tidak ada jasa yang ditemukan
                if (jumlahDitemukan === 0) {

                    serviceList.style.visibility = 'hidden';
                    noResults.style.display = 'block';

                } else {

                    serviceList.style.visibility = 'visible';
                    noResults.style.display = 'none';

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

        // menutup popup deskripsi melalui tombol x
        function tutupDeskripsi() {

            descriptionModal.style.display = 'none';

            // mengaktifkan kembali halaman agar bisa bergulir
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

            // mengaktifkan kembali halaman agar bisa bergulir
            document.body.style.overflow = '';

        }

        // menutup popup menggunakan tombol escape
        document.addEventListener('keydown', function(event) {

            if (event.key === 'Escape') {

                if (lightbox.style.display === 'flex') {
                    tutupGambar();
                }

                if (descriptionModal.style.display === 'flex') {
                    tutupDeskripsi();
                }

            }

        });

    </script>

</body>

</html>