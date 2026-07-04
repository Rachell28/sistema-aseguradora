<?php
function leer_xlsx_simple(string $archivo): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('PHP no tiene habilitada la extension ZipArchive. Active zip en php.ini para importar .xlsx.');
    }

    $zip = new ZipArchive();
    if ($zip->open($archivo) !== true) {
        throw new RuntimeException('No se pudo abrir el archivo .xlsx.');
    }

    $shared = [];
    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($sharedXml !== false) {
        $sx = simplexml_load_string($sharedXml);
        foreach ($sx->si as $si) {
            $texto = '';
            if (isset($si->t)) {
                $texto = (string) $si->t;
            } elseif (isset($si->r)) {
                foreach ($si->r as $r) {
                    $texto .= (string) $r->t;
                }
            }
            $shared[] = $texto;
        }
    }

    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if ($sheetXml === false) {
        throw new RuntimeException('El archivo debe tener datos en la primera hoja.');
    }

    $sheet = simplexml_load_string($sheetXml);
    $rows = [];
    foreach ($sheet->sheetData->row as $row) {
        $values = [];
        foreach ($row->c as $cell) {
            $ref = (string) $cell['r'];
            preg_match('/^[A-Z]+/', $ref, $m);
            $col = columna_xlsx_a_indice($m[0] ?? 'A');
            $tipo = (string) $cell['t'];
            $valor = isset($cell->v) ? (string) $cell->v : '';
            if ($tipo === 's') {
                $valor = $shared[(int) $valor] ?? '';
            } elseif ($tipo === 'inlineStr' && isset($cell->is->t)) {
                $valor = (string) $cell->is->t;
            }
            $values[$col] = trim($valor);
        }
        if ($values) {
            ksort($values);
            $rows[] = array_values($values);
        }
    }
    return $rows;
}

function columna_xlsx_a_indice(string $col): int
{
    $n = 0;
    for ($i = 0; $i < strlen($col); $i++) {
        $n = $n * 26 + (ord($col[$i]) - 64);
    }
    return $n - 1;
}

function enviar_csv_excel(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers, ';');
    foreach ($rows as $row) {
        fputcsv($out, $row, ';');
    }
    exit();
}
?>
