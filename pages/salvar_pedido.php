<?php
require_once __DIR__ . '/../config/app.php';

$usuario = exigirCliente();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  redirecionar('checkout.php');
}

// Itens, preços, taxa e total vêm sempre do banco (sacola na sessão), nunca do formulário.
$sacola = carrinhoDetalhado();
if (empty($sacola['itens'])) {
  redirecionar('carrinho.php');
}

$endereco = [
  'alias'  => trim($_POST['addr_alias'] ?? ''),
  'cep'    => trim($_POST['addr_cep'] ?? ''),
  'rua'    => trim($_POST['addr_street'] ?? ''),
  'numero' => trim($_POST['addr_number'] ?? ''),
  'bairro' => trim($_POST['addr_bairro'] ?? ''),
  'cidade' => trim($_POST['addr_city'] ?? ''),
  'estado' => strtoupper(trim($_POST['addr_state'] ?? ''))
];

foreach (['rua', 'numero', 'bairro', 'cidade', 'estado'] as $campo) {
  if ($endereco[$campo] === '') {
    redirecionar('checkout.php?erro=' . urlencode('Preencha o endereço de entrega antes de finalizar.'));
  }
}

$pagamento = $_POST['payment_method'] ?? '';
if (!array_key_exists($pagamento, PEDIDOS_FORMAS_PAGAMENTO)) {
  redirecionar('checkout.php?erro=' . urlencode('Escolha uma forma de pagamento.'));
}

$trocoPara = $pagamento === 'cash' ? substr(trim($_POST['troco_para'] ?? ''), 0, 30) : '';

try {
  $pedidoId = pedidoCriar($usuario['id'], $sacola, $endereco, $pagamento, $trocoPara);
} catch (Exception $erro) {
  redirecionar('checkout.php?erro=' . urlencode('Não foi possível registrar o pedido. Tente novamente.'));
}

carrinhoLimpar();
redirecionar('sucesso.php?id=' . $pedidoId);
