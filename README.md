# Todo App — Sistem Manajemen Tugas dengan Klasifikasi Prioritas Otomatis (Multinomial Naive Bayes)

Aplikasi manajemen daftar tugas (_To-Do List_) berbasis web yang dibangun menggunakan **PHP Native prosedural** dan **MySQL** tanpa framework eksternal. Aplikasi ini dilengkapi sistem klasifikasi prioritas tugas otomatis berbasis **Multinomial Naive Bayes**, mekanisme _self-learning_ terkendali, fitur kolaborasi grup, serta rekomendasi urutan kerja menggunakan _Lexicographic Priority Scheduling_.

---

## Fitur Utama

- **Klasifikasi Prioritas Otomatis (Multinomial Naive Bayes):**
  Menentukan tingkat urgensi tugas secara otomatis (`Sangat Penting`, `Penting`, atau `Normal`) berdasarkan kombinasi token teks (judul dan deskripsi), selisih tenggat waktu, serta indikator penghambat tim (_Blocker_).
- **Pembelajaran Mandiri Terkendali (_Self-Learning_):**
  Pengguna dapat mengoreksi label prioritas tugas dan menyimpannya ke dalam `dataset_training` melalui tombol **Latih** (dilengkapi validasi anti-duplikat) sehingga akurasi model terus menyesuaikan pola kebiasaan pengguna.
- **Rekomendasi Kerja Otomatis (_Lexicographic Priority Scheduling_):**
  Menyusun 3 tugas teratas yang harus segera dikerjakan berdasarkan hierarki:
  1. Status _Blocker_ (menghambat anggota tim lain)
  2. Status pengerjaan (`Sedang Proses` didahulukan atas `Belum Mulai`)
  3. Tenggat waktu terdekat (_Earliest Deadline First_)
  4. Tingkat prioritas hasil klasifikasi
- **Ruang Kerja Pribadi & Kolaborasi Grup:**
  Mendukung pembuatan grup baru dengan kode unik, bergabung ke grup menggunakan kode undangan, serta penugasan (_PIC_) kepada anggota grup tertentu.
- **Pencarian & Penyaringan Real-Time:**
  Filter cepat berdasarkan kata kunci judul/deskripsi, tingkat prioritas, dan tugas hari ini menggunakan Vanilla JavaScript tanpa memuat ulang halaman.

---

## Teknologi yang Digunakan

- **Backend:** PHP Native (Prosedural Modular)
- **Database:** MySQL / MariaDB (`mysqli` dengan _Prepared Statements_)
- **Frontend:** HTML5, CSS3 Murni (_Neo-Brutalist UI_), Vanilla JavaScript
- **Server Lokal:** XAMPP (Apache & MySQL)

---

## Struktur Direktori

```text
TugasAkhirWebII/
├── proses/
│   ├── koneksi.php          # Konfigurasi koneksi database, sesi, & helper sanitasi
│   ├── klasifikasi.php      # Ekstraksi fitur, Multinomial Naive Bayes, & self-learning
│   ├── rekomendasi.php      # Algoritma pengurutan rekomendasi kerja
│   └── aksi_todo.php        # Pemroses aksi CRUD tugas, grup, & pelatihan model
├── index.php                # Antarmuka utama ruang kerja & daftar tugas
├── login.php                # Halaman autentikasi masuk pengguna
├── register.php             # Halaman pendaftaran akun baru
├── logout.php               # Penghapusan sesi keluar
├── style.css                # Lembar gaya antarmuka
├── script.js                # Logika pencarian, filter, & kontrol sidebar
└── README.md                # Dokumentasi proyek
```
