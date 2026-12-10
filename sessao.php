<?php
// Chamado por todas as páginas protegidas: devolve o usuário logado ou 401.
require __DIR__ . '/util.php';
exigir_login();

echo json_encode(['sucesso' => true, 'usuario' => $_SESSION['usuario']], JSON_UNESCAPED_UNICODE);
