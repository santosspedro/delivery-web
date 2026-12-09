USE delivery_web;

ALTER TABLE usuarios
  CHANGE COLUMN tipo_perfil tipo ENUM('cliente', 'lojista') NOT NULL;

ALTER TABLE restaurantes
  ADD CONSTRAINT uq_restaurantes_usuario UNIQUE (usuario_id);

ALTER TABLE produtos
  ADD COLUMN categoria VARCHAR(80) NOT NULL AFTER preco;
