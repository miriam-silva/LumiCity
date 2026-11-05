# Rastreabilidade — Documento de Visão LumiCity

Status verificado **apenas pelo código-fonte e testes HTTP sem MariaDB**, em 05/11/2026. Não confundir "implementado em código" com "testado em integração".

| Item do Documento de Visão | Implementação atual | Pendências |
|---|---|---|
| RF01 Cadastro de postes | Criar e listar; endereço, bairro e coordenadas | Editar/excluir, mapa interativo |
| RF02 Cadastro de luminárias | Criar e listar vinculadas aos postes | Editar/excluir; sincronizar estado atual do cadastro |
| RF03 Cadastro de dispositivos | Criar e listar com token individual | Rotação de tokens, edição |
| RF04 Recebimento de dados | API PHP com contrato JSON 1.0, autenticação por token | Teste integrado de persistência no MariaDB |
| RF05 Monitoramento | Dashboard e tabela de últimas medições | Atualização automática, mapa operacional |
| RF06 Histórico | Tabela com `UNIQUE(dispositivo_id,timestamp_medicao)` e consulta | Teste de cargas temporais grandes |
| RF07 Ocorrências | Criadas por triagem e revistas por usuário | IA probabilística real, agrupamento inteligente |
| RF08 Manutenção | Ordem manual após ocorrência confirmada; alteração de status | Priorização e atribuição detalhada |
| RF09 Indicadores | Totalizadores, ocorrências por bairro, médias de potência | Disponibilidade, economia energética e tempo de reparo |
| RF10 Relatórios | CSV de medições/ocorrências/manutenção | Relatórios avançados em PDF, filtros |
| RF11 Controle remoto simulado | Não implementado (condicional no documento) | Implementar se professor exigir no mínimo |
| RNF01 Segurança | Login, papéis, sessão e CSRF, token de ingestão | Hardening de produção, TLS, proteção de força bruta |
| RNF02 Validação | Tipos e campos obrigatórios na API | Validar escalas específicas por modelo |
| RNF03 Latência | Registro de latência da triagem | Medições reais de serviço de IA |
| RNF04 Confiabilidade | Erros HTTP e validação básica | Recuperação de falha e retries |
| RNF05 Rastreabilidade IA | Tipo, score, justificativa, medição e método persistidos | Versionar modelos e capturar entradas completas |
| RNF06 Auditoria | Usuários, revisão e manutenção auditados | Auditar todas as alterações críticas e comandos remotos |
| RNF07 Usabilidade | Interface responsiva e navegação em português | Testes de usabilidade |
| RNF08 Integridade | FKs, índices e unicidade por dispositivo + instante UTC | Teste de concorrência e transação |
| RN01–RN07 Regras de negócio | Sugestões pendentes; ordem só após confirmação | Revisão completa no teste funcional e controle remoto, se implementado |

**Importante:** o motor de análise atual é determinístico e não equivale a um modelo de IA validado. A versão do método é `regras_estatisticas_v1` (nome histórico do campo; implementação atual usa regras de limiar, não um modelo estatístico treinado). Scores são ilustrativos. A próxima versão deve separar um serviço de IA real, testar com amostras rotuladas e registrar métricas de desempenho.

**Dados:** o contrato JSON 1.0 do documento foi preservado, mas o significado da unidade `consumo_energia` precisa ser decidido: o MVP o interpreta como potência instantânea em W, como mostra a documentação de código e interface.
