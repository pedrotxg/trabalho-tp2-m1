<?php
require __DIR__ . '/util.php';
exigir_login();

// GET: lista de reservas
if (metodo() === 'GET') {
    responder_lista(consultar(
        "SELECT r.id, l.nome AS leitor, b.titulo AS livro,
                DATE_FORMAT(r.data, '%d/%m/%Y') AS data, r.status
         FROM reservas r
         JOIN leitores l ON l.id = r.id_leitor
         JOIN livros b ON b.id = r.id_livro
         ORDER BY r.id"
    ));
}

exigir_post();

$erros = campos_vazios(['cpf_leitor', 'isbn_livro', 'data_reserva', 'prioridade']);

if (!$erros) {
    if (!data_valida(campo('data_reserva'))) {
        $erros[] = 'Data da reserva inválida.';
    }
    if (!in_array(campo('prioridade'), ['normal', 'alta'])) {
        $erros[] = 'Prioridade inválida.';
    }
}

if ($erros) {
    responder(false, 'Corrija os campos abaixo.', $erros, 422);
}

$leitor = consultar_um('SELECT * FROM leitores WHERE cpf = ?', [so_digitos(campo('cpf_leitor'))]);
$livro = consultar_um('SELECT * FROM livros WHERE isbn = ?', [so_digitos(campo('isbn_livro'))]);

if (!$leitor) {
    responder(false, 'Reserva não registrada.', ['Leitor não encontrado.'], 422);
}
if (!$livro) {
    responder(false, 'Reserva não registrada.', ['Livro não encontrado.'], 422);
}

// Lógica extra 1: Só reserva livro sem exemplares disponíveis
if ($livro['disponiveis'] > 0) {
    responder(false, 'Reserva não registrada.', ['O livro está disponível. Faça um empréstimo.'], 422);
}

// Lógica extra 2: Sem reserva duplicada
$duplicada = consultar_um(
    "SELECT id FROM reservas WHERE id_livro = ? AND id_leitor = ? AND status = 'ativa'",
    [$livro['id'], $leitor['id']]
);
if ($duplicada) {
    responder(false, 'Reserva não registrada.', ['O leitor já tem uma reserva ativa para este livro.'], 422);
}

// Lógica extra 3: Posição na fila
$fila = consultar_um(
    "SELECT COUNT(*) AS qtd FROM reservas WHERE id_livro = ? AND status = 'ativa'",
    [$livro['id']]
)['qtd'];

executar(
    "INSERT INTO reservas (id_leitor, id_livro, data, prioridade, status, observacoes)
     VALUES (?, ?, ?, ?, 'ativa', ?)",
    [$leitor['id'], $livro['id'], campo('data_reserva'), campo('prioridade'), campo('observacoes')]
);

responder(true, 'Reserva de "' . $livro['titulo'] . '" registrada. Posição na fila: ' . ($fila + 1) . '.');
