-- Migração do banco ANTIGO (o do database.sql original) para o novo,
-- mantendo os usuários já cadastrados. Rode UMA vez só.
-- As tabelas pedidos/itens_pedido nunca foram usadas pelo sistema antigo
-- (os pedidos ficavam em cookie), por isso podem ser recriadas.

USE delivery_web;

DROP TABLE IF EXISTS itens_pedido;
DROP TABLE IF EXISTS pedidos;

ALTER TABLE produtos
  ADD COLUMN ativo TINYINT(1) NOT NULL DEFAULT 1 AFTER imagem;

CREATE TABLE pedidos (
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

CREATE TABLE itens_pedido (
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
