<?php
require __DIR__ . '/../src/conexao.php';
exigir_post_com_csrf();   // logout também é POST com token (evita logout forçado por outro site)
registrar_auditoria('logout');
encerrar_sessao();
// Começa uma sessão nova só para mostrar o aviso.
session_start();
avisar('Você saiu do sistema.', 'info');
redirecionar('login.php');
