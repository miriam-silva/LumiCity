# LumiCity V3 — atualização de cadastros, mapa, perfis e relatos

## Faça backup antes da atualização

1. No phpMyAdmin, abra **lumicity** > **Exportar** > exportação SQL. Guarde o arquivo.
2. Copie a pasta `C:\xampp\htdocs\LumiCity` para outra pasta, por exemplo `LumiCity-backup` fora de `htdocs`.
3. Na janela preta do `INICIAR-LUMICITY.bat`, use **Ctrl+C** para encerrar o servidor PHP na porta 8085.
4. Extraia este ZIP. **Copie o conteúdo da pasta LumiCity** para `C:\xampp\htdocs\LumiCity`, substituindo os arquivos existentes.
5. No phpMyAdmin, selecione o banco **lumicity**, aba **Importar**, arquivo `C:\xampp\htdocs\LumiCity\database\migracao_v3.sql`, importe **uma única vez**. Não importe novamente `schema.sql`.
6. Mantenha MySQL ligado no XAMPP, execute `INICIAR-LUMICITY.bat`, abra `http://127.0.0.1:8085` e aperte **Ctrl+F5**.

A migração V3 adiciona: postes ativos/arquivados; tipo de equipamento; usuários ativos e troca obrigatória de senha; autoria, alerta e data da última movimentação nos relatos.

**Se aparecer 'Coluna desconhecida ativo/trocar_senha/categoria/cidadao_id': a migração V3 não foi aplicada no banco correto.**

**Se aparecer 'Duplicate column name': a migração V3 já foi aplicada parcial ou integralmente. Pare e confira pelo phpMyAdmin; não a importe novamente indiscriminadamente.**

## Funcionalidades desta versão

- **Rede cadastrada**: formulário unificado, categoria de equipamento, potência nominal de referência automatizada, endereço completo e GPS opcional. No mapa menor, vê-se o status de localização.
- **Categorias de referência**, apenas para simulação: conjunto de poste com luminária LED (120 W), luminária LED (60 W), luminária convencional (150 W). O poste físico não consome essa potência; ela representa a luminária associada. Ajustar os parâmetros técnicos futuramente.
- **Códigos**: acentos preservados, por exemplo `POSTE-NOVA-MATÃO-0003`.
- **Editar/retirar postes**: apenas administradores. Retirar usa arquivamento lógico, para preservar o histórico e evitar quebrar vínculos de ocorrências.
- **Mapa da cidade**: tela própria, filtro por bairro e busca por endereço/código; marcadores para registros com coordenadas. Endereços antigos sem coordenadas precisam passar por busca de endereço ou marcação manual. A internet sozinha não garante que o geocodificador encontre o número.
- **Cadastro no local**: botão “Usar localização deste aparelho”; capturar coordenadas exige autorização da pessoa. Em celular remoto, não basta usar `localhost` do computador: para acesso pelo telefone é necessário hospedar a aplicação em rede acessível e **HTTPS** para geolocalização segura.
- **Minha conta**: editar nome/e-mail, trocar senha, ajustar tamanho de texto, contraste e modo noturno. Preferências visuais ficam no navegador.
- **Administração**: editar dados de usuários, desativar contas e redefinir senha provisória. Novas contas criadas pelo administrador exigem troca de senha no primeiro acesso.
- **Relatar problema**: pesquisa pelo banco (servidor) por bairro, endereço, número ou código; limita 60 resultados por busca e pede refinar para evitar listas enormes.
- **Meus relatos**: cidadão vê protocolos e situação da ocorrência/manutenção. A função “Alertar administração” só libera após **7 dias sem movimentação registrada**, com intervalo mínimo de 7 dias entre alertas. Esses alertas ficam na auditoria e aparecem no painel geral dos responsáveis.

## Limitações importantes

- O mapa depende da biblioteca Leaflet e do OpenStreetMap disponíveis na internet. Sem conexão a esses domínios, a lista e os links de endereço continuam utilizáveis, mas os mosaicos não aparecem.
- Geocodificação automática não é garantida, especialmente para numeração de imóveis. Utilize **Marcar mapa** para escolher a posição correta, ou GPS no endereço do poste. O endereço de um comércio próximo **não garante** a coordenada exata do poste.
- Os dados IoT são **simulados**. As potências são referências ilustrativas, não medidas de equipamento real. A análise utiliza **regras heurísticas**, não um modelo de ML treinado.
- O modo automático do simulador só produz dados enquanto sua tela estiver aberta.
- Não foi possível testar o MariaDB do seu computador neste ambiente. Foram realizadas verificações de sintaxe e de resposta HTTP do servidor PHP e assets, não um teste integrado das novas operações de banco.
- A implantação pública exige revisão de segurança, HTTPS, configurações de cookies, proteção contra abusos e provedor de geocodificação adequado à escala. O pacote foi preparado para demonstração acadêmica local.

## Roteiro recomendado de teste

1. Importe a migração V3 e teste login com administrador já existente.
2. Abra “Rede cadastrada”; cadastre nova categoria no bairro **Nova Matão** e confira código com acento.
3. Abra “Mapa da cidade”, faça uma busca. Se não houver marcador, use “Marcar mapa” e clique no ponto aproximado do poste.
4. Abra os detalhes, rode o simulador e verifique o histórico.
5. Crie um usuário Cidadão pelo formulário público e envie um relato; confira “Meus relatos”.
6. Entre como administrador, confirme a ocorrência, crie uma ordem de manutenção; volte ao cidadão para verificar o andamento.
7. Como administrador, crie um usuário com senha provisória; teste se o primeiro login obriga a troca.
8. Teste a edição de um poste e arquivamento de um registro de demonstração, confirmando a preservação de históricos.
