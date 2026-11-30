<?php
require __DIR__ . '/../src/conexao.php';

if (usuario_atual()) {
    redirecionar('index.php');
}

$erros = [];
$v = ['nome' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post_com_csrf();
    $v['nome']  = trim(campo($_POST['nome'] ?? null));
    $v['email'] = strtolower(trim(campo($_POST['email'] ?? null)));
    $senha      = campo($_POST['senha'] ?? null);
    $confirmar  = campo($_POST['confirmar'] ?? null);

    if (mb_strlen($v['nome']) < 2 || mb_strlen($v['nome']) > 100) {
        $erros['nome'] = 'Informe o nome com 2 a 100 caracteres.';
    }
    if (strlen($v['email']) > 254 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $erros['email'] = 'Informe um e-mail válido.';
    }
    // bcrypt só lê os 72 primeiros bytes, por isso o limite.
    if (strlen($senha) < 8 || strlen($senha) > 72) {
        $erros['senha'] = 'A senha deve ter de 8 a 72 caracteres.';
    }
    if ($senha !== $confirmar) {
        $erros['confirmar'] = 'A confirmação não é igual à senha.';
    }

    if ($erros === []) {
        try {
            // RS10: o perfil é SEMPRE 'funcionario' aqui. Qualquer campo "perfil" enviado é ignorado.
            $cmd = $pdo->prepare("INSERT INTO users (nome, email, password_hash, perfil) VALUES (:n, :e, :h, 'funcionario')");
            $cmd->execute(['n' => $v['nome'], 'e' => $v['email'], 'h' => password_hash($senha, PASSWORD_DEFAULT)]);
            registrar_auditoria('cadastro', 'e-mail: ' . $v['email'], (int) $pdo->lastInsertId());
            avisar('Conta criada. Entre com seu e-mail e senha.');
            redirecionar('login.php');
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? null) !== 1062) {
                throw $ex;
            }
            $erros['email'] = 'Este e-mail já está cadastrado.';
        }
    }
}
$pagina = 'Criar conta';
require __DIR__ . '/../templates/topo.php';
?>
<div class="row"><div class="col-md-8 col-lg-6 mx-auto">
  <h1 class="h3 mb-3">Criar conta</h1>
  <?php if ($erros): ?><div class="alert alert-danger" role="alert">Corrija os campos indicados.</div><?php endif; ?>
  <form method="post" novalidate class="bg-white p-3 border rounded">
    <?= campo_csrf() ?>
    <div class="mb-3">
      <label for="nome" class="form-label">Nome</label>
      <input type="text" class="form-control<?= classe_erro($erros, 'nome') ?>" id="nome" name="nome" maxlength="100" value="<?= e($v['nome']) ?>">
      <div class="invalid-feedback"><?= e($erros['nome'] ?? '') ?></div>
    </div>
    <div class="mb-3">
      <label for="email" class="form-label">E-mail</label>
      <input type="email" class="form-control<?= classe_erro($erros, 'email') ?>" id="email" name="email" maxlength="254" value="<?= e($v['email']) ?>" autocomplete="username">
      <div class="invalid-feedback"><?= e($erros['email'] ?? '') ?></div>
    </div>
    <div class="mb-3">
      <label for="senha" class="form-label">Senha (mínimo 8 caracteres)</label>
      <input type="password" class="form-control<?= classe_erro($erros, 'senha') ?>" id="senha" name="senha" autocomplete="new-password">
      <div class="invalid-feedback"><?= e($erros['senha'] ?? '') ?></div>
    </div>
    <div class="mb-3">
      <label for="confirmar" class="form-label">Confirmar senha</label>
      <input type="password" class="form-control<?= classe_erro($erros, 'confirmar') ?>" id="confirmar" name="confirmar" autocomplete="new-password">
      <div class="invalid-feedback"><?= e($erros['confirmar'] ?? '') ?></div>
    </div>
    <button class="btn btn-primary">Cadastrar</button>
    <a class="btn btn-link" href="<?= e(url('login.php')) ?>">Já tenho conta</a>
  </form>
</div></div>
<?php require __DIR__ . '/../templates/rodape.php'; ?>
