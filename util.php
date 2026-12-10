<?php
require_once __DIR__ . '/conexao.php';

header('Content-Type: application/json; charset=utf-8');
session_start();

// Qualquer erro de banco vira uma resposta JSON em vez de uma página de erro.
set_exception_handler(function ($e) {
    responder(false, 'Erro no servidor: ' . $e->getMessage(), [], 500);
});

function metodo() {
    return $_SERVER['REQUEST_METHOD'];
}

function exigir_post() {
    if (metodo() !== 'POST') {
        responder(false, 'Método não permitido.', [], 405);
    }
}

// Bloqueia o acesso de quem não fez login (o JS redireciona para login.html ao receber 401).
function exigir_login() {
    if (empty($_SESSION['usuario'])) {
        responder(false, 'Faça login para continuar.', [], 401);
    }
}

function responder($sucesso, $mensagem, $erros = [], $http = 200) {
    http_response_code($http);
    echo json_encode(
        ['sucesso' => $sucesso, 'mensagem' => $mensagem, 'erros' => $erros],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

function responder_lista($linhas) {
    echo json_encode(['sucesso' => true, 'dados' => $linhas], JSON_UNESCAPED_UNICODE);
    exit;
}

function campo($nome) {
    return trim($_POST[$nome] ?? '');
}

function campos_vazios($nomes) {
    $erros = [];
    foreach ($nomes as $n) {
        if (campo($n) === '') {
            $erros[] = "O campo $n é obrigatório.";
        }
    }
    return $erros;
}

function so_digitos($s) {
    return preg_replace('/\D/', '', $s);
}

function data_valida($s) {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

// Executa um SELECT e devolve todas as linhas.
function consultar($sql, $params = []) {
    $stmt = conectar()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Executa um SELECT e devolve só a primeira linha (ou null).
function consultar_um($sql, $params = []) {
    $linhas = consultar($sql, $params);
    return $linhas[0] ?? null;
}

// Executa INSERT/UPDATE/DELETE.
function executar($sql, $params = []) {
    $stmt = conectar()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}
