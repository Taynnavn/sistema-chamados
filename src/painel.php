<?php
// Lógica do painel, usada pelo painel do funcionário (index.php) e do administrador (admin/index.php).
// Quem inclui este arquivo precisa ter definido $pdo, $usuario e $admin antes.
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
