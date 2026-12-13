// mengambil tema yang tersimpan
let tema = localStorage.getItem('theme') || 'dark';

// mengambil tombol pergantian tema
const tombolTema = document.getElementById('theme-toggle');

// menerapkan tema ke halaman
function terapkanTema() {
    document.documentElement.setAttribute('data-theme', tema);

    // memperbarui ikon tombol sesuai tema
    if (tombolTema) {
        tombolTema.textContent = tema === 'dark' ? '🌙' : '☀️';
    }
}

// menerapkan tema saat halaman dibuka
terapkanTema();

// mengatur tombol pergantian tema
if (tombolTema) {
    tombolTema.addEventListener('click', function () {

        // mengganti tema
        tema = tema === 'dark' ? 'light' : 'dark';

        // menyimpan tema yang dipilih
        localStorage.setItem('theme', tema);

        // menerapkan tema terbaru
        terapkanTema();
    });
}