<?php
// Autenticação e autorização. TODA verificação de permissão acontece aqui, no servidor (RS02, RS03).

const TEMPO_INATIVIDADE = 1800;   // 30 minutos sem usar = sessão expira
const MAX_TENTATIVAS    = 5;      // erros de senha permitidos
const JANELA_BLOQUEIO   = 600;    // em 10 minutos

// Devolve o usuário logado (lido do BANCO a cada requisição) ou null.
// O perfil nunca vem do navegador: só da sessão + banco.
function usuario_atual()
{
    global $pdo;
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $cache = null;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    // Expira por inatividade.
    if (time() - ($_SESSION['ultimo_acesso'] ?? 0) > TEMPO_INATIVIDADE) {
        encerrar_sessao();
        return null;
    }
    $_SESSION['ultimo_acesso'] = time();

    $cmd = $pdo->prepare('SELECT id, nome, email, perfil FROM users WHERE id = :id');
    $cmd->execute(['id' => $_SESSION['user_id']]);
    $u = $cmd->fetch();
    if (!$u) {
        encerrar_sessao();
        return null;
    }
    return $cache = $u;
}

// Página privada: sem login, vai para o login.
function exigir_login()
{
    $u = usuario_atual();
    if (!$u) {
        redirecionar('login.php');
    }
    return $u;
}

// Página restrita a um perfil: logado com outro perfil recebe 403.
function exigir_perfil($perfil)
{
    $u = exigir_login();
    if ($u['perfil'] !== $perfil) {
        pagina_erro(403, 'Você não tem permissão para esta página.');
    }
    return $u;
}

// Logout de verdade (RS08): limpa dados, apaga o cookie e destrói a sessão no servidor.
function encerrar_sessao()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

// Quantas tentativas erradas esse e-mail teve nos últimos 10 minutos.
function tentativas_recentes($email)
{
    global $pdo;
    $cmd = $pdo->prepare('SELECT COUNT(*) FROM login_tentativas WHERE email = :e AND criado_em > (NOW() - INTERVAL ' . JANELA_BLOQUEIO . ' SECOND)');
    $cmd->execute(['e' => $email]);
    return (int) $cmd->fetchColumn();
}

function registrar_tentativa($email)
{
    global $pdo;
    // Apaga registros com mais de 1 dia, para a tabela não crescer sem limite.
    $pdo->exec('DELETE FROM login_tentativas WHERE criado_em < (NOW() - INTERVAL 1 DAY)');
    $pdo->prepare('INSERT INTO login_tentativas (email) VALUES (:e)')->execute(['e' => $email]);
}

function limpar_tentativas($email)
{
    global $pdo;
    $pdo->prepare('DELETE FROM login_tentativas WHERE email = :e')->execute(['e' => $email]);
}

// Registro de auditoria. $detalhe nunca deve conter senha. Se $user_id não for informado,
// usa o usuário da sessão (ou nulo, se ninguém estiver logado).
function registrar_auditoria($acao, $detalhe = '', $user_id = null)
{
    global $pdo;
    $user_id = $user_id ?? ($_SESSION['user_id'] ?? null);
    $cmd = $pdo->prepare('INSERT INTO auditoria (user_id, acao, detalhe, ip) VALUES (:u, :a, :d, :ip)');
    $cmd->execute([
        'u' => $user_id,
        'a' => $acao,
        'd' => mb_substr($detalhe, 0, 255),
        'ip' => substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45),
    ]);
}
