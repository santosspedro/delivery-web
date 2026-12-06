<?php
require_once '../config/cookies.php';

$usuario = exigirCliente();
$carrinho = lerCarrinhoUsuario($usuario['id']);

if (isset($_GET['acao'])) {
  $idx = isset($_GET['idx']) ? (int)$_GET['idx'] : -1;

  if ($_GET['acao'] === 'remover' && isset($carrinho[$idx])) {
    array_splice($carrinho, $idx, 1);
    salvarCarrinhoUsuario($usuario['id'], $carrinho);
  } elseif ($_GET['acao'] === 'alterar' && isset($carrinho[$idx])) {
    $qtd = (int)($_GET['qtd'] ?? 1);
    if ($qtd > 0) {
      $carrinho[$idx]['quantidade'] = $qtd;
    } else {
      array_splice($carrinho, $idx, 1);
    }
    salvarCarrinhoUsuario($usuario['id'], $carrinho);
  }

  header('Location: carrinho.php');
  exit;
}

$restaurante = null;
if (!empty($carrinho) && !empty($carrinho[0]['restaurante_id'])) {
  $restaurante = buscarRestaurantePorId((int)$carrinho[0]['restaurante_id']);
}

$subtotal = 0;
foreach ($carrinho as $item) {
  $subtotal += (float)$item['preco'] * (int)$item['quantidade'];
}

$taxaEntrega = $restaurante ? (float)$restaurante['taxa_entrega'] : 0.0;
$total = $subtotal > 0 ? $subtotal + $taxaEntrega : 0.0;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sua Sacola | Delivery</title>
  <link rel="stylesheet" href="../css/variables.css">
  <link rel="stylesheet" href="../css/stylesheet.css">
  <link rel="stylesheet" href="../css/checkout.css">
</head>
<body>

  <div class="topbar">SACOLA DE COMPRAS — <?php echo htmlspecialchars(strtoupper($usuario['nome'])); ?></div>

  <header>
    <div class="logo"><a href="cardapio.php">DELIVERY</a></div>
    <div class="header-actions">
      <span class="user-tag">Cliente: <?php echo htmlspecialchars($usuario['nome']); ?></span>
      <a href="cardapio.php<?php echo $restaurante ? '?id=' . (int)$restaurante['id'] : ''; ?>" class="btn-header">Cardápio</a>
      <a href="login.php?sair=1" class="btn-header">Sair</a>
    </div>
  </header>

  <div class="checkout-layout">
    <div class="panels-container">
      <div class="panel active">
        <h2 class="panel-title">
          Sua Sacola<?php echo $restaurante ? ' — ' . htmlspecialchars($restaurante['nome']) : ''; ?>
        </h2>

        <?php if (empty($carrinho)): ?>
          <p class="empty-text">Sua sacola está vazia.</p>
          <a href="cardapio.php" class="btn-checkout-primary">Voltar ao Cardápio</a>
        <?php else: ?>
          <?php foreach ($carrinho as $idx => $item):
            $itemTotal = (float)$item['preco'] * (int)$item['quantidade'];
          ?>
            <div class="cart-item">
              <div class="cart-img">
                <?php if (!empty($item['imagem'])): ?>
                  <img src="<?php echo htmlspecialchars($item['imagem']); ?>" alt="<?php echo htmlspecialchars($item['nome']); ?>">
                <?php else: ?>
                  ITEM
                <?php endif; ?>
              </div>
              <div class="cart-info">
                <div class="cart-brand"><?php echo htmlspecialchars($restaurante['nome'] ?? 'Produto'); ?></div>
                <div class="cart-name"><?php echo htmlspecialchars($item['nome']); ?></div>
                <div class="cart-details">Unitário: R$ <?php echo number_format((float)$item['preco'], 2, ',', '.'); ?></div>
                <div class="cart-qty-price">
                  <div class="qty-selector">
                    <a href="carrinho.php?acao=alterar&idx=<?php echo $idx; ?>&qtd=<?php echo (int)$item['quantidade'] - 1; ?>" class="qty-btn">−</a>
                    <div class="qty-num"><?php echo (int)$item['quantidade']; ?></div>
                    <a href="carrinho.php?acao=alterar&idx=<?php echo $idx; ?>&qtd=<?php echo (int)$item['quantidade'] + 1; ?>" class="qty-btn">+</a>
                  </div>
                  <div class="cart-price">R$ <?php echo number_format($itemTotal, 2, ',', '.'); ?></div>
                  <a href="carrinho.php?acao=remover&idx=<?php echo $idx; ?>" class="cart-remove" title="Remover">✕</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>

          <a href="checkout.php" class="btn-checkout-primary">Ir para o Checkout</a>
          <a href="cardapio.php<?php echo $restaurante ? '?id=' . (int)$restaurante['id'] : ''; ?>" class="btn-checkout-secondary">← Continuar Comprando</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="order-summary">
      <h3 class="summary-title">Resumo do Pedido</h3>
      <div class="summary-line">
        <span>Subtotal</span>
        <span>R$ <?php echo number_format($subtotal, 2, ',', '.'); ?></span>
      </div>
      <div class="summary-line">
        <span>Taxa de entrega</span>
        <span><?php echo $taxaEntrega > 0 ? 'R$ ' . number_format($taxaEntrega, 2, ',', '.') : 'Grátis'; ?></span>
      </div>
      <div class="summary-divider"></div>
      <div class="summary-line total">
        <span>Total</span>
        <span>R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
      </div>
    </div>
  </div>

</body>
</html>
