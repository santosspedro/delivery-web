<?php

function carrinhoBruto() {
  $c = $_SESSION['carrinho'] ?? null;

  if (!is_array($c) || empty($c['itens']) || empty($c['restaurante_id'])) {
    return ['restaurante_id' => 0, 'itens' => []];
  }

  return $c;
}

function carrinhoAdicionar($produto) {
  $c = carrinhoBruto();
  $substituiu = false;

  if (!empty($c['itens']) && (int)$c['restaurante_id'] !== (int)$produto['restaurante_id']) {
    $c = ['restaurante_id' => 0, 'itens' => []];
    $substituiu = true;
  }

  $c['restaurante_id'] = (int)$produto['restaurante_id'];
  $id = (int)$produto['id'];
  $c['itens'][$id] = ($c['itens'][$id] ?? 0) + 1;

  $_SESSION['carrinho'] = $c;

  return $substituiu;
}

function carrinhoDefinirQuantidade($produtoId, $quantidade) {
  $c = carrinhoBruto();
  $produtoId = (int)$produtoId;

  if (!isset($c['itens'][$produtoId])) {
    return;
  }

  if ((int)$quantidade > 0) {
    $c['itens'][$produtoId] = min((int)$quantidade, 99);
  } else {
    unset($c['itens'][$produtoId]);
  }

  $_SESSION['carrinho'] = $c;
}

function carrinhoRemover($produtoId) {
  carrinhoDefinirQuantidade($produtoId, 0);
}

function carrinhoLimpar() {
  unset($_SESSION['carrinho']);
}

function carrinhoSubstituir($restauranteId, $itens) {
  $_SESSION['carrinho'] = ['restaurante_id' => (int)$restauranteId, 'itens' => $itens];
}

function carrinhoContar() {
  return array_sum(carrinhoBruto()['itens']);
}

function carrinhoDetalhado() {
  $bruto = carrinhoBruto();
  $restaurante = $bruto['restaurante_id'] ? restauranteBuscarPorId($bruto['restaurante_id']) : null;

  $itens = [];
  $subtotal = 0.0;
  $itensValidos = [];

  if ($restaurante) {
    foreach ($bruto['itens'] as $produtoId => $quantidade) {
      $produto = produtoBuscar($produtoId);

      if (!$produto || (int)$produto['restaurante_id'] !== (int)$restaurante['id']) {
        continue;
      }

      $quantidade = max(1, (int)$quantidade);
      $totalItem = (float)$produto['preco'] * $quantidade;
      $subtotal += $totalItem;
      $itensValidos[(int)$produto['id']] = $quantidade;

      $itens[] = [
        'id' => (int)$produto['id'],
        'nome' => $produto['nome'],
        'preco' => (float)$produto['preco'],
        'imagem' => $produto['imagem'],
        'quantidade' => $quantidade,
        'total' => $totalItem
      ];
    }
  }

  if ($itensValidos !== $bruto['itens']) {
    if ($itensValidos) {
      $_SESSION['carrinho']['itens'] = $itensValidos;
    } else {
      carrinhoLimpar();
    }
  }

  $taxa = ($restaurante && $itens) ? (float)$restaurante['taxa_entrega'] : 0.0;

  return [
    'restaurante' => $restaurante,
    'itens' => $itens,
    'subtotal' => $subtotal,
    'taxa' => $taxa,
    'total' => $itens ? $subtotal + $taxa : 0.0
  ];
}