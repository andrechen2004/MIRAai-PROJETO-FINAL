-- Migração: adiciona coluna embedding (vetor JSON) à tabela manual_sections.
-- Executar UMA VEZ no phpMyAdmin > base "mirai" > SQL.
-- Depois disto tens de re-correr `php src/import_manual.php` para popular os vetores.

USE mirai;

ALTER TABLE manual_sections
    ADD COLUMN embedding LONGTEXT NULL AFTER content;

-- Limpa eventuais embeddings antigos (caso a coluna já existisse com valores inválidos).
UPDATE manual_sections SET embedding = NULL;
