<?php
require_once __DIR__ . '/config/app.php';

$usuario = obterUsuarioLogado();

// lojista continua indo direto para o painel.
if ($usuario && $usuario['tipo'] === 'lojista') {
  redirecionar('pages/gerenciar_cardapio.php');
}

// visitantes e clientes veem a vitrine pública.
$busca = vitrineLerParametro('q');
$categoriaSelecionada = vitrineLerParametro('categoria');

$todosRestaurantes = restaurantesListar();
$categorias = vitrineCategorias($todosRestaurantes);
$restaurantes = vitrineFiltrar($todosRestaurantes, $busca, $categoriaSelecionada);

$raiz = '';
$tituloPagina = 'Restaurantes | Delivery';
$topbar = 'PEÇA DOS MELHORES RESTAURANTES DA SUA REGIÃO';
$cssExtras = ['vitrine.css'];
require __DIR__ . '/includes/header.php';
?>

  <main class="container">

    <section class="panel-box vitrine-hero">
      <h1>O que você quer pedir hoje?</h1>
      <p class="subtitle">Busque por um restaurante ou escolha uma categoria.</p>

      <form method="GET" action="index.php" class="vitrine-busca" role="search">
        <input
          type="search"
          name="q"
          value="<?php echo e($busca); ?>"
          maxlength="<?php echo VITRINE_LIMITE_TEXTO; ?>"
          placeholder="Buscar restaurante pelo nome..."
          aria-label="Buscar restaurante pelo nome"
        >
        <?php if ($categoriaSelecionada !== ''): ?>
          <input type="hidden" name="categoria" value="<?php echo e($categoriaSelecionada); ?>">
        <?php endif; ?>
        <button type="submit" class="btn-primary">BUSCAR</button>
        <?php if ($busca !== ''): ?>
          <a href="<?php echo e(vitrineUrl('', $categoriaSelecionada)); ?>" class="btn-limpar">Limpar busca</a>
        <?php endif; ?>
      </form>
    </section>

    <?php if (!empty($categorias)): ?>
      <nav class="vitrine-categorias" aria-label="Categorias">
        <a
          href="<?php echo e(vitrineUrl($busca, '')); ?>"
          class="vitrine-categoria <?php echo $categoriaSelecionada === '' ? 'ativa' : ''; ?>"
        >
          Todos
          <small><?php echo count($todosRestaurantes); ?></small>
        </a>

        <?php foreach ($categorias as $categoria): ?>
          <?php $ativa = vitrineMinusculo($categoria['nome']) === vitrineMinusculo($categoriaSelecionada); ?>
          <a
            href="<?php echo e(vitrineUrl($busca, $categoria['nome'])); ?>"
            class="vitrine-categoria <?php echo $ativa ? 'ativa' : ''; ?>"
          >
            <?php echo e($categoria['nome']); ?>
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
            <?php $imagem = urlImagem($loja['imagem'], $raiz); ?>
            <a href="pages/cardapio.php?id_restaurante=<?php echo (int)$loja['id']; ?>" class="product-card vitrine-card">
              <?php if ($imagem !== ''): ?>
                <img src="<?php echo e($imagem); ?>" alt="<?php echo e($loja['nome']); ?>" loading="lazy">
              <?php else: ?>
                <div class="card-no-img">Sem imagem</div>
              <?php endif; ?>

              <?php if (!empty($loja['categoria'])): ?>
                <span class="vitrine-categoria-tag"><?php echo e($loja['categoria']); ?></span>
              <?php endif; ?>

              <h3><?php echo e($loja['nome']); ?></h3>

              <p class="vitrine-taxa">
                Taxa de entrega: <strong><?php echo e(textoTaxa($loja['taxa_entrega'])); ?></strong>
              </p>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
