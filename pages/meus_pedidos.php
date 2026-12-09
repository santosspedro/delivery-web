<?php
require_once __DIR__ . '/../config/app.php';

$usuario = exigirCliente();

/* ------------------------------------------------------------------ ações (POST) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao = $_POST['acao'] ?? '';
  $pedido = pedidoDoCliente($usuario['id'], (int)($_POST['pedido_id'] ?? 0));

  if (!$pedido) {
    redirecionar('meus_pedidos.php?erro=' . urlencode('Pedido não encontrado.'));
  }

  if ($acao === 'pedir_novamente') {
    list($restauranteId, $itens, $indisponiveis) = pedidoMontarSacola($pedido);

    if (empty($itens)) {
      redirecionar('meus_pedidos.php?aba=concluidos&erro=' . urlencode('Os produtos desse pedido não estão mais disponíveis.'));
    }

    carrinhoSubstituir($restauranteId, $itens);

    if ($indisponiveis > 0) {
      redirecionar('meus_pedidos.php?aba=concluidos&ok=' . urlencode(
        'Itens adicionados à sacola, mas ' . $indisponiveis . ' item(ns) não estão mais disponíveis. Abra a sacola para conferir.'
      ));
    }

    redirecionar('carrinho.php');
  }

  if ($acao === 'avaliar') {
    if (pedidoAvaliar($usuario['id'], $pedido['id'], $_POST['nota'] ?? 0)) {
      redirecionar('meus_pedidos.php?aba=concluidos&ok=' . urlencode('Obrigado pela sua avaliação!'));
    }

    redirecionar('meus_pedidos.php?aba=concluidos&erro=' . urlencode('Não foi possível registrar a avaliação.'));
  }

  redirecionar('meus_pedidos.php');
}

/* ------------------------------------------------------------------ dados da tela */
$aba = (($_GET['aba'] ?? 'andamento') === 'concluidos') ? 'concluidos' : 'andamento';
$mensagemOk = $_GET['ok'] ?? '';
$mensagemErro = $_GET['erro'] ?? '';

$emAndamento = [];
$concluidos = [];

foreach (pedidosDoCliente($usuario['id']) as $ped) {
  if (pedidosEmAndamento($ped['status'])) {
    $emAndamento[] = $ped;
  } else {
    $concluidos[] = $ped;
  }
}

$listaDaAba = $aba === 'concluidos' ? $concluidos : $emAndamento;
$qtdCarrinho = carrinhoContar();
$chavesEtapas = array_keys(PEDIDOS_ETAPAS);

$raiz = '../';
$tituloPagina = 'Meus Pedidos | Delivery';
$topbar = 'MEUS PEDIDOS — ' . strtoupper($usuario['nome']);
$cssExtras = ['pedidos.css'];
// Atualiza sozinho a cada 30 s para o cliente ver o status mudar
$headExtra = ($aba === 'andamento' && !empty($emAndamento)) ? '<meta http-equiv="refresh" content="30">' : '';
require __DIR__ . '/../includes/header.php';
?>

  <main class="container container-pedidos">
    <h1 class="pedidos-titulo">Meus Pedidos</h1>
    <p class="subtitle">Acompanhe seus pedidos em andamento e veja o histórico.</p>

    <?php if ($mensagemOk !== ''): ?>
      <p class="msg msg-success"><?php echo e($mensagemOk); ?></p>
    <?php endif; ?>
    <?php if ($mensagemErro !== ''): ?>
      <p class="msg msg-error"><?php echo e($mensagemErro); ?></p>
    <?php endif; ?>

    <nav class="category-tabs">
      <a href="meus_pedidos.php?aba=andamento" class="<?php echo $aba === 'andamento' ? 'ativa' : ''; ?>">
        Em andamento <span class="contador-aba">(<?php echo count($emAndamento); ?>)</span>
      </a>
      <a href="meus_pedidos.php?aba=concluidos" class="<?php echo $aba === 'concluidos' ? 'ativa' : ''; ?>">
        Concluídos <span class="contador-aba">(<?php echo count($concluidos); ?>)</span>
      </a>
    </nav>

    <?php if (empty($listaDaAba)): ?>
      <section class="panel-box">
        <?php if ($aba === 'andamento'): ?>
          <p class="empty-text">Você não tem nenhum pedido em andamento.</p>
        <?php else: ?>
          <p class="empty-text">Seus pedidos entregues ou cancelados aparecem aqui.</p>
        <?php endif; ?>
        <a href="../index.php" class="btn-pedido">Escolher um restaurante</a>
      </section>
    <?php endif; ?>

    <?php foreach ($listaDaAba as $ped):
      $status = $ped['status'];
      $indiceAtual = array_search($status, $chavesEtapas, true);
      $nota = (int)$ped['nota'];
    ?>
      <article class="pedido-card panel-box">
        <div class="pedido-topo">
          <div>
            <h2 class="pedido-restaurante"><?php echo e($ped['restaurante_nome']); ?></h2>
            <p class="pedido-meta">Pedido #<?php echo (int)$ped['id']; ?> &bull; <?php echo e($ped['criado_em']); ?></p>
          </div>
          <?php echo pedidosBadgeStatus($status); ?>
        </div>

        <?php if (pedidosEmAndamento($status)): ?>
          <ol class="timeline">
            <?php foreach ($chavesEtapas as $i => $chave):
              $classe = $i < $indiceAtual ? 'feito' : ($i === $indiceAtual ? 'atual' : '');
            ?>
              <li class="timeline-step <?php echo $classe; ?>">
                <span class="timeline-dot"></span>
                <?php echo e(PEDIDOS_ETAPAS[$chave]); ?>
              </li>
            <?php endforeach; ?>
          </ol>

          <p class="pedido-aviso">
            <?php if ($status === 'saiu_para_entrega'): ?>
              Entregador: <strong><?php echo e(pedidosEntregador($ped['id'])); ?></strong><br>
            <?php endif; ?>
            Previsão de chegada: <strong><?php echo e(pedidosPrevisaoChegada($ped)); ?></strong>
          </p>
        <?php endif; ?>

        <ul class="pedido-itens">
          <?php foreach ($ped['itens'] as $item): ?>
            <li>
              <span><?php echo (int)$item['quantidade']; ?>x <?php echo e($item['nome']); ?></span>
              <span><?php echo moeda($item['preco'] * $item['quantidade']); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>

        <p class="pedido-endereco">Entrega em: <?php echo e(pedidosEnderecoTexto($ped['endereco'])); ?></p>

        <div class="pedido-totais">
          <div>
            <div class="pedido-total-valor"><?php echo moeda($ped['total']); ?></div>
            <div class="pedido-total-detalhe">
              Subtotal <?php echo moeda($ped['subtotal']); ?> + entrega <?php echo moeda($ped['taxa_entrega']); ?>
              &bull; <?php echo e(PEDIDOS_FORMAS_PAGAMENTO[$ped['forma_pagamento']] ?? $ped['forma_pagamento']); ?>
            </div>
          </div>

          <?php if (!pedidosEmAndamento($status)): ?>
            <div class="pedido-acoes">
              <?php if ($status === 'entregue'): ?>
                <?php if ($nota > 0): ?>
                  <span class="nota-dada" title="Sua avaliação"><?php echo pedidosEstrelas($nota); ?></span>
                <?php else: ?>
                  <form method="POST">
                    <input type="hidden" name="acao" value="avaliar">
                    <input type="hidden" name="pedido_id" value="<?php echo (int)$ped['id']; ?>">
                    <select name="nota" aria-label="Nota do pedido">
                      <option value="5">5 - Excelente</option>
                      <option value="4">4 - Muito bom</option>
                      <option value="3">3 - Bom</option>
                      <option value="2">2 - Regular</option>
                      <option value="1">1 - Ruim</option>
                    </select>
                    <button type="submit" class="btn-pedido btn-pedido-sec">Avaliar</button>
                  </form>
                <?php endif; ?>
              <?php endif; ?>

              <form method="POST"<?php if ($qtdCarrinho > 0): ?> onsubmit="return confirm('Isso substitui os itens da sua sacola atual. Continuar?');"<?php endif; ?>>
                <input type="hidden" name="acao" value="pedir_novamente">
                <input type="hidden" name="pedido_id" value="<?php echo (int)$ped['id']; ?>">
                <button type="submit" class="btn-pedido">Pedir novamente</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
