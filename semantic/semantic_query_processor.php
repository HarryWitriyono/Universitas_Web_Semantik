<?php
/**
 * Semantic Query Processor
 * Rule-based natural-language question mapping to SPARQL.
 *
 * Cakupan awal:
 * - Mahasiswa aktif pada fakultas tertentu
 * - Daftar mahasiswa pada program studi tertentu
 * - Program studi pada fakultas tertentu
 * - Jumlah mahasiswa per program studi
 * - Mahasiswa yang satu fakultas dengan mahasiswa tertentu
 * - Pencarian keyword sebagai fallback
 */

function semantic_sparql_literal(string $value): string
{
    $encoded = json_encode(
        $value,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($encoded === false) {
        throw new RuntimeException('Gagal memproses nilai pertanyaan.');
    }

    return $encoded;
}

function semantic_result(string $type, string $title, string $description, string $query): array
{
    return [
        'type' => $type,
        'title' => $title,
        'description' => $description,
        'query' => $query
    ];
}

function semantic_build_query(string $question): array
{
    $q = trim(preg_replace('/\s+/u', ' ', $question));
    $lower = mb_strtolower($q, 'UTF-8');

    $prefix = "PREFIX sim: <http://localhost/simmahasiswa/ontology#>\n";

    // 1. Mahasiswa aktif pada fakultas tertentu
    if (preg_match('/mahasiswa\s+aktif.*?fakultas\s+(.+)$/iu', $q, $m)) {
        $faculty = trim($m[1], " \t\n\r\0\x0B?.!");
        $lit = semantic_sparql_literal($faculty);

        $query = $prefix . "
SELECT DISTINCT ?npm ?nama ?status ?prodi ?fakultas
WHERE {
  ?mahasiswa a sim:Mahasiswa ;
             sim:npm ?npm ;
             sim:nama ?nama ;
             sim:statusMahasiswa ?status ;
             sim:terdaftarPada ?program .
  ?program sim:namaProgramStudi ?prodi ;
           sim:bagianDari ?faculty .
  ?faculty sim:namaFakultas ?fakultas .
  FILTER(LCASE(STR(?status)) = \"aktif\")
  FILTER(CONTAINS(LCASE(STR(?fakultas)), LCASE(" . $lit . ")))
}
ORDER BY ?nama
LIMIT 200";

        return semantic_result(
            'mahasiswa_fakultas',
            'Mahasiswa aktif berdasarkan fakultas',
            'Mesin menelusuri relasi Mahasiswa → terdaftarPada → Program Studi → bagianDari → Fakultas, kemudian memfilter status Aktif.',
            $query
        );
    }

    // 2. Jumlah mahasiswa per program studi
    if (
        preg_match('/jumlah\s+mahasiswa.*(setiap|masing-masing|per)\s+(program\s+studi|prodi)/iu', $q) ||
        preg_match('/jumlah\s+mahasiswa\s+(berdasarkan|menurut)\s+(program\s+studi|prodi)/iu', $q)
    ) {
        $query = $prefix . "
SELECT ?prodi (COUNT(DISTINCT ?mahasiswa) AS ?jumlah)
WHERE {
  ?mahasiswa a sim:Mahasiswa ;
             sim:terdaftarPada ?program .
  ?program sim:namaProgramStudi ?prodi .
}
GROUP BY ?prodi
ORDER BY ?prodi";

        return semantic_result(
            'jumlah_per_prodi',
            'Jumlah mahasiswa setiap program studi',
            'Mesin mengelompokkan mahasiswa melalui relasi terdaftarPada dan menghitung setiap kelompok program studi.',
            $query
        );
    }

    // 3. Program studi yang berada di bawah fakultas tertentu
    if (preg_match('/program\s+studi.*?fakultas\s+(.+)$/iu', $q, $m)) {
        $faculty = trim($m[1], " \t\n\r\0\x0B?.!");
        $lit = semantic_sparql_literal($faculty);

        $query = $prefix . "
SELECT DISTINCT ?kode ?prodi ?jenjang ?fakultas
WHERE {
  ?program a sim:ProgramStudi ;
           sim:kodeProgramStudi ?kode ;
           sim:namaProgramStudi ?prodi ;
           sim:jenjang ?jenjang ;
           sim:bagianDari ?faculty .
  ?faculty sim:namaFakultas ?fakultas .
  FILTER(CONTAINS(LCASE(STR(?fakultas)), LCASE(" . $lit . ")))
}
ORDER BY ?prodi";

        return semantic_result(
            'prodi_fakultas',
            'Program studi berdasarkan fakultas',
            'Mesin menelusuri relasi bagianDari antara Program Studi dan Fakultas.',
            $query
        );
    }

    // 4. Mahasiswa pada program studi tertentu
    if (preg_match('/mahasiswa.*?(?:program\s+studi|prodi)\s+(.+)$/iu', $q, $m)) {
        $study = trim($m[1], " \t\n\r\0\x0B?.!");
        $lit = semantic_sparql_literal($study);

        $query = $prefix . "
SELECT DISTINCT ?npm ?nama ?status ?prodi ?fakultas
WHERE {
  ?mahasiswa a sim:Mahasiswa ;
             sim:npm ?npm ;
             sim:nama ?nama ;
             sim:statusMahasiswa ?status ;
             sim:terdaftarPada ?program .
  ?program sim:namaProgramStudi ?prodi ;
           sim:bagianDari ?faculty .
  ?faculty sim:namaFakultas ?fakultas .
  FILTER(CONTAINS(LCASE(STR(?prodi)), LCASE(" . $lit . ")))
}
ORDER BY ?nama
LIMIT 200";

        return semantic_result(
            'mahasiswa_prodi',
            'Mahasiswa berdasarkan program studi',
            'Mesin menelusuri relasi mahasiswa ke program studi dan fakultas, bukan hanya mencocokkan nama mahasiswa.',
            $query
        );
    }

    // 5. Mahasiswa yang satu fakultas dengan mahasiswa tertentu
    if (preg_match('/(?:satu\s+fakultas\s+dengan|fakultas\s+yang\s+sama\s+dengan)\s+(.+)$/iu', $q, $m)) {
        $person = trim($m[1], " \t\n\r\0\x0B?.!");
        $lit = semantic_sparql_literal($person);

        $query = $prefix . "
SELECT DISTINCT ?npm ?nama ?status ?prodi ?fakultas
WHERE {
  ?acuan a sim:Mahasiswa ;
         sim:nama ?namaAcuan ;
         sim:terdaftarPada ?prodiAcuan .
  ?prodiAcuan sim:bagianDari ?faculty .

  ?mahasiswa a sim:Mahasiswa ;
             sim:npm ?npm ;
             sim:nama ?nama ;
             sim:statusMahasiswa ?status ;
             sim:terdaftarPada ?program .
  ?program sim:namaProgramStudi ?prodi ;
           sim:bagianDari ?faculty .
  ?faculty sim:namaFakultas ?fakultas .

  FILTER(CONTAINS(LCASE(STR(?namaAcuan)), LCASE(" . $lit . ")))
  FILTER(?mahasiswa != ?acuan)
}
ORDER BY ?nama
LIMIT 200";

        return semantic_result(
            'mahasiswa_satu_fakultas',
            'Mahasiswa dalam fakultas yang sama',
            'Mesin menemukan fakultas mahasiswa acuan, lalu menelusuri program studi dan mahasiswa lain yang terhubung ke fakultas tersebut.',
            $query
        );
    }

    // 6. Fallback: pencarian keyword pada data mahasiswa dan relasinya
    $lit = semantic_sparql_literal($q);
    $query = $prefix . "
SELECT DISTINCT ?npm ?nama ?status ?prodi ?fakultas ?universitas
WHERE {
  ?mahasiswa a sim:Mahasiswa ;
             sim:npm ?npm ;
             sim:nama ?nama ;
             sim:statusMahasiswa ?status ;
             sim:terdaftarPada ?program .
  ?program sim:namaProgramStudi ?prodi ;
           sim:bagianDari ?faculty .
  ?faculty sim:namaFakultas ?fakultas ;
           sim:bagianDari ?university .
  ?university sim:namaUniversitas ?universitas .
  FILTER(
    CONTAINS(LCASE(STR(?nama)), LCASE(" . $lit . ")) ||
    CONTAINS(STR(?npm), " . $lit . ") ||
    CONTAINS(LCASE(STR(?prodi)), LCASE(" . $lit . ")) ||
    CONTAINS(LCASE(STR(?fakultas)), LCASE(" . $lit . ")) ||
    CONTAINS(LCASE(STR(?universitas)), LCASE(" . $lit . "))
  )
}
ORDER BY ?nama
LIMIT 100";

    return semantic_result(
        'keyword',
        'Pencarian data semantik',
        'Pertanyaan belum cocok dengan pola relasi yang tersedia. Sistem menjalankan pencarian keyword pada properti RDF yang dikenal.',
        $query
    );
}
