<?php
/**
 * Tesouraria Pro — Helper de dados para exportação de relatórios
 * Retorna a estrutura de blocos (cabeçalhos, linhas e tipos de coluna) para
 * os relatórios mensal, anual e por categoria. Usado por exportar_excel.php
 * e exportar_csv.php.
 */

if (!function_exists('relatorioBlocos')) {
    function relatorioBlocos(PDO $pdo, string $tipo, array $get): array
    {
        switch ($tipo) {
            case 'anual':    return relatorioAnualBlocos($pdo, $get);
            case 'categoria':return relatorioCategoriaBlocos($pdo, $get);
            case 'mensal':
            default:         return relatorioMensalBlocos($pdo, $get);
        }
    }

    function relatorioMensalBlocos(PDO $pdo, array $get): array
    {
        $meses = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
                  7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];
        $mes = isset($get['mes']) ? (int) $get['mes'] : (int) date('m');
        $ano = isset($get['ano']) ? (int) $get['ano'] : (int) date('Y');
        if ($mes < 1 || $mes > 12) { $mes = (int) date('m'); }
        if ($ano < 2000 || $ano > 2100) { $ano = (int) date('Y'); }
        $params = [':m' => $mes, ':a' => $ano];

        $r = $pdo->prepare('SELECT r.descricao, r.valor, r.data_recebimento, c.nome AS categoria
            FROM receitas r LEFT JOIN categorias_financeiras c ON c.id = r.categoria_id
            WHERE MONTH(r.data_recebimento)=:m AND YEAR(r.data_recebimento)=:a ORDER BY r.data_recebimento, r.id');
        $r->execute($params);
        $receitas = $r->fetchAll(PDO::FETCH_ASSOC);

        $d = $pdo->prepare('SELECT d.descricao, d.valor, d.data_pagamento, d.fornecedor, c.nome AS categoria
            FROM despesas d LEFT JOIN categorias_financeiras c ON c.id = d.categoria_id
            WHERE MONTH(d.data_pagamento)=:m AND YEAR(d.data_pagamento)=:a ORDER BY d.data_pagamento, d.id');
        $d->execute($params);
        $despesas = $d->fetchAll(PDO::FETCH_ASSOC);

        $totR = (float) array_sum(array_column($receitas, 'valor'));
        $totD = (float) array_sum(array_column($despesas, 'valor'));
        $saldo = $totR - $totD;
        $totalCaixa = (float) $pdo->query('SELECT COALESCE(SUM(saldo_atual), 0) FROM contas_bancarias')->fetchColumn();

        $resumo = [
            'title'     => 'Resumo do Período',
            'headers'   => ['', ''],
            'col_types' => ['str', 'money'],
            'rows'      => [
                ['Total Receitas', $totR],
                ['Total Despesas', $totD],
                ['Saldo do Período', $saldo],
                ['Total em Caixa', $totalCaixa],
            ],
            'totals'    => null,
        ];

        $blocoR = [
            'title'     => 'Receitas',
            'headers'   => ['Data', 'Descrição', 'Categoria', 'Valor'],
            'col_types' => ['date', 'str', 'str', 'money'],
            'rows'      => array_map(static fn($x) => [
                $x['data_recebimento'],
                $x['descricao'],
                $x['categoria'] ?? '—',
                (float) $x['valor'],
            ], $receitas),
            'totals'    => [null, null, 'Total', $totR],
        ];

        $blocoD = [
            'title'     => 'Despesas',
            'headers'   => ['Data', 'Descrição', 'Categoria', 'Valor'],
            'col_types' => ['date', 'str', 'str', 'money'],
            'rows'      => array_map(static fn($x) => [
                $x['data_pagamento'],
                $x['descricao'] . ($x['fornecedor'] ? ' (' . $x['fornecedor'] . ')' : ''),
                $x['categoria'] ?? '—',
                (float) $x['valor'],
            ], $despesas),
            'totals'    => [null, null, 'Total', $totD],
        ];

        return [
            'titulo'    => 'Relatório Mensal',
            'periodo'   => $meses[$mes] . ' de ' . $ano,
            'filename'  => 'relatorio_mensal_' . str_pad($mes, 2, '0', STR_PAD_LEFT) . '-' . $ano,
            'sem_dados' => empty($receitas) && empty($despesas),
            'blocks'    => [$resumo, $blocoR, $blocoD],
        ];
    }

    function relatorioAnualBlocos(PDO $pdo, array $get): array
    {
        $meses = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
                  7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];
        $ano = isset($get['ano']) ? (int) $get['ano'] : (int) date('Y');
        if ($ano < 2000 || $ano > 2100) { $ano = (int) date('Y'); }

        $rm = $pdo->prepare('SELECT MONTH(data_recebimento) m, COALESCE(SUM(valor),0) t FROM receitas WHERE YEAR(data_recebimento)=:a GROUP BY MONTH(data_recebimento)');
        $rm->execute([':a' => $ano]);
        $recMes = []; foreach ($rm->fetchAll(PDO::FETCH_ASSOC) as $x) { $recMes[(int) $x['m']] = (float) $x['t']; }
        $dm = $pdo->prepare('SELECT MONTH(data_pagamento) m, COALESCE(SUM(valor),0) t FROM despesas WHERE YEAR(data_pagamento)=:a GROUP BY MONTH(data_pagamento)');
        $dm->execute([':a' => $ano]);
        $desMes = []; foreach ($dm->fetchAll(PDO::FETCH_ASSOC) as $x) { $desMes[(int) $x['m']] = (float) $x['t']; }

        $rows = []; $acum = 0; $sem = true;
        for ($m = 1; $m <= 12; $m++) {
            $rec = $recMes[$m] ?? 0.0; $des = $desMes[$m] ?? 0.0; $sm = $rec - $des; $acum += $sm;
            if ($rec > 0 || $des > 0) { $sem = false; }
            $rows[] = [$meses[$m], $rec, $des, $sm, $acum];
        }

        return [
            'titulo'    => 'Relatório Anual',
            'periodo'   => 'Ano de ' . $ano,
            'filename'  => 'relatorio_anual_' . $ano,
            'sem_dados' => $sem,
            'blocks'    => [[
                'title'     => null,
                'headers'   => ['Mês', 'Receitas', 'Despesas', 'Saldo do Mês', 'Saldo Acumulado'],
                'col_types' => ['str', 'money', 'money', 'money', 'money'],
                'rows'      => $rows,
                'totals'    => null,
            ]],
        ];
    }

    function relatorioCategoriaBlocos(PDO $pdo, array $get): array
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

        $rows = [];
        foreach ($cats as $i => $c) {
            $pct = $total > 0 ? ($c['total'] / $total) * 100 : 0;
            $rows[] = [($i + 1), $c['categoria'], (float) $c['total'], $pct];
        }

        return [
            'titulo'    => 'Relatório por Categoria (' . ($t === 'receita' ? 'Receitas' : 'Despesas') . ')',
            'periodo'   => formatarData($ini) . ' até ' . formatarData($fim),
            'filename'  => 'relatorio_categoria_' . $ini . '_a_' . $fim,
            'sem_dados' => empty($cats),
            'blocks'    => [[
                'title'     => null,
                'headers'   => ['#', 'Categoria', 'Valor', '%'],
                'col_types' => ['int', 'str', 'money', 'pct'],
                'rows'      => $rows,
                'totals'    => ['', 'Total', $total, 100],
            ]],
        ];
    }

    /**
     * Emite o relatório como CSV puro (sem dependências externas).
     * Delimitador ';' e BOM UTF-8 para compatibilidade com Excel pt-BR.
     */
    function emitirCsv(array $rel): void
    {
        $filename = $rel['filename'] . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $out = fopen('php://output', 'w');
        fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8
        fputcsv($out, [INSTITUICAO_NOME], ';');
        fputcsv($out, [$rel['titulo'] . ' - ' . $rel['periodo']], ';');
        fputcsv($out, [], ';');

        if ($rel['sem_dados']) {
            fputcsv($out, ['Nenhum dado encontrado para o periodo informado.'], ';');
            fclose($out);
            exit;
        }

        foreach ($rel['blocks'] as $blk) {
            if (!empty($blk['title'])) {
                fputcsv($out, [$blk['title']], ';');
            }
            fputcsv($out, $blk['headers'], ';');
            foreach ($blk['rows'] as $row) {
                $line = [];
                foreach ($row as $idx => $val) {
                    $line[] = formatarValorCsv($val, $blk['col_types'][$idx] ?? 'str');
                }
                fputcsv($out, $line, ';');
            }
            if (!empty($blk['totals'])) {
                $line = [];
                foreach ($blk['totals'] as $idx => $val) {
                    if ($val === null) { $line[] = ''; continue; }
                    $line[] = formatarValorCsv($val, $blk['col_types'][$idx] ?? 'str');
                }
                fputcsv($out, $line, ';');
            }
            fputcsv($out, [], ';');
        }
        fclose($out);
        exit;
    }

    function formatarValorCsv($val, string $type)
    {
        if ($type === 'money') {
            return formatarMoeda((float) $val);
        }
        if ($type === 'date') {
            return $val ? formatarData($val) : '';
        }
        if ($type === 'pct') {
            return number_format((float) $val, 1, ',', '.') . '%';
        }
        return $val;
    }
}
