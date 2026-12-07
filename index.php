<?php
require_once 'config/vitrine.php';

$usuario = obterUsuarioLogado();

// Lojista continua indo direto para o painel (fluxo original preservado).
if ($usuario && $usuario['tipo'] === 'lojista') {
  header('Location: pages/gerenciar_cardapio.php');
  exit;
}

// Visitantes e clientes veem a vitrine pública.
$ehCliente = $usuario && $usuario['tipo'] === 'cliente';
$qtdCarrinho = $ehCliente ? contarItensCarrinho($usuario['id']) : 0;

$busca = vitrineLerParametro('q');
$categoriaSelecionada = vitrineLerParametro('categoria');

$todosRestaurantes = vitrineListarRestaurantes();
$categorias = vitrineCategorias($todosRestaurantes);
$restaurantes = vitrineFiltrar($todosRestaurantes, $busca, $categoriaSelecionada);

$filtrando = $busca !== '' || $categoriaSelecionada !== '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Restaurantes | Delivery</title>

  <link rel="stylesheet" href="css/variables.css">
  <link rel="stylesheet" href="css/stylesheet.css">
  <link rel="stylesheet" href="css/vitrine.css">
</head>
<body>

  <div class="topbar">PEÇA DOS MELHORES RESTAURANTES DA SUA REGIÃO</div>

  <header>
    <div class="logo"><a href="index.php">DELIVERY</a></div>

    <div class="header-actions">
      <?php if ($ehCliente): ?>
        <span class="user-tag">Cliente: <?php echo vitrineEscapar($usuario['nome']); ?></span>
        <a href="pages/carrinho.php" class="btn-header">Sacola (<?php echo (int)$qtdCarrinho; ?>)</a>
        <a href="pages/login.php?sair=1" class="btn-header">Sair</a>
      <?php else: ?>
        <a href="pages/login.php" class="btn-header">Entrar / Criar conta</a>
      <?php endif; ?>
    </div>
  </header>

  <main class="container">

    <section class="panel-box vitrine-hero">
      <h1>O que você quer pedir hoje?</h1>
      <p class="subtitle">Busque por um restaurante ou escolha uma categoria.</p>

      <form method="GET" action="index.php" class="vitrine-busca" role="search">
        <input
          type="search"
          name="q"
          value="<?php echo vitrineEscapar($busca); ?>"
          maxlength="<?php echo VITRINE_LIMITE_TEXTO; ?>"
          placeholder="Buscar restaurante pelo nome..."
          aria-label="Buscar restaurante pelo nome"
        >
        <?php if ($categoriaSelecionada !== ''): ?>
          <input type="hidden" name="categoria" value="<?php echo vitrineEscapar($categoriaSelecionada); ?>">
        <?php endif; ?>
        <button type="submit" class="btn-primary">BUSCAR</button>
        <?php if ($busca !== ''): ?>
          <a href="<?php echo vitrineEscapar(vitrineUrl('', $categoriaSelecionada)); ?>" class="btn-limpar">Limpar busca</a>
        <?php endif; ?>
      </form>
    </section>

    <?php if (!empty($categorias)): ?>
      <nav class="vitrine-categorias" aria-label="Categorias">
        <a
          href="<?php echo vitrineEscapar(vitrineUrl($busca, '')); ?>"
          class="vitrine-categoria <?php echo $categoriaSelecionada === '' ? 'ativa' : ''; ?>"
        >
          Todos
          <small><?php echo count($todosRestaurantes); ?></small>
        </a>

        <?php foreach ($categorias as $categoria): ?>
          <?php $ativa = vitrineMinusculo($categoria['nome']) === vitrineMinusculo($categoriaSelecionada); ?>
          <a
            href="<?php echo vitrineEscapar(vitrineUrl($busca, $categoria['nome'])); ?>"
            class="vitrine-categoria <?php echo $ativa ? 'ativa' : ''; ?>"
          >
            <?php echo vitrineEscapar($categoria['nome']); ?>
            <small><?php echo (int)$categoria['quantidade']; ?></small>
          </a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <section>
      <h2 class="section-title">Restaurantes Disponíveis</h2>

      <?php if (empty($todosRestaurantes)): ?>
        <p class="empty-text">Nenhum restaurante foi cadastrado ainda.</p>

      <?php elseif (empty($restaurantes)): ?>
        <div class="panel-box vitrine-vazio">
          <h2>Nenhum restaurante encontrado</h2>
          <p class="subtitle">Não encontramos resultados para a sua busca. Tente outro nome ou outra categoria.</p>
          <a href="index.php" class="btn-primary">VER TODOS OS RESTAURANTES</a>
        </div>

      <?php else: ?>
        <p class="vitrine-resultado" aria-live="polite">
          <?php echo count($restaurantes); ?> <?php echo count($restaurantes) === 1 ? 'restaurante encontrado' : 'restaurantes encontrados'; ?>
        </p>

        <div class="product-grid">
          <?php foreach ($restaurantes as $loja): ?>
            <?php $imagem = vitrineUrlImagem($loja['imagem'] ?? ''); ?>
            <a href="pages/cardapio.php?id=<?php echo (int)$loja['id']; ?>" class="product-card vitrine-card">
              <?php if ($imagem !== ''): ?>
                <img src="<?php echo vitrineEscapar($imagem); ?>" alt="<?php echo vitrineEscapar($loja['nome']); ?>" loading="lazy">
              <?php else: ?>
                <div class="card-no-img">Sem imagem</div>
              <?php endif; ?>

              <?php if (!empty($loja['categoria'])): ?>
                <span class="vitrine-categoria-tag"><?php echo vitrineEscapar($loja['categoria']); ?></span>
              <?php endif; ?>

              <h3><?php echo vitrineEscapar($loja['nome']); ?></h3>

              <p class="vitrine-taxa">
                Taxa de entrega: <strong><?php echo vitrineEscapar(vitrineTextoTaxa($loja['taxa_entrega'] ?? 0)); ?></strong>
              </p>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  </main>

  <footer class="site-footer">
    &copy; <?php echo date('Y'); ?> Delivery — Sistema de Delivery Web
  </footer>

</body>
</html>
