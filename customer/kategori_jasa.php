<?php

// menghubungkan halaman dengan database
require_once '../database/db_koneksi.php';

// mengambil seluruh daftar kategori beserta jumlah kunjungan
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

    $daftarKategori = $query->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $daftarKategori = [];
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
    <link rel="stylesheet" href="kategori_jasa.css">
    <link rel="stylesheet" href="../theme/theme.css">

</head>

<body>

    <!-- container utama halaman -->
    <div class="page-container">

        <!-- satu kartu utama kategori jasa -->
        <div class="content-container" id="contentContainer">

            <!-- sidebar kategori jasa -->
            <aside class="management-sidebar">

                <!-- tombol navigasi -->
                <div class="management-right">

                    <button
                        type="button"
                        class="statistics-btn active"
                        id="btnKategori"
                    >
                        Daftar Kategori Jasa
                    </button>

                    <button
                        type="button"
                        class="statistics-btn"
                        id="btnStatistik"
                    >
                        Statistik Kunjungan
                    </button>

                </div>

            </aside>

            <!-- bagian utama halaman -->
            <main class="main-content">

                <div class="category-card" id="categoryCard">

                    <!-- tampilan daftar kategori jasa -->
                    <div class="category-list" id="categoryList">

                        <!-- judul dan pencarian kategori jasa -->
                        <div class="category-list-header">

                            <h2>Daftar Kategori Jasa</h2>

                            <?php if (!isset($error) && !empty($daftarKategori)): ?>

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

                        <?php if (!isset($error) && !empty($daftarKategori)): ?>

                            <!-- daftar kategori jasa -->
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

                                        <!-- tombol menuju katalog jasa -->
                                        <div class="category-actions">

                                            <a
                                                href="jasa.php?id_kategori_jasa=<?= (int) $kategori['id_kategori_jasa'] ?>"
                                                class="detail-btn"
                                            >
                                                Lihat Jasa
                                            </a>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php elseif (isset($error)): ?>

                            <!-- pesan jika terjadi kesalahan database -->
                            <p class="empty-message">
                                Terjadi kesalahan saat mengambil data kategori jasa.
                            </p>

                        <?php else: ?>

                            <!-- pesan ketika belum ada kategori jasa -->
                            <p class="empty-message">
                                Kategori jasa belum tersedia
                            </p>

                        <?php endif; ?>

                    </div>

                    <!-- tampilan statistik kunjungan -->
                    <div
                        class="statistics-view"
                        id="statisticsView"
                        hidden
                    >

                        <div class="statistics-header">

                            <h2>Statistik Kunjungan</h2>

                        </div>

                        <?php if (!isset($error) && !empty($daftarKategori)): ?>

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

                                        <!-- informasi kategori dan jumlah kunjungan -->
                                        <div class="statistics-info">

                                            <p class="statistics-name">
                                                <?= e($kategori['nama_kategori']) ?>
                                            </p>

                                            <span class="statistics-count">
                                                <?= number_format((int) $kategori['jumlah_kunjungan'], 0, ',', '.') ?>
                                                kunjungan
                                            </span>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php elseif (isset($error)): ?>

                            <!-- pesan jika terjadi kesalahan database -->
                            <p class="empty-message">
                                Terjadi kesalahan saat mengambil data statistik.
                            </p>

                        <?php else: ?>

                            <!-- pesan jika belum ada kategori -->
                            <p class="empty-message statistics-empty">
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
        const categoryCard = document.getElementById('categoryCard');
        const categoryList = document.getElementById('categoryList');
        const statisticsView = document.getElementById('statisticsView');

        const btnKategori = document.getElementById('btnKategori');
        const btnStatistik = document.getElementById('btnStatistik');

        // mengatur tinggi tampilan kategori dan statistik
        function aturTinggiContainer() {

            // memeriksa elemen tampilan
            if (!categoryCard || !categoryList || !statisticsView) {
                return;
            }

            // menyimpan kondisi tampilan sebelumnya
            const kategoriTersembunyi = categoryList.hidden;
            const statistikTersembunyi = statisticsView.hidden;

            // menghapus tinggi minimum sebelumnya
            categoryCard.style.minHeight = '0';

            // menampilkan daftar kategori untuk pengukuran
            categoryList.hidden = false;
            statisticsView.hidden = true;

            const tinggiKategori = categoryList.offsetHeight;

            // menampilkan statistik untuk pengukuran
            categoryList.hidden = true;
            statisticsView.hidden = false;

            const tinggiStatistik = statisticsView.offsetHeight;

            // mengambil tinggi tampilan terbesar
            const tinggiMaksimal = Math.max(
                tinggiKategori,
                tinggiStatistik
            );

            // menetapkan tinggi minimum kartu utama
            categoryCard.style.minHeight = tinggiMaksimal + 'px';

            // mengembalikan kondisi tampilan sebelumnya
            categoryList.hidden = kategoriTersembunyi;
            statisticsView.hidden = statistikTersembunyi;

        }

        // mengganti tampilan daftar kategori dan statistik
        function gantiTampilan(halaman) {

            // menampilkan daftar kategori
            if (halaman === 'kategori') {

                categoryList.hidden = false;
                statisticsView.hidden = true;

                btnKategori.classList.add('active');
                btnStatistik.classList.remove('active');

            }

            // menampilkan statistik
            else {

                categoryList.hidden = true;
                statisticsView.hidden = false;

                btnKategori.classList.remove('active');
                btnStatistik.classList.add('active');

            }

        }

        // navigasi daftar kategori
        btnKategori.addEventListener('click', function () {

            gantiTampilan('kategori');

        });

        // navigasi statistik
        btnStatistik.addEventListener('click', function () {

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

        // menghitung tinggi setelah seluruh halaman dimuat
        window.addEventListener('load', function () {

            requestAnimationFrame(aturTinggiContainer);

        });

        // menghitung ulang tinggi ketika ukuran layar berubah
        window.addEventListener('resize', function () {

            requestAnimationFrame(aturTinggiContainer);

        });

    </script>

    <!-- menerapkan tema halaman -->
    <script src="../theme/theme.js"></script>

</body>

</html>