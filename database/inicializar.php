<?php
// Script de inicialização: cria 1 administrador, 2 funcionários e chamados de exemplo.
// Só roda pelo terminal:  php database/inicializar.php
// Todos os dados são fictícios. As senhas são sorteadas e mostradas UMA vez no final.
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Este script só roda pelo terminal.');
}

$config = require __DIR__ . '/../src/config.php';
$pdo = new PDO(
    'mysql:host=' . $config['host'] . ';dbname=' . $config['banco'] . ';charset=utf8mb4',
    $config['usuario'], $config['senha'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    exit("O banco já tem usuários. Rode o schema.sql de novo se quiser recomeçar.\n");
}

// Senha sorteada, a menos que INIT_SENHA esteja definida (útil nos testes automáticos).
function nova_senha()
{
    $fixa = getenv('INIT_SENHA');
    return $fixa !== false && $fixa !== '' ? $fixa : bin2hex(random_bytes(5)) . 'Aa1';
}

$usuarios = [
    ['Roberto', 'roberto@empresa.test', 'admin'],
    ['Carlos',  'carlos@empresa.test',  'funcionario'],
    ['Mariana', 'mariana@empresa.test', 'funcionario'],
];
$ids = [];
$senhas = [];
$ins = $pdo->prepare('INSERT INTO users (nome, email, password_hash, perfil) VALUES (:n, :e, :h, :p)');
foreach ($usuarios as [$nome, $email, $perfil]) {
    $senha = nova_senha();
    $ins->execute(['n' => $nome, 'e' => $email, 'h' => password_hash($senha, PASSWORD_DEFAULT), 'p' => $perfil]);
    $ids[$nome] = (int) $pdo->lastInsertId();
    $senhas[$email] = $senha;
}

// Chamados de exemplo: Carlos e Mariana têm chamados distintos.
$chamados = [
    ['Carlos',  'Impressora indisponível',  'A impressora do 2º andar não imprime desde ontem.', 'hardware', 'alta',  'pendente', null],
    ['Carlos',  'Falha de conexão',         'A internet cai a cada 10 minutos na minha mesa.',    'rede',     'media', 'em_atendimento', 'Estamos verificando o roteador do setor.'],
    ['Carlos',  'Instalação de software',   'Preciso do editor de planilhas instalado.',          'software', 'baixa', 'resolvido', 'Instalado e testado.'],
    ['Mariana', 'Computador lento',         'O computador demora para abrir qualquer programa.',  'hardware', 'media', 'pendente', null],
    ['Mariana', 'Erro ao abrir o sistema',  'O sistema interno mostra tela branca ao entrar.',    'software', 'alta',  'em_atendimento', 'Reproduzimos o erro, em análise.'],
];
$c = $pdo->prepare('INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade, status, resposta)
                    VALUES (:u, :t, :d, :c, :p, :s, :r)');
foreach ($chamados as [$dono, $t, $d, $cat, $p, $s, $r]) {
    $c->execute(['u' => $ids[$dono], 't' => $t, 'd' => $d, 'c' => $cat, 'p' => $p, 's' => $s, 'r' => $r]);
}

echo "Banco inicializado. Anote as senhas (não serão mostradas de novo):\n";
foreach ($senhas as $email => $senha) {
    echo "  $email  ->  $senha\n";
}
