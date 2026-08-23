<?php
/**
 * Tesouraria Pro — Conexão com o banco de dados (PDO, padrão Singleton)
 *
 * Requer config/config.php para as constantes de conexão.
 */

require_once __DIR__ . '/config.php';

class Database
{
    /** @var ?Database Instância única (Singleton) */
    private static ?Database $instance = null;

    /** @var ?PDO Conexão PDO reutilizável */
    private ?PDO $connection = null;

    /**
     * Construtor privado — impede instanciação direta (Singleton).
     */
    private function __construct()
    {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
        ];

        try {
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $this->handleConnectionError($e);
        }
    }

    /**
     * Retorna a instância única da conexão (cria se necessário).
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Retorna a conexão PDO reutilizável em todo o projeto.
     */
    public function getConnection(): PDO
    {
        return $this->connection;
    }

    /**
     * Trata erros de conexão sem expor dados sensíveis em produção.
     */
    private function handleConnectionError(PDOException $e): void
    {
        if (APP_ENV === 'production') {
            error_log('[' . SITE_NAME . '] Falha na conexão com o banco: ' . $e->getMessage());
            http_response_code(503);
            exit('Erro ao conectar com o banco de dados. Tente novamente mais tarde.');
        }

        http_response_code(503);
        exit('Erro ao conectar com o banco de dados: ' . $e->getMessage());
    }

    /**
     * Impede clonagem da instância (Singleton).
     */
    private function __clone() {}

    /**
     * Impede deserialização da instância (Singleton).
     */
    public function __wakeup()
    {
        throw new BadMethodCallException('Não é possível deserializar o Singleton Database.');
    }
}
