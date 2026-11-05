# LumiCity V7 — correções de aparência e preferências

Esta atualização é baseada na V6 e não altera tabelas ou dados do MariaDB. 

## Alterações
- Configurações de aparência são salvas por ID de usuário no navegador. Acesso anônimo recebe aparência padrão clara; usuários distintos do mesmo navegador não herdam preferências uns dos outros.
- Campos de login e cadastro mantêm cores claras, legíveis, inclusive quando uma sessão anterior usou alto contraste ou modo noturno.
- Avisos e legendas possuem contraste mais adequado no modo noturno.
- Luminária ornamental reposicionada acima do título e à esquerda, com luz voltada para a escrita.

## Instalação
1. Faça uma cópia da pasta C:\xampp\htdocs\LumiCity.
2. Encerre o servidor local com Ctrl+C.
3. Copie os arquivos desta pasta LumiCity para C:\xampp\htdocs\LumiCity, substituindo os existentes.
4. Reinicie INICIAR-LUMICITY.bat e acesse http://127.0.0.1:8085/ . Pressione Ctrl+F5.
5. NÃO importe nenhuma migração SQL novamente.

## Testes necessários
- Entre no administrador, habilite modo noturno e contraste; saia da conta.
- A tela de login deve permanecer clara e legível.
- Entre na conta cidadã; a interface deve usar apenas as preferências deste usuário.
- Configure aparência no cidadão, retorne ao administrador e confirme a independência.
- Verifique o aviso de rede cadastrada em modo noturno.
- Confira a luminária no login com diferentes larguras de janela.

## Limite
Preferências são armazenadas por conta *neste navegador*. Outros computadores não herdam essas preferências; para sincronizar entre aparelhos seria necessária persistência no banco e API. Esta atualização ainda não foi testada conectada ao MariaDB local do usuário.
