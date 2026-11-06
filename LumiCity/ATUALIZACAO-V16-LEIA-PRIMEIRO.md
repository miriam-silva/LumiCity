# LumiCity V16 — menu por perfil e condições IoT

Atualização incremental sobre a V15. Nenhuma migração SQL necessária.

## Ajustes
- **Meu histórico** e **Meus relatórios** aparecem exclusivamente no menu da equipe de manutenção. O administrador mantém **Histórico** (medições) e **Relatórios** (gerenciais).
- A navegação direta pelo front-end para telas pessoais de técnico também é redirecionada quando o perfil não é de manutenção. As autorizações no servidor seguem independentes.
- Refeito o layout da lista de cenários virtuais da Administração: uma linha compacta por dispositivo, com código/identificador à esquerda e seleção à direita, incluindo modo escuro e adaptação ao celular.

## Instalar
1. Faça cópia de segurança da pasta do projeto.
2. Pare o servidor PHP e o motor IoT (Ctrl+C).
3. Copie os arquivos extraídos para `C:\xampp\htdocs\LumiCity`, substituindo os existentes.
4. Preserve sua configuração local do Google, se presente.
5. Inicie novamente os dois arquivos BAT e atualize a página com Ctrl+F5.

**Não importe nenhum SQL.** Os dados existentes no MariaDB permanecem intactos.

## Conferir
- Administrador: menu sem Meu histórico/Meus relatórios; Administração > cenários de teste em linhas compactas.
- Manutenção: menu próprio com Meu histórico/Meus relatórios.
- Cenário selecionado mantém seu comportamento de gravação existente.
