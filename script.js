var filterPrioritasAktif = 'semua';
var hanyaHariIni = false;

// 1. Buka / Tutup Sidebar Rekomendasi
function toggleSidebar() {
    var sidebar = document.getElementById('sidebar-rekomendasi');
    var mainLayout = document.querySelector('.main-layout');
    var btnToggle = document.getElementById('btn-toggle-sidebar');

    if (!sidebar || !mainLayout || !btnToggle) {
        return;
    }

    var sedangTertutup = sidebar.classList.toggle('tertutup');
    mainLayout.classList.toggle('sidebar-tertutup', sedangTertutup);
    btnToggle.textContent = sedangTertutup ? 'Buka Rekomendasi' : 'Tutup Rekomendasi';

    try {
        localStorage.setItem('todo_sidebar_tertutup', sedangTertutup ? '1' : '0');
    } catch (e) { }
}

(function inisialisasiSidebar() {
    try {
        if (localStorage.getItem('todo_sidebar_tertutup') === '1') {
            toggleSidebar();
        }
    } catch (e) { }
})();

// 2. Filter Prioritas (Sesuai tombol di index.php)
function setFilterPrioritas(prioritas, tombolKlik) {
    filterPrioritasAktif = prioritas;

    var daftarPill = document.querySelectorAll('.filter-tombol .pill');
    for (var i = 0; i < daftarPill.length; i++) {
        if (daftarPill[i].id !== 'btn-hari-ini') {
            daftarPill[i].classList.remove('active');
        }
    }

    if (tombolKlik) {
        tombolKlik.classList.add('active');
    }

    filterTodo();
}

// 3. Toggle Filter "Hari Ini"
function toggleHariIni(tombolKlik) {
    hanyaHariIni = !hanyaHariIni;
    if (tombolKlik) {
        tombolKlik.classList.toggle('active', hanyaHariIni);
    }
    filterTodo();
}

// 4. Pencarian Judul Real-time + Gabungan Filter
function filterTodo() {
    var inputCari = document.getElementById('input-cari');
    var kataKunci = inputCari ? inputCari.value.toLowerCase().trim() : '';

    var kartuList = document.querySelectorAll('.todo-card');
    var jumlahTampil = 0;

    for (var i = 0; i < kartuList.length; i++) {
        var kartu = kartuList[i];
        var judul = kartu.getAttribute('data-judul') || '';
        var prioritas = kartu.getAttribute('data-prioritas') || '';
        var isHariIni = kartu.getAttribute('data-hari-ini') || 'tidak';

        var cocokJudul = (kataKunci === '' || judul.indexOf(kataKunci) !== -1);
        var cocokPrioritas = (filterPrioritasAktif === 'semua' || prioritas === filterPrioritasAktif);
        var cocokHariIni = (!hanyaHariIni || isHariIni === 'ya');

        if (cocokJudul && cocokPrioritas && cocokHariIni) {
            kartu.style.display = '';
            jumlahTampil++;
        } else {
            kartu.style.display = 'none';
        }
    }

    var elemenJumlah = document.getElementById('jumlah-tampil');
    if (elemenJumlah) {
        elemenJumlah.textContent = jumlahTampil;
    }
}

// 5. Buka / Tutup Panel Kolaborasi Grup
function toggleModalGrup() {
    var panel = document.getElementById('panel-grup');
    if (!panel) return;

    if (panel.style.display === 'none' || panel.style.display === '') {
        panel.style.display = 'block';
    } else {
        panel.style.display = 'none';
    }
}

// 6. Salin Link Grup ke Clipboard (dengan fallback jika non-HTTPS)
function salinLinkGrup() {
    var urlSaatIni = window.location.href;
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(urlSaatIni).then(function () {
            alert('Link grup berhasil disalin! Bagikan ke teman Anda:\n' + urlSaatIni);
        }).catch(function () {
            prompt('Salin link grup ini secara manual:', urlSaatIni);
        });
    } else {
        prompt('Salin link grup ini secara manual:', urlSaatIni);
    }
}