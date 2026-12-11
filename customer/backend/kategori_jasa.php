<?php

// menghubungkan halaman dengan database
require_once '../../database/db_koneksi.php';

// mengambil data kategori jasa beserta jumlah kunjungan
try {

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

    $kategori_jasa = $query->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $kategori_jasa = [];
    $error = true;

}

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

    <title>Kategori Jasa</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="../frontend/kategori_jasa.css">

</head>

<body>

    <!-- container utama halaman -->
    <main class="page-container">

        <!-- container konten -->
        <section class="content-container">

            <!-- navigasi sebelah kiri -->
            <aside class="management-sidebar">

                <div class="management-right">

                    <!-- tombol daftar kategori jasa -->
                    <button
                        type="button"
                        class="statistics-btn active"
                        id="showCategories"
                    >
                        Daftar Kategori Jasa
                    </button>

                    <!-- tombol statistik kunjungan -->
                    <button
                        type="button"
                        class="statistics-btn"
                        id="showStatistics"
                    >
                        Lihat Statistik Kunjungan
                    </button>

                </div>

            </aside>

            <!-- konten sebelah kanan -->
            <div class="main-content">

                <section class="category-card">

                    <!-- bagian judul halaman -->
                    <div class="card-header">

                        <h1 class="title" id="pageTitle">
                            Daftar Kategori Jasa
                        </h1>

                    </div>

                    <?php if (!isset($error)): ?>

                        <?php if (!empty($kategori_jasa)): ?>

                            <!-- tampilan daftar kategori jasa -->
                            <div class="category-list" id="categoryView">

                                <!-- bagian pencarian kategori -->
                                <div class="category-list-header">

                                    <div class="search-container">

                                        <input
                                            type="text"
                                            id="searchKategori"
                                            class="search-input"
                                            placeholder="🔍 Cari kategori jasa"
                                            autocomplete="off"
                                        >

                                    </div>

                                    <!-- pesan jika kategori tidak ditemukan -->
                                    <p class="empty-message search-empty" id="searchEmpty" hidden>
                                        Kategori jasa tidak ditemukan
                                    </p>

                                </div>

                                <!-- daftar kategori -->
                                <div class="category-items" id="categoryItems">

                                    <?php $nomor = 1; ?>

                                    <?php foreach ($kategori_jasa as $kategori): ?>

                                        <!-- kartu kategori jasa -->
                                        <div
                                            class="category-item"
                                            data-nomor="<?= $nomor ?>"
                                        >

                                            <!-- informasi kategori jasa -->
                                            <div class="category-info">

                                                <h2 class="category-name">
                                                    <?= e($kategori['nama_kategori']) ?>
                                                </h2>

                                            </div>

                                            <!-- tombol menuju katalog jasa -->
                                            <div class="category-actions">

                                                <a
                                                    href="detail_jasa.php?id_kategori_jasa=<?= (int) $kategori['id_kategori_jasa'] ?>"
                                                    class="detail-btn"
                                                >
                                                    Lihat Jasa
                                                </a>

                                            </div>

                                        </div>

                                        <?php $nomor++; ?>

                                    <?php endforeach; ?>

                                </div>

                            </div>

                            <!-- tampilan statistik kunjungan -->
                            <div class="statistics-view" id="statisticsView" hidden>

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

                                    <?php $nomorStatistik = 0; ?>

                                    <?php foreach ($kategori_jasa as $kategori): ?>

                                        <!-- informasi kunjungan setiap kategori -->
                                        <div
                                            class="statistics-item"
                                            data-kunjungan="<?= (int) $kategori['jumlah_kunjungan'] ?>"
                                            data-urutan="<?= $nomorStatistik ?>"
                                        >

                                            <!-- nama kategori -->
                                            <div class="statistics-info">

                                                <p class="statistics-name">
                                                    <?= e($kategori['nama_kategori']) ?>
                                                </p>

                                            </div>

                                            <!-- jumlah kunjungan -->
                                            <span class="statistics-count">
                                                <?= number_format((int) $kategori['jumlah_kunjungan'], 0, ',', '.') ?>
                                                kunjungan
                                            </span>

                                        </div>

                                        <?php $nomorStatistik++; ?>

                                    <?php endforeach; ?>

                                </div>

                            </div>

                        <?php else: ?>

                            <!-- pesan ketika belum ada kategori jasa -->
                            <div class="message empty-message">
                                Belum ada kategori jasa yang tersedia.
                            </div>

                        <?php endif; ?>

                    <?php else: ?>

                        <!-- pesan jika terjadi kesalahan database -->
                        <div class="message empty-message">
                            Terjadi kesalahan saat mengambil data kategori jasa.
                        </div>

                    <?php endif; ?>

                </section>

            </div>

        </section>

    </main>

    <!-- fitur pencarian, perpindahan tampilan, dan pengurutan -->
    <script>

        // mengambil elemen navigasi dan halaman
        const showCategories = document.getElementById('showCategories');
        const showStatistics = document.getElementById('showStatistics');
        const categoryView = document.getElementById('categoryView');
        const statisticsView = document.getElementById('statisticsView');
        const pageTitle = document.getElementById('pageTitle');
        const categoryCard = document.querySelector('.category-card');
        const cardHeader = document.querySelector('.card-header');

        // mengambil elemen pencarian kategori
        const searchKategori = document.getElementById('searchKategori');
        const categoryItems = document.getElementById('categoryItems');
        const searchEmpty = document.getElementById('searchEmpty');

        // mengambil elemen pengurutan statistik
        const sortStatistics = document.getElementById('sortStatistics');
        const statisticsList = document.getElementById('statisticsList');

        // menyimpan tinggi minimum tampilan
        let tinggiKonten = 0;

        // menjalankan pencarian kategori
        function jalankanPencarian() {

            if (!searchKategori || !categoryItems || !searchEmpty) {
                return;
            }

            // mengambil kata kunci pencarian
            const kataKunci = searchKategori.value.toLowerCase().trim();

            // mengambil seluruh item kategori
            const daftarItem = categoryItems.querySelectorAll('.category-item');

            // menghitung kategori yang ditemukan
            let jumlahDitemukan = 0;

            // memeriksa setiap kategori
            daftarItem.forEach(function (item) {

                // mengambil nomor kategori
                const nomorKategori = item.dataset.nomor;

                // mengambil nama kategori
                const namaKategori = item
                    .querySelector('.category-name')
                    .textContent
                    .toLowerCase()
                    .trim();

                // mencocokkan nomor atau nama kategori
                const cocokNomor = nomorKategori === kataKunci;
                const cocokNama = namaKategori.includes(kataKunci);

                // menampilkan kategori yang sesuai
                if (cocokNomor || cocokNama) {

                    item.style.display = '';

                    jumlahDitemukan++;

                } else {

                    item.style.display = 'none';

                }

            });

            // mempertahankan pembungkus daftar kategori
            categoryItems.style.display = 'flex';

            // menampilkan pesan jika kategori tidak ditemukan
            searchEmpty.hidden = jumlahDitemukan > 0;

        }

        // menghitung tinggi tampilan kategori dan statistik
        function aturTinggiContainer() {

            if (!categoryView || !statisticsView || !categoryCard) {
                return;
            }

            // menyimpan kondisi tampilan sebelumnya
            const kategoriTersembunyi = categoryView.hidden;
            const statistikTersembunyi = statisticsView.hidden;

            // menghapus tinggi minimum sebelumnya
            categoryView.style.minHeight = '0';
            categoryCard.style.minHeight = '0';

            // menampilkan seluruh kategori untuk pengukuran
            categoryView.hidden = false;
            statisticsView.hidden = true;

            // menampilkan semua item kategori
            const daftarItem = categoryItems
                ? Array.from(categoryItems.querySelectorAll('.category-item'))
                : [];

            daftarItem.forEach(function (item) {
                item.style.display = '';
            });

            if (categoryItems) {
                categoryItems.style.display = 'flex';
            }

            if (searchEmpty) {
                searchEmpty.hidden = true;
            }

            // menghitung tinggi seluruh daftar kategori
            const tinggiKategori = categoryView.offsetHeight;

            // menampilkan statistik untuk pengukuran
            categoryView.hidden = true;
            statisticsView.hidden = false;

            // menghitung tinggi seluruh statistik
            const tinggiStatistik = statisticsView.offsetHeight;

            // mengambil tinggi konten terbesar
            tinggiKonten = Math.max(
                tinggiKategori,
                tinggiStatistik
            );

            // menetapkan tinggi minimum tampilan kategori
            categoryView.style.minHeight = tinggiKonten + 'px';

            // menghitung tinggi header beserta jaraknya
            const tinggiHeader = cardHeader
                ? cardHeader.offsetHeight +
                  parseFloat(getComputedStyle(cardHeader).marginBottom)
                : 0;

            // menetapkan tinggi minimum kartu utama
            categoryCard.style.minHeight =
                (tinggiHeader + tinggiKonten) + 'px';

            // mengembalikan kondisi tampilan sebelumnya
            categoryView.hidden = kategoriTersembunyi;
            statisticsView.hidden = statistikTersembunyi;

            // mengembalikan hasil pencarian sebelumnya
            jalankanPencarian();

        }

        // mengatur perpindahan tampilan kategori dan statistik
        function tampilkanHalaman(halaman) {

            if (!categoryView || !statisticsView || !pageTitle) {
                return;
            }

            if (halaman === 'kategori') {

                // menampilkan daftar kategori jasa
                categoryView.hidden = false;
                statisticsView.hidden = true;

                pageTitle.textContent = 'Daftar Kategori Jasa';

                showCategories.classList.add('active');
                showStatistics.classList.remove('active');

            } else {

                // menampilkan statistik kunjungan
                categoryView.hidden = true;
                statisticsView.hidden = false;

                pageTitle.textContent = 'Statistik Kunjungan';

                showCategories.classList.remove('active');
                showStatistics.classList.add('active');

            }

        }

        // menjalankan tombol daftar kategori jasa
        if (showCategories) {

            showCategories.addEventListener('click', function () {
                tampilkanHalaman('kategori');
            });

        }

        // menjalankan tombol statistik kunjungan
        if (showStatistics) {

            showStatistics.addEventListener('click', function () {
                tampilkanHalaman('statistik');
            });

        }

        // menjalankan pencarian ketika mengetik
        if (searchKategori) {

            searchKategori.addEventListener('input', jalankanPencarian);

        }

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

                    const jumlahA = Number(a.dataset.kunjungan);
                    const jumlahB = Number(b.dataset.kunjungan);

                    const urutanA = Number(a.dataset.urutan);
                    const urutanB = Number(b.dataset.urutan);

                    if (pilihan === 'highest') {
                        return jumlahB - jumlahA || urutanA - urutanB;
                    }

                    if (pilihan === 'lowest') {
                        return jumlahA - jumlahB || urutanA - urutanB;
                    }

                    return urutanA - urutanB;

                });

                // menampilkan kembali item sesuai urutan baru
                daftarStatistik.forEach(function (item) {
                    statisticsList.appendChild(item);
                });

            });

        }

        // menghitung tinggi setelah seluruh halaman dimuat
        window.addEventListener('load', function () {

            requestAnimationFrame(function () {
                aturTinggiContainer();
            });

        });

        // menghitung ulang tinggi ketika ukuran layar berubah
        window.addEventListener('resize', function () {

            requestAnimationFrame(function () {
                aturTinggiContainer();
            });

        });

    </script>

</body>

</html>