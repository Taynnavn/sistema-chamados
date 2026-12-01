# Validação individual

Respostas às 15 perguntas da seção 11 da atividade.

1. Autenticação x autorização.
Autenticação é o processo de provar a identidade: o usuário informa e-mail e senha, e o sistema confere. Autorização vem depois: já sabendo quem é a pessoa, o sistema decide o que ela pode acessar, comparando o perfil (funcionário ou administrador).

2. Por que não guardar senha em texto puro?
Porque o banco pode ser vazado ou invadido. Se as senhas estivessem legíveis, qualquer pessoa com acesso aos dados entraria em todas as contas. Como muita gente reutiliza senha em vários sites, o dano passaria do sistema para outras contas da vítima.

3. Hashing x criptografia.
Hash é uma transformação de mão única: a partir do resultado não se chega à senha original, então só é possível comparar o hash calculado com o armazenado. Criptografia é reversível com a chave correta. Por isso senha se guarda com password_hash, e nunca com criptografia (nem em texto puro).

4. Como o sistema identifica o usuário autenticado?
No login o servidor grava o user_id em $_SESSION. O navegador guarda apenas o cookie com o ID da sessão — os dados ficam no servidor. Em cada requisição, usuario_atual() em src/auth.php lê esse ID e busca o usuário correspondente no banco, então o sistema nunca confia em dados de perfil enviados pelo cliente.

5. Em qual arquivo ficam as permissões?
Em src/auth.php, com as funções exigir_login() e exigir_perfil(). Cada página protegida chama uma dessas funções logo no início, antes de qualquer consulta ou exibição.

6. Por que esconder um botão não impede a operação?
Esconder no menu é só conveniência visual. Um atacante pode digitar a URL direto ou montar a requisição com outra ferramenta. A barreira real é a checagem no servidor: mesmo que o link não apareça, a página confere o perfil de novo e recusa o acesso.

7. O que acontece se o funcionário trocar o ID do chamado na URL?
A consulta inclui AND user_id = :u com o ID da sessão. Se o chamado pertencer a outra pessoa, nenhum registro é retornado e a página responde 404 — não revela nem que o chamado existe. Isso fecha o IDOR.

8. Prepared statements e SQL Injection.
Com prepared statements, o SQL é enviado ao banco primeiro, já estruturado, e os valores vão depois como dados. Então aspas, OR 1=1 ou DROP TABLE digitados pelo usuário são tratados como texto comum, nunca como comando.

9. Finalidade do token CSRF.
O token impede que um site malicioso use o navegador já logado da vítima para disparar uma ação sem ela saber. Como o atacante não consegue ler o token da sessão, o servidor rejeita a requisição forjada.

10. Como impede o funcionário de virar administrador?
Três camadas: o INSERT do cadastro grava 'funcionario' fixo e ignora qualquer campo perfil enviado; o valor padrão da coluna também é funcionário; e o administrador só é criado pelo script database/inicializar.php. Nenhuma tela do sistema altera perfil.

11. Por que a validação no front-end não basta?
Porque o navegador está sob controle de quem usa. Dá para desativar o JavaScript, editar o HTML ou enviar a requisição por curl/Postman. Por isso toda validação é repetida no servidor, que é a única parte confiável.

12. Como garante que o logout encerra a sessão?
O logout limpa $_SESSION, apaga o cookie de sessão e chama session_destroy(). Isso foi testado reutilizando o ID de sessão antigo: o servidor trata como não autenticado e pede login de novo.

13. Qual vulnerabilidade a IA identificou na auditoria?
O teste automático (database/testar.sh) mostrou que um token CSRF vazio era aceito quando a sessão ainda não tinha token gerado. A correção está em src/util.php, que passou a rejeitar token vazio.

14. Qual decisão da IA você precisou revisar ou modificar?
Uma outra IA afirmou que abrir um chamado de outro usuário trocava a identidade da navbar, o que seria uma falha de autorização. Eu vi a navbar mudar de nome no teste de IDOR, mas não aceitei a conclusão sem verificar. Confirmei que o sistema não troca de usuário ao abrir chamado de outro (o `user_id` da sessão só é gravado no login), e a causa real era que as janelas anônimas do Chrome compartilham cookies, então entrar com outro usuário trocava a sessão da outra janela. Decidi repetir o teste com navegadores diferentes (Chrome e Edge InPrivate), e o item 4 passou com "Não encontrado". Registrei no `TESTES.md` como Aprovado.

15. Como demonstraria que o controle de acesso funciona?
Entraria como Carlos, tentaria abrir pela URL um chamado da Mariana (deve dar 404) e uma página de admin (deve dar 403). Depois mostraria a saída do bash database/testar.sh (170 verificações) e o checklist preenchido de TESTES.md, ligando cada item ao comportamento observado.
