<?php
require_once '../config/cookies.php';

$lojista = exigirLojista();
$emailLojista = strtolower(trim($lojista['email']));
$modoEdicao = isset($_GET['editar']) && $_GET['editar'] === '1';
$mensagemErro = '';

$restauranteAtual = buscarRestaurantePorEmail($emailLojista);

if ($restauranteAtual && !$modoEdicao) {
  header('Location: gerenciar_cardapio.php');
  exit;
}

$categoriasPadrao = ['Lanches', 'Pizzas', 'Marmitas', 'Açaí', 'Sorvete', 'Doces', 'Bebidas'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nome = trim($_POST['nome'] ?? '');
  $categoriaSelect = trim($_POST['categoria'] ?? '');
  $categoriaOutros = trim($_POST['categoria_outros'] ?? '');
  $categoria = $categoriaSelect === 'Outros' ? $categoriaOutros : $categoriaSelect;
  $taxaDigitada = str_replace(',', '.', trim($_POST['taxa_entrega'] ?? '0'));

  if ($nome === '' || $categoria === '' || !is_numeric($taxaDigitada) || (float)$taxaDigitada < 0) {
    $mensagemErro = 'Preencha nome, categoria e uma taxa de entrega válida.';
  } else {
    try {
      $taxaEntrega = (float)$taxaDigitada;
      $novaImagem = salvarImagemUpload($_FILES['imagem'] ?? null, 'restaurantes');
      $restaurantes = lerDadosCookie('delivery_restaurantes');

      if ($restauranteAtual) {
        foreach ($restaurantes as &$item) {
          if ((int)$item['id'] === (int)$restauranteAtual['id']) {
            $item['nome'] = $nome;
            $item['categoria'] = $categoria;
            $item['taxa_entrega'] = $taxaEntrega;
            if ($novaImagem) {
              $item['imagem'] = $novaImagem;
            }
            break;
          }
        }
        unset($item);
      } else {
        $restaurantes[] = [
          'id' => gerarProximoId($restaurantes),
          'usuario_id' => (int)$lojista['id'],
          'lojista_email' => $emailLojista,
          'nome' => $nome,
          'categoria' => $categoria,
          'taxa_entrega' => $taxaEntrega,
          'imagem' => $novaImagem ?: ''
        ];
      }

      salvarDadosCookie('delivery_restaurantes', $restaurantes);

      header('Location: gerenciar_cardapio.php');
      exit;
    } catch (Exception $erro) {
      $mensagemErro = $erro->getMessage();
    }
  }
}

$categoriaSalva = $restauranteAtual['categoria'] ?? '';
$ehCategoriaCustom = $categoriaSalva !== '' && !in_array($categoriaSalva, $categoriasPadrao, true);
$categoriaSelecionada = $ehCategoriaCustom ? 'Outros' : $categoriaSalva;
$valorCategoriaOutros = $ehCategoriaCustom ? $categoriaSalva : '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $restauranteAtual ? 'Editar Meu Restaurante' : 'Cadastrar Meu Restaurante'; ?> | Delivery</title>

  <link rel="stylesheet" href="../css/variables.css">
  <link rel="stylesheet" href="../css/stylesheet.css">
</head>
<body>

  <div class="topbar">ÁREA DO LOJISTA — <?php echo htmlspecialchars(strtoupper($emailLojista)); ?></div>

  <header>
    <div class="logo">PAINEL DO LOJISTA</div>
    <div class="header-actions">
      <span class="user-tag">Lojista: <?php echo htmlspecialchars($lojista['nome']); ?></span>
      <?php if ($restauranteAtual): ?>
        <a href="gerenciar_cardapio.php" class="btn-header">Gerenciar Cardápio</a>
        <a href="cardapio.php?id=<?php echo (int)$restauranteAtual['id']; ?>" class="btn-header">Ver Meu Cardápio</a>
      <?php endif; ?>
      <a href="login.php?sair=1" class="btn-header">Sair</a>
    </div>
  </header>

  <main class="container container-sm">
    <section class="panel-box">
      <h1><?php echo $restauranteAtual ? 'Editar Meu Restaurante' : 'Cadastrar Meu Restaurante'; ?></h1>
      <p class="subtitle">
        <?php echo $restauranteAtual ? 'Atualize os dados da sua loja.' : 'Cadastre a única loja permitida para o seu e-mail.'; ?>
      </p>

      <?php if ($mensagemErro !== ''): ?>
        <p class="msg msg-error"><?php echo htmlspecialchars($mensagemErro); ?></p>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data" class="form-stack">
        <div class="form-group">
          <label for="nome">Nome do Restaurante</label>
          <input
            type="text"
            id="nome"
            name="nome"
            placeholder="Ex: Pizzaria Central"
            value="<?php echo htmlspecialchars($restauranteAtual['nome'] ?? ''); ?>"
            required
          >
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="categoria">Categoria</label>
            <select id="categoria" name="categoria" onchange="alternarCategoriaOutros()" required>
              <option value="" disabled <?php echo $categoriaSelecionada === '' ? 'selected' : ''; ?>>Selecione...</option>
              <?php foreach ($categoriasPadrao as $cat): ?>
                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $categoriaSelecionada === $cat ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($cat); ?>
                </option>
              <?php endforeach; ?>
              <option value="Outros" <?php echo $categoriaSelecionada === 'Outros' ? 'selected' : ''; ?>>Outros</option>
            </select>
          </div>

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

        <div class="form-group" id="grupo-categoria-outros" style="display: <?php echo $categoriaSelecionada === 'Outros' ? 'flex' : 'none'; ?>;">
          <label for="categoria_outros">Digite a Categoria</label>
          <input
            type="text"
            id="categoria_outros"
            name="categoria_outros"
            placeholder="Ex: Árabe, Vegana, Cafeteria..."
            value="<?php echo htmlspecialchars($valorCategoriaOutros); ?>"
            <?php echo $categoriaSelecionada === 'Outros' ? 'required' : ''; ?>
          >
        </div>

        <div class="form-group">
          <label for="imagem">Imagem / Logo do Restaurante</label>
          <?php if (!empty($restauranteAtual['imagem'])): ?>
            <img src="<?php echo htmlspecialchars($restauranteAtual['imagem']); ?>" alt="Imagem atual" class="thumb-preview">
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

  <script>
    function alternarCategoriaOutros() {
      const select = document.getElementById('categoria')
      const grupo = document.getElementById('grupo-categoria-outros')
      const input = document.getElementById('categoria_outros')
      const ehOutros = select.value === 'Outros'

      grupo.style.display = ehOutros ? 'flex' : 'none'
      input.required = ehOutros
      if (!ehOutros) {
        input.value = ''
      }
    }
  </script>

</body>
</html>