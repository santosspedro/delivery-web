<?php

const VITRINE_LIMITE_TEXTO = 60;

function vitrineMinusculo($texto) {
  return function_exists('mb_strtolower') ? mb_strtolower($texto, 'UTF-8') : strtolower($texto);
}

function vitrineLerParametro($nome) {
  $valor = $_GET[$nome] ?? '';
  if (!is_string($valor)) {
    return '';
  }

  $valor = trim(preg_replace('/\s+/u', ' ', $valor) ?? '');
  if (function_exists('mb_substr')) {
    return mb_substr($valor, 0, VITRINE_LIMITE_TEXTO, 'UTF-8');
  }
  return substr($valor, 0, VITRINE_LIMITE_TEXTO);
}

function vitrineCategorias($restaurantes) {
  $categorias = [];

  foreach ($restaurantes as $restaurante) {
    $nome = trim($restaurante['categoria'] ?? '');
    if ($nome === '') {
      continue;
    }

    $chave = vitrineMinusculo($nome);
    if (!isset($categorias[$chave])) {
      $categorias[$chave] = ['nome' => $nome, 'quantidade' => 0];
    }
    $categorias[$chave]['quantidade']++;
  }

  $categorias = array_values($categorias);
  usort($categorias, function ($a, $b) {
    return strcmp(vitrineMinusculo($a['nome']), vitrineMinusculo($b['nome']));
  });

  return $categorias;
}

function vitrineFiltrar($restaurantes, $busca, $categoria) {
  $busca = vitrineMinusculo($busca);
  $categoria = vitrineMinusculo($categoria);

  return array_values(array_filter($restaurantes, function ($restaurante) use ($busca, $categoria) {
    if ($categoria !== '' && vitrineMinusculo(trim($restaurante['categoria'] ?? '')) !== $categoria) {
      return false;
    }

    if ($busca !== '' && strpos(vitrineMinusculo($restaurante['nome']), $busca) === false) {
      return false;
    }

    return true;
  }));
}

function vitrineUrl($busca, $categoria) {
  $parametros = array_filter(['q' => $busca, 'categoria' => $categoria], function ($valor) {
    return $valor !== '';
  });

  return 'index.php' . ($parametros ? '?' . http_build_query($parametros) : '');
}