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

$nomeForm = $restauranteAtual['nome'] ?? '';
$taxaForm = isset($restauranteAtual['taxa_entrega'])
  ? number_format((float)$restauranteAtual['taxa_entrega'], 2, ',', '')
  : '0,00';
list($categoriaSelecionada, $valorCategoriaOutros) = categoriaParaCampo(
  $restauranteAtual['categoria'] ?? '',
  $categoriasPadrao
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nome = trim($_POST['nome'] ?? '');
  $categoriaSelect = trim($_POST['categoria'] ?? '');
  $categoriaOutros = trim($_POST['categoria_outros'] ?? '');
  $categoria = categoriaDoPost();
  $taxaDigitada = trim($_POST['taxa_entrega'] ?? '0');
  $taxaEntrega = lerDecimal($taxaDigitada);

  $nomeForm = $nome;
  $taxaForm = $taxaDigitada;
  if ($categoriaSelect === 'Outros') {
    $categoriaSelecionada = 'Outros';
    $valorCategoriaOutros = $categoriaOutros;
  } else {
    list($categoriaSelecionada, $valorCategoriaOutros) = categoriaParaCampo($categoria, $categoriasPadrao);
  }

  if ($nome === '' || $categoria === '' || $taxaEntrega === null || $taxaEntrega < 0 || $taxaEntrega > 99999999.99) {
    $mensagemErro = 'Preencha nome, categoria e uma taxa de entrega válida.';
  } elseif (catalogoTamanhoTexto($nome) > 120 || catalogoTamanhoTexto($categoria) > 80) {
    $mensagemErro = 'Nome (máx. 120) ou categoria (máx. 80) excede o limite de caracteres.';
  } else {
    try {
      $novaImagem = salvarImagemUpload($_FILES['imagem'] ?? null, 'restaurantes');
      restauranteSalvar($lojista['id'], $nome, $categoria, $taxaEntrega, $novaImagem);

      redirecionar('gerenciar_cardapio.php?msg=loja_salva');
    } catch (PDOException $erro) {
      $mensagemErro = 'Erro ao salvar os dados do restaurante no banco de dados.';
    } catch (Exception $erro) {
      $mensagemErro = $erro->getMessage();
    }
  }
}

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
            maxlength="120"
            placeholder="Ex: Pizzaria Central"
            value="<?php echo e($nomeForm); ?>"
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
              value="<?php echo e($taxaForm); ?>"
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