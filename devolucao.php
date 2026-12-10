<?php
require __DIR__ . '/util.php';
exigir_login();

// GET: lista de multas (a lista de empréstimos vem de emprestimo.php)
if (metodo() === 'GET') {
    responder_lista(consultar(
        "SELECT m.id, m.id_emprestimo, l.nome AS leitor, m.dias_atraso,
                REPLACE(FORMAT(m.valor, 2), '.', ',') AS valor, m.status
         FROM multas m
         JOIN emprestimos e ON e.id = m.id_emprestimo
         JOIN leitores l ON l.id = e.id_leitor
         ORDER BY m.id"
    ));
}

exigir_post();

$erros = campos_vazios(['codigo_emprestimo', 'data_devolucao', 'estado_livro', 'forma_pagamento_multa']);

if (!$erros) {
    if (!data_valida(campo('data_devolucao'))) {
        $erros[] = 'Data da devolução inválida.';
    }
    if (!in_array(campo('estado_livro'), ['bom', 'danificado', 'perdido'])) {
        $erros[] = 'Estado do livro inválido.';
    }
    if (!in_array(campo('forma_pagamento_multa'), ['dinheiro', 'pix', 'cartao', 'a_pagar_depois'])) {
        $erros[] = 'Forma de pagamento inválida.';
    }
}

if ($erros) {
    responder(false, 'Corrija os campos abaixo.', $erros, 422);
}

$emp = consultar_um('SELECT * FROM emprestimos WHERE id = ?', [campo('codigo_emprestimo')]);

if (!$emp) {
    responder(false, 'Devolução não registrada.', ['Empréstimo não encontrado.'], 422);
}
if ($emp['status'] !== 'ativo') {
    responder(false, 'Devolução não registrada.', ['Este empréstimo já foi devolvido.'], 422);
}

$devolucao = new DateTime(campo('data_devolucao'));
$inicio = new DateTime($emp['data']);
$prevista = new DateTime($emp['prevista']);

if ($devolucao < $inicio) {
    responder(false, 'Devolução não registrada.', ['A data de devolução é anterior à data do empréstimo.'], 422);
}

// Lógica extra: dias de atraso e multa
$dias_atraso = 0;
if ($devolucao > $prevista) {
    $dias_atraso = $prevista->diff($devolucao)->days;
}

$estado = campo('estado_livro');
$forma = campo('forma_pagamento_multa');
$valor = $dias_atraso * 0.50;
if ($estado === 'danificado') {
    $valor += 10.00;
} elseif ($estado === 'perdido') {
    $valor = 50.00;
}

// Atualiza empréstimo, multa e estoque na mesma transação
$pdo = conectar();
$pdo->beginTransaction();

executar(
    "UPDATE emprestimos SET devolucao = ?, estado_livro = ?, status = 'devolvido',
            observacoes = CONCAT_WS(' | ', NULLIF(observacoes, ''), NULLIF(?, ''))
     WHERE id = ?",
    [campo('data_devolucao'), $estado, campo('observacoes'), $emp['id']]
);

if ($valor > 0) {
    executar(
        'INSERT INTO multas (id_emprestimo, dias_atraso, valor, forma_pagamento, status) VALUES (?, ?, ?, ?, ?)',
        [$emp['id'], $dias_atraso, $valor, $forma, $forma === 'a_pagar_depois' ? 'pendente' : 'paga']
    );
}

if ($estado === 'perdido') {
    // O exemplar perdido sai do acervo
    executar('UPDATE livros SET total = total - 1 WHERE id = ?', [$emp['id_livro']]);
} else {
    executar('UPDATE livros SET disponiveis = disponiveis + 1 WHERE id = ?', [$emp['id_livro']]);
}

$pdo->commit();

$livro = consultar_um('SELECT titulo FROM livros WHERE id = ?', [$emp['id_livro']]);
$mensagem = 'Devolução de "' . $livro['titulo'] . '" registrada. Dias de atraso: ' . $dias_atraso . '.';

if ($valor > 0) {
    $mensagem .= ' Multa gerada: R$ ' . number_format($valor, 2, ',', '.')
        . ' (pagamento: ' . str_replace('_', ' ', $forma) . ').';
} else {
    $mensagem .= ' Nenhuma multa.';
}

if ($estado !== 'perdido') {
    $mensagem .= ' O exemplar voltou ao estoque.';
}

responder(true, $mensagem);
