<?php

// Configuração central do MIRAai — constantes lidas por toda a app
// (Database, OpenAIClient, OllamaClient, import_manual.php, etc.).
// Não faz sentido versionar este ficheiro com a chave da OpenAI preenchida;
// se for para partilhar/subir o projeto, tirar a chave daqui e usar variável
// de ambiente ou um config.local.php fora do git.

// Base de dados (XAMPP por defeito: root sem password)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'mirai');
define('DB_USER', 'root');
define('DB_PASS', '');

// Ollama (LLM local)
define('OLLAMA_BASE', 'http://127.0.0.1:11434');
define('OLLAMA_MODEL', 'qwen2.5:3b');

// Modelo de embeddings (RAG semântico).
// nomic-embed-text é leve (~270 MB) e funciona PT/EN razoavelmente.
// Para melhor multilingue, troca por 'bge-m3' (1.2 GB) ou 'granite-embedding:278m'.
define('OLLAMA_EMBED_MODEL', 'nomic-embed-text');

// Caminho do manual oficial (DOCX) usado pelo import_manual.php
define('MANUAL_PATH', __DIR__ . '/../storage/MIRAnet - Users Manual - English - version 202602_edit.docx');

// OpenAI (alternativa ao Ollama — opcional). Deixa em branco se não usares.
define('OPENAI_API_KEY', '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');
define('OPENAI_MODEL', 'gpt-4o-mini');
