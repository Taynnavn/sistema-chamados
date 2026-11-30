<?php
// Funções de apoio.

// Escapa texto antes de imprimir no HTML (RS05, evita XSS).
function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Monta o endereço de uma página a partir da pasta onde o projeto está instalado
// (funciona em http://localhost/chamados/public/ e na raiz).
function url($caminho)
{
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    if (substr($base, -6) === '/admin') {
        $base = substr($base, 0, -6);
    }
    return $base . '/' . ltrim($caminho, '/');
}

function redirecionar($destino)
{
    header('Location: ' . url($destino), true, 303);
    exit;
}

// Mensagem que aparece uma vez só na próxima página.
function avisar($texto, $tipo = 'success')
{
    $_SESSION['aviso'] = ['texto' => $texto, 'tipo' => $tipo];
}

function pegar_aviso()
{
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    return $aviso;
}

// Token CSRF (RS07): um valor secreto por sessão, conferido em todo POST.
function token_csrf()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf()
{
    return '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
}

// Toda operação que altera dados chama isto: só aceita POST com token válido.
function exigir_post_com_csrf()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        pagina_erro(405, 'Método não permitido.');
    }
    $enviado = $_POST['csrf'] ?? '';
    $esperado = $_SESSION['csrf'] ?? '';
    // Token vazio nunca vale (sessão sem token + campo vazio não pode passar).
    if (!is_string($enviado) || $esperado === '' || $enviado === '' || !hash_equals($esperado, $enviado)) {
        pagina_erro(403, 'Requisição inválida (token CSRF).');
    }
}

function pagina_erro($codigo, $mensagem)
{
    http_response_code($codigo);
    $titulo = $codigo === 404 ? 'Não encontrado' : ($codigo === 403 ? 'Acesso negado' : 'Erro');
    $pagina = $titulo;
    require __DIR__ . '/../templates/topo.php';
    echo '<div class="alert alert-danger" role="alert"><strong>' . e($titulo) . '.</strong> ' . e($mensagem) . '</div>';
    echo '<a href="' . e(url('index.php')) . '" class="btn btn-outline-secondary">Voltar ao painel</a>';
    require __DIR__ . '/../templates/rodape.php';
    exit;
}

// Lê um campo de formulário como texto. Se vier outra coisa (por exemplo uma lista,
// quando alguém envia campo[]=x), devolve vazio em vez de virar o texto "Array".
function campo($valor)
{
    return is_string($valor) ? $valor : '';
}

// Lê um ID da URL ou do formulário. Só aceita inteiro positivo; senão devolve null.
function ler_id($valor)
{
    if (!is_string($valor) && !is_int($valor)) {
        return null;
    }
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

const CATEGORIAS  = ['hardware' => 'Hardware', 'software' => 'Software', 'rede' => 'Rede', 'outros' => 'Outros'];
const PRIORIDADES = ['baixa' => 'Baixa', 'media' => 'Média', 'alta' => 'Alta'];
const STATUS      = ['pendente' => 'Pendente', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvido'];

// Valida os campos de um chamado (RS09). Devolve [valores, erros].
function validar_chamado($post)
{
    $v = [
        'titulo'     => trim(campo($post['titulo'] ?? null)),
        'descricao'  => trim(campo($post['descricao'] ?? null)),
        'categoria'  => campo($post['categoria'] ?? null),
        'prioridade' => campo($post['prioridade'] ?? null),
    ];
    $erros = [];
    if (mb_strlen($v['titulo']) < 3 || mb_strlen($v['titulo']) > 150) {
        $erros['titulo'] = 'Informe um título de 3 a 150 caracteres.';
    }
    if (mb_strlen($v['descricao']) < 10 || mb_strlen($v['descricao']) > 5000) {
        $erros['descricao'] = 'Descreva o problema com 10 a 5000 caracteres.';
    }
    if (!isset(CATEGORIAS[$v['categoria']])) {
        $erros['categoria'] = 'Escolha uma categoria válida.';
    }
    if (!isset(PRIORIDADES[$v['prioridade']])) {
        $erros['prioridade'] = 'Escolha uma prioridade válida.';
    }
    return [$v, $erros];
}

function classe_erro($erros, $campo)
{
    return isset($erros[$campo]) ? ' is-invalid' : '';
}
