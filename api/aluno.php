<?php
// GET /api/aluno.php?matricula=2026101001 -> dados do aluno + curso + cartão (JOIN + LEFT JOIN)
declare(strict_types=1);
require __DIR__ . '/conexao.php';

$matricula = $_GET['matricula'] ?? '';
if (!matriculaValida($matricula)) {
    responder(400, ['erro' => 'Matrícula inválida.']);
}

$stmt = conectar()->prepare(
    "SELECT a.matricula, a.nome, a.turno, c.nome AS curso, ct.codigo AS cartao
     FROM aluno a
     JOIN curso c                   ON c.id_curso   = a.id_curso
     LEFT JOIN cartao_refeitorio ct ON ct.matricula = a.matricula
     WHERE a.matricula = :m"
);
$stmt->execute([':m' => $matricula]);
$aluno = $stmt->fetch();

$aluno ? responder(200, $aluno) : responder(404, ['erro' => 'Aluno não encontrado.']);