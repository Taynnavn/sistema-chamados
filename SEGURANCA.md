# SEGURANCA

Medidas implementadas, onde estão no código e por quê. Os resultados dos testes estão em [TESTES.md](TESTES.md).

## 1. Requisitos obrigatórios

| ID | Requisito | Como foi feito | Onde |
|---|---|---|---|
| RS01 | Proteção de senhas | `password_hash()` no cadastro e no script de inicialização; `password_verify()` no login. Nenhuma senha em texto puro no banco. | `public/cadastro.php`, `public/login.php`, `database/inicializar.php` |
| RS02 | Páginas privadas | Toda página privada começa com `exigir_login()`. Sem sessão válida, vai para o login. A sessão é conferida no servidor, e o usuário é relido do banco. | `src/auth.php` |
| RS03 | Permissões por perfil | `exigir_perfil('admin')` nas rotas do administrador e `exigir_perfil('funcionario')` nas do funcionário. Perfil errado recebe 403. | `src/auth.php`, `public/admin/*` |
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

## 3. Vulnerabilidade encontrada e corrigida durante os testes

| Item | Descrição |
|---|---|
| Problema | A função que confere o token CSRF comparava o token enviado com o da sessão. Se a sessão ainda não tinha token (por exemplo, logo depois do login e antes de qualquer página com formulário), os dois eram vazios e a comparação dava "igual". Uma requisição POST sem token passava. |
| Como apareceu | O teste "logout sem token deve dar 403" recebeu 303 e a sessão foi encerrada. |
| Gravidade | Média: dava para forçar logout e, em teoria, outros POSTs de uma vítima sem token já criado. |
| Correção | `exigir_post_com_csrf()` rejeita token vazio no formulário ou na sessão (`src/util.php`). |
| Verificação | O teste passou depois da correção, e os outros 104 continuaram passando. |

## 4. O que NÃO está protegido (limitações conhecidas)

| Limitação | Risco | O que seria feito em produção |
|---|---|---|
| Sem HTTPS no ambiente local | Senha e cookie trafegam sem criptografia | HTTPS obrigatório (o cookie já vira `Secure` quando há HTTPS) e HSTS |
| O bloqueio é por e-mail | Quem souber o e-mail de alguém pode bloquear a conta dela por 10 minutos errando a senha de propósito | Bloqueio combinado com IP e CAPTCHA |
| O cadastro diz "e-mail já cadastrado" | Permite descobrir quais e-mails existem | Confirmação por e-mail, resposta igual nos dois casos |
| Sem limite de requisições por IP | Força bruta distribuída ou spam de chamados | Limitação por IP no servidor |
| Token CSRF é o mesmo durante a sessão | Se o token vazasse, valeria até o fim da sessão | Rotacionar o token em operações sensíveis |
| Senha exige só 8 caracteres | Senhas fracas são aceitas | Lista de senhas comuns e checagem de força |
| Sem registro de auditoria | Não há histórico de quem fez o quê | Tabela de log de ações |
| Cabeçalho `X-Powered-By` do PHP | Revela a tecnologia | `expose_php = Off` no `php.ini` |
| Usuário do banco no XAMPP é `root` sem senha | Qualquer processo local acessa o banco | Usuário próprio com permissões só neste banco |
| Teste manual, não revisão por outra pessoa | Falhas que eu não imaginei | Revisão externa e testes com ferramentas dedicadas |
