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

// Busca opcional por texto (título, descrição e, para o admin, nome do autor).
// Valor inválido (lista, texto enorme) vira busca vazia.
$busca = $_GET['q'] ?? '';
if (!is_string($busca) || strlen($busca) > 100) {
    $busca = '';
}
$busca = trim($busca);

// Monta o WHERE uma vez só, para usar na contagem e na listagem.
$onde = ' WHERE 1 = 1';
$params = [];
if (!$admin) {
    $onde .= ' AND t.user_id = :u';
    $params['u'] = $usuario['id'];
}
if ($filtro !== '') {
    $onde .= ' AND t.status = :s';
    $params['s'] = $filtro;
}
if ($busca !== '') {
    // % e _ digitados pela pessoa são tratados como letras comuns, não como curinga.
    $termo = '%' . addcslashes($busca, '%_\\') . '%';
    $parte = '(t.titulo LIKE :q1 OR t.descricao LIKE :q2';
    $params['q1'] = $termo;
    $params['q2'] = $termo;
    if ($admin) {
        $parte .= ' OR u.nome LIKE :q3';
        $params['q3'] = $termo;
    }
    $onde .= ' AND ' . $parte . ')';
}

// Paginação: 10 chamados por página; página fora do limite é ajustada.
const POR_PAGINA = 10;
$base = ' FROM tickets t JOIN users u ON u.id = t.user_id' . $onde;
$cmd = $pdo->prepare('SELECT COUNT(*)' . $base);
$cmd->execute($params);
$total = (int) $cmd->fetchColumn();
$total_paginas = max(1, (int) ceil($total / POR_PAGINA));
$pagina_atual = ler_id($_GET['pagina'] ?? null) ?? 1;
$pagina_atual = min($pagina_atual, $total_paginas);

$cmd = $pdo->prepare('SELECT t.id, t.titulo, t.prioridade, t.status, t.created_at, u.nome AS autor'
    . $base . ' ORDER BY t.id DESC LIMIT ' . POR_PAGINA . ' OFFSET ' . (($pagina_atual - 1) * POR_PAGINA));
$cmd->execute($params);
$chamados = $cmd->fetchAll();
