# /config

Pasta de configuração do **Tesouraria Pro**.

Contém arquivos sensíveis que **não devem ser acessados diretamente via navegador**
(protegidos pelo `.htaccess` na raiz):

- `database.php` — configura a conexão PDO com o MySQL (`tesouraria_db`).
- `config.php` — constantes globais, chaves, time zone e parâmetros do sistema.

Manténha estes arquivos fora do controle de versão se contiverem credenciais reais
(use um exemplo `config.example.php` para compartilhar).
