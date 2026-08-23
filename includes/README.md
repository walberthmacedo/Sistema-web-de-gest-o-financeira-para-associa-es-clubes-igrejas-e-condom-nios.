# /includes

Componentes reutilizáveis e lógica de apoio da aplicação.

- `header.php` — início do HTML, `<head>` com Bootstrap 5 (CDN), navbar superior e abertura do layout.
- `sidebar.php` — menu lateral fixo com navegação por módulo e controle de acesso por perfil.
- `footer.php` — fechamento do HTML, inclusão de scripts (Bootstrap, Chart.js, jQuery) e footer.
- `functions.php` — funções auxiliares (sanitização, validação, formatação de moeda/datas, logs).
- `auth_check.php` — verifica sessão ativa e nível de permissão (`admin`, `tesoureiro`, `consulta`).

Inclua via `require_once` no topo de cada página protegida.
