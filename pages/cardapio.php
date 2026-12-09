<?php
require_once __DIR__ . '/../config/app.php';

$usuario = obterUsuarioLogado();
$ehCliente = $usuario && $usuario['tipo'] === 'cliente';
$ehLojista = $usuario && $usuario['tipo'] === 'lojista';

$restauranteId = (int)($_GET['id_restaurante'] ?? $_GET['id'] ?? $_POST['restaurante_id'] ?? 0);

// Regra do lojista: visualiza apenas o próprio cardápio
if ($ehLojista) {
  $minhaLoja = restauranteDoUsuario($usuario['id']);

  if (!$minhaLoja) {
    redirecionar('cadastrar_restaurante.php');
  }

  if ($restauranteId !== (int)$minhaLoja['id']) {
    redirecionar('cardapio.php?id_restaurante=' . (int)$minhaLoja['id']);
  }

  $restaurante = $minhaLoja;
} else {
  $restaurante = $restauranteId > 0 ? restauranteBuscarPorId($restauranteId) : null;

  if (!$restaurante) {
    redirecionar('../index.php');
  }
}

$urlCardapio = 'cardapio.php?id_restaurante=' . (int)$restaurante['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'adicionar_carrinho') {
  if (!$ehCliente) {
    redirecionar('login.php');
  }

  $produto = produtoBuscar((int)($_POST['produto_id'] ?? 0));

  if ($produto && (int)$produto['restaurante_id'] === (int)$restaurante['id']) {
    $substituiu = carrinhoAdicionar($produto);
    redirecionar($urlCardapio . '&adicionado=' . ($substituiu ? '2' : '1'));
  }

  redirecionar($urlCardapio);
}

$mensagemCarrinho = '';
if (($_GET['adicionado'] ?? '') === '1') {
  $mensagemCarrinho = 'Item adicionado à sua sacola!';
} elseif (($_GET['adicionado'] ?? '') === '2') {
  $mensagemCarrinho = 'Item adicionado! A sacola anterior era de outro restaurante e foi substituída.';
}

$raiz = '../';
$produtosPorCategoria = agruparPorCategoria(produtosDoRestaurante($restaurante['id']));

$tituloPagina = $restaurante['nome'] . ' | Cardápio';
$topbar = $ehLojista ? 'VISUALIZAÇÃO DA SUA LOJA (MODO LOJISTA)' : 'CARDÁPIO — ' . strtoupper($restaurante['nome']);
require __DIR__ . '/../includes/header.php';
?>

  <main class="container">

    <?php if ($mensagemCarrinho !== ''): ?>
      <p class="msg msg-success">
        <?php echo e($mensagemCarrinho); ?>
        <a href="carrinho.php" style="text-decoration: underline; font-weight: bold; margin-left: 8px;">Ver Sacola →</a>
      </p>
    <?php endif; ?>

    <section class="store-banner">
      <?php if (!empty($restaurante['imagem'])): ?>
        <img src="<?php echo e(urlImagem($restaurante['imagem'], $raiz)); ?>" alt="<?php echo e($restaurante['nome']); ?>" class="store-logo">
      <?php endif; ?>

      <div>
        <h1><?php echo e($restaurante['nome']); ?></h1>
        <p>
          <?php echo e($restaurante['categoria']); ?> •
          Taxa de entrega: <strong><?php echo e(textoTaxa($restaurante['taxa_entrega'])); ?></strong>
        </p>
      </div>
    </section>

    <?php if (!empty($produtosPorCategoria)): ?>
      <nav class="category-tabs">
        <?php foreach (array_keys($produtosPorCategoria) as $nomeCategoria): ?>
          <a href="#cat-<?php echo md5($nomeCategoria); ?>"><?php echo e($nomeCategoria); ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <?php if (empty($produtosPorCategoria)): ?>
      <p class="empty-text">Este restaurante ainda não cadastrou itens no cardápio.</p>
    <?php else: ?>
      <?php foreach ($produtosPorCategoria as $nomeCategoria => $itensCategoria): ?>
        <section class="menu-section" id="cat-<?php echo md5($nomeCategoria); ?>">
          <h2 class="section-title"><?php echo e($nomeCategoria); ?></h2>

          <div class="product-grid">
            <?php foreach ($itensCategoria as $prod): ?>
              <div class="product-card">
                <?php if (!empty($prod['imagem'])): ?>
                  <img src="<?php echo e(urlImagem($prod['imagem'], $raiz)); ?>" alt="<?php echo e($prod['nome']); ?>">
                <?php else: ?>
                  <div class="card-no-img">Sem foto</div>
                <?php endif; ?>

                <h3><?php echo e($prod['nome']); ?></h3>

                <?php if (!empty($prod['descricao'])): ?>
                  <p class="item-desc"><?php echo e($prod['descricao']); ?></p>
                <?php endif; ?>

                <p class="price"><?php echo moeda($prod['preco']); ?></p>

                <?php if ($ehCliente): ?>
                  <form method="POST" style="margin-top: 12px;">
                    <input type="hidden" name="acao" value="adicionar_carrinho">
                    <input type="hidden" name="produto_id" value="<?php echo (int)$prod['id']; ?>">
                    <input type="hidden" name="restaurante_id" value="<?php echo (int)$restaurante['id']; ?>">
                    <button type="submit" class="btn-primary">ADICIONAR À SACOLA</button>
                  </form>
                <?php elseif (!$ehLojista): ?>
                  <a href="login.php" class="btn-primary" style="display: block; margin-top: 12px; text-align: center;">ENTRE PARA PEDIR</a>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>

  </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>