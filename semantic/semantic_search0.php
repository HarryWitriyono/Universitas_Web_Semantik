
<?php

/**
 * ==========================================================
 * SEMANTIC SEARCH
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 * Pencarian berdasarkan:
 * 1. Nama mahasiswa
 * 2. NPM
 * 3. Program studi
 * 4. Fakultas
 * 5. Universitas
 *
 * Sumber data: Apache Jena Fuseki
 * Query       : SPARQL
 * ==========================================================
 */

require_once __DIR__ . '/sparql_client.php';

// Fungsi keamanan output HTML
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Mengambil keyword pencarian
$keyword = trim($_GET['keyword'] ?? '');

$hasil = [];
$error = '';
$jumlah = 0;

// Jika pengguna melakukan pencarian
if ($keyword !== '') {

    try {

        // Mengubah keyword menjadi literal SPARQL yang aman
        $literal = json_encode(
            $keyword,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );

        if ($literal === false) {
            throw new RuntimeException(
                'Keyword gagal diproses.'
            );
        }

        // Query SPARQL
        $query = '
            PREFIX sim:
            <http://localhost/simmahasiswa/ontology#>

            SELECT DISTINCT
                ?npm
                ?nama
                ?prodi
                ?fakultas
                ?universitas

            WHERE {

                ?m a sim:Mahasiswa ;
                   sim:npm ?npm ;
                   sim:nama ?nama ;
                   sim:terdaftarPada ?p .

                ?p sim:namaProgramStudi ?prodi ;
                   sim:bagianDari ?f .

                ?f sim:namaFakultas ?fakultas ;
                   sim:bagianDari ?u .

                ?u sim:namaUniversitas ?universitas .

                FILTER (
                    CONTAINS(
                        LCASE(STR(?nama)),
                        LCASE(' . $literal . ')
                    )

                    ||

                    CONTAINS(
                        STR(?npm),
                        ' . $literal . '
                    )

                    ||

                    CONTAINS(
                        LCASE(STR(?prodi)),
                        LCASE(' . $literal . ')
                    )

                    ||

                    CONTAINS(
                        LCASE(STR(?fakultas)),
                        LCASE(' . $literal . ')
                    )

                    ||

                    CONTAINS(
                        LCASE(STR(?universitas)),
                        LCASE(' . $literal . ')
                    )
                )
            }

            ORDER BY ?nama
            LIMIT 100
        ';

        // Mengirim query ke Fuseki
        $hasil = sparql_select($query);

        $jumlah = count($hasil);

    } catch (Throwable $ex) {

        $error = $ex->getMessage();

    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Semantic Search - SIM Mahasiswa</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    margin: 0;
    padding: 25px;
}

.container {
    max-width: 1150px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
}

h2 {
    color: #174b7a;
}

.search-box {
    display: flex;
    gap: 10px;
    margin: 20px 0;
}

.search-box input {
    flex: 1;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button {
    padding: 12px 22px;
    border: none;
    background: #1769aa;
    color: white;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #104d80;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th, td {
    border: 1px solid #ddd;
    padding: 11px;
    text-align: left;
}

th {
    background: #1769aa;
    color: white;
}

tr:nth-child(even) {
    background: #f2f6fa;
}

.info {
    background: #e5f3ff;
    padding: 12px;
    border-radius: 5px;
    margin-top: 15px;
}

.success {
    color: green;
}

.error {
    color: red;
}

.empty {
    padding: 20px;
    background: #fff3cd;
    margin-top: 15px;
}

@media(max-width: 800px) {
    .container {
        overflow-x: auto;
    }

    table {
        min-width: 850px;
    }
}

</style>

</head>

<body>

<div class="container">

    <h2>Semantic Search SIM Mahasiswa</h2>

    <p>
        Pencarian mahasiswa menggunakan
        RDF, Knowledge Graph dan SPARQL.
    </p>

    <form method="GET">

        <div class="search-box">

            <input
                type="text"
                name="keyword"
                placeholder="Masukkan nama, NPM, prodi, fakultas..."
                value="<?= e($keyword) ?>"
                required
            >

            <button type="submit">
                Cari Semantik
            </button>

        </div>

    </form>

    <?php if ($error !== ''): ?>

        <div class="error">
            <strong>Terjadi kesalahan:</strong>
            <?= e($error) ?>
        </div>

    <?php elseif ($keyword !== ''): ?>

        <div class="info">

            Kata kunci:
            <strong><?= e($keyword) ?></strong>
            <br>

            Jumlah hasil pencarian:
            <strong><?= $jumlah ?></strong>

        </div>

        <?php if ($jumlah > 0): ?>

            <table>

                <thead>

                    <tr>
                        <th>No</th>
                        <th>NPM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Program Studi</th>
                        <th>Fakultas</th>
                        <th>Universitas</th>
                    </tr>

                </thead>

                <tbody>

                    <?php $no = 1; ?>

                    <?php foreach ($hasil as $row): ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>
                            <?= e($row['npm']['value']) ?>
                        </td>

                        <td>
                            <a href="semantic_detail.php?npm=<?= urlencode($row['npm']['value']) ?>"
       style="color:#1769aa;
              font-weight:bold;
              text-decoration:none;">

        <?= e($row['nama']['value']) ?>

    </a>
                        </td>

                        <td>
                            <?= e($row['prodi']['value']) ?>
                        </td>

                        <td>
                            <?= e($row['fakultas']['value']) ?>
                        </td>

                        <td>
                            <?= e($row['universitas']['value']) ?>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">
                Data tidak ditemukan dalam RDF Store.
            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>
