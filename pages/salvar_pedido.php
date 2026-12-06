<?php
require_once '../config/cookies.php';

$usuario = exigirCliente();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: checkout.php');
  exit;
}

$itens = json_decode($_POST['itens_json'] ?? '[]', true);
if (!is_array($itens) || empty($itens)) {
  $itens = lerCarrinhoUsuario($usuario['id']);
}

if (empty($itens)) {
  header('Location: carrinho.php');
  exit;
}

$alias = trim($_POST['addr_alias'] ?? '');
$cep = trim($_POST['addr_cep'] ?? '');
$street = trim($_POST['addr_street'] ?? '');
$number = trim($_POST['addr_number'] ?? '');
$bairro = trim($_POST['addr_bairro'] ?? '');
$city = trim($_POST['addr_city'] ?? '');
$state = strtoupper(trim($_POST['addr_state'] ?? ''));

if ($street === '' || $number === '' || $bairro === '' || $city === '' || $state === '') {
  header('Location: checkout.php?erro=' . urlencode('Preencha o endereço de entrega antes de finalizar.'));
  exit;
}

$payment = $_POST['payment_method'] ?? 'card';
$trocoPara = trim($_POST['troco_para'] ?? '');
$restauranteId = (int)($_POST['restaurante_id'] ?? ($itens[0]['restaurante_id'] ?? 0));
$restaurante = $restauranteId > 0 ? buscarRestaurantePorId($restauranteId) : null;
$taxaEntrega = $restaurante ? (float)$restaurante['taxa_entrega'] : (float)($_POST['taxa_entrega'] ?? 0);

$subtotal = 0.0;
$itensNormalizados = [];
foreach ($itens as $item) {
  $qtd = max(1, (int)($item['quantidade'] ?? 1));
  $preco = (float)($item['preco'] ?? 0);
  $subtotal += $preco * $qtd;
  $itensNormalizados[] = [
    'id' => (int)($item['id'] ?? 0),
    'nome' => $item['nome'] ?? 'Item',
    'quantidade' => $qtd,
    'preco' => $preco
  ];
}

$total = $subtotal + $taxaEntrega;

$pedidos = lerDadosCookie('delivery_pedidos');
$pedidoId = gerarProximoId($pedidos);

$pedidos[] = [
  'id' => $pedidoId,
  'usuario_id' => (int)$usuario['id'],
  'cliente_nome' => $usuario['nome'],
  'cliente_email' => $usuario['email'],
  'restaurante_id' => $restauranteId,
  'restaurante_nome' => $restaurante['nome'] ?? '',
  'endereco' => [
    'alias' => $alias,
    'cep' => $cep,
    'rua' => $street,
    'numero' => $number,
    'bairro' => $bairro,
    'cidade' => $city,
    'estado' => $state
  ],
  'forma_pagamento' => $payment,
  'troco_para' => $trocoPara,
  'itens' => $itensNormalizados,
  'subtotal' => $subtotal,
  'taxa_entrega' => $taxaEntrega,
  'total' => $total,
  'criado_em' => date('d/m/Y H:i')
];

salvarDadosCookie('delivery_pedidos', $pedidos);
limparCarrinhoUsuario($usuario['id']);

header('Location: sucesso.php?id=' . $pedidoId);
exit;
