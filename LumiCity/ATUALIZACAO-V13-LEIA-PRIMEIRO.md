# LumiCity V13 — histórico paginado, reparo simulado e relatos vinculados

## Instalação
1. Exporte o banco `lumicity` pelo phpMyAdmin e faça backup da pasta `C:\xampp\htdocs\LumiCity`.
2. Encerre os processos `INICIAR-LUMICITY.bat` e `INICIAR-MOTOR-IOT.bat`.
3. Substitua os arquivos do projeto pelo conteúdo desta versão.
4. No phpMyAdmin, selecione `lumicity` e importe **somente** `database/migracao_v13.sql` uma vez. Não reaplique migrações antigas.
5. Inicie os dois processos, abra `http://127.0.0.1:8085` e recarregue com Ctrl+F5.

## Respostas aos problemas
- **Acesso da equipe técnica:** pode consultar equipamentos, leituras e as ordens operacionais, sem gerenciar usuários nem consultar relatos particulares de outras pessoas.
- **Depois do reparo:** o motor IoT é simulado; o registro de conclusão da ordem muda o cenário associado para `normal`. O painel só mudará após a **próxima medição efetivamente gravada** (em até 10 segundos com o motor iniciado). As leituras antigas nunca são alteradas. Em produção, uma nova medição física deve confirmar a correção.
- **Histórico:** 20 leituras por página, com Anterior/Próxima. API faz paginação real, consultando o MariaDB.
- **Relato do cidadão:** vinculação NÃO deve ser inferida somente pelo endereço. Em **Manutenção → Vincular relatos**, administrador/gestor seleciona quais protocolos tratam do mesmo defeito. Quando o técnico conclui, os relatos vinculados passam a `resolvida`, visível em **Meus relatos**. Também é possível vincular retrospectivamente a uma ordem concluída para corrigir um protocolo antigo, após confirmação de que era o mesmo defeito.
- **Limitação:** não há notificação por e-mail/push; o cidadão vê a atualização ao abrir ou atualizar a página. A conclusão técnica não equivale à comprovação elétrica em ambiente real.

## Teste recomendado
Crie um relato de cidadão, confirme-o, encaminhe ordem e vincule o relato à ordem. Como técnico, assuma a ordem e conclua com texto e fotos. Em conta de cidadão, verifique `Resolvida`. Com o motor ligado, aguarde a próxima leitura e confira `Normal` no monitoramento.
