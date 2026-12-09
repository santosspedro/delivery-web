<?php

$raiz = $raiz ?? '';
$usuario = $usuario ?? null;
$cssExtras = $cssExtras ?? [];
$headExtra = $headExtra ?? '';
$mostrarNav = $mostrarNav ?? true;

$pg = $raiz === '' ? 'pages/' : '';
$tipo = $usuario['tipo'] ?? null;

$lojaDoLojista = $tipo === 'lojista' ? restauranteDoUsuario($usuario['id']) : null;
$pedidosNovos = $lojaDoLojista ? pedidosContarPendentes($lojaDoLojista['id']) : 0;
$logoLink = $tipo === 'lojista' ? $pg . 'gerenciar_cardapio.php' : $raiz . 'index.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo e($tituloPagina ?? 'Delivery'); ?></title>

  <link rel="stylesheet" href="<?php echo $raiz; ?>css/variables.css">
  <link rel="stylesheet" href="<?php echo $raiz; ?>css/stylesheet.css">
  <?php foreach ($cssExtras as $arquivoCss): ?>
    <link rel="stylesheet" href="<?php echo $raiz . 'css/' . e($arquivoCss); ?>">
  <?php endforeach; ?>
  <?php echo $headExtra; ?>
</head>
<body>

  <div class="topbar"><?php echo e($topbar ?? 'SISTEMA DE DELIVERY'); ?></div>

  <header>
    <div class="logo"><a href="<?php echo $logoLink; ?>"><?php echo $tipo === 'lojista' ? 'PAINEL DO LOJISTA' : 'DELIVERY'; ?></a></div>

    <?php if ($mostrarNav): ?>
      <div class="header-actions">
        <?php if ($tipo === 'cliente'): ?>
          <span class="user-tag">Cliente: <?php echo e($usuario['nome']); ?></span>
          <a href="<?php echo $pg; ?>carrinho.php" class="btn-header">Sacola (<?php echo carrinhoContar(); ?>)</a>
          <a href="<?php echo $pg; ?>meus_pedidos.php" class="btn-header">Meus Pedidos</a>
          <a href="<?php echo $pg; ?>login.php?sair=1" class="btn-header">Sair</a>

        <?php elseif ($tipo === 'lojista'): ?>
          <span class="user-tag">Lojista: <?php echo e($usuario['nome']); ?></span>
          <?php if ($lojaDoLojista): ?>
            <a href="<?php echo $pg; ?>gerenciar_cardapio.php" class="btn-header">Cardápio</a>
            <a href="<?php echo $pg; ?>pedidos_recebidos.php" class="btn-header">
              Pedidos Recebidos<?php echo $pedidosNovos > 0 ? ' (' . $pedidosNovos . ')' : ''; ?>
            </a>
            <a href="<?php echo $pg; ?>cadastrar_restaurante.php?editar=1" class="btn-header">Editar Loja</a>
            <a href="<?php echo $pg; ?>cardapio.php?id_restaurante=<?php echo (int)$lojaDoLojista['id']; ?>" class="btn-header">Ver Minha Loja</a>
          <?php endif; ?>
          <a href="<?php echo $pg; ?>login.php?sair=1" class="btn-header">Sair</a>

        <?php else: ?>
          <a href="<?php echo $pg; ?>login.php" class="btn-header">Entrar / Criar conta</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </header>
