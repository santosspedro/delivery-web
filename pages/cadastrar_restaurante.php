<?php
require_once __DIR__ . '/../config/app.php';

$lojista = exigirLojista();
$modoEdicao = ($_GET['editar'] ?? '') === '1';
$mensagemErro = '';

$restauranteAtual = restauranteDoUsuario($lojista['id']);

if ($restauranteAtual && !$modoEdicao) {
  redirecionar('gerenciar_cardapio.php');
}

$categoriasPadrao = ['Lanches', 'Pizzas', 'Marmitas', 'Açaí', 'Sorvete', 'Doces', 'Bebidas'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nome = trim($_POST['nome'] ?? '');
  $categoria = categoriaDoPost();
  $taxaEntrega = lerDecimal($_POST['taxa_entrega'] ?? '0');

  if ($nome === '' || $categoria === '' || $taxaEntrega === null || $taxaEntrega < 0) {
    $mensagemErro = 'Preencha nome, categoria e uma taxa de entrega válida.';
  } else {
    try {
      $novaImagem = salvarImagemUpload($_FILES['imagem'] ?? null, 'restaurantes');
      restauranteSalvar($lojista['id'], $nome, $categoria, $taxaEntrega, $novaImagem);

      redirecionar('gerenciar_cardapio.php');
    } catch (Exception $erro) {
      $mensagemErro = $erro->getMessage();
    }
  }
}

list($categoriaSelecionada, $valorCategoriaOutros) = categoriaParaCampo($restauranteAtual['categoria'] ?? '', $categoriasPadrao);

$raiz = '../';
$usuario = $lojista;
$titulo = $restauranteAtual ? 'Editar Meu Restaurante' : 'Cadastrar Meu Restaurante';
$tituloPagina = $titulo . ' | Delivery';
$topbar = 'ÁREA DO LOJISTA — ' . strtoupper($lojista['email']);
require __DIR__ . '/../includes/header.php';
?>

  <main class="container container-sm">
    <section class="panel-box">
      <h1><?php echo $titulo; ?></h1>
      <p class="subtitle">
        <?php echo $restauranteAtual ? 'Atualize os dados da sua loja.' : 'Cadastre a única loja permitida para o seu e-mail.'; ?>
      </p>

      <?php if ($mensagemErro !== ''): ?>
        <p class="msg msg-error"><?php echo e($mensagemErro); ?></p>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data" class="form-stack">
        <div class="form-group">
          <label for="nome">Nome do Restaurante</label>
          <input
            type="text"
            id="nome"
            name="nome"
            placeholder="Ex: Pizzaria Central"
            value="<?php echo e($restauranteAtual['nome'] ?? ''); ?>"
            required
          >
        </div>

        <div class="form-row">
          <?php renderCategoriaSelect($categoriasPadrao, $categoriaSelecionada, true); ?>

          <div class="form-group">
            <label for="taxa_entrega">Taxa de Entrega (R$)</label>
            <input
              type="text"
              id="taxa_entrega"
              name="taxa_entrega"
              placeholder="Ex: 5,00"
              value="<?php echo isset($restauranteAtual['taxa_entrega']) ? number_format((float)$restauranteAtual['taxa_entrega'], 2, ',', '') : '0,00'; ?>"
              required
            >
          </div>
        </div>

        <?php renderCategoriaOutros('Digite a Categoria', 'Ex: Árabe, Vegana, Cafeteria...', $valorCategoriaOutros, $categoriaSelecionada); ?>

        <div class="form-group">
          <label for="imagem">Imagem / Logo do Restaurante</label>
          <?php if (!empty($restauranteAtual['imagem'])): ?>
            <img src="<?php echo e(urlImagem($restauranteAtual['imagem'], $raiz)); ?>" alt="Imagem atual" class="thumb-preview">
          <?php endif; ?>
          <input type="file" id="imagem" name="imagem" accept=".jpg,.jpeg,.png,.gif,.webp">
        </div>

        <button type="submit" class="btn-primary">
          <?php echo $restauranteAtual ? 'SALVAR ALTERAÇÕES' : 'CRIAR MEU RESTAURANTE'; ?>
        </button>

        <?php if ($restauranteAtual): ?>
          <a href="gerenciar_cardapio.php" class="btn-secondary-link">Cancelar e voltar ao cardápio</a>
        <?php endif; ?>
      </form>
    </section>
  </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
