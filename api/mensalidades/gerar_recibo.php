<?php
/**
 * Tesouraria Pro — Emissão de Recibo de Mensalidade (PDF / DomPDF)
 * Gera um recibo individual para uma mensalidade paga.
 * Uso: api/mensalidades/gerar_recibo.php?id=X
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

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// -------------------- Busca os dados da mensalidade --------------------
$stmt = $pdo->prepare(
    'SELECT m.id, m.valor, m.mes_referencia, m.ano_referencia, m.data_pagamento, m.status,
            mb.nome AS membro_nome, mb.cpf,
            r.forma_pagamento, r.data_recebimento, cb.nome AS conta_nome
     FROM mensalidades m
     JOIN membros mb ON mb.id = m.membro_id
     LEFT JOIN receitas r ON r.id = m.receita_id
     LEFT JOIN contas_bancarias cb ON cb.id = r.conta_id
     WHERE m.id = :id'
);
$stmt->execute([':id' => $id]);
$dados = $stmt->fetch(PDO::FETCH_ASSOC);

// -------------------- Validação --------------------
if (!$dados || $dados['status'] !== 'pago' || empty($dados['data_pagamento'])) {
    emitirReciboErro('Recibo disponível apenas para mensalidades pagas.');
}

$mesesRef = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
             7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];

$valor = (float) $dados['valor'];
$dataPagamento = $dados['data_pagamento'] ?: $dados['data_recebimento'];
$referencia = $mesesRef[(int) $dados['mes_referencia']] . ' de ' . $dados['ano_referencia'];
$numeroRecibo = str_pad((int) $dados['id'], 6, '0', STR_PAD_LEFT) . '/' . $dados['ano_referencia'];

// -------------------- Logo --------------------
$logoHtml = '';
if (file_exists(INSTITUICAO_LOGO) && is_readable(INSTITUICAO_LOGO)) {
    $logoData = base64_encode((string) file_get_contents(INSTITUICAO_LOGO));
    $logoHtml = '<img src="data:image/png;base64,' . $logoData . '" alt="logo" style="height:46px;">';
}

$valorExtenso = ucfirst(valorPorExtenso($valor));
$cpf = !empty($dados['cpf']) ? htmlspecialchars($dados['cpf'], ENT_QUOTES, 'UTF-8') : '—';
$forma = !empty($dados['forma_pagamento']) ? htmlspecialchars($dados['forma_pagamento'], ENT_QUOTES, 'UTF-8') : '—';
$conta = !empty($dados['conta_nome']) ? htmlspecialchars($dados['conta_nome'], ENT_QUOTES, 'UTF-8') : '—';

$html = '<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 18mm 15mm; size: A4 portrait; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 11pt; color: #1a1a1a; }
    .recibo { border: 2px solid #0d3b4c; border-radius: 6px; padding: 22px 26px; }
    .topo { display: flex; align-items: center; gap: 14px; border-bottom: 2px solid #0d3b4c; padding-bottom: 12px; }
    .topo .logo { height: 46px; }
    .topo .inst { font-size: 17pt; font-weight: bold; color: #0d3b4c; line-height: 1.1; }
    .topo .sub { font-size: 8pt; color: #666; }
    .titulo { text-align: center; font-size: 15pt; font-weight: bold; letter-spacing: 1px; margin: 14px 0; color: #0d3b4c; }
    .nrecibo { text-align: right; font-size: 9pt; color: #444; }
    .linha { margin: 9px 0; }
    .linha .rot { display: inline-block; width: 150px; font-weight: bold; color: #0d3b4c; vertical-align: top; }
    .valor-box { border: 1px solid #0d3b4c; border-radius: 4px; padding: 10px 12px; margin: 12px 0; background: #f5f7f8; }
    .valor-box .v { font-size: 14pt; font-weight: bold; }
    .extenso { font-style: italic; color: #333; }
    .assinatura { margin-top: 40px; border-top: 1px solid #333; width: 60%; padding-top: 6px; text-align: center; font-size: 9pt; }
    .rodape { margin-top: 26px; text-align: center; font-size: 8pt; color: #888; border-top: 1px dashed #ccc; padding-top: 8px; }
</style>
</head>
<body>
    <div class="recibo">
        <div class="topo">
            <div class="logo">' . $logoHtml . '</div>
            <div>
                <div class="inst">' . htmlspecialchars(INSTITUICAO_NOME, ENT_QUOTES, 'UTF-8') . '</div>
                <div class="sub">' . htmlspecialchars(SITE_DESCRIPTION, ENT_QUOTES, 'UTF-8') . '</div>
                <div class="sub">CNPJ/Inscr. não informado</div>
            </div>
        </div>

        <div class="nrecibo">Recibo Nº ' . $numeroRecibo . '</div>
        <div class="titulo">RECIBO DE PAGAMENTO DE MENSALIDADE</div>

        <div class="linha"><span class="rot">Recebi de:</span> ' . htmlspecialchars($dados['membro_nome'], ENT_QUOTES, 'UTF-8') . '</div>
        <div class="linha"><span class="rot">CPF:</span> ' . $cpf . '</div>
        <div class="linha"><span class="rot">Referente a:</span> mensalidade referente a ' . htmlspecialchars($referencia, ENT_QUOTES, 'UTF-8') . '</div>

        <div class="valor-box">
            <div class="v">Valor pago: ' . formatarMoeda($valor) . '</div>
            <div class="extenso">( ' . $valorExtenso . ' )</div>
        </div>

        <div class="linha"><span class="rot">Data de pagamento:</span> ' . formatarData($dataPagamento) . '</div>
        <div class="linha"><span class="rot">Forma de pagamento:</span> ' . $forma . '</div>
        <div class="linha"><span class="rot">Conta recebedora:</span> ' . $conta . '</div>

        <div class="assinatura">
            Assinatura do Tesoureiro<br>
            ' . htmlspecialchars(INSTITUICAO_NOME, ENT_QUOTES, 'UTF-8') . '
        </div>

        <div class="rodape">
            Documento gerado eletronicamente em ' . date('d/m/Y H:i') . ' · Tesouraria Pro
        </div>
    </div>
</body>
</html>';

$options = new Options();
$options->set('defaultFont', 'Helvetica');
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', false);
$options->set('isPhpEnabled', false);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'recibo_mensalidade_' . $numeroRecibo . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
exit;

// ------------------------------------------------------------
function emitirReciboErro(string $msg): void
{
    $html = '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8">
        <style>@page { margin: 25mm; } body { font-family: Helvetica, Arial, sans-serif; color: #333; }
        .aviso { border: 1px solid #f0ad4e; background: #fff8e6; padding: 30px; text-align: center; border-radius: 6px; }</style>
        </head><body><div class="aviso"><h2>Não foi possível emitir o recibo</h2><p>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p></div></body></html>';

    $options = new Options();
    $options->set('defaultFont', 'Helvetica');
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', false);
    $options->set('isPhpEnabled', false);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream('recibo_erro.pdf', ['Attachment' => true]);
    exit;
}
