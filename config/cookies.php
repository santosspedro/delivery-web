<?php
require_once __DIR__ . '/conexao.php';

define('TEMPO_COOKIE', time() + (86400 * 30));

function lerDadosCookie($nomeCookie) {
  if (empty($_COOKIE[$nomeCookie])) {
    return [];
  }

  $dados = json_decode($_COOKIE[$nomeCookie], true);
  return is_array($dados) ? $dados : [];
}

function salvarDadosCookie($nomeCookie, $dados) {
  $json = json_encode(array_values($dados), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  setcookie($nomeCookie, $json, TEMPO_COOKIE, '/');
  $_COOKIE[$nomeCookie] = $json;
}

function limparCookie($nomeCookie) {
  setcookie($nomeCookie, '', time() - 3600, '/');
  unset($_COOKIE[$nomeCookie]);
}

function gerarProximoId($lista) {
  $maiorId = 0;

  foreach ($lista as $item) {
    if (isset($item['id']) && (int)$item['id'] > $maiorId) {
      $maiorId = (int)$item['id'];
    }
  }

  return $maiorId + 1;
}

function buscarUsuarioPorEmail($email) {
  global $conexao;

  $emailLimpo = strtolower(trim($email));
  $consulta = $conexao->prepare(
    'SELECT id, nome, email, senha, tipo FROM usuarios WHERE email = :email LIMIT 1'
  );
  $consulta->execute(['email' => $emailLimpo]);
  $usuario = $consulta->fetch(PDO::FETCH_ASSOC);

  return $usuario ?: null;
}

function obterUsuarioLogado() {
  if (empty($_COOKIE['delivery_usuario_logado'])) {
    return null;
  }

  $sessao = json_decode($_COOKIE['delivery_usuario_logado'], true);
  if (!is_array($sessao) || empty($sessao['email'])) {
    return null;
  }

  return buscarUsuarioPorEmail($sessao['email']);
}

function definirUsuarioLogado($usuario) {
  $resumo = [
    'id' => (int)$usuario['id'],
    'nome' => $usuario['nome'],
    'email' => strtolower(trim($usuario['email'])),
    'tipo' => $usuario['tipo']
  ];

  $json = json_encode($resumo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  setcookie('delivery_usuario_logado', $json, TEMPO_COOKIE, '/');
  $_COOKIE['delivery_usuario_logado'] = $json;
}

function exigirLogin() {
  $usuario = obterUsuarioLogado();

  if (!$usuario) {
    header('Location: login.php');
    exit;
  }

  return $usuario;
}

function exigirLojista() {
  $usuario = exigirLogin();

  if ($usuario['tipo'] !== 'lojista') {
    header('Location: cardapio.php');
    exit;
  }

  return $usuario;
}

function exigirCliente() {
  $usuario = exigirLogin();

  if ($usuario['tipo'] !== 'cliente') {
    header('Location: gerenciar_cardapio.php');
    exit;
  }

  return $usuario;
}

function buscarRestaurantePorEmail($email) {
  $emailLimpo = strtolower(trim($email));
  $restaurantes = lerDadosCookie('delivery_restaurantes');

  foreach ($restaurantes as $restaurante) {
    if (isset($restaurante['lojista_email']) && strtolower($restaurante['lojista_email']) === $emailLimpo) {
      return $restaurante;
    }
  }

  return null;
}

function buscarRestaurantePorId($restauranteId) {
  $restaurantes = lerDadosCookie('delivery_restaurantes');

  foreach ($restaurantes as $restaurante) {
    if ((int)$restaurante['id'] === (int)$restauranteId) {
      return $restaurante;
    }
  }

  return null;
}

function buscarProdutoPorId($produtoId) {
  $produtos = lerDadosCookie('delivery_produtos');

  foreach ($produtos as $produto) {
    if ((int)$produto['id'] === (int)$produtoId) {
      return $produto;
    }
  }

  return null;
}

function nomeCookieCarrinho($usuarioId) {
  return 'delivery_carrinho_' . (int)$usuarioId;
}

function lerCarrinhoUsuario($usuarioId) {
  return lerDadosCookie(nomeCookieCarrinho($usuarioId));
}

function salvarCarrinhoUsuario($usuarioId, $itens) {
  salvarDadosCookie(nomeCookieCarrinho($usuarioId), $itens);
}

function limparCarrinhoUsuario($usuarioId) {
  limparCookie(nomeCookieCarrinho($usuarioId));
}

function contarItensCarrinho($usuarioId) {
  $itens = lerCarrinhoUsuario($usuarioId);
  $total = 0;

  foreach ($itens as $item) {
    $total += (int)($item['quantidade'] ?? 1);
  }

  return $total;
}

function salvarImagemUpload($arquivo, $subpasta) {
  if (!isset($arquivo) || $arquivo['error'] !== UPLOAD_ERR_OK) {
    return null;
  }

  $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
  $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));

  if (!in_array($extensao, $extensoesPermitidas)) {
    throw new InvalidArgumentException('Formato inválido. Use JPG, PNG, GIF ou WEBP.');
  }

  $diretorioDestino = __DIR__ . '/../midia/' . $subpasta;
  if (!is_dir($diretorioDestino)) {
    mkdir($diretorioDestino, 0755, true);
  }

  $nomeArquivo = uniqid($subpasta . '_') . '.' . $extensao;
  $caminhoCompleto = $diretorioDestino . '/' . $nomeArquivo;

  if (!move_uploaded_file($arquivo['tmp_name'], $caminhoCompleto)) {
    throw new RuntimeException('Falha ao salvar a imagem.');
  }

  return '../midia/' . $subpasta . '/' . $nomeArquivo;
}
