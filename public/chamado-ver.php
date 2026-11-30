<?php
require __DIR__ . '/../src/conexao.php';
$usuario = exigir_perfil('funcionario');

$id = ler_id($_GET['id'] ?? null);
if ($id === null) {
    pagina_erro(404, 'Chamado não encontrado.');
}
// RS06 (IDOR): a consulta já filtra pelo dono. Chamado de outra pessoa = "não encontrado".
$cmd = $pdo->prepare('SELECT * FROM tickets WHERE id = :id AND user_id = :u');
$cmd->execute(['id' => $id, 'u' => $usuario['id']]);
$c = $cmd->fetch();
if (!$c) {
    pagina_erro(404, 'Chamado não encontrado.');
}

$pagina = 'Chamado #' . $c['id'];
require __DIR__ . '/../templates/topo.php';
?>
<div class="row"><div class="col-lg-8 mx-auto">
  <h1 class="h3 mb-3"><?= e($c['titulo']) ?></h1>
  <div class="bg-white p-3 border rounded mb-3">
    <p class="mb-1"><strong>Status:</strong> <?= e(STATUS[$c['status']]) ?></p>
    <p class="mb-1"><strong>Categoria:</strong> <?= e(CATEGORIAS[$c['categoria']]) ?> | <strong>Prioridade:</strong> <?= e(PRIORIDADES[$c['prioridade']]) ?></p>
    <p class="mb-3"><strong>Aberto em:</strong> <?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></p>
    <h2 class="h6">Descrição</h2>
    <p class="text-break" ><?= nl2br(e($c['descricao'])) ?></p>
    <h2 class="h6">Resposta do administrador</h2>
    <p class="text-break"><?= $c['resposta'] ? nl2br(e($c['resposta'])) : 'Ainda sem resposta.' ?></p>
  </div>
  <?php if ($c['status'] === 'pendente'): ?>
    <a class="btn btn-primary" href="<?= e(url('chamado-editar.php?id=' . $c['id'])) ?>">Editar</a>
    <a class="btn btn-outline-danger" href="<?= e(url('chamado-excluir.php?id=' . $c['id'])) ?>">Excluir</a>
  <?php else: ?>
    <p class="text-muted">Este chamado já está em atendimento ou resolvido: só consulta.</p>
  <?php endif; ?>
  <a class="btn btn-link" href="<?= e(url('index.php')) ?>">Voltar</a>
</div></div>
<?php require __DIR__ . '/../templates/rodape.php'; ?>
