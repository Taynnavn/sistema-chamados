<?php
// Registro de auditoria: só o administrador vê (os outros recebem 403). Somente leitura.
require __DIR__ . '/../../src/conexao.php';
$usuario = exigir_perfil('admin');

const POR_PAGINA_AUD = 20;
$total = (int) $pdo->query('SELECT COUNT(*) FROM auditoria')->fetchColumn();
$total_paginas = max(1, (int) ceil($total / POR_PAGINA_AUD));
$pagina_atual = min(ler_id($_GET['pagina'] ?? null) ?? 1, $total_paginas);

$cmd = $pdo->query('SELECT a.id, a.acao, a.detalhe, a.ip, a.criado_em, u.nome
                    FROM auditoria a LEFT JOIN users u ON u.id = a.user_id
                    ORDER BY a.id DESC LIMIT ' . POR_PAGINA_AUD . ' OFFSET ' . (($pagina_atual - 1) * POR_PAGINA_AUD));
$registros = $cmd->fetchAll();

$pagina = 'Auditoria';
require __DIR__ . '/../../templates/topo.php';
?>
<h1 class="h3 mb-3">Registro de auditoria</h1>
<?php if (!$registros): ?>
  <div class="alert alert-info">Nenhum registro ainda.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-striped table-sm align-middle bg-white">
      <thead><tr><th>Data</th><th>Usuário</th><th>Ação</th><th>Detalhe</th><th>IP</th></tr></thead>
      <tbody>
      <?php foreach ($registros as $r): ?>
        <tr>
          <td><?= e(date('d/m/Y H:i:s', strtotime($r['criado_em']))) ?></td>
          <td><?= e($r['nome'] ?? '(sem login)') ?></td>
          <td><?= e($r['acao']) ?></td>
          <td><?= e($r['detalhe']) ?></td>
          <td><?= e($r['ip']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <nav aria-label="Paginação" class="d-flex flex-wrap gap-2 align-items-center">
    <span class="small text-body-secondary"><?= e($total) ?> registro(s), página <?= e($pagina_atual) ?> de <?= e($total_paginas) ?></span>
    <?php if ($pagina_atual > 1): ?>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/auditoria.php?pagina=' . ($pagina_atual - 1))) ?>">Anterior</a>
    <?php endif; ?>
    <?php if ($pagina_atual < $total_paginas): ?>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/auditoria.php?pagina=' . ($pagina_atual + 1))) ?>">Próxima</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
<?php require __DIR__ . '/../../templates/rodape.php'; ?>
