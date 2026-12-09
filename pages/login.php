<?php
require_once '../config/cookies.php';

if (isset($_GET['sair'])) {
  limparCookie('delivery_usuario_logado');
  header('Location: login.php');
  exit;
}

$usuarioAtual = obterUsuarioLogado();
if ($usuarioAtual) {
  header('Location: ' . ($usuarioAtual['tipo'] === 'lojista' ? 'gerenciar_cardapio.php' : 'cardapio.php'));
  exit;
}

$abaAtiva = $_POST['acao'] ?? 'entrar';
$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao = $_POST['acao'] ?? 'entrar';

  if ($acao === 'entrar') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $senha = $_POST['senha'] ?? '';
    $usuarioEncontrado = buscarUsuarioPorEmail($email);

    if (!$usuarioEncontrado || !password_verify($senha, $usuarioEncontrado['senha'])) {
      $mensagemErro = 'E-mail ou senha incorretos.';
    } else {
      definirUsuarioLogado($usuarioEncontrado);
      header('Location: ' . ($usuarioEncontrado['tipo'] === 'lojista' ? 'gerenciar_cardapio.php' : 'cardapio.php'));
      exit;
    }
  }

  if ($acao === 'cadastrar') {
    $abaAtiva = 'cadastrar';
    $nome = trim($_POST['nome'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $senha = $_POST['senha'] ?? '';
    $tipo = ($_POST['tipo'] ?? '') === 'lojista' ? 'lojista' : 'cliente';

    if ($nome === '' || $email === '' || strlen($senha) < 4) {
      $mensagemErro = 'Preencha nome, e-mail válido e senha (mínimo 4 caracteres).';
    } elseif (buscarUsuarioPorEmail($email)) {
      $mensagemErro = 'Este e-mail já possui uma conta cadastrada.';
    } else {
      $consulta = $conexao->prepare(
        'INSERT INTO usuarios (nome, email, senha, tipo) VALUES (:nome, :email, :senha, :tipo)'
      );
      $consulta->execute([
        'nome' => $nome,
        'email' => $email,
        'senha' => password_hash($senha, PASSWORD_DEFAULT),
        'tipo' => $tipo
      ]);

      $novoUsuario = [
        'id' => (int)$conexao->lastInsertId(),
        'nome' => $nome,
        'email' => $email,
        'tipo' => $tipo
      ];
      definirUsuarioLogado($novoUsuario);

      header('Location: ' . ($tipo === 'lojista' ? 'cadastrar_restaurante.php' : 'cardapio.php'));
      exit;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Acesso | Delivery</title>

  <link rel="stylesheet" href="../css/variables.css">
  <link rel="stylesheet" href="../css/stylesheet.css">
</head>
<body>

  <div class="topbar">SISTEMA DE DELIVERY</div>

  <header>
    <div class="logo">DELIVERY</div>
  </header>

  <main class="container container-sm">
    <section class="panel-box">
      <div class="auth-tabs">
        <button type="button" id="tab-entrar" class="auth-tab <?php echo $abaAtiva === 'entrar' ? 'active' : ''; ?>" onclick="trocarAba('entrar')">
          ENTRAR
        </button>
        <button type="button" id="tab-cadastrar" class="auth-tab <?php echo $abaAtiva === 'cadastrar' ? 'active' : ''; ?>" onclick="trocarAba('cadastrar')">
          CRIAR CONTA
        </button>
      </div>

      <?php if ($mensagemErro !== ''): ?>
        <p class="msg msg-error"><?php echo htmlspecialchars($mensagemErro); ?></p>
      <?php endif; ?>

      <!-- ENTRAR -->
      <form method="POST" id="form-entrar" class="form-stack" style="display: <?php echo $abaAtiva === 'entrar' ? 'flex' : 'none'; ?>;">
        <input type="hidden" name="acao" value="entrar">

        <h2>Entrar na Conta</h2>
        <p class="subtitle">Acesse como Cliente ou Lojista.</p>

        <div class="form-group">
          <label for="login-email">E-mail</label>
          <input type="email" id="login-email" name="email" placeholder="seu@email.com" required>
        </div>

        <div class="form-group">
          <label for="login-senha">Senha</label>
          <input type="password" id="login-senha" name="senha" placeholder="••••••" required>
        </div>

        <button type="submit" class="btn-primary">ENTRAR</button>
      </form>

      <!-- CADASTRAR -->
      <form method="POST" id="form-cadastrar" class="form-stack" style="display: <?php echo $abaAtiva === 'cadastrar' ? 'flex' : 'none'; ?>;">
        <input type="hidden" name="acao" value="cadastrar">

        <h2>Criar Nova Conta</h2>
        <p class="subtitle">Selecione se você é Cliente ou Lojista.</p>

        <div class="form-group">
          <label>Tipo de Conta</label>
          <div class="role-selector">
            <label class="role-option">
              <input type="radio" name="tipo" value="cliente" checked>
              Sou Cliente
            </label>
            <label class="role-option">
              <input type="radio" name="tipo" value="lojista">
              Sou Lojista
            </label>
          </div>
        </div>

        <div class="form-group">
          <label for="cad-nome">Nome</label>
          <input type="text" id="cad-nome" name="nome" placeholder="Seu nome completo" required>
        </div>

        <div class="form-group">
          <label for="cad-email">E-mail</label>
          <input type="email" id="cad-email" name="email" placeholder="seu@email.com" required>
        </div>

        <div class="form-group">
          <label for="cad-senha">Senha</label>
          <input type="password" id="cad-senha" name="senha" minlength="4" placeholder="Mínimo 4 caracteres" required>
        </div>

        <button type="submit" class="btn-primary">CADASTRAR</button>
      </form>
    </section>
  </main>

  <script>
    function trocarAba(aba) {
      const entrar = document.getElementById('form-entrar')
      const cadastrar = document.getElementById('form-cadastrar')
      const tabEntrar = document.getElementById('tab-entrar')
      const tabCadastrar = document.getElementById('tab-cadastrar')

      entrar.style.display = aba === 'entrar' ? 'flex' : 'none'
      cadastrar.style.display = aba === 'cadastrar' ? 'flex' : 'none'
      tabEntrar.classList.toggle('active', aba === 'entrar')
      tabCadastrar.classList.toggle('active', aba === 'cadastrar')
    }
  </script>

</body>
</html>
