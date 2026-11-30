<?php
require __DIR__ . '/../src/conexao.php';

if (usuario_atual()) {
    redirecionar('index.php');
}

$erro = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post_com_csrf();
    $email = strtolower(trim(campo($_POST['email'] ?? null)));
    $senha = campo($_POST['senha'] ?? null);

    if (strlen($email) > 254 || strlen($senha) > 200) {
        // Entrada absurda: recusa antes de tocar no banco (não grava tentativa).
        $erro = 'E-mail ou senha incorretos.';
    } elseif (tentativas_recentes($email) >= MAX_TENTATIVAS) {
        // Bloqueio temporário (desafio adicional).
        $erro = 'Muitas tentativas. Aguarde alguns minutos e tente de novo.';
        registrar_auditoria('login_bloqueado', 'e-mail: ' . $email);
    } else {
        $cmd = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = :e');
        $cmd->execute(['e' => $email]);
        $u = $cmd->fetch();

        // Se o e-mail não existe, compara com um hash falso: o tempo de resposta fica parecido.
        $hash = $u['password_hash'] ?? '$2y$10$NFvEYUyS1IIAIs8U./LLJuvOmYfJaagXOVbFSYwSs1eCZMGxXJsra';
        $ok = password_verify($senha, $hash) && $u;

        if ($ok) {
            session_regenerate_id(true);          // RS08: novo ID depois do login
            $_SESSION = ['user_id' => (int) $u['id'], 'ultimo_acesso' => time()];
            limpar_tentativas($email);
            registrar_auditoria('login_ok', '', (int) $u['id']);
            redirecionar('index.php');
        }
        registrar_tentativa($email);
        registrar_auditoria('login_falhou', 'e-mail: ' . $email);
        $erro = 'E-mail ou senha incorretos.';     // mensagem genérica
    }
}
$pagina = 'Entrar';
require __DIR__ . '/../templates/topo.php';
?>
<div class="row"><div class="col-md-6 col-lg-5 mx-auto">
  <h1 class="h3 mb-3">Entrar</h1>
  <?php if ($erro !== ''): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" class="bg-white p-3 border rounded">
    <?= campo_csrf() ?>
    <div class="mb-3">
      <label for="email" class="form-label">E-mail</label>
      <input type="email" class="form-control" id="email" name="email" maxlength="254" value="<?= e($email) ?>" autocomplete="username" required>
    </div>
    <div class="mb-3">
      <label for="senha" class="form-label">Senha</label>
      <input type="password" class="form-control" id="senha" name="senha" maxlength="200" autocomplete="current-password" required>
    </div>
    <button class="btn btn-primary">Entrar</button>
    <a class="btn btn-link" href="<?= e(url('cadastro.php')) ?>">Criar conta</a>
  </form>
</div></div>
<?php require __DIR__ . '/../templates/rodape.php'; ?>
