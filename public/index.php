<?php
require __DIR__ . '/../src/conexao.php';
$usuario = exigir_login();
$admin = $usuario['perfil'] === 'admin';

// Indicadores calculados no banco. Funcionário vê só os seus; administrador vê todos (RF05).
if ($admin) {
    $cmd = $pdo->query('SELECT status, COUNT(*) AS total FROM tickets GROUP BY status');
} else {
    $cmd = $pdo->prepare('SELECT status, COUNT(*) AS total FROM tickets WHERE user_id = :u GROUP BY status');
    $cmd->execute(['u' => $usuario['id']]);
}
$contagem = ['pendente' => 0, 'em_atendimento' => 0, 'resolvido' => 0];
foreach ($cmd->fetchAll() as $linha) {
    $contagem[$linha['status']] = (int) $linha['total'];
}

// Filtro opcional por status: só aceita valores da lista (nada vai direto para o SQL).
$filtro = $_GET['status'] ?? '';
if (!is_string($filtro) || !isset(STATUS[$filtro])) {
    $filtro = '';
}

$sql = 'SELECT t.id, t.titulo, t.prioridade, t.status, t.created_at, u.nome AS autor
        FROM tickets t JOIN users u ON u.id = t.user_id WHERE 1 = 1';
$params = [];
if (!$admin) {
    $sql .= ' AND t.user_id = :u';
    $params['u'] = $usuario['id'];
}
if ($filtro !== '') {
    $sql .= ' AND t.status = :s';
    $params['s'] = $filtro;
}
$sql .= ' ORDER BY t.id DESC';
$cmd = $pdo->prepare($sql);
$cmd->execute($params);
$chamados = $cmd->fetchAll();

$pagina = 'Painel';
require __DIR__ . '/../templates/topo.php';
$cores = ['pendente' => 'warning', 'em_atendimento' => 'info', 'resolvido' => 'success'];
?>
<h1 class="h3 mb-3"><?= $admin ? 'Painel do administrador' : 'Meus chamados' ?></h1>

<div class="row g-3 mb-4">
  <?php foreach (STATUS as $chave => $rotulo): ?>
    <div class="col-12 col-md-4">
      <a class="text-decoration-none" href="<?= e(url('index.php?status=' . $chave)) ?>">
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
  <p>Filtrando por <strong><?= e(STATUS[$filtro]) ?></strong>. <a href="<?= e(url('index.php')) ?>">Ver todos</a></p>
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
<?php require __DIR__ . '/../templates/rodape.php'; ?>
