<?php
require_once '../config/cookies.php';
require_once '../config/pedidos.php';

$usuario = exigirCliente();

/* ------------------------------------------------------------------ ações (POST) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao = $_POST['acao'] ?? '';
  $pedido = pedidosBuscarDoUsuario($usuario['id'], (int)($_POST['pedido_id'] ?? 0));

  if (!$pedido) {
    header('Location: meus_pedidos.php?erro=' . urlencode('Pedido não encontrado.'));
    exit;
  }

  if ($acao === 'pedir_novamente') {
    list($novaSacola, $indisponiveis) = pedidosMontarSacola($pedido);

    if (empty($novaSacola)) {
      header('Location: meus_pedidos.php?aba=concluidos&erro=' . urlencode('Os produtos desse pedido não estão mais disponíveis.'));
      exit;
    }

    salvarCarrinhoUsuario($usuario['id'], $novaSacola);

    if ($indisponiveis > 0) {
      header('Location: meus_pedidos.php?aba=concluidos&ok=' . urlencode(
        'Itens adicionados à sacola, mas ' . $indisponiveis . ' item(ns) não estão mais disponíveis. Abra a sacola para conferir.'
      ));
      exit;
    }

    header('Location: carrinho.php');
    exit;
  }

  if ($acao === 'avaliar') {
    $podeAvaliar = pedidosStatus($pedido) === 'entregue';

    if ($podeAvaliar && pedidosSalvarNota($usuario['id'], $pedido['id'], $_POST['nota'] ?? 0)) {
      header('Location: meus_pedidos.php?aba=concluidos&ok=' . urlencode('Obrigado pela sua avaliação!'));
    } else {
      header('Location: meus_pedidos.php?aba=concluidos&erro=' . urlencode('Não foi possível registrar a avaliação.'));
    }
    exit;
  }

  header('Location: meus_pedidos.php');
  exit;
}

/* ------------------------------------------------------------------ dados da tela */
$aba = (($_GET['aba'] ?? 'andamento') === 'concluidos') ? 'concluidos' : 'andamento';
$mensagemOk = $_GET['ok'] ?? '';
$mensagemErro = $_GET['erro'] ?? '';

$emAndamento = [];
$concluidos = [];

foreach (pedidosDoUsuario($usuario['id']) as $ped) {
  $ped['status_atual'] = pedidosStatus($ped);

  if (pedidosEmAndamento($ped['status_atual'])) {
    $emAndamento[] = $ped;
  } else {
    $concluidos[] = $ped;
  }
}

$listaDaAba = $aba === 'concluidos' ? $concluidos : $emAndamento;
$qtdCarrinho = contarItensCarrinho($usuario['id']);
$chavesEtapas = array_keys(PEDIDOS_ETAPAS);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php if ($aba === 'andamento' && !empty($emAndamento)): ?>
    <!-- Atualiza sozinho a cada 30 s para o cliente ver o status mudar -->
    <meta http-equiv="refresh" content="30">
  <?php endif; ?>
  <title>Meus Pedidos | Delivery</title>

  <link rel="stylesheet" href="../css/variables.css">
  <link rel="stylesheet" href="../css/stylesheet.css">
  <link rel="stylesheet" href="../css/pedidos.css">
</head>
<body>

  <div class="topbar">MEUS PEDIDOS — <?php echo pedidosEscapar(strtoupper($usuario['nome'])); ?></div>

  <header>
    <div class="logo"><a href="cardapio.php">DELIVERY</a></div>
    <div class="header-actions">
      <span class="user-tag">Cliente: <?php echo pedidosEscapar($usuario['nome']); ?></span>
      <a href="carrinho.php" class="btn-header">Sacola (<?php echo (int)$qtdCarrinho; ?>)</a>
      <a href="cardapio.php" class="btn-header">Cardápio</a>
      <a href="login.php?sair=1" class="btn-header">Sair</a>
    </div>
  </header>

  <main class="container container-pedidos">
    <h1 class="pedidos-titulo">Meus Pedidos</h1>
    <p class="subtitle">Acompanhe seus pedidos em andamento e veja o histórico.</p>

    <?php if ($mensagemOk !== ''): ?>
      <p class="msg msg-success"><?php echo pedidosEscapar($mensagemOk); ?></p>
    <?php endif; ?>
    <?php if ($mensagemErro !== ''): ?>
      <p class="msg msg-error"><?php echo pedidosEscapar($mensagemErro); ?></p>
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
        <a href="cardapio.php" class="btn-pedido">Escolher um restaurante</a>
      </section>
    <?php endif; ?>

    <?php foreach ($listaDaAba as $ped):
      $status = $ped['status_atual'];
      $itens = is_array($ped['itens'] ?? null) ? $ped['itens'] : [];
      $end = is_array($ped['endereco'] ?? null) ? $ped['endereco'] : [];
      $indiceAtual = array_search($status, $chavesEtapas, true);
      $nota = pedidosNotaDoPedido($usuario['id'], $ped['id']);
      $pagamento = PEDIDOS_FORMAS_PAGAMENTO[$ped['forma_pagamento'] ?? ''] ?? ($ped['forma_pagamento'] ?? '');
    ?>
      <article class="pedido-card panel-box">
        <div class="pedido-topo">
          <div>
            <h2 class="pedido-restaurante"><?php echo pedidosEscapar($ped['restaurante_nome'] ?? 'Restaurante'); ?></h2>
            <p class="pedido-meta">Pedido #<?php echo (int)$ped['id']; ?> &bull; <?php echo pedidosEscapar($ped['criado_em'] ?? ''); ?></p>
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
                <?php echo pedidosEscapar(PEDIDOS_ETAPAS[$chave]); ?>
              </li>
            <?php endforeach; ?>
          </ol>

          <p class="pedido-aviso">
            <?php if ($status === 'saiu_para_entrega'): ?>
              Entregador: <strong><?php echo pedidosEscapar(pedidosEntregador($ped['id'])); ?></strong><br>
            <?php endif; ?>
            <?php if (pedidosPrevisaoChegada($ped) !== ''): ?>
              Previsão de chegada: <strong><?php echo pedidosEscapar(pedidosPrevisaoChegada($ped)); ?></strong>
            <?php endif; ?>
          </p>
        <?php endif; ?>

        <ul class="pedido-itens">
          <?php foreach ($itens as $item): ?>
            <li>
              <span><?php echo (int)($item['quantidade'] ?? 1); ?>x <?php echo pedidosEscapar($item['nome'] ?? 'Item'); ?></span>
              <span><?php echo pedidosMoeda((float)($item['preco'] ?? 0) * (int)($item['quantidade'] ?? 1)); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>

        <?php if (!empty($end['rua'])): ?>
          <p class="pedido-endereco">
            Entrega em: <?php echo pedidosEscapar(($end['rua'] ?? '') . ', ' . ($end['numero'] ?? '') . ' - ' . ($end['bairro'] ?? '') . ' (' . ($end['cidade'] ?? '') . '/' . ($end['estado'] ?? '') . ')'); ?>
          </p>
        <?php endif; ?>

        <div class="pedido-totais">
          <div>
            <div class="pedido-total-valor"><?php echo pedidosMoeda($ped['total'] ?? 0); ?></div>
            <div class="pedido-total-detalhe">
              Subtotal <?php echo pedidosMoeda($ped['subtotal'] ?? 0); ?> + entrega <?php echo pedidosMoeda($ped['taxa_entrega'] ?? 0); ?>
              &bull; <?php echo pedidosEscapar($pagamento); ?>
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

</body>
</html>
