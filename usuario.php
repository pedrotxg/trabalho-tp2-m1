<?php
// CRUD de usuários do sistema
require __DIR__ . '/util.php';
exigir_login();

// GET: lista de usuários (a senha nunca é enviada)
if (metodo() === 'GET') {
    responder_lista(consultar('SELECT id, nome, login FROM usuarios ORDER BY nome'));
}

exigir_post();

$acao = campo('acao');
$id = campo('id');

if ($acao === 'excluir') {
    if (!ctype_digit($id)) {
        responder(false, 'Usuário não excluído.', ['Usuário inválido.'], 422);
    }
    if ((int) $id === (int) $_SESSION['usuario']['id']) {
        responder(false, 'Usuário não excluído.', ['Você não pode excluir o usuário que está logado.'], 422);
    }
    if (!executar('DELETE FROM usuarios WHERE id = ?', [$id])) {
        responder(false, 'Usuário não excluído.', ['Usuário não encontrado.'], 404);
    }
    responder(true, 'Usuário excluído com sucesso.');
}

// Cadastro (sem id) ou alteração (com id)
$editando = $id !== '';
$obrigatorios = $editando ? ['nome', 'login'] : ['nome', 'login', 'senha'];
$erros = campos_vazios($obrigatorios);

if (!$erros) {
    if (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', campo('login'))) {
        $erros[] = 'O login deve ter de 3 a 50 caracteres (letras, números, _ ou .).';
    }
    if (campo('senha') !== '' && strlen(campo('senha')) < 6) {
        $erros[] = 'A senha deve ter pelo menos 6 caracteres.';
    }
    if ($editando && !ctype_digit($id)) {
        $erros[] = 'Usuário inválido.';
    }
}

if ($erros) {
    responder(false, 'Corrija os campos abaixo.', $erros, 422);
}

// Login único
$existente = consultar_um('SELECT id FROM usuarios WHERE login = ? AND id <> ?', [campo('login'), $editando ? $id : 0]);
if ($existente) {
    responder(false, 'Usuário não salvo.', ['Já existe um usuário com este login.'], 422);
}

if (!$editando) {
    executar(
        'INSERT INTO usuarios (nome, login, senha) VALUES (?, ?, ?)',
        [campo('nome'), campo('login'), password_hash(campo('senha'), PASSWORD_DEFAULT)]
    );
    responder(true, 'Usuário ' . campo('nome') . ' cadastrado com sucesso.');
}

if (!consultar_um('SELECT id FROM usuarios WHERE id = ?', [$id])) {
    responder(false, 'Usuário não salvo.', ['Usuário não encontrado.'], 404);
}

if (campo('senha') !== '') {
    executar(
        'UPDATE usuarios SET nome = ?, login = ?, senha = ? WHERE id = ?',
        [campo('nome'), campo('login'), password_hash(campo('senha'), PASSWORD_DEFAULT), $id]
    );
} else {
    executar('UPDATE usuarios SET nome = ?, login = ? WHERE id = ?', [campo('nome'), campo('login'), $id]);
}

// Mantém o nome exibido no menu atualizado se o usuário editou a si mesmo
if ((int) $id === (int) $_SESSION['usuario']['id']) {
    $_SESSION['usuario']['nome'] = campo('nome');
    $_SESSION['usuario']['login'] = campo('login');
}

responder(true, 'Usuário ' . campo('nome') . ' alterado com sucesso.');
