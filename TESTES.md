# TESTES

Resultado dos testes de segurança e funcionais. Contas usadas: Carlos e Mariana (funcionários, com chamados distintos) e Roberto (administrador), conforme a seção 8 da atividade.

**Ambiente dos testes automáticos:** PHP 8.3 (servidor embutido) e MariaDB 10.11 em Linux. **Ainda não foram repetidos no XAMPP do aluno**: refaça pelo menos o passo a passo manual abaixo no seu computador e anote o resultado na coluna "Seu resultado".

Script: `database/testar.sh` (170 verificações, recria o banco). Resultado: **170 ok, 0 falha(s)** na última execução, depois da correção descrita em SEGURANCA.md, seção 3.

## 1. Checklist de auditoria (12 testes)

| # | Teste | Como foi feito (automático) | Esperado | Resultado | Seu resultado (manual) |
|---|---|---|---|---|---|
| 1 | Acesso sem autenticação | GET de `index.php`, `chamado-novo.php`, `chamado-ver.php`, `chamado-editar.php`, `admin/index.php`, `admin/chamado.php`, `admin/excluir.php` sem cookie | Redireciona ao login | Aprovado | Coberto pelo teste automático (coluna Resultado). Não repetido à mão neste computador |
| 2 | Credenciais inválidas | Login com senha errada e com e-mail inexistente | Falha, mesma mensagem genérica, sem sessão | Aprovado | **Aprovado** em 30/11/2026: senha errada de Carlos mostrou "E-mail ou senha incorretos." (print) |
| 3 | Armazenamento de senhas | `SELECT` em `users.password_hash` | Todas começam com `$2y$`, nenhuma em texto puro | Aprovado | Coberto pelo teste automático (coluna Resultado). Não repetido à mão neste computador |
| 4 | IDOR | Carlos usa o ID de um chamado da Mariana em ver, editar (POST) e excluir (POST); também ID `abc` e `1 OR 1=1` | 404 e nada alterado no banco | Aprovado | **Aprovado** em 30/11/2026 (Edge InPrivate): Carlos abriu `chamado-ver.php?id=4`, chamado da Mariana, e recebeu "Não encontrado"; o menu continuou "Carlos (Funcionário)" (print) |
| 5 | Escalonamento de privilégios | Cadastro com `perfil=admin`, `role=admin`, `is_admin=1`; insert sem perfil direto no banco | Usuário criado como funcionário; ainda 1 admin | Aprovado | Coberto pelo teste automático (coluna Resultado). Não repetido à mão neste computador |
| 6 | Acesso administrativo indevido | Carlos abre `admin/index.php`, `admin/chamado.php` e `admin/excluir.php` e faz POST com token válido | 403 e chamado intacto | Aprovado | **Aprovado** em 30/11/2026: Carlos em `admin/index.php` recebeu "Acesso negado" (print). Roberto em `chamado-ver.php` também recebeu "Acesso negado" (print) |
| 7 | Manipulação de status | Carlos manda `status=resolvido`, `resposta` e `user_id` extras ao editar e ao criar; tenta a rota do admin | Campos ignorados; nasce pendente; dono = Carlos; rota do admin dá 403 | Aprovado | Coberto pelo teste automático (coluna Resultado). Não repetido à mão neste computador |
| 8 | SQL Injection | Login com `' OR '1'='1`; título com `'); DROP TABLE tickets;--`; filtro `status=pendente' OR '1'='1`; busca `' OR '1'='1` | Entra como dado, tabelas intactas, filtro inválido ignorado | Aprovado | **Aprovado** em 30/11/2026 (Edge InPrivate): Carlos criou o chamado com título `Teste'); DROP TABLE tickets;--`; foi gravado e exibido como texto, a tabela continuou existindo e a lista seguiu funcionando (print). Também vi a validação no servidor recusar descrição de 3 letras com "10 a 5000 caracteres" |
| 9 | XSS | Título `<script>alert(1)</script>` e descrição `<img src=x onerror=alert(2)>`, vistos por Carlos, Roberto e no painel | Aparece como texto (`&lt;script&gt;`); CSP bloqueia scripts | Aprovado | **Aprovado** em 30/11/2026 (Edge InPrivate): a descrição `<script>alert(1)</script>` apareceu como texto na tela do chamado, sem janela de alerta (print) |
| 10 | CSRF | POST sem token e com token errado em criar, excluir, admin, login, cadastro e logout; logout por GET | 403 (405 no GET) e nada gravado | Aprovado (após correção) | Coberto pelo teste automático (coluna Resultado). Não repetido à mão neste computador |
| 11 | Restrição de edição | Carlos tenta editar e excluir (GET e POST) chamado em atendimento | 403 e chamado intacto | Aprovado | **Aprovado** em 30/11/2026: Roberto passou "Impressora indisponível" para Em atendimento (Chrome). Carlos (Edge) passou a ver só "Este chamado já está em atendimento ou resolvido: só consulta", sem Editar e Excluir, e ao abrir `chamado-editar.php?id=1` pela URL recebeu "Acesso negado. Só chamados pendentes podem ser editados." (prints). A exclusão direta pela URL está no teste automático (403) |
| 12 | Encerramento da sessão | Logout com token; abrir `index.php`; reutilizar o ID de sessão antigo; checar troca de ID no login e ID imposto | Pede login de novo; ID antigo inútil; ID muda; ID imposto não é mantido | Aprovado | Coberto pelo teste automático (coluna Resultado). Não repetido à mão neste computador |

**Total: 12 aprovados / 0 reprovados / 0 não testados (12 testes).**

Primeira execução: o teste 10 falhou (logout sem token passou). Causa e correção em SEGURANCA.md, seção 3 (achado A1). Depois da correção, todos passaram.

## Execução manual no meu computador

- **Data:** 30/11/2026.
- **Ambiente:** Windows 10 (versão 10.0.19043), XAMPP com Apache 2.4.53 e PHP 8.0.19, MySQL do XAMPP, Chrome em janela anônima e Edge InPrivate (navegadores diferentes para não compartilhar cookies entre usuários), endereço `http://localhost/chamados/public/`.
- **Preparação:** `schema.sql` importado no phpMyAdmin, `config.php` criado a partir do exemplo e `database/inicializar.php` rodado (usuários Roberto, Carlos e Mariana).
- **Já verificado no navegador:** login como administrador leva ao painel próprio (`admin/index.php`); login como Carlos mostra só os 3 chamados dele, com cartões 1, 1 e 1; senha errada mostra a mensagem genérica; depois das tentativas erradas aparece "Muitas tentativas. Aguarde alguns minutos e tente de novo." (bloqueio temporário); menu "Auditoria" só aparece para o administrador.
- **Não repetidos à mão:** os demais itens do checklist (1, 3, 5, 7, 10 e 12) estão cobertos pelo teste automático e **não foram repetidos manualmente neste computador**. Isso é uma limitação declarada: o resultado deles vale para o ambiente de desenvolvimento (Linux, PHP 8.3).
- **Teste automático no meu computador (`testar.sh`):** não executado ainda. O resultado de 170 ok vale para o ambiente do desenvolvimento (Linux, PHP 8.3).

## 2. Testes funcionais e extras

| Teste | Resultado |
|---|---|
| Login dos três perfis; Carlos não vê chamado da Mariana; admin vê todos e o autor | Aprovado |
| Indicadores do painel batem com a contagem do banco (admin) e somam os chamados do próprio usuário (funcionário) | Aprovado |
| Cadastro: e-mail duplicado (inclusive em maiúsculas), confirmação diferente, senha curta | Aprovado |
| Funcionário: criar, validar campos, editar e excluir chamado pendente | Aprovado |
| Admin: pendente para em atendimento com resposta; pular ou voltar status rejeitado; status inventado rejeitado; excluir qualquer chamado | Aprovado |
| Funcionário vê a resposta do administrador | Aprovado |
| Entradas fora do padrão (achados A2 e A3): e-mail de 300 caracteres, campos em lista (`campo[]`) no login, cadastro, chamado e admin | Aprovado (falhou antes da correção, passou depois) |
| Área própria (RF02): admin que abre `index.php` vai para `admin/index.php`; Carlos e Mariana recebem 403 nele; anônimo vai ao login | Aprovado |
| Busca: acha pelo título, não mostra chamado de outro usuário, `%` e `_` não viram curinga, injeção SQL e `q[]` não quebram, termo aparece escapado; admin busca também pelo autor | Aprovado |
| Paginação: 10 por página, rodapé com total, Anterior e Próxima, página inválida ou fora do limite é ajustada, links mantêm a busca | Aprovado |
| Auditoria: login ok, falha, cadastro, criar, editar, excluir, mudar status e logout são gravados; senha e hash nunca aparecem; logout sem token não é gravado; só o admin abre `admin/auditoria.php` | Aprovado |
| Bloqueio: 5 senhas erradas e a 6ª tentativa é bloqueada mesmo com a senha certa | Aprovado |
| Expiração por inatividade: o script envelhece o arquivo de sessão em 31 minutos; redireciona ao login e não volta sozinha | Aprovado (no script; se o `session.save_path` for outro, o teste avisa que foi pulado) |
| Aparência a 360 px e no navegador real | **Não testado** |
| XSS executando de fato no navegador | **Não testado** em navegador; verificado só pelo HTML devolvido e pelos cabeçalhos |

## 3. Passo a passo manual (para você repetir no navegador)

1. **Sem login:** abra `http://localhost/chamados/public/index.php`. Deve ir para o login.
2. **Senha errada:** tente entrar como Carlos com senha errada. Deve aparecer "E-mail ou senha incorretos."
3. **Senhas no banco:** no phpMyAdmin, tabela `users`, coluna `password_hash`: tudo deve começar com `$2y$`.
4. **IDOR:** entre como Mariana, anote o ID de um chamado (aparece na URL). Saia, entre como Carlos e abra `chamado-ver.php?id=` com esse ID. Deve dar "Não encontrado".
5. **Privilégios:** em `cadastro.php`, abra as ferramentas do navegador (F12), adicione um campo `perfil` com valor `admin` ao formulário e envie. No phpMyAdmin, o usuário novo deve ser `funcionario`.
6. **Rota de admin:** logado como Carlos, abra `admin/index.php` e `admin/chamado.php?id=1`. Deve dar "Acesso negado".
7. **Status:** como Carlos, edite um chamado pendente e, pelo F12, acrescente um campo `status` com `resolvido`. O status deve continuar pendente.
8. **SQL:** crie um chamado com título `Teste'); DROP TABLE tickets;--`. Deve aparecer como texto e a tabela continua existindo.
9. **XSS:** crie um chamado com descrição `<script>alert(1)</script>`. Deve aparecer como texto, sem janela de alerta.
10. **CSRF:** abra um formulário, apague o campo oculto `csrf` pelo F12 e envie. Deve dar "Requisição inválida".
11. **Em atendimento:** entre como Roberto, passe um chamado do Carlos para "Em atendimento". Como Carlos, tente editar e excluir (pela URL). Deve ser negado.
12. **Logout:** clique em Sair e tente voltar pelo botão do navegador ou abrir `index.php`. Deve pedir login.

Preencha "Seu resultado" com Aprovado ou Falhou para cada um.

Passos extras (busca, paginação e auditoria): entre como Roberto, abra **Auditoria** no menu e confira que seu login aparece; depois como Carlos busque um título no painel e acrescente `%` na busca (não deve listar tudo). Para ver a paginação, crie mais de 10 chamados.
