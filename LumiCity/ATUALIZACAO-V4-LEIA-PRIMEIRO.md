# LumiCity V4 — instruções

1. Faça backup da pasta C:\xampp\htdocs\LumiCity e exporte o banco `lumicity` pelo phpMyAdmin.
2. Feche o servidor local com Ctrl+C.
3. Copie os arquivos desta pasta LumiCity para C:\xampp\htdocs\LumiCity, substituindo os existentes.
4. No phpMyAdmin, banco lumicity, importe **somente** `database/migracao_v4.sql` (uma vez). NÃO importe schema.sql nem migrações antigas.
5. Execute INICIAR-LUMICITY.bat e abra http://127.0.0.1:8085/ (Ctrl+F5).
6. Teste editar um poste na Rede cadastrada; o formulário aparece no site, não em prompt.
7. Teste Mapa da cidade e seus filtros e cores; o mapa precisa de internet para os mosaicos.
8. Entre com uma conta cidadã, escolha Relatar problema, anexe 1-3 fotos JPG/PNG/WebP de até 5MB e envie.
9. Com uma conta administrativa, abra Ocorrências: descrição e links de fotos devem aparecer.
10. A aba Meus relatos aparece apenas para o cidadão; Minha conta está no rodapé do menu esquerdo.

## Segurança
As imagens são armazenadas em C:\xampp\lumicity_uploads, fora do diretório público htdocs; só são servidas após autenticação e verificação de permissão. Não publique o sistema na internet sem HTTPS e revisão adicional de segurança. O usuário root do MariaDB sem senha só deve ser usado no computador local de desenvolvimento.

## Limitações e testes
A interface foi verificada por sintaxe estática. Não foi possível executar esta versão com o banco MariaDB do seu computador. Valide as rotas, formulários e anexos localmente. As cores são fixas para alguns bairros e calculadas por hash para os demais; bairros novos podem ocasionalmente receber cores semelhantes. Os postes mantêm as coordenadas anteriormente salvas.
