# /backups

Backups (dumps) do banco de dados `tesouraria_db`.

- Armazene arquivos `.sql` gerados por rotina de backup.
- Esta pasta é **protegida** contra acesso via navegador (`.htaccess` na raiz).
- Nunca versione backups com dados sensíveis em repositórios públicos.
- Recomende-se automatizar com `mysqldump` em tarefa agendada.
