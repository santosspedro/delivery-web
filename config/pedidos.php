<?php

const PEDIDOS_ETAPAS = [
  'pendente'          => 'Pedido recebido',
  'em_preparo'        => 'Em preparo',
  'saiu_para_entrega' => 'Saiu para entrega',
  'entregue'          => 'Entregue'
];

const PEDIDOS_STATUS_ROTULOS = [
  'pendente'          => 'Pedido recebido',
  'em_preparo'        => 'Em preparo',
  'saiu_para_entrega' => 'Saiu para entrega',
  'entregue'          => 'Entregue',
  'cancelado'         => 'Cancelado'
];

/** Texto do botão que leva o pedido para a próxima etapa (tela do lojista). */
const PEDIDOS_ACAO_PROXIMA_ETAPA = [
  'pendente'          => 'Iniciar preparo',
  'em_preparo'        => 'Saiu para entrega',
  'saiu_para_entrega' => 'Marcar como entregue'
];

const PEDIDOS_FORMAS_PAGAMENTO = [
  'card' => 'Cartão de Crédito',
  'pix'  => 'Pix',
  'cash' => 'Dinheiro'
];

const PEDIDOS_PREVISAO_MINUTOS = 45;

function pedidosEmAndamento($status) {
  return $status !== 'entregue' && $status !== 'cancelado';
}

function pedidoProximoStatus($status) {
  $chaves = array_keys(PEDIDOS_ETAPAS);
  $i = array_search($status, $chaves, true);

  return ($i === false || !isset($chaves[$i + 1])) ? null : $chaves[$i + 1];
}

function pedidoCriar($clienteId, $sacola, $endereco, $formaPagamento, $trocoPara) {
  global $conexao;

  $conexao->beginTransaction();

  try {
    $consulta = $conexao->prepare(
      'INSERT INTO pedidos
         (cliente_id, restaurante_id, forma_pagamento, troco_para, subtotal, taxa_entrega, total,
          end_alias, end_cep, end_rua, end_numero, end_bairro, end_cidade, end_estado)
       VALUES
         (:cliente, :restaurante, :forma, :troco, :subtotal, :taxa, :total,
          :alias, :cep, :rua, :numero, :bairro, :cidade, :estado)'
    );
    $consulta->execute([
      'cliente' => (int)$clienteId,
      'restaurante' => (int)$sacola['restaurante']['id'],
      'forma' => $formaPagamento,
      'troco' => $trocoPara !== '' ? $trocoPara : null,
      'subtotal' => $sacola['subtotal'],
      'taxa' => $sacola['taxa'],
      'total' => $sacola['total'],
      'alias' => $endereco['alias'],
      'cep' => $endereco['cep'],
      'rua' => $endereco['rua'],
      'numero' => $endereco['numero'],
      'bairro' => $endereco['bairro'],
      'cidade' => $endereco['cidade'],
      'estado' => $endereco['estado']
    ]);

    $pedidoId = (int)$conexao->lastInsertId();

    $inserirItem = $conexao->prepare(
      'INSERT INTO itens_pedido (pedido_id, produto_id, nome_produto, quantidade, preco_unitario)
       VALUES (:pedido, :produto, :nome, :quantidade, :preco)'
    );
    foreach ($sacola['itens'] as $item) {
      $inserirItem->execute([
        'pedido' => $pedidoId,
        'produto' => $item['id'],
        'nome' => $item['nome'],
        'quantidade' => $item['quantidade'],
        'preco' => $item['preco']
      ]);
    }

    $conexao->commit();
    return $pedidoId;
  } catch (Exception $erro) {
    $conexao->rollBack();
    throw $erro;
  }
}
function pedidosConsultar($condicao, $parametros) {
  global $conexao;

  $consulta = $conexao->prepare(
    "SELECT p.*, r.nome AS restaurante_nome, u.nome AS cliente_nome
       FROM pedidos p
       JOIN restaurantes r ON r.id = p.restaurante_id
       JOIN usuarios u ON u.id = p.cliente_id
      WHERE $condicao
      ORDER BY p.id DESC"
  );
  $consulta->execute($parametros);
  $pedidos = $consulta->fetchAll();

  if (!$pedidos) {
    return [];
  }

  $ids = array_map('intval', array_column($pedidos, 'id'));
  $itensConsulta = $conexao->query(
    'SELECT pedido_id, produto_id, nome_produto AS nome, quantidade, preco_unitario AS preco
       FROM itens_pedido WHERE pedido_id IN (' . implode(',', $ids) . ') ORDER BY id'
  );

  $itensPorPedido = [];
  foreach ($itensConsulta->fetchAll() as $item) {
    $itensPorPedido[$item['pedido_id']][] = $item;
  }

  foreach ($pedidos as &$pedido) {
    $pedido['itens'] = $itensPorPedido[$pedido['id']] ?? [];
    $pedido['endereco'] = [
      'alias' => $pedido['end_alias'],
      'cep' => $pedido['end_cep'],
      'rua' => $pedido['end_rua'],
      'numero' => $pedido['end_numero'],
      'bairro' => $pedido['end_bairro'],
      'cidade' => $pedido['end_cidade'],
      'estado' => $pedido['end_estado']
    ];
    $pedido['timestamp'] = strtotime($pedido['created_at']);
    $pedido['criado_em'] = date('d/m/Y H:i', $pedido['timestamp']);
  }
  unset($pedido);

  return $pedidos;
}

function pedidosDoCliente($clienteId) {
  return pedidosConsultar('p.cliente_id = :cliente', ['cliente' => (int)$clienteId]);
}

function pedidoDoCliente($clienteId, $pedidoId) {
  $lista = pedidosConsultar('p.cliente_id = :cliente AND p.id = :id', [
    'cliente' => (int)$clienteId, 'id' => (int)$pedidoId
  ]);

  return $lista[0] ?? null;
}

function pedidosDoRestaurante($restauranteId) {
  return pedidosConsultar('p.restaurante_id = :restaurante', ['restaurante' => (int)$restauranteId]);
}

function pedidosContarPendentes($restauranteId) {
  global $conexao;

  $consulta = $conexao->prepare(
    "SELECT COUNT(*) FROM pedidos WHERE restaurante_id = :id AND status = 'pendente'"
  );
  $consulta->execute(['id' => (int)$restauranteId]);

  return (int)$consulta->fetchColumn();
}

function pedidoAtualizarStatus($pedidoId, $restauranteId, $novoStatus) {
  global $conexao;

  $consulta = $conexao->prepare('SELECT status FROM pedidos WHERE id = :id AND restaurante_id = :restaurante');
  $consulta->execute(['id' => (int)$pedidoId, 'restaurante' => (int)$restauranteId]);
  $atual = $consulta->fetchColumn();

  if ($atual === false || !pedidosEmAndamento($atual)) {
    return false;
  }

  if ($novoStatus !== pedidoProximoStatus($atual) && $novoStatus !== 'cancelado') {
    return false;
  }

  $atualizar = $conexao->prepare('UPDATE pedidos SET status = :status WHERE id = :id');
  $atualizar->execute(['status' => $novoStatus, 'id' => (int)$pedidoId]);

  return true;
}

function pedidoAvaliar($clienteId, $pedidoId, $nota) {
  global $conexao;

  $nota = (int)$nota;
  if ($nota < 1 || $nota > 5) {
    return false;
  }

  $consulta = $conexao->prepare(
    "UPDATE pedidos SET nota = :nota
      WHERE id = :id AND cliente_id = :cliente AND status = 'entregue' AND nota IS NULL"
  );
  $consulta->execute(['nota' => $nota, 'id' => (int)$pedidoId, 'cliente' => (int)$clienteId]);

  return $consulta->rowCount() > 0;
}

function pedidoMontarSacola($pedido) {
  $itens = [];
  $indisponiveis = 0;

  foreach ($pedido['itens'] as $item) {
    $produto = produtoBuscar($item['produto_id']);

    if (!$produto || (int)$produto['restaurante_id'] !== (int)$pedido['restaurante_id']) {
      $indisponiveis++;
      continue;
    }

    $itens[(int)$produto['id']] = max(1, (int)$item['quantidade']);
  }

  return [(int)$pedido['restaurante_id'], $itens, $indisponiveis];
}

function pedidosBadgeStatus($status) {
  $rotulo = PEDIDOS_STATUS_ROTULOS[$status] ?? $status;
  return '<span class="badge-status status-' . e($status) . '">' . e($rotulo) . '</span>';
}

function pedidosEstrelas($nota) {
  $nota = max(0, min(5, (int)$nota));
  return str_repeat('★', $nota) . str_repeat('☆', 5 - $nota);
}

function pedidosPrevisaoChegada($pedido) {
  return date('H:i', $pedido['timestamp'] + PEDIDOS_PREVISAO_MINUTOS * 60);
}

function pedidosEntregador($pedidoId) {
  $nomes = ['Carlos (moto)', 'Fernanda (bicicleta)', 'Rafael (moto)', 'Juliana (moto)'];
  return $nomes[(int)$pedidoId % count($nomes)];
}

function pedidosEnderecoTexto($endereco) {
  return $endereco['rua'] . ', ' . $endereco['numero'] . ' - ' . $endereco['bairro']
    . ' (' . $endereco['cidade'] . '/' . $endereco['estado'] . ')';
}