# LumiCity V5 — Navegação, perfil e relatos

1. Faça backup da pasta LumiCity e exporte o banco lumicity no phpMyAdmin.
2. Pare o servidor iniciado pelo INICIAR-LUMICITY.bat (Ctrl+C).
3. Copie o conteúdo desta pasta LumiCity sobre C:\xampp\htdocs\LumiCity, substituindo os arquivos.
4. Importe **somente** database/migracao_v5.sql no banco lumicity. Execute uma única vez.
5. Inicie o servidor e use Ctrl+F5 para atualizar.

## Mudanças
- O menu de conta substitui os atalhos da barra lateral; use Voltar ao menu para retornar.
- Acessibilidade passa a aplicar as escolhas imediatamente.
- Formulários de usuários em janelas internas.
- Relatos e suas fotos são exibidos em uma janela interna (não nova aba).
- Foto de perfil é armazenada fora da pasta pública; desativação exige confirmação e senha.
- A exclusão solicitada foi implementada como desativação para preservar auditoria e ocorrências.

Não reimporte schema.sql nem migrações anteriores. Banco e fotos já existentes são preservados.
