<?php
/*
 * Funções do histórico e do acompanhamento de pedidos (Integrante 5).
 *
 * O projeto não usa banco de dados: os pedidos ficam no cookie 'delivery_pedidos',
 * gravado por salvar_pedido.php. Todas as funções começam com "pedidos" para não
 * colidir com as dos outros módulos.
 *
 * STATUS DO PEDIDO
 * salvar_pedido.php não grava status. Por isso:
 *   1) se houver um status definido para o pedido (cookie 'delivery_status_pedidos'),
 *      ele vale. O painel do lojista pode defini-lo chamando
 *      pedidosDefinirStatus($pedidoId, 'em_preparo');
 *   2) senão, o status é SIMULADO pelo tempo que passou desde a criação do pedido
 *      (ajuste os minutos em PEDIDOS_SIMULACAO_MINUTOS).
 *
 * Valores de status: confirmado, em_preparo, saiu_para_entrega, entregue, cancelado
 */

require_once __DIR__ . '/cookies.php';

const PEDIDOS_ETAPAS = [
  'confirmado'        => 'Pedido confirmado',
  'em_preparo'        => 'Em preparo',
  'saiu_para_entrega' => 'Saiu para entrega',
  'entregue'          => 'Entregue'
];

const PEDIDOS_STATUS_ROTULOS = [
  'confirmado'        => 'Pedido confirmado',
  'em_preparo'        => 'Em preparo',
  'saiu_para_entrega' => 'Saiu para entrega',
  'entregue'          => 'Entregue',
  'cancelado'         => 'Cancelado'
];

/* Minutos desde a criação do pedido para cada etapa da simulação (bom para demonstrar). */
const PEDIDOS_SIMULACAO_MINUTOS = [
  'em_preparo'        => 1,
  'saiu_para_entrega' => 3,
  'entregue'          => 6
];

/* Mesmos valores usados em checkout.php / sucesso.php. */
const PEDIDOS_FORMAS_PAGAMENTO = [
  'card' => 'Cartão de Crédito',
  'pix'  => 'Pix',
  'cash' => 'Dinheiro'
];

/** Escapa texto para exibir em HTML. */
function pedidosEscapar($texto) {
  return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

/** 12.5 -> "R$ 12,50" */
function pedidosMoeda($valor) {
  return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}

/** Pedidos do usuário, do mais novo para o mais antigo. */
function pedidosDoUsuario($usuarioId) {
  $lista = array_filter(lerDadosCookie('delivery_pedidos'), function ($pedido) use ($usuarioId) {
    return is_array($pedido)
      && isset($pedido['id'], $pedido['usuario_id'])
      && (int)$pedido['usuario_id'] === (int)$usuarioId;
  });

  usort($lista, function ($a, $b) {
    return (int)$b['id'] - (int)$a['id'];
  });

  return array_values($lista);
}

/** Um pedido do usuário pelo id, ou null (impede ver/usar pedido de outra pessoa). */
function pedidosBuscarDoUsuario($usuarioId, $pedidoId) {
  foreach (pedidosDoUsuario($usuarioId) as $pedido) {
    if ((int)$pedido['id'] === (int)$pedidoId) {
      return $pedido;
    }
  }

  return null;
}

/** Lê o campo criado_em ("d/m/Y H:i", como salvar_pedido.php grava). Retorna DateTime ou null. */
function pedidosDataCriacao($pedido) {
  $data = DateTime::createFromFormat('d/m/Y H:i', (string)($pedido['criado_em'] ?? ''));
  return $data ? $data : null;
}

/* ------------------------------------------------------------------ status */

/** Define o status de um pedido (use no painel do lojista). Retorna false se o status for inválido. */
function pedidosDefinirStatus($pedidoId, $status) {
  if (!array_key_exists($status, PEDIDOS_STATUS_ROTULOS)) {
    return false;
  }

  $lista = lerDadosCookie('delivery_status_pedidos');
  $atualizado = false;

  foreach ($lista as $indice => $registro) {
    if ((int)($registro['pedido_id'] ?? 0) === (int)$pedidoId) {
      $lista[$indice]['status'] = $status;
      $atualizado = true;
      break;
    }
  }

  if (!$atualizado) {
    $lista[] = ['pedido_id' => (int)$pedidoId, 'status' => $status];
  }

  salvarDadosCookie('delivery_status_pedidos', $lista);
  return true;
}

/** Status atual do pedido: o definido pelo lojista, ou o simulado pelo tempo. */
function pedidosStatus($pedido) {
  foreach (lerDadosCookie('delivery_status_pedidos') as $registro) {
    $status = $registro['status'] ?? '';
    if ((int)($registro['pedido_id'] ?? 0) === (int)$pedido['id'] && array_key_exists($status, PEDIDOS_STATUS_ROTULOS)) {
      return $status;
    }
  }

  $data = pedidosDataCriacao($pedido);
  if ($data === null) {
    return 'confirmado';
  }

  $minutos = max(0, (int)floor((time() - $data->getTimestamp()) / 60));
  $status = 'confirmado';

  foreach (PEDIDOS_SIMULACAO_MINUTOS as $etapa => $limite) {
    if ($minutos >= $limite) {
      $status = $etapa;
    }
  }

  return $status;
}

/** Pedido ainda não terminou (nem foi cancelado). */
function pedidosEmAndamento($status) {
  return $status !== 'entregue' && $status !== 'cancelado';
}

/** Etiqueta colorida do status, pronta para imprimir. */
function pedidosBadgeStatus($status) {
  $rotulo = PEDIDOS_STATUS_ROTULOS[$status] ?? $status;
  return '<span class="badge-status status-' . pedidosEscapar($status) . '">' . pedidosEscapar($rotulo) . '</span>';
}

/** Hora prevista de chegada (simulada), ex.: "20:15". Vazio se não der para calcular. */
function pedidosPrevisaoChegada($pedido) {
  $data = pedidosDataCriacao($pedido);
  if ($data === null) {
    return '';
  }

  $data->modify('+' . PEDIDOS_SIMULACAO_MINUTOS['entregue'] . ' minutes');
  return $data->format('H:i');
}

/** Nome fictício do entregador (sempre o mesmo para o mesmo pedido). */
function pedidosEntregador($pedidoId) {
  $nomes = ['Carlos (moto)', 'Fernanda (bicicleta)', 'Rafael (moto)', 'Juliana (moto)'];
  return $nomes[(int)$pedidoId % count($nomes)];
}

/* -------------------------------------------------------------- avaliação */

/** Nota (1 a 5) que o usuário deu ao pedido, ou 0 se ainda não avaliou. */
function pedidosNotaDoPedido($usuarioId, $pedidoId) {
  foreach (lerDadosCookie('delivery_avaliacoes_' . (int)$usuarioId) as $avaliacao) {
    if ((int)($avaliacao['pedido_id'] ?? 0) === (int)$pedidoId) {
      return (int)($avaliacao['nota'] ?? 0);
    }
  }

  return 0;
}

/** Salva a nota de um pedido (só uma vez por pedido). Retorna false se inválida ou repetida. */
function pedidosSalvarNota($usuarioId, $pedidoId, $nota) {
  $nota = (int)$nota;
  if ($nota < 1 || $nota > 5 || pedidosNotaDoPedido($usuarioId, $pedidoId) > 0) {
    return false;
  }

  $nomeCookie = 'delivery_avaliacoes_' . (int)$usuarioId;
  $lista = lerDadosCookie($nomeCookie);
  $lista[] = ['pedido_id' => (int)$pedidoId, 'nota' => $nota];
  salvarDadosCookie($nomeCookie, $lista);

  return true;
}

/** "4 -> ★★★★☆" */
function pedidosEstrelas($nota) {
  $nota = max(0, min(5, (int)$nota));
  return str_repeat('★', $nota) . str_repeat('☆', 5 - $nota);
}

/* -------------------------------------------------------- pedir novamente */

/**
 * Monta uma sacola nova com os itens de um pedido antigo, usando nome, preço e imagem
 * ATUAIS do produto. Produtos que não existem mais são descartados.
 * Retorna [sacola, quantidade_de_itens_indisponiveis].
 */
function pedidosMontarSacola($pedido) {
  $sacola = [];
  $indisponiveis = 0;

  foreach ($pedido['itens'] ?? [] as $item) {
    $produto = buscarProdutoPorId((int)($item['id'] ?? 0));

    if (!$produto || (int)$produto['restaurante_id'] !== (int)($pedido['restaurante_id'] ?? 0)) {
      $indisponiveis++;
      continue;
    }

    $sacola[] = [
      'id' => (int)$produto['id'],
      'restaurante_id' => (int)$produto['restaurante_id'],
      'nome' => $produto['nome'],
      'preco' => (float)$produto['preco'],
      'imagem' => $produto['imagem'] ?? '',
      'quantidade' => max(1, (int)($item['quantidade'] ?? 1))
    ];
  }

  return [$sacola, $indisponiveis];
}
