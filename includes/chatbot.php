<?php
declare(strict_types=1);

/**
 * Warlen / DASW company-profile chatbot helpers.
 * Knowledge base: docs/company-profile-chunks.json (from company profile PDF).
 */

function chatbot_chunks_path(): string
{
    return dirname(__DIR__) . '/docs/company-profile-chunks.json';
}

function chatbot_load_chunks(): array
{
    $path = chatbot_chunks_path();
    if (!is_file($path)) {
        return [];
    }
    $data = json_decode((string) file_get_contents($path), true);
    if (!is_array($data) || !isset($data['chunks']) || !is_array($data['chunks'])) {
        return [];
    }
    $out = [];
    foreach ($data['chunks'] as $chunk) {
        if (!is_array($chunk)) {
            continue;
        }
        $text = trim((string) ($chunk['text'] ?? ''));
        if ($text === '') {
            continue;
        }
        $out[] = [
            'id' => (int) ($chunk['id'] ?? count($out)),
            'text' => $text,
        ];
    }
    return $out;
}

/** Active chat provider: groq (free, InfinityFree-friendly) or openai. */
function chatbot_provider(): string
{
    $p = strtolower(trim((string) (app_config()['chat_provider'] ?? 'groq')));
    return in_array($p, ['groq', 'openai'], true) ? $p : 'groq';
}

function chatbot_api_key(): string
{
    $cfg = app_config();
    $key = trim((string) ($cfg['chat_api_key'] ?? ''));
    if ($key === '') {
        $key = trim((string) ($cfg['openai_api_key'] ?? ''));
    }
    return $key;
}

function chatbot_openai_configured(): bool
{
    return chatbot_api_key() !== '';
}

function chatbot_openai_model(): string
{
    $cfg = app_config();
    $model = trim((string) ($cfg['chat_model'] ?? ''));
    if ($model === '') {
        $model = trim((string) ($cfg['openai_model'] ?? ''));
    }
    if ($model !== '') {
        return $model;
    }
    return chatbot_provider() === 'openai' ? 'gpt-4o-mini' : 'openai/gpt-oss-20b';
}

function chatbot_api_endpoint(): string
{
    return chatbot_provider() === 'openai'
        ? 'https://api.openai.com/v1/chat/completions'
        : 'https://api.groq.com/openai/v1/chat/completions';
}

/**
 * Simple keyword-overlap retrieve (no vector DB). Returns top $limit chunks.
 *
 * @param list<array{id:int,text:string}> $chunks
 * @return list<array{id:int,text:string,score:float}>
 */
function chatbot_retrieve(string $question, array $chunks, int $limit = 5): array
{
    $q = mb_strtolower($question);
    $q = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $q) ?? $q;
    $terms = preg_split('/\s+/u', trim($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $terms = array_values(array_filter($terms, static fn(string $t): bool => mb_strlen($t) >= 2));
    if ($terms === [] || $chunks === []) {
        return array_slice(array_map(
            static fn(array $c): array => $c + ['score' => 0.0],
            $chunks
        ), 0, $limit);
    }

    // Synonym/alias expansion for common queries
    $synonyms = [
        'board' => ['executive', 'managing', 'director', 'officer', 'president', 'vice'],
        'directors' => ['executive', 'managing', 'director', 'officer', 'president', 'vice'],
        'executive' => ['board', 'managing', 'director', 'officer', 'president', 'vice'],
        'executives' => ['board', 'managing', 'director', 'officer', 'president', 'vice'],
        'leadership' => ['executive', 'board', 'managing', 'director', 'officer', 'president', 'vice'],
        'management' => ['executive', 'board', 'managing', 'director', 'officer', 'president', 'vice'],
        'officer' => ['executive', 'board', 'director', 'president', 'vice', 'secretary', 'corporate'],
        'corporate' => ['secretary', 'executive', 'board', 'director', 'officer'],
        'managers' => ['executive', 'board', 'director', 'officer', 'president', 'vice'],
        'owners' => ['president', 'executive', 'board', 'director', 'officer'],
        'founders' => ['president', 'executive', 'board', 'director', 'officer'],
        'ceo' => ['president', 'executive', 'board', 'director', 'officer'],
        'president' => ['executive', 'board', 'director', 'officer', 'ceo'],
        'vice' => ['president', 'executive', 'board', 'director', 'officer'],
        'secretary' => ['executive', 'board', 'director', 'officer', 'corporate'],
        'engineer' => ['executive', 'board', 'director', 'officer', 'mechanical', 'civil'],
        'architect' => ['executive', 'board', 'director', 'officer'],
        'plumber' => ['executive', 'board', 'director', 'officer', 'mechanical', 'civil'],
        'license' => ['pcab', 'registration', 'permit', 'certificate', 'iso'],
        'certification' => ['pcab', 'registration', 'permit', 'certificate', 'iso', 'license'],
        'accreditation' => ['pcab', 'registration', 'permit', 'certificate', 'iso', 'license'],
        'contact' => ['phone', 'email', 'address', 'office', 'location', 'bacolod', 'iloilo', 'makati'],
        'phone' => ['contact', 'email', 'address', 'office', 'landline', 'mobile'],
        'email' => ['contact', 'phone', 'address', 'office'],
        'address' => ['contact', 'phone', 'email', 'office', 'location', 'bacolod', 'iloilo', 'makati'],
        'location' => ['contact', 'phone', 'email', 'address', 'office', 'bacolod', 'iloilo', 'makati'],
        'office' => ['contact', 'phone', 'email', 'address', 'location', 'bacolod', 'iloilo', 'makati'],
        'bacolod' => ['contact', 'phone', 'email', 'address', 'office', 'location', 'main'],
        'iloilo' => ['contact', 'phone', 'email', 'address', 'office', 'location', 'branch'],
        'makati' => ['contact', 'phone', 'email', 'address', 'office', 'location', 'branch'],
        'branch' => ['office', 'contact', 'phone', 'email', 'address', 'location', 'iloilo', 'makati'],
        'main' => ['office', 'contact', 'phone', 'email', 'address', 'location', 'bacolod', 'headquarters'],
        'headquarters' => ['office', 'contact', 'phone', 'email', 'address', 'location', 'bacolod', 'main'],
        'project' => ['work', 'contract', 'service', 'client', 'completed', 'ongoing'],
        'service' => ['work', 'contract', 'project', 'client', 'completed', 'ongoing', 'product', 'offer'],
        'services' => ['product', 'solution', 'offer', 'provide', 'installation', 'repair', 'maintenance', 'supply'],
        'offer' => ['service', 'product', 'solution', 'provide'],
        'offers' => ['service', 'product', 'solution', 'provide'],
        'product' => ['service', 'solution', 'offer', 'supply', 'installation'],
        'products' => ['service', 'solution', 'offer', 'supply', 'installation'],
        'work' => ['project', 'service', 'contract', 'client', 'completed', 'ongoing'],
        'contract' => ['project', 'service', 'work', 'client', 'completed', 'ongoing'],
        'client' => ['project', 'service', 'work', 'contract', 'completed', 'ongoing'],
        'customer' => ['project', 'service', 'work', 'contract', 'client', 'completed', 'ongoing'],
        'completed' => ['project', 'service', 'work', 'contract', 'client', 'customer', 'ongoing', 'milestone'],
        'ongoing' => ['project', 'service', 'work', 'contract', 'client', 'customer', 'completed', 'current'],
        'milestone' => ['project', 'service', 'work', 'contract', 'client', 'customer', 'completed', 'ongoing'],
        'solar' => ['installation', 'project', 'completed', 'energy', 'power'],
        'installation' => ['project', 'service', 'work', 'contract', 'solar', 'completed', 'ongoing'],
        'air' => ['conditioning', 'ac', 'hvac', 'chiller', 'vrf'],
        'conditioning' => ['air', 'ac', 'hvac', 'chiller', 'vrf'],
        'ac' => ['air', 'conditioning', 'hvac', 'chiller', 'vrf'],
        'hvac' => ['air', 'conditioning', 'ac', 'chiller', 'vrf'],
        'chiller' => ['air', 'conditioning', 'ac', 'hvac', 'vrf'],
        'vrf' => ['air', 'conditioning', 'ac', 'hvac', 'chiller'],
        'fire' => ['protection', 'sprinkler', 'safety', 'alarm'],
        'protection' => ['fire', 'sprinkler', 'safety', 'alarm'],
        'sprinkler' => ['fire', 'protection', 'safety', 'alarm'],
        'safety' => ['fire', 'protection', 'sprinkler', 'alarm'],
        'alarm' => ['fire', 'protection', 'sprinkler', 'safety'],
        'electrical' => ['panel', 'wiring', 'power', 'lighting', 'outlet'],
        'panel' => ['electrical', 'wiring', 'power', 'lighting', 'outlet'],
        'wiring' => ['electrical', 'panel', 'power', 'lighting', 'outlet'],
        'power' => ['electrical', 'panel', 'wiring', 'lighting', 'outlet', 'solar'],
        'lighting' => ['electrical', 'panel', 'wiring', 'power', 'outlet', 'led'],
        'outlet' => ['electrical', 'panel', 'wiring', 'power', 'lighting'],
        'led' => ['electrical', 'panel', 'wiring', 'power', 'lighting', 'outlet'],
        'plumbing' => ['pipe', 'water', 'drain', 'sewage', 'wastewater'],
        'pipe' => ['plumbing', 'water', 'drain', 'sewage', 'wastewater'],
        'water' => ['plumbing', 'pipe', 'drain', 'sewage', 'wastewater'],
        'drain' => ['plumbing', 'pipe', 'water', 'sewage', 'wastewater'],
        'sewage' => ['plumbing', 'pipe', 'water', 'drain', 'wastewater', 'treatment'],
        'wastewater' => ['plumbing', 'pipe', 'water', 'drain', 'sewage', 'treatment'],
        'treatment' => ['sewage', 'wastewater', 'plumbing', 'pipe', 'water', 'drain'],
        'stainless' => ['steel', 'fabrication', 'kitchen', 'equipment', 'food'],
        'steel' => ['stainless', 'fabrication', 'kitchen', 'equipment', 'food'],
        'fabrication' => ['stainless', 'steel', 'kitchen', 'equipment', 'food'],
        'kitchen' => ['stainless', 'steel', 'fabrication', 'equipment', 'food'],
        'equipment' => ['stainless', 'steel', 'fabrication', 'kitchen', 'food'],
        'food' => ['stainless', 'steel', 'fabrication', 'kitchen', 'equipment'],
        'ventilation' => ['air', 'duct', 'exhaust', 'fresh', 'hvac'],
        'duct' => ['ventilation', 'air', 'exhaust', 'fresh', 'hvac'],
        'exhaust' => ['ventilation', 'air', 'duct', 'fresh', 'hvac'],
        'fresh' => ['ventilation', 'air', 'duct', 'exhaust', 'hvac'],
        'civil' => ['construction', 'building', 'concrete', 'formwork', 'rebar'],
        'construction' => ['civil', 'building', 'concrete', 'formwork', 'rebar'],
        'building' => ['civil', 'construction', 'concrete', 'formwork', 'rebar'],
        'concrete' => ['civil', 'construction', 'building', 'formwork', 'rebar'],
        'formwork' => ['civil', 'construction', 'building', 'concrete', 'rebar'],
        'rebar' => ['civil', 'construction', 'building', 'concrete', 'formwork'],
    ];

    // Expand terms with synonyms
    $expandedTerms = $terms;
    foreach ($terms as $term) {
        if (isset($synonyms[$term])) {
            $expandedTerms = array_merge($expandedTerms, $synonyms[$term]);
        }
    }
    $expandedTerms = array_unique($expandedTerms);

    $stop = [
        'the' => true, 'and' => true, 'for' => true, 'are' => true, 'you' => true,
        'your' => true, 'what' => true, 'where' => true, 'when' => true, 'who' => true,
        'how' => true, 'can' => true, 'does' => true, 'do' => true, 'is' => true,
        'a' => true, 'an' => true, 'of' => true, 'to' => true, 'in' => true,
        'on' => true, 'with' => true, 'from' => true, 'about' => true, 'please' => true,
        'tell' => true, 'me' => true, 'us' => true,
    ];
    $expandedTerms = array_values(array_filter($expandedTerms, static fn(string $t): bool => !isset($stop[$t])));
    if ($expandedTerms === []) {
        $expandedTerms = preg_split('/\s+/u', trim($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    $scored = [];
    foreach ($chunks as $chunk) {
        $hay = mb_strtolower($chunk['text']);
        $score = 0.0;
        foreach ($expandedTerms as $term) {
            if (mb_strpos($hay, $term) !== false) {
                $score += 1.0 + (mb_strlen($term) / 20);
            }
        }
        if ($score > 0) {
            $scored[] = $chunk + ['score' => $score];
        }
    }

    usort($scored, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);

    if ($scored === []) {
        // Fallback: first chunks so the model still has some company context.
        return array_slice(array_map(
            static fn(array $c): array => $c + ['score' => 0.0],
            $chunks
        ), 0, min(3, $limit));
    }

    return array_slice($scored, 0, $limit);
}

/**
 * Call Groq or OpenAI Chat Completions (OpenAI-compatible HTTPS).
 * Groq free tier works from InfinityFree; no local LLM required.
 *
 * @param list<array{role:string,content:string}> $messages
 */
function openai_chat(array $messages): string
{
    $apiKey = chatbot_api_key();
    if ($apiKey === '') {
        throw new RuntimeException('Chat API key is not configured.');
    }

    $payload = json_encode([
        'model' => chatbot_openai_model(),
        'temperature' => 0.2,
        'max_tokens' => 450,
        'messages' => $messages,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($payload === false) {
        throw new RuntimeException('Failed to encode chat request.');
    }

    [$status, $raw] = chatbot_http_post_json(chatbot_api_endpoint(), $payload, $apiKey);

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new RuntimeException('Invalid chat response.');
    }

    if ($status >= 400) {
        $msg = (string) ($data['error']['message'] ?? ('HTTP ' . $status));
        throw new RuntimeException('Chat API error: ' . $msg);
    }

    $content = $data['choices'][0]['message']['content'] ?? null;
    if (!is_string($content) || trim($content) === '') {
        throw new RuntimeException('Chat API returned an empty reply.');
    }

    return trim($content);
}

/**
 * POST JSON to an HTTPS chat API. Prefers curl; falls back to streams if curl is missing.
 *
 * @return array{0:int,1:string} HTTP status and response body
 */
function chatbot_http_post_json(string $url, string $payload, string $apiKey): array
{
    // Check if curl is actually available and functional
    if (function_exists('curl_init') && function_exists('curl_exec')) {
        try {
            $ch = curl_init($url);
            if ($ch === false) {
                throw new RuntimeException('Unable to start chat request.');
            }

            $curlOpts = [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $apiKey,
                ],
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 45,
                CURLOPT_CONNECTTIMEOUT => 15,
            ];
            $cainfo = (string) (ini_get('curl.cainfo') ?: ini_get('openssl.cafile') ?: '');
            if ($cainfo !== '' && is_file($cainfo)) {
                $curlOpts[CURLOPT_CAINFO] = $cainfo;
            } elseif ((app_config()['resolved_env'] ?? '') === 'local') {
                $curlOpts[CURLOPT_SSL_VERIFYPEER] = false;
                $curlOpts[CURLOPT_SSL_VERIFYHOST] = 0;
            }
            curl_setopt_array($ch, $curlOpts);

            $raw = curl_exec($ch);
            $errno = curl_errno($ch);
            $err = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($raw === false || $errno !== 0) {
                throw new RuntimeException('Chat request failed: ' . ($err !== '' ? $err : 'network error'));
            }

            return [$status, (string) $raw];
        } catch (Throwable $e) {
            // Fall through to streams if curl fails
            error_log('Curl failed, falling back to streams: ' . $e->getMessage());
        }
    }

    // Fallback to PHP streams
    $headers = "Content-Type: application/json\r\nAuthorization: Bearer {$apiKey}\r\n";
    $ssl = ['verify_peer' => true, 'verify_peer_name' => true];
    if ((app_config()['resolved_env'] ?? '') === 'local') {
        $ssl = ['verify_peer' => false, 'verify_peer_name' => false];
    }
    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => $headers,
            'content' => $payload,
            'timeout' => 45,
            'ignore_errors' => true,
        ],
        'ssl' => $ssl,
    ]);

    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        throw new RuntimeException('Chat request failed: network error (enable PHP curl for best results).');
    }

    $status = 0;
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $line) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $line, $m)) {
                $status = (int) $m[1];
                break;
            }
        }
    }

    return [$status > 0 ? $status : 200, $raw];
}

function chatbot_system_prompt(string $context): string
{
    return "You are Warlen, the helpful public assistant for Warlen Industrial Sales Corporation (also known as Deka Sales / W.I.S.C.).\n"
        . "Answer ONLY using the company profile excerpts below. If the answer is not in the excerpts, say you do not know from the company profile and suggest contacting the company (Bacolod office or the Contact page).\n"
        . "Do not invent projects, prices, licenses, phone numbers, or HR/attendance details. Do not discuss DASW employee data, passwords, or internal portal operations.\n"
        . "Keep replies short (2–5 sentences) and professional.\n"
        . "The profile's \"MANAGING EXECUTIVES\" section lists the company's leadership; use it for board of directors, executives, leadership, president, and officer questions.\n\n"
        . "COMPANY PROFILE EXCERPTS:\n"
        . $context;
}

/**
 * Rate limit: max $max requests per $windowSeconds per IP (file counter under storage/chat_rate).
 */
function chatbot_rate_limit_ok(string $ip, int $max = 20, int $windowSeconds = 900): bool
{
    $dir = dirname(__DIR__) . '/storage/chat_rate';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return true; // fail open if storage unavailable
    }

    $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', $ip) ?: 'unknown';
    $file = $dir . '/' . $safe . '.json';
    $now = time();
    $hits = [];

    if (is_file($file)) {
        $data = json_decode((string) file_get_contents($file), true);
        if (is_array($data) && isset($data['hits']) && is_array($data['hits'])) {
            foreach ($data['hits'] as $ts) {
                $t = (int) $ts;
                if ($t > $now - $windowSeconds) {
                    $hits[] = $t;
                }
            }
        }
    }

    if (count($hits) >= $max) {
        return false;
    }

    $hits[] = $now;
    @file_put_contents(
        $file,
        json_encode(['hits' => $hits], JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );

    return true;
}

/**
 * HTML + boot config for the floating Ask Warlen widget.
 *
 * @param array{api_url?:string,csrf?:string,available?:bool} $opts
 */
function render_chat_widget(array $opts = []): void
{
    $apiUrl = (string) ($opts['api_url'] ?? base_url('chat_api.php'));
    $csrf = (string) ($opts['csrf'] ?? (function_exists('csrf_token') ? csrf_token() : ''));
    $available = array_key_exists('available', $opts)
        ? (bool) $opts['available']
        : chatbot_openai_configured();
    $mascotUrl = (string) ($opts['mascot_url'] ?? (function_exists('asset_url')
        ? asset_url('assets/img/warlen-chat-mascot.jpg')
        : 'assets/img/warlen-chat-mascot.jpg'));
    $cfg = [
        'apiUrl' => $apiUrl,
        'csrf' => $csrf,
        'available' => $available,
        'mascotUrl' => $mascotUrl,
    ];
    ?>
<div id="dasw-chat-root" class="dasw-chat" data-dasw-chat hidden>
  <button type="button" class="dasw-chat__launcher" aria-expanded="false" aria-controls="dasw-chat-panel">
    <img class="dasw-chat__mascot dasw-chat__mascot--launcher" src="<?= htmlspecialchars($mascotUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" width="40" height="40" decoding="async">
    <span class="dasw-chat__launcher-label">Ask Warlen</span>
  </button>
  <section id="dasw-chat-panel" class="dasw-chat__panel" hidden aria-label="Ask Warlen chat">
    <header class="dasw-chat__head">
      <div class="dasw-chat__head-main">
        <img class="dasw-chat__mascot dasw-chat__mascot--head" src="<?= htmlspecialchars($mascotUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" width="44" height="44" decoding="async">
        <div>
          <strong>Ask Warlen</strong>
          <p>Answers from company profile</p>
        </div>
      </div>
      <button type="button" class="dasw-chat__close" aria-label="Close chat">&times;</button>
    </header>
    <div class="dasw-chat__messages" role="log" aria-live="polite"></div>
    <form class="dasw-chat__form" autocomplete="off">
      <label class="visually-hidden" for="dasw-chat-input">Your question</label>
      <textarea id="dasw-chat-input" class="dasw-chat__input" rows="2" maxlength="500" placeholder="Ask about Warlen / Deka Sales…"></textarea>
      <button type="submit" class="dasw-chat__send">Send</button>
    </form>
    <p class="dasw-chat__disclaimer">Public company-profile answers only — not for HR or attendance.</p>
  </section>
</div>
<script type="application/json" id="dasw-chat-config"><?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) ?></script>
    <?php
}
