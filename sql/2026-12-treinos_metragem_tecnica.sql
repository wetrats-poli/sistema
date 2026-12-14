-- Metragem por tipo de nado/material (Crawl, Estilo, Livre, Braço, Perna, PQD, PP, Palmar)
-- de cada treino, uma linha por grupo (grupo 1 = tabela `treinos`, grupo 2 = `treinos_grupo2`).
-- O site cria esta tabela sozinho no primeiro uso; rodar no phpMyAdmin é opcional (deixa pronto antes).
CREATE TABLE IF NOT EXISTS `treinos_metragem_tecnica` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `id_treino` INT NOT NULL,
  `grupo` TINYINT NOT NULL DEFAULT 1,
  `crawl` INT NOT NULL DEFAULT 0,
  `estilo` INT NOT NULL DEFAULT 0,
  `livre` INT NOT NULL DEFAULT 0,
  `braco` INT NOT NULL DEFAULT 0,
  `perna` INT NOT NULL DEFAULT 0,
  `pqd` INT NOT NULL DEFAULT 0,
  `pp` INT NOT NULL DEFAULT 0,
  `palmar` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_treino_grupo` (`id_treino`, `grupo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
