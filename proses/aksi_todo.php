<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/klasifikasi.php';
function run_todo($koneksi, $user_id, $group_id_aktif, $grup_aktif, $redirect_url) {
// Aksi 1: Buat Grup Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'buat_grup') {
    $nama_grup = isset($_POST['nama_grup']) ? trim($_POST['nama_grup']) : '';
    if ($nama_grup !== '') {
        $kode_baru = 'GRP-' . rand(1000, 9999);
        $stmt = mysqli_prepare($koneksi, "INSERT INTO groups (nama_grup, kode_grup, dibuat_oleh) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssi", $nama_grup, $kode_baru, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $id_grup_baru = mysqli_insert_id($koneksi);
            mysqli_stmt_close($stmt);

            $stmt_m = mysqli_prepare($koneksi, "INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt_m, "ii", $id_grup_baru, $user_id);
            mysqli_stmt_execute($stmt_m);
            mysqli_stmt_close($stmt_m);

            header('Location: index.php?grup=' . $kode_baru);
            exit;
        }
    }
}

// Aksi 2: Gabung ke Grup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'gabung_grup') {
    $kode_input = isset($_POST['kode_grup']) ? trim(strtoupper($_POST['kode_grup'])) : '';
    if ($kode_input !== '') {
        $stmt_cari = mysqli_prepare($koneksi, "SELECT id, kode_grup FROM groups WHERE kode_grup = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_cari, "s", $kode_input);
        mysqli_stmt_execute($stmt_cari);
        $res_cari       = mysqli_stmt_get_result($stmt_cari);
        $grup_ditemukan = mysqli_fetch_assoc($res_cari);
        mysqli_stmt_close($stmt_cari);

        if ($grup_ditemukan) {
            $gid = (int)$grup_ditemukan['id'];
            $cek = mysqli_query($koneksi, "SELECT id FROM group_members WHERE group_id = $gid AND user_id = $user_id LIMIT 1");
            if (mysqli_num_rows($cek) === 0) {
                $stmt_m = mysqli_prepare($koneksi, "INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
                mysqli_stmt_bind_param($stmt_m, "ii", $gid, $user_id);
                mysqli_stmt_execute($stmt_m);
                mysqli_stmt_close($stmt_m);
            }
            header('Location: index.php?grup=' . urlencode($grup_ditemukan['kode_grup']));
            exit;
        } else {
            header('Location: index.php?pesan=grup_tidak_ditemukan');
            exit;
        }
    }
}

// Aksi 3: Tambah Tugas Baru + Prediksi Naive Bayes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $judul         = isset($_POST['judul']) ? trim($_POST['judul']) : '';
    $deskripsi     = isset($_POST['deskripsi']) ? trim($_POST['deskripsi']) : '';
    $pilihan_prio  = isset($_POST['prioritas']) ? $_POST['prioritas'] : 'otomatis';
    $tanggal       = (isset($_POST['tanggal']) && $_POST['tanggal'] !== '') ? $_POST['tanggal'] : null;
    $is_blocker    = isset($_POST['is_blocker']) ? 1 : 0;
    $ditugaskan_ke = (isset($_POST['ditugaskan_ke']) && $_POST['ditugaskan_ke'] !== '') ? (int)$_POST['ditugaskan_ke'] : null;

    if ($judul !== '') {
        if ($pilihan_prio === 'otomatis') {
            $prioritas_final = prediksi_prioritas_nb($koneksi, $judul, $deskripsi, $tanggal, $is_blocker);
        } else {
            $prioritas_final = $pilihan_prio;
        }

        $stmt = mysqli_prepare($koneksi, "INSERT INTO todos (user_id, group_id, ditugaskan_ke, judul, deskripsi, prioritas, is_blocker, status, tanggal) VALUES (?, ?, ?, ?, ?, ?, ?, 'belum', ?)");
        mysqli_stmt_bind_param($stmt, "iiisssis", $user_id, $group_id_aktif, $ditugaskan_ke, $judul, $deskripsi, $prioritas_final, $is_blocker, $tanggal);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header('Location: ' . $redirect_url);
    exit;
}

// Aksi 4: Ubah Label Prioritas Tugas (Tanpa Mengubah Dataset Training)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'ubah_prioritas') {
    $id_todo    = (int)$_POST['id_todo'];
    $label_baru = $_POST['label_baru'];

    if (in_array($label_baru, array('sangat_penting', 'penting', 'normal'))) {
        $stmt = mysqli_prepare($koneksi, "UPDATE todos SET prioritas = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $label_baru, $id_todo);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header('Location: ' . $redirect_url);
    exit;
}

// Aksi 5: Tombol Khusus Self-Learning (Latih Sistem)
if (isset($_GET['latih'])) {
    $id_todo = (int)$_GET['latih'];
    $q_todo  = mysqli_query($koneksi, "SELECT judul, deskripsi, tanggal, is_blocker, prioritas FROM todos WHERE id = $id_todo LIMIT 1");

    if ($row_t = mysqli_fetch_assoc($q_todo)) {
        latih_ulang_dari_koreksi($koneksi, $row_t['judul'], $row_t['deskripsi'], $row_t['tanggal'], $row_t['is_blocker'], $row_t['prioritas']);
    }
    $pemisah = $grup_aktif ? '&' : '?';
    header('Location: ' . $redirect_url . $pemisah . 'pesan=latih_sukses');
    exit;
}

// Aksi 6: Ubah Status Progres (belum -> proses -> selesai -> belum)
// Aksi 6: Ubah Status Progres (belum -> proses -> selesai -> belum)
if (isset($_GET['ubah_status'])) {
    $id_target   = (int)$_GET['ubah_status'];
    $status_baru = isset($_GET['ke']) ? $_GET['ke'] : 'selesai';

    if (in_array($status_baru, array('belum', 'proses', 'selesai'))) {
        $stmt = mysqli_prepare($koneksi, "UPDATE todos SET status = ? WHERE id = ?");
        if (!$stmt) {
            die("Error Query: " . mysqli_error($koneksi));
        }
        mysqli_stmt_bind_param($stmt, "si", $status_baru, $id_target);
        if (!mysqli_stmt_execute($stmt)) {
            die("Gagal Eksekusi: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
    }
    header('Location: ' . $redirect_url);
    exit;
}

// Aksi 7: Hapus Tugas
if (isset($_GET['hapus'])) {
    $id_target = (int)$_GET['hapus'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM todos WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_target);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header('Location: ' . $redirect_url);
    exit;
}
}
?>