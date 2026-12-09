<?php

if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
  session_start();
}

function buscarUsuarioPorEmail($email) {
  global $conexao;

  $consulta = $conexao->prepare(
    'SELECT id, nome, email, senha, tipo FROM usuarios WHERE email = :email LIMIT 1'
  );
  $consulta->execute(['email' => strtolower(trim($email))]);

  return $consulta->fetch() ?: null;
}

function buscarUsuarioPorId($id) {
  global $conexao;

  $consulta = $conexao->prepare('SELECT id, nome, email, tipo FROM usuarios WHERE id = :id LIMIT 1');
  $consulta->execute(['id' => (int)$id]);

  return $consulta->fetch() ?: null;
}

function criarUsuario($nome, $email, $senha, $tipo) {
  global $conexao;

  $consulta = $conexao->prepare(
    'INSERT INTO usuarios (nome, email, senha, tipo) VALUES (:nome, :email, :senha, :tipo)'
  );
  $consulta->execute([
    'nome' => $nome,
    'email' => strtolower(trim($email)),
    'senha' => password_hash($senha, PASSWORD_DEFAULT),
    'tipo' => $tipo === 'lojista' ? 'lojista' : 'cliente'
  ]);

  return (int)$conexao->lastInsertId();
}

function obterUsuarioLogado() {
  if (empty($_SESSION['usuario_id'])) {
    return null;
  }

  $usuario = buscarUsuarioPorId($_SESSION['usuario_id']);
  if (!$usuario) {
    unset($_SESSION['usuario_id']);
  }

  return $usuario;
}

function entrarUsuario($usuarioId) {
  session_regenerate_id(true);
  $_SESSION['usuario_id'] = (int)$usuarioId;
}

function sairUsuario() {
  $_SESSION = [];

  if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
  }

  session_destroy();
}

function destinoPosLogin($tipo) {
  return $tipo === 'lojista' ? 'gerenciar_cardapio.php' : '../index.php';
}

function exigirLogin() {
  $usuario = obterUsuarioLogado();

  if (!$usuario) {
    redirecionar('login.php');
  }

  return $usuario;
}

function exigirLojista() {
  $usuario = exigirLogin();

  if ($usuario['tipo'] !== 'lojista') {
    redirecionar('../index.php');
  }

  return $usuario;
}

function exigirCliente() {
  $usuario = exigirLogin();

  if ($usuario['tipo'] !== 'cliente') {
    redirecionar('gerenciar_cardapio.php');
  }

  return $usuario;
}
