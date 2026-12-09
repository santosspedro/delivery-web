<?php

$host = '127.0.0.1';
$portas = [3306, 3307];
$banco = 'delivery_web';
$usuarioBanco = 'root';
$senhaBanco = '';

$conexao = null;
$ultimoErro = null;

foreach ($portas as $porta) {
  try {
    $conexao = new PDO(
      "mysql:host=$host;port=$porta;dbname=$banco;charset=utf8mb4",
      $usuarioBanco,
      $senhaBanco,
      [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
      ]
    );
    break;
  } catch (PDOException $erro) {
    $ultimoErro = $erro;
  }
}

if (!$conexao) {
  die('Erro ao conectar ao banco (portas testadas: ' . implode(', ', $portas) . '). '
    . 'O MySQL do XAMPP está ligado e o database.sql foi importado? Detalhe: '
    . htmlspecialchars($ultimoErro->getMessage()));
}