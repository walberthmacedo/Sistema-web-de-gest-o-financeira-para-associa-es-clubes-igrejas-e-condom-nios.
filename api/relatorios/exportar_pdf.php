<?php
/**
 * Tesouraria Pro — Exportação de Relatórios em PDF (DomPDF)
 * Recebe o tipo de relatório e filtros via GET e gera o PDF para download.
 *
 * Tipos suportados:
 *   - mensal   : ?tipo=mensal&mes=MM&ano=YYYY
 *   - anual    : ?tipo=anual&ano=YYYY
 *   - categoria: ?tipo=categoria&periodo_inicio=AAAA-MM-DD&periodo_fim=AAAA-MM-DD&tipo_cat=receita|despesa
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../vendor/autoload.php';

verificarPermissao();

use Dompdf\Dompdf;
use Dompdf\Options;

$pdo = Database::getInstance()->getConnection();

$tipo = isset($_GET['tipo']) ? (string) $_GET['tipo'] : 'mensal';
if (!in_array($tipo, ['mensal', 'anual', 'categoria'], true)) {
    $tipo = 'mensal';
}

$relatorio = montarRelatorio($pdo, $tipo, $_GET);

// ------------------------------------------------------------
// Montagem do HTML de impressão
// ------------------------------------------------------------
$logoHtml = '';
if (file_exists(INSTITUICAO_LOGO) && is_readable(INSTITUICAO_LOGO)) {
    $logoData = base64_encode((string) file_get_contents(INSTITUICAO_LOGO));
    $logoHtml = '<img src="data:image/png;base64,' . $logoData . '" alt="logo" style="height:38px;">';
}

$geradoEm = date('d/m/Y H:i');

$html = '<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 22mm 12mm 18mm 12mm; size: A4 portrait; }
    * { box-sizing: border-box; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 10pt; color: #222; margin: 0; }
    .cabecalho { border-bottom: 2px solid #0d3b4c; padding-bottom: 8px; margin-bottom: 14px; }
    .cabecalho .logo { height: 38px; }
    .cabecalho .instituicao { font-size: 15pt; font-weight: bold; color: #0d3b4c; }
    .cabecalho .sub { font-size: 8pt; color: #666; }
    .titulo { font-size: 13pt; font-weight: bold; margin: 6px 0 2px; color: #0d3b4c; }
    .periodo { font-size: 9pt; color: #555; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 14px; }
    th, td { border: 1px solid #ccc; padding: 4px 6px; }
    thead th { background: #0d3b4c; color: #fff; text-align: left; }
    tbody tr:nth-child(even) { background: #f5f7f8; }
    .text-end { text-align: right; }
    .text-success { color: #1a7a4f; }
    .text-danger { color: #b3261e; }
    .fw-bold { font-weight: bold; }
    tfoot td { background: #eef2f3; font-weight: bold; }
    .resumo { display: flex; gap: 10px; margin-bottom: 12px; }
    .resumo .card { flex: 1; border: 1px solid #ddd; border-radius: 4px; padding: 8px; text-align: center; }
    .resumo .card .v { font-size: 12pt; font-weight: bold; }
    .aviso { border: 1px solid #f0ad4e; background: #fff8e6; padding: 24px; text-align: center; color: #8a6d3b; border-radius: 6px; }
    .rodape { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 8pt; color: #888; text-align: center; border-top: 1px solid #ddd; padding-top: 3px; }
    .pagenum:before { content: counter(page); }
    .pagetotal:before { content: counter(pages); }
    .small { font-size: 8pt; color: #666; }
</style>
</head>
<body>';

$html .= '
    <div class="cabecalho">
        <table style="border:0;margin:0;width:100%;">
            <tr>
                <td style="border:0;width:50px;vertical-align:middle;">' . $logoHtml . '</td>
                <td style="border:0;vertical-align:middle;">
                    <div class="instituicao">' . htmlspecialchars(INSTITUICAO_NOME, ENT_QUOTES, 'UTF-8') . '</div>
                    <div class="sub">' . htmlspecialchars(SITE_DESCRIPTION, ENT_QUOTES, 'UTF-8') . '</div>
                </td>
                <td style="border:0;text-align:right;vertical-align:middle;" class="small">
                    Gerado em ' . $geradoEm . '<br>
                    Usuário: ' . htmlspecialchars($_SESSION['usuario_nome'] ?? '', ENT_QUOTES, 'UTF-8') . '
                </td>
            </tr>
        </table>
    </div>
    <div class="titulo">' . htmlspecialchars($relatorio['titulo'], ENT_QUOTES, 'UTF-8') . '</div>
    <div class="periodo">Período: ' . htmlspecialchars($relatorio['periodo'], ENT_QUOTES, 'UTF-8') . '</div>';

if ($relatorio['sem_dados']) {
    $html .= '<div class="aviso"><strong>Nenhum dado encontrado</strong><br>
        Não há registros para o período informado. Ajuste os filtros e tente novamente.</div>';
} else {
    $html .= $relatorio['corpo'];
}

$html .= '
    <div class="rodape">
        ' . htmlspecialchars(INSTITUICAO_NOME, ENT_QUOTES, 'UTF-8') . ' · Página <span class="pagenum"></span> de <span class="pagetotal"></span>
    </div>
</body>
</html>';

// ------------------------------------------------------------
// Geração do PDF
// ------------------------------------------------------------
$options = new Options();
$options->set('defaultFont', 'Helvetica');
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', false);
$options->set('isPhpEnabled', false);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'relatorio_' . $tipo . '_' . date('Ymd') . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
exit;

// ============================================================
// Funções auxiliares
// ============================================================
function montarRelatorio(PDO $pdo, string $tipo, array $get): array
{
    switch ($tipo) {
        case 'anual':    return relatorioAnual($pdo, $get);
        case 'categoria':return relatorioCategoria($pdo, $get);
        case 'mensal':
        default:         return relatorioMensal($pdo, $get);
    }
}

function relatorioMensal(PDO $pdo, array $get): array
{
    $meses = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
              7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];
    $mes = isset($get['mes']) ? (int) $get['mes'] : (int) date('m');
    $ano = isset($get['ano']) ? (int) $get['ano'] : (int) date('Y');
    if ($mes < 1 || $mes > 12) { $mes = (int) date('m'); }
    if ($ano < 2000 || $ano > 2100) { $ano = (int) date('Y'); }
    $params = [':m' => $mes, ':a' => $ano];

    $r = $pdo->prepare('SELECT r.id, r.descricao, r.valor, r.data_recebimento, c.nome AS categoria
        FROM receitas r LEFT JOIN categorias_financeiras c ON c.id = r.categoria_id
        WHERE MONTH(r.data_recebimento)=:m AND YEAR(r.data_recebimento)=:a ORDER BY r.data_recebimento, r.id');
    $r->execute($params);
    $receitas = $r->fetchAll(PDO::FETCH_ASSOC);

    $d = $pdo->prepare('SELECT d.id, d.descricao, d.valor, d.data_pagamento, d.fornecedor, c.nome AS categoria
        FROM despesas d LEFT JOIN categorias_financeiras c ON c.id = d.categoria_id
        WHERE MONTH(d.data_pagamento)=:m AND YEAR(d.data_pagamento)=:a ORDER BY d.data_pagamento, d.id');
    $d->execute($params);
    $despesas = $d->fetchAll(PDO::FETCH_ASSOC);

    $totR = (float) array_sum(array_column($receitas, 'valor'));
    $totD = (float) array_sum(array_column($despesas, 'valor'));
    $saldo = $totR - $totD;
    $totalCaixa = (float) $pdo->query('SELECT COALESCE(SUM(saldo_atual), 0) FROM contas_bancarias')->fetchColumn();

    $sem = empty($receitas) && empty($despesas);

    $corpo = resumoCabecalho($totR, $totD, $saldo, $totalCaixa);

    $corpo .= '<h4 class="titulo" style="font-size:11pt;">Receitas</h4>';
    $corpo .= '<table><thead><tr><th>Data</th><th>Descrição</th><th>Categoria</th><th class="text-end">Valor</th></tr></thead><tbody>';
    if (empty($receitas)) {
        $corpo .= '<tr><td colspan="4" style="text-align:center;">Nenhuma receita.</td></tr>';
    } else {
        foreach ($receitas as $x) {
            $corpo .= '<tr><td>' . formatarData($x['data_recebimento']) . '</td><td>'
                . htmlspecialchars($x['descricao'], ENT_QUOTES, 'UTF-8') . '</td><td>'
                . htmlspecialchars($x['categoria'] ?? '—', ENT_QUOTES, 'UTF-8') . '</td><td class="text-end text-success">'
                . formatarMoeda($x['valor']) . '</td></tr>';
        }
    }
    $corpo .= '</tbody><tfoot><tr><td colspan="3" class="text-end">Total</td><td class="text-end text-success">'
        . formatarMoeda($totR) . '</td></tr></tfoot></table>';

    $corpo .= '<h4 class="titulo" style="font-size:11pt;">Despesas</h4>';
    $corpo .= '<table><thead><tr><th>Data</th><th>Descrição</th><th>Categoria</th><th class="text-end">Valor</th></tr></thead><tbody>';
    if (empty($despesas)) {
        $corpo .= '<tr><td colspan="4" style="text-align:center;">Nenhuma despesa.</td></tr>';
    } else {
        foreach ($despesas as $x) {
            $desc = htmlspecialchars($x['descricao'], ENT_QUOTES, 'UTF-8');
            if ($x['fornecedor']) { $desc .= '<br><span class="small">' . htmlspecialchars($x['fornecedor'], ENT_QUOTES, 'UTF-8') . '</span>'; }
            $corpo .= '<tr><td>' . formatarData($x['data_pagamento']) . '</td><td>' . $desc . '</td><td>'
                . htmlspecialchars($x['categoria'] ?? '—', ENT_QUOTES, 'UTF-8') . '</td><td class="text-end text-danger">'
                . formatarMoeda($x['valor']) . '</td></tr>';
        }
    }
    $corpo .= '</tbody><tfoot><tr><td colspan="3" class="text-end">Total</td><td class="text-end text-danger">'
        . formatarMoeda($totD) . '</td></tr></tfoot></table>';

    return [
        'titulo'    => 'Relatório Mensal',
        'periodo'   => $meses[$mes] . ' de ' . $ano,
        'corpo'     => $corpo,
        'sem_dados' => $sem,
    ];
}

function relatorioAnual(PDO $pdo, array $get): array
{
    $mesesNome = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
                  7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];
    $ano = isset($get['ano']) ? (int) $get['ano'] : (int) date('Y');
    if ($ano < 2000 || $ano > 2100) { $ano = (int) date('Y'); }

    $rm = $pdo->prepare('SELECT MONTH(data_recebimento) m, COALESCE(SUM(valor),0) t FROM receitas WHERE YEAR(data_recebimento)=:a GROUP BY MONTH(data_recebimento)');
    $rm->execute([':a' => $ano]);
    $recMes = []; foreach ($rm->fetchAll(PDO::FETCH_ASSOC) as $x) { $recMes[(int) $x['m']] = (float) $x['t']; }
    $dm = $pdo->prepare('SELECT MONTH(data_pagamento) m, COALESCE(SUM(valor),0) t FROM despesas WHERE YEAR(data_pagamento)=:a GROUP BY MONTH(data_pagamento)');
    $dm->execute([':a' => $ano]);
    $desMes = []; foreach ($dm->fetchAll(PDO::FETCH_ASSOC) as $x) { $desMes[(int) $x['m']] = (float) $x['t']; }

    $corpo = '<table><thead><tr><th>Mês</th><th class="text-end">Receitas</th><th class="text-end">Despesas</th><th class="text-end">Saldo Mês</th><th class="text-end">Saldo Acum.</th></tr></thead><tbody>';
    $acum = 0; $sem = true;
    for ($m = 1; $m <= 12; $m++) {
        $rec = $recMes[$m] ?? 0.0; $des = $desMes[$m] ?? 0.0; $sm = $rec - $des; $acum += $sm;
        if ($rec > 0 || $des > 0) { $sem = false; }
        $corpo .= '<tr><td>' . $mesesNome[$m] . '</td>'
            . '<td class="text-end text-success">' . formatarMoeda($rec) . '</td>'
            . '<td class="text-end text-danger">' . formatarMoeda($des) . '</td>'
            . '<td class="text-end ' . ($sm < 0 ? 'text-danger' : 'text-success') . '">' . formatarMoeda($sm) . '</td>'
            . '<td class="text-end fw-bold ' . ($acum < 0 ? 'text-danger' : 'text-success') . '">' . formatarMoeda($acum) . '</td></tr>';
    }
    $corpo .= '</tbody></table>';

    return [
        'titulo'    => 'Relatório Anual',
        'periodo'   => 'Ano de ' . $ano,
        'corpo'     => $corpo,
        'sem_dados' => $sem,
    ];
}

function relatorioCategoria(PDO $pdo, array $get): array
{
    $ini = isset($get['periodo_inicio']) ? (string) $get['periodo_inicio'] : date('Y-m-01');
    $fim = isset($get['periodo_fim']) ? (string) $get['periodo_fim'] : date('Y-m-d');
    $t = isset($get['tipo_cat']) ? (string) $get['tipo_cat'] : 'receita';
    if (!in_array($t, ['receita', 'despesa'], true)) { $t = 'receita'; }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ini)) { $ini = date('Y-m-01'); }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fim)) { $fim = date('Y-m-d'); }
    if ($ini > $fim) { $fim = $ini; }
    $params = [':ini' => $ini, ':fim' => $fim];

    if ($t === 'receita') {
        $s = $pdo->prepare('SELECT c.nome AS categoria, COALESCE(SUM(r.valor),0) total FROM receitas r
            JOIN categorias_financeiras c ON c.id = r.categoria_id
            WHERE r.data_recebimento BETWEEN :ini AND :fim GROUP BY c.id, c.nome ORDER BY total DESC, c.nome ASC');
    } else {
        $s = $pdo->prepare('SELECT c.nome AS categoria, COALESCE(SUM(d.valor),0) total FROM despesas d
            JOIN categorias_financeiras c ON c.id = d.categoria_id
            WHERE d.data_pagamento BETWEEN :ini AND :fim GROUP BY c.id, c.nome ORDER BY total DESC, c.nome ASC');
    }
    $s->execute($params);
    $cats = $s->fetchAll(PDO::FETCH_ASSOC);
    $total = (float) array_sum(array_column($cats, 'total'));

    $corpo = '<table><thead><tr><th>#</th><th>Categoria</th><th class="text-end">Valor</th><th class="text-end">%</th></tr></thead><tbody>';
    if (empty($cats)) {
        $corpo .= '<tr><td colspan="4" style="text-align:center;">Nenhum registro.</td></tr>';
    } else {
        foreach ($cats as $i => $c) {
            $pct = $total > 0 ? ($c['total'] / $total) * 100 : 0;
            $corpo .= '<tr><td>' . ($i + 1) . '</td><td>' . htmlspecialchars($c['categoria'], ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td class="text-end ' . ($t === 'receita' ? 'text-success' : 'text-danger') . '">' . formatarMoeda($c['total']) . '</td>'
                . '<td class="text-end">' . number_format($pct, 1, ',', '.') . '%</td></tr>';
        }
    }
    $corpo .= '</tbody><tfoot><tr><td colspan="2" class="text-end">Total</td><td class="text-end">'
        . formatarMoeda($total) . '</td><td class="text-end">100%</td></tr></tfoot></table>';

    return [
        'titulo'    => 'Relatório por Categoria (' . ($t === 'receita' ? 'Receitas' : 'Despesas') . ')',
        'periodo'   => formatarData($ini) . ' até ' . formatarData($fim),
        'corpo'     => $corpo,
        'sem_dados' => empty($cats),
    ];
}

function resumoCabecalho(float $totR, float $totD, float $saldo, float $totalCaixa = 0.0): string
{
    return '<div class="resumo">
        <div class="card"><div class="small">Total Receitas</div><div class="v text-success">' . formatarMoeda($totR) . '</div></div>
        <div class="card"><div class="small">Total Despesas</div><div class="v text-danger">' . formatarMoeda($totD) . '</div></div>
        <div class="card"><div class="small">Saldo do Período</div><div class="v ' . ($saldo < 0 ? 'text-danger' : 'text-success') . '">' . formatarMoeda($saldo) . '</div></div>
        <div class="card"><div class="small">Total em Caixa</div><div class="v">' . formatarMoeda($totalCaixa) . '</div></div>
    </div>';
}
