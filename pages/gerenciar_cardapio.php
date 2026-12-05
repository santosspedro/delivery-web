<?php
require_once '../config/cookies.php';

$lojista = exigirLojista();
$emailLojista = strtolower(trim($lojista['email']));
$mensagemErro = '';
$mensagemSucesso = '';

$restaurante = buscarRestaurantePorEmail($emailLojista);

if (!$restaurante) {
  header('Location: cadastrar_restaurante.php');
  exit;
}

$restauranteId = (int)$restaurante['id'];
$todosProdutos = lerDadosCookie('delivery_produtos');
$categoriasPadraoItem = ['Pratos', 'Lanches', 'Pizzas', 'Porções', 'Bebidas', 'Sobremesas'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao = $_POST['acao'] ?? '';

  if ($acao === 'excluir') {
    $produtoId = (int)($_POST['produto_id'] ?? 0);

    $todosProdutos = array_filter($todosProdutos, function ($item) use ($produtoId, $restauranteId) {
      return !((int)$item['id'] === $produtoId && (int)$item['restaurante_id'] === $restauranteId);
    });

    salvarDadosCookie('delivery_produtos', $todosProdutos);

    header('Location: gerenciar_cardapio.php?msg=excluido');
    exit;
  }

  if ($acao === 'adicionar' || $acao === 'editar') {
    $nome = trim($_POST['nome'] ?? '');
    $categoriaSelect = trim($_POST['categoria'] ?? 'Pratos');
    $categoriaOutros = trim($_POST['categoria_outros'] ?? '');
    $categoria = $categoriaSelect === 'Outros' ? $categoriaOutros : $categoriaSelect;
    $descricao = trim($_POST['descricao'] ?? '');
    $precoDigitado = str_replace(',', '.', trim($_POST['preco'] ?? ''));

    if ($nome === '' || $categoria === '' || !is_numeric($precoDigitado) || (float)$precoDigitado <= 0) {
      $mensagemErro = 'Informe nome, categoria e um preço maior que zero.';
    } else {
      try {
        $preco = (float)$precoDigitado;
        $novaImagem = salvarImagemUpload($_FILES['imagem'] ?? null, 'produtos');

        if ($acao === 'adicionar') {
          $todosProdutos[] = [
            'id' => gerarProximoId($todosProdutos),
            'restaurante_id' => $restauranteId,
            'nome' => $nome,
            'descricao' => $descricao,
            'preco' => $preco,
            'categoria' => $categoria,
            'imagem' => $novaImagem ?: ''
          ];

          salvarDadosCookie('delivery_produtos', $todosProdutos);

          header('Location: gerenciar_cardapio.php?msg=adicionado');
          exit;
        }

        if ($acao === 'editar') {
          $produtoId = (int)($_POST['produto_id'] ?? 0);

          foreach ($todosProdutos as &$item) {
            if ((int)$item['id'] === $produtoId && (int)$item['restaurante_id'] === $restauranteId) {
              $item['nome'] = $nome;
              $item['descricao'] = $descricao;
              $item['preco'] = $preco;
              $item['categoria'] = $categoria;
              if ($novaImagem) {
                $item['imagem'] = $novaImagem;
              }
              break;
            }
          }
          unset($item);

          salvarDadosCookie('delivery_produtos', $todosProdutos);

          header('Location: gerenciar_cardapio.php?msg=atualizado');
          exit;
        }
      } catch (Exception $erro) {
        $mensagemErro = $erro->getMessage();
      }
    }
  }
}

if (isset($_GET['msg'])) {
  if ($_GET['msg'] === 'adicionado') $mensagemSucesso = 'Item adicionado ao cardápio!';
  if ($_GET['msg'] === 'atualizado') $mensagemSucesso = 'Item atualizado com sucesso!';
  if ($_GET['msg'] === 'excluido') $mensagemSucesso = 'Item removido do cardápio.';
}

$produtos = array_values(array_filter($todosProdutos, function ($item) use ($restauranteId) {
  return (int)$item['restaurante_id'] === $restauranteId;
}));

usort($produtos, function ($a, $b) {
  $cmpCat = strcmp($a['categoria'], $b['categoria']);
  return $cmpCat !== 0 ? $cmpCat : strcmp($a['nome'], $b['nome']);
});

$produtoEmEdicao = null;
if (isset($_GET['editar_id'])) {
  $editarId = (int)$_GET['editar_id'];
  foreach ($produtos as $prod) {
    if ((int)$prod['id'] === $editarId) {
      $produtoEmEdicao = $prod;
      break;
    }
  }
}

$catSalvaItem = $produtoEmEdicao['categoria'] ?? 'Pratos';
$ehCatItemCustom = $catSalvaItem !== '' && !in_array($catSalvaItem, $categoriasPadraoItem, true);
$catItemSelecionada = $ehCatItemCustom ? 'Outros' : $catSalvaItem;
$valorCatItemOutros = $ehCatItemCustom ? $catSalvaItem : '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gerenciar Cardápio | <?php echo htmlspecialchars($restaurante['nome']); ?></title>

  <link rel="stylesheet" href="../css/variables.css">
  <link rel="stylesheet" href="../css/stylesheet.css">
</head>
<body>

  <div class="topbar">GERENCIAMENTO DE CARDÁPIO — <?php echo htmlspecialchars(strtoupper($restaurante['nome'])); ?></div>

  <header>
    <div class="logo">PAINEL DO LOJISTA</div>
    <div class="header-actions">
      <span class="user-tag">Lojista: <?php echo htmlspecialchars($lojista['nome']); ?></span>
      <a href="cadastrar_restaurante.php?editar=1" class="btn-header">Editar Minha Loja</a>
      <a href="cardapio.php?id=<?php echo $restauranteId; ?>" class="btn-header">Ver Meu Cardápio</a>
      <a href="login.php?sair=1" class="btn-header">Sair</a>
    </div>
  </header>

  <main class="container">

    <section class="store-banner">
      <?php if (!empty($restaurante['imagem'])): ?>
        <img src="<?php echo htmlspecialchars($restaurante['imagem']); ?>" alt="Logo" class="store-logo">
      <?php endif; ?>
      <div>
        <h1><?php echo htmlspecialchars($restaurante['nome']); ?></h1>
        <p>
          Categoria: <strong><?php echo htmlspecialchars($restaurante['categoria']); ?></strong> |
          Taxa de entrega: <strong>R$ <?php echo number_format((float)$restaurante['taxa_entrega'], 2, ',', '.'); ?></strong>
        </p>
      </div>
    </section>

    <?php if ($mensagemErro !== ''): ?>
      <p class="msg msg-error"><?php echo htmlspecialchars($mensagemErro); ?></p>
    <?php endif; ?>

    <?php if ($mensagemSucesso !== ''): ?>
      <p class="msg msg-success"><?php echo htmlspecialchars($mensagemSucesso); ?></p>
    <?php endif; ?>

    <div class="admin-grid">

      <!-- FORMULÁRIO DO PRODUTO -->
      <section class="panel-box">
        <h2><?php echo $produtoEmEdicao ? 'Editar Item' : 'Adicionar Novo Item'; ?></h2>

        <form method="POST" enctype="multipart/form-data" class="form-stack">
          <input type="hidden" name="acao" value="<?php echo $produtoEmEdicao ? 'editar' : 'adicionar'; ?>">
          <?php if ($produtoEmEdicao): ?>
            <input type="hidden" name="produto_id" value="<?php echo (int)$produtoEmEdicao['id']; ?>">
          <?php endif; ?>

          <div class="form-group">
            <label for="nome">Nome do Prato / Bebida</label>
            <input
              type="text"
              id="nome"
              name="nome"
              placeholder="Ex: X-Bacon Artesanal"
              value="<?php echo htmlspecialchars($produtoEmEdicao['nome'] ?? ''); ?>"
              required
            >
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="categoria">Categoria</label>
              <select id="categoria" name="categoria" onchange="alternarCategoriaProdutoOutros()" required>
                <?php foreach ($categoriasPadraoItem as $catItem): ?>
                  <option value="<?php echo htmlspecialchars($catItem); ?>" <?php echo $catItemSelecionada === $catItem ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($catItem); ?>
                  </option>
                <?php endforeach; ?>
                <option value="Outros" <?php echo $catItemSelecionada === 'Outros' ? 'selected' : ''; ?>>Outros</option>
              </select>
            </div>

            <div class="form-group">
              <label for="preco">Preço (R$)</label>
              <input
                type="text"
                id="preco"
                name="preco"
                placeholder="Ex: 28,90"
                value="<?php echo isset($produtoEmEdicao['preco']) ? number_format((float)$produtoEmEdicao['preco'], 2, ',', '') : ''; ?>"
                required
              >
            </div>
          </div>

          <div class="form-group" id="grupo-categoria-outros" style="display: <?php echo $catItemSelecionada === 'Outros' ? 'flex' : 'none'; ?>;">
            <label for="categoria_outros">Digite a Categoria do Item</label>
            <input
              type="text"
              id="categoria_outros"
              name="categoria_outros"
              placeholder="Ex: Combos, Infantil, Molhos..."
              value="<?php echo htmlspecialchars($valorCatItemOutros); ?>"
              <?php echo $catItemSelecionada === 'Outros' ? 'required' : ''; ?>
            >
          </div>

          <div class="form-group">
            <label for="descricao">Descrição</label>
            <textarea
              id="descricao"
              name="descricao"
              rows="3"
              placeholder="Ingredientes, porção, acompanhamentos..."
            ><?php echo htmlspecialchars($produtoEmEdicao['descricao'] ?? ''); ?></textarea>
          </div>

          <div class="form-group">
            <label for="imagem">Foto do Produto</label>
            <?php if (!empty($produtoEmEdicao['imagem'])): ?>
              <img src="<?php echo htmlspecialchars($produtoEmEdicao['imagem']); ?>" alt="Foto atual" class="thumb-preview">
            <?php endif; ?>
            <input type="file" id="imagem" name="imagem" accept=".jpg,.jpeg,.png,.gif,.webp">
          </div>

          <button type="submit" class="btn-primary">
            <?php echo $produtoEmEdicao ? 'SALVAR ALTERAÇÕES' : 'ADICIONAR AO CARDÁPIO'; ?>
          </button>

          <?php if ($produtoEmEdicao): ?>
            <a href="gerenciar_cardapio.php" class="btn-secondary-link">Cancelar edição</a>
          <?php endif; ?>
        </form>
      </section>

      <!-- LISTA DE ITENS -->
      <section class="panel-box">
        <h2>Itens Cadastrados (<?php echo count($produtos); ?>)</h2>

        <?php if (empty($produtos)): ?>
          <p class="empty-text">Nenhum item cadastrado ainda.</p>
        <?php else: ?>
          <div class="table-wrapper">
            <table class="items-table">
              <thead>
                <tr>
                  <th>Foto</th>
                  <th>Item / Descrição</th>
                  <th>Categoria</th>
                  <th>Preço</th>
                  <th>Ações</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($produtos as $item): ?>
                  <tr>
                    <td>
                      <?php if (!empty($item['imagem'])): ?>
                        <img src="<?php echo htmlspecialchars($item['imagem']); ?>" alt="" class="table-img">
                      <?php else: ?>
                        <div class="no-img">Sem foto</div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <strong><?php echo htmlspecialchars($item['nome']); ?></strong>
                      <?php if (!empty($item['descricao'])): ?>
                        <p class="item-desc"><?php echo htmlspecialchars($item['descricao']); ?></p>
                      <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($item['categoria']); ?></td>
                    <td class="price-cell">R$ <?php echo number_format((float)$item['preco'], 2, ',', '.'); ?></td>
                    <td>
                      <div class="row-actions">
                        <a href="gerenciar_cardapio.php?editar_id=<?php echo (int)$item['id']; ?>" class="btn-small">Editar</a>

                        <form method="POST">
                          <input type="hidden" name="acao" value="excluir">
                          <input type="hidden" name="produto_id" value="<?php echo (int)$item['id']; ?>">
                          <button type="submit" class="btn-small btn-danger">Excluir</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

    </div>

  </main>

  <script>
    function alternarCategoriaProdutoOutros() {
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