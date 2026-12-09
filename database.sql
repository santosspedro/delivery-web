-- Banco de dados do Delivery Web (instalação nova).
-- Importe este arquivo no phpMyAdmin (aba "Importar") ou rode no terminal:
--   mysql -u root < database.sql

CREATE DATABASE IF NOT EXISTS delivery_web
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE delivery_web;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  tipo ENUM('cliente', 'lojista') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Cada lojista tem no máximo uma loja (usuario_id UNIQUE).
CREATE TABLE IF NOT EXISTS restaurantes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL UNIQUE,
  nome VARCHAR(120) NOT NULL,
  categoria VARCHAR(80) NOT NULL,
  taxa_entrega DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  imagem VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_restaurantes_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- "ativo" = 0 significa produto excluído do cardápio. Ele continua na tabela
-- para não quebrar o histórico de pedidos que já o incluíram.
CREATE TABLE IF NOT EXISTS produtos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  restaurante_id INT UNSIGNED NOT NULL,
  nome VARCHAR(120) NOT NULL,
  descricao TEXT DEFAULT NULL,
  preco DECIMAL(10, 2) NOT NULL,
  categoria VARCHAR(80) NOT NULL,
  imagem VARCHAR(255) DEFAULT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_produtos_restaurante
    FOREIGN KEY (restaurante_id) REFERENCES restaurantes(id)
);

CREATE TABLE IF NOT EXISTS pedidos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT UNSIGNED NOT NULL,
  restaurante_id INT UNSIGNED NOT NULL,
  status ENUM('pendente', 'em_preparo', 'saiu_para_entrega', 'entregue', 'cancelado')
    NOT NULL DEFAULT 'pendente',
  forma_pagamento ENUM('card', 'pix', 'cash') NOT NULL,
  troco_para VARCHAR(30) DEFAULT NULL,
  subtotal DECIMAL(10, 2) NOT NULL,
  taxa_entrega DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  total DECIMAL(10, 2) NOT NULL,
  end_alias VARCHAR(60) DEFAULT NULL,
  end_cep VARCHAR(9) DEFAULT NULL,
  end_rua VARCHAR(150) NOT NULL,
  end_numero VARCHAR(20) NOT NULL,
  end_bairro VARCHAR(100) NOT NULL,
  end_cidade VARCHAR(100) NOT NULL,
  end_estado CHAR(2) NOT NULL,
  nota TINYINT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pedidos_cliente
    FOREIGN KEY (cliente_id) REFERENCES usuarios(id),
  CONSTRAINT fk_pedidos_restaurante
    FOREIGN KEY (restaurante_id) REFERENCES restaurantes(id)
);

-- nome_produto guarda o nome na hora da compra (histórico não muda se o lojista renomear).
CREATE TABLE IF NOT EXISTS itens_pedido (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT UNSIGNED NOT NULL,
  produto_id INT UNSIGNED NOT NULL,
  nome_produto VARCHAR(120) NOT NULL,
  quantidade INT UNSIGNED NOT NULL,
  preco_unitario DECIMAL(10, 2) NOT NULL,
  CONSTRAINT fk_itens_pedido
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
  CONSTRAINT fk_itens_produto
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);
