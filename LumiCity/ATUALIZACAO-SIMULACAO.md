# LumiCity — Atualização de cadastro conjunto e monitoramento simulado

## Instalação no XAMPP já configurado

1. Mantenha um backup da pasta `C:\xampp\htdocs\LumiCity`.
2. Extraia o ZIP da atualização.
3. Copie o conteúdo da pasta extraída `LumiCity` para `C:\xampp\htdocs\LumiCity`, substituindo arquivos existentes.
4. **Não apague o banco `lumicity`, não reimporte `schema.sql` e não recrie o administrador**. Esta atualização não modifica as tabelas existentes.
5. Mantenha o MySQL do XAMPP ligado e inicie `INICIAR-LUMICITY.bat`, como antes. Se já estiver iniciado, encerre com Ctrl+C e execute novamente.
6. Acesse `http://127.0.0.1:8085/` e pressione Ctrl+F5.

## Como usar

- **Postes:** cadastre um novo poste com código, bairro e endereço. Na mesma operação são criados uma luminária (LUM-...) e um dispositivo (IOT-...) em transação única.
- **Poste cadastrado anteriormente:** clique `Adicionar IoT` na linha correspondente. Caso já tenha luminária, o sistema cria apenas o dispositivo; caso não tenha, cria os dois.
- **Mapa:** informe latitude e longitude no cadastro. Para um poste antigo, use `Localização`. O mapa usa OpenStreetMap, que exige conexão à internet; selecione o poste no campo `Poste no mapa`.
- **Simulador IoT:** escolha o dispositivo e um cenário normal, consumo elevado ou falha. Clique `Gerar para este poste` ou `Gerar para todos`.
- **Simulação periódica:** marque `Gerar automaticamente a cada 10 segundos`. Funciona somente enquanto a página do simulador estiver aberta no navegador. Desmarque para parar, ou navegue a outra tela.
- **Histórico e Ocorrências:** medições e análises são efetivamente salvas no MariaDB. Cenários anormais criam sugestões de ocorrência que precisam de confirmação humana.

## Escopo e limites

- Não usa sensores físicos; todos os dados gerados são simulados e marcados como tal.
- A análise atual usa regras determinísticas para detectar anomalias, não um modelo de machine learning treinado. Scores são heurísticos, não probabilidades calibradas.
- A grandeza `consumo_energia` do contrato JSON está sendo tratada como **potência instantânea em W**, e não consumo energético acumulado em kWh.
- O OpenStreetMap pode não carregar sem internet, mesmo que os cadastros e a simulação local estejam funcionando.
- A simulação automática não roda em segundo plano quando a tela está fechada. Para execução contínua independente da sessão, é necessário implementar um serviço agendado.
- Use a simulação e o servidor embutido PHP apenas em ambiente acadêmico local, não exponha o projeto diretamente na internet.
