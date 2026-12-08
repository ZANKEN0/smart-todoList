<?php
function bandingkan_tugas($a, $b) {
    // Level 1: Tingkat kepentingan (Sangat Penting -> Penting -> Normal)
    $urutan = array('sangat_penting' => 1, 'penting' => 2, 'normal' => 3);
    $val_a  = isset($urutan[$a['prioritas']]) ? $urutan[$a['prioritas']] : 3;
    $val_b  = isset($urutan[$b['prioritas']]) ? $urutan[$b['prioritas']] : 3;
    if ($val_a !== $val_b) {
        return ($val_a < $val_b) ? -1 : 1;
    }

    // Level 2: Tenggat tanggal terdekat (tugas bertanggal didahulukan atas tanpa tanggal)
    $tgl_a = ($a['tanggal'] === '' || $a['tanggal'] === null) ? '9999-12-31' : $a['tanggal'];
    $tgl_b = ($b['tanggal'] === '' || $b['tanggal'] === null) ? '9999-12-31' : $b['tanggal'];
    if ($tgl_a !== $tgl_b) {
        return strcmp($tgl_a, $tgl_b);
    }

    // Level 3: Tugas Blocker (is_blocker = 1 didahulukan)
    if ((int)$a['is_blocker'] !== (int)$b['is_blocker']) {
        return ((int)$a['is_blocker'] > (int)$b['is_blocker']) ? -1 : 1;
    }

    return 0;
}

function ambil_rekomendasi_kerja($todos, $batas = 3) {
    $tugas_aktif = array();
    for ($i = 0; $i < count($todos); $i++) {
        if ($todos[$i]['status'] !== 'selesai') {
            $tugas_aktif[] = $todos[$i];
        }
    }

    usort($tugas_aktif, 'bandingkan_tugas');
    return array_slice($tugas_aktif, 0, $batas);
}
?>