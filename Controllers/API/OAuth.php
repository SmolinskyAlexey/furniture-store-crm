<?php
declare(strict_types=1);
namespace Controllers\API;

/** Public PKCE OAuth adapted from Converter; persistence and grants belong to Furniture. */
final class OAuth
{
    private const ACCESS_TTL = 3600;
    private const REFRESH_TTL = 31536000;
    /** A repeat of the refresh token rotated this many seconds ago is a lost response or a parallel refresh, not theft. */
    private const REFRESH_REUSE_GRACE = 120;
    private const MAX_FAMILIES = 16;
    private const USED_REFRESH_KEEP = 256;
    public const BUSINESS_VERSION = 1;
    public const SUPPORTED_SCOPES = ['mcp', 'furniture.orders.read', 'furniture.cash.read'];
    private const CLIENTS = ['furniture-chatgpt' => 'ChatGPT', 'furniture-claude' => 'Claude', 'furniture-codex' => 'Codex', 'furniture-dify' => 'Dify', 'furniture-grok' => 'Grok'];
    public function __construct(private ?\Services\Mcp\OAuthStorage $storage = null) {}
    private function store(): \Services\Mcp\OAuthStorage
    { return $this->storage ??= new \Services\Mcp\MysqliOAuthStorage(); }

    public static function origin(): string
    {
        // Trusted deployment setting only; never construct OAuth URLs from the request Host.
        // Apache SetEnv allows publishing this public setting without moving secret .env files.
        $value = rtrim((string)($_ENV['MCP_PUBLIC_ORIGIN'] ?? $_SERVER['MCP_PUBLIC_ORIGIN']
            ?? $_SERVER['REDIRECT_MCP_PUBLIC_ORIGIN'] ?? (getenv('MCP_PUBLIC_ORIGIN') ?: '')), '/');
        if (preg_match('~^https://[a-z0-9][a-z0-9.-]*(?::[1-9][0-9]{0,4})?$~D', $value) !== 1) {
            throw new \RuntimeException('MCP_PUBLIC_ORIGIN must be configured');
        }
        return $value;
    }
    public static function resource(): string { return self::origin() . '/api/mcp/'; }
    public function shouldKeepSessionOpen(): bool { return true; }

    public function protectedResourceMetadata(): void
    {
        $this->getOnly();
        $this->json(['resource' => self::resource(), 'authorization_servers' => [self::origin()],
            'scopes_supported' => self::SUPPORTED_SCOPES, 'bearer_methods_supported' => ['header']]);
    }
    public function authorizationServerMetadata(): void
    {
        $this->getOnly();
        $this->json(['issuer' => self::origin(), 'authorization_response_iss_parameter_supported' => true,
            'authorization_endpoint' => self::origin() . '/mcp/oauth/authorize/',
            'token_endpoint' => self::origin() . '/api/oauth/token/', 'revocation_endpoint' => self::origin() . '/api/oauth/revoke/',
            'registration_endpoint' => self::origin() . '/api/oauth/register/',
            'response_types_supported' => ['code'], 'response_modes_supported' => ['query'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'], 'token_endpoint_auth_methods_supported' => ['none'],
            'code_challenge_methods_supported' => ['S256'], 'scopes_supported' => self::SUPPORTED_SCOPES]);
    }

    /** Restricted, idempotent RFC 7591 registration for the existing public client profiles.
     * Registration creates no authority or global rows; each consent creates its own token family. */
    public static function registrationMetadata(array $input): array
    {
        $uris = $input['redirect_uris'] ?? null;
        if (!is_array($uris) || !array_is_list($uris) || count($uris) !== 1 || !is_string($uris[0]) || strlen($uris[0]) > 300) {
            throw new \RuntimeException('invalid_redirect_uri');
        }
        $client = null;
        foreach (self::CLIENTS as $id => $name) { if (self::validRedirect($id, $uris[0])) { $client = $id; break; } }
        if ($client === null) { throw new \RuntimeException('invalid_redirect_uri'); }
        $requestedScope = self::scope(self::scalar($input, 'scope', 100) ?: 'mcp');
        $method = self::scalar($input, 'token_endpoint_auth_method', 80);
        $grants = $input['grant_types'] ?? ['authorization_code', 'refresh_token'];
        $responses = $input['response_types'] ?? ['code'];
        if (!in_array($method, ['', 'none'], true)
            || !is_array($grants) || !array_is_list($grants) || count($grants) < 1 || count($grants) > 2
            || !in_array('authorization_code', $grants, true) || count(array_unique($grants, SORT_REGULAR)) !== count($grants)
            || array_filter($grants, static fn ($grant) => !is_string($grant) || !in_array($grant, ['authorization_code', 'refresh_token'], true))
            || $responses !== ['code']) { throw new \RuntimeException('invalid_client_metadata'); }
        self::scalar($input, 'client_name', 255);
        return ['client_id' => $client, 'client_name' => self::CLIENTS[$client], 'redirect_uris' => $uris,
            'token_endpoint_auth_method' => 'none', 'grant_types' => $grants, 'response_types' => ['code'], 'scope' => $requestedScope];
    }
    public function register(): void
    {
        ini_set('display_errors', '0');
        try { $this->json(self::registrationMetadata($this->input()), 201); }
        catch (\Throwable $error) {
            $code = in_array($error->getMessage(), ['invalid_request', 'invalid_redirect_uri', 'invalid_client_metadata'], true)
                ? $error->getMessage() : 'invalid_request';
            $this->fail($code, 400);
        }
    }

    /** Pre-registered public clients have no secret. Codex uses RFC 8252 variable loopback ports. */
    public static function validRedirect(string $client, string $uri): bool
    {
        $parts = parse_url($uri);
        if (!is_array($parts) || isset($parts['user'], $parts['pass']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])) { return false; }
        $host = $parts['host'] ?? ''; $path = $parts['path'] ?? '';
        if ($client === 'furniture-chatgpt') {
            return ($parts['scheme'] ?? '') === 'https' && !isset($parts['port'])
                && in_array($host, ['chatgpt.com','chat.openai.com'], true)
                && ($path === '/connector_platform_oauth_redirect'
                    || preg_match('#^/(?:aip/[A-Za-z0-9._~-]+/oauth/callback|connector/oauth/(?:callback/)?[A-Za-z0-9._~-]{8,256})$#D', $path) === 1);
        }
        if ($client === 'furniture-dify') { return $uri === 'https://cloud.dify.ai/console/api/mcp/oauth/callback'; }
        if ($client === 'furniture-grok') { return $uri === 'https://grok.com/connectors-oauth-exchange-code/'; }
        if ($client === 'furniture-claude') {
            return ($parts['scheme'] ?? '') === 'https' && !isset($parts['port'])
                && in_array($host, ['claude.ai','app.claude.ai'], true) && preg_match('~^/api/mcp/auth_callback/?$~D', $path) === 1;
        }
        return $client === 'furniture-codex' && ($parts['scheme'] ?? '') === 'http'
            && in_array($host, ['127.0.0.1','localhost'], true) && isset($parts['port'])
            && $parts['port'] >= 1 && $parts['port'] <= 65535
            && preg_match('#^/(?:oauth/callback|callback(?:/[A-Za-z0-9._~-]{8,256})?)$#D', $path) === 1;
    }
    private static function validResource(string $resource): bool
    { return $resource === '' || hash_equals(self::resource(), $resource) || hash_equals(rtrim(self::resource(), '/'), $resource); }
    public static function authorizationRequest(array $input): array
    {
        $scope = self::scope(self::scalar($input, 'scope', 100) ?: 'mcp');
        $client = self::scalar($input, 'client_id', 80); $redirect = self::scalar($input, 'redirect_uri', 300);
        $state = self::scalar($input, 'state', 512); $challenge = self::scalar($input, 'code_challenge', 43);
        if (!isset(self::CLIENTS[$client]) || !self::validRedirect($client, $redirect)
            || ($input['response_type'] ?? '') !== 'code'
            || !self::validResource(self::scalar($input, 'resource', 300))
            || ($input['code_challenge_method'] ?? '') !== 'S256' || $state === ''
            || preg_match('/^[A-Za-z0-9_-]{43}$/D', $challenge) !== 1) { throw new \RuntimeException('invalid_request'); }
        return ['client_id' => $client, 'redirect_uri' => $redirect, 'state' => $state, 'resource' => self::resource(),
            'scope' => $scope, 'response_type' => 'code', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256'];
    }
    /** A bounded, browser-session-owned login continuation; never an arbitrary return URL. */
    public static function beginLogin(array $request): string
    {
        $request = self::authorizationRequest($request);
        $items = is_array($_SESSION['mcp_oauth_logins'] ?? null) ? $_SESSION['mcp_oauth_logins'] : [];
        $items = array_filter($items, static fn($entry)=>is_array($entry) && ($entry['expires_at'] ?? 0)>time());
        $ticket = 'olr_' . self::random();
        $items[$ticket] = ['request'=>$request, 'expires_at'=>time()+600];
        $_SESSION['mcp_oauth_logins'] = array_slice($items, -8, null, true);
        return $ticket;
    }
    public static function loginTicket(mixed $ticket): string
    {
        if ($ticket === null || $ticket === '') { return ''; }
        if (!is_string($ticket) || preg_match('/^olr_[A-Za-z0-9_-]{43}$/D', $ticket)!==1) { throw new \RuntimeException('invalid_request'); }
        $entry = $_SESSION['mcp_oauth_logins'][$ticket] ?? null;
        if (!is_array($entry) || ($entry['expires_at'] ?? 0)<=time() || !is_array($entry['request'] ?? null)) { throw new \RuntimeException('invalid_request'); }
        self::authorizationRequest($entry['request']);
        return $ticket;
    }
    public static function loginReturn(mixed $ticket): string
    {
        $ticket = self::loginTicket($ticket);
        return $ticket === '' ? '/' : '/mcp/oauth/authorize/?mcp_login=' . rawurlencode($ticket);
    }
    public static function takeLoginRequest(string $ticket): array
    {
        if (self::loginTicket($ticket)==='') { throw new \RuntimeException('invalid_request'); }
        $request = $_SESSION['mcp_oauth_logins'][$ticket]['request'];
        unset($_SESSION['mcp_oauth_logins'][$ticket]);
        return self::authorizationRequest($request);
    }
    private function localRedirect(string $path): never
    {
        header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer');
        header('Location: ' . $path, true, 302); exit;
    }
    public function authorize(): void
    {
        ini_set('display_errors', '0'); $stage = 'session';
        try {
            if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)
                || session_status() !== PHP_SESSION_ACTIVE) { $this->authorizationError($stage); }
            $userId = \System\Auth::getAuthUserId();
            if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                $stage = 'consent_input';
                $input = $this->input(); $nonce = self::scalar($input, 'consent_nonce', 100);
                $consent = $_SESSION['ai_oauth_consents'][$nonce] ?? null;
                unset($_SESSION['ai_oauth_consents'][$nonce]);
                if (!is_array($consent)) { $this->authorizationError('consent_missing'); }
                if (($consent['user_id'] ?? 0) !== $userId || $userId < 1) { $this->authorizationError('consent_account'); }
                if (($consent['expires_at'] ?? 0) <= time()) { $this->authorizationError('consent_expired'); }
                if (!hash_equals(self::origin(), (string) ($_SERVER['HTTP_ORIGIN'] ?? ''))) { $this->authorizationError('consent_origin'); }
                $stage = 'consent_payload';
                $payload = self::authorizationRequest($consent);
                // Optional expansion is chosen explicitly on this CSRF-bound consent page.
                if (($input['business_read'] ?? '') === '1') {
                    $payload['scope'] = $this->businessScope($userId);
                } elseif ($payload['scope'] !== 'mcp' && ($input['decision'] ?? '') === 'allow') {
                    $this->authorizationError('business_consent_required');
                }
                $values = ['state' => $payload['state'], 'iss' => self::origin()];
                $stage = 'issue_code';
                if (($input['decision'] ?? '') === 'allow') { $values['code'] = $this->createCode($userId, $payload); }
                else { $values['error'] = 'access_denied'; }
                $stage = 'redirect';
                header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer');
                header('Location: ' . $payload['redirect_uri'] . '?' . http_build_query($values, '', '&', PHP_QUERY_RFC3986), true, 302);
                exit;
            }
            if (isset($_GET['mcp_login'])) {
                $stage = 'login_resume'; $ticket = self::loginTicket($_GET['mcp_login']);
                if ($ticket === '') { throw new \RuntimeException('invalid_request'); }
                if ($userId < 1) { $this->localRedirect('/login/?mcp_oauth=' . rawurlencode($ticket)); }
                $payload = self::takeLoginRequest($ticket);
                $this->localRedirect('/mcp/oauth/authorize/?' . http_build_query($payload, '', '&', PHP_QUERY_RFC3986));
            }
            $stage = 'request';
            $payload = self::authorizationRequest($_GET);
            if ($userId < 1) { $this->localRedirect('/login/?mcp_oauth=' . rawurlencode(self::beginLogin($payload))); }
            $stage = 'binding'; $this->binding($userId);
            $stage = 'consent_page';
            $nonce = 'cns_' . self::random();
            $items = is_array($_SESSION['ai_oauth_consents'] ?? null) ? $_SESSION['ai_oauth_consents'] : [];
            $items = array_filter($items, static fn ($item) => is_array($item) && ($item['expires_at'] ?? 0) > time());
            $items[$nonce] = $payload + ['user_id' => $userId, 'expires_at' => time() + 300];
            $_SESSION['ai_oauth_consents'] = array_slice($items, -8, null, true);
            $this->consentPage($nonce, $payload);
        } catch (\Throwable $error) { $this->authorizationError($stage, $error); }
    }
    /** Safe diagnostics only: no exception message/SQL/arguments/session/token values. */
    private function authorizationError(string $stage, ?\Throwable $error = null): never
    {
        $kind = match (true) {
            $error instanceof \mysqli_sql_exception => 'database', $error instanceof \JsonException => 'stored_state',
            $error instanceof \TypeError => 'type_error', $error instanceof \ValueError => 'value_error',
            $error instanceof \ErrorException => 'runtime_warning', $error instanceof \Error => 'php_error',
            default => 'rejected',
        };
        $line = 0;
        if ($error !== null) {
            if ($error->getFile() === __FILE__) { $line = $error->getLine(); }
            else { foreach ($error->getTrace() as $frame) { if (($frame['file'] ?? '') === __FILE__) { $line = (int) ($frame['line'] ?? 0); break; } } }
        }
        $this->json(['error' => 'invalid_request', 'error_stage' => $stage, 'error_kind' => $kind,
            'error_line' => max(0, min(9999, $line))], 400);
    }
    public function token(): void
    {
        ini_set('display_errors', '0');
        try { $this->json($this->exchange($this->input())); }
        catch (\Throwable $error) {
            $code = in_array($error->getMessage(), ['invalid_request','invalid_client','invalid_grant','invalid_scope','unsupported_grant_type'], true)
                ? $error->getMessage() : 'temporarily_unavailable';
            $this->fail($code, $code === 'temporarily_unavailable' ? 503 : 400);
        }
    }
    public function revoke(): void
    {
        ini_set('display_errors', '0');
        try {
            $input = $this->input(); $client = self::scalar($input, 'client_id', 80);
            if (!isset(self::CLIENTS[$client])) { $this->fail('invalid_client', 400); }
            $this->revokeToken(self::scalar($input, 'token', 200), $client);
            $this->json(new \stdClass());
        } catch (\Throwable) { $this->fail('temporarily_unavailable', 503); }
    }

    /** Called only after browser login + CSRF-protected consent. */
    public function createCode(int $userId, array $payload): string
    {
        $payload = self::authorizationRequest($payload); $code = 'foc1.' . $userId . '.' . self::random();
        $this->mutate($userId, function (array &$state) use ($userId, $payload, $code): void {
            $binding = $this->binding($userId);
            $business = $payload['scope'] !== 'mcp';
            if ($business && self::scope($payload['scope']) !== $this->businessScope($userId)
                && $payload['scope'] !== 'mcp furniture.orders.read') { throw new \RuntimeException('invalid_request'); }
            if ($business && empty($binding['identity']['root']) && empty($binding['identity']['warehouse_id'])) { throw new \RuntimeException('invalid_request'); }
            if (str_contains($payload['scope'], 'furniture.cash.read') && empty($binding['identity']['root']) && empty($binding['identity']['warehouse_admin'])) { throw new \RuntimeException('invalid_request'); }
            if (count($state['codes']) >= 8) { throw new \RuntimeException('invalid_request'); }
            $client = $payload['client_id'];
            $state['clients'][$client] = ['client_id' => $client, 'name' => self::CLIENTS[$client],
                'approved_at' => time(), 'revoked' => false];
            unset($payload['state']);
            $state['codes'][hash('sha256', $code)] = $payload + $binding['identity'] + ['business_version' => $business ? self::BUSINESS_VERSION : 0, 'expires_at' => time() + 300];
        });
        return $code;
    }
    public function exchange(array $input): array
    {
        $client = self::scalar($input, 'client_id', 80);
        if (!isset(self::CLIENTS[$client]) || self::scalar($input, 'client_secret', 300) !== '') { throw new \RuntimeException('invalid_client'); }
        if (!self::validResource(self::scalar($input, 'resource', 300))) { throw new \RuntimeException('invalid_grant'); }
        $grant = self::scalar($input, 'grant_type', 40);
        if (!in_array($grant, ['authorization_code','refresh_token'], true)) { throw new \RuntimeException('unsupported_grant_type'); }
        $raw = self::scalar($input, $grant === 'refresh_token' ? 'refresh_token' : 'code', 200);
        $userId = self::locator($raw, $grant === 'refresh_token' ? 'for1' : 'foc1');
        if ($userId < 1) { throw new \RuntimeException('invalid_grant'); }
        $tokens = $this->mutate($userId, function (array &$state) use ($input, $client, $grant, $raw, $userId): ?array {
            $binding = $this->binding($userId); $hash = hash('sha256', $raw);
            if (!isset($state['clients'][$client]) || !empty($state['clients'][$client]['revoked'])) { return null; }
            if ($grant === 'authorization_code') {
                $code = $state['codes'][$hash] ?? null; $verifier = self::scalar($input, 'code_verifier', 128);
                if (!is_array($code) || ($code['expires_at'] ?? 0) <= time() || ($code['client_id'] ?? '') !== $client
                    || !$this->sameIdentity($code, $binding['identity']) || ($code['resource'] ?? '') !== self::resource()
                    || !hash_equals($code['redirect_uri'], self::scalar($input, 'redirect_uri', 300))
                    || preg_match('/^[A-Za-z0-9._~-]{43,128}$/D', $verifier) !== 1
                    || !hash_equals($code['code_challenge'], self::challenge($verifier))) { return null; }
                // Abandoned connections must not block a new login: drop the oldest families first.
                if (count($state['tokens']) >= self::MAX_FAMILIES) {
                    uasort($state['tokens'], static fn (array $a, array $b): int => ($a['created_at'] ?? 0) <=> ($b['created_at'] ?? 0));
                    $state['tokens'] = array_slice($state['tokens'], count($state['tokens']) - self::MAX_FAMILIES + 1, null, true);
                }
                unset($state['codes'][$hash]); $family = self::random();
                $entry = ['client_id' => $client, 'resource' => self::resource(), 'scope' => $code['scope'] ?? 'mcp', 'business_version' => $code['business_version'] ?? 0, 'created_at' => time(),
                    'expires_at' => time() + self::REFRESH_TTL, 'revoked' => false, 'used_refresh' => []] + $binding['identity'];
            } else {
                $family = null; $entry = null; $graceRetry = false; $now = time();
                foreach ($state['tokens'] as $key => $candidate) {
                    if (($candidate['client_id'] ?? '') !== $client) { continue; }
                    $inGrace = $now - (int) ($candidate['rotated_at'] ?? 0) <= self::REFRESH_REUSE_GRACE;
                    if (in_array($hash, $candidate['used_refresh'] ?? [], true)) {
                        // A retry of the token rotated a moment ago (lost response, parallel refresh) is not theft.
                        if ($inGrace && hash_equals((string) ($candidate['previous_refresh_hash'] ?? ''), $hash)) {
                            $family = $key; $entry = $candidate; $graceRetry = true; break;
                        }
                        $state['tokens'][$key]['revoked'] = true; return null; // committed replay revocation
                    }
                    if (hash_equals((string) ($candidate['refresh_hash'] ?? ''), $hash)
                        || ($inGrace && in_array($hash, $candidate['grace_refresh'] ?? [], true))) { $family = $key; $entry = $candidate; break; }
                }
                if (!is_string($family) || !is_array($entry) || !empty($entry['revoked'])
                    || ($entry['expires_at'] ?? 0) <= time() || ($entry['resource'] ?? '') !== self::resource()
                    || !$this->sameIdentity($entry, $binding['identity'])) { return null; }
                // Refresh never upgrades an old catalog token, even if the client requests new scopes.
                $requested = self::scalar($input, 'scope', 100);
                if ($requested !== '' && self::scope($requested) !== ($entry['scope'] ?? 'mcp')) { throw new \RuntimeException('invalid_scope'); }
                if ($graceRetry) {
                    // Both answers of the race stay usable until the grace window ends; whichever the client kept works.
                    $entry['grace_refresh'] = array_slice(array_merge($entry['grace_refresh'] ?? [], [(string) ($entry['refresh_hash'] ?? '')]), -4);
                } else {
                    $entry['used_refresh'] = array_slice(array_merge($entry['used_refresh'] ?? [], [$hash]), -self::USED_REFRESH_KEEP);
                    $entry['previous_refresh_hash'] = $hash; $entry['rotated_at'] = $now; $entry['grace_refresh'] = [];
                }
            }
            $access = 'foa1.' . $userId . '.' . self::random(); $refresh = 'for1.' . $userId . '.' . self::random();
            $entry['access_hash'] = hash('sha256', $access); $entry['refresh_hash'] = hash('sha256', $refresh);
            $entry['access_expires_at'] = time() + self::ACCESS_TTL; $state['tokens'][$family] = $entry;
            return ['access_token' => $access, 'refresh_token' => $refresh, 'token_type' => 'Bearer',
                'expires_in' => self::ACCESS_TTL, 'scope' => $entry['scope'] ?? 'mcp'];
        });
        if (!is_array($tokens)) { throw new \RuntimeException('invalid_grant'); }
        return $tokens;
    }
    public static function authenticateBearer(string $header): bool
    {
        try {
            $principal = (new self())->principal($header);
            return is_array($principal) && \System\Auth::activateAiAgentOAuthContext($principal['api'], $principal['user']);
        } catch (\Throwable) { return false; }
    }
    /** All authorization checks are fresh, not trusted from token metadata. */
    public function principal(string $header): ?array
    {
        if (preg_match('/^Bearer (foa1\.[1-9][0-9]{0,9}\.[A-Za-z0-9_-]{43})$/Di', $header, $match) !== 1) { return null; }
        $raw = $match[1]; $userId = self::locator($raw, 'foa1'); $row = $this->row($userId, false);
        $state = self::decode($row['mcp_oauth_state'] ?? null); $hash = hash('sha256', $raw); $binding = $this->binding($userId);
        foreach ($state['tokens'] as $family => $entry) {
            $client = $entry['client_id'] ?? '';
            if (hash_equals((string) ($entry['access_hash'] ?? ''), $hash) && empty($entry['revoked'])
                && ($entry['access_expires_at'] ?? 0) > time() && ($entry['expires_at'] ?? 0) > time()
                && ($entry['resource'] ?? '') === self::resource() && self::scope((string)($entry['scope'] ?? '')) === ($entry['scope'] ?? '')
                && isset(self::CLIENTS[$client], $state['clients'][$client]) && empty($state['clients'][$client]['revoked'])
                && $this->sameIdentity($entry, $binding['identity'])) {
                $scopes = explode(' ', $entry['scope']);
                $version = ($entry['business_version'] ?? 0) === self::BUSINESS_VERSION ? self::BUSINESS_VERSION : 0;
                if ($version !== self::BUSINESS_VERSION) { $scopes = ['mcp']; }
                $binding['api']['_mcp_scopes'] = $scopes;
                $binding['api']['_business_version'] = $version;
                return $binding + ['client_id'=>$client, 'connection_id'=>$family, 'scopes'=>$scopes];
            }
        }
        return null;
    }
    public function revokeToken(string $raw, string $client): void
    {
        $userId = self::locator($raw, str_starts_with($raw, 'for1.') ? 'for1' : 'foa1');
        if ($userId < 1) { return; }
        $this->mutate($userId, static function (array &$state) use ($raw, $client): void {
            $hash = hash('sha256', $raw);
            foreach ($state['tokens'] as &$entry) {
                if (($entry['client_id'] ?? '') === $client && (hash_equals((string) ($entry['access_hash'] ?? ''), $hash)
                    || hash_equals((string) ($entry['refresh_hash'] ?? ''), $hash)
                    || in_array($hash, $entry['used_refresh'] ?? [], true))) { $entry['revoked'] = true; }
            }
            unset($entry);
        });
    }

    /** Revocation endpoint for the list on /ai-assistant/; a GET opens that page. */
    public function connections(): void
    {
        ini_set('display_errors', '0');
        try {
            if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true) || session_status() !== PHP_SESSION_ACTIVE) {
                $this->fail('invalid_request', 400);
            }
            $userId = \System\Auth::getAuthUserId();
            if ($userId < 1) { header('Location: /login/', true, 302); exit; }
            if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                $input = $this->input(); $csrf = $_SESSION['mcp_connections_csrf'] ?? null;
                unset($_SESSION['mcp_connections_csrf']);
                if (!is_array($csrf) || ($csrf['user_id'] ?? 0) !== $userId || ($csrf['expires_at'] ?? 0) <= time()
                    || !hash_equals($csrf['nonce'], self::scalar($input, 'nonce', 100))
                    || !hash_equals(self::origin(), (string) ($_SERVER['HTTP_ORIGIN'] ?? ''))) { $this->fail('invalid_request', 400); }
                $this->revokeConnection($userId, self::scalar($input, 'connection_id', 43));
                header('Location: /ai-assistant/#connections', true, 303); exit;
            }
            header('Location: /ai-assistant/#connections', true, 302); exit;
        } catch (\Throwable) { $this->fail('temporarily_unavailable', 503); }
    }

    /**
     * Active connections of the logged-in account for the /ai-assistant/ page:
     * client name and dates only, never raw tokens or stored hashes.
     *
     * @return list<array{id:string,client:string,created_at:int,expires_at:int}>
     */
    public function connectionList(int $userId): array
    {
        $state = self::decode($this->row($userId, false)['mcp_oauth_state'] ?? null);
        $list = [];
        foreach ($state['tokens'] as $id => $entry) {
            if (!empty($entry['revoked']) || ($entry['expires_at'] ?? 0) <= time()) { continue; }
            $list[] = ['id' => (string)$id, 'client' => self::CLIENTS[$entry['client_id'] ?? ''] ?? 'AI',
                'created_at' => (int)($entry['created_at'] ?? 0), 'expires_at' => (int)$entry['expires_at']];
        }
        return $list;
    }

    /** One-use CSRF nonce for the revoke forms on /ai-assistant/ (checked in connections()). */
    public static function connectionsNonce(int $userId): string
    {
        $nonce = self::random();
        $_SESSION['mcp_connections_csrf'] = ['nonce' => $nonce, 'user_id' => $userId, 'expires_at' => time() + 1800];
        return $nonce;
    }

    /** The caller is the logged-in browser account, never a model-supplied user ID. */
    public function revokeConnection(int $userId, string $connectionId): void
    {
        if (preg_match('/^[A-Za-z0-9_-]{43}$/D', $connectionId) !== 1) { throw new \RuntimeException('invalid_request'); }
        $this->mutate($userId, static function (array &$state) use ($connectionId): void {
            if (isset($state['tokens'][$connectionId])) { $state['tokens'][$connectionId]['revoked'] = true; }
        });
    }

    private function binding(int $userId): array
    {
        $user = $this->store()->user($userId);
        if ((int)($user['id'] ?? 0) !== $userId || $userId < 1) { throw new \RuntimeException('invalid_grant'); }
        $api = $this->store()->grant();
        if ((int)($api['id'] ?? 0) < 1 || empty($api['can_get_list']) || ($api['tech_name'] ?? '') !== 'AgentAI') {
            throw new \RuntimeException('invalid_grant');
        }
        // Consent is read-only even if the existing legacy API has broader grants.
        $api = ['id'=>(int)$api['id'], 'tech_name'=>'AgentAI', 'can_get_list'=>1,
            'can_add'=>0, 'can_edit'=>0, 'can_delete'=>0, 'can_download_files'=>0];
        $identity = ['user_id'=>$userId, 'api_key_id'=>$api['id'], 'warehouse_id'=>(int)($user['warehouse_id'] ?? 0),
            'root'=>(int)($user['isRootAdmin'] ?? 0), 'warehouse_admin'=>(int)($user['isWarehouseAdmin'] ?? 0),
            'auth_version'=>(string)($user['auth_version'] ?? '')];
        unset($user['mcp_oauth_state'], $user['auth_version']);
        return ['api'=>$api, 'user'=>$user, 'identity'=>$identity];
    }
    private function sameIdentity(array $stored, array $current): bool
    { foreach ($current as $key=>$value) { if (($stored[$key] ?? null) !== $value) { return false; } } return true; }
    private function row(int $userId, bool $lock): array
    {
        $row = $this->store()->user($userId, $lock);
        if ((int)($row['id'] ?? 0) !== $userId || $userId < 1) { throw new \RuntimeException('invalid_grant'); }
        return $row;
    }
    private function mutate(int $userId, \Closure $operation): mixed
    {
        $store = $this->store(); $store->begin();
        try {
            $row = $this->row($userId, true); $state = self::decode($row['mcp_oauth_state'] ?? null);
            $state['codes'] = array_filter($state['codes'], static fn($entry)=>is_array($entry) && ($entry['expires_at'] ?? 0)>time());
            // Revoked families must not consume the 16 active-connection slots.
            $state['tokens'] = array_filter($state['tokens'], static fn($entry)=>is_array($entry) && empty($entry['revoked']) && ($entry['expires_at'] ?? 0)>time());
            $result = $operation($state); $json = json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            if (strlen($json)>5000000) { throw new \RuntimeException('invalid_request'); }
            $store->save($userId, $json); $store->commit(); return $result;
        } catch (\Throwable $error) { $store->rollback(); throw $error; }
    }
    private static function decode(mixed $raw): array
    {
        if ($raw === null || $raw === '') { return ['version' => 1, 'clients' => [], 'codes' => [], 'tokens' => []]; }
        if (!is_string($raw) || strlen($raw) > 5000000) { throw new \RuntimeException('invalid_grant'); }
        $state = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($state) || ($state['version'] ?? 0) !== 1 || !is_array($state['codes'] ?? null)
            || !is_array($state['tokens'] ?? null) || !is_array($state['clients'] ?? null)
            || count($state['codes']) > 8 || count($state['tokens']) > 16 || count($state['clients']) > count(self::CLIENTS)) { throw new \RuntimeException('invalid_grant'); }
        return $state;
    }
    public static function scope(string $value): string
    {
        $parts = explode(' ', $value);
        if (!in_array('mcp', $parts, true) || count($parts) !== count(array_unique($parts))
            || array_diff($parts, self::SUPPORTED_SCOPES)) { throw new \RuntimeException('invalid_scope'); }
        return implode(' ', array_values(array_intersect(self::SUPPORTED_SCOPES, $parts)));
    }
    private function businessScope(int $userId): string
    {
        $binding = $this->binding($userId); $u = $binding['identity'];
        if (empty($u['root']) && empty($u['warehouse_id'])) { throw new \RuntimeException('invalid_request'); }
        return 'mcp furniture.orders.read' . (!empty($u['root']) || !empty($u['warehouse_admin']) ? ' furniture.cash.read' : '');
    }
    private static function locator(string $raw, string $type): int
    { return preg_match('/^' . $type . '\.([1-9][0-9]{0,9})\.[A-Za-z0-9_-]{43}$/D', $raw, $match) === 1 ? (int) $match[1] : 0; }
    public static function challenge(string $verifier): string
    { return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='); }
    private static function random(): string { return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='); }
    private static function scalar(array $input, string $key, int $max): string
    {
        $value = $input[$key] ?? '';
        if (!is_string($value) || strlen($value) > $max || preg_match('/[\x00-\x1f\x7f]/', $value)) { throw new \RuntimeException('invalid_request'); }
        return $value;
    }
    private function input(): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { throw new \RuntimeException('invalid_request'); }
        $type = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''), 2)[0]));
        $raw = file_get_contents('php://input', false, null, 0, 16385);
        if (!is_string($raw) || strlen($raw) > 16384) { throw new \RuntimeException('invalid_request'); }
        if ($type === 'application/json') {
            try { $input = json_decode($raw, true, 8, JSON_THROW_ON_ERROR); }
            catch (\JsonException) { throw new \RuntimeException('invalid_request'); }
        }
        elseif ($type === 'application/x-www-form-urlencoded') { parse_str($raw, $input); }
        else { throw new \RuntimeException('invalid_request'); }
        if (!is_array($input)) { throw new \RuntimeException('invalid_request'); }
        return $input;
    }
    private function consentPage(string $nonce, array $payload): never
    {
        $payload = self::authorizationRequest($payload);
        $client = self::CLIENTS[$payload['client_id']]; $callback = $payload['redirect_uri'];
        $user = $this->binding(\System\Auth::getAuthUserId())['identity'];
        $canBusiness = !empty($user['root']) || !empty($user['warehouse_id']);
        $canCash = !empty($user['root']) || !empty($user['warehouse_admin']);
        $businessRequested = $payload['scope'] !== 'mcp';
        $businessScopeLabel = !empty($user['root']) ? 'Все склады: заказы, связанные оплаты, касса и очередь сверки.'
            : ('Склад №' . (int)$user['warehouse_id'] . ': ' . ($canCash ? 'заказы, связанные оплаты, касса и очередь сверки.' : 'только свои заказы, связанные оплаты и очередь сверки; общая касса недоступна.'));
        $styleNonce = self::random();
        // Keep browser form Origin intact, while never forwarding the OAuth query/path.
        header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('Referrer-Policy: strict-origin');
        header('X-Content-Type-Options: nosniff');
        // Chromium also checks the redirect after a form POST. Only the validated callback is permitted.
        header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$styleNonce'; form-action 'self' $callback; frame-ancestors 'none'; base-uri 'none'");
        require PATH . '/Tpl/oauth_consent.php';
        exit;
    }
    private function getOnly(): void
    { ini_set('display_errors', '0'); if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { $this->fail('invalid_request', 405); } }
    private function fail(string $code, int $status): never { $this->json(['error' => $code], $status); }
    private function json(array|object $value, int $status = 200): never
    {
        http_response_code($status); header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store'); header('Pragma: no-cache'); header('X-Content-Type-Options: nosniff');
        echo json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit;
    }
}
