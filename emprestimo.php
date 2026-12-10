<?php
require __DIR__ . '/util.php';
exigir_login();

// GET: lista de empréstimos
if (metodo() === 'GET') {
    responder_lista(consultar(
        "SELECT e.id, l.nome AS leitor, b.titulo AS livro,
                DATE_FORMAT(e.data, '%d/%m/%Y') AS data,
                DATE_FORMAT(e.prevista, '%d/%m/%Y') AS prevista,
                COALESCE(DATE_FORMAT(e.devolucao, '%d/%m/%Y'), '-') AS devolucao,
                e.status
         FROM emprestimos e
         JOIN leitores l ON l.id = e.id_leitor
         JOIN livros b ON b.id = e.id_livro
         ORDER BY e.id"
    ));
}

exigir_post();

$erros = campos_vazios(['cpf_leitor', 'isbn_livro', 'data_emprestimo', 'prazo_dias']);

if (!$erros) {
    if (!data_valida(campo('data_emprestimo'))) {
        $erros[] = 'Data do empréstimo inválida.';
    }
    $prazo = campo('prazo_dias');
    if (!ctype_digit($prazo) || (int) $prazo < 1 || (int) $prazo > 14) {
        $erros[] = 'O prazo deve ser um número de 1 a 14 dias.';
    }
}

if ($erros) {
    responder(false, 'Corrija os campos abaixo.', $erros, 422);
}

$leitor = consultar_um('SELECT * FROM leitores WHERE cpf = ?', [so_digitos(campo('cpf_leitor'))]);
$livro = consultar_um('SELECT * FROM livros WHERE isbn = ?', [so_digitos(campo('isbn_livro'))]);

if (!$leitor) {
    responder(false, 'Empréstimo não registrado.', ['Leitor não encontrado.'], 422);
}
if (!$livro) {
    responder(false, 'Empréstimo não registrado.', ['Livro não encontrado.'], 422);
}

// Lógica extra 1: Limite de 3 empréstimos ativos por leitor
$ativos = consultar_um(
    "SELECT COUNT(*) AS qtd FROM emprestimos WHERE id_leitor = ? AND status = 'ativo'",
    [$leitor['id']]
)['qtd'];
if ($ativos >= 3) {
    responder(false, 'Empréstimo não registrado.', ['O leitor já possui 3 empréstimos ativos.'], 422);
}

// Lógica extra 2: Livro precisa ter exemplar disponível
if ($livro['disponiveis'] < 1) {
    responder(false, 'Empréstimo não registrado.', ['Não há exemplares disponíveis. Faça uma reserva.'], 422);
}

// Lógica extra 3: Leitor com multa pendente não pode pegar livros
$multa = consultar_um(
    "SELECT m.id FROM multas m
     JOIN emprestimos e ON e.id = m.id_emprestimo
     WHERE e.id_leitor = ? AND m.status = 'pendente'",
    [$leitor['id']]
);
if ($multa) {
    responder(false, 'Empréstimo não registrado.', ['O leitor possui multa pendente.'], 422);
}

// Lógica extra 4: Data prevista de devolução
$prevista = new DateTime(campo('data_emprestimo'));
$prevista->modify('+' . (int) campo('prazo_dias') . ' days');

// Grava o empréstimo e baixa um exemplar do estoque na mesma transação
$pdo = conectar();
$pdo->beginTransaction();
executar(
    "INSERT INTO emprestimos (id_leitor, id_livro, data, prevista, status, observacoes)
     VALUES (?, ?, ?, ?, 'ativo', ?)",
    [$leitor['id'], $livro['id'], campo('data_emprestimo'), $prevista->format('Y-m-d'), campo('observacoes')]
);
executar('UPDATE livros SET disponiveis = disponiveis - 1 WHERE id = ?', [$livro['id']]);
$pdo->commit();

responder(true, 'Empréstimo de "' . $livro['titulo'] . '" para ' . $leitor['nome']
    . ' registrado. Devolução prevista em ' . $prevista->format('d/m/Y') . '.');
