# MODELAGEM DO BANCO DE DADOS

Banco relacional MySQL. Duas entidades principais, `users` e `tickets` (mais duas tabelas de apoio: `login_tentativas` e `auditoria`), com relação 1:N (um usuário abre vários chamados; cada chamado pertence a exatamente um usuário). O script de criação é `database/schema.sql`.

## 1. Diagrama

```mermaid
erDiagram
    users ||--o{ tickets : "abre"
    users {
        INT_UNSIGNED id PK
        VARCHAR_100 nome
        VARCHAR_254 email UK
        VARCHAR_255 password_hash
        ENUM perfil "funcionario ou admin"
        TIMESTAMP created_at
    }
    tickets {
        INT_UNSIGNED id PK
        INT_UNSIGNED user_id FK
        VARCHAR_150 titulo
        TEXT descricao
        ENUM categoria "hardware, software, rede, outros"
        ENUM prioridade "baixa, media, alta"
        ENUM status "pendente, em_atendimento, resolvido"
        TEXT resposta "pode ser nula"
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
```

(O diagrama aparece desenhado no GitHub. Em outros visualizadores, é o texto acima.)

## 2. Justificativa campo a campo

### Tabela `users`

| Campo | Tipo e restrição | Por quê |
|---|---|---|
| `id` | `INT UNSIGNED AUTO_INCREMENT`, chave primária | Identifica o usuário mesmo que nome ou e-mail mudem. Nunca é negativo, por isso `UNSIGNED`. |
| `nome` | `VARCHAR(100) NOT NULL` | O nome é obrigatório e 100 caracteres bastam para nomes comuns. |
| `email` | `VARCHAR(254) NOT NULL`, `UNIQUE` | 254 é o tamanho máximo de um endereço de e-mail. `UNIQUE` garante o RF01 (e-mail único) no banco, mesmo se o PHP falhar. O PHP também grava em minúsculas. |
| `password_hash` | `VARCHAR(255) NOT NULL` | Guarda o **hash**, nunca a senha. 255 deixa espaço para algoritmos futuros do `password_hash`, que podem gerar hashes maiores que 60 caracteres. |
| `perfil` | `ENUM('funcionario','admin') NOT NULL DEFAULT 'funcionario'` | Só dois valores são aceitos. O padrão é o **menor privilégio**: se alguma tela esquecer de informar o perfil, o usuário vira funcionário (RS10). |
| `created_at` | `TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP` | Data de criação preenchida pelo banco, sem depender do PHP. |

### Tabela `tickets`

| Campo | Tipo e restrição | Por quê |
|---|---|---|
| `id` | `INT UNSIGNED AUTO_INCREMENT`, chave primária | Identifica o chamado. |
| `user_id` | `INT UNSIGNED NOT NULL`, chave estrangeira para `users(id)`, `ON DELETE RESTRICT` | Todo chamado tem dono (RF03). `NOT NULL` impede chamado órfão. `RESTRICT` impede apagar um usuário que ainda tem chamados, para não perder o histórico sem querer. |
| `titulo` | `VARCHAR(150) NOT NULL` | Resumo curto e obrigatório. |
| `descricao` | `TEXT NOT NULL` | Pode ser longa (o PHP limita a 5000 caracteres). Obrigatória. |
| `categoria` | `ENUM('hardware','software','rede','outros') NOT NULL` | Só aceita as quatro categorias do RF03. **Sem valor padrão**: o usuário é obrigado a escolher. |
| `prioridade` | `ENUM('baixa','media','alta') NOT NULL DEFAULT 'media'` | Só três valores. Padrão "média" é um meio-termo razoável se nada for informado. |
| `status` | `ENUM('pendente','em_atendimento','resolvido') NOT NULL DEFAULT 'pendente'` | Implementa o RF04: todo chamado nasce pendente, sem o PHP precisar informar. |
| `resposta` | `TEXT NULL` | Começa vazia; só o administrador preenche. Por isso aceita nulo. |
| `created_at` | `TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP` | Data de abertura (RF03), preenchida pelo banco. |
| `updated_at` | `TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Atualiza sozinha a cada alteração. |

Índices:

| Índice | Para quê |
|---|---|
| `idx_tickets_user (user_id)` | Listar os chamados de um funcionário e acelerar a chave estrangeira. |
| `idx_tickets_status (status)` | Contar chamados por status no painel. |

### Tabela de apoio `auditoria`

Registro de quem fez o quê (login, logout, cadastro, abrir, editar, excluir e mudar status de chamados). Campos: `user_id` (nulo quando ninguém está logado, sem chave estrangeira de propósito para o histórico sobreviver mesmo se o usuário for apagado), `acao` (texto curto), `detalhe` (até 255 caracteres; **nunca** senha), `ip` (até 45 caracteres, cabe IPv6) e `criado_em`. O índice em `criado_em` ajuda a listar do mais novo para o mais antigo.

### Tabela de apoio `login_tentativas`

Existe só para o bloqueio temporário de login (desafio adicional). Guarda o e-mail digitado e a hora de cada erro de senha; há um índice em `(email, criado_em)` porque a consulta sempre filtra pelos dois. Não tem chave estrangeira de propósito: também registra tentativas de e-mails que não existem.

## 3. Decisões gerais

| Decisão | Motivo | Alternativa considerada |
|---|---|---|
| `ENGINE = InnoDB` | Suporta chave estrangeira e transações. | MyISAM não tem chave estrangeira. |
| `utf8mb4` | Aceita acentos do português e qualquer caractere digitado. | `utf8` do MySQL antigo é incompleto. |
| `ENUM` em perfil, categoria, prioridade e status | Simples, e o banco recusa valores inválidos. | Tabelas de apoio (`categorias`, `status`): mais flexíveis se as opções mudarem com frequência, mas dariam mais junções num MVP. |
| Regras no banco **e** no PHP | O banco é a última defesa (UNIQUE, NOT NULL, ENUM, FK); o PHP dá mensagens amigáveis e valida tudo no servidor (RS09). | Só no PHP: falharia se outro script gravasse sem passar pelas validações. |
| Normalização | Cada informação está em um só lugar: o nome do autor fica só em `users` e o chamado guarda apenas `user_id`. Está em 3ª forma normal. | Guardar o nome do autor no chamado: duplicaria o dado. |
| Chave estrangeira `RESTRICT` e não `CASCADE` | Apagar usuário não pode apagar chamados em silêncio. | `CASCADE` apagaria todos os chamados dele. |

## 4. Limitações da modelagem

- Não há tabela de histórico de status: só o status atual e a resposta mais recente ficam guardados.
- Um chamado tem uma única resposta (o RF03 pede "resposta do administrador" como um campo). Uma conversa com várias respostas exigiria outra tabela.
- Não há exclusão lógica (campo "ativo"): apagar um chamado remove a linha de vez, como pede o RF.
