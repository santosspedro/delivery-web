<?php
require_once __DIR__ . '/../config/app.php';

if (isset($_GET['sair'])) {
  sairUsuario();
  redirecionar('login.php');
}

$usuarioAtual = obterUsuarioLogado();
if ($usuarioAtual) {
  redirecionar(destinoPosLogin($usuarioAtual['tipo']));
}

$abaAtiva = ($_POST['acao'] ?? 'entrar') === 'cadastrar' ? 'cadastrar' : 'entrar';
$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = strtolower(trim($_POST['email'] ?? ''));
  $senha = $_POST['senha'] ?? '';

  if ($abaAtiva === 'entrar') {
    $usuarioEncontrado = buscarUsuarioPorEmail($email);

    if (!$usuarioEncontrado || !password_verify($senha, $usuarioEncontrado['senha'])) {
      $mensagemErro = 'E-mail ou senha incorretos.';
    } else {
      entrarUsuario($usuarioEncontrado['id']);
      redirecionar(destinoPosLogin($usuarioEncontrado['tipo']));
    }
  } else {
    $nome = trim($_POST['nome'] ?? '');
    $tipo = ($_POST['tipo'] ?? '') === 'lojista' ? 'lojista' : 'cliente';

    if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 4) {
      $mensagemErro = 'Preencha nome, e-mail válido e senha (mínimo 4 caracteres).';
    } elseif (buscarUsuarioPorEmail($email)) {
      $mensagemErro = 'Este e-mail já possui uma conta cadastrada.';
    } else {
      entrarUsuario(criarUsuario($nome, $email, $senha, $tipo));
      redirecionar($tipo === 'lojista' ? 'cadastrar_restaurante.php' : destinoPosLogin($tipo));
    }
  }
}

$raiz = '../';
$tituloPagina = 'Acesso | Delivery';
$topbar = 'SISTEMA DE DELIVERY';
$usuario = null;
$mostrarNav = false;
require __DIR__ . '/../includes/header.php';
?>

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
        <p class="msg msg-error"><?php echo e($mensagemErro); ?></p>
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

<?php require __DIR__ . '/../includes/footer.php'; ?>
