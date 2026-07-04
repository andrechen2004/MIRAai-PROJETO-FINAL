# MIRAai

MIRAai is a RAG (Retrieval-Augmented Generation) chat assistant built in PHP. It answers user questions about the **MIRAnet** platform (a GNSS station management system) by searching a knowledge base derived from the official user manual and generating natural-language answers with a local or cloud LLM.

The assistant can be embedded as a floating chat widget on any back-office page (Station, Quality Control, Users, Settings, ...) and is aware of the page/section the user is currently viewing, so it can prioritize relevant parts of the manual when answering.

## Features

- **Chat interface** (`public/index.php`) with streaming responses (`public/stream.php`) rendered as Markdown.
- **Manual search / retrieval** (`src/ManualSearch.php`) combining keyword matching (with section boosting) and semantic search over embeddings.
- **Pluggable LLM backends**:
  - `src/OllamaClient.php` — local LLM via [Ollama](https://ollama.com/) (e.g. `qwen2.5:3b`) plus a local embedding model (e.g. `nomic-embed-text`) for semantic search.
  - `src/OpenAIClient.php` — optional cloud alternative using the OpenAI API (e.g. `gpt-4o-mini`).
- **Manual import tool** (`src/import_manual.php` + `src/DocxReader.php`) that parses the official `.docx` user manual and loads it into the `manual_sections` MySQL table, including generating embeddings.
- **Benchmark & evaluation tooling** (`public/benchmark.php`, `public/eval.php`, `public/eval_run.php`, `src/BenchmarkLogger.php`, `data/ground_truth.json`) to measure answer quality against a ground-truth question set and log feedback ratings.
- **Multi-language UI** (`src/Lang.php`) with translated interface strings (English, Portuguese, Spanish, French, German, Chinese).
- Mock back-office pages (`public/station.php`, `public/users.php`, `public/quality.php`) used to demonstrate the chat widget in context.

## Tech stack

- **Backend**: PHP (PDO/MySQL)
- **Database**: MySQL (schema in `sql/`)
- **LLM backends**: [Ollama](https://ollama.com/) (local) and/or [OpenAI API](https://platform.openai.com/) (cloud)
- **Frontend**: Vanilla HTML/CSS/JS, [marked.js](https://marked.js.org/) for Markdown rendering

## Folder structure

```
MIRAai/
├── config/
│   └── config.php            # Database, Ollama and OpenAI configuration constants
├── data/
│   └── ground_truth.json    # Evaluation question/answer set used by eval.php
├── public/                  # Web root — point your server here
│   ├── index.php            # Main chat assistant page
│   ├── stream.php           # Streaming endpoint that answers questions
│   ├── search.php           # Manual search endpoint
│   ├── benchmark.php        # Benchmark runner UI
│   ├── eval.php / eval_run.php  # Evaluation UI and runner against ground_truth.json
│   ├── feedback.php / rate.php  # Endpoints to record user feedback on answers
│   ├── check.php             # System/environment health check page
│   ├── station.php / users.php / quality.php  # Mock back-office pages hosting the chat widget
│   ├── includes/            # Shared partials (top navigation, chat widget launcher)
│   └── assets/style.css     # Stylesheet
├── src/                     # Core application classes
│   ├── Database.php         # PDO connection wrapper
│   ├── ManualSearch.php      # Keyword + semantic search over the manual
│   ├── OllamaClient.php      # Local LLM client (generation + embeddings)
│   ├── OpenAIClient.php      # OpenAI API client (optional)
│   ├── DocxReader.php        # Parses the .docx manual into sections
│   ├── import_manual.php     # CLI script to (re)import the manual into MySQL
│   ├── BenchmarkLogger.php   # CSV logging for benchmark/feedback runs
│   ├── Markdown.php          # Minimal Markdown-to-HTML renderer
│   └── Lang.php              # UI translations and language handling
├── sql/
│   ├── init.sql                    # Base schema + seed data
│   ├── add_embeddings.sql          # Migration adding the embedding column
│   └── add_excerpt_template.sql    # Template for adding new manual excerpts
└── storage/
    └── MIRAnet - Users Manual - ...docx   # Source manual used by import_manual.php
```

## Setup

1. **Requirements**: PHP 8+, MySQL, and (optionally) [Ollama](https://ollama.com/) running locally and/or an OpenAI API key.

2. **Configuration**: edit `config/config.php` directly with your own values:
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` — MySQL credentials (defaults match a local XAMPP install).
   - `OLLAMA_BASE`, `OLLAMA_MODEL`, `OLLAMA_EMBED_MODEL` — local LLM/embedding settings, if using Ollama.
   - `OPENAI_API_KEY`, `OPENAI_MODEL` — only needed if you want to use OpenAI instead of/alongside Ollama. Get a key at https://platform.openai.com/api-keys.
   - `MANUAL_PATH` — path to the source `.docx` manual (defaults to the file already in `storage/`).

3. **Database**: create the schema and seed data by importing `sql/init.sql` into MySQL, e.g. via phpMyAdmin or the CLI:
   ```
   mysql -u root < sql/init.sql
   ```
   This already creates the `embedding` column, so on a fresh install you don't need anything else.
   `sql/add_embeddings.sql` is only for upgrading a database created *before* the `embedding` column existed — don't run it after `init.sql`, it will fail with "Duplicate column name".
   `sql/add_excerpt_template.sql` is a template for adding further manual excerpts manually, if needed.

4. **Import the manual** (populates `manual_sections`, including embeddings, from the `.docx` file):
   ```
   php src/import_manual.php
   ```

5. **Run the app**: serve the `public/` folder with PHP/XAMPP (e.g. place the project in `htdocs/` and browse to `http://localhost/MIRAai/public/`), or use the built-in server for local testing:
   ```
   php -S localhost:8000 -t public
   ```

6. **(Optional) Benchmark/evaluate**: visit `public/benchmark.php` or `public/eval.php` to run the assistant against the questions in `data/ground_truth.json` and inspect answer quality.

## Notes

- `config/config.php` holds real credentials (DB password, OpenAI API key) directly — be careful before sharing or publishing this project as-is. Runtime log files (`storage/benchmark_log.csv`, `storage/feedback_log.csv`) are generated automatically on first use.
- This project was built as a university assignment.
