<!DOCTYPE html>
<html lang="id">

<head>
    <!-- pengaturan dasar halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="../../theme/theme.css">
</head>

<body>

    <!-- container utama halaman login -->
    <div class="login-container">

        <!-- pembungkus kartu login -->
        <div class="login-wrapper">

            <!-- kartu login editor -->
            <div class="login-card">

                <h1>Login Editor</h1>

                <!-- deskripsi halaman login -->
                <p class="subtitle">
                    Login untuk mengelola jasa
                </p>

                <!-- form login editor -->
                <form id="form-login" action="proses_login.php" method="POST">

                    <!-- input username editor -->
                    <div class="form-group">
                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="username"
                            autocomplete="username"
                            maxlength="30"
                            aria-label="Username"
                            required
                        >
                    </div>

                    <!-- input password editor -->
                    <div class="form-group">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="password"
                            autocomplete="current-password"
                            aria-label="Password"
                            required
                        >
                    </div>

                    <!-- tombol untuk mengirim form login -->
                    <button type="submit" class="login-btn" id="tombol-login">
                        Login
                    </button>

                </form>

                <!-- tempat menampilkan pesan kesalahan login -->
                <div
                    class="error-message"
                    id="pesan-error"
                    style="display: none;"
                    aria-live="polite"
                ></div>

            </div>

        </div>

    </div>

    <!-- memuat pengaturan tema -->
    <script src="../../theme/theme.js"></script>

    <!-- menangani proses login menggunakan javascript -->
    <script>
        const formLogin = document.getElementById('form-login');
        const pesanError = document.getElementById('pesan-error');
        const tombolLogin = document.getElementById('tombol-login');

        // menangani pengiriman form login
        formLogin.addEventListener('submit', async function(event) {
            event.preventDefault();

            pesanError.style.display = 'none';
            tombolLogin.disabled = true;
            tombolLogin.textContent = 'Loading...';

            try {
                // mengirim data login ke server
                const response = await fetch('proses_login.php', {
                    method: 'POST',
                    body: new FormData(formLogin)
                });

                // membaca hasil dari server
                const hasil = await response.json();

                // memeriksa status login
                if (hasil.status === 'berhasil') {
                    window.location.href = hasil.redirect;
                    return;
                }

                // menampilkan pesan jika login gagal
                pesanError.textContent = hasil.pesan || 'Username atau password salah';
                pesanError.style.display = 'block';

            } catch (error) {

                // menampilkan pesan jika terjadi kesalahan
                pesanError.textContent = 'Terjadi kesalahan sistem. Silakan coba lagi.';
                pesanError.style.display = 'block';

            } finally {

                // mengaktifkan kembali tombol login
                tombolLogin.disabled = false;
                tombolLogin.textContent = 'Login';

            }
        });
    </script>

</body>

</html>