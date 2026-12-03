<?php
function ekstrak_fitur_tugas($judul, $deskripsi, $tanggal, $is_blocker) {
    $gabungan_teks = strtolower(trim($judul . ' ' . $deskripsi));
    $teks_bersih   = preg_replace('/[^a-z0-9\s]/', ' ', $gabungan_teks);
    $kata_mentah   = explode(' ', $teks_bersih);

    $stopwords = array('yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'ini', 'itu', 'atau', 'yg', 'dgn');
    $tokens    = array();

    for ($i = 0; $i < count($kata_mentah); $i++) {
        $k = trim($kata_mentah[$i]);
        if ($k !== '' && strlen($k) > 1 && !in_array($k, $stopwords)) {
            $tokens[] = $k;
        }
    }

    if ($tanggal === '' || $tanggal === null) {
        $tokens[] = 'FITUR_TANPA_TANGGAL';
    } else {
        $hari_ini     = strtotime(date('Y-m-d'));
        $tgl_target   = strtotime($tanggal);
        $selisih_hari = (int) round(($tgl_target - $hari_ini) / 86400);

        if ($selisih_hari <= 0) {
            $tokens[] = 'FITUR_HARI_INI';
        } elseif ($selisih_hari === 1) {
            $tokens[] = 'FITUR_BESOK';
        } elseif ($selisih_hari <= 3) {
            $tokens[] = 'FITUR_DEKAT';
        } else {
            $tokens[] = 'FITUR_JAUH';
        }
    }

    $tokens[] = ((int)$is_blocker === 1) ? 'FITUR_BLOCKER_YA' : 'FITUR_BLOCKER_TIDAK';

    return $tokens;
}

function prediksi_prioritas_nb($koneksi, $judul, $deskripsi, $tanggal, $is_blocker) {
    $tokens_uji = ekstrak_fitur_tugas($judul, $deskripsi, $tanggal, $is_blocker);
    $kelas_list = array('sangat_penting', 'penting', 'normal');

    $jumlah_dokumen_kelas = array('sangat_penting' => 0, 'penting' => 0, 'normal' => 0);
    $frekuensi_kata       = array('sangat_penting' => array(), 'penting' => array(), 'normal' => array());
    $total_kata_kelas     = array('sangat_penting' => 0, 'penting' => 0, 'normal' => 0);
    $kosakata_unik        = array();

    $query = mysqli_query($koneksi, "SELECT teks_fitur, label FROM dataset_training");
    $total_semua_dokumen = 0;

    if ($query) {
        while ($row = mysqli_fetch_assoc($query)) {
            $label = $row['label'];
            if (!isset($jumlah_dokumen_kelas[$label])) continue;

            $jumlah_dokumen_kelas[$label]++;
            $total_semua_dokumen++;

            $kata_latih = explode(' ', trim($row['teks_fitur']));
            for ($i = 0; $i < count($kata_latih); $i++) {
                $token = trim($kata_latih[$i]);
                if ($token === '') continue;

                if (!isset($frekuensi_kata[$label][$token])) {
                    $frekuensi_kata[$label][$token] = 0;
                }
                $frekuensi_kata[$label][$token]++;
                $total_kata_kelas[$label]++;
                $kosakata_unik[$token] = true;
            }
        }
    }

    if ($total_semua_dokumen === 0) {
        return 'normal';
    }

    $jumlah_kosakata = count($kosakata_unik);
    $kelas_terbaik   = 'normal';
    $skor_tertinggi  = -INF;

    for ($c = 0; $c < count($kelas_list); $c++) {
        $kelas      = $kelas_list[$c];
        $prob_kelas = ($jumlah_dokumen_kelas[$kelas] + 1) / ($total_semua_dokumen + count($kelas_list));
        $skor_log   = log($prob_kelas);

        for ($t = 0; $t < count($tokens_uji); $t++) {
            $token      = $tokens_uji[$t];
            $kemunculan = isset($frekuensi_kata[$kelas][$token]) ? $frekuensi_kata[$kelas][$token] : 0;
            $prob_token = ($kemunculan + 1) / ($total_kata_kelas[$kelas] + $jumlah_kosakata);
            $skor_log  += log($prob_token);
        }

        if ($skor_log > $skor_tertinggi) {
            $skor_tertinggi = $skor_log;
            $kelas_terbaik  = $kelas;
        }
    }

    return $kelas_terbaik;
}

function latih_ulang_dari_koreksi($koneksi, $judul, $deskripsi, $tanggal, $is_blocker, $label_baru) {
    $tokens     = ekstrak_fitur_tugas($judul, $deskripsi, $tanggal, $is_blocker);
    $teks_fitur = implode(' ', $tokens);

    $stmt_cek = mysqli_prepare($koneksi, "SELECT id FROM dataset_training WHERE teks_fitur = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_cek, "s", $teks_fitur);
    mysqli_stmt_execute($stmt_cek);
    $res_cek   = mysqli_stmt_get_result($stmt_cek);
    $sudah_ada = mysqli_fetch_assoc($res_cek);
    mysqli_stmt_close($stmt_cek);

    if ($sudah_ada) {
        $id_latih = (int)$sudah_ada['id'];
        $stmt_upd = mysqli_prepare($koneksi, "UPDATE dataset_training SET label = ?, sumber = 'koreksi_user' WHERE id = ?");
        mysqli_stmt_bind_param($stmt_upd, "si", $label_baru, $id_latih);
        mysqli_stmt_execute($stmt_upd);
        mysqli_stmt_close($stmt_upd);
    } else {
        $stmt_ins = mysqli_prepare($koneksi, "INSERT INTO dataset_training (teks_fitur, label, sumber) VALUES (?, ?, 'koreksi_user')");
        mysqli_stmt_bind_param($stmt_ins, "ss", $teks_fitur, $label_baru);
        mysqli_stmt_execute($stmt_ins);
        mysqli_stmt_close($stmt_ins);
    }
}
?>