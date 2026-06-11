<?php
require_once __DIR__ . '/config.php';

// =============================================
// FUNGSI PERHITUNGAN AHP
// =============================================

/**
 * Hitung bobot prioritas dari matriks perbandingan berpasangan
 * Return: ['weights'=>[], 'lambda'=>float, 'CI'=>float, 'CR'=>float, 'konsisten'=>bool]
 */
function hitungAHP($matrix) {
    $n = count($matrix);
    if ($n < 2) return null;

    // Jumlah kolom
    $colSum = array_fill(0, $n, 0);
    for ($i = 0; $i < $n; $i++)
        for ($j = 0; $j < $n; $j++)
            $colSum[$j] += $matrix[$i][$j];

    // Normalisasi dan hitung bobot (rata-rata baris)
    $weights = [];
    for ($i = 0; $i < $n; $i++) {
        $rowSum = 0;
        for ($j = 0; $j < $n; $j++)
            $rowSum += ($colSum[$j] > 0) ? $matrix[$i][$j] / $colSum[$j] : 0;
        $weights[$i] = $rowSum / $n;
    }

    // Hitung lambda max
    $lambdaVals = [];
    for ($i = 0; $i < $n; $i++) {
        $val = 0;
        for ($j = 0; $j < $n; $j++)
            $val += $matrix[$i][$j] * $weights[$j];
        $lambdaVals[$i] = ($weights[$i] > 0) ? $val / $weights[$i] : 0;
    }
    $lambda = array_sum($lambdaVals) / $n;

    // CI dan CR
    $CI = ($n > 1) ? ($lambda - $n) / ($n - 1) : 0;
    $RI = getRI($n);
    $CR = ($RI > 0) ? $CI / $RI : 0;
    $konsisten = ($CR <= 0.1);

    return [
        'weights'    => $weights,
        'lambda'     => $lambda,
        'CI'         => $CI,
        'CR'         => $CR,
        'RI'         => $RI,
        'konsisten'  => $konsisten,
        'n'          => $n,
        'colSum'     => $colSum,
    ];
}

/**
 * Ambil matriks kuesioner kriteria dari DB untuk satu responden
 */
function getMatriksKriteria($periode_id, $responden_id) {
    $db = getDB();
    $kriteria = getKriteriaAktif();
    $n = count($kriteria);
    $ids = array_column($kriteria, 'id');
    $indexMap = array_flip($ids);

    // Init matriks identitas
    $matrix = [];
    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++)
            $matrix[$i][$j] = ($i === $j) ? 1.0 : 0.0;
    }

    $stmt = $db->prepare("SELECT kriteria_i, kriteria_j, nilai FROM kuesioner_kriteria WHERE periode_id=? AND responden_id=?");
    $stmt->bind_param('ii', $periode_id, $responden_id);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $i = $indexMap[$row['kriteria_i']] ?? null;
        $j = $indexMap[$row['kriteria_j']] ?? null;
        if ($i !== null && $j !== null) {
            $matrix[$i][$j] = (float)$row['nilai'];
            if ($i !== $j)
                $matrix[$j][$i] = 1 / (float)$row['nilai'];
        }
    }
    $stmt->close();
    return $matrix;
}

/**
 * Hitung bobot gabungan (GeoMean) dari semua responden konsisten
 */
function hitungBobotGabungan($periode_id) {
    $db = getDB();
    $kriteria = getKriteriaAktif();
    $n = count($kriteria);

    // Ambil semua responden yang sudah mengisi
    $responden = getRespondenYangMengisi($periode_id, 'kriteria');
    if (empty($responden)) return null;

    $allWeights = [];
    $crList = [];

    foreach ($responden as $r) {
        $matrix = getMatriksKriteria($periode_id, $r['id']);
        $result = hitungAHP($matrix);
        if ($result && $result['konsisten']) {
            $allWeights[] = $result['weights'];
            $crList[$r['id']] = $result['CR'];
        }
    }

    if (empty($allWeights)) return null;

    // GeoMean
    $m = count($allWeights);
    $geoWeights = [];
    for ($i = 0; $i < $n; $i++) {
        $product = 1.0;
        foreach ($allWeights as $w)
            $product *= $w[$i];
        $geoWeights[$i] = pow($product, 1/$m);
    }

    // Normalisasi
    $total = array_sum($geoWeights);
    $finalWeights = [];
    for ($i = 0; $i < $n; $i++)
        $finalWeights[$i] = ($total > 0) ? $geoWeights[$i] / $total : 0;

    return [
        'weights'     => $finalWeights,
        'crList'      => $crList,
        'jumlahValid' => $m,
        'kriteria'    => $kriteria,
    ];
}

/**
 * Hitung bobot alternatif per kriteria (GeoMean semua responden)
 */
function hitungBobotAlternatifPerKriteria($periode_id, $kriteria_id) {
    $db = getDB();
    $alternatif = getAlternatifAktif();
    $n = count($alternatif);
    $ids = array_column($alternatif, 'id');
    $indexMap = array_flip($ids);

    $responden = getRespondenYangMengisi($periode_id, 'alternatif', $kriteria_id);
    if (empty($responden)) return null;

    $allWeights = [];

    foreach ($responden as $r) {
        // Bangun matriks
        $matrix = [];
        for ($i = 0; $i < $n; $i++)
            for ($j = 0; $j < $n; $j++)
                $matrix[$i][$j] = ($i === $j) ? 1.0 : 0.0;

        $stmt = $db->prepare("SELECT alternatif_i, alternatif_j, nilai FROM kuesioner_alternatif WHERE periode_id=? AND responden_id=? AND kriteria_id=?");
        $stmt->bind_param('iii', $periode_id, $r['id'], $kriteria_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $i = $indexMap[$row['alternatif_i']] ?? null;
            $j = $indexMap[$row['alternatif_j']] ?? null;
            if ($i !== null && $j !== null) {
                $matrix[$i][$j] = (float)$row['nilai'];
                if ($i !== $j) $matrix[$j][$i] = 1 / (float)$row['nilai'];
            }
        }
        $stmt->close();

        $result = hitungAHP($matrix);
        if ($result && $result['konsisten'])
            $allWeights[] = $result['weights'];
    }

    if (empty($allWeights)) return null;

    $m = count($allWeights);
    $geoWeights = [];
    for ($i = 0; $i < $n; $i++) {
        $product = 1.0;
        foreach ($allWeights as $w) $product *= max($w[$i], 1e-10);
        $geoWeights[$i] = pow($product, 1/$m);
    }
    $total = array_sum($geoWeights);
    $finalWeights = [];
    for ($i = 0; $i < $n; $i++)
        $finalWeights[$i] = ($total > 0) ? $geoWeights[$i] / $total : 0;

    return $finalWeights;
}

// =============================================
// FUNGSI PERHITUNGAN TOPSIS
// =============================================

/**
 * Hitung TOPSIS lengkap dan simpan ke DB
 */
function hitungTOPSIS($periode_id) {
    $db = getDB();
    $kriteria = getKriteriaAktif();
    $alternatif = getAlternatifAktif();
    $nK = count($kriteria);
    $nA = count($alternatif);

    // 1. Dapatkan bobot kriteria dari AHP gabungan
    $bobotResult = hitungBobotGabungan($periode_id);
    if (!$bobotResult) return ['error' => 'Bobot kriteria belum dapat dihitung (tidak ada responden konsisten)'];
    $wKriteria = $bobotResult['weights'];

// 2. Bangun matriks keputusan X dari rata-rata penilaian responden
    $X = [];

    for ($i = 0; $i < $nA; $i++) {

        $X[$i] = [];

        for ($j = 0; $j < $nK; $j++) {

            $stmt = $db->prepare("
                SELECT AVG(nilai)
                FROM penilaian_alternatif
                WHERE periode_id = ?
                AND alternatif_id = ?
                AND kriteria_id = ?
            ");

            $stmt->bind_param(
                "iii",
                $periode_id,
                $alternatif[$i]['id'],
                $kriteria[$j]['id']
            );

            $stmt->execute();

            $nilai = $stmt->get_result()->fetch_row()[0];

            $stmt->close();

            $X[$i][$j] = $nilai !== null
                ? (float)$nilai
                : 0;
        }
    }
    // 3. Normalisasi: rij = xij / sqrt(sum(xij^2))
    $R = [];
    for ($j = 0; $j < $nK; $j++) {
        $sumSq = 0;
        for ($i = 0; $i < $nA; $i++) $sumSq += $X[$i][$j] ** 2;
        $sqrt = sqrt($sumSq);
        for ($i = 0; $i < $nA; $i++)
            $R[$i][$j] = ($sqrt > 0) ? $X[$i][$j] / $sqrt : 0;
    }

    // 4. Normalisasi terbobot: vij = wi * rij
    $V = [];
    for ($i = 0; $i < $nA; $i++)
        for ($j = 0; $j < $nK; $j++)
            $V[$i][$j] = $wKriteria[$j] * $R[$i][$j];

    // 5. Solusi ideal positif (A+) dan negatif (A-)
    $Aplus = [];
    $Aminus = [];
    for ($j = 0; $j < $nK; $j++) {
        $col = array_column($V, $j);
        $jenis = $kriteria[$j]['jenis'] ?? 'benefit';
        if ($jenis === 'benefit') {
            $Aplus[$j]  = max($col);
            $Aminus[$j] = min($col);
        } else {
            $Aplus[$j]  = min($col);
            $Aminus[$j] = max($col);
        }
    }

    // 6. Hitung jarak D+ dan D-
    $Dplus = [];
    $Dminus = [];
    for ($i = 0; $i < $nA; $i++) {
        $sumPlus = 0; $sumMinus = 0;
        for ($j = 0; $j < $nK; $j++) {
            $sumPlus  += ($V[$i][$j] - $Aplus[$j])  ** 2;
            $sumMinus += ($V[$i][$j] - $Aminus[$j]) ** 2;
        }
        $Dplus[$i]  = sqrt($sumPlus);
        $Dminus[$i] = sqrt($sumMinus);
    }

    // 7. Nilai preferensi Ci
    $Ci = [];
    for ($i = 0; $i < $nA; $i++) {
        $denom = $Dplus[$i] + $Dminus[$i];
        $Ci[$i] = ($denom > 0) ? $Dminus[$i] / $denom : 0;
    }

    // 8. Ranking
    $rankData = [];
    for ($i = 0; $i < $nA; $i++)
        $rankData[$i] = ['index' => $i, 'Ci' => $Ci[$i]];
    usort($rankData, fn($a, $b) => $b['Ci'] <=> $a['Ci']);

    $peringkat = [];
    foreach ($rankData as $rank => $d)
        $peringkat[$d['index']] = $rank + 1;

    // 9. Simpan ke database
    $db->query("DELETE FROM hasil_perhitungan WHERE periode_id = $periode_id");
    $db->query("DELETE FROM bobot_kriteria WHERE periode_id = $periode_id");

    // Simpan bobot kriteria
    for ($j = 0; $j < $nK; $j++) {
        $stmt = $db->prepare("INSERT INTO bobot_kriteria (periode_id, kriteria_id, bobot) VALUES (?,?,?)");
        $stmt->bind_param('iid', $periode_id, $kriteria[$j]['id'], $wKriteria[$j]);
        $stmt->execute();
        $stmt->close();
    }

    // Simpan hasil TOPSIS
    for ($i = 0; $i < $nA; $i++) {
        $stmt = $db->prepare("INSERT INTO hasil_perhitungan (periode_id, alternatif_id, nilai_ci, d_plus, d_minus, peringkat) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('iidddi', $periode_id, $alternatif[$i]['id'], $Ci[$i], $Dplus[$i], $Dminus[$i], $peringkat[$i]);
        $stmt->execute();
        $stmt->close();
    }

    return [
    'X'        => $X,
    'R'        => $R,
    'V'        => $V,
    'Aplus'    => $Aplus,
    'Aminus'   => $Aminus,
    'Dplus'    => $Dplus,
    'Dminus'   => $Dminus,
    'Ci'       => $Ci,
    'peringkat'=> $peringkat,
    'kriteria' => $kriteria,
    'alternatif'=> $alternatif,
    'wKriteria'=> $wKriteria,

    'bobotInfo' => [
        'jumlahValid' => $bobotResult['jumlahValid'] ?? 0,
        'jumlahTotal' => count(getRespondenYangMengisi($periode_id,'kriteria'))
    ]
];
}

// =============================================
// HELPER DB
// =============================================
function getKriteriaAktif() {
    $db = getDB();
    $res = $db->query("SELECT * FROM kriteria WHERE aktif=1 ORDER BY urutan ASC");
    return $res->fetch_all(MYSQLI_ASSOC);
}

function getAlternatifAktif() {
    $db = getDB();
    $res = $db->query("SELECT * FROM alternatif WHERE status='aktif' ORDER BY kode ASC");
    return $res->fetch_all(MYSQLI_ASSOC);
}

function getAllResponden() {
    $db = getDB();
    $res = $db->query("SELECT * FROM users WHERE role='responden' AND aktif=1 ORDER BY nama ASC");
    return $res->fetch_all(MYSQLI_ASSOC);
}

function getRespondenYangMengisi($periode_id, $tipe = 'kriteria', $kriteria_id = null) {
    $db = getDB();
    if ($tipe === 'kriteria') {
        $stmt = $db->prepare("SELECT DISTINCT u.* FROM users u INNER JOIN kuesioner_kriteria k ON u.id=k.responden_id WHERE k.periode_id=? AND u.aktif=1");
        $stmt->bind_param('i', $periode_id);
    } else {
        $stmt = $db->prepare("SELECT DISTINCT u.* FROM users u INNER JOIN kuesioner_alternatif k ON u.id=k.responden_id WHERE k.periode_id=? AND k.kriteria_id=? AND u.aktif=1");
        $stmt->bind_param('ii', $periode_id, $kriteria_id);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $data;
}

function getPeriodeAktif() {
    $db = getDB();
    $res = $db->query("SELECT * FROM periode WHERE status='aktif' ORDER BY id DESC LIMIT 1");
    return $res->fetch_assoc();
}

function sudahIsiKuesionerKriteria($periode_id, $responden_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM kuesioner_kriteria WHERE periode_id=? AND responden_id=?");
    $stmt->bind_param('ii', $periode_id, $responden_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row['total'] > 0;
}

function sudahIsiKuesionerAlternatif($periode_id, $responden_id, $kriteria_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM kuesioner_alternatif WHERE periode_id=? AND responden_id=? AND kriteria_id=?");
    $stmt->bind_param('iii', $periode_id, $responden_id, $kriteria_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row['total'] > 0;
}

function getProgressPenilaian($periodeId, $respondenId)
{
    $db = getDB();

    // jumlah penilaian yang sudah diisi
    $stmt = $db->prepare("
        SELECT COUNT(*)
        FROM penilaian_alternatif
        WHERE periode_id = ?
        AND responden_id = ?
    ");

    $stmt->bind_param("ii", $periodeId, $respondenId);
    $stmt->execute();
    $isi = $stmt->get_result()->fetch_row()[0];
    $stmt->close();

    // total yang seharusnya diisi
    $jumlahAlternatif = $db->query("
        SELECT COUNT(*)
        FROM alternatif
        WHERE status ='aktif'
    ")->fetch_row()[0];

    $jumlahKriteria = $db->query("
        SELECT COUNT(*)
        FROM kriteria
        WHERE aktif = 1
    ")->fetch_row()[0];

    return [
        'isi'   => (int)$isi,
        'total' => (int)($jumlahAlternatif * $jumlahKriteria)
    ];
}

function sudahIsiPenilaian($periodeId, $respondenId)
{
    $db = getDB();

    $stmt = $db->prepare("
        SELECT COUNT(*) as total
        FROM penilaian_alternatif
        WHERE periode_id = ?
        AND responden_id = ?
    ");

    $stmt->bind_param("ii", $periodeId, $respondenId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return ($row['total'] ?? 0) > 0;
}