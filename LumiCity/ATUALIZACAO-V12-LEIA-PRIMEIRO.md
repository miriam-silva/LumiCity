# LumiCity V12 — Monitoramento, equipe de manutenção e contraste

## O que mudou
- **Equipe de manutenção** aparece como seção própria para o administrador cadastrar profissionais. Contas de manutenção continuam sendo criadas exclusivamente pelo administrador, e a senha provisória deve ser trocada no primeiro acesso.
- No **Monitoramento**, um dispositivo com anomalia recebe o botão **Analisar alerta**, que abre os dados da medição, o score e a justificativa sem sair da página. Se já existir uma ocorrência pendente ou confirmada para a mesma anomalia, o botão leva à ocorrência existente; caso não exista, um responsável pode registrar a ocorrência pendente para revisão.
- Em **Detalhes do poste**, o botão passou a ser **Analisar última leitura**, sem gerar automaticamente uma nova medição.
- Na aba **Ocorrências**, uma ocorrência confirmada recebe **Encaminhar à manutenção**, com formulário de orientação e confirmação explícita do responsável. Isso não ocorre automaticamente.
- A equipe de manutenção acessa a aba **Manutenção**, assume a ordem, informa o reparo e anexa fotos (funcionalidade mantida da V11).
- Cores e texto da seção **Vincular conta Google** corrigidos no modo noturno.
- Nome do perfil cidadão apresentado com acento: **cidadão**.

## Instalar
1. Faça backup da pasta `C:\xampp\htdocs\LumiCity` e exporte o banco `lumicity` pelo phpMyAdmin.
2. Pare o servidor PHP e o motor de IoT usando Ctrl+C em suas janelas.
3. Extraia o ZIP, copie a pasta `LumiCity` por cima da instalação atual e substitua os arquivos.
4. **Não importe nenhum SQL.** A V12 utiliza as mesmas tabelas da V11.
5. Confirme MySQL ligado, reinicie `INICIAR-LUMICITY.bat` e `INICIAR-MOTOR-IOT.bat`; abra `http://127.0.0.1:8085/` e pressione Ctrl+F5.

## Roteiro da demonstração
1. Administrador: Administração → configurar falha no dispositivo desejado.
2. Execute `TESTAR-UMA-MEDICAO.bat` para produzir imediatamente uma rodada simulada.
3. Monitoramento → **Analisar alerta** → **Abrir ocorrência existente**, ou registrar uma se ainda não houver.
4. Ocorrências → **Confirmar** → **Encaminhar à manutenção** (autorização humana).
5. Administração → Equipe de manutenção → cadastrar técnico, ou usar técnico já cadastrado.
6. Sair, entrar com a conta do técnico. Manutenção → assumir e concluir ordem com descrição e fotos.
7. Administrador pode consultar o resultado. Cidadão acompanha apenas as ocorrências que ele próprio relatou; alertas gerados exclusivamente por sensores não pertencem a um cidadão específico.

## Limitações
- Os sensores são simulados e a análise atual é um conjunto de regras demonstrativas, **não um modelo ML treinado**.
- Motor automático necessita do XAMPP com MariaDB e da janela do motor aberta. Para teste imediato use `TESTAR-UMA-MEDICAO.bat`.
- Teste integrado no MariaDB local do usuário permanece pendente; foi realizada verificação de sintaxe e consistência do pacote.
