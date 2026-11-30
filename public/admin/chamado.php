<?php
// Área do administrador: ver qualquer chamado, mudar status e responder (RF).
require __DIR__ . '/../../src/conexao.php';
$usuario = exigir_perfil('admin');

$id = ler_id($_GET['id'] ?? null);
if ($id === null) {
    pagina_erro(404, 'Chamado não encontrado.');
}
$cmd = $pdo->prepare('SELECT t.*, u.nome AS autor, u.email AS autor_email
                      FROM tickets t JOIN users u ON u.id = t.user_id WHERE t.id = :id');
$cmd->execute(['id' => $id]);
$c = $cmd->fetch();
if (!$c) {
    pagina_erro(404, 'Chamado não encontrado.');
}

// Fluxo permitido (RF04): pendente -> em atendimento -> resolvido. Não pula e não volta.
$proximo = ['pendente' => 'em_atendimento', 'em_atendimento' => 'resolvido', 'resolvido' => null];
$permitidos = [$c['status']];
if ($proximo[$c['status']] !== null) {
    $permitidos[] = $proximo[$c['status']];
}

$erro = '';
$resposta = (string) ($c['resposta'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post_com_csrf();
    $novo = campo($_POST['status'] ?? null);
    $resposta = trim(campo($_POST['resposta'] ?? null));
    if (!in_array($novo, $permitidos, true)) {
        $erro = 'Mudança de status não permitida. O fluxo é pendente, em atendimento, resolvido.';
    } elseif (mb_strlen($resposta) > 5000) {
        $erro = 'A resposta pode ter no máximo 5000 caracteres.';
    } else {
        $upd = $pdo->prepare('UPDATE tickets SET status = :s, resposta = :r WHERE id = :id AND status = :atual');
        $upd->execute(['s' => $novo, 'r' => $resposta === '' ? null : $resposta, 'id' => $id, 'atual' => $c['status']]);
        if ($upd->rowCount() === 0) {
            pagina_erro(409, 'O chamado mudou enquanto você editava. Abra de novo.');
        }
        registrar_auditoria('status_alterado', 'chamado #' . $id . ': ' . $c['status'] . ' -> ' . $novo);
        avisar('Chamado atualizado.');
        redirecionar('admin/chamado.php?id=' . $id);
    }
}
$pagina = 'Chamado #' . $c['id'];
require __DIR__ . '/../../templates/topo.php';
?>
<div class="row"><div class="col-lg-8 mx-auto">
  <h1 class="h3 mb-3"><?= e($c['titulo']) ?></h1>
  <div class="bg-white p-3 border rounded mb-3">
    <p class="mb-1"><strong>Autor:</strong> <?= e($c['autor']) ?> (<?= e($c['autor_email']) ?>)</p>
    <p class="mb-1"><strong>Categoria:</strong> <?= e(CATEGORIAS[$c['categoria']]) ?> | <strong>Prioridade:</strong> <?= e(PRIORIDADES[$c['prioridade']]) ?></p>
    <p class="mb-3"><strong>Aberto em:</strong> <?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></p>
    <h2 class="h6">Descrição</h2>
    <p class="text-break"><?= nl2br(e($c['descricao'])) ?></p>
  </div>

  <?php if ($erro !== ''): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" class="bg-white p-3 border rounded mb-3">
    <?= campo_csrf() ?>
    <div class="mb-3">
      <label for="status" class="form-label">Status</label>
      <select class="form-select" id="status" name="status">
        <?php foreach ($permitidos as $s): ?>
          <option value="<?= e($s) ?>" <?= $s === $c['status'] ? 'selected' : '' ?>><?= e(STATUS[$s]) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label for="resposta" class="form-label">Resposta</label>
      <textarea class="form-control" id="resposta" name="resposta" rows="4" maxlength="5000"><?= e($resposta) ?></textarea>
    </div>
    <button class="btn btn-primary">Salvar</button>
    <a class="btn btn-outline-danger" href="<?= e(url('admin/excluir.php?id=' . $c['id'])) ?>">Excluir chamado</a>
    <a class="btn btn-link" href="<?= e(url('admin/index.php')) ?>">Voltar</a>
  </form>
</div></div>
<?php require __DIR__ . '/../../templates/rodape.php'; ?>
