# Delivery Web

Marketplace de delivery em PHP + MySQL (XAMPP). Clientes pedem; lojistas cadastram a loja,
montam o cardápio e acompanham os pedidos recebidos.

## Como rodar

1. Copie a pasta do projeto para `htdocs` (ex.: `C:\xampp\htdocs\delivery-web`).
2. Ligue **Apache** e **MySQL** no painel do XAMPP.
3. No phpMyAdmin, aba **Importar**, envie o `database.sql`.
   - Já tem o banco antigo com contas criadas? Importe o `migracao.sql` no lugar (mantém os usuários).
4. Abra `http://localhost/delivery-web/`.

A conexão tenta as portas 3306 e 3307 sozinha (`config/conexao.php`). Se o seu MySQL usa outra porta,
acrescente-a na lista `$portas`. Requer PHP 7.3 ou superior.

## Teste rápido do fluxo completo

1. **Criar conta** como *Lojista* → cadastrar o restaurante → adicionar pratos ao cardápio.
2. Sair, **criar conta** como *Cliente* → escolher o restaurante na vitrine → adicionar à sacola → checkout.
3. Entrar de novo como o lojista → **Pedidos Recebidos** → avançar o status do pedido.
4. Entrar como o cliente → **Meus Pedidos** → acompanhar o status e, depois de entregue, avaliar.

## Estrutura

```
index.php                  vitrine pública (busca e filtro por categoria)
database.sql               banco novo (instalação limpa)
migracao.sql               atualiza o banco antigo sem perder usuários
config/
  app.php                  inclui todos os módulos (as páginas só incluem este)
  conexao.php              conexão PDO
  helpers.php              e(), moeda(), upload de imagem, campo de categoria "Outros"
  auth.php                 login por sessão PHP e exigirLogin/Cliente/Lojista
  catalogo.php             restaurantes e produtos
  carrinho.php             sacola (na sessão; preços sempre lidos do banco)
  pedidos.php              gravar pedidos, status, avaliação, consultas
  vitrine.php              busca e filtros da vitrine
includes/
  header.php, footer.php   layout padrão de todas as páginas
pages/
  login.php                entrar e criar conta
  cardapio.php             cardápio público de um restaurante (?id_restaurante=X)
  carrinho.php, checkout.php, salvar_pedido.php, sucesso.php
  meus_pedidos.php         histórico e acompanhamento do cliente
  cadastrar_restaurante.php, gerenciar_cardapio.php, pedidos_recebidos.php   (lojista)
css/                       estilos
midia/                     imagens enviadas (criada automaticamente)
```
