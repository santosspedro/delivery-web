<?php

function e($texto) {
  return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

function moeda($valor) {
  return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}

function textoTaxa($taxa) {
  $taxa = (float)$taxa;
  return $taxa > 0 ? moeda($taxa) : 'Grátis';
}

function lerDecimal($texto) {
  $texto = str_replace(',', '.', trim((string)$texto));
  return is_numeric($texto) ? (float)$texto : null;
}

function redirecionar($url) {
  header('Location: ' . $url);
  exit;
}

function urlImagem($caminho, $raiz) {
  $caminho = trim((string)$caminho);
  return $caminho === '' ? '' : $raiz . $caminho;
}

function salvarImagemUpload($arquivo, $subpasta) {
  if (!is_array($arquivo) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    return null;
  }

  if ($arquivo['error'] !== UPLOAD_ERR_OK) {
    throw new RuntimeException('Falha no envio da imagem. Tente novamente.');
  }

  if ($arquivo['size'] > 3 * 1024 * 1024) {
    throw new InvalidArgumentException('A imagem deve ter no máximo 3 MB.');
  }

  $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
  $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));

  if (!in_array($extensao, $extensoesPermitidas, true) || @getimagesize($arquivo['tmp_name']) === false) {
    throw new InvalidArgumentException('Formato inválido. Use JPG, PNG, GIF ou WEBP.');
  }

  $diretorioDestino = __DIR__ . '/../midia/' . $subpasta;
  if (!is_dir($diretorioDestino)) {
    mkdir($diretorioDestino, 0755, true);
  }

  $nomeArquivo = uniqid($subpasta . '_') . '.' . $extensao;

  if (!move_uploaded_file($arquivo['tmp_name'], $diretorioDestino . '/' . $nomeArquivo)) {
    throw new RuntimeException('Falha ao salvar a imagem.');
  }

  return 'midia/' . $subpasta . '/' . $nomeArquivo;
}

function categoriaDoPost($padrao = '') {
  $select = trim($_POST['categoria'] ?? $padrao);
  $outros = trim($_POST['categoria_outros'] ?? '');

  return $select === 'Outros' ? $outros : $select;
}

function categoriaParaCampo($salva, $padroes) {
  $custom = $salva !== '' && !in_array($salva, $padroes, true);

  return [$custom ? 'Outros' : $salva, $custom ? $salva : ''];
}

function renderCategoriaSelect($padroes, $selecionada, $comPlaceholder = false) {
  ?>
  <div class="form-group">
    <label for="categoria">Categoria</label>
    <select id="categoria" name="categoria" onchange="alternarCategoriaOutros()" required>
      <?php if ($comPlaceholder): ?>
        <option value="" disabled <?php echo $selecionada === '' ? 'selected' : ''; ?>>Selecione...</option>
      <?php endif; ?>
      <?php foreach ($padroes as $categoria): ?>
        <option value="<?php echo e($categoria); ?>" <?php echo $selecionada === $categoria ? 'selected' : ''; ?>>
          <?php echo e($categoria); ?>
        </option>
      <?php endforeach; ?>
      <option value="Outros" <?php echo $selecionada === 'Outros' ? 'selected' : ''; ?>>Outros</option>
    </select>
  </div>
  <?php
}

function renderCategoriaOutros($rotulo, $placeholder, $valor, $selecionada) {
  $ehOutros = $selecionada === 'Outros';
  ?>
  <div class="form-group" id="grupo-categoria-outros" style="display: <?php echo $ehOutros ? 'flex' : 'none'; ?>;">
    <label for="categoria_outros"><?php echo e($rotulo); ?></label>
    <input
      type="text"
      id="categoria_outros"
      name="categoria_outros"
      placeholder="<?php echo e($placeholder); ?>"
      value="<?php echo e($valor); ?>"
      <?php echo $ehOutros ? 'required' : ''; ?>
    >
  </div>

  <script>
    function alternarCategoriaOutros() {
      const select = document.getElementById('categoria')
      const grupo = document.getElementById('grupo-categoria-outros')
      const input = document.getElementById('categoria_outros')
      const ehOutros = select.value === 'Outros'

      grupo.style.display = ehOutros ? 'flex' : 'none'
      input.required = ehOutros
      if (!ehOutros) {
        input.value = ''
      }
    }
  </script>
  <?php
}