# PLANEJAMENTO

Sistema seguro de chamados de suporte técnico (Atividade Final, Desenvolvimento Full Stack 2026-2). Stack: PHP puro, PDO, MySQL e Bootstrap 5, como nas aulas.

## 1. Interpretação dos requisitos

| Pergunta | Resposta |
|---|---|
| Quem usa? | Funcionário (abre e acompanha chamados) e Administrador (atende todos). |
| O que não pode acontecer? | Um funcionário ver, alterar ou apagar chamado de outro; virar administrador; mudar status; contornar regras pela URL ou escondendo/mostrando botões. |
| O que é MVP? | Cadastro, login e logout, CRUD de chamados do funcionário, atendimento pelo administrador (status e resposta), painel com indicadores e os requisitos RS01 a RS10. |
| O que ficou como extra? | Bloqueio por tentativas, expiração por inatividade, filtro por status, pesquisa por texto, paginação, registro de auditoria, testes automatizados. |
| O que ficou de fora? | Recuperação de senha, HTTPS local e limite de requisições por IP. |

## 2. Priorização (MoSCoW)

| Prioridade | Itens |
|---|---|
| Must | RF01 a RF05 e RS01 a RS10 |
| Should | Bloqueio temporário de login; expiração por inatividade; filtro por status; pesquisa por texto; paginação; registro de auditoria; testes automatizados |
| Could | Recuperação de senha |
| Won't | Recuperação de senha; envio de e-mail; anexos; gestão de usuários pela tela |

## 3. Backlog técnico

| ID | Tarefa | Origem | Depende de | Critério de aceitação |
|---|---|---|---|---|
| B01 | Modelar o banco e criar o schema | Seção 5 | nenhuma | `users` e `tickets` (1:N) com chaves, ENUMs e restrições; recriável do zero |
| B02 | Script de inicialização | RF01 | B01 | Cria 1 administrador, 2 funcionários e chamados de exemplo; senhas em hash; só roda no terminal |
| B03 | Conexão, sessão e cabeçalhos | RS04, RS08 | B01 | PDO com prepared statements reais; erros genéricos; cookie HttpOnly |
| B04 | Cadastro de funcionário | RF01, RS09, RS10 | B03 | E-mail único; confirmação de senha; perfil sempre "funcionario" |
| B05 | Login e logout | RF02, RS01, RS08 | B04 | Senha errada falha; ID da sessão muda no login; logout destrói a sessão |
| B06 | Funções de autorização | RS02, RS03 | B05 | `exigir_login()` e `exigir_perfil()` no servidor |
| B07 | Abrir chamado | RF03, RF04 | B06 | Nasce pendente; dono vem da sessão |
| B08 | Listar e ver os próprios chamados | RF03, RS06 | B07 | Funcionário só enxerga os seus |
| B09 | Editar e excluir (só pendentes) | RF04, RS06, RS07 | B08 | Em atendimento ou resolvido: rejeitado pelo servidor |
| B10 | Área do administrador | RF04, RS03 | B06 | Vê todos, vê o autor, muda status no fluxo, responde, exclui qualquer um |
| B11 | Painel de indicadores | RF05 | B08, B10 | Contagens vindas do banco, respeitando o perfil |
| B12 | Token CSRF em todo POST | RS07 | B03 | POST sem token válido recebe 403 |
| B12b | Registro de auditoria | Extra | B10 | Login, logout, cadastro e ações em chamados gravados sem senha; só o admin lê |
| B13 | Auditoria de segurança e testes | Seção 8 | B01 a B12 | Os 12 testes do checklist e extras executados e registrados |
| B14 | Documentação | Seção 9 | B13 | README, PLANEJAMENTO, SEGURANCA, TESTES, PROMPTS |

Ordem de execução: B01, B02, B03, B04, B05, B06, B12, B07, B08, B09, B10, B11, B13, B14.

## 4. Arquitetura simples

```
public/     páginas (login, cadastro, painel, chamados) e public/admin/ (área própria do administrador, com painel em admin/index.php)
src/        conexao.php (sessão, PDO, cabeçalhos), auth.php (login e permissões), util.php (escape, CSRF, validação)
templates/  topo.php, rodape.php, form-chamado.php
database/   schema.sql, inicializar.php, testar.sh
```

Regra de ouro: **toda permissão é verificada no servidor, em `src/auth.php`**. Cada página privada começa chamando `exigir_login()` ou `exigir_perfil('...')`. O menu esconde botões só para conforto visual.

## 5. Decisões técnicas e justificativas

| ID | Decisão | Motivo | Alternativa | Consequência |
|---|---|---|---|---|
| D1 | `perfil` e `status` como ENUM | O banco só aceita valores válidos, mesmo se o PHP falhar | VARCHAR livre | Mudar uma opção exige alterar o schema |
| D2 | `password_hash` em `VARCHAR(255)` | O algoritmo padrão pode mudar e gerar hashes maiores | VARCHAR(60) | Segue a recomendação do PHP |
| D3 | Perfil padrão `funcionario` no banco e fixo no INSERT do cadastro | Falha segura: se esquecer de informar, vira o menor privilégio (RS10) | Ler o perfil do formulário | O administrador só nasce pelo script |
| D4 | Perfil lido do banco a cada requisição | Se alguém for rebaixado ou apagado, o efeito é imediato | Guardar o perfil na sessão | Uma consulta extra por página |
| D5 | Chamado de outra pessoa responde 404, não 403 | Não revela que o chamado existe (RS06) | 403 | A tela diz "não encontrado" |
| D6 | UPDATE e DELETE repetem `user_id` e `status = 'pendente'` no WHERE | Mesmo que a checagem anterior falhe ou o status mude no meio, o banco não altera (RF04) | Só checar antes | Mais seguro contra corrida |
| D7 | Todo POST exige token CSRF, inclusive login e logout | Impede que outro site force ações (RS07) | Só nos formulários de chamado | Um campo oculto em cada formulário |
| D8 | Status só avança um passo (pendente, em atendimento, resolvido) | É o fluxo do RF04 | Admin escolhe qualquer status | Não há como reabrir chamado resolvido |
| D9 | Content-Security-Policy sem JavaScript | Defesa extra contra XSS: o sistema não usa JS, então nenhum script roda | Sem CSP | Não dá para adicionar JS inline depois |
| D10 | Bloqueio por e-mail (5 erros em 10 minutos) | Dificulta adivinhar senhas (desafio adicional) | Bloqueio por IP | Alguém pode bloquear a conta de outra pessoa de propósito (ver SEGURANCA.md) |

## 6. Modelagem

Relação 1:N: um usuário tem vários chamados (`tickets.user_id` referencia `users.id`, `ON DELETE RESTRICT`, para não perder chamados sem querer). A justificativa de cada tipo, restrição, valor padrão e índice, o diagrama e as limitações estão em [docs/MODELAGEM.md](docs/MODELAGEM.md). O script é `database/schema.sql`. A tabela `login_tentativas` existe só para o bloqueio temporário de login.
