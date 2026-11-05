# LumiCity V6 — ajuste visual e navegação da conta

## O que muda
- A barra lateral não possui mais uma rolagem independente: acompanha a altura do conteúdo da página.
- O nome e a fotografia/avatar do usuário são o botão de acesso à conta. O botão redundante abaixo foi removido.
- No submenu de conta, o título vira **MEU PERFIL**; há apenas Voltar ao menu e Meu perfil e aparência.
- A troca de senha e a saída permanecem na tela Minha conta, em Segurança e privacidade.
- Na entrada, a luminária ilustrada por CSS foi ampliada e o brilho foi direcionado à área do título.

## Instalação — não exige migração SQL
1. Faça uma cópia da pasta `C:\xampp\htdocs\LumiCity`.
2. Pare o servidor `INICIAR-LUMICITY.bat` usando `Ctrl+C`.
3. Extraia este ZIP e copie o conteúdo de `LumiCity` para `C:\xampp\htdocs\LumiCity`, substituindo os arquivos.
4. Reinicie o servidor e acesse `http://127.0.0.1:8085/`.
5. Pressione `Ctrl+F5` para renovar o cache.

**Não execute novamente schema.sql nem qualquer migração.** Os dados existentes continuam no MariaDB.

## Testes manuais
- Abra Minha conta clicando no nome ou no avatar; confira o título MEU PERFIL e os dois itens de navegação.
- Use Voltar ao menu; confira a lista principal.
- Role uma página longa e confirme que não há uma segunda barra de rolagem dentro do menu lateral.
- Confira o acesso a Alterar minha senha e Sair da conta na página Minha conta.
- Confira a nova luminária na tela de login.
