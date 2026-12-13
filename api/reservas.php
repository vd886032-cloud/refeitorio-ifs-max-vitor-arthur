<?php
// =====================================================================
// GET  /api/reservas.php?matricula=2026101001   -> reservas do aluno
// POST /api/reservas.php  {"acao":"reservar","matricula":"...","id_cardapio":3}
//                         {"acao":"cancelar","matricula":"...","id_cardapio":3}
//                         {"acao":"consumir","matricula":"...","id_cardapio":3}
// =====================================================================
declare(strict_types=1);
require __DIR__ . '/conexao.php';

$pdo = conectar();

// ---------------------------------------------------------------- GET
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $matricula = $_GET['matricula'] ?? '';
    if (!matriculaValida($matricula)) {
        responder(400, ['erro' => 'Matrícula inválida.']);
    }
    // Prepared statement: o valor vai separado do SQL (evita SQL Injection)
    $stmt = $pdo->prepare(
        "SELECT r.id_reserva, r.status, r.criada_em,
                ca.id_cardapio, ca.data_refeicao, ca.tipo
         FROM reserva r
         JOIN cardapio ca ON ca.id_cardapio = r.id_cardapio
         WHERE r.matricula = :m
         ORDER BY ca.data_refeicao DESC, ca.tipo"
    );
    $stmt->execute([':m' => $matricula]);
    responder(200, $stmt->fetchAll());
}

// --------------------------------------------------------------- POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['erro' => 'Método não permitido.']);
}

$dados      = corpoJson();
$acao       = $dados['acao'] ?? '';
$matricula  = (string) ($dados['matricula'] ?? '');
$idCardapio = (int) ($dados['id_cardapio'] ?? 0);

if (!matriculaValida($matricula) || $idCardapio <= 0) {
    responder(400, ['erro' => 'Dados incompletos ou inválidos.']);
}

try {
    // ===================== TRANSAÇÃO (ACID) =====================
    $pdo->beginTransaction();

    if ($acao === 'reservar') {
        // 1) Ocupa uma vaga SOMENTE se ainda houver vaga
        $stmt = $pdo->prepare(
            "UPDATE cardapio SET vagas_disponiveis = vagas_disponiveis - 1
             WHERE id_cardapio = :c AND vagas_disponiveis > 0
               AND data_refeicao >= CURDATE()"
        );
        $stmt->execute([':c' => $idCardapio]);
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            responder(409, ['erro' => 'Refeição esgotada ou indisponível.']);
        }

        // 2) Reativa uma reserva cancelada ou cria uma nova
        $stmt = $pdo->prepare(
            "INSERT INTO reserva (matricula, id_cardapio) VALUES (:m, :c)
             ON DUPLICATE KEY UPDATE
               status = IF(status = 'CANCELADA', 'RESERVADA', status)"
        );
        $stmt->execute([':m' => $matricula, ':c' => $idCardapio]);

        // rowCount: 1 = inseriu, 2 = reativou, 0 = já estava reservada
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack(); // devolve a vaga ocupada no passo 1
            responder(409, ['erro' => 'Você já reservou esta refeição.']);
        }
        $pdo->commit();
        responder(201, ['mensagem' => 'Reserva confirmada!']);
    }

    if ($acao === 'cancelar' || $acao === 'consumir') {
        $novo = $acao === 'cancelar' ? 'CANCELADA' : 'CONSUMIDA';
        $stmt = $pdo->prepare(
            "UPDATE reserva SET status = :s
             WHERE matricula = :m AND id_cardapio = :c AND status = 'RESERVADA'"
        );
        $stmt->execute([':s' => $novo, ':m' => $matricula, ':c' => $idCardapio]);
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            responder(404, ['erro' => 'Reserva ativa não encontrada.']);
        }
        if ($acao === 'cancelar') { // devolve a vaga
            $pdo->prepare("UPDATE cardapio SET vagas_disponiveis = vagas_disponiveis + 1
                           WHERE id_cardapio = :c")->execute([':c' => $idCardapio]);
        }
        $pdo->commit();
        responder(200, ['mensagem' => $acao === 'cancelar' ? 'Reserva cancelada.' : 'Refeição registrada.']);
    }

    $pdo->rollBack();
    responder(400, ['erro' => 'Ação desconhecida.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack(); // qualquer erro desfaz TUDO (atomicidade)
    }
    // 23000 = violação de integridade (ex.: matrícula inexistente -> FK)
    $codigo = $e->getCode() === '23000' ? 422 : 500;
    responder($codigo, ['erro' => $codigo === 422
        ? 'Matrícula não cadastrada no sistema.'
        : 'Erro interno no banco de dados.']);
}