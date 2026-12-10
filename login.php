<?php
require __DIR__ . '/util.php';
exigir_post();

$erros = campos_vazios(['login', 'senha']);
if ($erros) {
    responder(false, 'Informe login e senha.', $erros, 422);
}

// 2.1: o login consulta a tabela de usuários cadastrados no banco
$usuario = consultar_um('SELECT id, nome, login, senha FROM usuarios WHERE login = ?', [campo('login')]);

if (!$usuario || !password_verify(campo('senha'), $usuario['senha'])) {
    responder(false, 'Login ou senha inválidos.', [], 422);
}

// 2.2: guarda o usuário logado na sessão
session_regenerate_id(true);
$_SESSION['usuario'] = [
    'id' => $usuario['id'],
    'nome' => $usuario['nome'],
    'login' => $usuario['login'],
];

echo json_encode(
    ['sucesso' => true, 'mensagem' => 'Bem-vindo, ' . $usuario['nome'] . '!', 'redirecionar' => 'index.html'],
    JSON_UNESCAPED_UNICODE
);
