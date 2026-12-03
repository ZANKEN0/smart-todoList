<?php
require_once __DIR__ . '/proses/koneksi.php';
require_once __DIR__ . '/proses/klasifikasi.php';
require_once __DIR__ . '/proses/rekomendasi.php';
require_once __DIR__ . '/proses/aksi_todo.php';

// Cek Sesi Login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id   = (int)$_SESSION['user_id'];
$user_nama = $_SESSION['nama'];

// Ambil Daftar Grup yang Diikuti User
$daftar_grup = array();
$res_daftar_grup = mysqli_query($koneksi, "SELECT g.id, g.nama_grup, g.kode_grup FROM groups g INNER JOIN group_members gm ON g.id = gm.group_id WHERE gm.user_id = $user_id ORDER BY g.id DESC");
if ($res_daftar_grup) {
    while ($row = mysqli_fetch_assoc($res_daftar_grup)) {
        $daftar_grup[] = $row;
    }
}

// Cek Ruang Kerja Aktif (Pribadi atau Grup)
$kode_aktif = isset($_GET['grup']) ? trim(strtoupper($_GET['grup'])) : '';
$grup_aktif = null;

if ($kode_aktif !== '') {
    $stmt_grup = mysqli_prepare($koneksi, "SELECT g.* FROM groups g INNER JOIN group_members gm ON g.id = gm.group_id WHERE g.kode_grup = ? AND gm.user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_grup, "si", $kode_aktif, $user_id);
    mysqli_stmt_execute($stmt_grup);
    $grup_aktif = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_grup));
    mysqli_stmt_close($stmt_grup);

    if (!$grup_aktif) {
        header('Location: index.php?pesan=akses_ditolak');
        exit;
    }
}

$group_id_aktif = $grup_aktif ? (int)$grup_aktif['id'] : null;
$redirect_url   = $grup_aktif ? 'index.php?grup=' . urlencode($grup_aktif['kode_grup']) : 'index.php';

// Jalankan Fungsi Pemroses Aksi Form & Link
run_todo($koneksi, $user_id, $group_id_aktif, $grup_aktif, $redirect_url);
// Ambil Anggota Grup (Jika Berada di Ruang Grup)
$anggota_grup = array();
if ($group_id_aktif !== null) {
    $res_anggota = mysqli_query($koneksi, "SELECT u.id, u.nama FROM users u INNER JOIN group_members gm ON u.id = gm.user_id WHERE gm.group_id = $group_id_aktif ORDER BY u.nama ASC");
    if ($res_anggota) {
        while ($row = mysqli_fetch_assoc($res_anggota)) {
            $anggota_grup[] = $row;
        }
    }
}

// Ambil Daftar Tugas
$todos = array();
if ($group_id_aktif !== null) {
    $sql_semua = "SELECT t.*, u_pic.nama AS nama_pic FROM todos t LEFT JOIN users u_pic ON t.ditugaskan_ke = u_pic.id WHERE t.group_id = $group_id_aktif ORDER BY t.id DESC";
} else {
    $sql_semua = "SELECT t.*, u_pic.nama AS nama_pic FROM todos t LEFT JOIN users u_pic ON t.ditugaskan_ke = u_pic.id WHERE t.group_id IS NULL AND t.user_id = $user_id ORDER BY t.id DESC";
}
$query_semua = mysqli_query($koneksi, $sql_semua);
if ($query_semua) {
    while ($row = mysqli_fetch_assoc($query_semua)) {
        $todos[] = $row;
    }
}

// Hitung Rekomendasi Kerja & Total Data Latih
$rekomendasi      = ambil_rekomendasi_kerja($todos, 3);
$q_count_latih    = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM dataset_training");
$row_latih        = mysqli_fetch_assoc($q_count_latih);
$total_data_latih = $row_latih ? (int)$row_latih['total'] : 0;

// Helper Format Tampilan
$hari_ini = date('Y-m-d');
$besok    = date('Y-m-d', strtotime('+1 day'));

function format_tanggal_indo($tgl, $hari_ini, $besok) {
    if ($tgl === '' || $tgl === null) return 'Tanpa Tenggat';
    if ($tgl === $hari_ini) return 'Hari Ini';
    if ($tgl === $besok) return 'Besok';
    return date('d M Y', strtotime($tgl));
}

function label_prioritas($kode) {
    if ($kode === 'sangat_penting') return 'Sangat Penting';
    if ($kode === 'penting') return 'Penting';
    return 'Normal';
}

function status_berikutnya($status_sekarang) {
    if ($status_sekarang === 'belum') return 'proses';
    if ($status_sekarang === 'proses') return 'selesai';
    return 'belum';
}

function label_status($status) {
    if ($status === 'proses') return 'Sedang Proses';
    if ($status === 'selesai') return 'Selesai';
    return 'Belum Mulai';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Todo App <?php echo $grup_aktif ? '- ' . $grup_aktif['nama_grup'] : ''; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="navbar">
        <div class="container navbar-isi" style="flex-wrap:wrap; gap:10px;">
            <div class="brand">
                <a href="index.php" style="text-decoration:none; color:inherit; display:flex; align-items:center; gap:10px;">
                    <span class="logo-box">T</span>
                    <h1>Todo App</h1>
                </a>

                <select onchange="if(this.value === 'pribadi') { window.location='index.php'; } else { window.location='index.php?grup='+this.value; }" class="input-select" style="padding:6px 10px;">
                    <option value="pribadi" <?php echo !$grup_aktif ? 'selected' : ''; ?>>Ruang Pribadi</option>
                    <?php foreach ($daftar_grup as $g): ?>
                        <option value="<?php echo $g['kode_grup']; ?>" <?php echo ($grup_aktif && $grup_aktif['id'] == $g['id']) ? 'selected' : ''; ?>>
                            Grup: <?php echo $g['nama_grup']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                <span style="font-size:13px; font-weight:700; color:#475569;">Halo, <?php echo ($user_nama); ?></span>
                <button type="button" class="btn-outline" style="background:#fff;" onclick="toggleModalGrup()">Kelola Grup</button>
                <button type="button" id="btn-toggle-sidebar" class="btn-outline" onclick="toggleSidebar()">Tutup Rekomendasi</button>
                <a href="logout.php" class="pill" style="text-decoration:none; color:#be123c; border-color:#be123c;">Keluar</a>
            </div>
        </div>
    </header>

    <div class="container" id="panel-grup" style="display: <?php echo ($grup_aktif || isset($_GET['pesan'])) ? 'block' : 'none'; ?>; margin-top: 20px;">
        <div class="card" style="padding: 16px; background-color: #f8fafc;">
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] === 'grup_tidak_ditemukan'): ?>
                <p style="color:#e11d48; font-weight:700; font-size:13px; margin-bottom:10px;">Kode grup tidak ditemukan. Periksa kembali kode yang Anda masukkan.</p>
            <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] === 'latih_sukses'): ?>
                <p style="color:#0f766e; font-weight:700; font-size:13px; margin-bottom:10px;">Pola tugas berhasil disimpan ke dataset training Naive Bayes.</p>
            <?php endif; ?>

            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
                <?php if ($grup_aktif): ?>
                    <div>
                        <p style="font-size:12px; color:#475569;">Ruang Kolaborasi Aktif:</p>
                        <h3 style="font-size:18px; font-weight:800;">
                            <?php echo $grup_aktif['nama_grup']; ?> 
                            <span style="background:#0f172a; color:#fff; padding:2px 8px; border-radius:6px; font-size:12px; margin-left:6px;">
                                Kode: <?php echo $grup_aktif['kode_grup']; ?>
                            </span>
                        </h3>
                        <p style="font-size:12px; color:#64748b; margin-top:4px;">
                            Anggota (<?php echo count($anggota_grup); ?>): 
                            <?php 
                                $nama_list = array();
                                foreach ($anggota_grup as $ag) { $nama_list[] = $ag['nama']; }
                                echo implode(', ', $nama_list);
                            ?>
                        </p>
                    </div>
                    <div>
                        <button type="button" class="pill" onclick="salinKodeGrup('<?php echo$grup_aktif['kode_grup']; ?>')">Salin Kode Grup</button>
                    </div>
                <?php else: ?>
                    <form method="POST" action="index.php" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <input type="hidden" name="aksi" value="buat_grup">
                        <input type="text" name="nama_grup" placeholder="Nama grup baru" required class="input-select">
                        <button type="submit" class="btn-utama" style="padding:8px 14px; font-size:13px;">+ Buat Grup</button>
                    </form>

                    <form method="POST" action="index.php" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <input type="hidden" name="aksi" value="gabung_grup">
                        <input type="text" name="kode_grup" placeholder="Kode grup (mis: GRP-1234)" required class="input-select">
                        <button type="submit" class="btn-outline">Gabung Grup</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="container main-layout">
        <main class="workspace">
            <form method="POST" action="<?php echo $redirect_url; ?>" class="card form-tambah" style="flex-direction:column;">
                <input type="hidden" name="aksi" value="tambah">
                
                <div style="display:flex; gap:10px; flex-wrap:wrap; width:100%;">
                    <input type="text" name="judul" placeholder="Judul tugas..." required class="input-teks" style="flex:2;">
                    <input type="text" name="deskripsi" placeholder="Deskripsi singkat (opsional)..." class="input-teks" style="flex:1; background:#fff;">
                </div>
                
                <div class="form-grup-kanan" style="align-items:center; justify-content:space-between; width:100%; padding-top:4px;">
                    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <select name="prioritas" class="input-select">
                            <option value="otomatis" selected>Otomatis (Naive Bayes)</option>
                            <option value="sangat_penting">Manual: Sangat Penting</option>
                            <option value="penting">Manual: Penting</option>
                            <option value="normal">Manual: Normal</option>
                        </select>

                        <input type="date" name="tanggal" value="<?php echo $hari_ini; ?>" class="input-tanggal">

                        <?php if ($grup_aktif): ?>
                            <select name="ditugaskan_ke" class="input-select">
                                <option value="">PIC: Semua Anggota</option>
                                <?php foreach ($anggota_grup as $ag): ?>
                                    <option value="<?php echo $ag['id']; ?>">PIC: <?php echo $ag['nama']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>

                        <label style="display:flex; align-items:center; gap:5px; font-size:12px; font-weight:700; cursor:pointer; padding:0 4px;">
                            <input type="checkbox" name="is_blocker" value="1"> Menghambat Tim (Blocker)
                        </label>
                    </div>

                    <button type="submit" class="btn-utama">+ Tambah</button>
                </div>
            </form>

            <div class="filter-bar">
                <input type="text" id="input-cari" placeholder="Cari tugas..." onkeyup="filterTodo()" class="input-cari">

                <div class="filter-tombol">
                    <button type="button" class="pill active" onclick="setFilterPrioritas('semua', this)">Semua</button>
                    <button type="button" class="pill" onclick="setFilterPrioritas('sangat_penting', this)">Sangat Penting</button>
                    <button type="button" class="pill" onclick="setFilterPrioritas('penting', this)">Penting</button>
                    <button type="button" class="pill" onclick="setFilterPrioritas('normal', this)">Normal</button>
                    <button type="button" class="pill" id="btn-hari-ini" onclick="toggleHariIni(this)">Hari Ini</button>
                </div>
            </div>

            <div class="section-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h2>Daftar Todo (<span id="jumlah-tampil"><?php echo count($todos); ?></span>)</h2>
                <span style="font-size:12px; color:#64748b; font-weight:600;">Data Latih Naive Bayes: <?php echo $total_data_latih; ?> sampel</span>
            </div>

            <?php if (count($todos) === 0): ?>
                <div class="card kosong">
                    <p>Belum ada tugas di ruang kerja ini. Tambahkan tugas baru di atas.</p>
                </div>
            <?php else: ?>
                <div class="todo-grid" id="todo-grid">
                    <?php foreach ($todos as $item): ?>
                        <?php 
                            $is_selesai    = ($item['status'] === 'selesai');
                            $is_hari_ini   = ($item['tanggal'] === $hari_ini) ? 'ya' : 'tidak';
                            $class_selesai = $is_selesai ? 'card-selesai' : '';
                            $link_aksi     = $grup_aktif ? 'index.php?grup=' . urlencode($grup_aktif['kode_grup']) . '&' : 'index.php?';
                            $next_status   = status_berikutnya($item['status']);
                        ?>
                        <div class="card todo-card <?php echo $class_selesai; ?>" 
                             data-judul="<?php echo strtolower($item['judul'] . ' ' . $item['deskripsi']); ?>"
                             data-prioritas="<?php echo $item['prioritas']; ?>"
                             data-hari-ini="<?php echo $is_hari_ini; ?>">
                            
                            <div class="todo-atas">
                                <div style="flex:1;">
                                    <?php if ((int)$item['is_blocker'] === 1 && !$is_selesai): ?>
                                        <span style="display:inline-block; background:#be123c; color:#fff; font-size:10px; font-weight:800; padding:2px 6px; border-radius:4px; margin-bottom:4px;">
                                            MENGHAMBAT TIM (BLOCKER)
                                        </span>
                                    <?php endif; ?>

                                    <p class="todo-judul <?php echo $is_selesai ? 'coret' : ''; ?>">
                                        <?php echo $item['judul']; ?>
                                    </p>

                                    <?php if (!empty($item['deskripsi'])): ?>
                                        <p style="font-size:12px; color:#475569; margin-top:3px;">
                                            <?php echo $item['deskripsi']; ?>
                                        </p>
                                    <?php endif; ?>

                                    <?php if ($grup_aktif): ?>
                                        <p style="font-size:11px; color:#64748b; font-weight:600; margin-top:4px;">
                                            PIC: <strong><?php echo $item['nama_pic'] ? $item['nama_pic'] : 'Semua Anggota'; ?></strong>
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <a href="<?php echo $link_aksi; ?>hapus=<?php echo $item['id']; ?>" class="btn-hapus" onclick="return confirm('Hapus tugas ini?')">
                                    Hapus
                                </a>
                            </div>

                            <div class="todo-bawah" style="flex-wrap:wrap; gap:8px;">
                                <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                    <a href="<?php echo $link_aksi; ?>ubah_status=<?php echo $item['id']; ?>&ke=<?php echo $next_status; ?>" 
                                       class="pill" style="text-decoration:none; color:#0f172a; padding:3px 9px; font-size:11px;">
                                        <?php echo label_status($item['status']); ?>
                                    </a>

                                    <form method="POST" action="<?php echo $redirect_url; ?>" style="margin:0;">
                                        <input type="hidden" name="aksi" value="ubah_prioritas">
                                        <input type="hidden" name="id_todo" value="<?php echo $item['id']; ?>">
                                        <select name="label_baru" onchange="this.form.submit()" class="badge badge-<?php echo $item['prioritas']; ?>" style="cursor:pointer; font-weight:700;">
                                            <option value="sangat_penting" <?php echo ($item['prioritas'] === 'sangat_penting') ? 'selected' : ''; ?>>Sangat Penting</option>
                                            <option value="penting" <?php echo ($item['prioritas'] === 'penting') ? 'selected' : ''; ?>>Penting</option>
                                            <option value="normal" <?php echo ($item['prioritas'] === 'normal') ? 'selected' : ''; ?>>Normal</option>
                                        </select>
                                    </form>

                                    <a href="<?php echo $link_aksi; ?>latih=<?php echo $item['id']; ?>" 
                                       class="pill" 
                                       style="text-decoration:none; color:#0f766e; border-color:#0f766e; padding:3px 8px; font-size:11px;" 
                                       onclick="return confirm('Simpan tugas beserta label prioritasnya saat ini sebagai data latih Naive Bayes?')">
                                        Latih
                                    </a>
                                </div>

                                <span class="todo-tanggal">
                                    <?php echo format_tanggal_indo($item['tanggal'], $hari_ini, $besok); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>

        <aside class="sidebar-rekomendasi" id="sidebar-rekomendasi">
            <div class="sidebar-header">
                <h3>Rekomendasi Kerja</h3>
                <button type="button" class="link-tutup" onclick="toggleSidebar()">Tutup</button>
            </div>

            <p class="sidebar-desc">
                Urutan otomatis: <strong>Blocker</strong> &rarr; <strong>Sedang Proses</strong> &rarr; <strong>Tenggat Terdekat</strong> &rarr; <strong>Prioritas</strong>.
            </p>

            <?php if (count($rekomendasi) === 0): ?>
                <div class="rekom-kosong">Semua tugas sudah selesai.</div>
            <?php else: ?>
                <div class="rekom-list">
                    <?php $nomor = 1; ?>
                    <?php $link_aksi = $grup_aktif ? 'index.php?grup=' . urlencode($grup_aktif['kode_grup']) . '&' : 'index.php?'; ?>
                    <?php foreach ($rekomendasi as $rek): ?>
                        <div class="rekom-card">
                            <div class="rekom-meta">
                                <span class="rekom-rank">Prioritas #<?php echo $nomor++; ?></span>
                                <span class="rekom-tgl"><?php echo format_tanggal_indo($rek['tanggal'], $hari_ini, $besok); ?></span>
                            </div>

                            <?php if ((int)$rek['is_blocker'] === 1): ?>
                                <div style="font-size:10px; font-weight:800; color:#be123c; margin-bottom:4px;">MENGHAMBAT TIM</div>
                            <?php endif; ?>

                            <p class="rekom-judul"><?php echo $rek['judul']; ?></p>

                            <?php if ($grup_aktif && $rek['nama_pic']): ?>
                                <p style="font-size:11px; color:#475569; margin-bottom:8px;">PIC: <strong><?php echo $rek['nama_pic']; ?></strong></p>
                            <?php endif; ?>

                            <div class="rekom-footer">
                                <span class="badge badge-<?php echo $rek['prioritas']; ?>">
                                    <?php echo label_prioritas($rek['prioritas']); ?>
                                </span>

                                <a href="<?php echo $link_aksi; ?>ubah_status=<?php echo $rek['id']; ?>&ke=selesai" class="link-selesai">
                                    Selesai
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>

    <script src="script.js"></script>
    <script>
        function toggleModalGrup() {
            var panel = document.getElementById('panel-grup');
            panel.style.display = (panel.style.display === 'none' || panel.style.display === '') ? 'block' : 'none';
        }

        function salinKodeGrup(kode) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(kode).then(function() {
                    alert('Kode grup berhasil disalin: ' + kode);
                });
            } else {
                prompt('Salin kode grup di bawah ini:', kode);
            }
        }
    </script>
</body>
</html>