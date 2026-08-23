<?php
/**
 * Tesouraria Pro — Funções utilitárias reutilizáveis
 *
 * Funções globais de formatação, sanitização, validação, autenticação,
 * navegação, alertas e auditoria.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!function_exists('formatarMoeda')) {
    /**
     * Formata um valor numérico como moeda brasileira.
     *
     * @param float|int|string $valor Valor a ser formatado
     * @return string Ex.: "R$ 1.234,56"
     */
    function formatarMoeda($valor): string
    {
        $numero = is_numeric($valor) ? (float) $valor : 0.0;
        return 'R$ ' . number_format($numero, 2, ',', '.');
    }
}

if (!function_exists('formatarData')) {
    /**
     * Formata uma data para o padrão brasileiro (ou outro formato informado).
     *
     * @param string $data Data em formato compatível com DateTime
     * @param string $formato Formato de saída (padrão 'd/m/Y')
     * @return string Data formatada ou string vazia se inválida
     */
    function formatarData(string $data, string $formato = 'd/m/Y'): string
    {
        if (empty($data)) {
            return '';
        }

        try {
            $dt = new DateTime($data);
        } catch (Exception $e) {
            return '';
        }

        return $dt->format($formato);
    }
}

if (!function_exists('formatarTamanhoArquivo')) {
    /**
     * Formata um tamanho em bytes para leitura humana (pt-BR).
     *
     * @param int $bytes
     * @param int $casas Casas decimais para KB/MB/GB
     * @return string Ex.: "1,25 MB"
     */
    function formatarTamanhoArquivo(int $bytes, int $casas = 2): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $unidades = ['B', 'KB', 'MB', 'GB', 'TB'];
        $fator = floor(log($bytes, 1024));
        $fator = min($fator, count($unidades) - 1);
        $valor = $bytes / (1024 ** $fator);
        $valorFormatado = number_format($valor, $fator === 0 ? 0 : $casas, ',', '.');
        return $valorFormatado . ' ' . $unidades[$fator];
    }
}

if (!function_exists('sanitizarInput')) {
    /**
     * Sanitiza uma entrada de dados para uso seguro na aplicação.
     *
     * @param mixed $dado Dado a ser sanitizado
     * @return mixed Dado tratado (string sem tags e com espaços cortados)
     */
    function sanitizarInput($dado)
    {
        if (is_array($dado)) {
            return array_map('sanitizarInput', $dado);
        }

        if (is_string($dado)) {
            $dado = trim($dado);
            $dado = stripslashes($dado);
            $dado = htmlspecialchars($dado, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $dado;
    }
}

if (!function_exists('validarCPF')) {
    /**
     * Valida um número de CPF (com ou sem máscara).
     *
     * @param string $cpf CPF informado
     * @return bool True se válido
     */
    function validarCPF(string $cpf): bool
    {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);

        if (strlen($cpf) !== 11) {
            return false;
        }

        if (preg_match('/(\d)\1{10}/', $cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) {
                $soma += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $resto = ($soma * 10) % 11;
            if ($resto === 10) {
                $resto = 0;
            }
            if ($resto !== (int) $cpf[$t]) {
                return false;
            }
        }

        return true;
    }
}

if (!function_exists('validarEmail')) {
    /**
     * Valida um endereço de e-mail.
     *
     * @param string $email E-mail informado
     * @return bool True se válido
     */
    function validarEmail(string $email): bool
    {
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('gerarSenhaHash')) {
    /**
     * Gera um hash seguro para senha (bcrypt).
     *
     * @param string $senha Senha em texto puro
     * @return string Hash gerado
     */
    function gerarSenhaHash(string $senha): string
    {
        return password_hash($senha, PASSWORD_DEFAULT);
    }
}

if (!function_exists('verificarSenha')) {
    /**
     * Verifica se uma senha corresponde a um hash armazenado.
     *
     * @param string $senha Senha em texto puro
     * @param string $hash Hash armazenado
     * @return bool True se corresponder
     */
    function verificarSenha(string $senha, string $hash): bool
    {
        return password_verify($senha, $hash);
    }
}

if (!function_exists('redirecionar')) {
    /**
     * Redireciona o usuário para uma URL (interna ou externa).
     *
     * @param string $url URL de destino
     * @return void
     */
    function redirecionar(string $url): void
    {
        if (!preg_match('#^https?://#i', $url) && strpos($url, '/') !== 0) {
            $url = APP_BASE_URL . '/' . ltrim($url, '/');
        }

        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('exibirAlerta')) {
    /**
     * Gera o HTML de um alerta Bootstrap 5.
     *
     * @param string $tipo Tipo do alerta (success, danger, warning, info, primary, etc.)
     * @param string $mensagem Texto da mensagem
     * @return string HTML do alerta
     */
    function exibirAlerta(string $tipo, string $mensagem): string
    {
        $tiposPermitidos = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'];
        $tipo = in_array($tipo, $tiposPermitidos, true) ? $tipo : 'info';

        return sprintf(
            '<div class="alert alert-%s alert-dismissible fade show" role="alert">%s'
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button></div>',
            htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8')
        );
    }
}

if (!function_exists('estadoVazioTabela')) {
    /**
     * Renderiza uma linha de "estado vazio" amigável para uso dentro de <table>.
     *
     * @param int    $colspan  Quantidade de colunas da tabela
     * @param string $icone    Classe do ícone Bootstrap (ex.: 'bi-inbox')
     * @param string $titulo   Título curto (ex.: 'Nenhuma receita encontrada')
     * @param string $mensagem Sugestão de ação para o usuário
     */
    function estadoVazioTabela(int $colspan, string $icone, string $titulo, string $mensagem): string
    {
        return '<tr><td colspan="' . (int) $colspan . '" class="text-center py-5">'
            . '<div class="text-secondary">'
            . '<i class="bi ' . htmlspecialchars($icone, ENT_QUOTES, 'UTF-8') . ' fs-1 d-block mb-2 opacity-75"></i>'
            . '<div class="fw-semibold">' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</div>'
            . '<div class="small">' . htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') . '</div>'
            . '</div></td></tr>';
    }
}

if (!function_exists('estadoVazioBloco')) {
    /**
     * Renderiza um bloco de "estado vazio" amigável (fora de tabelas).
     *
     * @param string $icone    Classe do ícone Bootstrap
     * @param string $titulo   Título curto
     * @param string $mensagem Sugestão de ação
     * @param string $acaoHtml HTML opcional de call-to-action (botão/link)
     */
    function estadoVazioBloco(string $icone, string $titulo, string $mensagem, string $acaoHtml = ''): string
    {
        return '<div class="text-center text-secondary py-5">'
            . '<i class="bi ' . htmlspecialchars($icone, ENT_QUOTES, 'UTF-8') . ' fs-1 d-block mb-2 opacity-75"></i>'
            . '<div class="fw-semibold">' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</div>'
            . '<div class="small mb-3">' . htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') . '</div>'
            . $acaoHtml
            . '</div>';
    }
}

if (!function_exists('registrarLog')) {
    /**
     * Registra uma ação de auditoria na tabela logs_auditoria.
     *
     * @param int|null    $usuario_id    ID do usuário responsável (ou null)
     * @param string      $acao          Ação executada (ex.: 'criar', 'editar', 'excluir')
     * @param string      $tabela        Nome da tabela afetada
     * @param int|null    $registro_id   ID do registro afetado (ou null)
     * @param array|null  $dados_antes   Estado anterior (array associativo)
     * @param array|null  $dados_depois  Estado novo (array associativo)
     * @return bool True se registrado com sucesso
     */
    function registrarLog(
        ?int $usuario_id,
        string $acao,
        string $tabela,
        ?int $registro_id,
        ?array $dados_antes = null,
        ?array $dados_depois = null
    ): bool {
        try {
            $pdo = Database::getInstance()->getConnection();

            $sql = 'INSERT INTO logs_auditoria
                (usuario_id, acao, tabela_afetada, registro_id, dados_anteriores, dados_novos, ip)
                VALUES (:usuario_id, :acao, :tabela, :registro_id, :dados_antes, :dados_depois, :ip)';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':usuario_id'   => $usuario_id,
                ':acao'         => $acao,
                ':tabela'       => $tabela,
                ':registro_id'  => $registro_id,
                ':dados_antes'  => $dados_antes !== null ? json_encode($dados_antes, JSON_UNESCAPED_UNICODE) : null,
                ':dados_depois' => $dados_depois !== null ? json_encode($dados_depois, JSON_UNESCAPED_UNICODE) : null,
                ':ip'           => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);

            return true;
        } catch (PDOException $e) {
            if (APP_ENV === 'production') {
                error_log('[' . SITE_NAME . '] Falha ao registrar log: ' . $e->getMessage());
                return false;
            }
            error_log('Falha ao registrar log: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('enviarEmail')) {
    /**
     * Envia um e-mail (simulado).
     *
     * ATENÇÃO: Esta é uma SIMULAÇÃO. Para envio real, integre uma bibliedade
     * de e-mail (ex.: PHPMailer) com SMTP autenticado, substituindo o corpo
     * desta função por algo como:
     *
     *   $mail = new PHPMailer(true);
     *   $mail->isSMTP();
     *   $mail->Host = 'smtp.exemplo.com';
     *   $mail->SMTPAuth = true;
     *   $mail->Username = 'no-reply@exemplo.com';
     *   $mail->Password = 'senha';
     *   $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
     *   $mail->Port = 587;
     *   $mail->setFrom('no-reply@exemplo.com', SITE_NAME);
     *   $mail->addAddress($para);
     *   $mail->Subject = $assunto;
     *   $mail->isHTML(true);
     *   $mail->Body = $corpo;
     *   return $mail->send();
     *
     * @param string $para   Endereço de destino
     * @param string $assunto Assunto do e-mail
     * @param string $corpo   Corpo da mensagem (HTML)
     * @return bool True se o "envio" foi concluído
     */
    function enviarEmail(string $para, string $assunto, string $corpo): bool
    {
        if (!validarEmail($para)) {
            return false;
        }

        // --- SIMULAÇÃO DE ENVIO ---
        // Em produção, substitua pelo bloco PHPMailer/SMTP comentado acima.
        if (APP_ENV === 'production') {
            error_log('[' . SITE_NAME . '] E-mail (simulado) para ' . $para . ' — Assunto: ' . $assunto);
        } else {
            error_log("=== SIMULAÇÃO DE E-MAIL ===\nPara: {$para}\nAssunto: {$assunto}\nCorpo:\n{$corpo}\n=========================");
        }

        return true;
    }
}

if (!function_exists('validarSenhaForte')) {
    /**
     * Valida se uma senha atende aos critérios de segurança.
     *
     * Requisitos: mínimo 8 caracteres, 1 letra maiúscula e 1 número.
     *
     * @param string $senha Senha em texto puro
     * @return bool True se atende aos critérios
     */
    function validarSenhaForte(string $senha): bool
    {
        if (strlen($senha) < 8) {
            return false;
        }
        if (!preg_match('/[A-Z]/', $senha)) {
            return false;
        }
        if (!preg_match('/[0-9]/', $senha)) {
            return false;
        }
        return true;
    }
}

if (!function_exists('gerarNotificacao')) {
    /**
     * Gera uma notificação do sistema.
     *
     * @param int|null    $usuario_id Destinatário (null = broadcast)
     * @param int|null    $membro_id  Membro relacionado (se houver)
     * @param string      $tipo       Classificação (ex.: 'mens_vencimento', 'mens_atrasada', 'saldo_baixo')
     * @param string      $mensagem   Texto da notificação
     * @return bool
     */
    function gerarNotificacao(?int $usuario_id, ?int $membro_id, string $tipo, string $mensagem): bool
    {
        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare(
                'INSERT INTO notificacoes (usuario_id, membro_id, tipo, mensagem) VALUES (:u, :m, :t, :msg)'
            );
            return $stmt->execute([
                ':u'   => $usuario_id,
                ':m'   => $membro_id,
                ':t'   => $tipo,
                ':msg' => $mensagem,
            ]);
        } catch (Throwable $e) {
            if (APP_ENV === 'production') {
                error_log('[' . SITE_NAME . '] Falha ao gerar notificação: ' . $e->getMessage());
            }
            return false;
        }
    }
}

if (!function_exists('notificacaoExiste')) {
    /**
     * Verifica se já existe uma notificação não lida igual (mesmo tipo/destinatário/referência).
     *
     * @param PDO         $pdo
     * @param int|null    $usuario_id
     * @param string      $tipo
     * @param int|null    $membro_id
     * @return bool
     */
    function notificacaoExiste(PDO $pdo, ?int $usuario_id, string $tipo, ?int $membro_id): bool
    {
        if ($membro_id !== null) {
            $sql = 'SELECT COUNT(*) FROM notificacoes WHERE usuario_id <=> :u AND tipo = :t AND membro_id = :m AND lida = 0';
            $params = [':u' => $usuario_id, ':t' => $tipo, ':m' => $membro_id];
        } else {
            $sql = 'SELECT COUNT(*) FROM notificacoes WHERE usuario_id <=> :u AND tipo = :t AND membro_id IS NULL AND lida = 0';
            $params = [':u' => $usuario_id, ':t' => $tipo];
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }
}

if (!function_exists('gerarNotificacoesAutomaticas')) {
    /**
     * Rotina de manutenção: cria notificações automáticas para gestores (admin/tesoureiro).
     *   - mensalidades que vencem em 3 dias
     *   - mensalidades atrasadas
     *   - saldo de conta abaixo do limite configurável
     *
     * @param PDO    $pdo
     * @param float  $limiteSaldo Limite para alerta de saldo baixo
     * @return int Quantidade de notificações criadas
     */
    function gerarNotificacoesAutomaticas(PDO $pdo, float $limiteSaldo = 100.0): int
    {
        $gestores = $pdo->query("SELECT id FROM usuarios WHERE ativo = 1 AND perfil IN ('admin', 'tesoureiro')")
            ->fetchAll(PDO::FETCH_COLUMN);
        if (empty($gestores)) {
            return 0;
        }

        $criadas = 0;

        // 1) Mensalidades que vencem em 3 dias
        $stmtVen = $pdo->prepare(
            'SELECT m.id, m.membro_id, mb.nome, m.data_vencimento
             FROM mensalidades m JOIN membros mb ON mb.id = m.membro_id
             WHERE m.status = \'pendente\' AND m.data_vencimento = DATE_ADD(CURDATE(), INTERVAL 3 DAY)'
        );
        $stmtVen->execute();
        foreach ($stmtVen->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $msg = 'A mensalidade de ' . $m['nome'] . ' vence em 3 dias (' . formatarData($m['data_vencimento']) . ').';
            foreach ($gestores as $uid) {
                if (!notificacaoExiste($pdo, $uid, 'mens_vencimento', $m['membro_id'])) {
                    if (gerarNotificacao($uid, $m['membro_id'], 'mens_vencimento', $msg)) {
                        $criadas++;
                    }
                }
            }
        }

        // 2) Mensalidades atrasadas
        $stmtAtr = $pdo->prepare(
            'SELECT m.id, m.membro_id, mb.nome, m.data_vencimento
             FROM mensalidades m JOIN membros mb ON mb.id = m.membro_id
             WHERE m.status = \'atrasado\''
        );
        $stmtAtr->execute();
        foreach ($stmtAtr->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $msg = 'Mensalidade de ' . $m['nome'] . ' está atrasada (vencimento ' . formatarData($m['data_vencimento']) . ').';
            foreach ($gestores as $uid) {
                if (!notificacaoExiste($pdo, $uid, 'mens_atrasada', $m['membro_id'])) {
                    if (gerarNotificacao($uid, $m['membro_id'], 'mens_atrasada', $msg)) {
                        $criadas++;
                    }
                }
            }
        }

        // 3) Saldo de conta abaixo do limite
        $stmtContas = $pdo->prepare('SELECT id, nome, saldo_atual FROM contas_bancarias WHERE saldo_atual < :limite');
        $stmtContas->execute([':limite' => $limiteSaldo]);
        foreach ($stmtContas->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $msg = 'O saldo da conta ' . $c['nome'] . ' está abaixo do limite (' . formatarMoeda($c['saldo_atual']) . ').';
            foreach ($gestores as $uid) {
                if (!notificacaoExiste($pdo, $uid, 'saldo_baixo', null)) {
                    if (gerarNotificacao($uid, null, 'saldo_baixo', $msg)) {
                        $criadas++;
                    }
                }
            }
        }

        return $criadas;
    }
}

if (!function_exists('processarUploadComprovante')) {
    /**
     * Processa o upload de um comprovante (imagem ou PDF).
     *
     * @param array  $arquivo  Elemento de $_FILES
     * @param string $pasta    Subpasta dentro de /uploads (ex.: 'comprovantes')
     * @return string|null Caminho relativo (a /uploads) ou null se não enviado/inválido
     */
    function processarUploadComprovante(array $arquivo, string $pasta): ?string
    {
        if (!isset($arquivo['error']) || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($arquivo['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        // Tipos permitidos conforme política de segurança: apenas jpg, png e pdf.
        $permitidos = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($arquivo['name'] ?? '', PATHINFO_EXTENSION));
        if (!in_array($ext, $permitidos, true)) {
            return null;
        }
        if (!isset($arquivo['size']) || $arquivo['size'] > 5 * 1024 * 1024) {
            return null;
        }

        // Validação do tipo MIME real para impedir upload de script disfarçado
        // de imagem/documento (ex.: um .php renomeado para .jpg).
        $mimePermitidos = ['image/jpeg', 'image/png', 'application/pdf'];
        $mime = null;
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($arquivo['tmp_name']);
        } elseif (class_exists('finfo')) {
            $fi = new finfo(FILEINFO_MIME_TYPE);
            $mime = $fi->file($arquivo['tmp_name']);
        }
        $mapaMimeExt = [
            'image/jpeg'      => ['jpg', 'jpeg'],
            'image/png'       => ['png'],
            'application/pdf' => ['pdf'],
        ];
        if ($mime === null || !isset($mapaMimeExt[$mime]) || !in_array($ext, $mapaMimeExt[$mime], true)) {
            return null;
        }

        $destino = APP_ROOT . '/uploads/' . $pasta;
        if (!is_dir($destino)) {
            mkdir($destino, 0755, true);
        }

        // Nome exclusivamente aleatório: evita sobrescrita, enumeration e o uso
        // do nome original (que poderia conter caracteres perigosos).
        $nome = bin2hex(random_bytes(16)) . '.' . $ext;
        $caminho = $destino . DIRECTORY_SEPARATOR . $nome;
        if (move_uploaded_file($arquivo['tmp_name'], $caminho)) {
            @chmod($caminho, 0644);
            return $pasta . '/' . $nome;
        }

        return null;
    }
}

if (!function_exists('obterConfig')) {
    /**
     * Lê o valor de uma configuração global (tabela configuracoes).
     *
     * @param string $chave  Chave da configuração
     * @param mixed  $padrao Valor retornado se a chave não existir ou o banco falhar
     * @return mixed
     */
    function obterConfig(string $chave, $padrao = null)
    {
        static $cache = [];
        if (array_key_exists($chave, $cache)) {
            return $cache[$chave];
        }

        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare('SELECT valor FROM configuracoes WHERE chave = :c');
            $stmt->execute([':c' => $chave]);
            $valor = $stmt->fetchColumn();
            $cache[$chave] = ($valor !== false) ? $valor : $padrao;
        } catch (Throwable $e) {
            $cache[$chave] = $padrao;
        }

        return $cache[$chave];
    }
}

if (!function_exists('definirConfig')) {
    /**
     * Define (insere ou atualiza) uma configuração global.
     *
     * @param string $chave      Chave da configuração
     * @param mixed  $valor      Valor a ser armazenado
     * @param string $descricao  Descrição legível (usada na 1ª inserção)
     * @return bool
     */
    function definirConfig(string $chave, $valor, string $descricao = ''): bool
    {
        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare(
                'INSERT INTO configuracoes (chave, valor, descricao)
                 VALUES (:c, :v, :d)
                 ON DUPLICATE KEY UPDATE valor = :v2, descricao = :d2'
            );
            return $stmt->execute([
                ':c'  => $chave,
                ':v'  => (string) $valor,
                ':d'  => $descricao,
                ':v2' => (string) $valor,
                ':d2' => $descricao,
            ]);
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('removerComprovante')) {
    /**
     * Remove um arquivo de comprovante anterior do disco.
     *
     * @param string|null $caminhoRelativo Caminho relativo a /uploads
     * @return void
     */
    function removerComprovante(?string $caminhoRelativo): void
    {
        if ($caminhoRelativo) {
            $arquivo = APP_ROOT . '/uploads/' . $caminhoRelativo;
            if (is_file($arquivo)) {
                @unlink($arquivo);
            }
        }
    }
}

if (!function_exists('dataUltimoFechamento')) {
    /**
     * Retorna a data do último fechamento de caixa (ou null se não houver).
     *
     * @param PDO $pdo
     * @return string|null Data (Y-m-d) ou null
     */
    function dataUltimoFechamento(PDO $pdo): ?string
    {
        $stmt = $pdo->prepare('SELECT MAX(data_fechamento) FROM fechamento_caixa');
        $stmt->execute();
        $data = $stmt->fetchColumn();
        return $data ?: null;
    }
}

if (!function_exists('atualizarMensalidadesAtrasadas')) {
    /**
     * Rotina de manutenção: marca como 'atrasado' toda mensalidade 'pendente'
     * cuja data de vencimento já passou.
     *
     * @param PDO $pdo Conexão ativa
     * @return int Quantidade de registros atualizados
     */
    function atualizarMensalidadesAtrasadas(PDO $pdo): int
    {
        $stmt = $pdo->prepare(
            "UPDATE mensalidades SET status = 'atrasado'
             WHERE status = 'pendente' AND data_vencimento < CURDATE()"
        );
        $stmt->execute();

        return (int) $stmt->rowCount();
    }
}

if (!function_exists('gerarTokenCsrf')) {
    /**
     * Gera (ou retorna) o token CSRF da sessão atual.
     *
     * @return string Token CSRF
     */
    function gerarTokenCsrf(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('validarTokenCsrf')) {
    /**
     * Valida o token CSRF enviado contra o da sessão.
     *
     * @param string|null $token Token recebido do formulário
     * @return bool True se válido
     */
    function validarTokenCsrf(?string $token): bool
    {
        return isset($_SESSION['csrf_token'])
            && is_string($token)
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Valida o token CSRF de uma requisição HTTP, aceitando o token vindo de:
     *  - um campo de formulário (csrf_token), ou
     *  - do cabeçalho HTTP X-CSRF-Token (usado em chamadas fetch/AJAX).
     *
     * @return bool True se o token for válido
     */
    function validarCsrfRequest(): bool
    {
        $token = $_POST['csrf_token'] ?? null;
        if ($token === null && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
        }
        return validarTokenCsrf($token);
    }
}

if (!function_exists('valorPorExtenso')) {
    /**
     * Converte um valor monetário em sua escrita por extenso (pt-BR).
     * Ex.: 1234.56 => "mil duzentos e trinta e quatro reais e cinquenta e seis centavos"
     *
     * @param float|int|string $valor
     * @return string
     */
    function valorPorExtenso($valor): string
    {
        $numero = is_numeric($valor) ? (float) $valor : 0.0;
        $numero = round($numero, 2);

        $inteiro = (int) floor($numero);
        $centavos = (int) round(($numero - $inteiro) * 100);

        if ($inteiro === 0) {
            if ($centavos === 0) {
                return 'zero reais';
            }
            return numeroPorExtenso($centavos) . ($centavos === 1 ? ' centavo' : ' centavos');
        }

        $texto = numeroPorExtenso($inteiro) . ($inteiro === 1 ? ' real' : ' reais');

        if ($centavos > 0) {
            $texto .= ' e ' . numeroPorExtenso($centavos) . ($centavos === 1 ? ' centavo' : ' centavos');
        }

        return $texto;
    }
}

if (!function_exists('numeroPorExtenso')) {
    /**
     * Converte um número inteiro (0 a 999.999.999.999) por extenso em pt-BR.
     *
     * @param int $numero
     * @return string
     */
    function numeroPorExtenso(int $numero): string
    {
        if ($numero === 0) {
            return 'zero';
        }
        if ($numero < 0) {
            return 'menos ' . numeroPorExtenso(-$numero);
        }

        $unidades = ['', 'um', 'dois', 'três', 'quatro', 'cinco', 'seis', 'sete', 'oito', 'nove',
            'dez', 'onze', 'doze', 'treze', 'catorze', 'quinze', 'dezesseis', 'dezessete', 'dezoito', 'dezenove'];
        $dezenas = ['', 'dez', 'vinte', 'trinta', 'quarenta', 'cinquenta', 'sessenta', 'setenta', 'oitenta', 'noventa'];
        $centenas = ['', 'cento', 'duzentos', 'trezentos', 'quatrocentos', 'quinhentos', 'seiscentos', 'setecentos', 'oitocentos', 'novecentos'];

        $grupos = [];
        $temp = $numero;
        while ($temp > 0) {
            $grupos[] = $temp % 1000;
            $temp = intdiv($temp, 1000);
        }

        $escalasSing = ['', 'mil', 'milhão', 'bilhão', 'trilhão'];
        $escalasPlur = ['', 'mil', 'milhões', 'bilhões', 'trilhões'];

        $partes = [];
        $total = count($grupos);
        for ($i = $total - 1; $i >= 0; $i--) {
            $g = $grupos[$i];
            if ($g === 0) {
                continue;
            }
            $txt = extensoTresDigitos($g, $unidades, $dezenas, $centenas);

            if ($i === 0) {
                $partes[] = $txt;
            } elseif ($i === 1) {
                // "mil" não flexiona (e evita "um mil")
                $partes[] = ($g === 1) ? 'mil' : $txt . ' mil';
            } else {
                $partes[] = $txt . ' ' . ($g === 1 ? $escalasSing[$i] : $escalasPlur[$i]);
            }
        }

        return implode(' e ', $partes);
    }
}

if (!function_exists('extensoTresDigitos')) {
    /**
     * Escreve por extenso um grupo de até 3 dígitos (0–999).
     *
     * @param int   $g
     * @param array $u Unidades (0–19)
     * @param array $d Dezenas (0–90)
     * @param array $c Centenas (0–900)
     * @return string
     */
    function extensoTresDigitos(int $g, array $u, array $d, array $c): string
    {
        if ($g === 100) {
            return 'cem';
        }

        $h = intdiv($g, 100);
        $resto = $g % 100;
        $out = '';

        if ($h > 0) {
            $out .= $c[$h];
            if ($resto > 0) {
                $out .= ' e ';
            }
        }

        if ($resto >= 20) {
            $out .= $d[intdiv($resto, 10)];
            if ($resto % 10 > 0) {
                $out .= ' e ' . $u[$resto % 10];
            }
        } elseif ($resto >= 10) {
            $out .= $u[$resto]; // 10–19 estão em $u
        } elseif ($resto > 0) {
            $out .= $u[$resto];
        }

        return $out;
    }
}
