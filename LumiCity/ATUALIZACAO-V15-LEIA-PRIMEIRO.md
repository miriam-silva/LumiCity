# LumiCity V15 — acesso da manutenção, consultas e navegação

Base: ZIP LumiCity(1).zip entregue em 06/11/2026.

## Instalação no XAMPP

1. Faça backup da pasta C:\xampp\htdocs\LumiCity e exporte o banco `lumicity` no phpMyAdmin.
2. Encerre o servidor PHP e o motor IoT (Ctrl+C nas janelas respectivas).
3. Extraia este ZIP e copie **o conteúdo** da pasta LumiCity para C:\xampp\htdocs\LumiCity, substituindo os arquivos existentes.
4. **Não importe nenhum SQL**: esta atualização não altera a estrutura do MariaDB.
5. Preserve o seu `google-config.local.cmd` existente, que **não acompanha** o ZIP. A configuração Google pessoal não deve ser publicada em repositórios.
6. Ligue o MySQL no XAMPP, execute INICIAR-LUMICITY.bat e INICIAR-MOTOR-IOT.bat.
7. Abra http://127.0.0.1:8085/ e use Ctrl+F5.

## Novidades

- Perfil `manutencao`: menu próprio, com Rede cadastrada, Mapa da cidade, Minhas ordens, Meu histórico e Meus relatórios. Abertura padrão em Minhas ordens.
- Corrigido o erro Permissão negada: a fila técnica não tenta consultar ocorrências, cujo acesso é reservado à gestão.
- API restringe a fila aos serviços abertos e aos que foram assumidos pelo técnico conectado. Histórico e relatório são filtrados no MariaDB pelo ID do usuário autenticado.
- Histórico próprio paginado, 15 itens por página; relatório individual e CSV.
- Rede cadastrada: filtros de bairro e endereço/código e busca também para cidadãos. Busca de até 1.000 postes por carregamento nesta etapa; pesquisas maiores requerem paginação remota futura.
- Visão geral: 10 últimas medições por página, com Anterior/Próxima; filtros atuam sobre a amostra recente de 30 retornada pelo servidor.
- Relatos vinculados a ordem: descrição de reparo mostrada nos detalhes e no painel de manutenção; notas são visíveis ao cidadão no seu próprio relato resolvido.
- Somente um botão de atualização na tela de Monitoramento (o botão global fica oculto nessa aba).

## Validação recomendada

- Administrador: Verifique Visão geral, filtros, página 2 de medições e manutenção.
- Técnico: Entre com usuário de perfil `manutencao`. Confirme que vê Minhas ordens sem erro, pode assumir ordem aberta e concluir com fotos, e tem acesso apenas ao seu histórico e relatório.
- Técnico: Confirme que não aparecem Visão geral, Monitoramento, Histórico geral, Administração ou Relatórios gerenciais.
- Cidadão: Confira o relatório técnico nos detalhes de um relato vinculado a OS concluída.
- Rede: Pesquise por bairro, rua e número; confira o mapa.

## Limitações

A atualização foi verificada por sintaxe PHP/JS, mas **não foi executada no MariaDB da sua máquina**. O mapa e os formulários dependem dos dados locais existentes. A lista inicial ainda carrega no máximo 1.000 postes e o relatório técnico exporta até 1.000 serviços recentes do profissional; para inventários maiores recomenda-se paginação no servidor e filtros por consulta.
