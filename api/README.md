# /api

Endpoints AJAX da aplicação. Cada arquivo retorna **JSON** e é protegido por
`auth_check.php` (ou verificação de token/sessão).

Convenções:
- Nunca exibir HTML aqui; usar `header('Content-Type: application/json')`.
- Validar e sanitizar todos os inputs recebidos.
- Usar prepared statements PDO para qualquer consulta.
- Responder com `{ "success": bool, "data": ..., "message": "..." }`.

Exemplos de endpoints: `saldo.php`, `grafico_receitas.php`, `membro_buscar.php`.
