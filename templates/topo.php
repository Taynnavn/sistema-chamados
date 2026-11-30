<?php
// Cabeçalho comum. Espera $pagina (título). O menu mostra links conforme o perfil,
// mas isso é só conforto visual: a proteção de verdade está em cada página (auth.php).
$usuario = usuario_atual();
$aviso = pegar_aviso();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pagina ?? 'Chamados') ?> | Sistema de Chamados</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar bg-dark navbar-dark mb-4" aria-label="Principal">
  <div class="container d-flex flex-wrap gap-2 align-items-center">
    <a class="navbar-brand" href="<?= e(url('index.php')) ?>">Chamados</a>
    <?php if ($usuario): ?>
      <div class="d-flex flex-wrap gap-2 align-items-center ms-auto">
        <a class="btn btn-sm btn-outline-light" href="<?= e(url($usuario['perfil'] === 'admin' ? 'admin/index.php' : 'index.php')) ?>">Painel</a>
        <?php if ($usuario['perfil'] === 'admin'): ?>
          <a class="btn btn-sm btn-outline-light" href="<?= e(url('admin/auditoria.php')) ?>">Auditoria</a>
        <?php endif; ?>
        <?php if ($usuario['perfil'] === 'funcionario'): ?>
          <a class="btn btn-sm btn-outline-light" href="<?= e(url('chamado-novo.php')) ?>">Novo chamado</a>
        <?php endif; ?>
        <span class="navbar-text small"><?= e($usuario['nome']) ?> (<?= $usuario['perfil'] === 'admin' ? 'Administrador' : 'Funcionário' ?>)</span>
        <form method="post" action="<?= e(url('logout.php')) ?>" class="m-0">
          <?= campo_csrf() ?>
          <button class="btn btn-sm btn-warning">Sair</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</nav>
<main class="container pb-5">
  <?php if ($aviso): ?>
    <div class="alert alert-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></div>
  <?php endif; ?>
