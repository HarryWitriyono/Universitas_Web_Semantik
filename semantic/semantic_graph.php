
<?php

/**
 * ==========================================================
 * SEMANTIC KNOWLEDGE GRAPH
 * SIM MAHASISWA - WEB SEMANTIK
 * ==========================================================
 */

require_once __DIR__ . '/sparql_client.php';

function sg_e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Mengambil NPM
$npm = trim($_GET['npm'] ?? '');

$nodes = [];
$edges = [];
$mahasiswa = null;
$error = '';

if ($npm === '') {

    $error = 'NPM mahasiswa belum diberikan.';

} else {

    try {

        // Membentuk literal SPARQL
        $literal = json_encode(
            $npm,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );

        if ($literal === false) {
            throw new RuntimeException(
                'NPM tidak dapat diproses.'
            );
        }

        // Query Knowledge Graph
        $query = '
            PREFIX sim:
            <http://localhost/simmahasiswa/ontology#>

            SELECT
                ?m ?npm ?nama
                ?p ?prodi
                ?f ?fakultas
                ?u ?universitas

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

                FILTER(STR(?npm) = ' . $literal . ')
            }

            LIMIT 1
        ';

        $hasil = sparql_select($query);

        if (count($hasil) === 0) {

            $error = 'Data mahasiswa tidak ditemukan dalam RDF Store.';

        } else {

            $row = $hasil[0];

            // Mengambil nilai hasil SPARQL
            $mahasiswa = [
                'npm' => $row['npm']['value'],
                'nama' => $row['nama']['value']
            ];

            // Membentuk Nodes
            $nodes = [

                [
                    'id' => $row['m']['value'],
                    'label' => $row['nama']['value'],
                    'group' => 'mahasiswa',
                    'title' => 'Mahasiswa: ' .
                               $row['nama']['value'] .
                               "\nNPM: " .
                               $row['npm']['value']
                ],

                [
                    'id' => $row['p']['value'],
                    'label' => $row['prodi']['value'],
                    'group' => 'prodi',
                    'title' => 'Program Studi: ' .
                               $row['prodi']['value']
                ],

                [
                    'id' => $row['f']['value'],
                    'label' => $row['fakultas']['value'],
                    'group' => 'fakultas',
                    'title' => 'Fakultas: ' .
                               $row['fakultas']['value']
                ],

                [
                    'id' => $row['u']['value'],
                    'label' => $row['universitas']['value'],
                    'group' => 'universitas',
                    'title' => 'Universitas: ' .
                               $row['universitas']['value']
                ]

            ];

            // Membentuk Edges
            $edges = [

                [
                    'from' => $row['m']['value'],
                    'to' => $row['p']['value'],
                    'label' => 'terdaftarPada'
                ],

                [
                    'from' => $row['p']['value'],
                    'to' => $row['f']['value'],
                    'label' => 'bagianDari'
                ],

                [
                    'from' => $row['f']['value'],
                    'to' => $row['u']['value'],
                    'label' => 'bagianDari'
                ]

            ];
        }

    } catch (Throwable $ex) {

        $error = $ex->getMessage();

    }
}

// Mengubah array PHP menjadi JSON aman
$nodesJSON = json_encode(
    $nodes,
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP |
    JSON_UNESCAPED_UNICODE
);

$edgesJSON = json_encode(
    $edges,
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP |
    JSON_UNESCAPED_UNICODE
);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Knowledge Graph - SIM Mahasiswa</title>

<!-- Library vis-network -->
<script src="https://unpkg.com/vis-network/standalone/umd/vis-network.min.js"></script>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    margin: 0;
    padding: 25px;
    color: #333;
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

.info {
    background: #e5f3ff;
    padding: 15px;
    border-radius: 6px;
    margin: 15px 0;
}

.error {
    background: #ffe5e5;
    color: #a00000;
    padding: 15px;
    border-radius: 6px;
}

#knowledgeGraph {
    width: 100%;
    height: 700px;
    border: 1px solid #ddd;
    border-radius: 8px;
    background: #fcfdff;
    margin-top: 20px;
}

.legend {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    margin: 20px 0;
}

.legend span {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 13px;
}

.dot {
    width: 13px;
    height: 13px;
    border-radius: 50%;
    display: inline-block;
}

.btn {
    display: inline-block;
    background: #1769aa;
    color: white;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 5px;
    margin-top: 20px;
}

</style>

</head>

<body>

<div class="container">

    <h2>Semantic Knowledge Graph</h2>

    <p>
        Visualisasi hubungan antarentitas
        SIM Mahasiswa menggunakan RDF Knowledge Graph.
    </p>

    <?php if ($error !== ''): ?>

        <div class="error">
            <?= sg_e($error) ?>
        </div>

    <?php elseif ($mahasiswa !== null): ?>

        <div class="info">

            <strong>Mahasiswa:</strong>
            <?= sg_e($mahasiswa['nama']) ?>

            <br>

            <strong>NPM:</strong>
            <?= sg_e($mahasiswa['npm']) ?>

            <br>

            Jumlah Node: <strong><?= count($nodes) ?></strong>

            <br>

            Jumlah Edge: <strong><?= count($edges) ?></strong>

        </div>

        <h3>Knowledge Graph Visualization</h3>

        <div class="legend">

            <span>
                <i class="dot" style="background:#97c2fc"></i>
                Mahasiswa
            </span>

            <span>
                <i class="dot" style="background:#7be49a"></i>
                Program Studi
            </span>

            <span>
                <i class="dot" style="background:#d0a8f5"></i>
                Fakultas
            </span>

            <span>
                <i class="dot" style="background:#ffd18a"></i>
                Universitas
            </span>

        </div>

        <div id="knowledgeGraph"></div>

        <p>
            <i>
                Petunjuk: Geser node untuk mengatur posisi.
                Arahkan kursor untuk melihat informasi.
                Gunakan scroll untuk zoom.
            </i>
        </p>

        <a
            href="semantic_detail.php?npm=<?= urlencode($mahasiswa['npm']) ?>"
            class="btn">
            Kembali ke Detail Mahasiswa
        </a>

        <script>

        // Data Node dari RDF
        const nodes = new vis.DataSet(
            <?= $nodesJSON ?>
        );

        // Data Edge dari RDF
        const edges = new vis.DataSet(
            <?= $edgesJSON ?>
        );

        // Konfigurasi visualisasi
        const data = {
            nodes: nodes,
            edges: edges
        };

        
const options = {

    // Pengaturan posisi node
    layout: {
        hierarchical: {
            enabled: true,
            direction: 'UD',
            sortMethod: 'directed',
            levelSeparation: 180,
            nodeSpacing: 250,
            treeSpacing: 300,
            blockShifting: true,
            edgeMinimization: true,
            parentCentralization: true
        }
    },

    nodes: {
        shape: 'box',
        margin: 20,
        widthConstraint: {
            maximum: 300
        },
        font: {
            size: 17,
            face: 'Arial',
            color: '#263238'
        },
        borderWidth: 2
    },

    groups: {

        mahasiswa: {
            color: {
                background: '#97c2fc',
                border: '#3978bd'
            }
        },

        prodi: {
            color: {
                background: '#7be49a',
                border: '#299b50'
            }
        },

        fakultas: {
            color: {
                background: '#d0a8f5',
                border: '#8751bd'
            }
        },

        universitas: {
            color: {
                background: '#ffd18a',
                border: '#d18b24'
            }
        }

    },

    edges: {
        arrows: {
            to: {
                enabled: true,
                scaleFactor: 0.8
            }
        },

        font: {
            size: 13,
            align: 'middle',
            background: '#ffffff',
            strokeWidth: 3,
            strokeColor: '#ffffff'
        },

        color: {
            color: '#777777',
            highlight: '#1769aa'
        },

        smooth: false
    },

    // Hierarchical layout mengatur posisi node
    // sehingga physics tidak perlu mengacak posisinya.
    physics: {
        enabled: false
    },

    interaction: {
        hover: true,
        dragNodes: true,
        dragView: true,
        zoomView: true,
        navigationButtons: true,
        keyboard: true
    }

};


        // Membuat Knowledge Graph
        const container = document.getElementById(
            'knowledgeGraph'
        );

        const network = new vis.Network(
            container,
            data,
            options
        );

        </script>

    <?php endif; ?>

</div>

</body>
</html>
