<?php
/**
 * UMB Semantic Search
 * Antarmuka pencarian bahasa Indonesia berbasis RDF dan SPARQL.
 */
require_once __DIR__ . '/sparql_client.php';
require_once __DIR__ . '/semantic_query_processor.php';

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$question = trim($_GET['q'] ?? '');
$rows = [];
$error = '';
$plan = null;

if ($question !== '') {
    try {
        $plan = semantic_build_query($question);
        $rows = sparql_select($plan['query']);
    } catch (Throwable $e) {
        // Detail teknis dicatat di log server; jangan tampilkan konfigurasi internal ke pengguna.
        error_log('UMB Semantic Search: ' . $e->getMessage());
        $error = 'Pencarian belum dapat diproses. Periksa koneksi PHP ke Apache Jena Fuseki dan log server.';
    }
}

function cell_value(array $row, string $key): string
{
    return isset($row[$key]['value']) ? (string) $row[$key]['value'] : '';
}

function answer_summary(array $plan, array $rows): string
{
    $n = count($rows);
    switch ($plan['type']) {
        case 'jumlah_per_prodi':
            return 'Ditemukan ' . $n . ' kelompok program studi. Angka pada setiap baris menunjukkan jumlah mahasiswa dalam kelompok tersebut.';
        case 'prodi_fakultas':
            return 'Ditemukan ' . $n . ' program studi yang terhubung dengan fakultas yang ditanyakan.';
        case 'mahasiswa_fakultas':
            return 'Ditemukan ' . $n . ' mahasiswa aktif yang terhubung dengan fakultas yang ditanyakan melalui program studi.';
        case 'mahasiswa_prodi':
            return 'Ditemukan ' . $n . ' mahasiswa yang terdaftar pada program studi yang ditanyakan.';
        case 'mahasiswa_satu_fakultas':
            return 'Ditemukan ' . $n . ' mahasiswa lain yang berada dalam fakultas yang sama dengan mahasiswa acuan.';
        default:
            return 'Ditemukan ' . $n . ' hasil berdasarkan pencocokan properti RDF.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>UMB Semantic Search - SIM Mahasiswa</title>
<style>
:root{--blue:#175b91;--blue2:#0e416d;--bg:#f3f6fa;--line:#dce4ec;--muted:#64748b;--green:#16834a}
*{box-sizing:border-box}
body{margin:0;padding:28px 16px;background:var(--bg);font-family:Arial,sans-serif;color:#243447}
.container{max-width:1100px;margin:auto;background:#fff;border-radius:14px;padding:30px;box-shadow:0 5px 24px rgba(25,55,90,.07)}
.header{text-align:center;margin-bottom:26px}
.header h1{color:var(--blue);margin:0 0 8px;font-size:27px}
.header p{color:var(--muted);margin:0}
.tag{display:inline-block;margin-top:13px;padding:6px 11px;background:#e8f3fc;color:var(--blue);border-radius:30px;font-size:12px}
.search{display:flex;gap:10px;margin:24px 0 12px}
.search input{flex:1;min-width:0;padding:15px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px}
button{border:0;border-radius:8px;padding:0 22px;background:var(--blue);color:#fff;font-weight:bold;cursor:pointer}
button:hover{background:var(--blue2)}
.examples{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px}
.examples button{background:#edf4fa;color:#285779;padding:8px 11px;font-size:12px;font-weight:normal}
.panel{border:1px solid var(--line);border-radius:10px;padding:18px;margin-top:18px}
.panel h2{font-size:18px;color:var(--blue);margin:0 0 10px}
.muted{color:var(--muted);font-size:13px;line-height:1.6}
.answer{background:#edf8f1;border-left:4px solid var(--green);padding:14px;border-radius:6px;margin:15px 0;line-height:1.5}
table{width:100%;border-collapse:collapse;margin-top:14px;font-size:14px}
th,td{padding:11px;border:1px solid var(--line);text-align:left}
th{background:#edf4fa;color:#244b6b}
tr:nth-child(even){background:#f8fafc}
.empty,.error{padding:14px;border-radius:7px;margin-top:16px}
.empty{background:#fff7df;color:#795b12}.error{background:#fff0f0;color:#a12626}
details{margin-top:16px}summary{cursor:pointer;color:var(--blue);font-weight:bold}
pre{white-space:pre-wrap;overflow-wrap:anywhere;background:#f6f8fa;padding:14px;border-radius:8px;font-size:12px}
@media(max-width:700px){.container{padding:20px}.search{flex-direction:column}.search button{padding:14px}table{font-size:12px}th,td{padding:8px}}
</style>
</head>
<body>
<main class="container">
  <header class="header">
    <h1>UMB Semantic Search</h1>
    <p>Pencarian pengetahuan SIM Mahasiswa menggunakan RDF Knowledge Graph dan SPARQL</p>
    <span class="tag">Rule-based Semantic Query Processor</span>
  </header>

  <form method="get" action="">
    <div class="search">
      <input type="text" name="q" value="<?= h($question) ?>"
        placeholder="Contoh: Siapa saja mahasiswa aktif di Fakultas Teknik?"
        aria-label="Pertanyaan pencarian" required>
      <button type="submit">Tanyakan</button>
    </div>
  </form>

  <div class="muted"><strong>Coba pertanyaan berikut:</strong></div>
  <div class="examples">
    <?php
    $samples = [
      'Siapa saja mahasiswa aktif di Fakultas Teknik?',
      'Tampilkan mahasiswa Program Studi Teknik Informatika',
      'Program studi apa saja di Fakultas Teknik?',
      'Berapa jumlah mahasiswa setiap program studi?',
      'Siapa yang satu fakultas dengan Andre Kurniawan?'
    ];
    foreach ($samples as $sample):
    ?>
      <button type="button" onclick="document.querySelector('[name=q]').value=<?= h(json_encode($sample, JSON_UNESCAPED_UNICODE)) ?>;document.querySelector('form').submit();">
        <?= h($sample) ?>
      </button>
    <?php endforeach; ?>
  </div>

  <?php if ($error !== ''): ?>
    <div class="error"><?= h($error) ?></div>
  <?php elseif ($plan !== null): ?>
    <section class="panel">
      <h2><?= h($plan['title']) ?></h2>
      <div class="muted">Pertanyaan: <strong><?= h($question) ?></strong></div>
      <div class="answer">
        <strong>Jawaban sistem</strong><br>
        <?= h(answer_summary($plan, $rows)) ?>
      </div>
      <p class="muted"><?= h($plan['description']) ?></p>

      <?php if (count($rows) > 0): ?>
        <div style="overflow-x:auto">
        <table>
          <thead><tr>
          <?php if ($plan['type'] === 'jumlah_per_prodi'): ?>
            <th>No.</th><th>Program Studi</th><th>Jumlah Mahasiswa</th>
          <?php elseif ($plan['type'] === 'prodi_fakultas'): ?>
            <th>No.</th><th>Kode</th><th>Program Studi</th><th>Jenjang</th><th>Fakultas</th>
          <?php else: ?>
            <th>No.</th><th>NPM</th><th>Nama Mahasiswa</th><th>Status</th><th>Program Studi</th><th>Fakultas</th>
          <?php endif; ?>
          </tr></thead>
          <tbody>
          <?php foreach ($rows as $i => $row): ?>
            <tr>
            <?php if ($plan['type'] === 'jumlah_per_prodi'): ?>
              <td><?= $i + 1 ?></td>
              <td><?= h(cell_value($row, 'prodi')) ?></td>
              <td><strong><?= h(cell_value($row, 'jumlah')) ?></strong></td>
            <?php elseif ($plan['type'] === 'prodi_fakultas'): ?>
              <td><?= $i + 1 ?></td>
              <td><?= h(cell_value($row, 'kode')) ?></td>
              <td><?= h(cell_value($row, 'prodi')) ?></td>
              <td><?= h(cell_value($row, 'jenjang')) ?></td>
              <td><?= h(cell_value($row, 'fakultas')) ?></td>
            <?php else: ?>
              <td><?= $i + 1 ?></td>
              <td><?= h(cell_value($row, 'npm')) ?></td>
              <td>
                <?php $npm = cell_value($row, 'npm'); ?>
                <?php if ($npm !== ''): ?>
                  <a href="semantic_detail.php?npm=<?= rawurlencode($npm) ?>"><?= h(cell_value($row, 'nama')) ?></a>
                <?php else: ?>
                  <?= h(cell_value($row, 'nama')) ?>
                <?php endif; ?>
              </td>
              <td><?= h(cell_value($row, 'status')) ?></td>
              <td><?= h(cell_value($row, 'prodi')) ?></td>
              <td><?= h(cell_value($row, 'fakultas')) ?></td>
            <?php endif; ?>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      <?php else: ?>
        <div class="empty">Tidak ditemukan data yang sesuai dalam RDF Store. Pastikan data RDF sudah dimuat ke dataset Fuseki.</div>
      <?php endif; ?>

      <details>
        <summary>Lihat SPARQL yang dijalankan</summary>
        <pre><?= h($plan['query']) ?></pre>
      </details>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
