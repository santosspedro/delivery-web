<?php
require_once '../config/cookies.php';

$usuario = exigirCliente();
$pedidoId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pedidos = lerDadosCookie('delivery_pedidos');
$pedidoEncontrado = null;

foreach ($pedidos as $ped) {
  if ((int)$ped['id'] === $pedidoId && (int)$ped['usuario_id'] === (int)$usuario['id']) {
    $pedidoEncontrado = $ped;
    break;
  }
}

$formasLabel = [
  'card' => 'Cartão de Crédito',
  'pix' => 'Pix',
  'cash' => 'Dinheiro'
];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pedido Confirmado | Delivery</title>
  <link rel="stylesheet" href="../css/variables.css">
  <link rel="stylesheet" href="../css/stylesheet.css">
  <link rel="stylesheet" href="../css/checkout.css">
</head>
<body>

  <div class="topbar">PEDIDO CONFIRMADO — <?php echo htmlspecialchars(strtoupper($usuario['nome'])); ?></div>

  <header>
    <div class="logo"><a href="cardapio.php">DELIVERY</a></div>
    <div class="header-actions">
      <span class="user-tag">Cliente: <?php echo htmlspecialchars($usuario['nome']); ?></span>
      <a href="cardapio.php" class="btn-header">Cardápio</a>
      <a href="login.php?sair=1" class="btn-header">Sair</a>
    </div>
  </header>

  <main class="container">
    <div class="success-box">
      <h1 class="success-title">Pedido Realizado com Sucesso!</h1>
      <p class="subtitle">
        Seu pedido <strong>#<?php echo $pedidoId; ?></strong> foi registrado no sistema.
      </p>

      <?php if ($pedidoEncontrado): ?>
        <div class="success-details">
          <?php if (!empty($pedidoEncontrado['restaurante_nome'])): ?>
            <p><strong>Restaurante:</strong> <?php echo htmlspecialchars($pedidoEncontrado['restaurante_nome']); ?></p>
          <?php endif; ?>

          <p>
            <strong>Entrega:</strong>
            <?php
              $end = $pedidoEncontrado['endereco'];
              echo htmlspecialchars("{$end['rua']}, {$end['numero']} - {$end['bairro']} ({$end['cidade']}/{$end['estado']})");
            ?>
          </p>

          <p>
            <strong>Pagamento:</strong>
            <?php echo htmlspecialchars($formasLabel[$pedidoEncontrado['forma_pagamento']] ?? $pedidoEncontrado['forma_pagamento']); ?>
          </p>

          <?php if (!empty($pedidoEncontrado['itens'])): ?>
            <p style="margin-top: 10px;"><strong>Itens do Pedido:</strong></p>
            <ul style="margin: 6px 0 10px 18px; color: var(--text-secondary);">
              <?php foreach ($pedidoEncontrado['itens'] as $item): ?>
                <li>
                  <?php echo (int)$item['quantidade']; ?>x <?php echo htmlspecialchars($item['nome']); ?> —
                  R$ <?php echo number_format((float)$item['preco'] * (int)$item['quantidade'], 2, ',', '.'); ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <p>
            <strong>Total:</strong>
            R$ <?php echo number_format((float)$pedidoEncontrado['total'], 2, ',', '.'); ?>
          </p>
        </div>
      <?php endif; ?>

      <a href="cardapio.php" class="btn-checkout-primary">Fazer Novo Pedido</a>
    </div>
  </main>

</body>
</html>