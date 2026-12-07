<?php
require_once '../config/cookies.php';

$usuario = exigirLogin();
$ehLojista = $usuario['tipo'] === 'lojista';
$mensagemCarrinho = '';

if (!$ehLojista && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'adicionar_carrinho') {
  $produtoId = (int)($_POST['produto_id'] ?? 0);
  $restauranteIdPost = (int)($_POST['restaurante_id'] ?? 0);
  $produto = buscarProdutoPorId($produtoId);

  if ($produto && (int)$produto['restaurante_id'] === $restauranteIdPost) {
    $carrinho = lerCarrinhoUsuario($usuario['id']);

    //se tiver uma sacola e adicionar produto de outro restaurante, cria uma sacola nova
    if (!empty($carrinho) && (int)($carrinho[0]['restaurante_id'] ?? 0) !== $restauranteIdPost) {
      $carrinho = [];
    }

    $encontrado = false;
    foreach ($carrinho as &$item) {
      if ((int)$item['id'] === $produtoId) {
        $item['quantidade'] = (int)$item['quantidade'] + 1;
        $encontrado = true;
        break;
      }
    }
    unset($item);

    if (!$encontrado) {
      $carrinho[] = [
        'id' => (int)$produto['id'],
        'restaurante_id' => $restauranteIdPost,
        'nome' => $produto['nome'],
        'preco' => (float)$produto['preco'],
        'imagem' => $produto['imagem'] ?? '',
        'quantidade' => 1
      ];
    }

    salvarCarrinhoUsuario($usuario['id'], $carrinho);
    header('Location: cardapio.php?id=' . $restauranteIdPost . '&adicionado=1');
    exit;
  }
}

if (isset($_GET['adicionado']) && $_GET['adicionado'] === '1') {
  $mensagemCarrinho = 'Item adicionado à sua sacola!';
}

if ($ehLojista) {
  $minhaLoja = buscarRestaurantePorEmail($usuario['email']);

  if (!$minhaLoja) {
    header('Location: cadastrar_restaurante.php');
    exit;
  }

  $idSolicitado = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  if ($idSolicitado !== (int)$minhaLoja['id']) {
    header('Location: cardapio.php?id=' . (int)$minhaLoja['id']);
    exit;
  }

  $restaurante = $minhaLoja;
} else {
  $restauranteId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  $restaurante = $restauranteId > 0 ? buscarRestaurantePorId($restauranteId) : null;
}

$qtdCarrinho = !$ehLojista ? contarItensCarrinho($usuario['id']) : 0;

$produtosPorCategoria = [];
$listaRestaurantes = [];

if (!$restaurante) {
  $listaRestaurantes = lerDadosCookie('delivery_restaurantes');
} else {
  $todosProdutos = lerDadosCookie('delivery_produtos');

  $produtos = array_values(array_filter($todosProdutos, function ($prod) use ($restaurante) {
    return (int)$prod['restaurante_id'] === (int)$restaurante['id'];
  }));

  usort($produtos, function ($a, $b) {
    $cmpCat = strcmp($a['categoria'], $b['categoria']);
    return $cmpCat !== 0 ? $cmpCat : strcmp($a['nome'], $b['nome']);
  });

  foreach ($produtos as $prod) {
    $cat = !empty($prod['categoria']) ? $prod['categoria'] : 'Outros';
    $produtosPorCategoria[$cat][] = $prod;
  }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $restaurante ? htmlspecialchars($restaurante['nome']) . ' | Cardápio' : 'Restaurantes | Delivery'; ?></title>

  <link rel="stylesheet" href="../css/variables.css">
  <link rel="stylesheet" href="../css/stylesheet.css">
</head>
<body>

  <div class="topbar">
    <?php echo $ehLojista ? 'VISUALIZAÇÃO DA SUA LOJA (MODO LOJISTA)' : 'ESCOLHA UM RESTAURANTE PARA VER O CARDÁPIO'; ?>
  </div>

  <header>
    <div class="logo">
      <a href="<?php echo $ehLojista ? 'gerenciar_cardapio.php' : 'cardapio.php'; ?>">DELIVERY</a>
    </div>

    <div class="header-actions">
      <span class="user-tag">
        <?php echo $ehLojista ? 'Lojista' : 'Cliente'; ?>: <?php echo htmlspecialchars($usuario['nome']); ?>
      </span>

      <?php if (!$ehLojista): ?>
        <a href="carrinho.php" class="btn-header">Sacola (<?php echo $qtdCarrinho; ?>)</a>
      <?php endif; ?>

      <?php if ($ehLojista): ?>
        <a href="gerenciar_cardapio.php" class="btn-header">Voltar ao Painel</a>
      <?php elseif ($restaurante): ?>
        <a href="cardapio.php" class="btn-header">Todas as Lojas</a>
      <?php endif; ?>

      <a href="login.php?sair=1" class="btn-header">Sair</a>
    </div>
  </header>

  <main class="container">

    <?php if ($mensagemCarrinho !== ''): ?>
      <p class="msg msg-success">
        <?php echo htmlspecialchars($mensagemCarrinho); ?>
        <a href="carrinho.php" style="text-decoration: underline; font-weight: bold; margin-left: 8px;">Ver Sacola →</a>
      </p>
    <?php endif; ?>

    <?php if (!$restaurante): ?>
      <!-- restaurantes disponiveis -->
      <section>
        <h1 class="section-title">Restaurantes Disponíveis</h1>

        <?php if (empty($listaRestaurantes)): ?>
          <p class="empty-text">Nenhuma loja foi criada ainda.</p>
        <?php else: ?>
          <div class="product-grid">
            <?php foreach ($listaRestaurantes as $loja): ?>
              <div class="product-card">
                <?php if (!empty($loja['imagem'])): ?>
                  <img src="<?php echo htmlspecialchars($loja['imagem']); ?>" alt="<?php echo htmlspecialchars($loja['nome']); ?>">
                <?php else: ?>
                  <div class="card-no-img">Sem imagem</div>
                <?php endif; ?>

                <h3><?php echo htmlspecialchars($loja['nome']); ?></h3>
                <p class="item-desc">
                  <?php echo htmlspecialchars($loja['categoria']); ?> •
                  Entrega: <?php echo (float)$loja['taxa_entrega'] > 0 ? 'R$ ' . number_format((float)$loja['taxa_entrega'], 2, ',', '.') : 'Grátis'; ?>
                </p>

                <div style="margin-top: auto; padding-top: 14px;">
                  <a href="cardapio.php?id=<?php echo (int)$loja['id']; ?>" class="btn-primary" style="display: block;">VER CARDÁPIO</a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

    <?php else: ?>
      <!-- cardápio do restaurante -->
      <section class="store-banner">
        <?php if (!empty($restaurante['imagem'])): ?>
          <img src="<?php echo htmlspecialchars($restaurante['imagem']); ?>" alt="<?php echo htmlspecialchars($restaurante['nome']); ?>" class="store-logo">
        <?php endif; ?>

        <div>
          <h1><?php echo htmlspecialchars($restaurante['nome']); ?></h1>
          <p>
            <?php echo htmlspecialchars($restaurante['categoria']); ?> •
            Taxa de entrega:
            <strong>
              <?php echo (float)$restaurante['taxa_entrega'] > 0 ? 'R$ ' . number_format((float)$restaurante['taxa_entrega'], 2, ',', '.') : 'Grátis'; ?>
            </strong>
          </p>
        </div>
      </section>

      <?php if (!empty($produtosPorCategoria)): ?>
        <nav class="category-tabs">
          <?php foreach (array_keys($produtosPorCategoria) as $nomeCategoria): ?>
            <a href="#cat-<?php echo md5($nomeCategoria); ?>"><?php echo htmlspecialchars($nomeCategoria); ?></a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>

      <?php if (empty($produtosPorCategoria)): ?>
        <p class="empty-text">Este restaurante ainda não cadastrou itens no cardápio.</p>
      <?php else: ?>
        <?php foreach ($produtosPorCategoria as $nomeCategoria => $itensCategoria): ?>
          <section class="menu-section" id="cat-<?php echo md5($nomeCategoria); ?>">
            <h2 class="section-title"><?php echo htmlspecialchars($nomeCategoria); ?></h2>

            <div class="product-grid">
              <?php foreach ($itensCategoria as $prod): ?>
                <div class="product-card">
                  <?php if (!empty($prod['imagem'])): ?>
                    <img src="<?php echo htmlspecialchars($prod['imagem']); ?>" alt="<?php echo htmlspecialchars($prod['nome']); ?>">
                  <?php else: ?>
                    <div class="card-no-img">Sem foto</div>
                  <?php endif; ?>

                  <h3><?php echo htmlspecialchars($prod['nome']); ?></h3>

                  <?php if (!empty($prod['descricao'])): ?>
                    <p class="item-desc"><?php echo htmlspecialchars($prod['descricao']); ?></p>
                  <?php endif; ?>

                  <p class="price">R$ <?php echo number_format((float)$prod['preco'], 2, ',', '.'); ?></p>

                  <?php if (!$ehLojista): ?>
                    <form method="POST" style="margin-top: 12px;">
                      <input type="hidden" name="acao" value="adicionar_carrinho">
                      <input type="hidden" name="produto_id" value="<?php echo (int)$prod['id']; ?>">
                      <input type="hidden" name="restaurante_id" value="<?php echo (int)$restaurante['id']; ?>">
                      <button type="submit" class="btn-primary">ADICIONAR À SACOLA</button>
                    </form>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endforeach; ?>
      <?php endif; ?>

    <?php endif; ?>

  </main>

</body>
</html>