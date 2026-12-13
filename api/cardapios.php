<?php
// GET /api/cardapios.php  -> cardápios de hoje em diante, com os alimentos (JOIN N:N)
declare(strict_types=1);
require __DIR__ . '/conexao.php';

try {
    $pdo = conectar();

    $sql = "SELECT ca.id_cardapio, ca.data_refeicao, ca.tipo,
                   ca.vagas_total, ca.vagas_disponiveis, ca.observacao,
                   al.nome AS alimento, al.categoria,
                   al.contem_gluten, al.contem_lactose
            FROM cardapio ca
            LEFT JOIN cardapio_alimento x ON x.id_cardapio = ca.id_cardapio
            LEFT JOIN alimento al         ON al.id_alimento = x.id_alimento
            WHERE ca.data_refeicao >= CURDATE()
            ORDER BY ca.data_refeicao, ca.tipo, al.categoria";

    // Agrupa as linhas do JOIN: um cardápio -> vários alimentos
    $cardapios = [];
    foreach ($pdo->query($sql) as $linha) {
        $id = $linha['id_cardapio'];
        if (!isset($cardapios[$id])) {
            $cardapios[$id] = [
                'id_cardapio'       => (int) $id,
                'data_refeicao'     => $linha['data_refeicao'],
                'tipo'              => $linha['tipo'],
                'vagas_total'       => (int) $linha['vagas_total'],
                'vagas_disponiveis' => (int) $linha['vagas_disponiveis'],
                'observacao'        => $linha['observacao'],
                'alimentos'         => [],
            ];
        }
        if ($linha['alimento'] !== null) {
            $cardapios[$id]['alimentos'][] = [
                'nome'      => $linha['alimento'],
                'categoria' => $linha['categoria'],
                'gluten'    => (bool) $linha['contem_gluten'],
                'lactose'   => (bool) $linha['contem_lactose'],
            ];
        }
    }
    responder(200, array_values($cardapios));
} catch (PDOException $e) {
    responder(500, ['erro' => 'Falha ao consultar o banco de dados.']);
}