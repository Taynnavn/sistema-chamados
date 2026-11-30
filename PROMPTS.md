# PROMPTS

## O que foi realmente pedido

Neste desenvolvimento, o aluno enviou à IA apenas o PDF da atividade ("AF.pdf"), sem texto adicional. A IA interpretou o PDF como pedido para construir e documentar o sistema, seguindo as quatro etapas sugeridas pelo próprio enunciado, e testou o resultado.

> **Aluno: complete esta seção com os prompts que VOCÊ usar ou ajustar.** O avaliador pede os principais prompts utilizados. Não deixe esta seção com prompts que você não usou.

## Prompts de referência do enunciado (adaptados ao que foi feito)

| Etapa | Prompt de referência | O que foi feito com ele |
|---|---|---|
| 1. Planejamento | "Analise os requisitos... Organize um backlog técnico priorizado... defina critérios de aceitação. Ainda não escreva código." | Resultou em `PLANEJAMENTO.md` (backlog B01 a B14, decisões D1 a D10). |
| 2. Modelagem | "Proponha a modelagem relacional... gere o script SQL... e um script seguro de inicialização contendo um administrador, dois funcionários e chamados de exemplo." | Resultou em `database/schema.sql` e `database/inicializar.php`. As senhas são sorteadas, não ficam no código. |
| 3. Implementação | "Implemente a próxima funcionalidade do backlog aprovado. Respeite os requisitos de segurança..." | Páginas em `public/`, funções em `src/`. Feito em blocos: autenticação, depois CRUD, depois área do administrador. |
| 4. Auditoria | "Atue como auditor de segurança... Identifique falhas concretas..." | Em vez de só pedir uma análise, foi escrito `database/testar.sh` com 167 verificações. Ele achou uma falha real (token CSRF vazio aceito) e, numa segunda rodada, mais duas (A2 e A3), todas corrigidas e documentadas em `SEGURANCA.md`. |

## Sugestões da IA que foram revisadas

| Sugestão | O que aconteceu |
|---|---|
| Comparar o token CSRF com `hash_equals($_SESSION['csrf'] ?? '', $enviado)` | Falhou no teste: token vazio passava. Corrigido para rejeitar token vazio. |
| Responder 403 para chamado de outra pessoa | Trocado por 404, para não revelar que o chamado existe (decisão D5). |
| Guardar o perfil na sessão | Trocado por ler o perfil do banco a cada página (decisão D4). |
| Mostrar "e-mail já cadastrado" | Mantido por exigência do RF01, mas registrado como limitação em `SEGURANCA.md`. |

> **Aluno:** diga qual dessas você de fato revisou e por quê. A pergunta 14 da validação individual cobra isso.
