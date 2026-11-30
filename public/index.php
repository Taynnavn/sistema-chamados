<?php
require __DIR__ . '/../src/conexao.php';
$usuario = exigir_login();
$admin = $usuario['perfil'] === 'admin';

// O administrador tem área própria (RF02): quem é admin vai para admin/index.php.
if ($admin) {
    redirecionar('admin/index.php');
}

require __DIR__ . '/../src/painel.php';

$pagina = 'Meus chamados';
require __DIR__ . '/../templates/topo.php';
require __DIR__ . '/../templates/painel.php';
require __DIR__ . '/../templates/rodape.php';
