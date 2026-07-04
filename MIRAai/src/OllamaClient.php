<?php

/**
 * OllamaClient — alternativa local à OpenAI, para correr sem internet/API key.
 *
 * Fala com um servidor Ollama local (por defeito http://127.0.0.1:11434) via
 * /api/chat, com fallback para /api/generate se o modelo não suportar chat.
 * Também gera embeddings (para a pesquisa semântica do ManualSearch) e expõe
 * cosineSimilarity() para comparar vetores. Todos os métodos falham de forma
 * "suave": em vez de rebentar, devolvem o texto original ou uma mensagem de
 * erro legível, para o resto da app continuar a funcionar mesmo com o Ollama
 * desligado.
 */
class OllamaClient
{
    /**
     * Traduz uma pergunta para inglês usando o modelo local.
     * Se a pergunta já estiver em inglês, devolve-a sem alteração.
     * Em caso de falha, devolve a pergunta original (sem crashar o sistema).
     */
    public function translateToEnglish(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return $text;
        }

        $prompt = "Translate the following question to English. "
            . "If it is already in English, return it exactly as is. "
            . "Reply with ONLY the translated question, no explanation, no quotes.\n\n"
            . "Question: " . $text;

        $body = [
            'model'   => OLLAMA_MODEL,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            'stream'  => false,
            'options' => ['num_predict' => 80, 'temperature' => 0],
        ];

        $url     = rtrim(OLLAMA_BASE, '/') . '/api/chat';
        $payload = json_encode($body, JSON_UNESCAPED_UNICODE);
        if ($payload === false) {
            return $text;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode >= 400) {
            return $text; // fallback: pergunta original
        }

        $result = json_decode($response, true);
        $translated = trim((string) ($result['message']['content'] ?? ''));

        // Segurança: se a tradução ficou vazia ou demasiado longa, usa original
        if ($translated === '' || mb_strlen($translated, 'UTF-8') > mb_strlen($text, 'UTF-8') * 4) {
            return $text;
        }

        return $translated;
    }

/**
     * Gera a resposta final usando o manual como contexto (equivalente ao
     * OpenAIClient::generateAnswerTimed, mas sem medir tempos/tokens).
     * Tenta primeiro /api/chat; se falhar, cai para /api/generate.
     */
    public function generateAnswer($question, $section, $results)
    {
        // Concatena cada excerto com a secção/subsecção a que pertence,
        // para o LLM perceber a hierarquia e poder citar a fonte.
        $contextText = '';
        foreach ($results as $row) {
            $sec = trim((string) ($row['section_name'] ?? ''));
            $sub = trim((string) ($row['subsection_name'] ?? ''));
            $header = $sec;
            if ($sub !== '' && $sub !== $sec) {
                $header .= ' > ' . $sub;
            }
            $contextText .= "[{$header}]\n" . trim((string) ($row['content'] ?? '')) . "\n\n";
        }

        $sectionLine = trim((string) $section) !== ''
            ? "The user is currently viewing the MIRAnet back-office page: \"{$section}\".\n"
                . "Prioritize information that belongs to this section. If the answer is in another section, you may still use it but state the section name explicitly.\n"
            : "No page context was provided.\n";

        $system = <<<SYS
You are a technical assistant for MIRAnet, a web platform for managing GNSS stations.
The reference manual is written in English, but the user may ask questions in any language.

PAGE CONTEXT:
{$sectionLine}
STRICT RULES:
- Answer ONLY using the manual content provided below. Do NOT invent or assume anything.
- Do NOT ask follow-up questions. Do NOT offer to explain more or redirect the user. Just answer directly.
- When you use information, cite the section in square brackets, e.g. [Station > Equipment Information].
- LANGUAGE RULE (MANDATORY): Detect the language of the user's question and reply ENTIRELY in that language. If the question is in Portuguese, every word of your answer must be in Portuguese. If in English, reply in English. The manual is in English but your answer must always match the user's language — translate your response as needed.
- If the answer is not explicitly in the manual, reply ONLY with "Informação não consta no manual." (if Portuguese) or "Information not found in the manual." (if English). Nothing else.
SYS;

        $userMsg = "Manual content (each excerpt is prefixed by [Section > Subsection]):\n\n{$contextText}User question:\n{$question}";

        set_time_limit(300);

        // Preferir /api/chat (melhor para Mistral e modelos de chat)
        $chatBody = [
            'model' => OLLAMA_MODEL,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $userMsg],
            ],
            'stream' => false,
        ];

        $chatUrl = rtrim(OLLAMA_BASE, '/') . '/api/chat';
        $text = $this->postJson($chatUrl, $chatBody);

        if ($text !== null) {
            return $text;
        }

        // Fallback: /api/generate (formato antigo)
        $prompt = $system . "\n\n" . $userMsg;
        $genBody = [
            'model' => OLLAMA_MODEL,
            'prompt' => $prompt,
            'stream' => false,
        ];
        $genUrl = rtrim(OLLAMA_BASE, '/') . '/api/generate';

        return $this->postJsonGenerate($genUrl, $genBody);
    }

    /**
     * POST JSON e extrai texto da resposta /api/chat.
     */
    private function postJson(string $url, array $body): ?string
    {
        $payload = json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        if ($payload === false) {
            return 'Erro ao preparar o pedido (JSON): ' . json_last_error_msg();
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 240);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);

            return 'Erro ao contactar Ollama: ' . $err;
        }

        curl_close($ch);

        if ($httpCode >= 400) {
            return 'Ollama HTTP ' . $httpCode . ': ' . mb_substr((string) $response, 0, 500, 'UTF-8');
        }

        $result = json_decode($response, true);

        if (!is_array($result)) {
            return 'Resposta inválida (não é JSON). Início: ' . mb_substr((string) $response, 0, 300, 'UTF-8');
        }

        if (isset($result['error'])) {
            return 'Ollama: ' . (is_string($result['error']) ? $result['error'] : json_encode($result['error']));
        }

        $content = $result['message']['content'] ?? null;
        if (is_string($content) && $content !== '') {
            return $content;
        }

        return null;
    }

    /**
     * Fallback /api/generate — devolve sempre string.
     */
    private function postJsonGenerate(string $url, array $body): string
    {
        $payload = json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        if ($payload === false) {
            return 'Erro ao preparar o pedido (generate): ' . json_last_error_msg();
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 240);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);

        $response = curl_exec($ch);

        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);

            return 'Erro ao contactar Ollama (generate): ' . $err;
        }

        curl_close($ch);

        $result = json_decode($response, true);

        if (!is_array($result)) {
            return 'Resposta inválida do Ollama (generate). Início: ' . mb_substr((string) $response, 0, 400, 'UTF-8');
        }

        if (isset($result['error'])) {
            return 'Ollama: ' . (is_string($result['error']) ? $result['error'] : json_encode($result['error']));
        }

        $text = $result['response'] ?? '';
        if ($text !== '') {
            return $text;
        }

        return 'Resposta vazia. Confirma: ollama pull ' . OLLAMA_MODEL . ' e que o serviço Ollama está a correr.';
    }

    /**
     * Gera o embedding (vetor de floats) para um texto via /api/embeddings do Ollama.
     * Devolve null se não conseguir contactar o serviço (chamador trata fallback).
     *
     * @return float[]|null
     */
    public function embed(string $text): ?array
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $model = defined('OLLAMA_EMBED_MODEL') ? OLLAMA_EMBED_MODEL : 'nomic-embed-text';
        $url   = rtrim(OLLAMA_BASE, '/') . '/api/embeddings';
        $body  = ['model' => $model, 'prompt' => $text];

        $payload = json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        if ($payload === false) {
            return null;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode >= 400) {
            return null;
        }

        $result = json_decode($response, true);
        if (!is_array($result) || !isset($result['embedding']) || !is_array($result['embedding'])) {
            return null;
        }

        // Garantir floats puros
        return array_map(static fn ($v) => (float) $v, $result['embedding']);
    }

    /**
     * Similaridade do cosseno entre dois vetores (mesma dimensão).
     */
    public static function cosineSimilarity(array $a, array $b): float
    {
        $dot = 0.0;
        $magA = 0.0;
        $magB = 0.0;
        $n = min(count($a), count($b));
        for ($i = 0; $i < $n; $i++) {
            $va = (float) $a[$i];
            $vb = (float) $b[$i];
            $dot  += $va * $vb;
            $magA += $va * $va;
            $magB += $vb * $vb;
        }
        if ($magA == 0.0 || $magB == 0.0) {
            return 0.0;
        }
        return $dot / (sqrt($magA) * sqrt($magB));
    }
}
