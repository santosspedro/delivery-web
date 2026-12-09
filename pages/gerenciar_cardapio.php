<?php
require_once __DIR__ . '/../config/app.php';

$lojista = exigirLojista();
$mensagemErro = '';
$mensagemSucesso = '';

$restaurante = restauranteDoUsuario($lojista['id']);

if (!$restaurante) {
  redirecionar('cadastrar_restaurante.php');
}

$restauranteId = (int)$restaurante['id'];
$categoriasPadraoItem = ['Pratos', 'Lanches', 'Pizzas', 'Porções', 'Bebidas', 'Sobremesas'];

$produtoEmEdicao = null;
if (isset($_GET['editar_id'])) {
  $produtoEmEdicao = produtoBuscarDoRestaurante((int)$_GET['editar_id'], $restauranteId);
}

$nomeForm = $produtoEmEdicao['nome'] ?? '';
$descricaoForm = $produtoEmEdicao['descricao'] ?? '';
$precoForm = isset($produtoEmEdicao['preco'])
  ? number_format((float)$produtoEmEdicao['preco'], 2, ',', '')
  : '';
list($catItemSelecionada, $valorCatItemOutros) = categoriaParaCampo(
  $produtoEmEdicao['categoria'] ?? 'Pratos',
  $categoriasPadraoItem
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao = $_POST['acao'] ?? '';

  if ($acao === 'excluir') {
    try {
      $excluiu = produtoExcluir((int)($_POST['produto_id'] ?? 0), $restauranteId);
      redirecionar('gerenciar_cardapio.php?msg=' . ($excluiu ? 'excluido' : 'nao_encontrado'));
    } catch (PDOException $erro) {
      $mensagemErro = 'Erro ao excluir o item no banco de dados.';
    }
  }

  if ($acao === 'adicionar' || $acao === 'editar') {
    $produtoIdPost = (int)($_POST['produto_id'] ?? 0);
    if ($acao === 'editar' && !$produtoEmEdicao) {
      $produtoEmEdicao = produtoBuscarDoRestaurante($produtoIdPost, $restauranteId);
    }

    $nome = trim($_POST['nome'] ?? '');
    $categoriaSelect = trim($_POST['categoria'] ?? 'Pratos');
    $categoriaOutros = trim($_POST['categoria_outros'] ?? '');
    $categoria = categoriaDoPost('Pratos');
    $descricao = trim($_POST['descricao'] ?? '');
    $precoDigitado = trim($_POST['preco'] ?? '');
    $preco = lerDecimal($precoDigitado);

    $nomeForm = $nome;
    $descricaoForm = $descricao;
    $precoForm = $precoDigitado;
    if ($categoriaSelect === 'Outros') {
      $catItemSelecionada = 'Outros';
      $valorCatItemOutros = $categoriaOutros;
    } else {
      list($catItemSelecionada, $valorCatItemOutros) = categoriaParaCampo($categoria, $categoriasPadraoItem);
    }

    if ($acao === 'editar' && !$produtoEmEdicao) {
      $mensagemErro = 'Item não encontrado no seu cardápio.';
    } elseif ($nome === '' || $categoria === '' || $preco === null || $preco <= 0 || $preco > 99999999.99) {
      $mensagemErro = 'Informe nome, categoria e um preço válido maior que zero.';
    } elseif (catalogoTamanhoTexto($nome) > 120 || catalogoTamanhoTexto($categoria) > 80) {
      $mensagemErro = 'Nome (máx. 120) ou categoria (máx. 80) excede o limite de caracteres.';
    } else {
      try {
        $novaImagem = salvarImagemUpload($_FILES['imagem'] ?? null, 'produtos');

        if ($acao === 'adicionar') {
          produtoCriar($restauranteId, $nome, $descricao, $preco, $categoria, $novaImagem);
          redirecionar('gerenciar_cardapio.php?msg=adicionado');
        }

        produtoAtualizar($produtoIdPost, $restauranteId, $nome, $descricao, $preco, $categoria, $novaImagem);
        redirecionar('gerenciar_cardapio.php?msg=atualizado');
      } catch (PDOException $erro) {
        $mensagemErro = 'Erro ao salvar o item no banco de dados.';
      } catch (Exception $erro) {
        $mensagemErro = $erro->getMessage();
      }
    }
  }
}

$mensagens = [
  'loja_salva' => 'Dados do restaurante salvos com sucesso!',
  'adicionado' => 'Item adicionado ao cardápio!',
  'atualizado' => 'Item atualizado com sucesso!',
  'excluido' => 'Item removido do cardápio.'
];
$mensagemSucesso = $mensagens[$_GET['msg'] ?? ''] ?? '';
if (($_GET['msg'] ?? '') === 'nao_encontrado' && $mensagemErro === '') {
  $mensagemErro = 'Item não encontrado no seu cardápio.';
}

$produtos = produtosDoRestaurante($restauranteId);

$raiz = '../';
$usuario = $lojista;
$tituloPagina = 'Gerenciar Cardápio | ' . $restaurante['nome'];
$topbar = 'GERENCIAMENTO DE CARDÁPIO — ' . strtoupper($restaurante['nome']);
require __DIR__ . '/../includes/header.php';
?>

  <main class="container">

    <section class="store-banner">
      <?php if (!empty($restaurante['imagem'])): ?>
        <img src="<?php echo e(urlImagem($restaurante['imagem'], $raiz)); ?>" alt="Logo" class="store-logo">
      <?php endif; ?>
      <div>
        <h1><?php echo e($restaurante['nome']); ?></h1>
        <p>
          Categoria: <strong><?php echo e($restaurante['categoria']); ?></strong> |
          Taxa de entrega: <strong><?php echo e(textoTaxa($restaurante['taxa_entrega'])); ?></strong>
        </p>
      </div>
    </section>

    <?php if ($mensagemErro !== ''): ?>
      <p class="msg msg-error"><?php echo e($mensagemErro); ?></p>
    <?php endif; ?>

    <?php if ($mensagemSucesso !== ''): ?>
      <p class="msg msg-success"><?php echo e($mensagemSucesso); ?></p>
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
              maxlength="120"
              placeholder="Ex: X-Bacon Artesanal"
              value="<?php echo e($nomeForm); ?>"
              required
            >
          </div>

          <div class="form-row">
            <?php renderCategoriaSelect($categoriasPadraoItem, $catItemSelecionada); ?>

            <div class="form-group">
              <label for="preco">Preço (R$)</label>
              <input
                type="text"
                id="preco"
                name="preco"
                placeholder="Ex: 28,90"
                value="<?php echo e($precoForm); ?>"
                required
              >
            </div>
          </div>

          <?php renderCategoriaOutros('Digite a Categoria do Item', 'Ex: Combos, Infantil, Molhos...', $valorCatItemOutros, $catItemSelecionada); ?>

          <div class="form-group">
            <label for="descricao">Descrição</label>
            <textarea
              id="descricao"
              name="descricao"
              rows="3"
              placeholder="Ingredientes, porção, acompanhamentos..."
            ><?php echo e($descricaoForm); ?></textarea>
          </div>

          <div class="form-group">
            <label for="imagem">Foto do Produto</label>
            <?php if (!empty($produtoEmEdicao['imagem'])): ?>
              <img src="<?php echo e(urlImagem($produtoEmEdicao['imagem'], $raiz)); ?>" alt="Foto atual" class="thumb-preview">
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
                        <img src="<?php echo e(urlImagem($item['imagem'], $raiz)); ?>" alt="" class="table-img">
                      <?php else: ?>
                        <div class="no-img">Sem foto</div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <strong><?php echo e($item['nome']); ?></strong>
                      <?php if (!empty($item['descricao'])): ?>
                        <p class="item-desc"><?php echo e($item['descricao']); ?></p>
                      <?php endif; ?>
                    </td>
                    <td><?php echo e($item['categoria']); ?></td>
                    <td class="price-cell"><?php echo moeda($item['preco']); ?></td>
                    <td>
                      <div class="row-actions">
                        <a href="gerenciar_cardapio.php?editar_id=<?php echo (int)$item['id']; ?>" class="btn-small">Editar</a>

                        <form method="POST" onsubmit="return confirm('Excluir este item do cardápio?');">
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

<?php require __DIR__ . '/../includes/footer.php'; ?>