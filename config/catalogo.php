<?php

function restaurantesListar() {
  global $conexao;

  return $conexao->query(
    'SELECT id, nome, categoria, taxa_entrega, imagem FROM restaurantes ORDER BY nome'
  )->fetchAll();
}

function restauranteBuscarPorId($id) {
  global $conexao;

  $consulta = $conexao->prepare(
    'SELECT id, usuario_id, nome, categoria, taxa_entrega, imagem FROM restaurantes WHERE id = :id'
  );
  $consulta->execute(['id' => (int)$id]);

  return $consulta->fetch() ?: null;
}

function restauranteDoUsuario($usuarioId) {
  global $conexao;

  $consulta = $conexao->prepare(
    'SELECT id, usuario_id, nome, categoria, taxa_entrega, imagem FROM restaurantes WHERE usuario_id = :id'
  );
  $consulta->execute(['id' => (int)$usuarioId]);

  return $consulta->fetch() ?: null;
}

function restauranteSalvar($usuarioId, $nome, $categoria, $taxaEntrega, $novaImagem) {
  global $conexao;

  $atual = restauranteDoUsuario($usuarioId);

  if ($atual) {
    $consulta = $conexao->prepare(
      'UPDATE restaurantes
          SET nome = :nome, categoria = :categoria, taxa_entrega = :taxa,
              imagem = COALESCE(:imagem, imagem)
        WHERE id = :id'
    );
    $consulta->execute([
      'nome' => $nome, 'categoria' => $categoria, 'taxa' => $taxaEntrega,
      'imagem' => $novaImagem, 'id' => $atual['id']
    ]);
    return;
  }

  $consulta = $conexao->prepare(
    'INSERT INTO restaurantes (usuario_id, nome, categoria, taxa_entrega, imagem)
     VALUES (:usuario, :nome, :categoria, :taxa, :imagem)'
  );
  $consulta->execute([
    'usuario' => (int)$usuarioId, 'nome' => $nome, 'categoria' => $categoria,
    'taxa' => $taxaEntrega, 'imagem' => $novaImagem
  ]);
}

function produtosDoRestaurante($restauranteId) {
  global $conexao;

  $consulta = $conexao->prepare(
    'SELECT id, restaurante_id, nome, descricao, preco, categoria, imagem
       FROM produtos
      WHERE restaurante_id = :id AND ativo = 1
      ORDER BY categoria, nome'
  );
  $consulta->execute(['id' => (int)$restauranteId]);

  return $consulta->fetchAll();
}

function produtoBuscar($produtoId) {
  global $conexao;

  $consulta = $conexao->prepare(
    'SELECT id, restaurante_id, nome, descricao, preco, categoria, imagem
       FROM produtos WHERE id = :id AND ativo = 1'
  );
  $consulta->execute(['id' => (int)$produtoId]);

  return $consulta->fetch() ?: null;
}

function produtoCriar($restauranteId, $nome, $descricao, $preco, $categoria, $imagem) {
  global $conexao;

  $consulta = $conexao->prepare(
    'INSERT INTO produtos (restaurante_id, nome, descricao, preco, categoria, imagem)
     VALUES (:restaurante, :nome, :descricao, :preco, :categoria, :imagem)'
  );
  $consulta->execute([
    'restaurante' => (int)$restauranteId, 'nome' => $nome, 'descricao' => $descricao,
    'preco' => $preco, 'categoria' => $categoria, 'imagem' => $imagem
  ]);
}

function produtoAtualizar($produtoId, $restauranteId, $nome, $descricao, $preco, $categoria, $novaImagem) {
  global $conexao;

  $consulta = $conexao->prepare(
    'UPDATE produtos
        SET nome = :nome, descricao = :descricao, preco = :preco, categoria = :categoria,
            imagem = COALESCE(:imagem, imagem)
      WHERE id = :id AND restaurante_id = :restaurante AND ativo = 1'
  );
  $consulta->execute([
    'nome' => $nome, 'descricao' => $descricao, 'preco' => $preco, 'categoria' => $categoria,
    'imagem' => $novaImagem, 'id' => (int)$produtoId, 'restaurante' => (int)$restauranteId
  ]);
}

function produtoExcluir($produtoId, $restauranteId) {
  global $conexao;

  $consulta = $conexao->prepare(
    'UPDATE produtos SET ativo = 0 WHERE id = :id AND restaurante_id = :restaurante'
  );
  $consulta->execute(['id' => (int)$produtoId, 'restaurante' => (int)$restauranteId]);
}
function agruparPorCategoria($produtos) {
  $grupos = [];

  foreach ($produtos as $produto) {
    $categoria = !empty($produto['categoria']) ? $produto['categoria'] : 'Outros';
    $grupos[$categoria][] = $produto;
  }

  return $grupos;
}