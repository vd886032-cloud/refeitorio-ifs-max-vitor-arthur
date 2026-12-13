<?php
// GET /api/painel.php -> resumo para a gestão do refeitório (GROUP BY + agregações)
declare(strict_types=1);
require __DIR__ . '/conexao.php';

$sql = "SELECT ca.id_cardapio, ca.data_refeicao, ca.tipo, ca.vagas_total, ca.vagas_disponiveis,
               SUM(r.status = 'RESERVADA') AS reservadas,
               SUM(r.status = 'CONSUMIDA') AS consumidas,
               SUM(r.status = 'CANCELADA') AS canceladas
        FROM cardapio ca
        LEFT JOIN reserva r ON r.id_cardapio = ca.id_cardapio
        WHERE ca.data_refeicao >= CURDATE() - INTERVAL 7 DAY
        GROUP BY ca.id_cardapio, ca.data_refeicao, ca.tipo, ca.vagas_total, ca.vagas_disponiveis
        ORDER BY ca.data_refeicao, ca.tipo";

$linhas = conectar()->query($sql)->fetchAll();
foreach ($linhas as &$l) {
    foreach (['vagas_total','vagas_disponiveis','reservadas','consumidas','canceladas'] as $k) {
        $l[$k] = (int) $l[$k];
    }
}
responder(200, $linhas);