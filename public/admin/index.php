<?php
// Painel do administrador: só o perfil admin entra (os outros recebem 403).
require __DIR__ . '/../../src/conexao.php';
$usuario = exigir_perfil('admin');
$admin = true;

require __DIR__ . '/../../src/painel.php';

$pagina = 'Painel do administrador';
require __DIR__ . '/../../templates/topo.php';
require __DIR__ . '/../../templates/painel.php';
require __DIR__ . '/../../templates/rodape.php';
