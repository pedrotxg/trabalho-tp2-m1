<?php
// Configuração do banco (padrão do XAMPP). Ajuste se o MySQL usar outra senha.
const DB_HOST = 'localhost';
const DB_NOME = 'biblioteca_tp2';
const DB_USUARIO = 'root';
const DB_SENHA = '';

function conectar() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4',
            DB_USUARIO,
            DB_SENHA,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }
    return $pdo;
}
