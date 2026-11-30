# SEGURANCA

Medidas implementadas, onde estão no código e por quê. Os resultados dos testes estão em [TESTES.md](TESTES.md).

## 1. Requisitos obrigatórios

| ID | Requisito | Como foi feito | Onde |
|---|---|---|---|
| RS01 | Proteção de senhas | `password_hash()` no cadastro e no script de inicialização; `password_verify()` no login. Nenhuma senha em texto puro no banco. | `public/cadastro.php`, `public/login.php`, `database/inicializar.php` |
| RS02 | Páginas privadas | Toda página privada começa com `exigir_login()`. Sem sessão válida, vai para o login. A sessão é conferida no servidor, e o usuário é relido do banco. | `src/auth.php` |
| RS03 | Permissões por perfil | `exigir_perfil('admin')` nas rotas do administrador e `exigir_perfil('funcionario')` nas do funcionário. Perfil errado recebe 403. | `src/auth.php`, `public/admin/*` (inclui o painel `admin/index.php`; o admin que abre `index.php` é redirecionado para a área dele) |
| RS04 | SQL Injection | PDO com `ATTR_EMULATE_PREPARES = false` (prepared statements de verdade) e parâmetros nomeados em todas as consultas. Filtros e IDs passam por lista de valores permitidos ou validação de inteiro antes. | `src/conexao.php`, todas as páginas |
| RS05 | XSS | Toda saída passa por `e()` (`htmlspecialchars` com `ENT_QUOTES`). Além disso, a Content-Security-Policy tem `script-src 'none'`. | `src/util.php`, `src/conexao.php` |
| RS06 | IDOR | Consultas do funcionário incluem `AND user_id = :u`. Chamado de outra pessoa responde 404. UPDATE e DELETE repetem `user_id` no WHERE. | `public/chamado-*.php` |
| RS07 | CSRF | Token aleatório por sessão em todo formulário POST (login, cadastro, logout, chamados, admin). `hash_equals` no servidor. Token ausente, vazio ou errado dá 403. Operações que alteram dados não aceitam GET. | `src/util.php` |
| RS08 | Sessão | `session_regenerate_id(true)` depois do login; logout limpa `$_SESSION`, apaga o cookie e chama `session_destroy()`; `use_strict_mode` impede ID imposto por atacante; cookie `HttpOnly` e `SameSite=Lax` (`Secure` quando há HTTPS); expiração após 30 minutos sem uso. | `src/conexao.php`, `src/auth.php`, `public/login.php` |
| RS09 | Validação no servidor | Tamanhos, formato de e-mail, listas de categoria e prioridade, senha de 8 a 72 caracteres, confirmação de senha. O HTML ajuda, mas não é a defesa. | `src/util.php`, `public/cadastro.php` |
| RS10 | Escalonamento de privilégios | O INSERT do cadastro grava `'funcionario'` fixo e ignora qualquer campo `perfil` enviado. O padrão da coluna no banco também é `funcionario`. O administrador só é criado pelo script de inicialização. | `public/cadastro.php`, `database/schema.sql` |

## 2. Outras medidas

- **Cabeçalhos:** `Content-Security-Policy`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`.
- **Erros genéricos:** `display_errors` desligado e um tratador de exceções devolve "Erro interno", sem SQL nem caminhos.
- **Login:** a mesma mensagem para e-mail inexistente e senha errada; comparação com hash falso quando o e-mail não existe, para o tempo de resposta ser parecido.
- **Bloqueio temporário:** 5 erros em 10 minutos para o mesmo e-mail bloqueiam novas tentativas.
- **Campos nunca lidos do formulário:** `user_id`, `status` (no funcionário) e `resposta` (no funcionário). Por isso um campo extra enviado à mão é ignorado.
- **Fluxo de status no servidor:** o administrador só avança um passo; voltar ou pular é rejeitado.
- **Arquivos internos:** `.htaccess` em `src/`, `templates/` e `database/` bloqueia acesso direto pelo navegador; `inicializar.php` só roda pelo terminal.
- **Segredos:** `src/config.php` está no `.gitignore`; só existe `config.exemplo.php` no repositório.

## 3. Achados da auditoria (encontrados, corrigidos e retestados)

A auditoria foi feita em duas rodadas: os 12 testes do checklist (rodada 1) e uma revisão do código procurando entradas fora do padrão (rodada 2). Cada achado foi reproduzido **antes** da correção e retestado depois.

| ID | Gravidade | Arquivo | Descrição | Como foi encontrado | Correção | Retestado |
|---|---|---|---|---|---|---|
| A1 | Média | `src/util.php` | O token CSRF vazio era aceito quando a sessão ainda não tinha token (os dois lados vazios davam "igual"). Um POST sem token passava, por exemplo o logout forjado. | Teste 10: "logout sem token deve dar 403" recebeu 303. | `exigir_post_com_csrf()` rejeita token vazio no formulário ou na sessão. | Sim |
| A2 | Baixa a média | `public/login.php`, `src/auth.php` | Login com e-mail maior que 254 caracteres causava **erro 500**: o registro da tentativa estourava a coluna. Além disso, a tabela `login_tentativas` podia crescer sem limite. | Revisão de entradas fora do padrão (e-mail de 300 caracteres). | Entrada absurda é recusada antes de tocar no banco; registros com mais de 1 dia são apagados a cada nova tentativa. | Sim |
| A3 | Baixa | `src/util.php` e páginas de formulário | Campos enviados como lista (`titulo[]=x`) viravam o texto "Array" com aviso do PHP. A validação barrava, mas o código estava frágil. | Revisão de entradas fora do padrão. | Função `campo()` devolve vazio quando o valor não é texto; usada no login, cadastro, chamado e admin. | Sim |

Para A2 e A3, o teste foi escrito primeiro e **falhou** no código antigo (3 falhas na época), e passou depois da correção (zero falhas). Foram descobertos por mim durante a revisão; não são falhas apontadas por ferramenta externa.

## 4. O que NÃO está protegido (limitações conhecidas)

| Limitação | Risco | O que seria feito em produção |
|---|---|---|
| Sem HTTPS no ambiente local | Senha e cookie trafegam sem criptografia | HTTPS obrigatório (o cookie já vira `Secure` quando há HTTPS) e HSTS |
| O bloqueio é por e-mail | Quem souber o e-mail de alguém pode bloquear a conta dela por 10 minutos errando a senha de propósito | Bloqueio combinado com IP e CAPTCHA |
| O cadastro diz "e-mail já cadastrado" | Permite descobrir quais e-mails existem | Confirmação por e-mail, resposta igual nos dois casos |
| Sem limite de requisições por IP | Força bruta distribuída ou spam de chamados | Limitação por IP no servidor |
| Token CSRF é o mesmo durante a sessão | Se o token vazasse, valeria até o fim da sessão | Rotacionar o token em operações sensíveis |
| Senha exige só 8 caracteres | Senhas fracas são aceitas | Lista de senhas comuns e checagem de força |
| Log de auditoria só no banco | Quem tem acesso ao banco pode apagar ou alterar o histórico; não há alerta automático | Enviar o log para fora do banco e criar alertas (ex.: muitas falhas de login) |
| Cabeçalho `X-Powered-By` do PHP | Revela a tecnologia | `expose_php = Off` no `php.ini` |
| Usuário do banco no XAMPP é `root` sem senha | Qualquer processo local acessa o banco | Usuário próprio com permissões só neste banco |
| Teste manual, não revisão por outra pessoa | Falhas que eu não imaginei | Revisão externa e testes com ferramentas dedicadas |
