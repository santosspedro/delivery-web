<?php
require_once __DIR__ . '/../config/app.php';

$usuario = exigirCliente();
$pedido = pedidoDoCliente($usuario['id'], (int)($_GET['id'] ?? 0));

if (!$pedido) {
  redirecionar('meus_pedidos.php');
}

$raiz = '../';
$tituloPagina = 'Pedido Confirmado | Delivery';
$topbar = 'PEDIDO CONFIRMADO — ' . strtoupper($usuario['nome']);
$cssExtras = ['checkout.css'];
require __DIR__ . '/../includes/header.php';
?>

  <main class="container">
    <div class="success-box">
      <h1 class="success-title">Pedido Realizado com Sucesso!</h1>
      <p class="subtitle">
        Seu pedido <strong>#<?php echo (int)$pedido['id']; ?></strong> foi registrado no sistema.
      </p>

      <div class="success-details">
        <p><strong>Restaurante:</strong> <?php echo e($pedido['restaurante_nome']); ?></p>

        <p><strong>Entrega:</strong> <?php echo e(pedidosEnderecoTexto($pedido['endereco'])); ?></p>

        <p>
          <strong>Pagamento:</strong>
          <?php echo e(PEDIDOS_FORMAS_PAGAMENTO[$pedido['forma_pagamento']] ?? $pedido['forma_pagamento']); ?>
        </p>

        <p style="margin-top: 10px;"><strong>Itens do Pedido:</strong></p>
        <ul style="margin: 6px 0 10px 18px; color: var(--text-secondary);">
          <?php foreach ($pedido['itens'] as $item): ?>
            <li>
              <?php echo (int)$item['quantidade']; ?>x <?php echo e($item['nome']); ?> —
              <?php echo moeda($item['preco'] * $item['quantidade']); ?>
            </li>
          <?php endforeach; ?>
        </ul>

        <p><strong>Total:</strong> <?php echo moeda($pedido['total']); ?></p>
      </div>

      <a href="meus_pedidos.php" class="btn-checkout-primary">Acompanhar Meu Pedido</a>
      <a href="../index.php" class="btn-checkout-secondary">Fazer Novo Pedido</a>
    </div>
  </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
