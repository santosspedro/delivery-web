<?php
/*
 * Funções da vitrine pública (Integrante 2).
 *
 * O projeto não usa banco de dados: os restaurantes ficam no cookie
 * 'delivery_restaurantes', lido por lerDadosCookie() (config/cookies.php).
 * Todo acesso a dados da vitrine passa por vitrineListarRestaurantes();
 * se o grupo migrar para banco, só essa função precisa ser trocada.
 *
 * Todas as funções começam com "vitrine" para não colidir com as dos outros módulos.
 */

require_once __DIR__ . '/cookies.php';

const VITRINE_LIMITE_TEXTO = 60;

/** Lista todos os restaurantes cadastrados (formato salvo por cadastrar_restaurante.php). */
function vitrineListarRestaurantes() {
  $lista = lerDadosCookie('delivery_restaurantes');

  return array_values(array_filter($lista, function ($restaurante) {
    return is_array($restaurante) && isset($restaurante['id'], $restaurante['nome']);
  }));
}

/** Escapa texto para exibir em HTML. */
function vitrineEscapar($texto) {
  return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

/** Minúsculas com suporte a acentos (cai para strtolower sem mbstring). */
function vitrineMinusculo($texto) {
  return function_exists('mb_strtolower') ? mb_strtolower($texto, 'UTF-8') : strtolower($texto);
}

/** Lê um parâmetro de texto da URL, limpo e com tamanho limitado. */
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

/**
 * Categorias realmente existentes, com quantidade de restaurantes.
 * Variações só de maiúsculas/minúsculas ("pizzas" e "Pizzas") viram uma categoria.
 * Retorna [ ['nome' => 'Pizzas', 'quantidade' => 2], ... ] em ordem alfabética.
 */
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

/** Aplica busca por nome (sem diferenciar maiúsculas) e filtro de categoria em conjunto. */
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

/**
 * As imagens são salvas com caminho relativo à pasta pages/ ("../midia/...").
 * Como o index.php fica na raiz, remove o "../" inicial.
 */
function vitrineUrlImagem($caminho) {
  $caminho = trim((string)$caminho);
  if ($caminho === '') {
    return '';
  }

  return strpos($caminho, '../') === 0 ? substr($caminho, 3) : $caminho;
}

/** Texto da taxa de entrega, no mesmo formato usado em cardapio.php. */
function vitrineTextoTaxa($taxa) {
  $taxa = (float)$taxa;
  return $taxa > 0 ? 'R$ ' . number_format($taxa, 2, ',', '.') : 'Grátis';
}

/** Monta a query string da vitrine mantendo só os parâmetros preenchidos. */
function vitrineUrl($busca, $categoria) {
  $parametros = array_filter(['q' => $busca, 'categoria' => $categoria], function ($valor) {
    return $valor !== '';
  });

  return 'index.php' . ($parametros ? '?' . http_build_query($parametros) : '');
}
