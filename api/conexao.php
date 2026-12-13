<?php
// =====================================================================
// Conexão com o SGBD via PDO (PHP Data Objects)
// Ajuste usuário/senha conforme o seu XAMPP (padrão: root sem senha).
// =====================================================================
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_NOME = 'refeitorio_ifs';
const DB_USER = 'root';
const DB_PASS = '';

function conectar(): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4';
    try {
        return new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erro vira exceção
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // linhas como arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                  // prepared statements reais
        ]);
    } catch (PDOException $e) {
        // Nunca mostre $e->getMessage() ao usuário: pode revelar usuário/host do banco
        responder(500, ['erro' => 'Não foi possível conectar ao banco. O MySQL está ligado?']);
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
    $dados = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($dados) ? $dados : [];
}

// Valida o formato da matrícula (10 a 12 dígitos)
function matriculaValida(string $m): bool
{
    return (bool) preg_match('/^\d{10,12}$/', $m);
}