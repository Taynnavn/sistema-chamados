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

<form method="get" action="<?= e(url($pagina_painel)) ?>" class="row g-2 mb-3">
  <?php if ($filtro !== ''): ?><input type="hidden" name="status" value="<?= e($filtro) ?>"><?php endif; ?>
  <div class="col">
    <label class="visually-hidden" for="q">Buscar chamados</label>
    <input class="form-control" id="q" name="q" maxlength="100" value="<?= e($busca) ?>"
           placeholder="<?= $admin ? 'Buscar por título, descrição ou autor' : 'Buscar por título ou descrição' ?>">
  </div>
  <div class="col-auto"><button class="btn btn-primary">Buscar</button></div>
</form>

<?php if ($filtro !== '' || $busca !== ''): ?>
  <p>
    <?php if ($filtro !== ''): ?>Status: <strong><?= e(STATUS[$filtro]) ?></strong>. <?php endif; ?>
    <?php if ($busca !== ''): ?>Busca: <strong><?= e($busca) ?></strong>. <?php endif; ?>
    <a href="<?= e(url($pagina_painel)) ?>">Limpar</a>
  </p>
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
  <nav aria-label="Paginação" class="d-flex flex-wrap gap-2 align-items-center">
    <span class="small text-body-secondary"><?= e($total) ?> chamado(s), página <?= e($pagina_atual) ?> de <?= e($total_paginas) ?></span>
    <?php
    $consulta = array_filter(['status' => $filtro, 'q' => $busca], 'strlen');
    $link = function ($n) use ($pagina_painel, $consulta) {
        return url($pagina_painel . '?' . http_build_query($consulta + ['pagina' => $n]));
    };
    ?>
    <?php if ($pagina_atual > 1): ?>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e($link($pagina_atual - 1)) ?>">Anterior</a>
    <?php endif; ?>
    <?php if ($pagina_atual < $total_paginas): ?>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e($link($pagina_atual + 1)) ?>">Próxima</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
<?php
