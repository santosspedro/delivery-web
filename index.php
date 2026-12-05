<?php
require_once 'config/cookies.php';

$usuario = obterUsuarioLogado();

if (!$usuario) {
  header('Location: pages/login.php');
  exit;
}

if ($usuario['tipo'] === 'lojista') {
  header('Location: pages/gerenciar_cardapio.php');
  exit;
}

header('Location: pages/cardapio.php');
exit;