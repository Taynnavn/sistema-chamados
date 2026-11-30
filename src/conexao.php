<?php
// Arquivo comum a todas as páginas: erros, cabeçalhos de segurança, sessão e banco.

// Nunca mostrar erros técnicos ao usuário (podem revelar caminhos e SQL).
ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(function ($e) {
    error_log('Erro: ' . $e->getMessage());
    http_response_code(500);
    exit('Erro interno. Tente novamente mais tarde.');
});

// Cabeçalhos de segurança. A CSP só permite CSS do próprio site e do CDN do Bootstrap
// e nenhum JavaScript: mesmo que algum XSS passasse, o script não executaria.
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://cdn.jsdelivr.net; script-src 'none'; frame-ancestors 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

// Sessão: cookie só por HTTP (JavaScript não lê), mesmo site, e ID só aceito se o servidor o criou.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

$config = require __DIR__ . '/config.php';
try {
    $pdo = new PDO(
        'mysql:host=' . $config['host'] . ';dbname=' . $config['banco'] . ';charset=utf8mb4',
        $config['usuario'],
        $config['senha'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => false,   // prepared statements de verdade
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_FOUND_ROWS   => true,    // rowCount() conta linhas encontradas
        ]
    );
} catch (PDOException $e) {
    error_log('Falha na conexão: ' . $e->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados.');
}

require __DIR__ . '/util.php';
require __DIR__ . '/auth.php';
