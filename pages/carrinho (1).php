<?php
require_once __DIR__ . '/../config/app.php';

$usuario = exigirCliente();

// alterar quantidade / remover item (POST, não por link)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $produtoId = (int)($_POST['produto_id'] ?? 0);

  if (($_POST['acao'] ?? '') === 'alterar') {
    carrinhoDefinirQuantidade($produtoId, (int)($_POST['qtd'] ?? 0));
  } elseif (($_POST['acao'] ?? '') === 'remover') {
    carrinhoRemover($produtoId);
  }

  redirecionar('carrinho.php');
}

$sacola = carrinhoDetalhado();
$restaurante = $sacola['restaurante'];
$urlCardapio = $restaurante ? 'cardapio.php?id_restaurante=' . (int)$restaurante['id'] : '../index.php';

$raiz = '../';
$tituloPagina = 'Sua Sacola | Delivery';
$topbar = 'SACOLA DE COMPRAS — ' . strtoupper($usuario['nome']);
$cssExtras = ['checkout.css'];
require __DIR__ . '/../includes/header.php';
?>

  <div class="checkout-layout">
    <div class="panels-container">
      <div class="panel active">
        <h2 class="panel-title">
          Sua Sacola<?php echo $restaurante ? ' — ' . e($restaurante['nome']) : ''; ?>
        </h2>

        <?php if (empty($sacola['itens'])): ?>
          <p class="empty-text">Sua sacola está vazia.</p>
          <a href="../index.php" class="btn-checkout-primary">Escolher um restaurante</a>
        <?php else: ?>
          <?php foreach ($sacola['itens'] as $item): ?>
            <div class="cart-item">
              <div class="cart-img">
                <?php if (!empty($item['imagem'])): ?>
                  <img src="<?php echo e(urlImagem($item['imagem'], $raiz)); ?>" alt="<?php echo e($item['nome']); ?>">
                <?php else: ?>
                  ITEM
                <?php endif; ?>
              </div>
              <div class="cart-info">
                <div class="cart-brand"><?php echo e($restaurante['nome']); ?></div>
                <div class="cart-name"><?php echo e($item['nome']); ?></div>
                <div class="cart-details">Unitário: <?php echo moeda($item['preco']); ?></div>
                <div class="cart-qty-price">
                  <div class="qty-selector">
                    <form method="POST" style="display: contents;">
                      <input type="hidden" name="acao" value="alterar">
                      <input type="hidden" name="produto_id" value="<?php echo $item['id']; ?>">
                      <button type="submit" name="qtd" value="<?php echo $item['quantidade'] - 1; ?>" class="qty-btn">−</button>
                    </form>
                    <div class="qty-num"><?php echo $item['quantidade']; ?></div>
                    <form method="POST" style="display: contents;">
                      <input type="hidden" name="acao" value="alterar">
                      <input type="hidden" name="produto_id" value="<?php echo $item['id']; ?>">
                      <button type="submit" name="qtd" value="<?php echo $item['quantidade'] + 1; ?>" class="qty-btn">+</button>
                    </form>
                  </div>
                  <div class="cart-price"><?php echo moeda($item['total']); ?></div>
                  <form method="POST" style="display: contents;">
                    <input type="hidden" name="acao" value="remover">
                    <input type="hidden" name="produto_id" value="<?php echo $item['id']; ?>">
                    <button type="submit" class="cart-remove" title="Remover">✕</button>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>

          <a href="checkout.php" class="btn-checkout-primary">Ir para o Checkout</a>
          <a href="<?php echo $urlCardapio; ?>" class="btn-checkout-secondary">← Continuar Comprando</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="order-summary">
      <h3 class="summary-title">Resumo do Pedido</h3>
      <div class="summary-line">
        <span>Subtotal</span>
        <span><?php echo moeda($sacola['subtotal']); ?></span>
      </div>
      <div class="summary-line">
        <span>Taxa de entrega</span>
        <span><?php echo textoTaxa($sacola['taxa']); ?></span>
      </div>
      <div class="summary-divider"></div>
      <div class="summary-line total">
        <span>Total</span>
        <span><?php echo moeda($sacola['total']); ?></span>
      </div>
    </div>
  </div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
