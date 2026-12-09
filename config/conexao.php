<?php

$host = 'localhost';
$porta = 3307;
$banco = 'delivery_web';
$usuario = 'root';
$senha = '';

try {
  $conexao = new PDO(
    "mysql:host=$host;port=$porta;dbname=$banco;charset=utf8mb4",
    $usuario,
    $senha
  );

  $conexao->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $erro) {
  die('Erro ao conectar ao banco: ' . $erro->getMessage());
}
