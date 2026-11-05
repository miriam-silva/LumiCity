# LumiCity — atualização v2: cadastro unificado, mapa e cidadão

## INSTALAÇÃO SOBRE SEU PROJETO EXISTENTE (XAMPP)

1. Faça backup da pasta `C:\xampp\htdocs\LumiCity` e, pelo phpMyAdmin, do banco `lumicity` (aba **Exportar**).
2. **Pare o INICIAR-LUMICITY.bat** com `Ctrl+C` na janela preta. Deixe o **MySQL do XAMPP** ligado.
3. Extraia este ZIP e copie os arquivos da pasta **LumiCity** extraída para `C:\xampp\htdocs\LumiCity`, substituindo os existentes. Não apague a pasta antiga; faça substituição.
4. Abra `http://localhost/phpmyadmin`, clique no banco **lumicity**, vá em **Importar**, e escolha **`C:\xampp\htdocs\LumiCity\database\migracao_v2.sql`**. Confirme. **Execute somente uma vez.**
5. Volte à janela `INICIAR-LUMICITY.bat` e abra-o novamente. Entre em `http://127.0.0.1:8085/` e pressione `Ctrl+F5`.
6. Entre com o seu administrador existente. O acesso antigo continua, sem recriar o banco.

**Não reimporte `database/schema.sql` sobre os dados existentes e não apague o banco.** O arquivo `schema.sql` foi atualizado para futuras instalações novas.

## O que mudou

- Cadastro de rede unificado: seletor para cadastrar conjunto **Poste + Luminária + IoT** ou equipar poste antigo; a potência deixa de ser solicitada no cadastro.
- Códigos `POSTE-BAIRRO-0001`, `LUM-0001` e `IOT-0001`; etiquetas com cor consistente por bairro. Postes antigos podem ser ajustados pelo botão **Padronizar código**.
- Endereço separado em tipo de via, nome, número e cidade. Ex.: `Rua Victório Chiozzini, 133, Matão`.
- Busca de coordenadas pelo endereço **uma vez, por ação de cadastro ou pelo botão Localizar**. Se o endereço não for encontrado, o poste continua salvo e aparece na lista sem marcador até localizar. O resultado é estimado e deve ser conferido no mapa; o número de referência não prova a posição exata do poste.
- Mapa com marcadores por bairro usando Leaflet/OpenStreetMap (exige internet). Atribuição está visível no mapa. O geocodificador Nominatim é um serviço público sujeito a limites; não use para importação em massa.
- Ação **Ver detalhes** com equipamentos e até 30 medições recentes vinculadas àquele poste, inclusive análise e estado. Botão **Simular medição** registra uma leitura normal sob demanda.
- Cadastro público **Criar conta de cidadão**, login e logout. O cidadão vê a rede e pode enviar descrição de problema; não vê cadastros técnicos nem telas administrativas. O relato entra em `ocorrencias` com status `pendente`, sem ordem de manutenção automática.
- Perfis operacionais do Documento de Visão mantidos: administrador, gestor, manutenção. **Cidadão é extensão do escopo**, não requisito original; a população é beneficiária indireta no documento.

## Limites importantes

- O cadastro automático usa **100 W como referência de projeto para o simulador**, não uma medição real nem valor atribuído por norma. O simulador usa esse parâmetro para criar leituras variáveis. Precisamos aprimorar o modelo para selecionar perfis realistas por tecnologia/potência quando houver dados.
- O programa não gera novas leituras em segundo plano sozinho. Use a tela **Simulador IoT** e marque geração a cada 10 segundos (enquanto a tela estiver aberta); ou use **Ver detalhes → Simular medição**.
- O motor atual é uma **triagem baseada em regras**, não modelo de ML treinado. Análises permanecem sugestões sujeitas a revisão humana.
- A geocodificação depende de internet, pode não localizar número e bairro exatos e não deve ser tratada como cadastro oficial de ativos municipais.
- Esta atualização passou por verificação de sintaxe JavaScript e PHP. Não foi possível executar testes integrados com seu MariaDB local neste ambiente. Teste login, migração, cadastro, mapa, relato e simulação após instalar.
