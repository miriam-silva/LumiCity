# LumiCity — monitoramento inteligente da iluminação pública

**Projeto acadêmico de demonstração — FATEC Matão (2026)**

Esta primeira versão é um MVP local, com interface web, API PHP, banco MariaDB, simulador IoT e triagem automatizada de anomalias sujeita a decisão humana. **Não depende de Replit, MariaDB Cloud, cartão de crédito ou assinatura paga.** O ambiente deve ser executado localmente no computador.

## 1. Instalar as ferramentas gratuitas (Windows)

1. Instale **XAMPP** a partir do site oficial `https://www.apachefriends.org/`. Ele oferece PHP e MariaDB para uso local.
2. Extraia o ZIP do LumiCity em uma pasta, por exemplo `C:\LumiCity`. Não coloque o projeto em uma pasta protegida contra escrita.
3. Abra o **XAMPP Control Panel** e clique **Start** no módulo **MySQL** (o componente é MariaDB nas distribuições atuais do XAMPP). Não é necessário iniciar o Apache se usar nosso arquivo `.bat`.
4. Acesse `http://localhost/phpmyadmin/`. Se o Apache estiver parado, inicie também o **Apache** somente para usar o phpMyAdmin. Na guia **Importar**, escolha `database/schema.sql` e execute. O script cria o banco `lumicity` e suas tabelas.
5. Clique duas vezes em **INICIAR-LUMICITY.bat** dentro da pasta do projeto. Ele inicia o servidor PHP em `127.0.0.1:8085` e usa MariaDB local, usuário `root`, sem senha (configuração típica do XAMPP para desenvolvimento; **não usar em produção**).
6. Abra `http://127.0.0.1:8085` no navegador. Crie a primeira conta de administrador com **senha de no mínimo 10 caracteres** e, em seguida, entre com seu e-mail e senha.

**Se a porta 8085 estiver ocupada:** troque `8085` no arquivo `.bat` por outra porta livre, como `8090`, em todos os lugares, e abra esse endereço.

**Se sua instalação do MariaDB tiver senha:** altere `DB_USER` e `DB_PASSWORD` no `.bat` (somente no seu computador). Não compartilhe senhas em conversas nem publique o arquivo modificado.

**Se aparecer “could not find driver”:** ative a extensão `pdo_mysql` no `php.ini` da sua instalação PHP/XAMPP e reinicie o servidor. Não basta instalar PHP: a extensão precisa estar ativa.

## 2. Demonstração do fluxo completo

1. Em **Postes**, cadastre o poste `POSTE-001`, bairro `Centro`, com endereço.
2. Em **Luminárias**, cadastre `LUM-001`, vincule ao poste e informe potência nominal de `100` W.
3. Em **Dispositivos IoT**, cadastre `IOT-001` para a luminária. **Copie e guarde o token exibido**: ele não pode ser recuperado posteriormente (somente recriando o dispositivo no banco).
4. Em **Simulador IoT**, selecione `IOT-001`, informe o token e envie medições dos cenários **Normal**, **Consumo elevado** e **Possível falha**.
5. Em **Histórico**, confira que as medições foram persistidas e identificadas como simuladas. O contrato de ingestão é JSON versão 1.0 e a API impede duplicatas por dispositivo + timestamp UTC.
6. Em **Ocorrências**, confirme uma sugestão (o sistema não a aprova automaticamente).
7. Em **Manutenção**, crie uma ordem para a ocorrência confirmada, avance para “em andamento” e conclua.
8. Em **Relatórios**, exporte os CSVs; em **Administração**, consulte a auditoria.

## 3. Estrutura dos arquivos

- `index.php`: página única do sistema.
- `assets/style.css`: identidade visual responsiva.
- `assets/app.js`: navegação, formulários, dashboard, relatórios e simulador.
- `api/index.php`: API PHP com autenticação, ingestão, CRUD inicial, revisão e ordens.
- `includes/bootstrap.php`: conexão PDO, sessão, CSRF e utilidades.
- `database/schema.sql`: modelo físico MariaDB (usuários, postes, luminárias, dispositivos, medições, análises, ocorrências, manutenção e auditoria).
- `INICIAR-LUMICITY.bat`: inicia o servidor PHP local no Windows.
- `tests/smoke.sh`: verificações HTTP simples com o servidor iniciado.

## 4. Contrato JSON 1.0

POST `/api/index.php?action=ingest` com cabeçalho `X-Device-Token: <token-do-dispositivo>` e corpo:

```json
{
  "schema_version": "1.0",
  "device_id": "IOT-001",
  "timestamp": "2026-11-05T20:00:00-03:00",
  "luminosidade": 85.5,
  "corrente": 0.42,
  "tensao": 220.1,
  "consumo_energia": 92.4,
  "presenca": false,
  "estado_luminaria": "ligada"
}
```

Convenção provisória: **`consumo_energia` é tratado como potência instantânea em watts (W)** no MVP. Potência não é consumo acumulado em kWh. Essa interpretação precisa ser validada com o professor e eventualmente corrigida no contrato versionado, porque o Documento de Visão não fixa explicitamente a unidade neste JSON.

## 5. Implementação de IA: o que é e o que não é

O MVP utiliza **triagem automatizada por regras determinísticas** (corrente muito baixa, estado de falha e potência >150% da nominal). Apresenta justificativa e um **score heurístico ilustrativo**, e registra latência; **não utiliza modelo de aprendizado de máquina treinado e o score não é uma probabilidade calibrada**. Dessa forma, atende parcialmente à interface de recomendações, mas **ainda não completa a exigência de um serviço de IA real**. Para a entrega final da disciplina, o próximo passo é integrar um detector estatístico fundamentado/treinado ou serviço de IA com avaliação de métricas e rastreabilidade, sem substituir a decisão humana.

Os dados simulados e os limites atuais não demonstram economia real, precisão real da IA ou impacto ambiental medido.

## 6. Requisitos e limites desta primeira versão

**Incluído no MVP:** autenticação por perfil, criação de usuários, cadastro e consulta de postes/luminárias/dispositivos, ingestão JSON autenticada, validação de tipos, deduplicação no banco, histórico, indicadores básicos, fila de ocorrências com revisão humana, ordens de manutenção, auditoria, relatórios CSV e simulador integrado.

**Pendências para aderência integral ao Documento de Visão:** serviço de IA propriamente dito e métricas de avaliação; mapa geográfico interativo; edição/exclusão de cadastros; relatórios avançados; confiabilidade operacional/monitoramento da produção; análise regional e tendências; comandos remotos simulados (RF11 condicional); medição do tempo de reparo por indicadores; políticas de senha, recuperação de conta, limitação de tentativas e controle de acessos para ambiente público; cálculo temporal de energia e economia com histórico adequado.

**Segurança:** este é um protótipo local de ensino, não está pronto para exposição na Internet. Tokens e credenciais devem ser mantidos fora de repositórios públicos. As conexões com banco remoto e TLS exigem configuração adicional. Não há dados reais de cidades ou luminárias.

## 7. Testes

Com o servidor PHP iniciado, execute `tests/smoke.sh` em um terminal com `curl` e `bash` disponíveis. Para testes completos do banco, crie o administrador, cadastre equipamentos e percorra o roteiro do item 2. Os testes automatizados básicos não substituem testes de integração com MariaDB.
