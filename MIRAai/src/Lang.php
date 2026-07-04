<?php

declare(strict_types=1);

/**
 * Sistema de internacionalização (i18n) do MIRAai.
 * Uso:  Lang::init();   // no topo de cada página
 *       Lang::t('key')  // devolve o texto na língua ativa
 *       Lang::current() // devolve o código da língua ativa (ex: 'pt')
 */
class Lang
{
    private static string $current = 'en';

    private static array $strings = [

        // ── Inglês (padrão) ───────────────────────────────────────────────
        'en' => [
            // Nav
            'nav_assistant'   => 'Assistant',
            'nav_benchmark'   => 'Benchmark',
            'nav_eval'        => 'Evaluation',
            'nav_status'      => 'System Status',

            // Index
            'hero_title'      => 'How can we help you?',
            'hero_sub'        => 'Ask your question and the assistant will answer based on the manual.',
            'context_label'   => 'Answering in context:',
            'lang_label'      => 'Language',
            'question_label'  => 'Your question',
            'question_ph'     => 'e.g. How do I configure the communication port for a station?',
            'submit_btn'      => 'Get answer',

            // Search result
            'your_question'   => 'Your question',
            'answer_title'    => 'Answer (AI)',
            'feedback_label'  => 'Was this answer helpful?',
            'feedback_yes'    => '👍 Yes',
            'feedback_no'     => '👎 No',
            'feedback_saved_yes' => '✓ Thank you for your feedback!',
            'feedback_saved_no'  => '✓ Feedback recorded.',
            'back_btn'        => '← New question',
            'footer_text'     => 'MIRAai.net — assistant powered by the official manual',
            'footer_status'   => 'System Status',

            // Errors
            'manual_empty'    => 'The manual has not been imported yet. Go to import.php.',
            'error_server'    => 'Server error',
            'error_hint'      => 'If it mentions SQLSTATE or Access denied, start MySQL in XAMPP.',

            // Chat UI
            'chat_placeholder'  => 'Ask a question about MIRAnet…',
            'chat_send'         => 'Send',
            'chat_thinking'     => 'Thinking…',
            'chat_empty_state'  => 'Ask anything about MIRAnet — the complete manual is available.',
            'chat_you'          => 'You',
            'chat_assistant'    => 'MIRAai',
            'chat_new'          => 'New chat',
            'chat_error'        => 'An error occurred. Please try again.',
            'chat_no_api'       => '⚠ OPENAI_API_KEY is not configured.',
            'chat_s1'           => 'What is MIRACaster?',
            'chat_s2'           => 'How to add a mountpoint?',
            'chat_s3'           => 'What is quarantine?',
            'chat_s4'           => 'How to request a user account?',

            // Benchmark
            'bench_title'           => 'LLM Model Benchmark',
            'bench_subtitle'        => 'Test the same question across multiple models and compare response times and quality.',
            'bench_question_sec'    => 'Question',
            'bench_question_label'  => 'Test question',
            'bench_question_ph'     => 'e.g. What receiver file extensions are supported?',
            'bench_section_label'   => 'Page context',
            'bench_section_opt'     => '(optional)',
            'bench_section_ph'      => 'e.g. Station > Equipment Information',
            'bench_presets_label'   => 'Preset questions',
            'bench_models_sec'      => 'Models to test',
            'bench_requires_api'    => '— requires API key',
            'bench_free'            => '— free',
            'bench_run_btn'         => '▶ Run Benchmark',
            'bench_processing'      => 'Processing…',
            'bench_results_title'   => 'Results',
            'bench_retrieval'       => 'retrieval:',
            'bench_generation'      => 'generation:',
            'bench_total'           => 'total:',
            'bench_nd'              => 'n/a',
            'bench_tokens'          => 'tokens:',
            'bench_search_mode'     => 'Search mode:',
            'bench_chunks_used'     => 'excerpt(s) used as context.',
            'bench_translated_q'    => 'Translated question:',
            'bench_debug_chunks'    => '🔍 View chunks retrieved by RAG (debug)',
            'bench_rating_label'    => 'Was this answer helpful?',
            'bench_rating_saved'    => '✓ Rating saved',
            'bench_quality_title'   => 'Response quality by model',
            'bench_quality_rated'   => 'rated',
            'bench_history_title'   => 'Test history',
            'bench_download_csv'    => '⬇ Download CSV',
            'bench_clear_log'       => '🗑 Clear log',
            'bench_clear_confirm'   => 'Delete all benchmark history?',
            'bench_no_results'      => 'No results yet. Run the first benchmark above.',
            'bench_no_api'          => '⚠ OPENAI_API_KEY is not defined in config.php. OpenAI models will return errors.',
            'bench_err_empty_q'     => 'Write a question before running the benchmark.',
            'bench_err_no_models'   => 'Select at least one model.',
            'bench_err_retrieval'   => 'Retrieval error: ',
            'bench_back'            => '← Back to assistant',
            'bench_th_datetime'     => 'Date/Time',
            'bench_th_model'        => 'Model',
            'bench_th_search'       => 'Search',
            'bench_th_retrieval'    => 'Retrieval',
            'bench_th_generation'   => 'Generation',
            'bench_th_total'        => 'Total',
            'bench_th_tokens'       => 'Tokens',
            'bench_th_question'     => 'Question',
            'bench_th_answer'       => 'Answer (preview)',
            'bench_th_rating'       => 'Rating',
            'bench_n_results'       => 'result(s) saved',
            'bench_logfile'         => 'File:',
        ],

        // ── Português ─────────────────────────────────────────────────────
        'pt' => [
            'nav_assistant'   => 'Assistente',
            'nav_benchmark'   => 'Benchmark',
            'nav_eval'        => 'Avaliação',
            'nav_status'      => 'Estado do Sistema',

            'hero_title'      => 'Em que podemos ajudar?',
            'hero_sub'        => 'Descreva a sua dúvida e o assistente responde com base no manual.',
            'context_label'   => 'A responder no contexto:',
            'lang_label'      => 'Língua',
            'question_label'  => 'A sua pergunta',
            'question_ph'     => 'Ex.: Como configuro a porta de comunicação de uma estação?',
            'submit_btn'      => 'Obter resposta',

            'your_question'   => 'A sua pergunta',
            'answer_title'    => 'Resposta (IA)',
            'feedback_label'  => 'Esta resposta foi útil?',
            'feedback_yes'    => '👍 Sim',
            'feedback_no'     => '👎 Não',
            'feedback_saved_yes' => '✓ Obrigado pelo feedback!',
            'feedback_saved_no'  => '✓ Feedback registado.',
            'back_btn'        => '← Nova pergunta',
            'footer_text'     => 'MIRAai.net — assistente alimentado pelo manual oficial',
            'footer_status'   => 'Estado do sistema',

            'manual_empty'    => 'O manual ainda não foi importado. Vai a import.php.',
            'error_server'    => 'Erro no servidor',
            'error_hint'      => 'Se fala em SQLSTATE ou Access denied, arranca o MySQL no XAMPP.',

            // Chat UI
            'chat_placeholder'  => 'Faz uma pergunta sobre o MIRAnet…',
            'chat_send'         => 'Enviar',
            'chat_thinking'     => 'A pensar…',
            'chat_empty_state'  => 'Pergunta o que quiseres sobre o MIRAnet — o manual completo está disponível.',
            'chat_you'          => 'Tu',
            'chat_assistant'    => 'MIRAai',
            'chat_new'          => 'Nova conversa',
            'chat_error'        => 'Ocorreu um erro. Tenta novamente.',
            'chat_no_api'       => '⚠ OPENAI_API_KEY não está configurada.',
            'chat_s1'           => 'O que é o MIRACaster?',
            'chat_s2'           => 'Como adicionar um mountpoint?',
            'chat_s3'           => 'O que é a quarentena?',
            'chat_s4'           => 'Como solicitar uma conta de utilizador?',

            // Benchmark
            'bench_title'           => 'Benchmark de Modelos LLM',
            'bench_subtitle'        => 'Testa a mesma pergunta em vários modelos e compara tempos de resposta e qualidade.',
            'bench_question_sec'    => 'Pergunta',
            'bench_question_label'  => 'Pergunta de teste',
            'bench_question_ph'     => 'Ex.: What receiver file extensions are supported?',
            'bench_section_label'   => 'Contexto de página',
            'bench_section_opt'     => '(opcional)',
            'bench_section_ph'      => 'Ex.: Station > Equipment Information',
            'bench_presets_label'   => 'Perguntas predefinidas',
            'bench_models_sec'      => 'Modelos a testar',
            'bench_requires_api'    => '— requer API key',
            'bench_free'            => '— gratuito',
            'bench_run_btn'         => '▶ Correr Benchmark',
            'bench_processing'      => 'A processar…',
            'bench_results_title'   => 'Resultados',
            'bench_retrieval'       => 'retrieval:',
            'bench_generation'      => 'geração:',
            'bench_total'           => 'total:',
            'bench_nd'              => 'n/d',
            'bench_tokens'          => 'tokens:',
            'bench_search_mode'     => 'Modo de pesquisa:',
            'bench_chunks_used'     => 'excerto(s) usados como contexto.',
            'bench_translated_q'    => 'Pergunta traduzida:',
            'bench_debug_chunks'    => '🔍 Ver chunks recuperados pelo RAG (debug)',
            'bench_rating_label'    => 'Esta resposta foi útil?',
            'bench_rating_saved'    => '✓ Avaliação guardada',
            'bench_quality_title'   => 'Qualidade das respostas por modelo',
            'bench_quality_rated'   => 'avaliadas',
            'bench_history_title'   => 'Histórico de testes',
            'bench_download_csv'    => '⬇ Download CSV',
            'bench_clear_log'       => '🗑 Limpar log',
            'bench_clear_confirm'   => 'Apagar todo o histórico de benchmark?',
            'bench_no_results'      => 'Ainda não há resultados guardados. Corre o primeiro benchmark acima.',
            'bench_no_api'          => '⚠ OPENAI_API_KEY não está definida em config.php. Os modelos OpenAI vão devolver erro.',
            'bench_err_empty_q'     => 'Escreve uma pergunta antes de correr o benchmark.',
            'bench_err_no_models'   => 'Seleciona pelo menos um modelo.',
            'bench_err_retrieval'   => 'Erro no retrieval: ',
            'bench_back'            => '← Voltar ao assistente',
            'bench_th_datetime'     => 'Data/Hora',
            'bench_th_model'        => 'Modelo',
            'bench_th_search'       => 'Pesquisa',
            'bench_th_retrieval'    => 'Retrieval',
            'bench_th_generation'   => 'Geração',
            'bench_th_total'        => 'Total',
            'bench_th_tokens'       => 'Tokens',
            'bench_th_question'     => 'Pergunta',
            'bench_th_answer'       => 'Resposta (preview)',
            'bench_th_rating'       => 'Avaliação',
            'bench_n_results'       => 'resultado(s) guardado(s)',
            'bench_logfile'         => 'Ficheiro:',
        ],

        // ── Espanhol ──────────────────────────────────────────────────────
        'es' => [
            'nav_assistant'   => 'Asistente',
            'nav_benchmark'   => 'Benchmark',
            'nav_eval'        => 'Evaluación',
            'nav_status'      => 'Estado del Sistema',

            'hero_title'      => '¿En qué podemos ayudarle?',
            'hero_sub'        => 'Describa su duda y el asistente responderá con base en el manual.',
            'context_label'   => 'Respondiendo en contexto:',
            'lang_label'      => 'Idioma',
            'question_label'  => 'Su pregunta',
            'question_ph'     => 'Ej.: ¿Cómo configuro el puerto de comunicación de una estación?',
            'submit_btn'      => 'Obtener respuesta',

            'your_question'   => 'Su pregunta',
            'answer_title'    => 'Respuesta (IA)',
            'feedback_label'  => '¿Fue útil esta respuesta?',
            'feedback_yes'    => '👍 Sí',
            'feedback_no'     => '👎 No',
            'feedback_saved_yes' => '✓ ¡Gracias por su feedback!',
            'feedback_saved_no'  => '✓ Feedback registrado.',
            'back_btn'        => '← Nueva pregunta',
            'footer_text'     => 'MIRAai.net — asistente basado en el manual oficial',
            'footer_status'   => 'Estado del sistema',

            'manual_empty'    => 'El manual aún no ha sido importado.',
            'error_server'    => 'Error del servidor',
            'error_hint'      => 'Si menciona SQLSTATE o Access denied, inicia MySQL en XAMPP.',

            // Chat UI
            'chat_placeholder'  => 'Haz una pregunta sobre MIRAnet…',
            'chat_send'         => 'Enviar',
            'chat_thinking'     => 'Pensando…',
            'chat_empty_state'  => 'Pregunta lo que quieras sobre MIRAnet — el manual completo está disponible.',
            'chat_you'          => 'Tú',
            'chat_assistant'    => 'MIRAai',
            'chat_new'          => 'Nueva conversación',
            'chat_error'        => 'Ocurrió un error. Por favor, inténtalo de nuevo.',
            'chat_no_api'       => '⚠ OPENAI_API_KEY no está configurada.',
            'chat_s1'           => '¿Qué es MIRACaster?',
            'chat_s2'           => '¿Cómo añadir un mountpoint?',
            'chat_s3'           => '¿Qué es la cuarentena?',
            'chat_s4'           => '¿Cómo solicitar una cuenta de usuario?',

            // Benchmark
            'bench_title'           => 'Benchmark de Modelos LLM',
            'bench_subtitle'        => 'Prueba la misma pregunta en varios modelos y compara tiempos de respuesta y calidad.',
            'bench_question_sec'    => 'Pregunta',
            'bench_question_label'  => 'Pregunta de prueba',
            'bench_question_ph'     => 'Ej.: ¿Qué extensiones de archivo de receptor son compatibles?',
            'bench_section_label'   => 'Contexto de página',
            'bench_section_opt'     => '(opcional)',
            'bench_section_ph'      => 'Ej.: Station > Equipment Information',
            'bench_presets_label'   => 'Preguntas predefinidas',
            'bench_models_sec'      => 'Modelos a probar',
            'bench_requires_api'    => '— requiere API key',
            'bench_free'            => '— gratuito',
            'bench_run_btn'         => '▶ Ejecutar Benchmark',
            'bench_processing'      => 'Procesando…',
            'bench_results_title'   => 'Resultados',
            'bench_retrieval'       => 'recuperación:',
            'bench_generation'      => 'generación:',
            'bench_total'           => 'total:',
            'bench_nd'              => 'n/d',
            'bench_tokens'          => 'tokens:',
            'bench_search_mode'     => 'Modo de búsqueda:',
            'bench_chunks_used'     => 'fragmento(s) usados como contexto.',
            'bench_translated_q'    => 'Pregunta traducida:',
            'bench_debug_chunks'    => '🔍 Ver fragmentos recuperados por RAG (debug)',
            'bench_rating_label'    => '¿Fue útil esta respuesta?',
            'bench_rating_saved'    => '✓ Valoración guardada',
            'bench_quality_title'   => 'Calidad de respuestas por modelo',
            'bench_quality_rated'   => 'valoradas',
            'bench_history_title'   => 'Historial de pruebas',
            'bench_download_csv'    => '⬇ Descargar CSV',
            'bench_clear_log'       => '🗑 Borrar registro',
            'bench_clear_confirm'   => '¿Eliminar todo el historial de benchmark?',
            'bench_no_results'      => 'Aún no hay resultados guardados. Ejecuta el primer benchmark arriba.',
            'bench_no_api'          => '⚠ OPENAI_API_KEY no está definida en config.php. Los modelos OpenAI devolverán error.',
            'bench_err_empty_q'     => 'Escribe una pregunta antes de ejecutar el benchmark.',
            'bench_err_no_models'   => 'Selecciona al menos un modelo.',
            'bench_err_retrieval'   => 'Error de recuperación: ',
            'bench_back'            => '← Volver al asistente',
            'bench_th_datetime'     => 'Fecha/Hora',
            'bench_th_model'        => 'Modelo',
            'bench_th_search'       => 'Búsqueda',
            'bench_th_retrieval'    => 'Recuperación',
            'bench_th_generation'   => 'Generación',
            'bench_th_total'        => 'Total',
            'bench_th_tokens'       => 'Tokens',
            'bench_th_question'     => 'Pregunta',
            'bench_th_answer'       => 'Respuesta (vista previa)',
            'bench_th_rating'       => 'Valoración',
            'bench_n_results'       => 'resultado(s) guardado(s)',
            'bench_logfile'         => 'Archivo:',
        ],

        // ── Francês ───────────────────────────────────────────────────────
        'fr' => [
            'nav_assistant'   => 'Assistant',
            'nav_benchmark'   => 'Benchmark',
            'nav_eval'        => 'Évaluation',
            'nav_status'      => 'État du Système',

            'hero_title'      => 'Comment pouvons-nous vous aider ?',
            'hero_sub'        => 'Décrivez votre question et l\'assistant répondra à partir du manuel.',
            'context_label'   => 'Réponse dans le contexte :',
            'lang_label'      => 'Langue',
            'question_label'  => 'Votre question',
            'question_ph'     => 'Ex. : Comment configurer le port de communication d\'une station ?',
            'submit_btn'      => 'Obtenir la réponse',

            'your_question'   => 'Votre question',
            'answer_title'    => 'Réponse (IA)',
            'feedback_label'  => 'Cette réponse était-elle utile ?',
            'feedback_yes'    => '👍 Oui',
            'feedback_no'     => '👎 Non',
            'feedback_saved_yes' => '✓ Merci pour votre avis !',
            'feedback_saved_no'  => '✓ Avis enregistré.',
            'back_btn'        => '← Nouvelle question',
            'footer_text'     => 'MIRAai.net — assistant basé sur le manuel officiel',
            'footer_status'   => 'État du système',

            'manual_empty'    => 'Le manuel n\'a pas encore été importé.',
            'error_server'    => 'Erreur serveur',
            'error_hint'      => 'Si SQLSTATE ou Access denied apparaît, démarrez MySQL dans XAMPP.',

            // Chat UI
            'chat_placeholder'  => 'Posez une question sur MIRAnet…',
            'chat_send'         => 'Envoyer',
            'chat_thinking'     => 'Réflexion…',
            'chat_empty_state'  => 'Posez n\'importe quelle question sur MIRAnet — le manuel complet est disponible.',
            'chat_you'          => 'Vous',
            'chat_assistant'    => 'MIRAai',
            'chat_new'          => 'Nouvelle conversation',
            'chat_error'        => 'Une erreur s\'est produite. Veuillez réessayer.',
            'chat_no_api'       => '⚠ OPENAI_API_KEY n\'est pas configurée.',
            'chat_s1'           => 'Qu\'est-ce que MIRACaster ?',
            'chat_s2'           => 'Comment ajouter un mountpoint ?',
            'chat_s3'           => 'Qu\'est-ce que la quarantaine ?',
            'chat_s4'           => 'Comment demander un compte utilisateur ?',

            // Benchmark
            'bench_title'           => 'Benchmark des Modèles LLM',
            'bench_subtitle'        => 'Testez la même question sur plusieurs modèles et comparez les temps de réponse et la qualité.',
            'bench_question_sec'    => 'Question',
            'bench_question_label'  => 'Question de test',
            'bench_question_ph'     => 'Ex. : Quelles extensions de fichier récepteur sont prises en charge ?',
            'bench_section_label'   => 'Contexte de page',
            'bench_section_opt'     => '(optionnel)',
            'bench_section_ph'      => 'Ex. : Station > Equipment Information',
            'bench_presets_label'   => 'Questions prédéfinies',
            'bench_models_sec'      => 'Modèles à tester',
            'bench_requires_api'    => '— requiert une clé API',
            'bench_free'            => '— gratuit',
            'bench_run_btn'         => '▶ Lancer le Benchmark',
            'bench_processing'      => 'Traitement en cours…',
            'bench_results_title'   => 'Résultats',
            'bench_retrieval'       => 'récupération :',
            'bench_generation'      => 'génération :',
            'bench_total'           => 'total :',
            'bench_nd'              => 'n/d',
            'bench_tokens'          => 'tokens :',
            'bench_search_mode'     => 'Mode de recherche :',
            'bench_chunks_used'     => 'extrait(s) utilisé(s) comme contexte.',
            'bench_translated_q'    => 'Question traduite :',
            'bench_debug_chunks'    => '🔍 Voir les fragments récupérés par RAG (debug)',
            'bench_rating_label'    => 'Cette réponse était-elle utile ?',
            'bench_rating_saved'    => '✓ Évaluation enregistrée',
            'bench_quality_title'   => 'Qualité des réponses par modèle',
            'bench_quality_rated'   => 'évaluées',
            'bench_history_title'   => 'Historique des tests',
            'bench_download_csv'    => '⬇ Télécharger CSV',
            'bench_clear_log'       => '🗑 Effacer le journal',
            'bench_clear_confirm'   => 'Supprimer tout l\'historique du benchmark ?',
            'bench_no_results'      => 'Aucun résultat enregistré pour l\'instant. Lancez le premier benchmark ci-dessus.',
            'bench_no_api'          => '⚠ OPENAI_API_KEY n\'est pas définie dans config.php. Les modèles OpenAI renverront une erreur.',
            'bench_err_empty_q'     => 'Écrivez une question avant de lancer le benchmark.',
            'bench_err_no_models'   => 'Sélectionnez au moins un modèle.',
            'bench_err_retrieval'   => 'Erreur de récupération : ',
            'bench_back'            => '← Retour à l\'assistant',
            'bench_th_datetime'     => 'Date/Heure',
            'bench_th_model'        => 'Modèle',
            'bench_th_search'       => 'Recherche',
            'bench_th_retrieval'    => 'Récupération',
            'bench_th_generation'   => 'Génération',
            'bench_th_total'        => 'Total',
            'bench_th_tokens'       => 'Tokens',
            'bench_th_question'     => 'Question',
            'bench_th_answer'       => 'Réponse (aperçu)',
            'bench_th_rating'       => 'Évaluation',
            'bench_n_results'       => 'résultat(s) enregistré(s)',
            'bench_logfile'         => 'Fichier :',
        ],

        // ── Alemão ────────────────────────────────────────────────────────
        'de' => [
            'nav_assistant'   => 'Assistent',
            'nav_benchmark'   => 'Benchmark',
            'nav_eval'        => 'Auswertung',
            'nav_status'      => 'Systemstatus',

            'hero_title'      => 'Wie können wir Ihnen helfen?',
            'hero_sub'        => 'Beschreiben Sie Ihre Frage und der Assistent antwortet anhand des Handbuchs.',
            'context_label'   => 'Antwort im Kontext:',
            'lang_label'      => 'Sprache',
            'question_label'  => 'Ihre Frage',
            'question_ph'     => 'z.B.: Wie konfiguriere ich den Kommunikationsport einer Station?',
            'submit_btn'      => 'Antwort erhalten',

            'your_question'   => 'Ihre Frage',
            'answer_title'    => 'Antwort (KI)',
            'feedback_label'  => 'War diese Antwort hilfreich?',
            'feedback_yes'    => '👍 Ja',
            'feedback_no'     => '👎 Nein',
            'feedback_saved_yes' => '✓ Danke für Ihr Feedback!',
            'feedback_saved_no'  => '✓ Feedback gespeichert.',
            'back_btn'        => '← Neue Frage',
            'footer_text'     => 'MIRAai.net — Assistent basierend auf dem offiziellen Handbuch',
            'footer_status'   => 'Systemstatus',

            'manual_empty'    => 'Das Handbuch wurde noch nicht importiert.',
            'error_server'    => 'Serverfehler',
            'error_hint'      => 'Wenn SQLSTATE oder Access denied erscheint, starten Sie MySQL in XAMPP.',

            // Chat UI
            'chat_placeholder'  => 'Stellen Sie eine Frage über MIRAnet…',
            'chat_send'         => 'Senden',
            'chat_thinking'     => 'Nachdenken…',
            'chat_empty_state'  => 'Fragen Sie alles über MIRAnet — das vollständige Handbuch ist verfügbar.',
            'chat_you'          => 'Sie',
            'chat_assistant'    => 'MIRAai',
            'chat_new'          => 'Neues Gespräch',
            'chat_error'        => 'Ein Fehler ist aufgetreten. Bitte versuchen Sie es erneut.',
            'chat_no_api'       => '⚠ OPENAI_API_KEY ist nicht konfiguriert.',
            'chat_s1'           => 'Was ist MIRACaster?',
            'chat_s2'           => 'Wie füge ich einen Mountpoint hinzu?',
            'chat_s3'           => 'Was ist Quarantäne?',
            'chat_s4'           => 'Wie beantrage ich ein Benutzerkonto?',

            // Benchmark
            'bench_title'           => 'LLM-Modell-Benchmark',
            'bench_subtitle'        => 'Teste dieselbe Frage mit mehreren Modellen und vergleiche Antwortzeiten und Qualität.',
            'bench_question_sec'    => 'Frage',
            'bench_question_label'  => 'Testfrage',
            'bench_question_ph'     => 'z.B.: Welche Empfängerdatei-Erweiterungen werden unterstützt?',
            'bench_section_label'   => 'Seitenkontext',
            'bench_section_opt'     => '(optional)',
            'bench_section_ph'      => 'z.B.: Station > Equipment Information',
            'bench_presets_label'   => 'Vordefinierte Fragen',
            'bench_models_sec'      => 'Zu testende Modelle',
            'bench_requires_api'    => '— API-Schlüssel erforderlich',
            'bench_free'            => '— kostenlos',
            'bench_run_btn'         => '▶ Benchmark starten',
            'bench_processing'      => 'Verarbeitung…',
            'bench_results_title'   => 'Ergebnisse',
            'bench_retrieval'       => 'Abruf:',
            'bench_generation'      => 'Generierung:',
            'bench_total'           => 'Gesamt:',
            'bench_nd'              => 'n/v',
            'bench_tokens'          => 'Tokens:',
            'bench_search_mode'     => 'Suchmodus:',
            'bench_chunks_used'     => 'Auszug/Auszüge als Kontext verwendet.',
            'bench_translated_q'    => 'Übersetzte Frage:',
            'bench_debug_chunks'    => '🔍 RAG-abgerufene Fragmente anzeigen (Debug)',
            'bench_rating_label'    => 'War diese Antwort hilfreich?',
            'bench_rating_saved'    => '✓ Bewertung gespeichert',
            'bench_quality_title'   => 'Antwortqualität nach Modell',
            'bench_quality_rated'   => 'bewertet',
            'bench_history_title'   => 'Testverlauf',
            'bench_download_csv'    => '⬇ CSV herunterladen',
            'bench_clear_log'       => '🗑 Protokoll löschen',
            'bench_clear_confirm'   => 'Gesamten Benchmark-Verlauf löschen?',
            'bench_no_results'      => 'Noch keine Ergebnisse gespeichert. Führen Sie den ersten Benchmark oben durch.',
            'bench_no_api'          => '⚠ OPENAI_API_KEY ist in config.php nicht definiert. OpenAI-Modelle geben Fehler zurück.',
            'bench_err_empty_q'     => 'Geben Sie eine Frage ein, bevor Sie den Benchmark starten.',
            'bench_err_no_models'   => 'Wählen Sie mindestens ein Modell aus.',
            'bench_err_retrieval'   => 'Abruffehler: ',
            'bench_back'            => '← Zurück zum Assistenten',
            'bench_th_datetime'     => 'Datum/Uhrzeit',
            'bench_th_model'        => 'Modell',
            'bench_th_search'       => 'Suche',
            'bench_th_retrieval'    => 'Abruf',
            'bench_th_generation'   => 'Generierung',
            'bench_th_total'        => 'Gesamt',
            'bench_th_tokens'       => 'Tokens',
            'bench_th_question'     => 'Frage',
            'bench_th_answer'       => 'Antwort (Vorschau)',
            'bench_th_rating'       => 'Bewertung',
            'bench_n_results'       => 'Ergebnis(se) gespeichert',
            'bench_logfile'         => 'Datei:',
        ],

        // ── Chinês simplificado ───────────────────────────────────────────
        'zh' => [
            'nav_assistant'   => '助手',
            'nav_benchmark'   => '基准测试',
            'nav_eval'        => '评估',
            'nav_status'      => '系统状态',

            'hero_title'      => '我们能为您提供什么帮助？',
            'hero_sub'        => '请描述您的问题，助手将根据手册为您解答。',
            'context_label'   => '当前上下文：',
            'lang_label'      => '语言',
            'question_label'  => '您的问题',
            'question_ph'     => '例如：如何配置站点的通信端口？',
            'submit_btn'      => '获取答案',

            'your_question'   => '您的问题',
            'answer_title'    => '回答（AI）',
            'feedback_label'  => '这个回答有帮助吗？',
            'feedback_yes'    => '👍 有帮助',
            'feedback_no'     => '👎 没有帮助',
            'feedback_saved_yes' => '✓ 感谢您的反馈！',
            'feedback_saved_no'  => '✓ 反馈已记录。',
            'back_btn'        => '← 新问题',
            'footer_text'     => 'MIRAai.net — 基于官方手册的智能助手',
            'footer_status'   => '系统状态',

            'manual_empty'    => '手册尚未导入，请前往 import.php。',
            'error_server'    => '服务器错误',
            'error_hint'      => '如果出现 SQLSTATE 或 Access denied，请在 XAMPP 中启动 MySQL。',

            // Chat UI
            'chat_placeholder'  => '请输入关于 MIRAnet 的问题…',
            'chat_send'         => '发送',
            'chat_thinking'     => '思考中…',
            'chat_empty_state'  => '您可以询问任何关于 MIRAnet 的问题 — 完整手册已可用。',
            'chat_you'          => '您',
            'chat_assistant'    => 'MIRAai',
            'chat_new'          => '新对话',
            'chat_error'        => '发生错误，请重试。',
            'chat_no_api'       => '⚠ OPENAI_API_KEY 未配置。',
            'chat_s1'           => 'MIRACaster 是什么？',
            'chat_s2'           => '如何添加挂载点？',
            'chat_s3'           => '什么是隔离区？',
            'chat_s4'           => '如何申请用户账号？',

            // Benchmark
            'bench_title'           => 'LLM 模型基准测试',
            'bench_subtitle'        => '用多个模型测试同一问题，比较响应时间和质量。',
            'bench_question_sec'    => '问题',
            'bench_question_label'  => '测试问题',
            'bench_question_ph'     => '例如：支持哪些接收机文件扩展名？',
            'bench_section_label'   => '页面上下文',
            'bench_section_opt'     => '（可选）',
            'bench_section_ph'      => '例如：Station > Equipment Information',
            'bench_presets_label'   => '预设问题',
            'bench_models_sec'      => '要测试的模型',
            'bench_requires_api'    => '— 需要 API 密钥',
            'bench_free'            => '— 免费',
            'bench_run_btn'         => '▶ 运行基准测试',
            'bench_processing'      => '处理中…',
            'bench_results_title'   => '结果',
            'bench_retrieval'       => '检索：',
            'bench_generation'      => '生成：',
            'bench_total'           => '总计：',
            'bench_nd'              => '不适用',
            'bench_tokens'          => 'Tokens：',
            'bench_search_mode'     => '搜索模式：',
            'bench_chunks_used'     => '个片段用作上下文。',
            'bench_translated_q'    => '翻译后的问题：',
            'bench_debug_chunks'    => '🔍 查看 RAG 检索的片段（调试）',
            'bench_rating_label'    => '这个回答有帮助吗？',
            'bench_rating_saved'    => '✓ 评分已保存',
            'bench_quality_title'   => '按模型划分的响应质量',
            'bench_quality_rated'   => '已评分',
            'bench_history_title'   => '测试历史',
            'bench_download_csv'    => '⬇ 下载 CSV',
            'bench_clear_log'       => '🗑 清除日志',
            'bench_clear_confirm'   => '删除所有基准测试历史？',
            'bench_no_results'      => '尚无保存的结果。请在上方运行第一个基准测试。',
            'bench_no_api'          => '⚠ config.php 中未定义 OPENAI_API_KEY。OpenAI 模型将返回错误。',
            'bench_err_empty_q'     => '请在运行基准测试前输入问题。',
            'bench_err_no_models'   => '请至少选择一个模型。',
            'bench_err_retrieval'   => '检索错误：',
            'bench_back'            => '← 返回助手',
            'bench_th_datetime'     => '日期/时间',
            'bench_th_model'        => '模型',
            'bench_th_search'       => '搜索',
            'bench_th_retrieval'    => '检索',
            'bench_th_generation'   => '生成',
            'bench_th_total'        => '总计',
            'bench_th_tokens'       => 'Tokens',
            'bench_th_question'     => '问题',
            'bench_th_answer'       => '回答（预览）',
            'bench_th_rating'       => '评分',
            'bench_n_results'       => '条结果已保存',
            'bench_logfile'         => '文件：',
        ],
    ];

    /** Línguas disponíveis: código => emoji + nome */
    public static array $available = [
        'en' => ['flag' => '🇬🇧', 'name' => 'EN'],
        'pt' => ['flag' => '🇵🇹', 'name' => 'PT'],
        'es' => ['flag' => '🇪🇸', 'name' => 'ES'],
        'fr' => ['flag' => '🇫🇷', 'name' => 'FR'],
        'de' => ['flag' => '🇩🇪', 'name' => 'DE'],
        'zh' => ['flag' => '🇨🇳', 'name' => 'ZH'],
    ];

    /** Flag para evitar múltiplas inicializações na mesma request */
    private static bool $initialized = false;

    /**
     * Inicializa a língua ativa a partir do cookie (ou query string ?lang=xx).
     * Pode ser chamado várias vezes — só executa a lógica uma vez por request.
     */
    public static function init(): void
    {
        // Mudar língua via query string: ?lang=pt
        // (processa sempre que há ?lang=, mesmo se já inicializado)
        if (isset($_GET['lang']) && array_key_exists($_GET['lang'], self::$strings)) {
            $lang = (string) $_GET['lang'];
            // Só define o cookie se os headers ainda não foram enviados
            if (!headers_sent()) {
                setcookie('miraai_lang', $lang, time() + 60 * 60 * 24 * 365, '/');
            }
            self::$current = $lang;
            self::$initialized = true;
            return;
        }

        // Já inicializado sem ?lang= → não fazer nada
        if (self::$initialized) {
            return;
        }

        // Recuperar do cookie
        $cookie = $_COOKIE['miraai_lang'] ?? '';
        if ($cookie !== '' && array_key_exists($cookie, self::$strings)) {
            self::$current = $cookie;
            self::$initialized = true;
            return;
        }

        // Padrão: inglês
        self::$current = 'en';
        self::$initialized = true;
    }

    /** Devolve o texto traduzido para a língua ativa */
    public static function t(string $key): string
    {
        return self::$strings[self::$current][$key]
            ?? self::$strings['en'][$key]
            ?? $key;
    }

    /** Devolve o código da língua ativa */
    public static function current(): string
    {
        return self::$current;
    }
}
