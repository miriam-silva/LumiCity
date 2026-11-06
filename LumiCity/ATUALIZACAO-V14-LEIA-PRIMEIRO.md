# LumiCity V14 — estados, ordens, recuperação e auditoria

## Instalação
1. Faça backup da pasta `C:\xampp\htdocs\LumiCity` e exporte o banco `lumicity` no phpMyAdmin.
2. Feche `INICIAR-LUMICITY.bat` e `INICIAR-MOTOR-IOT.bat` (Ctrl+C).
3. Copie o conteúdo da pasta LumiCity desta atualização para `C:\xampp\htdocs\LumiCity`, substituindo os arquivos.
4. **Não importe nenhuma migração SQL.** Usa o banco da V13.
5. Abra os dois inicializadores; acesse `http://127.0.0.1:8085/` e pressione Ctrl+F5.

## O que mudou
- Cores coerentes para estados de relatos do cidadão: em análise (amarelo), confirmado/em manutenção (azul), resolvido (verde), não confirmado (cinza). Falhas do monitoramento ficam em vermelho.
- Relatos associados a ordens mostram o número da ordem tanto em Meus relatos quanto na Administração/Manutenção; a janela de detalhes também mostra o vínculo.
- Auditoria paginada no servidor, 20 registros por página, com Anterior/Próxima.
- Em Manutenção, um administrador pode escolher **Confirmar recuperação IoT** para uma ordem concluída, especialmente ordens encerradas antes da V13. A ação exige digitar NORMALIZAR e fica registrada na auditoria.

## Como testar a recuperação simulada
1. Abra Manutenção como administrador. Na ordem concluída do poste Vila Santa Cruz, clique Confirmar recuperação IoT e digite NORMALIZAR.
2. Confirme que o motor IoT está aberto (`INICIAR-MOTOR-IOT.bat`). Uma **nova** leitura normal deve ser gerada em até um ciclo (configurado para cerca de 10 segundos).
3. No Monitoramento, clique Atualizar. O estado deve ficar normal **após a nova leitura**, não imediatamente ao confirmar a ordem.
4. No Histórico, confirme que as medições antigas de falha continuam preservadas.

## Limitações
- O teste acima apenas reconfigura o simulador acadêmico. Em hardware real, só se pode marcar recuperação por novas medições válidas.
- Não se deve normalizar um dispositivo que continua defeituoso ou que apresenta uma falha distinta posterior à ordem concluída.
- O programa não inspeciona ou altera automaticamente o banco instalado no seu computador. O fluxo real deve ser testado localmente.
