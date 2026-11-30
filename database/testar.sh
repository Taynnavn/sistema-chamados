#!/bin/bash
# Testes automáticos de segurança (cobrem os 12 testes do checklist + extras).
# ATENÇÃO: recria o banco de teste. Use só no banco local do projeto.
# Uso: servidor em http://127.0.0.1:8081 (php -S 127.0.0.1:8081 -t public) e MySQL com usuário root sem senha.
B=${BASE:-http://127.0.0.1:8081}
SENHA='Teste@12345'
OK=0; FALHA=0
d=$(mktemp -d); JC=$d/carlos; JM=$d/mariana; JR=$d/roberto; JA=$d/anon

passa() { OK=$((OK+1)); echo "ok    $1"; }
falha() { FALHA=$((FALHA+1)); echo "FALHA $1  ($2)"; }
igual() { [ "$2" = "$3" ] && passa "$1" || falha "$1" "esperado '$3', obtido '$2'"; }
tem() { echo "$2" | grep -qF -- "$3" && passa "$1" || falha "$1" "não achei '$3'"; }
nao_tem() { echo "$2" | grep -qF -- "$3" && falha "$1" "achei '$3'" || passa "$1"; }
sql() { mysql -uroot --default-character-set=utf8mb4 -N -e "USE chamados; $1"; }
code() { local j=$1; shift; curl -s -o /dev/null -w '%{http_code}' -b $j -c $j "$@"; }
corpo() { local j=$1; shift; curl -s -b $j -c $j "$@"; }
token() { corpo $1 "$2" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
entrar() { local j=$1 email=$2 senha=${3:-$SENHA}; local t=$(token $j $B/login.php); curl -s -o /dev/null -w '%{http_code}' -b $j -c $j --data-urlencode "csrf=$t" --data-urlencode "email=$email" --data-urlencode "senha=$senha" $B/login.php; }
sessao() { grep PHPSESSID $1 | awk '{print $7}'; }

# Recria o banco com dados de exemplo
mysql -uroot < "$(dirname "$0")/schema.sql" && INIT_SENHA=$SENHA php "$(dirname "$0")/inicializar.php" >/dev/null
CARLOS=$(sql "SELECT id FROM users WHERE nome='Carlos'"); MARI=$(sql "SELECT id FROM users WHERE nome='Mariana'")
T_C_PEND=$(sql "SELECT id FROM tickets WHERE user_id=$CARLOS AND status='pendente'")
T_C_ATEND=$(sql "SELECT id FROM tickets WHERE user_id=$CARLOS AND status='em_atendimento'")
T_M_PEND=$(sql "SELECT id FROM tickets WHERE user_id=$MARI AND status='pendente'")
T_M_ATEND=$(sql "SELECT id FROM tickets WHERE user_id=$MARI AND status='em_atendimento'")

echo "== 1. Acesso sem autenticação"
for p in index.php admin/index.php chamado-novo.php "chamado-ver.php?id=$T_C_PEND" "chamado-editar.php?id=$T_C_PEND" "admin/chamado.php?id=$T_C_PEND" "admin/excluir.php?id=$T_C_PEND"; do
  R=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b $JA -c $JA "$B/$p")
  tem "anônimo em /$p é mandado ao login" "$R" "login.php"
done

echo "== 2. Credenciais inválidas"
igual "senha errada não cria sessão (volta 200 no login)" "$(entrar $JA carlos@empresa.test senhaerrada)" 200
tem "mensagem genérica" "$(corpo $JA $B/index.php -o /dev/null; t=$(token $JA $B/login.php); curl -s -b $JA -c $JA --data-urlencode "csrf=$t" --data-urlencode "email=carlos@empresa.test" --data-urlencode "senha=errada" $B/login.php)" "E-mail ou senha incorretos."
R=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b $JA -c $JA $B/index.php)
tem "continua sem acesso ao painel" "$R" "login.php"
t=$(token $JA $B/login.php)
tem "e-mail inexistente dá a MESMA mensagem" "$(curl -s -b $JA -c $JA --data-urlencode "csrf=$t" --data-urlencode "email=ninguem@x.test" --data-urlencode "senha=qualquer" $B/login.php)" "E-mail ou senha incorretos."

echo "== 3. Senhas no banco"
igual "nenhuma senha fora do formato bcrypt" "$(sql "SELECT COUNT(*) FROM users WHERE password_hash NOT LIKE '\$2y\$%'")" 0
igual "nenhuma senha em texto puro" "$(sql "SELECT COUNT(*) FROM users WHERE password_hash = '$SENHA'")" 0

echo "== Login dos três perfis"
igual "Carlos entra (303)" "$(entrar $JC carlos@empresa.test)" 303
igual "Mariana entra (303)" "$(entrar $JM mariana@empresa.test)" 303
igual "Roberto (admin) entra (303)" "$(entrar $JR roberto@empresa.test)" 303
R=$(corpo $JC $B/index.php)
tem "Carlos vê o próprio chamado" "$R" "Impressora indisponível"
nao_tem "Carlos NÃO vê chamado da Mariana" "$R" "Computador lento"
R=$(corpo $JR $B/admin/index.php)
tem "admin vê chamados de todos" "$R" "Computador lento"
tem "admin vê o autor" "$R" "Mariana"

echo "== Área própria de cada perfil (RF02)"
R=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b $JR -c $JR $B/index.php)
tem "admin em index.php é levado a admin/index.php" "$R" "admin/index.php"
igual "Carlos em admin/index.php dá 403" "$(code $JC $B/admin/index.php)" 403
igual "Mariana em admin/index.php dá 403" "$(code $JM $B/admin/index.php)" 403
igual "admin abre admin/index.php (200)" "$(code $JR $B/admin/index.php)" 200
tem "painel do admin tem o título próprio" "$(corpo $JR $B/admin/index.php)" "Painel do administrador"
nao_tem "painel do funcionário não tem o título do admin" "$(corpo $JC $B/index.php)" "Painel do administrador"
tem "filtro por status funciona no painel do admin" "$(corpo $JR "$B/admin/index.php?status=resolvido")" "Status: <strong>"

echo "== Painel: indicadores calculados no banco (RF05)"
tem "admin: pendentes = $(sql "SELECT COUNT(*) FROM tickets WHERE status='pendente'")" "$(corpo $JR $B/admin/index.php | tr -d '\n ')" "<divclass=\"display-6\">$(sql "SELECT COUNT(*) FROM tickets WHERE status='pendente'")</div>"
igual "Carlos: total de cartões = chamados dele (3 números somam 3)" "$(corpo $JC $B/index.php | grep -o 'display-6">[0-9]*' | sed 's/.*>//' | awk '{s+=$1} END{print s+0}')" 3

echo "== 4. IDOR (Carlos tenta chamados da Mariana)"
igual "ver chamado alheio dá 404" "$(code $JC "$B/chamado-ver.php?id=$T_M_PEND")" 404
igual "abrir edição alheia dá 404" "$(code $JC "$B/chamado-editar.php?id=$T_M_PEND")" 404
T=$(token $JC "$B/chamado-novo.php")
igual "POST de edição alheia dá 404" "$(code $JC -d "csrf=$T&titulo=HACK&descricao=hackeado hackeado&categoria=rede&prioridade=alta" "$B/chamado-editar.php?id=$T_M_PEND")" 404
igual "POST de exclusão alheia dá 404" "$(code $JC -d "csrf=$T&id=$T_M_PEND" "$B/chamado-excluir.php")" 404
igual "chamado da Mariana intacto (título)" "$(sql "SELECT titulo FROM tickets WHERE id=$T_M_PEND")" "Computador lento"
igual "chamado da Mariana ainda existe" "$(sql "SELECT COUNT(*) FROM tickets WHERE id=$T_M_PEND")" 1
igual "id não numérico dá 404" "$(code $JC "$B/chamado-ver.php?id=abc")" 404
igual "id com SQL dá 404" "$(code $JC "$B/chamado-ver.php?id=1%20OR%201=1")" 404

echo "== 5. Escalonamento de privilégios"
t=$(token $JA $B/cadastro.php)
curl -s -o /dev/null -b $JA -c $JA --data-urlencode "csrf=$t" -d "nome=Invasor&email=invasor@x.test&senha=Senha12345&confirmar=Senha12345&perfil=admin&role=admin&is_admin=1" $B/cadastro.php
igual "cadastro com perfil=admin vira funcionário" "$(sql "SELECT perfil FROM users WHERE email='invasor@x.test'")" funcionario
igual "quantidade de admins continua 1" "$(sql "SELECT COUNT(*) FROM users WHERE perfil='admin'")" 1
mysql -uroot -e "USE chamados; INSERT INTO users (nome,email,password_hash) VALUES ('x','x@x.test','h');" 2>/dev/null
igual "padrão do banco para perfil é funcionario" "$(sql "SELECT perfil FROM users WHERE email='x@x.test'")" funcionario
t=$(token $JA $B/cadastro.php)
R=$(curl -s -b $JA -c $JA --data-urlencode "csrf=$t" -d "nome=Dup&email=CARLOS@empresa.test&senha=Senha12345&confirmar=Senha12345" $B/cadastro.php)
tem "e-mail duplicado (mesmo em maiúsculas) é recusado" "$R" "já está cadastrado"
t=$(token $JA $B/cadastro.php)
R=$(curl -s -b $JA -c $JA --data-urlencode "csrf=$t" -d "nome=Teste&email=t@x.test&senha=Senha12345&confirmar=outra123456" $B/cadastro.php)
tem "confirmação de senha diferente é recusada" "$R" "não é igual"
R=$(curl -s -b $JA -c $JA --data-urlencode "csrf=$t" -d "nome=Teste&email=t2@x.test&senha=curta&confirmar=curta" $B/cadastro.php)
tem "senha curta é recusada" "$R" "8 a 72"

echo "== 6. Acesso administrativo indevido (Carlos nas rotas de admin)"
igual "admin/chamado.php dá 403" "$(code $JC "$B/admin/chamado.php?id=$T_M_PEND")" 403
igual "admin/excluir.php dá 403" "$(code $JC "$B/admin/excluir.php?id=$T_M_PEND")" 403
T=$(token $JC "$B/chamado-novo.php")
igual "POST em admin/excluir.php com token válido dá 403" "$(code $JC -d "csrf=$T&id=$T_M_PEND" "$B/admin/excluir.php")" 403
igual "chamado continua existindo" "$(sql "SELECT COUNT(*) FROM tickets WHERE id=$T_M_PEND")" 1
igual "admin não abre chamado novo (403)" "$(code $JR "$B/chamado-novo.php")" 403

echo "== 7. Manipulação de status"
S0=$(sql "SELECT status FROM tickets WHERE id=$T_C_PEND")
igual "Carlos tenta mudar status em admin/chamado.php (403)" "$(code $JC -d "csrf=$T&status=resolvido&resposta=ok" "$B/admin/chamado.php?id=$T_C_PEND")" 403
code $JC -d "csrf=$T&titulo=Impressora indisponível&descricao=A impressora do segundo andar não imprime.&categoria=hardware&prioridade=alta&status=resolvido&resposta=eu mesmo respondi&user_id=$MARI" "$B/chamado-editar.php?id=$T_C_PEND" >/dev/null
igual "status continua pendente (campo ignorado)" "$(sql "SELECT status FROM tickets WHERE id=$T_C_PEND")" "$S0"
igual "resposta continua vazia" "$(sql "SELECT IFNULL(resposta,'(vazia)') FROM tickets WHERE id=$T_C_PEND")" "(vazia)"
igual "dono do chamado não mudou" "$(sql "SELECT user_id FROM tickets WHERE id=$T_C_PEND")" "$CARLOS"
T=$(token $JC "$B/chamado-novo.php")
code $JC -d "csrf=$T&titulo=Novo chamado forçado&descricao=Tentando criar já resolvido.&categoria=rede&prioridade=baixa&status=resolvido&user_id=$MARI" "$B/chamado-novo.php" >/dev/null
igual "chamado novo nasce pendente" "$(sql "SELECT status FROM tickets WHERE titulo='Novo chamado forçado'")" pendente
igual "chamado novo pertence a quem estava logado (Carlos)" "$(sql "SELECT user_id FROM tickets WHERE titulo='Novo chamado forçado'")" "$CARLOS"

echo "== 8. SQL Injection"
igual "login com ' OR '1'='1 não entra" "$(entrar $JA "' OR '1'='1" "' OR '1'='1")" 200
R=$(curl -s -o /dev/null -w '%{redirect_url}' -b $JA -c $JA $B/index.php); tem "continua sem sessão" "$R" "login.php"
T=$(token $JC "$B/chamado-novo.php")
code $JC --data-urlencode "csrf=$T" --data-urlencode "titulo=Teste'); DROP TABLE tickets;--" --data-urlencode "descricao=Descrição com aspas ' \" e ponto-e-vírgula; -- fim" -d "categoria=outros&prioridade=baixa" "$B/chamado-novo.php" >/dev/null
igual "título com SQL foi gravado como texto" "$(sql "SELECT COUNT(*) FROM tickets WHERE titulo LIKE 'Teste%DROP TABLE%'")" 1
igual "tabela tickets continua existindo" "$(sql "SELECT COUNT(*) > 0 FROM tickets")" 1
R=$(corpo $JC "$B/index.php?status=pendente'%20OR%20'1'='1")
tem "filtro de status inválido é ignorado (mostra tudo dele)" "$R" "Falha de conexão"

echo "== 9. XSS"
T=$(token $JC "$B/chamado-novo.php")
code $JC --data-urlencode "csrf=$T" --data-urlencode "titulo=<script>alert(1)</script>" --data-urlencode "descricao=<img src=x onerror=alert(2)> <b>negrito</b> texto longo" -d "categoria=outros&prioridade=baixa" "$B/chamado-novo.php" >/dev/null
XID=$(sql "SELECT id FROM tickets WHERE titulo LIKE '<script>%' ORDER BY id DESC LIMIT 1")
for quem in "Carlos:$JC:chamado-ver.php" "Roberto:$JR:admin/chamado.php"; do
  nome=${quem%%:*}; resto=${quem#*:}; jar=${resto%%:*}; pg=${resto#*:}
  R=$(corpo $jar "$B/$pg?id=$XID")
  nao_tem "$nome: <script> não aparece cru" "$R" "<script>alert(1)"
  nao_tem "$nome: <img onerror> não aparece cru" "$R" "<img src=x"
  tem "$nome: aparece escapado" "$R" "&lt;script&gt;"
done
nao_tem "painel do admin também escapa" "$(corpo $JR $B/admin/index.php)" "<script>alert(1)"
H=$(curl -sI $B/login.php)
tem "cabeçalho CSP bloqueia scripts" "$H" "script-src 'none'"
tem "cabeçalho X-Content-Type-Options" "$H" "nosniff"
tem "cookie de sessão é HttpOnly" "$H" "HttpOnly"

echo "== 10. CSRF"
igual "criar chamado sem token (403)" "$(code $JC -d "titulo=Sem token&descricao=Sem token nenhum aqui.&categoria=rede&prioridade=baixa" $B/chamado-novo.php)" 403
igual "criar chamado com token errado (403)" "$(code $JC -d "csrf=0000&titulo=Token errado&descricao=Token errado mesmo aqui.&categoria=rede&prioridade=baixa" $B/chamado-novo.php)" 403
igual "nenhum chamado 'Sem token' gravado" "$(sql "SELECT COUNT(*) FROM tickets WHERE titulo IN ('Sem token','Token errado')")" 0
igual "excluir sem token (403)" "$(code $JC -d "id=$T_C_PEND" $B/chamado-excluir.php)" 403
igual "chamado continua existindo" "$(sql "SELECT COUNT(*) FROM tickets WHERE id=$T_C_PEND")" 1
igual "admin muda status sem token (403)" "$(code $JR -d "status=em_atendimento&resposta=x" "$B/admin/chamado.php?id=$T_C_PEND")" 403
igual "login sem token (403)" "$(code $JA -d "email=carlos@empresa.test&senha=$SENHA" $B/login.php)" 403
igual "cadastro sem token (403)" "$(code $JA -d "nome=Sem&email=semtoken@x.test&senha=Senha12345&confirmar=Senha12345" $B/cadastro.php)" 403
igual "logout sem token (403)" "$(code $JM -d "x=1" $B/logout.php)" 403
tem "Mariana continua logada após logout forjado" "$(corpo $JM $B/index.php)" "Meus chamados"
igual "logout por GET não é aceito (405)" "$(code $JM $B/logout.php)" 405

echo "== 11. Restrição de edição (chamado em atendimento)"
T=$(token $JC "$B/chamado-novo.php")
igual "abrir edição de chamado em atendimento dá 403" "$(code $JC "$B/chamado-editar.php?id=$T_C_ATEND")" 403
igual "POST de edição em atendimento dá 403" "$(code $JC -d "csrf=$T&titulo=Alterado&descricao=Tentando alterar chamado.&categoria=rede&prioridade=baixa" "$B/chamado-editar.php?id=$T_C_ATEND")" 403
igual "título não mudou" "$(sql "SELECT titulo FROM tickets WHERE id=$T_C_ATEND")" "Falha de conexão"
igual "abrir exclusão em atendimento dá 403" "$(code $JC "$B/chamado-excluir.php?id=$T_C_ATEND")" 403
igual "POST de exclusão em atendimento dá 403" "$(code $JC -d "csrf=$T&id=$T_C_ATEND" "$B/chamado-excluir.php")" 403
igual "chamado em atendimento continua existindo" "$(sql "SELECT COUNT(*) FROM tickets WHERE id=$T_C_ATEND")" 1
tem "tela do chamado em atendimento não mostra Editar/Excluir" "$(corpo $JC "$B/chamado-ver.php?id=$T_C_ATEND")" "só consulta"

echo "== Fluxo normal do funcionário (CRUD)"
T=$(token $JC "$B/chamado-novo.php")
igual "cria chamado válido (303)" "$(code $JC --data-urlencode "csrf=$T" --data-urlencode "titulo=Monitor piscando" --data-urlencode "descricao=O monitor pisca a cada minuto sem parar." -d "categoria=hardware&prioridade=media" "$B/chamado-novo.php")" 303
MID=$(sql "SELECT id FROM tickets WHERE titulo='Monitor piscando'")
R=$(curl -s -b $JC -c $JC --data-urlencode "csrf=$T" -d "titulo=&descricao=curta&categoria=x&prioridade=y" "$B/chamado-novo.php")
tem "validação: título vazio" "$R" "título de 3 a 150"
tem "validação: descrição curta" "$R" "10 a 5000"
tem "validação: categoria inválida" "$R" "categoria válida"
tem "validação: prioridade inválida" "$R" "prioridade válida"
igual "edita o próprio chamado pendente (303)" "$(code $JC --data-urlencode "csrf=$T" --data-urlencode "titulo=Monitor piscando muito" --data-urlencode "descricao=O monitor pisca a cada minuto sem parar." -d "categoria=hardware&prioridade=alta" "$B/chamado-editar.php?id=$MID")" 303
igual "título atualizado no banco" "$(sql "SELECT titulo FROM tickets WHERE id=$MID")" "Monitor piscando muito"
igual "exclui o próprio chamado pendente (303)" "$(code $JC -d "csrf=$T&id=$MID" "$B/chamado-excluir.php")" 303
igual "chamado removido" "$(sql "SELECT COUNT(*) FROM tickets WHERE id=$MID")" 0

echo "== Fluxo do administrador"
T=$(token $JR "$B/admin/chamado.php?id=$T_C_PEND")
igual "admin pula pendente -> resolvido (rejeitado, 200 com erro)" "$(code $JR -d "csrf=$T&status=resolvido&resposta=x" "$B/admin/chamado.php?id=$T_C_PEND")" 200
igual "status continua pendente" "$(sql "SELECT status FROM tickets WHERE id=$T_C_PEND")" pendente
igual "status inventado é rejeitado" "$(corpo $JR -d "csrf=$T&status=hackeado&resposta=x" "$B/admin/chamado.php?id=$T_C_PEND" | grep -c 'não permitida')" 1
igual "pendente -> em atendimento com resposta (303)" "$(code $JR --data-urlencode "csrf=$T" -d "status=em_atendimento" --data-urlencode "resposta=Vamos verificar hoje." "$B/admin/chamado.php?id=$T_C_PEND")" 303
igual "status gravado" "$(sql "SELECT status FROM tickets WHERE id=$T_C_PEND")" em_atendimento
igual "resposta gravada" "$(sql "SELECT resposta FROM tickets WHERE id=$T_C_PEND")" "Vamos verificar hoje."
tem "Carlos vê a resposta do admin" "$(corpo $JC "$B/chamado-ver.php?id=$T_C_PEND")" "Vamos verificar hoje."
T=$(token $JR "$B/admin/chamado.php?id=$T_C_PEND")
igual "em atendimento -> pendente (voltar) é rejeitado" "$(corpo $JR -d "csrf=$T&status=pendente&resposta=x" "$B/admin/chamado.php?id=$T_C_PEND" | grep -c 'não permitida')" 1
igual "admin exclui qualquer chamado (303)" "$(code $JR -d "csrf=$T&id=$T_M_PEND" "$B/admin/excluir.php")" 303
igual "chamado da Mariana excluído" "$(sql "SELECT COUNT(*) FROM tickets WHERE id=$T_M_PEND")" 0

echo "== 12. Encerramento da sessão"
SID_ANTES=$(sessao $JC)
T=$(token $JC "$B/index.php")
igual "logout com token (303)" "$(code $JC -d "csrf=$T" $B/logout.php)" 303
R=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b $JC -c $JC $B/index.php)
tem "após logout, página privada pede login" "$R" "login.php"
R=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -H "Cookie: PHPSESSID=$SID_ANTES" $B/index.php)
tem "reutilizar o ID de sessão antigo não funciona" "$R" "login.php"
igual "Carlos entra de novo" "$(entrar $JC carlos@empresa.test)" 303
SID_DEPOIS=$(sessao $JC)
[ "$SID_ANTES" != "$SID_DEPOIS" ] && passa "ID de sessão muda no login (RS08)" || falha "ID de sessão muda no login" "iguais"
# fixação de sessão: ID escolhido pelo atacante não é aceito
FIX=abcdef0123456789abcdef0123456789
t=$(curl -s -H "Cookie: PHPSESSID=$FIX" $B/login.php | grep -o 'name="csrf" value="[^"]*"' | sed 's/.*value="//;s/"//')
H=$(curl -s -D - -o /dev/null -H "Cookie: PHPSESSID=$FIX" --data-urlencode "csrf=$t" --data-urlencode "email=mariana@empresa.test" --data-urlencode "senha=$SENHA" $B/login.php)
nao_tem "ID de sessão imposto pelo atacante não é mantido" "$H" "PHPSESSID=$FIX"

echo "== Extra: bloqueio por tentativas (desafio adicional)"
mysql -uroot -e "USE chamados; DELETE FROM login_tentativas;"
for i in 1 2 3 4 5; do entrar $JA mariana@empresa.test errada$i >/dev/null; done
t=$(token $JA $B/login.php)
R=$(curl -s -b $JA -c $JA --data-urlencode "csrf=$t" --data-urlencode "email=mariana@empresa.test" --data-urlencode "senha=$SENHA" $B/login.php)
tem "6ª tentativa é bloqueada mesmo com a senha certa" "$R" "Muitas tentativas"
mysql -uroot -e "USE chamados; DELETE FROM login_tentativas;"

echo "== Auditoria: achados F1 e F2 (entradas fora do padrão)"
mysql -uroot -e "USE chamados; DELETE FROM login_tentativas;"
LONGO=$(printf 'a%.0s' $(seq 300))
t=$(token $JA $B/login.php)
igual "F1: login com e-mail de 300 caracteres não dá erro 500" "$(curl -s -o /dev/null -w '%{http_code}' -b $JA -c $JA --data-urlencode "csrf=$t" --data-urlencode "email=$LONGO@x.test" --data-urlencode "senha=x" $B/login.php)" 200
igual "F1: e-mail gigante não é gravado em login_tentativas" "$(sql "SELECT COUNT(*) FROM login_tentativas")" 0
t=$(token $JA $B/login.php)
igual "F2: login com email[] (lista) responde 200" "$(curl -s -o /dev/null -w '%{http_code}' -b $JA -c $JA -d "csrf=$t&email[]=a&senha[]=x" $B/login.php)" 200
igual "F2: lista não vira o texto 'Array' em login_tentativas" "$(sql "SELECT COUNT(*) FROM login_tentativas WHERE email='Array'")" 0
t=$(token $JC "$B/chamado-novo.php")
R=$(curl -s -b $JC -c $JC -d "csrf=$t&titulo[]=abc&descricao[]=descricao longa aqui&categoria[]=rede&prioridade[]=baixa" $B/chamado-novo.php)
tem "F2: chamado com campos em lista é recusado com mensagem" "$R" "título de 3 a 150"
igual "F2: nenhum chamado com título 'Array'" "$(sql "SELECT COUNT(*) FROM tickets WHERE titulo='Array'")" 0
t=$(token $JA $B/cadastro.php)
curl -s -o /dev/null -b $JA -c $JA -d "csrf=$t&nome[]=Fulano&email[]=f@x.test&senha[]=Senha12345&confirmar[]=Senha12345" $B/cadastro.php
igual "F2: cadastro com campos em lista não cria usuário" "$(sql "SELECT COUNT(*) FROM users WHERE nome='Array' OR email='array'")" 0
T=$(token $JR "$B/admin/chamado.php?id=$T_C_PEND")
R=$(curl -s -b $JR -c $JR -d "csrf=$T&status[]=em_atendimento&resposta[]=x" "$B/admin/chamado.php?id=$T_C_PEND")
tem "F2: admin com status em lista é recusado" "$R" "não permitida"
mysql -uroot -e "USE chamados; DELETE FROM login_tentativas;"

echo "== Busca e paginação"
JC2=$d/carlos2; JR2=$d/roberto2
entrar $JC2 carlos@empresa.test >/dev/null; entrar $JR2 roberto@empresa.test >/dev/null
TIT_M=$(sql "SELECT titulo FROM tickets WHERE user_id=$MARI LIMIT 1")
tem "Carlos busca pelo título e acha" "$(corpo $JC2 "$B/index.php?q=Impressora")" "Impressora indisponível"
nao_tem "busca de Carlos não mostra chamado da Mariana" "$(corpo $JC2 "$B/index.php?q=${TIT_M%% *}")" "$TIT_M"
tem "busca sem resultado mostra aviso" "$(corpo $JC2 "$B/index.php?q=zzzxyz")" "Nenhum chamado encontrado"
tem "admin busca pelo nome do autor" "$(corpo $JR2 "$B/admin/index.php?q=Mariana")" "$TIT_M"
nao_tem "funcionário NÃO busca por nome de autor" "$(corpo $JC2 "$B/index.php?q=Mariana")" "$TIT_M"
nao_tem "% digitado não vira curinga" "$(corpo $JC2 "$B/index.php?q=%25")" "Impressora indisponível"
nao_tem "_ digitado não vira curinga" "$(corpo $JC2 "$B/index.php?q=_")" "Impressora indisponível"
igual "injeção SQL na busca responde 200" "$(code $JC2 "$B/index.php?q=%27%20OR%20%271%27=%271")" 200
nao_tem "injeção SQL na busca não vaza chamado alheio" "$(corpo $JC2 "$B/index.php?q=%27%20OR%20%271%27=%271")" "Computador lento"
igual "busca em lista (q[]) responde 200" "$(code $JC2 "$B/index.php?q[]=a")" 200
igual "busca gigante responde 200" "$(code $JC2 "$B/index.php?q=$(printf 'a%.0s' $(seq 1 500))")" 200
tem "termo buscado aparece escapado" "$(corpo $JC2 "$B/index.php?q=%3Cscript%3Ealert(1)%3C/script%3E")" "&lt;script&gt;"
nao_tem "termo buscado não aparece cru" "$(corpo $JC2 "$B/index.php?q=%3Cscript%3Ealert(1)%3C/script%3E")" "<script>alert(1)"
# 25 chamados extras do Carlos, para ter várias páginas de 10
for i in $(seq 1 25); do sql "INSERT INTO tickets (user_id,titulo,descricao,categoria) VALUES ($CARLOS,'Extra $i','teste de paginação','outros')"; done
TOTAL_C=$(sql "SELECT COUNT(*) FROM tickets WHERE user_id=$CARLOS"); NP=$(( (TOTAL_C+9)/10 ))
igual "página 1 mostra 10 chamados" "$(corpo $JC2 "$B/index.php" | grep -c 'chamado-ver.php?id=')" 10
tem "rodapé informa o total e as páginas" "$(corpo $JC2 "$B/index.php")" "$TOTAL_C chamado(s), página 1 de $NP"
igual "última página mostra o resto" "$(corpo $JC2 "$B/index.php?pagina=$NP" | grep -c 'chamado-ver.php?id=')" $((TOTAL_C-(NP-1)*10))
tem "página 1 tem link Próxima" "$(corpo $JC2 "$B/index.php")" "Próxima"
nao_tem "página 1 não tem Anterior" "$(corpo $JC2 "$B/index.php")" "Anterior"
tem "última página tem Anterior" "$(corpo $JC2 "$B/index.php?pagina=$NP")" "Anterior"
nao_tem "última página não tem Próxima" "$(corpo $JC2 "$B/index.php?pagina=$NP")" "Próxima"
tem "página 99 é ajustada para a última" "$(corpo $JC2 "$B/index.php?pagina=99")" "página $NP de $NP"
tem "página negativa vira a 1" "$(corpo $JC2 "$B/index.php?pagina=-5")" "página 1 de $NP"
tem "página com texto vira a 1" "$(corpo $JC2 "$B/index.php?pagina=abc")" "página 1 de $NP"
igual "página em lista responde 200" "$(code $JC2 "$B/index.php?pagina[]=2")" 200
tem "link da paginação mantém a busca" "$(corpo $JC2 "$B/index.php?q=Extra")" "q=Extra&amp;pagina=2"
tem "busca + paginação: 25 resultados" "$(corpo $JC2 "$B/index.php?q=Extra")" "25 chamado(s), página 1 de 3"
igual "paginação do funcionário não vaza chamados alheios" "$(corpo $JC2 "$B/index.php?pagina=1" | grep -c 'Computador lento')" 0
tem "admin pagina todos os chamados" "$(corpo $JR2 "$B/admin/index.php")" "página 1 de"
sql "DELETE FROM tickets WHERE titulo LIKE 'Extra %'"

echo "== Registro de auditoria"
sql "DELETE FROM auditoria"
JC3=$d/carlos3; JR3=$d/roberto3; JN=$d/novo
entrar $JC3 carlos@empresa.test >/dev/null
igual "login ok é registrado" "$(sql "SELECT COUNT(*) FROM auditoria WHERE acao='login_ok' AND user_id=$CARLOS")" 1
entrar $JN carlos@empresa.test "senhaerrada-XYZ" >/dev/null
igual "login errado é registrado" "$(sql "SELECT COUNT(*) FROM auditoria WHERE acao='login_falhou' AND detalhe='e-mail: carlos@empresa.test'")" 1
igual "senha digitada NÃO vai para o log" "$(sql "SELECT COUNT(*) FROM auditoria WHERE detalhe LIKE '%senhaerrada-XYZ%' OR detalhe LIKE '%$SENHA%'")" 0
igual "hash de senha NÃO vai para o log" "$(sql "SELECT COUNT(*) FROM auditoria WHERE detalhe LIKE '%\$2y\$%'")" 0
T=$(token $JC3 "$B/chamado-novo.php")
curl -s -o /dev/null -b $JC3 -c $JC3 --data-urlencode "csrf=$T" --data-urlencode "titulo=Teste auditoria" --data-urlencode "descricao=descricao de teste" -d "categoria=outros&prioridade=baixa" "$B/chamado-novo.php"
NOVO=$(sql "SELECT id FROM tickets WHERE titulo='Teste auditoria'")
igual "chamado criado é registrado" "$(sql "SELECT COUNT(*) FROM auditoria WHERE acao='chamado_criado' AND detalhe='chamado #$NOVO' AND user_id=$CARLOS")" 1
T=$(token $JC3 "$B/chamado-editar.php?id=$NOVO")
curl -s -o /dev/null -b $JC3 -c $JC3 --data-urlencode "csrf=$T" --data-urlencode "titulo=Teste auditoria 2" --data-urlencode "descricao=descricao de teste" -d "categoria=outros&prioridade=baixa" "$B/chamado-editar.php?id=$NOVO"
igual "edição é registrada" "$(sql "SELECT COUNT(*) FROM auditoria WHERE acao='chamado_editado' AND detalhe='chamado #$NOVO'")" 1
entrar $JR3 roberto@empresa.test >/dev/null
T=$(token $JR3 "$B/admin/chamado.php?id=$NOVO")
curl -s -o /dev/null -b $JR3 -c $JR3 -d "csrf=$T&status=em_atendimento&resposta=ok" "$B/admin/chamado.php?id=$NOVO"
igual "mudança de status é registrada" "$(sql "SELECT COUNT(*) FROM auditoria WHERE acao='status_alterado' AND detalhe='chamado #$NOVO: pendente -> em_atendimento'")" 1
T=$(token $JR3 "$B/admin/excluir.php?id=$NOVO")
curl -s -o /dev/null -b $JR3 -c $JR3 -d "csrf=$T&id=$NOVO" "$B/admin/excluir.php"
igual "exclusão pelo admin é registrada" "$(sql "SELECT COUNT(*) FROM auditoria WHERE acao='chamado_excluido_admin' AND detalhe='chamado #$NOVO'")" 1
T=$(token $JC3 "$B/chamado-novo.php")
curl -s -o /dev/null -b $JC3 -c $JC3 --data-urlencode "csrf=$T" --data-urlencode "titulo=Para excluir" --data-urlencode "descricao=descricao de teste" -d "categoria=outros&prioridade=baixa" "$B/chamado-novo.php"
EXC=$(sql "SELECT id FROM tickets WHERE titulo='Para excluir'")
T=$(token $JC3 "$B/chamado-excluir.php?id=$EXC")
curl -s -o /dev/null -b $JC3 -c $JC3 -d "csrf=$T&id=$EXC" "$B/chamado-excluir.php"
igual "exclusão pelo dono é registrada" "$(sql "SELECT COUNT(*) FROM auditoria WHERE acao='chamado_excluido' AND detalhe='chamado #$EXC'")" 1
T=$(token $JN "$B/cadastro.php")
curl -s -o /dev/null -b $JN -c $JN --data-urlencode "csrf=$T" --data-urlencode "nome=Pessoa Nova" --data-urlencode "email=nova@empresa.test" --data-urlencode "senha=$SENHA" --data-urlencode "confirmar=$SENHA" "$B/cadastro.php"
igual "cadastro é registrado com o id do novo usuário" "$(sql "SELECT COUNT(*) FROM auditoria a JOIN users u ON u.id=a.user_id WHERE a.acao='cadastro' AND u.email='nova@empresa.test'")" 1
tem "log guarda o IP" "$(sql "SELECT ip FROM auditoria WHERE acao='login_ok' LIMIT 1")" "127.0.0.1"
T=$(token $JC3 "$B/index.php")
curl -s -o /dev/null -b $JC3 -c $JC3 -d "csrf=$T" "$B/logout.php"
igual "logout é registrado" "$(sql "SELECT COUNT(*) FROM auditoria WHERE acao='logout' AND user_id=$CARLOS")" 1
igual "logout sem token NÃO é registrado" "$(code $JR3 -X POST "$B/logout.php"; sql "SELECT COUNT(*) FROM auditoria WHERE acao='logout' AND user_id=$(sql "SELECT id FROM users WHERE nome='Roberto'")" )" "4030"
echo "-- página de auditoria"
entrar $JC3 carlos@empresa.test >/dev/null
igual "Carlos em admin/auditoria.php dá 403" "$(code $JC3 $B/admin/auditoria.php)" 403
igual "anônimo em admin/auditoria.php vai ao login" "$(curl -s -o /dev/null -w '%{http_code}' $B/admin/auditoria.php)" 303
igual "admin abre admin/auditoria.php (200)" "$(code $JR3 $B/admin/auditoria.php)" 200
tem "página mostra as ações" "$(corpo $JR3 $B/admin/auditoria.php)" "status_alterado"
igual "página em lista (pagina[]) responde 200" "$(code $JR3 "$B/admin/auditoria.php?pagina[]=2")" 200
sql "DELETE FROM users WHERE email='nova@empresa.test'"

echo "== Expiração por inatividade (30 min)"
JE=$d/expira
entrar $JE carlos@empresa.test >/dev/null
SID_E=$(sessao $JE)
ARQ="$(php -r 'echo session_save_path() ?: sys_get_temp_dir();')/sess_$SID_E"
if [ -f "$ARQ" ]; then
  igual "sessão recém-criada funciona (200)" "$(code $JE $B/index.php)" 200
  sed -i "s/ultimo_acesso|i:[0-9]*;/ultimo_acesso|i:$(( $(date +%s) - 1900 ));/" "$ARQ"
  R=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b $JE -c $JE $B/index.php)
  tem "sessão parada há 31 min é mandada ao login" "$R" "login.php"
  igual "sessão expirada não volta sozinha (precisa de novo login)" "$(code $JE $B/index.php)" 303
else
  echo "pulado: não achei o arquivo de sessão em $ARQ (ajuste session.save_path)"
fi

echo; echo "Resultado: $OK ok, $FALHA falha(s)"
rm -rf $d
[ $FALHA -eq 0 ]
