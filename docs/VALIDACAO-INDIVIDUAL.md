# Validação individual (rascunho de respostas)

Rascunho preparado com IA a partir do código deste projeto. A validação é **individual**: reescreva cada resposta com suas palavras e confira no código para conseguir explicar sem olhar. Onde está "SUA RESPOSTA", só você pode responder.

1. **Autenticação x autorização.** Autenticação confirma quem é a pessoa (login e senha). Autorização define o que ela pode fazer depois de identificada (perfil funcionário ou administrador).
2. **Por que não guardar senha em texto puro?** Se o banco vazar, todas as senhas ficam expostas, e as pessoas costumam repetir senhas em outros sites.
3. **Hashing x criptografia.** O hash é de uma via: não se recupera a senha a partir dele, só se compara. A criptografia é de duas vias: com a chave, volta ao texto original. Para senha usa-se hash.
4. **Como o sistema identifica o usuário autenticado?** Depois do login o servidor guarda o `user_id` na sessão (`$_SESSION`). O navegador só carrega o cookie com o ID da sessão. A cada página, `usuario_atual()` em `src/auth.php` busca esse usuário no banco.
5. **Em qual arquivo ficam as permissões?** Em `src/auth.php`: `exigir_login()` e `exigir_perfil()`. Cada página chama uma delas no começo.
6. **Por que esconder um botão não impede a operação?** Porque quem quer atacar pode digitar a URL ou montar a requisição à mão. Só a verificação no servidor barra. Aqui o menu esconde, mas cada página confere de novo.
7. **O que acontece se o funcionário trocar o ID do chamado na URL?** A consulta tem `AND user_id = :u` com o ID da sessão. Se o chamado é de outra pessoa, nada é encontrado e a página responde 404.
8. **Prepared statements e SQL Injection.** O SQL e os dados vão separados: o banco recebe a consulta pronta e depois os valores como dados. Aspas ou `DROP TABLE` digitadas viram só texto.
9. **Finalidade do token CSRF.** Impede que outro site faça o navegador logado enviar uma ação sem a pessoa saber. O atacante não conhece o token da sessão, então o servidor recusa.
10. **Como impede o funcionário de virar administrador?** O cadastro grava `'funcionario'` fixo no INSERT e ignora qualquer campo `perfil` enviado; o padrão da coluna também é funcionário; o administrador só nasce pelo script de inicialização, e nenhuma tela altera perfil.
11. **Por que a validação no front-end não basta?** Porque o navegador é controlado por quem usa: dá para desligar o JavaScript ou enviar a requisição por outra ferramenta. Por isso toda validação é refeita no servidor.
12. **Como garante que o logout encerra a sessão?** O logout limpa `$_SESSION`, apaga o cookie e chama `session_destroy()`. Foi testado reutilizando o ID antigo: o servidor pede login.
13. **Qual vulnerabilidade a IA identificou na auditoria?** O teste automático mostrou que o token CSRF vazio era aceito quando a sessão ainda não tinha token. Foi corrigido em `src/util.php`. (Confirme rodando o teste e leia SEGURANCA.md, seção 3.)
14. **Qual decisão da IA você precisou revisar ou modificar?** **SUA RESPOSTA.** Há exemplos em PROMPTS.md (CSRF vazio, 404 em vez de 403, perfil lido do banco). Diga qual você realmente revisou.
15. **Como demonstraria que o controle de acesso funciona?** Entrar como Carlos, tentar abrir um chamado da Mariana pela URL (404) e uma página de admin (403); depois mostrar o resultado do `testar.sh` e o checklist do TESTES.md.
