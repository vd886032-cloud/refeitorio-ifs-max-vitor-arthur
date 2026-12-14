<?php
declare(strict_types=1);

// Origens autorizadas do GitHub Pages
$origensPermitidas = [
    'https://vd886032-cloud.github.io',
    'https://goes0107.github.io',
    'https://arthurs123.github.io'
];

$origem = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origem, $origensPermitidas, true)) {
    header("Access-Control-Allow-Origin: $origem");
    header('Vary: Origin');
}

header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Conexão com MySQL usando PDO.
// XAMPP: utiliza as constantes locais.
// EthioDeploy: utiliza a variável DATABASE_URL.



const DB_HOST = '127.0.0.1';
const DB_NOME = 'refeitorio_ifs';
const DB_USER = 'root';
const DB_PASS = '';

function conectar(): PDO
{
    $databaseUrl = getenv('DATABASE_URL');

    if ($databaseUrl !== false && $databaseUrl !== '') {
        $db = parse_url($databaseUrl);

        if (
            $db === false ||
            empty($db['host']) ||
            empty($db['path']) ||
            empty($db['user'])
        ) {
            responder(500, ['erro' => 'Configuração do banco inválida.']);
        }

        $host = $db['host'];
        $port = $db['port'] ?? 3306;
        $nome = rawurldecode(ltrim($db['path'], '/'));
        $user = rawurldecode($db['user']);
        $pass = rawurldecode($db['pass'] ?? '');

    } else {
        // Configuração local do XAMPP
        $host = DB_HOST;
        $port = 3306;
        $nome = DB_NOME;
        $user = DB_USER;
        $pass = DB_PASS;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $nome
    );

    try {
        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        responder(500, [
            'erro' => 'Não foi possível conectar ao banco de dados.'
        ]);
    }
}

// Envia uma resposta JSON e encerra o script
function responder(int $status, array $dados): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// Lê o corpo JSON de uma requisição POST
function corpoJson(): array
{
    $dados = json_decode(
        file_get_contents('php://input') ?: '',
        true
    );

    return is_array($dados) ? $dados : [];
}

// Valida o formato da matrícula (10 a 12 dígitos)
function matriculaValida(string $m): bool
{
    return (bool) preg_match('/^\d{10,12}$/', $m);
}
