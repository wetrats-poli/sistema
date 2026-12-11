-- Limpa todo o histórico de PSE (tabela pse_2024), guardando antes uma cópia de segurança.
-- Rodar no phpMyAdmin, na aba SQL do banco do site. Rodar UMA vez.
--
-- Passo 1: cópia de segurança (cria a tabela pse_2024_backup_2026_12 com tudo o que existe hoje).
CREATE TABLE pse_2024_backup_2026_12 LIKE pse_2024;
INSERT INTO pse_2024_backup_2026_12 SELECT * FROM pse_2024;

-- Passo 2: confira que os dois números são iguais antes de seguir.
SELECT
  (SELECT COUNT(*) FROM pse_2024) AS linhas_originais,
  (SELECT COUNT(*) FROM pse_2024_backup_2026_12) AS linhas_no_backup;

-- Passo 3: apaga o histórico. A partir daqui o sistema começa do zero.
-- (Se precisar voltar atrás: INSERT INTO pse_2024 SELECT * FROM pse_2024_backup_2026_12;)
DELETE FROM pse_2024;
