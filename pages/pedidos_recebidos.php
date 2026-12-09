<?php
require_once __DIR__ . '/../config/app.php';

$lojista = exigirLojista();
$restaurante = restauranteDoUsuario($lojista['id']);

if (!$restaurante) {
  redirecionar('cadastrar_restaurante.php');
}

/* ------------------------------------------------------------------ mudar status (POST) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $aba = $_POST['aba'] ?? 'novos';
  $novoStatus = $_POST['status'] ?? '';

  if (pedidoAtualizarStatus((int)($_POST['pedido_id'] ?? 0), $restaurante['id'], $novoStatus)) {
    $retorno = 'ok=' . urlencode('Status do pedido #' . (int)$_POST['pedido_id'] . ' atualizado.');
  } else {
    $retorno = 'erro=' . urlencode('Não foi possível alterar o status deste pedido.');
  }

  redirecionar('pedidos_recebidos.php?aba=' . urlencode($aba) . '&' . $retorno);
}

/* ------------------------------------------------------------------ dados da tela */
$abasValidas = ['novos', 'andamento', 'concluidos'];
$aba = in_array($_GET['aba'] ?? '', $abasValidas, true) ? $_GET['aba'] : 'novos';
$mensagemOk = $_GET['ok'] ?? '';
$mensagemErro = $_GET['erro'] ?? '';

$grupos = ['novos' => [], 'andamento' => [], 'concluidos' => []];

foreach (pedidosDoRestaurante($restaurante['id']) as $ped) {
  if ($ped['status'] === 'pendente') {
    $grupos['novos'][] = $ped;
  } elseif (pedidosEmAndamento($ped['status'])) {
    $grupos['andamento'][] = $ped;
  } else {
    $grupos['concluidos'][] = $ped;
  }
}

$listaDaAba = $grupos[$aba];
$titulosAbas = ['novos' => 'Novos', 'andamento' => 'Em andamento', 'concluidos' => 'Concluídos'];

$raiz = '../';
$usuario = $lojista;
$tituloPagina = 'Pedidos Recebidos | ' . $restaurante['nome'];
$topbar = 'PEDIDOS RECEBIDOS — ' . strtoupper($restaurante['nome']);
$cssExtras = ['pedidos.css'];
// Atualiza sozinho a cada 30 s para o lojista ver pedidos novos
$headExtra = $aba !== 'concluidos' ? '<meta http-equiv="refresh" content="30">' : '';
require __DIR__ . '/../includes/header.php';
?>

  <main class="container container-pedidos">
    <h1 class="pedidos-titulo">Pedidos Recebidos</h1>
    <p class="subtitle">Acompanhe os pedidos feitos para a sua loja e atualize o andamento de cada um.</p>

    <?php if ($mensagemOk !== ''): ?>
      <p class="msg msg-success"><?php echo e($mensagemOk); ?></p>
    <?php endif; ?>
    <?php if ($mensagemErro !== ''): ?>
      <p class="msg msg-error"><?php echo e($mensagemErro); ?></p>
    <?php endif; ?>

    <nav class="category-tabs">
      <?php foreach ($titulosAbas as $chave => $titulo): ?>
        <a href="pedidos_recebidos.php?aba=<?php echo $chave; ?>" class="<?php echo $aba === $chave ? 'ativa' : ''; ?>">
          <?php echo e($titulo); ?> <span class="contador-aba">(<?php echo count($grupos[$chave]); ?>)</span>
        </a>
      <?php endforeach; ?>
    </nav>

    <?php if (empty($listaDaAba)): ?>
      <section class="panel-box">
        <p class="empty-text">Nenhum pedido nesta aba.</p>
      </section>
    <?php endif; ?>

    <?php foreach ($listaDaAba as $ped):
      $status = $ped['status'];
      $proximo = pedidoProximoStatus($status);
    ?>
      <article class="pedido-card panel-box">
        <div class="pedido-topo">
          <div>
            <h2 class="pedido-restaurante">Pedido #<?php echo (int)$ped['id']; ?> — <?php echo e($ped['cliente_nome']); ?></h2>
            <p class="pedido-meta"><?php echo e($ped['criado_em']); ?></p>
          </div>
          <?php echo pedidosBadgeStatus($status); ?>
        </div>

        <ul class="pedido-itens">
          <?php foreach ($ped['itens'] as $item): ?>
            <li>
              <span><?php echo (int)$item['quantidade']; ?>x <?php echo e($item['nome']); ?></span>
              <span><?php echo moeda($item['preco'] * $item['quantidade']); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>

        <p class="pedido-endereco">
          Entregar em: <?php echo e(pedidosEnderecoTexto($ped['endereco'])); ?>
          <?php if (!empty($ped['endereco']['alias'])): ?>(<?php echo e($ped['endereco']['alias']); ?>)<?php endif; ?>
        </p>

        <div class="pedido-totais">
          <div>
            <div class="pedido-total-valor"><?php echo moeda($ped['total']); ?></div>
            <div class="pedido-total-detalhe">
              Subtotal <?php echo moeda($ped['subtotal']); ?> + entrega <?php echo moeda($ped['taxa_entrega']); ?>
              &bull; <?php echo e(PEDIDOS_FORMAS_PAGAMENTO[$ped['forma_pagamento']] ?? $ped['forma_pagamento']); ?>
              <?php if (!empty($ped['troco_para'])): ?>&bull; Troco para <?php echo e($ped['troco_para']); ?><?php endif; ?>
            </div>
          </div>

          <div class="pedido-acoes">
            <?php if ($status === 'entregue' && (int)$ped['nota'] > 0): ?>
              <span class="nota-dada" title="Avaliação do cliente"><?php echo pedidosEstrelas($ped['nota']); ?></span>
            <?php endif; ?>

            <?php if ($proximo): ?>
              <form method="POST">
                <input type="hidden" name="pedido_id" value="<?php echo (int)$ped['id']; ?>">
                <input type="hidden" name="aba" value="<?php echo e($aba); ?>">
                <input type="hidden" name="status" value="<?php echo e($proximo); ?>">
                <button type="submit" class="btn-pedido"><?php echo e(PEDIDOS_ACAO_PROXIMA_ETAPA[$status]); ?></button>
              </form>
            <?php endif; ?>

            <?php if (pedidosEmAndamento($status)): ?>
              <form method="POST" onsubmit="return confirm('Cancelar este pedido?');">
                <input type="hidden" name="pedido_id" value="<?php echo (int)$ped['id']; ?>">
                <input type="hidden" name="aba" value="<?php echo e($aba); ?>">
                <input type="hidden" name="status" value="cancelado">
                <button type="submit" class="btn-pedido btn-pedido-sec">Cancelar</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
