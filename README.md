# Sistema seguro de chamados

MVP de gerenciamento de chamados de suporte técnico com autenticação, autorização e segurança (Atividade Final, Desenvolvimento Full Stack 2026-2). PHP, PDO, MySQL e Bootstrap 5.

Documentos: [PLANEJAMENTO.md](PLANEJAMENTO.md), [docs/MODELAGEM.md](docs/MODELAGEM.md), [SEGURANCA.md](SEGURANCA.md), [TESTES.md](TESTES.md), [PROMPTS.md](PROMPTS.md).

## Como instalar (XAMPP, Windows)

1. Copie a pasta `chamados` para `C:\xampp\htdocs\` e ligue **Apache** e **MySQL** no XAMPP.
2. Abra `http://localhost/phpmyadmin` (confira que o servidor é o seu, 127.0.0.1), aba **Importar**, escolha `database/schema.sql`. Isso cria o banco `chamados` e as tabelas.
3. Copie `src/config.exemplo.php` para `src/config.php`. No XAMPP o padrão já serve (usuário `root`, senha vazia).
4. Crie os usuários de exemplo pelo terminal (CMD ou PowerShell), dentro da pasta `chamados`:
   ```
   C:\xampp\php\php.exe database\inicializar.php
   ```
   O script cria o administrador Roberto, os funcionários Carlos e Mariana e 5 chamados fictícios. **As senhas são sorteadas e aparecem uma vez só**: anote.
5. Abra `http://localhost/chamados/public/login.php`.

Contas de exemplo (só os e-mails, as senhas saem no passo 4):

| Usuário | E-mail | Perfil |
|---|---|---|
| Roberto | roberto@empresa.test | Administrador |
| Carlos | carlos@empresa.test | Funcionário |
| Mariana | mariana@empresa.test | Funcionário |

Quem se cadastra em `cadastro.php` sempre vira funcionário.

## Como testar

- **Manual:** siga o passo a passo de [TESTES.md](TESTES.md).
- **Automático (opcional, precisa de bash e curl, por exemplo Git Bash):**
  ```
  php -S 127.0.0.1:8081 -t public      (em um terminal)
  bash database/testar.sh              (em outro)
  ```
  O script **recria o banco** `chamados` e roda 113 verificações. Não use em banco com dados que importam.

## Estrutura

```
public/      páginas do funcionário; public/admin/ é a área do administrador (painel e chamados)
src/         conexao.php, auth.php (permissões), util.php (escape, CSRF, validação), config.exemplo.php
templates/   topo, rodapé e formulário de chamado
database/    schema.sql, inicializar.php, testar.sh
```

## Segurança em uma linha por item

Senhas com `password_hash`; sessão validada no servidor; perfil verificado em `src/auth.php`; PDO com prepared statements; saída escapada; IDOR barrado por `user_id` na consulta; CSRF em todo POST; sessão regenerada no login e destruída no logout; validação no servidor; perfil de cadastro fixo. Detalhes em [SEGURANCA.md](SEGURANCA.md).

## Limites conhecidos

Sem HTTPS no XAMPP local (em produção, é obrigatório e o cookie passa a ser `Secure` automaticamente); sem paginação nem registro de auditoria; sem recuperação de senha. Veja [SEGURANCA.md](SEGURANCA.md).

Os dados do projeto são todos fictícios. `src/config.php` não vai para o Git.
