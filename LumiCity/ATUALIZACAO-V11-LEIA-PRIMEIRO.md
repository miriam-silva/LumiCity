# LumiCity V11 — Monitoramento e equipe técnica

## Instalação
1. Faça backup completo da pasta LumiCity e exporte `lumicity` pelo phpMyAdmin.
2. Encerre as janelas do servidor e motor IoT.
3. Substitua os arquivos por esta pasta sem apagar o banco.
4. No banco `lumicity` importe **apenas** `database/migracao_v11.sql`, uma única vez.
5. Inicie MySQL no XAMPP, `INICIAR-LUMICITY.bat` e `INICIAR-MOTOR-IOT.bat`.
6. Atualize com Ctrl+F5.

## Demonstrar falha imediatamente
1. Na conta administrador: Administração > Abrir laboratório IoT / configurações de teste. Selecione dispositivo e cenário `falha` ou `consumo`.
2. Execute `TESTAR-UMA-MEDICAO.bat` para gerar uma rodada imediata ou aguarde a rodada automática de 10 segundos.
3. Abra Monitoramento / Ocorrências e confirme a sugestão, depois vá a Manutenção e clique `Encaminhar à manutenção`.
4. Entre com conta de perfil `manutencao` criada pela Administração; aceite a ordem; conclua com descrição e 1–3 fotos.
5. O cidadão poderá acompanhar o resultado em Meus relatos quando o atendimento estiver vinculado à sua ocorrência.

**Importante:** confirmação humana não cria automaticamente uma ordem de serviço. Uma ordem exige encaminhamento explícito pelo administrador/gestor. O motor é um simulador local e encerra ao fechar a janela.

## Testes e limites
- Código e sintaxe verificados, mas execução integrada no MariaDB do usuário pendente.
- Fotos ficam fora do `htdocs` em `C:\xampp\lumicity_maintenance_uploads` quando o projeto está na pasta padrão.
- Ao mudar o cenário de falha, poderá levar até uma rodada do motor para aparecer na tela. Para evitar spam, o motor não duplica alertas abertos da mesma categoria.
- Login público é exclusivo de cidadão; equipe de manutenção e demais perfis são criados pela administração.
- Leitura do dashboard é limitada aos últimos 30 registros; filtros se aplicam ao conjunto carregado, não a todo o histórico.
