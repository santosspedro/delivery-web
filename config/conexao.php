<?php

$host = 'localhost';
$banco = 'delivery_web';
$usuario = 'root';
$senha = '';

try {
  $conexao = new PDO(
    "mysql:host=$host;dbname=$banco;charset=utf8mb4",
    $usuario,
    $senha
  );

  $conexao->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $erro) {
  die('Erro ao conectar ao banco: ' . $erro->getMessage());
}
