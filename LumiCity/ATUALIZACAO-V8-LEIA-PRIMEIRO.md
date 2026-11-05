# LumiCity V8 — Ajustes da tela de acesso

## Alterações
- Logo afastado da luminária, acima e à esquerda, mantendo a iluminação e o título.
- Controles de acessibilidade visíveis no login, cadastro de cidadão e configuração inicial: modo escuro, alto contraste, tamanho de texto.
- Preferências da tela de entrada armazenadas apenas na sessão do navegador e separadas das preferências individuais de usuários.
- Campo de nome identificado como **Seu nome completo** no cadastro de cidadão e como **Nome do administrador** somente na configuração inicial.
- Login pelo Google **não foi implementado**: OAuth exige configuração do Google Cloud, credenciais, URLs de redirecionamento e verificação de segurança. Não há botão falso.

## Instalação
1. Faça cópia de segurança da pasta instalada `C:\xampp\htdocs\LumiCity`.
2. Encerre o servidor iniciado pelo arquivo `.bat` (Ctrl+C).
3. Copie `index.php`, `assets/app.js` e `assets/style.css` deste pacote sobre os arquivos da instalação.
4. Reinicie o `.bat` e atualize com Ctrl+F5.
5. **Não importe SQL**: nenhuma tabela foi alterada.

## Testes
1. Na tela de login, ative/desative modo escuro e contraste e aumente a fonte.
2. Clique em `Criar conta de cidadão`: o campo deverá mostrar `Seu nome completo`.
3. Volte ao login, entre com cada conta e confira que as preferências pessoais não são compartilhadas.
4. Verifique se o logo está separado visualmente da luminária nas resoluções do seu navegador.

## Limitações
Validação sintática foi realizada no pacote; a experiência completa deve ser confirmada no Windows/XAMPP. Google OAuth permanece fora do pacote.
