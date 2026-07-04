<?php
/**
 * index.php — página do chat (é o "assistente" propriamente dito).
 *
 * Não faz nenhum pedido à OpenAI aqui — o HTML só monta a UI de chat; quem
 * fala com a API é o stream.php via fetch() + Server-Sent Events, para a
 * resposta ir aparecendo token a token em vez do browser ficar à espera.
 * O ?section= na URL vem do botão flutuante das páginas mock (station.php,
 * users.php, etc.) e diz ao assistente em que parte do back-office o
 * utilizador estava, para ele poder focar a resposta nessa secção do manual.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Lang.php';
Lang::init();

$section = '';
if (isset($_GET['section']) && is_string($_GET['section'])) {
    $section = trim($_GET['section']);
    if (mb_strlen($section, 'UTF-8') > 120) {
        $section = mb_substr($section, 0, 120, 'UTF-8');
    }
}
// A chave é verificada em stream.php — erros aparecem diretamente na bolha do chat
?>
<!DOCTYPE html>
<html lang="<?= Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MIRAai — <?= Lang::t('nav_assistant') ?> | MIRAai.net</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <!-- marked.js para rendering Markdown no chat -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/marked/9.1.6/marked.min.js" defer></script>
    <style>
        /* ── Layout de chat ─────────────────────────────────────────── */
        body { display: flex; flex-direction: column; height: 100vh; overflow: hidden; }

        .chat-wrap {
            flex: 1;
            display: flex;
            flex-direction: column;
            max-width: 760px;
            width: 100%;
            margin: 0 auto;
            padding: 0 1rem;
            overflow: hidden;
        }

        /* ── Área de mensagens ─────────────────────────────────────── */
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1.25rem 0 0.5rem;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            scroll-behavior: smooth;
        }

        .chat-messages::-webkit-scrollbar { width: 5px; }
        .chat-messages::-webkit-scrollbar-track { background: transparent; }
        .chat-messages::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }

        /* ── Estado vazio ──────────────────────────────────────────── */
        .chat-empty {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 0.75rem;
            padding: 2rem 1rem;
            color: var(--text-muted);
        }

        .chat-empty__icon {
            font-size: 2.5rem;
            opacity: 0.5;
        }

        .chat-empty__title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text);
            margin: 0;
        }

        .chat-empty__sub {
            font-size: 0.88rem;
            margin: 0;
            max-width: 34ch;
        }

        .chat-suggestions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            justify-content: center;
            margin-top: 0.5rem;
        }

        .chat-suggestion {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 0.35rem 0.85rem;
            font-size: 0.82rem;
            color: var(--text-muted);
            cursor: pointer;
            transition: border-color 0.15s, color 0.15s;
            font-family: var(--font);
        }

        .chat-suggestion:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        /* ── Bolhas de mensagem ────────────────────────────────────── */
        .msg {
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
            animation: msgIn 0.18s ease;
        }

        @keyframes msgIn {
            from { opacity: 0; transform: translateY(6px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .msg--user {
            flex-direction: row-reverse;
        }

        .msg__avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            font-weight: 700;
            flex-shrink: 0;
        }

        .msg--user .msg__avatar {
            background: var(--accent);
            color: #0f1419;
        }

        .msg--assistant .msg__avatar {
            background: var(--surface);
            border: 1px solid var(--border);
            color: var(--accent);
            font-size: 1rem;
        }

        .msg__bubble {
            max-width: min(80%, 560px);
            border-radius: 14px;
            padding: 0.7rem 1rem;
            font-size: 0.9rem;
            line-height: 1.65;
            word-break: break-word;
        }

        .msg--user .msg__bubble {
            background: var(--accent);
            color: #0f1419;
            border-bottom-right-radius: 4px;
        }

        .msg--assistant .msg__bubble {
            background: var(--bg-elevated);
            border: 1px solid var(--border);
            color: var(--text);
            border-bottom-left-radius: 4px;
        }

        /* Markdown dentro do assistente */
        .msg--assistant .msg__bubble p  { margin: 0.3rem 0; }
        .msg--assistant .msg__bubble p:first-child { margin-top: 0; }
        .msg--assistant .msg__bubble p:last-child  { margin-bottom: 0; }
        .msg--assistant .msg__bubble ul,
        .msg--assistant .msg__bubble ol { margin: 0.3rem 0 0.3rem 1.2rem; padding: 0; }
        .msg--assistant .msg__bubble li { margin-bottom: 0.15rem; }
        .msg--assistant .msg__bubble h1,
        .msg--assistant .msg__bubble h2,
        .msg--assistant .msg__bubble h3 { font-size: 0.92rem; margin: 0.6rem 0 0.2rem; }
        .msg--assistant .msg__bubble code {
            background: rgba(255,255,255,0.07);
            padding: 0.1em 0.35em;
            border-radius: 4px;
            font-size: 0.83em;
        }
        .msg--assistant .msg__bubble pre {
            background: var(--surface);
            padding: 0.75rem;
            border-radius: 8px;
            overflow-x: auto;
            margin: 0.5rem 0;
        }
        .msg--assistant .msg__bubble pre code { background: none; padding: 0; }
        .msg--assistant .msg__bubble blockquote {
            border-left: 3px solid var(--accent);
            margin: 0.5rem 0;
            padding-left: 0.75rem;
            color: var(--text-muted);
        }
        .msg--assistant .msg__bubble strong { color: var(--text); }

        /* Cursor de escrita */
        .typing-cursor {
            display: inline-block;
            width: 2px;
            height: 1em;
            background: var(--accent);
            margin-left: 2px;
            vertical-align: text-bottom;
            animation: blink 0.7s steps(1) infinite;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0; }
        }

        /* Dots de "a pensar" */
        .thinking-dots span {
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--text-muted);
            margin: 0 2px;
            animation: dot-bounce 1.2s ease-in-out infinite;
        }

        .thinking-dots span:nth-child(2) { animation-delay: 0.2s; }
        .thinking-dots span:nth-child(3) { animation-delay: 0.4s; }

        @keyframes dot-bounce {
            0%, 80%, 100% { transform: translateY(0); opacity: 0.5; }
            40%            { transform: translateY(-6px); opacity: 1; }
        }

        /* ── Input area ────────────────────────────────────────────── */
        .chat-input-area {
            padding: 0.75rem 0 1rem;
            flex-shrink: 0;
        }

        .chat-input-box {
            display: flex;
            align-items: flex-end;
            gap: 0.5rem;
            background: var(--bg-elevated);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 0.5rem 0.5rem 0.5rem 1rem;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .chat-input-box:focus-within {
            border-color: rgba(23, 181, 168, 0.5);
            box-shadow: 0 0 0 3px var(--accent-dim);
        }

        #chat-textarea {
            flex: 1;
            background: transparent;
            border: none;
            outline: none;
            resize: none;
            font: inherit;
            font-size: 0.92rem;
            color: var(--text);
            min-height: 24px;
            max-height: 160px;
            overflow-y: auto;
            line-height: 1.5;
            padding: 0.25rem 0;
        }

        #chat-textarea::placeholder { color: var(--text-muted); }

        #chat-textarea::-webkit-scrollbar { width: 4px; }
        #chat-textarea::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

        .btn-send {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--accent);
            border: none;
            color: #0f1419;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
            transition: background 0.15s, transform 0.1s;
        }

        .btn-send:hover:not(:disabled) { background: var(--accent-hover); }
        .btn-send:active:not(:disabled) { transform: scale(0.93); }
        .btn-send:disabled { opacity: 0.4; cursor: not-allowed; }

        .chat-input-hint {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.4rem;
            text-align: center;
        }

        /* ── Context badge ─────────────────────────────────────────── */
        .context-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.78rem;
            color: var(--accent);
            background: var(--accent-dim);
            border: 1px solid rgba(23, 181, 168, 0.2);
            border-radius: 20px;
            padding: 0.2rem 0.65rem;
            margin-bottom: 0.5rem;
        }

        /* ── No API warning ────────────────────────────────────────── */
        .no-api-bar {
            background: rgba(240,113,120,0.1);
            border-bottom: 1px solid rgba(240,113,120,0.25);
            color: var(--danger);
            font-size: 0.82rem;
            padding: 0.5rem 1rem;
            text-align: center;
        }

        /* ── Clear btn ─────────────────────────────────────────────── */
        .btn-clear {
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 0.78rem;
            cursor: pointer;
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            font-family: var(--font);
            transition: color 0.15s;
        }

        .btn-clear:hover { color: var(--text); }

        /* ── Header bar above messages ─────────────────────────────── */
        .chat-header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border);
            flex-shrink: 0;
        }

        .chat-header-bar__title {
            font-size: 0.82rem;
            color: var(--text-muted);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/topnav.php'; ?>


    <div class="chat-wrap">

        <!-- Barra de contexto + limpar -->
        <div class="chat-header-bar">
            <div>
                <?php if ($section !== ''): ?>
                    <span class="context-chip">
                        📍 <?= htmlspecialchars($section, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php else: ?>
                    <span class="chat-header-bar__title">MIRAnet Assistant</span>
                <?php endif; ?>
            </div>
            <button class="btn-clear" id="btn-clear" title="<?= Lang::t('chat_new') ?>">
                ↺ <?= Lang::t('chat_new') ?>
            </button>
        </div>

        <!-- Mensagens -->
        <div class="chat-messages" id="chat-messages">

            <!-- Estado vazio (escondido quando há mensagens) -->
            <div class="chat-empty" id="chat-empty">
                <div class="chat-empty__icon">🛰️</div>
                <p class="chat-empty__title">MIRAai</p>
                <p class="chat-empty__sub"><?= Lang::t('chat_empty_state') ?></p>
                <div class="chat-suggestions">
                    <button class="chat-suggestion" onclick="suggest(this)"><?= Lang::t('chat_s1') ?></button>
                    <button class="chat-suggestion" onclick="suggest(this)"><?= Lang::t('chat_s2') ?></button>
                    <button class="chat-suggestion" onclick="suggest(this)"><?= Lang::t('chat_s3') ?></button>
                    <button class="chat-suggestion" onclick="suggest(this)"><?= Lang::t('chat_s4') ?></button>
                </div>
            </div>

        </div>

        <!-- Input -->
        <div class="chat-input-area">
            <div class="chat-input-box">
                <textarea
                    id="chat-textarea"
                    rows="1"
                    placeholder="<?= htmlspecialchars(Lang::t('chat_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                    autocomplete="off"
                    spellcheck="true"
                ></textarea>
                <button class="btn-send" id="btn-send" aria-label="<?= Lang::t('chat_send') ?>" disabled>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="22" y1="2" x2="11" y2="13"></line>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                </button>
            </div>
            <p class="chat-input-hint">Enter ↵ <?= Lang::t('chat_send') ?> · Shift+Enter nova linha</p>
        </div>

    </div>

    <script>
    // ── Configuração ────────────────────────────────────────────────────────
    const SECTION       = <?= json_encode($section, JSON_UNESCAPED_UNICODE) ?>;
    const RESPONSE_LANG = <?= json_encode(Lang::current(), JSON_UNESCAPED_UNICODE) ?>;
    const LLM_MODEL     = 'gpt-4o-mini';
    const T = {
        you:       <?= json_encode(Lang::t('chat_you'),       JSON_UNESCAPED_UNICODE) ?>,
        assistant: <?= json_encode(Lang::t('chat_assistant'), JSON_UNESCAPED_UNICODE) ?>,
        thinking:  <?= json_encode(Lang::t('chat_thinking'),  JSON_UNESCAPED_UNICODE) ?>,
        error:     <?= json_encode(Lang::t('chat_error'),     JSON_UNESCAPED_UNICODE) ?>,
    };

    // ── DOM refs ────────────────────────────────────────────────────────────
    const textarea    = document.getElementById('chat-textarea');
    const btnSend     = document.getElementById('btn-send');
    const btnClear    = document.getElementById('btn-clear');
    const messagesEl  = document.getElementById('chat-messages');
    const emptyState  = document.getElementById('chat-empty');

    let isStreaming = false;
    let chatHistory = [];   // [{role:'user'|'assistant', content:'...'}]
    const MAX_HISTORY = 8; // 4 trocas (user+assistant)

    // ── Textarea auto-resize ────────────────────────────────────────────────
    textarea.addEventListener('input', () => {
        textarea.style.height = 'auto';
        textarea.style.height = Math.min(textarea.scrollHeight, 160) + 'px';
        btnSend.disabled = textarea.value.trim() === '' || isStreaming;
    });

    textarea.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            if (!btnSend.disabled) sendMessage();
        }
    });

    btnSend.addEventListener('click', () => { if (!btnSend.disabled) sendMessage(); });
    btnClear.addEventListener('click', clearChat);

    // ── Sugestão rápida ─────────────────────────────────────────────────────
    function suggest(btn) {
        textarea.value = btn.textContent.trim();
        textarea.style.height = 'auto';
        textarea.style.height = Math.min(textarea.scrollHeight, 160) + 'px';
        btnSend.disabled = false;
        textarea.focus();
    }

    // ── Criar bolha ─────────────────────────────────────────────────────────
    function createBubble(role, text) {
        emptyState.style.display = 'none';

        const msg = document.createElement('div');
        msg.className = 'msg msg--' + role;

        const avatar = document.createElement('div');
        avatar.className = 'msg__avatar';
        avatar.textContent = role === 'user' ? T.you.slice(0,2) : '🛰';

        const bubble = document.createElement('div');
        bubble.className = 'msg__bubble';

        if (role === 'user') {
            bubble.textContent = text;
        } else {
            bubble.innerHTML = text;
        }

        msg.appendChild(avatar);
        msg.appendChild(bubble);
        messagesEl.appendChild(msg);
        scrollToBottom();
        return bubble;
    }

    // ── Bolha de "a pensar" ─────────────────────────────────────────────────
    function createThinkingBubble() {
        emptyState.style.display = 'none';

        const msg = document.createElement('div');
        msg.className = 'msg msg--assistant';
        msg.id = 'thinking-msg';

        const avatar = document.createElement('div');
        avatar.className = 'msg__avatar';
        avatar.textContent = '🛰';

        const bubble = document.createElement('div');
        bubble.className = 'msg__bubble';
        bubble.innerHTML = '<div class="thinking-dots"><span></span><span></span><span></span></div>';

        msg.appendChild(avatar);
        msg.appendChild(bubble);
        messagesEl.appendChild(msg);
        scrollToBottom();
        return msg;
    }

    // ── Scroll automático ───────────────────────────────────────────────────
    function scrollToBottom() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    // ── Limpar chat ─────────────────────────────────────────────────────────
    function clearChat() {
        // Remover todas as bolhas excepto o estado vazio
        [...messagesEl.children].forEach(el => {
            if (el.id !== 'chat-empty') el.remove();
        });
        emptyState.style.display = '';
        textarea.value = '';
        textarea.style.height = 'auto';
        btnSend.disabled = true;
        chatHistory = [];   // ← resetar histórico
        textarea.focus();
    }

    // ── Enviar mensagem com streaming ────────────────────────────────────────
    async function sendMessage() {
        const question = textarea.value.trim();
        if (!question || isStreaming) return;

        isStreaming = true;
        btnSend.disabled = true;
        textarea.value = '';
        textarea.style.height = 'auto';

        // Bolha do utilizador
        createBubble('user', question);

        // Bolha de "a pensar"
        const thinkingMsg = createThinkingBubble();

        let fullText = '';
        let assistantBubble = null;
        let cursor = null;

        try {
            const formData = new URLSearchParams({
                question,
                section:       SECTION,
                llm_model:     LLM_MODEL,
                response_lang: RESPONSE_LANG,
                history:       JSON.stringify(chatHistory),
            });

            const response = await fetch('stream.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData.toString(),
            });

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const reader  = response.body.getReader();
            const decoder = new TextDecoder();
            let   buffer  = '';

            while (true) {
                const { done, value } = await reader.read();
                if (done) break;

                buffer += decoder.decode(value, { stream: true });
                const lines = buffer.split('\n');
                buffer = lines.pop(); // guardar linha incompleta

                for (const line of lines) {
                    if (!line.startsWith('data: ')) continue;
                    const jsonStr = line.slice(6).trim();
                    let data;
                    try { data = JSON.parse(jsonStr); } catch { continue; }

                    if (data.error) {
                        // Remover bolha de pensar se ainda existe
                        thinkingMsg.remove();
                        createBubble('assistant',
                            '<span style="color:var(--danger)">' + escHtml(T.error + ' — ' + data.error) + '</span>');
                        return;
                    }

                    if (data.token) {
                        // Primeira token → substituir bolha de pensar por bolha real
                        if (!assistantBubble) {
                            thinkingMsg.remove();
                            assistantBubble = createBubble('assistant', '');
                            cursor = document.createElement('span');
                            cursor.className = 'typing-cursor';
                            assistantBubble.appendChild(cursor);
                        }

                        fullText += data.token;

                        // Re-render markdown e adicionar cursor no fim
                        const rendered = renderMd(fullText);
                        assistantBubble.innerHTML = rendered;
                        cursor = document.createElement('span');
                        cursor.className = 'typing-cursor';
                        assistantBubble.appendChild(cursor);
                        scrollToBottom();
                    }

                    if (data.done) {
                        // Remover cursor e fazer render final
                        if (assistantBubble) {
                            assistantBubble.innerHTML = renderMd(fullText);
                        }
                        // Guardar troca no histórico (limitar a MAX_HISTORY msgs)
                        if (fullText.trim() !== '') {
                            chatHistory.push({ role: 'user',      content: question  });
                            chatHistory.push({ role: 'assistant', content: fullText  });
                            if (chatHistory.length > MAX_HISTORY) {
                                chatHistory = chatHistory.slice(-MAX_HISTORY);
                            }
                        }
                        break;
                    }
                }
            }

            // Se nunca recebeu tokens
            if (!assistantBubble && fullText === '') {
                thinkingMsg.remove();
                createBubble('assistant', '<em style="color:var(--text-muted)">—</em>');
            }

        } catch (err) {
            thinkingMsg.remove();
            if (assistantBubble) {
                if (cursor) cursor.remove();
                assistantBubble.innerHTML = renderMd(fullText) +
                    '<br><span style="color:var(--danger);font-size:0.82rem">' + escHtml(T.error) + '</span>';
            } else {
                createBubble('assistant',
                    '<span style="color:var(--danger)">' + escHtml(T.error) + '</span>');
            }
        } finally {
            isStreaming = false;
            btnSend.disabled = textarea.value.trim() === '';
            textarea.focus();
            scrollToBottom();
        }
    }

    // ── Helpers ─────────────────────────────────────────────────────────────
    function renderMd(text) {
        if (typeof marked === 'undefined') {
            // Fallback simples sem marked.js
            return escHtml(text).replace(/\n/g, '<br>');
        }
        return marked.parse(text, { breaks: true, gfm: true });
    }

    function escHtml(str) {
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // ── Focus inicial ───────────────────────────────────────────────────────
    window.addEventListener('load', () => { textarea.focus(); });
    </script>
</body>
</html>
