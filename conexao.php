<?php

$host = "sql102.infinityfree.com";
$banco = "if0_43634962_novacine";
$usuario = "if0_43634962";
$senha = "COLOQUE_SUA_SENHA_MYSQL";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $erro) {

    error_log("Erro de conexão NovaCine: " . $erro->getMessage());

    http_response_code(500);

    exit("Não foi possível conectar ao banco de dados. Tente novamente mais tarde.");

}