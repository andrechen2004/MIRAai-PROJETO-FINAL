-- Copia este ficheiro, altera o nome (ex.: add_calibracao.sql) e preenche só com texto
-- que exista mesmo no manual oficial (exportado do Word/PDF). Depois executa no MySQL.

USE mirai;

INSERT INTO manual_sections (section_name, subsection_name, content)
VALUES
(
    'Station',
    'Nome da subsecção (como no manual)',
    'Cola aqui o parágrafo completo em inglês ou português, tal como no documento fonte.'
);

-- section_name deve coincidir com as opções do site: Station | Quality Control | Users | Settings
