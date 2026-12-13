<?php

// memulai session editor
session_start();

// memeriksa status login editor
if (!isset($_SESSION['editor']) || !isset($_SESSION['id_editor'])) {
    header('Location: ../auth/login.php');
    exit;
}

// menghubungkan database
require_once '../../database/db_koneksi.php';

// membuat token csrf
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// memproses reset kunjungan kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_kunjungan'])) {

    // mengambil data reset
    $idReset = filter_input(INPUT_POST, 'id_kategori_jasa', FILTER_VALIDATE_INT);
    $token = $_POST['csrf_token'] ?? '';

    // memeriksa token dan id kategori
    if (
        !hash_equals($_SESSION['csrf_token'], $token) ||
        !$idReset ||
        $idReset < 1
    ) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    // mereset jumlah kunjungan kategori yang dipilih
    $queryReset = $pdo->prepare("
        update statistik_kategori_jasa
        set jumlah_kunjungan = 0
        where id_kategori_jasa = :id
    ");

    $queryReset->execute([
        'id' => $idReset
    ]);

    // kembali ke halaman daftar kategori
    header('Location: dashboard.php');
    exit;
}

// mengambil id kategori dari url
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// menentukan mode halaman
$modeEdit = false;
$kategoriEdit = null;

// memeriksa apakah halaman sedang dalam mode edit
if ($id !== null) {

    if (!$id || $id < 1) {
        header('Location: dashboard.php');
        exit;
    }

    // mengambil data kategori yang akan diedit
    $queryEdit = $pdo->prepare("
        select id_kategori_jasa, nama_kategori
        from kategori_jasa
        where id_kategori_jasa = :id
    ");

    $queryEdit->execute([
        'id' => $id
    ]);

    $kategoriEdit = $queryEdit->fetch(PDO::FETCH_ASSOC);

    // mengarahkan kembali jika kategori tidak ditemukan
    if (!$kategoriEdit) {
        header('Location: dashboard.php');
        exit;
    }

    $modeEdit = true;
}

// mengambil seluruh daftar kategori beserta jumlah kunjungan
$query = $pdo->query("
    select
        kj.id_kategori_jasa,
        kj.nama_kategori,
        coalesce(skj.jumlah_kunjungan, 0) as jumlah_kunjungan
    from kategori_jasa kj
    left join statistik_kategori_jasa skj
        on kj.id_kategori_jasa = skj.id_kategori_jasa
    order by kj.id_kategori_jasa asc
");

$daftarKategori = $query->fetchAll(PDO::FETCH_ASSOC);

// mengamankan output html
function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <!-- pengaturan dasar halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Kategori Jasa</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="../../theme/theme.css">

</head>

<body>

    <!-- container utama halaman -->
    <div class="page-container">

        <!-- satu kartu utama pengelolaan kategori jasa -->
        <div class="content-container" id="contentContainer">

            <!-- sidebar pengelolaan kategori jasa -->
            <aside class="management-sidebar">

                <!-- form kategori jasa -->
                <div class="management-layout" id="managementLayout">

                    <div class="management-left">

                        <?php if ($modeEdit): ?>

                            <!-- form edit kategori jasa -->
                            <form action="proses_edit.php" method="POST">

                                <input
                                    type="hidden"
                                    name="id_kategori_jasa"
                                    value="<?= (int) $kategoriEdit['id_kategori_jasa'] ?>"
                                >

                                <div class="management-form">

                                    <input
                                        type="text"
                                        id="nama_kategori"
                                        name="nama_kategori"
                                        value="<?= e($kategoriEdit['nama_kategori']) ?>"
                                        maxlength="100"
                                        required
                                    >

                                </div>

                                <!-- tombol simpan perubahan -->
                                <button type="submit" class="submit-btn">
                                    Simpan Perubahan
                                </button>

                                <!-- tombol batal edit -->
                                <a href="dashboard.php" class="cancel-edit-btn">
                                    Batal Edit
                                </a>

                            </form>

                        <?php else: ?>

                            <!-- form tambah kategori jasa -->
                            <form action="proses_tambah.php" method="POST">

                                <div class="management-form">

                                    <input
                                        type="text"
                                        id="nama_kategori"
                                        name="nama_kategori"
                                        placeholder="Tambah kategori jasa"
                                        maxlength="100"
                                        required
                                    >

                                </div>

                                <!-- tombol tambah -->
                                <button type="submit" class="submit-btn">
                                    Tambah
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </div>

                <!-- tombol navigasi -->
                <div class="management-right">

                    <a
                        href="#kategori"
                        class="statistics-btn active"
                        id="btnKategori"
                    >
                        Daftar Kategori Jasa
                    </a>

                    <a
                        href="#statistik"
                        class="statistics-btn"
                        id="btnStatistik"
                    >
                        Statistik Kunjungan
                    </a>

                    <a
                        href="../../customer/kategori_jasa.php"
                        class="back-btn"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Cek Halaman Customer
                    </a>

                </div>

            </aside>

            <!-- bagian utama halaman -->
            <main class="main-content">

                <div class="category-card">

                    <!-- tampilan daftar kategori jasa -->
                    <div
                        class="category-list"
                        id="categoryList"
                    >

                        <!-- judul dan pencarian kategori jasa -->
                        <div class="category-list-header">

                            <h2>Daftar Kategori Jasa</h2>

                            <?php if (!empty($daftarKategori)): ?>

                                <div class="search-container">

                                    <input
                                        type="text"
                                        id="searchKategori"
                                        class="search-input"
                                        placeholder="🔍 Cari kategori jasa"
                                        autocomplete="off"
                                    >

                                </div>

                                <!-- pesan jika pencarian tidak menemukan kategori -->
                                <p class="empty-message search-empty" id="searchEmpty" hidden>
                                    Kategori jasa tidak ditemukan
                                </p>

                            <?php endif; ?>

                        </div>

                        <?php if (!empty($daftarKategori)): ?>

                            <div class="category-items" id="categoryItems">

                                <?php foreach ($daftarKategori as $kategori): ?>

                                    <!-- kartu kategori jasa -->
                                    <div class="category-item">

                                        <!-- informasi kategori jasa -->
                                        <div class="category-info">

                                            <p class="category-name">
                                                <?= e($kategori['nama_kategori']) ?>
                                            </p>

                                        </div>

                                        <!-- tombol pengelolaan kategori jasa -->
                                        <div class="category-actions">

                                            <a
                                                href="../jasa/dashboard.php?id_kategori_jasa=<?= (int) $kategori['id_kategori_jasa'] ?>"
                                                class="manage-btn"
                                            >
                                                Kelola Jasa
                                            </a>

                                            <a
                                                href="dashboard.php?id=<?= (int) $kategori['id_kategori_jasa'] ?>"
                                                class="edit-btn"
                                            >
                                                Edit
                                            </a>

                                            <!-- form hapus kategori jasa -->
                                            <form
                                                action="proses_hapus.php"
                                                method="POST"
                                                onsubmit="return confirm('Apakah anda ingin menghapus kategori ini?')"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id_kategori_jasa"
                                                    value="<?= (int) $kategori['id_kategori_jasa'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="delete-btn"
                                                >
                                                    Hapus
                                                </button>

                                            </form>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php else: ?>

                            <!-- pesan ketika belum ada kategori jasa -->
                            <p class="empty-message">
                                Kategori jasa belum tersedia
                            </p>

                        <?php endif; ?>

                    </div>

                    <!-- tampilan statistik kunjungan -->
                    <div
                        class="statistics-page"
                        id="statisticsPage"
                        hidden
                    >

                        <div class="statistics-header">

                            <h2>Statistik Kunjungan</h2>

                        </div>

                        <?php if (!empty($daftarKategori)): ?>

                            <!-- pilihan pengurutan statistik -->
                            <div class="statistics-sort">

                                <select id="sortStatistics">

                                    <option value="default">Default</option>
                                    <option value="highest">Kunjungan Terbanyak</option>
                                    <option value="lowest">Kunjungan Terdikit</option>

                                </select>

                            </div>

                            <!-- daftar statistik -->
                            <div class="statistics-list" id="statisticsList">

                                <?php foreach ($daftarKategori as $kategori): ?>

                                    <!-- informasi kunjungan setiap kategori -->
                                    <div
                                        class="statistics-item"
                                        data-jumlah="<?= (int) $kategori['jumlah_kunjungan'] ?>"
                                        data-id="<?= (int) $kategori['id_kategori_jasa'] ?>"
                                    >

                                        <div class="statistics-info">

                                            <p class="statistics-name">
                                                <?= e($kategori['nama_kategori']) ?>
                                            </p>

                                            <span class="statistics-count">
                                                <?= (int) $kategori['jumlah_kunjungan'] ?> kunjungan
                                            </span>

                                        </div>

                                        <!-- form reset kunjungan kategori -->
                                        <form
                                            action="dashboard.php"
                                            method="POST"
                                            class="reset-statistics-form"
                                            onsubmit="return confirm('Apakah anda ingin mereset statistik ini?')"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id_kategori_jasa"
                                                value="<?= (int) $kategori['id_kategori_jasa'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="reset_kunjungan"
                                                value="1"
                                                class="reset-statistics-btn"
                                            >
                                                Reset Statistik
                                            </button>

                                        </form>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php else: ?>

                            <!-- pesan jika belum ada kategori -->
                            <p class="empty-message">
                                Statistik kunjungan belum tersedia
                            </p>

                        <?php endif; ?>

                    </div>

                </div>

            </main>

        </div>

    </div>

    <!-- fitur navigasi, pencarian, dan pengurutan statistik -->
    <script>

        // mengambil elemen tampilan
        const contentContainer = document.getElementById('contentContainer');
        const categoryList = document.getElementById('categoryList');
        const statisticsPage = document.getElementById('statisticsPage');
        const managementLayout = document.getElementById('managementLayout');
        const managementRight = document.querySelector('.management-right');

        const btnKategori = document.getElementById('btnKategori');
        const btnStatistik = document.getElementById('btnStatistik');

        // mempertahankan tinggi container utama
        requestAnimationFrame(function () {

            const tinggiContainer = contentContainer.getBoundingClientRect().height;

            contentContainer.style.height = tinggiContainer + 'px';

        });

        // mengganti tampilan daftar kategori dan statistik
        function gantiTampilan(halaman) {

            // menampilkan daftar kategori
            if (halaman === 'kategori') {

                categoryList.hidden = false;
                statisticsPage.hidden = true;
                managementLayout.hidden = false;

                btnKategori.classList.add('active');
                btnStatistik.classList.remove('active');

                // mengembalikan garis atas navigasi
                managementRight.classList.remove('statistics-mode');

            }

            // menampilkan statistik
            else {

                categoryList.hidden = true;
                statisticsPage.hidden = false;
                managementLayout.hidden = true;

                btnKategori.classList.remove('active');
                btnStatistik.classList.add('active');

                // menghilangkan garis atas navigasi
                managementRight.classList.add('statistics-mode');

            }

        }

        // navigasi daftar kategori
        btnKategori.addEventListener('click', function (event) {

            event.preventDefault();
            gantiTampilan('kategori');

        });

        // navigasi statistik
        btnStatistik.addEventListener('click', function (event) {

            event.preventDefault();
            gantiTampilan('statistik');

        });

        // mengambil elemen pencarian kategori
        const searchKategori = document.getElementById('searchKategori');
        const categoryItems = document.getElementById('categoryItems');
        const searchEmpty = document.getElementById('searchEmpty');

        // menjalankan pencarian berdasarkan nama kategori
        if (searchKategori && categoryItems && searchEmpty) {

            // menyimpan seluruh kategori dalam urutan awal
            const daftarItemAwal = Array.from(
                categoryItems.querySelectorAll('.category-item')
            );

            // menyimpan tinggi awal daftar kategori
            const tinggiAwal = categoryItems.offsetHeight;
            categoryItems.style.minHeight = tinggiAwal + 'px';

            searchKategori.addEventListener('input', function () {

                // mengambil kata kunci pencarian
                const kataKunci = this.value.toLowerCase().trim();

                // menghitung jumlah kategori yang cocok
                let jumlahCocok = 0;

                // memeriksa setiap kategori tanpa mengubah urutannya
                daftarItemAwal.forEach(function (item) {

                    const namaKategori = item
                        .querySelector('.category-name')
                        .textContent
                        .toLowerCase()
                        .trim();

                    // memeriksa kecocokan nama kategori
                    const cocok = namaKategori.includes(kataKunci);

                    // menyembunyikan kategori yang tidak cocok
                    item.hidden = !cocok;

                    if (cocok) {
                        jumlahCocok++;
                    }

                });

                // menampilkan pesan jika kategori tidak ditemukan
                searchEmpty.hidden = jumlahCocok > 0;

            });

        }

        // mengambil elemen pengurutan statistik
        const sortStatistics = document.getElementById('sortStatistics');
        const statisticsList = document.getElementById('statisticsList');

        // menjalankan pengurutan statistik
        if (sortStatistics && statisticsList) {

            sortStatistics.addEventListener('change', function () {

                // mengambil seluruh item statistik
                const daftarStatistik = Array.from(
                    statisticsList.querySelectorAll('.statistics-item')
                );

                // mengambil pilihan pengurutan
                const pilihan = this.value;

                // mengurutkan statistik sesuai pilihan
                daftarStatistik.sort(function (a, b) {

                    const jumlahA = Number(a.dataset.jumlah);
                    const jumlahB = Number(b.dataset.jumlah);

                    const idA = Number(a.dataset.id);
                    const idB = Number(b.dataset.id);

                    if (pilihan === 'highest') {
                        return jumlahB - jumlahA || idA - idB;
                    }

                    if (pilihan === 'lowest') {
                        return jumlahA - jumlahB || idA - idB;
                    }

                    return idA - idB;

                });

                // menampilkan kembali item sesuai urutan baru
                daftarStatistik.forEach(function (item) {
                    statisticsList.appendChild(item);
                });

            });

        }

    </script>

    <!-- menghubungkan javascript tema -->
    <script src="../../theme/theme.js"></script>

</body>

</html>