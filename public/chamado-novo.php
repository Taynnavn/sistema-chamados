<?php
require __DIR__ . '/../src/conexao.php';
$usuario = exigir_perfil('funcionario');   // só funcionário abre chamado (RF)

$erros = [];
$v = ['titulo' => '', 'descricao' => '', 'categoria' => '', 'prioridade' => 'media'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post_com_csrf();
    [$v, $erros] = validar_chamado($_POST);
    if ($erros === []) {
        // O dono vem da SESSÃO, nunca do formulário. O status não é lido do formulário:
        // fica o padrão do banco ('pendente') (RF04).
        $cmd = $pdo->prepare('INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade)
                              VALUES (:u, :t, :d, :c, :p)');
        $cmd->execute(['u' => $usuario['id'], 't' => $v['titulo'], 'd' => $v['descricao'],
                       'c' => $v['categoria'], 'p' => $v['prioridade']]);
        registrar_auditoria('chamado_criado', 'chamado #' . $pdo->lastInsertId());
        avisar('Chamado aberto com sucesso.');
        redirecionar('index.php');
    }
}
$pagina = 'Novo chamado';
$rotulo_botao = 'Abrir chamado';
require __DIR__ . '/../templates/topo.php';
?>
<div class="row"><div class="col-lg-8 mx-auto">
  <h1 class="h3 mb-3">Novo chamado</h1>
  <?php if ($erros): ?><div class="alert alert-danger" role="alert">Corrija os campos indicados.</div><?php endif; ?>
  <?php require __DIR__ . '/../templates/form-chamado.php'; ?>
</div></div>
<?php require __DIR__ . '/../templates/rodape.php'; ?>
