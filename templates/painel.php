<?php
// Parte visual do painel. Espera as variáveis preparadas por src/painel.php.
$pagina_painel = $admin ? 'admin/index.php' : 'index.php';
$cores = ['pendente' => 'warning', 'em_atendimento' => 'info', 'resolvido' => 'success'];
?>
<h1 class="h3 mb-3"><?= $admin ? 'Painel do administrador' : 'Meus chamados' ?></h1>

<div class="row g-3 mb-4">
  <?php foreach (STATUS as $chave => $rotulo): ?>
    <div class="col-12 col-md-4">
      <a class="text-decoration-none" href="<?= e(url($pagina_painel . '?status=' . $chave)) ?>">
        <div class="card text-center border-<?= e($cores[$chave]) ?>">
          <div class="card-body">
            <div class="display-6"><?= e($contagem[$chave]) ?></div>
            <div class="text-body"><?= e($rotulo) ?></div>
          </div>
        </div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($filtro !== ''): ?>
  <p>Filtrando por <strong><?= e(STATUS[$filtro]) ?></strong>. <a href="<?= e(url($pagina_painel)) ?>">Ver todos</a></p>
<?php endif; ?>

<?php if (!$chamados): ?>
  <div class="alert alert-info">Nenhum chamado encontrado.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-striped align-middle bg-white">
      <thead><tr><th>Chamado</th><?php if ($admin): ?><th>Autor</th><?php endif; ?><th>Prioridade</th><th>Status</th><th>Aberto em</th></tr></thead>
      <tbody>
      <?php foreach ($chamados as $c): ?>
        <?php $destino = $admin ? 'admin/chamado.php?id=' : 'chamado-ver.php?id='; ?>
        <tr>
          <td><a href="<?= e(url($destino . $c['id'])) ?>"><?= e($c['titulo']) ?></a></td>
          <?php if ($admin): ?><td><?= e($c['autor']) ?></td><?php endif; ?>
          <td><?= e(PRIORIDADES[$c['prioridade']]) ?></td>
          <td><span class="badge text-bg-<?= e($cores[$c['status']]) ?>"><?= e(STATUS[$c['status']]) ?></span></td>
          <td><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php
