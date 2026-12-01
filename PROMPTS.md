# PROMPTS

## O que foi realmente pedido

Estes são os prompts que eu enviei à IA ao longo do trabalho, nas minhas palavras e na ordem em que aconteceram (corrigi só a digitação para ficarem legíveis):

| Ordem | Prompt (resumo fiel) | O que a IA fez |
|---|---|---|
| 1 | Enviei só o PDF da atividade ("AF.pdf"), sem texto. | Interpretou o PDF como pedido para construir e documentar o sistema, seguindo as quatro etapas do enunciado, e testou o resultado. |
| 2 | "Suba no repositório e deixe público." | Publicou o código no GitHub, em commits separados por etapa. |
| 3 | "Agora analise o PDF do professor e o nosso trabalho, veja o que está faltando e o que precisa complementar." | Comparou o enunciado com o que existia e listou as lacunas. |
| 4 | "Me ajude com tudo que falta e me avise para periodizar os commits." | Propôs as etapas de complemento, cada uma em um commit. |
| 5 | "Sim, vá ajustando tudo e me respondendo o que fez." | Fez a modelagem documentada, o painel próprio do administrador, a busca com paginação e o registro de auditoria. |
| 6 | "Como eu testo? Passo a passo detalhado." | Montou o passo a passo no XAMPP, que eu segui no meu computador. |
| 7 | Mandei prints dos erros e dos resultados dos testes e pedi para registrar no `TESTES.md`. | Registrou só o que eu comprovei com print e deixou o resto declarado como coberto pelo teste automático. |

## Prompts de referência do enunciado (adaptados ao que foi feito)

| Etapa | Prompt de referência | O que foi feito com ele |
|---|---|---|
| 1. Planejamento | "Analise os requisitos... Organize um backlog técnico priorizado... defina critérios de aceitação. Ainda não escreva código." | Resultou em `PLANEJAMENTO.md` (backlog B01 a B14, decisões D1 a D10). |
| 2. Modelagem | "Proponha a modelagem relacional... gere o script SQL... e um script seguro de inicialização contendo um administrador, dois funcionários e chamados de exemplo." | Resultou em `database/schema.sql` e `database/inicializar.php`. As senhas são sorteadas, não ficam no código. |
| 3. Implementação | "Implemente a próxima funcionalidade do backlog aprovado. Respeite os requisitos de segurança..." | Páginas em `public/`, funções em `src/`. Feito em blocos: autenticação, depois CRUD, depois área do administrador. |
| 4. Auditoria | "Atue como auditor de segurança... Identifique falhas concretas..." | Em vez de só pedir uma análise, foi escrito `database/testar.sh` com 170 verificações. Ele achou uma falha real (token CSRF vazio aceito) e, numa segunda rodada, mais duas (A2 e A3), todas corrigidas e documentadas em `SEGURANCA.md`. |

## Sugestões da IA que foram revisadas

| Sugestão | O que aconteceu |
|---|---|
| Comparar o token CSRF com `hash_equals($_SESSION['csrf'] ?? '', $enviado)` | Falhou no teste: token vazio passava. Corrigido para rejeitar token vazio. |
| Responder 403 para chamado de outra pessoa | Trocado por 404, para não revelar que o chamado existe (decisão D5). |
| Guardar o perfil na sessão | Trocado por ler o perfil do banco a cada página (decisão D4). |
| Uma outra IA afirmou que abrir chamado de outro usuário trocava a identidade da navbar (falha de autorização) | Não aceitei sem verificar. A causa real era cookie compartilhado entre janelas anônimas do Chrome. Repeti o teste com Chrome e Edge InPrivate e o item 4 passou. Registrado como Aprovado no `TESTES.md`. |
| Mostrar "e-mail já cadastrado" | Mantido por exigência do RF01, mas registrado como limitação em `SEGURANCA.md`. |

A revisão que eu fiz pessoalmente foi a da navbar (linha 1 da tabela acima), explicada na resposta 14 da validação individual. As demais sugestões foram revisadas e corrigidas durante os testes automáticos.
