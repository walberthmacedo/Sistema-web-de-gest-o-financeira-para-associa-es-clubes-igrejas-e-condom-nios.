# /pages

Uma pasta por módulo do sistema. Cada módulo agrupa suas views (telas) PHP.

Sugestão de módulos:
- `dashboard/` — resumo financeiro, gráficos e indicadores.
- `membros/` — cadastro e gestão de associados.
- `receitas/` — lançamento e listagem de receitas.
- `despesas/` — lançamento e listagem de despesas.
- `mensalidades/` — controle de mensalidades dos membros.
- `contas/` — contas bancárias e caixa.
- `relatorios/` — relatórios e exportações.
- `usuarios/` — gestão de usuários e perfis (admin).
- `fechamento/` — fechamento de caixa.

Cada página deve iniciar com `require_once` de `header.php`, `sidebar.php`,
`auth_check.php` e terminar com `footer.php`.
