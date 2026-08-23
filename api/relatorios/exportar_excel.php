<?php
/**
 * Tesouraria Pro — Exportação de Relatórios em Excel (PhpSpreadsheet)
 * Recebe tipo de relatório e filtros via GET e gera planilha .xlsx.
 *
 * Requer ext-zip (ZipArchive) para gerar o .xlsx. Quando indisponível,
 * faz fallback automático para CSV.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/relatorio_helpers.php';
require_once __DIR__ . '/../../vendor/autoload.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();

$tipo = isset($_GET['tipo']) ? (string) $_GET['tipo'] : 'mensal';
if (!in_array($tipo, ['mensal', 'anual', 'categoria'], true)) {
    $tipo = 'mensal';
}

$rel = relatorioBlocos($pdo, $tipo, $_GET);

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

$azul = '0D3B4C';
$cinza = 'EEF2F3';
$CUR = '"R$"#,##0.00'; // moeda brasileira

$sp = new Spreadsheet();
$sheet = $sp->getActiveSheet();
$sheet->setTitle('Relatório');
$sp->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

$maxCol = 1;
$linha = 1;

// Cabeçalho da instituição
$sheet->setCellValue([1, $linha], INSTITUICAO_NOME);
$sheet->getStyle([1, $linha])->getFont()->setBold(true)->setSize(14)->getColor()->setRGB($azul);
$linha++;
$sheet->setCellValue([1, $linha], $rel['titulo'] . ' — ' . $rel['periodo'] . '  (gerado em ' . date('d/m/Y H:i') . ')');
$sheet->getStyle([1, $linha])->getFont()->setItalic(true)->getColor()->setRGB('666666');
$linha += 2;

if ($rel['sem_dados']) {
    $sheet->setCellValue([1, $linha], 'Nenhum dado encontrado para o período informado.');
    $sheet->getStyle([1, $linha])->getFont()->getColor()->setRGB('8A6D3B');
} else {
    foreach ($rel['blocks'] as $blk) {
        $colCount = count($blk['headers']);
        $maxCol = max($maxCol, $colCount);
        $lastColLetter = Coordinate::stringFromColumnIndex($colCount);

        if (!empty($blk['title'])) {
            $sheet->setCellValue([1, $linha], $blk['title']);
            $sheet->getStyle([1, $linha])->getFont()->setBold(true)->getColor()->setRGB($azul);
            $linha++;
        }

        // Linha de cabeçalho
        $hdrRow = $linha;
        foreach ($blk['headers'] as $idx => $h) {
            $sheet->setCellValue([$idx + 1, $linha], $h);
        }
        $range = 'A' . $hdrRow . ':' . $lastColLetter . $hdrRow;
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($azul);
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $linha++;

        // Linhas de dados
        foreach ($blk['rows'] as $row) {
            foreach ($row as $idx => $val) {
                $type = $blk['col_types'][$idx] ?? 'str';
                $col = $idx + 1;
                if ($type === 'date' && $val) {
                    $dt = \DateTime::createFromFormat('Y-m-d', $val);
                    if ($dt) {
                        $sheet->setCellValue([$col, $linha], Date::PHPToExcel($dt));
                        $sheet->getStyle([$col, $linha])->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                    } else {
                        $sheet->setCellValue([$col, $linha], $val);
                    }
                } elseif ($type === 'money') {
                    $sheet->setCellValue([$col, $linha], (float) $val);
                    $sheet->getStyle([$col, $linha])->getNumberFormat()->setFormatCode($CUR);
                } elseif ($type === 'pct') {
                    $sheet->setCellValue([$col, $linha], (float) $val);
                    $sheet->getStyle([$col, $linha])->getNumberFormat()->setFormatCode('0.0"%"');
                } else {
                    $sheet->setCellValue([$col, $linha], $val);
                }
            }
            $linha++;
        }

        // Linha de totais
        if (!empty($blk['totals'])) {
            foreach ($blk['totals'] as $idx => $val) {
                if ($val === null) { continue; }
                $type = $blk['col_types'][$idx] ?? 'str';
                $col = $idx + 1;
                $sheet->setCellValue([$col, $linha], $val);
                if ($type === 'money') {
                    $sheet->getStyle([$col, $linha])->getNumberFormat()->setFormatCode($CUR);
                } elseif ($type === 'pct') {
                    $sheet->getStyle([$col, $linha])->getNumberFormat()->setFormatCode('0.0"%"');
                }
            }
            $range = 'A' . $linha . ':' . $lastColLetter . $linha;
            $sheet->getStyle($range)->getFont()->setBold(true);
            $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($cinza);
            $linha++;
        }

        $linha++; // espaço entre blocos
    }
}

// Largura automática das colunas
for ($c = 1; $c <= $maxCol; $c++) {
    $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
}

$filename = $rel['filename'] . '.xlsx';

try {
    $tmp = tempnam(sys_get_temp_dir(), 'xls');
    $writer = new Xlsx($sp);
    $writer->save($tmp);
    $conteudo = (string) file_get_contents($tmp);
    unlink($tmp);

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Content-Length: ' . strlen($conteudo));
    echo $conteudo;
    exit;
} catch (\Throwable $e) {
    // Fallback para CSV caso a geração do XLSX falhe (ex.: ZipArchive ausente)
    if (isset($tmp) && file_exists($tmp)) { unlink($tmp); }
    emitirCsv($rel);
}
