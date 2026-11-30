<?php
require __DIR__ . '/../src/conexao.php';
$usuario = exigir_perfil('funcionario');

$id = ler_id($_GET['id'] ?? $_POST['id'] ?? null);
if ($id === null) {
    pagina_erro(404, 'Chamado não encontrado.');
}
$cmd = $pdo->prepare('SELECT id, titulo, status FROM tickets WHERE id = :id AND user_id = :u');   // RS06
$cmd->execute(['id' => $id, 'u' => $usuario['id']]);
$c = $cmd->fetch();
if (!$c) {
    pagina_erro(404, 'Chamado não encontrado.');
}
if ($c['status'] !== 'pendente') {
    pagina_erro(403, 'Só chamados pendentes podem ser excluídos.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post_com_csrf();
    $del = $pdo->prepare("DELETE FROM tickets WHERE id = :id AND user_id = :u AND status = 'pendente'");
    $del->execute(['id' => $id, 'u' => $usuario['id']]);
    if ($del->rowCount() === 0) {
        pagina_erro(403, 'Este chamado não pode mais ser excluído.');
    }
    registrar_auditoria('chamado_excluido', 'chamado #' . $id);
    avisar('Chamado excluído.');
    redirecionar('index.php');
}
$pagina = 'Excluir chamado';
require __DIR__ . '/../templates/topo.php';
?>
<div class="row"><div class="col-lg-8 mx-auto">
  <h1 class="h3 mb-3">Excluir chamado</h1>
  <div class="bg-white p-3 border rounded">
    <p>Você vai excluir <strong><?= e($c['titulo']) ?></strong>. Essa ação não pode ser desfeita.</p>
    <form method="post">
      <?= campo_csrf() ?>
      <input type="hidden" name="id" value="<?= e($c['id']) ?>">
      <button class="btn btn-danger">Excluir</button>
      <a class="btn btn-link" href="<?= e(url('chamado-ver.php?id=' . $c['id'])) ?>">Cancelar</a>
    </form>
  </div>
</div></div>
<?php require __DIR__ . '/../templates/rodape.php'; ?>
