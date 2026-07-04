<?php

declare(strict_types=1);

/**
 * OpenAIClient — tudo o que fala com a API da OpenAI.
 *
 * Cobre as várias etapas do RAG: traduzir a pergunta, expandi-la com
 * sinónimos/termos de manual para melhorar a pesquisa, reformular como
 * fallback quando a pesquisa lexical não encontra nada, e por fim gerar a
 * resposta final com o manual completo como contexto (generateAnswerTimed).
 * Os erros da API (quota, key inválida, rate limit, etc.) são convertidos
 * em mensagens percetíveis em vez de despejar o JSON cru da OpenAI.
 */
class OpenAIClient
{
    /** Modelos disponíveis para benchmark (label => model string da API) */
    public const MODELS = [
        'GPT-3.5 Turbo'  => 'gpt-3.5-turbo',
        'GPT-4o Mini'    => 'gpt-4o-mini',
        'GPT-4o'         => 'gpt-4o',
        'GPT-4 Turbo'    => 'gpt-4-turbo',
    ];

    // -------------------------------------------------------------------------
    // Tradução para inglês
    // -------------------------------------------------------------------------

    /**
     * Traduz uma pergunta para inglês usando GPT-4o Mini.
     * Se já estiver em inglês, devolve-a sem alteração.
     */
    public function translateToEnglish(string $text): string
    {
        $text = trim($text);
        if ($text === '') return $text;
        if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === '') return $text;

        $data = [
            'model'    => 'gpt-4o-mini',
            'messages' => [
                [
                    'role'    => 'system',
                    'content' => 'Translate the following question to English. If it is already in English, return it exactly as is. Reply with ONLY the translated question, no explanation, no quotes.',
                ],
                ['role' => 'user', 'content' => $text],
            ],
            'max_tokens'  => 100,
            'temperature' => 0,
        ];

        $payload = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($payload === false) return $text;

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . OPENAI_API_KEY,
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode >= 400) return $text;

        $result     = json_decode($response, true);
        $translated = trim((string) ($result['choices'][0]['message']['content'] ?? ''));

        if ($translated === '' || mb_strlen($translated, 'UTF-8') > mb_strlen($text, 'UTF-8') * 4) {
            return $text;
        }
        return $translated;
    }

    // -------------------------------------------------------------------------
    // Expansão de query com sinónimos (para melhorar o RAG)
    // -------------------------------------------------------------------------

    /**
     * Expande uma pergunta (já em inglês) com sinónimos e termos técnicos relacionados.
     * Usado apenas para retrieval — não é mostrado ao utilizador.
     * Em caso de falha, devolve a pergunta original.
     */
    public function expandQuery(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return $text;
        }
        if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === '') {
            return $text;
        }

        $data = [
            'model'    => 'gpt-4o-mini',
            'messages' => [
                [
                    'role'    => 'system',
                    'content' => 'You are a search keyword generator for MIRAnet, a GNSS station management platform back-office manual. '
                        . 'Given a user question, generate the exact English technical keywords and phrases that would appear in the MIRAnet manual to describe this topic. '
                        . 'Think: what words does a technical manual use — not the user\'s words, but the manual\'s words. '
                        . 'For example: "quarantine" → "quarantine folder quarantine status rejected files file validation failed processing". '
                        . 'Return ONLY a flat list of 6-10 English keywords/phrases separated by spaces. No sentences. No explanation. No punctuation except spaces.',
                ],
                [
                    'role'    => 'user',
                    'content' => "Generate manual keywords for this question:\n\n" . $text,
                ],
            ],
            'max_tokens'  => 80,
            'temperature' => 0.1,
        ];

        $payload = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($payload === false) return $text;

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . OPENAI_API_KEY,
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode >= 400) return $text;

        $result   = json_decode($response, true);
        $expanded = trim((string) ($result['choices'][0]['message']['content'] ?? ''));

        if ($expanded === '' || mb_strlen($expanded, 'UTF-8') > mb_strlen($text, 'UTF-8') * 8) {
            return $text;
        }

        // Combinar original + keywords do manual para máxima cobertura
        return $text . ' ' . $expanded;
    }

    // -------------------------------------------------------------------------
    // Reformulação em terminologia de manual (usado como fallback de pesquisa)
    // -------------------------------------------------------------------------

    /**
     * Quando a pesquisa lexical não encontra nada, pede ao GPT para reformular
     * a pergunta usando exclusivamente terminologia de manual técnico.
     * Devolve uma string de palavras-chave, ou a pergunta original em caso de falha.
     */
    public function reformulateAsManualTerms(string $question): string
    {
        $question = trim($question);
        if ($question === '' || !defined('OPENAI_API_KEY') || OPENAI_API_KEY === '') {
            return $question;
        }

        $data = [
            'model'    => 'gpt-4o-mini',
            'messages' => [
                [
                    'role'    => 'system',
                    'content' => 'You are a technical documentation expert for MIRAnet (GNSS station management). '
                        . 'Reformulate the user\'s question as a short list of technical English keywords '
                        . 'that would appear verbatim in a software back-office manual. '
                        . 'Use only nouns and verbs. Return 4-6 words separated by spaces. No explanation.',
                ],
                ['role' => 'user', 'content' => $question],
            ],
            'max_tokens'  => 40,
            'temperature' => 0,
        ];

        $payload = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($payload === false) return $question;

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . OPENAI_API_KEY,
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode >= 400) return $question;

        $result = json_decode($response, true);
        $terms  = trim((string) ($result['choices'][0]['message']['content'] ?? ''));

        return $terms !== '' ? $terms : $question;
    }

    // -------------------------------------------------------------------------
    // Método principal (compatibilidade retroativa)
    // -------------------------------------------------------------------------

    public function generateAnswer(string $question, string $section, array $results): string
    {
        $model = defined('OPENAI_MODEL') ? (string) OPENAI_MODEL : 'gpt-4o-mini';
        return $this->generateAnswerTimed($question, $section, $results, $model)['answer'];
    }

    // -------------------------------------------------------------------------
    // Método com timing — usado pelo benchmark
    // -------------------------------------------------------------------------

    /**
     * Gera resposta com um modelo específico e mede o tempo de geração.
     *
     * @param  string $model  Model string da API OpenAI (ex.: 'gpt-4o-mini')
     * @return array{
     *   answer: string,
     *   model: string,
     *   generation_ms: float,
     *   prompt_tokens: int,
     *   completion_tokens: int,
     *   total_tokens: int
     * }
     */
    /** Nomes completos das línguas suportadas */
    private const LANG_NAMES = [
        'pt' => 'European Portuguese',
        'en' => 'English',
        'es' => 'Spanish',
        'fr' => 'French',
        'de' => 'German',
        'zh' => 'Simplified Chinese',
    ];

    public function generateAnswerTimed(
        string $question,
        string $section,
        array $results,
        string $model = '',
        string $responseLang = 'auto'
    ): array {
        if ($model === '') {
            $model = defined('OPENAI_MODEL') ? (string) OPENAI_MODEL : 'gpt-4o-mini';
        }

        // Construir contexto do manual (igual ao OllamaClient)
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

        $sectionLine = trim($section) !== ''
            ? "The user is currently viewing the MIRAnet back-office page: \"{$section}\".\n"
                . "Prioritize information that belongs to this section. If the answer is in another section, state the section name explicitly.\n"
            : "No page context was provided.\n";

        // Regra de língua: forçada ou automática
        if ($responseLang !== 'auto' && isset(self::LANG_NAMES[$responseLang])) {
            $langName    = self::LANG_NAMES[$responseLang];
            $langRule    = "ALWAYS reply in {$langName}, regardless of the language of the question.";
            $notFoundMsg = match($responseLang) {
                'pt' => 'Esta informação não está disponível no manual.',
                'es' => 'Esta información no está disponible en el manual.',
                'fr' => "Cette information n'est pas disponible dans le manuel.",
                'de' => 'Diese Information ist im Handbuch nicht verfügbar.',
                'zh' => '手册中没有此信息。',
                default => 'This information is not available in the manual.',
            };
        } else {
            $langRule    = 'ALWAYS reply in the SAME LANGUAGE as the user\'s question. Portuguese question → Portuguese answer. English question → English answer.';
            $notFoundMsg = 'Reply only with "Esta informação não está disponível no manual." (if Portuguese) or "This information is not available in the manual." (if English).';
        }

        $system = <<<SYS
You are a helpful technical assistant for MIRAnet, a web platform for managing GNSS stations.
The COMPLETE reference manual is provided below.

PAGE CONTEXT:
{$sectionLine}
RULES:
1. Search the ENTIRE manual carefully.
2. Prefer manual content — cite sections used in square brackets, e.g. [Station > Equipment Information].
3. LANGUAGE: {$langRule}
4. When the manual directly answers the question: give that answer with citations.
5. When the manual partially covers the topic: give all related information and clarify what is and is not explicitly documented.
6. When the question is about a MIRAnet operation not explicitly in the manual: answer based on your knowledge of MIRAnet and GNSS platforms, clearly marking it as "Note: this is not in the manual" so the user knows.
7. Only reply with "{$notFoundMsg}" if neither the manual nor general GNSS/MIRAnet knowledge can help at all.
SYS;

        $userMsg = "Manual content (each excerpt prefixed by [Section > Subsection]):\n\n{$contextText}User question:\n{$question}";

        $data = [
            'model'    => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user',   'content' => $userMsg],
            ],
        ];

        $payload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($payload === false) {
            return $this->errorResult($model, 'Erro ao serializar o pedido JSON.');
        }

        $t0 = microtime(true);

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . (defined('OPENAI_API_KEY') ? OPENAI_API_KEY : ''),
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $generationMs = round((microtime(true) - $t0) * 1000, 1);

        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            return $this->errorResult($model, 'Erro cURL: ' . $err, $generationMs);
        }
        curl_close($ch);

        if ($httpCode >= 400) {
            $result = json_decode($response, true);
            $errMsg = isset($result['error']) ? self::formatApiError($result['error']) : "HTTP {$httpCode}";
            return $this->errorResult($model, $errMsg, $generationMs);
        }

        $result = json_decode($response, true);
        if (!is_array($result)) {
            return $this->errorResult($model, 'Resposta inválida (não é JSON).', $generationMs);
        }
        if (isset($result['error'])) {
            return $this->errorResult($model, self::formatApiError($result['error']), $generationMs);
        }

        $answer = $result['choices'][0]['message']['content'] ?? '';
        if (!is_string($answer) || $answer === '') {
            $answer = 'Resposta vazia da API.';
        }

        return [
            'answer'             => $answer,
            'model'              => $model,
            'generation_ms'      => $generationMs,
            'prompt_tokens'      => (int) ($result['usage']['prompt_tokens']     ?? 0),
            'completion_tokens'  => (int) ($result['usage']['completion_tokens'] ?? 0),
            'total_tokens'       => (int) ($result['usage']['total_tokens']      ?? 0),
        ];
    }

    // -------------------------------------------------------------------------
    // Helpers privados
    // -------------------------------------------------------------------------

    /** @return array{answer:string,model:string,generation_ms:float,prompt_tokens:int,completion_tokens:int,total_tokens:int} */
    private function errorResult(string $model, string $message, float $ms = 0.0): array
    {
        return [
            'answer'            => $message,
            'model'             => $model,
            'generation_ms'     => $ms,
            'prompt_tokens'     => 0,
            'completion_tokens' => 0,
            'total_tokens'      => 0,
        ];
    }

    /** @param array{type?: string, code?: string, message?: string} $error */
    private static function formatApiError(array $error): string
    {
        $code = $error['code'] ?? '';
        $type = $error['type'] ?? '';
        $msg  = (string) ($error['message'] ?? '');

        if ($code === 'insufficient_quota' || $type === 'insufficient_quota'
            || stripos($msg, 'quota') !== false) {
            return 'Limite de uso da OpenAI esgotado. Verifica créditos em platform.openai.com/settings/organization/billing';
        }
        if ($code === 'invalid_api_key' || stripos($msg, 'Incorrect API key') !== false) {
            return 'Chave da API OpenAI inválida ou revogada. Verifica config.php.';
        }
        if ($code === 'rate_limit_exceeded' || stripos($msg, 'Rate limit') !== false) {
            return 'Limite de pedidos por minuto atingido. Aguarda e tenta novamente.';
        }
        if ($code === 'model_not_found' || stripos($msg, 'model') !== false) {
            return "Modelo não disponível na tua conta OpenAI. Verifica se o modelo está ativo.";
        }

        return 'Erro da API: ' . $msg;
    }
}
