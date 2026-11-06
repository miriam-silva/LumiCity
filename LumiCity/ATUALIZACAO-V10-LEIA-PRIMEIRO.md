# LumiCity V10 — Monitoramento automático + favicon

## Antes de instalar
1. **Backup:** exporte o banco `lumicity` no phpMyAdmin e faça cópia de `C:\xampp\htdocs\LumiCity`.
2. Feche o servidor PHP com Ctrl+C, caso esteja ativo.
3. Copie o **conteúdo** da pasta `LumiCity` deste pacote sobre `C:\xampp\htdocs\LumiCity`, substituindo os arquivos correspondentes.
4. phpMyAdmin → banco `lumicity` → Importar → `database/migracao_v10.sql` **apenas uma vez**. Não reimporte o schema ou migrações anteriores.
5. Inicie o MySQL no XAMPP. Execute `INICIAR-LUMICITY.bat` (terminal 1).
6. **Em outra janela**, execute `INICIAR-MOTOR-IOT.bat` (terminal 2). A cada 60 segundos ele cria medições de todos os dispositivos virtuais ativos. O motor só roda enquanto essa segunda janela estiver aberta e o computador ligado.
7. Acesse `http://127.0.0.1:8085`, faça login e abra **Monitoramento**. Pressione Ctrl+F5 se necessário.

## Como testar anomalia
- Administrador → **Administração** → **Condições de teste dos dispositivos virtuais**.
- Escolha **Falha na luminária** ou **Consumo anormal** para um dispositivo.
- Aguarde a próxima execução do motor; a leitura aparece em **Monitoramento** e uma sugestão na aba **Ocorrências**.
- Somente a decisão humana pode confirmar a ocorrência e abrir uma ordem de manutenção. O motor não cria ordens.
- Para normalizar, volte o cenário para **Normal**. Ocorrências já abertas continuam no histórico até revisão.

## Observações e limites
- Todas as medições geradas pelo motor são **simuladas**. Não há sensores físicos conectados.
- A análise usa regras determinísticas demonstrativas, **não** um modelo de Machine Learning treinado.
- Se o programa for desligado, não surgirão novas medições. Não foi implementado serviço de produção ou coleta 24/7.
- O painel consulta o banco a cada 15 segundos, mas não gera leituras por conta própria.
- A condição `sem leitura recente` usa intervalo de 3 minutos; hora de armazenamento é UTC.
- O favicon está em `assets/favicon.svg` e representa o símbolo luminoso do LumiCity.
- O Google OAuth continua dependendo do arquivo local `google-config.local.cmd` configurado anteriormente. **Não publique esse arquivo no GitHub.**
- Não substitua nem delete o conteúdo atual de `lumicity`.
