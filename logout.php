<?php
session_start();
$_SESSION = [];
session_destroy();

// Volta para a tela de login (caminho relativo, funciona em qualquer pasta do htdocs)
header('Location: login.html');
