<?php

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

const PEDIDOS_SIMULACAO_MINUTOS = [
  'em_preparo'        => 1,
  'saiu_para_entrega' => 3,
  'entregue'          => 6
];

const PEDIDOS_FORMAS_PAGAMENTO = [
  'card' => 'Cartão de Crédito',
  'pix'  => 'Pix',
  'cash' => 'Dinheiro'
];

function pedidosEscapar($texto) {
  return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

function pedidosMoeda($valor) {
  return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}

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

function pedidosBuscarDoUsuario($usuarioId, $pedidoId) {
  foreach (pedidosDoUsuario($usuarioId) as $pedido) {
    if ((int)$pedido['id'] === (int)$pedidoId) {
      return $pedido;
    }
  }

  return null;
}
function pedidosDataCriacao($pedido) {
  $data = DateTime::createFromFormat('d/m/Y H:i', (string)($pedido['criado_em'] ?? ''));
  return $data ? $data : null;
}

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

function pedidosEmAndamento($status) {
  return $status !== 'entregue' && $status !== 'cancelado';
}

function pedidosBadgeStatus($status) {
  $rotulo = PEDIDOS_STATUS_ROTULOS[$status] ?? $status;
  return '<span class="badge-status status-' . pedidosEscapar($status) . '">' . pedidosEscapar($rotulo) . '</span>';
}

/*hora prevista de chegada (simulada)*/
function pedidosPrevisaoChegada($pedido) {
  $data = pedidosDataCriacao($pedido);
  if ($data === null) {
    return '';
  }

  $data->modify('+' . PEDIDOS_SIMULACAO_MINUTOS['entregue'] . ' minutes');
  return $data->format('H:i');
}

/* Nome fictício do entregador*/
function pedidosEntregador($pedidoId) {
  $nomes = ['Carlos (moto)', 'Fernanda (bicicleta)', 'Rafael (moto)', 'Juliana (moto)'];
  return $nomes[(int)$pedidoId % count($nomes)];
}

/* Nota que o usuário deu ao pedido */
function pedidosNotaDoPedido($usuarioId, $pedidoId) {
  foreach (lerDadosCookie('delivery_avaliacoes_' . (int)$usuarioId) as $avaliacao) {
    if ((int)($avaliacao['pedido_id'] ?? 0) === (int)$pedidoId) {
      return (int)($avaliacao['nota'] ?? 0);
    }
  }

  return 0;
}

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

function pedidosEstrelas($nota) {
  $nota = max(0, min(5, (int)$nota));
  return str_repeat('★', $nota) . str_repeat('☆', 5 - $nota);
}

 /*monta uma sacola nova com os itens de um pedido antigo, usando nome, preço e imagem*/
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