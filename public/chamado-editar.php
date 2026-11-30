<?php
require __DIR__ . '/../src/conexao.php';
$usuario = exigir_perfil('funcionario');

$id = ler_id($_GET['id'] ?? null);
if ($id === null) {
    pagina_erro(404, 'Chamado não encontrado.');
}
$cmd = $pdo->prepare('SELECT * FROM tickets WHERE id = :id AND user_id = :u');   // RS06
$cmd->execute(['id' => $id, 'u' => $usuario['id']]);
$c = $cmd->fetch();
if (!$c) {
    pagina_erro(404, 'Chamado não encontrado.');
}
// RF04: só chamado pendente pode ser editado (a regra vale no servidor, não só no botão).
if ($c['status'] !== 'pendente') {
    pagina_erro(403, 'Só chamados pendentes podem ser editados.');
}

$erros = [];
$v = ['titulo' => $c['titulo'], 'descricao' => $c['descricao'], 'categoria' => $c['categoria'], 'prioridade' => $c['prioridade']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post_com_csrf();
    [$v, $erros] = validar_chamado($_POST);
    if ($erros === []) {
        // Só estes 4 campos são atualizados: status, resposta e user_id nunca vêm do formulário.
        // A condição status = 'pendente' repete a regra dentro do UPDATE.
        $upd = $pdo->prepare("UPDATE tickets SET titulo = :t, descricao = :d, categoria = :c, prioridade = :p
                              WHERE id = :id AND user_id = :u AND status = 'pendente'");
        $upd->execute(['t' => $v['titulo'], 'd' => $v['descricao'], 'c' => $v['categoria'],
                       'p' => $v['prioridade'], 'id' => $id, 'u' => $usuario['id']]);
        if ($upd->rowCount() === 0) {
            pagina_erro(403, 'Este chamado não pode mais ser editado.');
        }
        registrar_auditoria('chamado_editado', 'chamado #' . $id);
        avisar('Chamado atualizado.');
        redirecionar('chamado-ver.php?id=' . $id);
    }
}
$pagina = 'Editar chamado';
$rotulo_botao = 'Salvar';
require __DIR__ . '/../templates/topo.php';
?>
<div class="row"><div class="col-lg-8 mx-auto">
  <h1 class="h3 mb-3">Editar chamado #<?= e($c['id']) ?></h1>
  <?php if ($erros): ?><div class="alert alert-danger" role="alert">Corrija os campos indicados.</div><?php endif; ?>
  <?php require __DIR__ . '/../templates/form-chamado.php'; ?>
</div></div>
<?php require __DIR__ . '/../templates/rodape.php'; ?>
