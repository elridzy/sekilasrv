<!DOCTYPE html>
<html lang="id">

<head>
    <!-- pengaturan halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Welcome</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="main.css">
    <link rel="stylesheet" href="../theme/theme.css">
</head>

<body>

    <!-- tombol pergantian tema -->
    <button type="button" id="theme-toggle" class="theme-toggle" aria-label="Ganti tema">
        🌙
    </button>

    <!-- container utama halaman -->
    <main class="main-container">

        <!-- bagian sambutan -->
        <section class="left-section">
            <div class="welcome-content">

                <h1 class="title">
                    Welcome To <span>sekilasrv</span>
                </h1>

                <p class="description">
                    Menyediakan katalog jasa editing untuk kebutuhan desain
                </p>

            </div>
        </section>

        <!-- bagian pemilihan peran -->
        <section class="right-section">
            <div class="role-card">

                <!-- judul pemilihan peran -->
                <h2 class="heading">Pilih Peran</h2>

                <!-- daftar tombol peran -->
                <div class="button-group">

                    <!-- tombol masuk sebagai customer -->
                    <a href="../customer/kategori_jasa.php" class="role-btn">

                        <div class="icon-wrapper" aria-hidden="true">
                            🔍
                        </div>

                        <div class="btn-text">
                            <span class="btn-label">Customer</span>
                            <span class="btn-sub">Lihat Jasa</span>
                        </div>

                    </a>

                    <!-- tombol masuk sebagai editor -->
                    <a href="../editor/auth/login.php" class="role-btn">

                        <div class="icon-wrapper" aria-hidden="true">
                            💻
                        </div>

                        <div class="btn-text">
                            <span class="btn-label">Editor</span>
                            <span class="btn-sub">Kelola Jasa</span>
                        </div>

                    </a>

                </div>

            </div>
        </section>

    </main>

    <!-- menghubungkan javascript tema -->
    <script src="../theme/theme.js"></script>

</body>

</html>