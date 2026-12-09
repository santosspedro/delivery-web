<?php
require_once __DIR__ . '/../config/app.php';

$usuario = exigirCliente();
$sacola = carrinhoDetalhado();

if (empty($sacola['itens'])) {
  redirecionar('carrinho.php');
}

$restaurante = $sacola['restaurante'];
$qtdItens = array_sum(array_column($sacola['itens'], 'quantidade'));
$erroCheckout = $_GET['erro'] ?? '';

$raiz = '../';
$tituloPagina = 'Checkout | Delivery';
$topbar = 'FINALIZAR PEDIDO — ' . strtoupper($usuario['nome']);
$cssExtras = ['checkout.css'];
require __DIR__ . '/../includes/header.php';
?>

  <!-- steps (bolinhas na parte de cima) -->
  <div class="progress-bar">
    <div class="progress-inner">
      <div class="step active" id="step1" onclick="goToStep(1)">
        <div class="step-num"><span>1</span></div>
        <div class="step-label">Sacola</div>
      </div>
      <div class="step-line"></div>
      <div class="step" id="step2" onclick="goToStep(2)">
        <div class="step-num"><span>2</span></div>
        <div class="step-label">Entrega</div>
      </div>
      <div class="step-line"></div>
      <div class="step" id="step3" onclick="goToStep(3)">
        <div class="step-num"><span>3</span></div>
        <div class="step-label">Pagamento</div>
      </div>
    </div>
  </div>

  <?php if ($erroCheckout !== ''): ?>
    <div class="container" style="padding-bottom: 0;">
      <p class="msg msg-error"><?php echo e($erroCheckout); ?></p>
    </div>
  <?php endif; ?>

  <form id="checkout-form" action="salvar_pedido.php" method="POST">
    <div class="checkout-layout">
      <div class="panels-container">

        <!-- 1 sacola -->
        <div class="panel active" id="panel1">
          <h2 class="panel-title">Sua Sacola — <?php echo e($restaurante['nome']); ?></h2>

          <?php foreach ($sacola['itens'] as $item): ?>
            <div class="cart-item">
              <div class="cart-img">
                <?php if (!empty($item['imagem'])): ?>
                  <img src="<?php echo e(urlImagem($item['imagem'], $raiz)); ?>" alt="<?php echo e($item['nome']); ?>">
                <?php else: ?>
                  ITEM
                <?php endif; ?>
              </div>
              <div class="cart-info">
                <div class="cart-brand"><?php echo e($restaurante['nome']); ?></div>
                <div class="cart-name"><?php echo e($item['nome']); ?></div>
                <div class="cart-details">Unitário: <?php echo moeda($item['preco']); ?></div>
                <div class="cart-qty-price">
                  <div class="qty-num">Qtd: <?php echo $item['quantidade']; ?></div>
                  <div class="cart-price"><?php echo moeda($item['total']); ?></div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>

          <a href="carrinho.php" class="btn-checkout-secondary">Alterar itens da sacola</a>

          <button type="button" class="btn-checkout-primary" onclick="goToStep(2)">Continuar para Entrega</button>
          <a href="cardapio.php?id_restaurante=<?php echo (int)$restaurante['id']; ?>" class="btn-checkout-secondary">← Continuar Comprando</a>
        </div>

        <!-- 2 endereço -->
        <div class="panel" id="panel2">
          <button type="button" class="btn-back" onclick="goToStep(1)">← Voltar para Sacola</button>
          <h2 class="panel-title">Endereço de Entrega</h2>

          <div class="address-list" id="address-list"></div>

          <button type="button" class="btn-add-address" onclick="openModal()">
            <span>+</span> Cadastrar Novo Endereço
          </button>">">
          <input type="hidden" name="addr_alias" id="hidden-alias">
          <input type="hidden" name="addr_cep" id="hidden-cep">
          <input type="hidden" name="addr_street" id="hidden-street">
          <input type="hidden" name="addr_number" id="hidden-number">
          <input type="hidden" name="addr_bairro" id="hidden-bairro">
          <input type="hidden" name="addr_city" id="hidden-city">
          <input type="hidden" name="addr_state" id="hidden-state">

          <div class="shipping-section" id="shipping-section" style="display:none;">
            <div class="section-subtitle">Opção de Entrega</div>
            <div class="shipping-option selected">
              <div class="shipping-radio"></div>
              <div class="shipping-info">
                <div class="shipping-name">Entrega Padrão</div>
                <div class="shipping-desc">Entrega rápida no endereço selecionado</div>
              </div>
              <div class="shipping-price">
                <?php echo textoTaxa($sacola['taxa']); ?>
              </div>
            </div>
          </div>

          <button type="button" class="btn-checkout-primary" id="btn-continue-payment" style="display:none;" onclick="goToStep(3)">
            Continuar para Pagamento
          </button>
        </div>

        <!--3 pagamento -->
        <div class="panel" id="panel3">
          <button type="button" class="btn-back" onclick="goToStep(2)">← Voltar para Entrega</button>
          <h2 class="panel-title">Forma de Pagamento</h2>

          <input type="hidden" name="payment_method" id="payment-method-input" value="card">

          <div class="payment-methods">
            <div class="payment-option selected" id="pay-card" onclick="selectPayment('card')">
              <div class="payment-header">
                <div class="payment-radio"></div>
                <div class="payment-label">Cartão de Crédito</div>
              </div>
              <div class="payment-body">
                <div class="card-form">
                  <div class="card-preview">
                    <div class="card-chip"></div>
                    <div class="preview-number" id="preview-number">•••• •••• •••• ••••</div>
                    <div class="card-meta">
                      <div>
                        <div class="meta-label">Titular</div>
                        <div class="meta-value" id="preview-name">SEU NOME</div>
                      </div>
                      <div>
                        <div class="meta-label">Validade</div>
                        <div class="meta-value" id="preview-expiry">MM/AA</div>
                      </div>
                    </div>
                  </div>

                  <div class="checkout-form-row full">
                    <div class="form-group">
                      <label class="form-label">Número do Cartão</label>
                      <input class="form-input" type="text" id="card-number" placeholder="0000 0000 0000 0000" maxlength="19">
                    </div>
                  </div>

                  <div class="checkout-form-row full">
                    <div class="form-group">
                      <label class="form-label">Nome no Cartão</label>
                      <input class="form-input" type="text" id="card-name" placeholder="Como está impresso no cartão">
                    </div>
                  </div>

                  <div class="checkout-form-row">
                    <div class="form-group">
                      <label class="form-label">Validade</label>
                      <input class="form-input" type="text" id="card-expiry" placeholder="MM/AA" maxlength="5">
                    </div>
                    <div class="form-group">
                      <label class="form-label">CVV</label>
                      <input class="form-input" type="text" id="card-cvv" placeholder="•••" maxlength="4">
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="payment-option" id="pay-pix" onclick="selectPayment('pix')">
              <div class="payment-header">
                <div class="payment-radio"></div>
                <div class="payment-label">Pix</div>
              </div>
              <div class="payment-body">
                <div class="pix-info">
                  <p>O código Pix será gerado após a finalização do pedido. O pagamento é aprovado instantaneamente.</p>
                </div>
              </div>
            </div>

            <div class="payment-option" id="pay-cash" onclick="selectPayment('cash')">
              <div class="payment-header">
                <div class="payment-radio"></div>
                <div class="payment-label">Dinheiro</div>
              </div>
              <div class="payment-body">
                <div class="form-group">
                  <label class="form-label">Troco para quanto? (Opcional)</label>
                  <input class="form-input" type="text" name="troco_para" placeholder="Ex: R$ 100,00">
                </div>
              </div>
            </div>
          </div>

          <button type="submit" class="btn-checkout-primary">Finalizar Compra</button>
        </div>
      </div>

      <!-- resumo do pedido -->
      <div class="order-summary">
        <h3 class="summary-title">Resumo do Pedido</h3>
        <div class="summary-line">
          <span>Subtotal</span>
          <span id="subtotal-val"><?php echo moeda($sacola['subtotal']); ?></span>
        </div>
        <div class="summary-line">
          <span>Taxa de entrega</span>
          <span id="shipping-val"><?php echo textoTaxa($sacola['taxa']); ?></span>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-line total">
          <span>Total</span>
          <span id="total-val"><?php echo moeda($sacola['total']); ?></span>
        </div>
      </div>
    </div>
  </form>

  <!-- endereço -->
  <div class="modal-overlay" id="modal-address">
    <div class="modal">
      <div class="modal-header">
        <h3>Cadastrar Endereço</h3>
        <button type="button" class="close-modal" onclick="closeModal()">✕</button>
      </div>
      <div id="address-form">
        <div class="modal-form-group">
          <label class="modal-form-label">Identificação (Ex: Casa, Trabalho)</label>
          <input class="modal-form-input" type="text" id="addr-alias" placeholder="Ex: Minha Casa">
        </div>
        <div class="modal-form-group">
          <label class="modal-form-label">CEP</label>
          <input class="modal-form-input" type="text" id="addr-cep" placeholder="00000-000" maxlength="9">
          <small id="cep-status" style="display:block; margin-top:4px; font-size:12px;"></small>
        </div>
        <div class="modal-form-group">
          <label class="modal-form-label">Logradouro (Rua/Avenida)</label>
          <input class="modal-form-input" type="text" id="addr-street" placeholder="Rua...">
        </div>
        <div class="modal-two-col">
          <div class="modal-form-group">
            <label class="modal-form-label">Número</label>
            <input class="modal-form-input" type="text" id="addr-number">
          </div>
          <div class="modal-form-group">
            <label class="modal-form-label">Bairro</label>
            <input class="modal-form-input" type="text" id="addr-bairro">
          </div>
        </div>
        <div class="modal-two-col">
          <div class="modal-form-group">
            <label class="modal-form-label">Cidade</label>
            <input class="modal-form-input" type="text" id="addr-city">
          </div>
          <div class="modal-form-group">
            <label class="modal-form-label">Estado</label>
            <input class="modal-form-input" type="text" id="addr-state" maxlength="2" placeholder="UF">
          </div>
        </div>
        <button type="button" class="btn-save-address" onclick="saveAddress()">Salvar Endereço</button>
      </div>
    </div>
  </div>

  <script>
    let currentStep = 1;
    const qtdItens = <?php echo (int)$qtdItens; ?>;

    let enderecosCadastrados = [];
    let enderecoSelecionadoIdx = -1;

    const cardNumberInput = document.getElementById('card-number');
    const cardNameInput = document.getElementById('card-name');
    const cardExpiryInput = document.getElementById('card-expiry');

    const previewNumber = document.getElementById('preview-number');
    const previewName = document.getElementById('preview-name');
    const previewExpiry = document.getElementById('preview-expiry');

    const cepInput = document.getElementById('addr-cep');
    const cepStatus = document.getElementById('cep-status');
    let ultimoCepConsultado = '';

    function escapeHtml(text) {
      const div = document.createElement('div');
      div.textContent = text;
      return div.innerHTML;
    }

    function setCepStatus(mensagem, cor = '#666') {
      if (!cepStatus) return;
      cepStatus.textContent = mensagem;
      cepStatus.style.color = cor;
    }

    function preencherCamposEndereco(dados) {
      const streetEl = document.getElementById('addr-street');
      const bairroEl = document.getElementById('addr-bairro');
      const cityEl = document.getElementById('addr-city');
      const stateEl = document.getElementById('addr-state');
      const numberEl = document.getElementById('addr-number');

      if (dados.logradouro) streetEl.value = dados.logradouro;
      if (dados.bairro) bairroEl.value = dados.bairro;
      if (dados.localidade) cityEl.value = dados.localidade;
      if (dados.uf) stateEl.value = dados.uf.toUpperCase();

      if (dados.logradouro) {
        numberEl.focus();
      } else {
        streetEl.focus();
      }
    }

    async function buscarCep(cepBruto) {
      const cepLimpo = cepBruto.replace(/\D/g, '');

      if (cepLimpo.length !== 8) {
        setCepStatus('');
        return;
      }

      if (cepLimpo === ultimoCepConsultado) {
        return;
      }

      ultimoCepConsultado = cepLimpo;
      setCepStatus('Buscando CEP...', '#555');

      try {
        const response = await fetch(`https://viacep.com.br/ws/${cepLimpo}/json/`);
        if (!response.ok) {
          throw new Error('Falha na requisição');
        }

        const data = await response.json();

        if (data.erro) {
          setCepStatus('CEP não encontrado. Preencha o endereço manualmente.', '#c0392b');
          return;
        }

        preencherCamposEndereco(data);
        setCepStatus('Endereço preenchido automaticamente.', '#1e8449');
      } catch (error) {
        setCepStatus('Não foi possível consultar o CEP agora. Preencha manualmente.', '#c0392b');
      }
    }

    if (cepInput) {
      cepInput.addEventListener('input', (e) => {
        let digitos = e.target.value.replace(/\D/g, '').substring(0, 8);
        if (digitos.length > 5) {
          digitos = digitos.substring(0, 5) + '-' + digitos.substring(5);
        }
        e.target.value = digitos;

        const apenasNumeros = digitos.replace(/\D/g, '');
        if (apenasNumeros.length === 8) {
          buscarCep(apenasNumeros);
        } else {
          ultimoCepConsultado = '';
          setCepStatus('');
        }
      });

      cepInput.addEventListener('blur', (e) => {
        buscarCep(e.target.value);
      });
    }

    function goToStep(step) {
      if (step === 2 && qtdItens === 0) {
        alert('Adicione pelo menos um item antes de continuar.');
        return;
      }
      if (step === 3 && !document.getElementById('hidden-street').value) {
        alert('Cadastre e selecione um endereço antes de ir para o pagamento.');
        return;
      }

      document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
      document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));

      document.getElementById(`panel${step}`).classList.add('active');
      document.getElementById(`step${step}`).classList.add('active');
      currentStep = step;
    }

    function aplicarEnderecoNosInputs(addr) {
      document.getElementById('hidden-alias').value = addr.alias;
      document.getElementById('hidden-cep').value = addr.cep;
      document.getElementById('hidden-street').value = addr.street;
      document.getElementById('hidden-number').value = addr.number;
      document.getElementById('hidden-bairro').value = addr.bairro;
      document.getElementById('hidden-city').value = addr.city;
      document.getElementById('hidden-state').value = addr.state;
    }

    function selecionarEndereco(idx) {
      if (!enderecosCadastrados[idx]) return;
      enderecoSelecionadoIdx = idx;
      aplicarEnderecoNosInputs(enderecosCadastrados[idx]);
      renderEnderecos();
    }

    function renderEnderecos() {
      const addressList = document.getElementById('address-list');
      if (!addressList) return;

      if (enderecosCadastrados.length === 0) {
        addressList.innerHTML = '';
        document.getElementById('shipping-section').style.display = 'none';
        document.getElementById('btn-continue-payment').style.display = 'none';
        return;
      }

      addressList.innerHTML = enderecosCadastrados.map((addr, idx) => {
        const selecionada = idx === enderecoSelecionadoIdx ? 'selected' : '';
        return `
          <div class="address-card ${selecionada}" onclick="selecionarEndereco(${idx})" style="cursor: pointer;">
            <div class="address-radio"></div>
            <div class="address-text">
              <div class="address-name">${escapeHtml(addr.alias)}</div>
              <div class="address-line">${escapeHtml(addr.street)}, ${escapeHtml(addr.number)} - ${escapeHtml(addr.bairro)}</div>
              <div class="address-line">${escapeHtml(addr.city)} / ${escapeHtml(addr.state)} • CEP ${escapeHtml(addr.cep)}</div>
            </div>
          </div>
        `;
      }).join('');

      document.getElementById('shipping-section').style.display = 'block';
      document.getElementById('btn-continue-payment').style.display = 'block';
    }

    function limparCamposModalEndereco() {
      document.getElementById('addr-alias').value = '';
      document.getElementById('addr-cep').value = '';
      document.getElementById('addr-street').value = '';
      document.getElementById('addr-number').value = '';
      document.getElementById('addr-bairro').value = '';
      document.getElementById('addr-city').value = '';
      document.getElementById('addr-state').value = '';
      ultimoCepConsultado = '';
      setCepStatus('');
    }

    function openModal() {
      limparCamposModalEndereco();
      document.getElementById('modal-address').classList.add('open');
    }

    function closeModal() {
      document.getElementById('modal-address').classList.remove('open');
    }

    function saveAddress() {
      const alias = document.getElementById('addr-alias').value.trim();
      const cep = document.getElementById('addr-cep').value.trim();
      const street = document.getElementById('addr-street').value.trim();
      const number = document.getElementById('addr-number').value.trim();
      const bairro = document.getElementById('addr-bairro').value.trim();
      const city = document.getElementById('addr-city').value.trim();
      const state = document.getElementById('addr-state').value.trim().toUpperCase();

      if (!alias || !street || !number || !bairro || !city || !state) {
        alert('Preencha todos os campos do endereço.');
        return;
      }

      const novoEndereco = { alias, cep, street, number, bairro, city, state };
      enderecosCadastrados.push(novoEndereco);
      enderecoSelecionadoIdx = enderecosCadastrados.length - 1;

      aplicarEnderecoNosInputs(novoEndereco);
      renderEnderecos();
      closeModal();
    }

    function selectPayment(type) {
      document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
      document.getElementById(`pay-${type}`).classList.add('selected');
      document.getElementById('payment-method-input').value = type;
    }

    if (cardNumberInput) {
      cardNumberInput.addEventListener('input', (e) => {
        let v = e.target.value.replace(/\D/g, '').replace(/(\d{4})(?=\d)/g, '$1 ');
        e.target.value = v;
        previewNumber.textContent = v || '•••• •••• •••• ••••';
      });
    }

    if (cardNameInput) {
      cardNameInput.addEventListener('input', (e) => {
        previewName.textContent = e.target.value.toUpperCase() || 'SEU NOME';
      });
    }

    if (cardExpiryInput) {
      cardExpiryInput.addEventListener('input', (e) => {
        let v = e.target.value.replace(/\D/g, '');
        if (v.length >= 2) {
          v = v.substring(0, 2) + '/' + v.substring(2, 4);
        }
        e.target.value = v;
        previewExpiry.textContent = v || 'MM/AA';
      });
    }

  </script>

<?php require __DIR__ . '/../includes/footer.php'; ?>