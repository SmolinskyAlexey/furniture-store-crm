<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Core;

/**
 * Transport-neutral MCP Apps resource lifecycle.
 *
 * Projects own resource URIs, HTML, presenters and actions. The common core
 * owns validation, aliases, visibility, tool bindings and protocol metadata.
 */
final class AppUiEngine
{
    public const BUILDING = 'building';
    public const FROZEN = 'frozen';
    public const MIME_TYPE = 'text/html;profile=mcp-app';

    /** @var array<string,array<string,mixed>> */
    private array $resources = [];
    /** @var array<string,string> */
    private array $aliases = [];
    /** @var array<string,array<string,mixed>> */
    private array $toolBindings = [];
    private string $state = self::BUILDING;

    /** @param array<string,mixed> $definition */
    public function register(array $definition, bool $replace = false): self
    {
        $this->assertMutable();
        $uri = trim((string)($definition['uri'] ?? ''));
        self::assertResourceUri($uri);
        if (isset($this->resources[$uri]) && !$replace) {
            throw new \LogicException('Duplicate AppUI resource: ' . $uri);
        }
        if (isset($this->aliases[$uri]) && $this->aliases[$uri] !== $uri) {
            throw new \LogicException('AppUI resource URI is already registered as an alias: ' . $uri);
        }

        $reader = $definition['reader'] ?? null;
        if (!is_callable($reader)) {
            throw new \InvalidArgumentException('AppUI resource reader must be callable');
        }
        $mimeType = trim((string)($definition['mime_type'] ?? $definition['mimeType'] ?? self::MIME_TYPE));
        if ($mimeType === '' || strlen($mimeType) > 128 || preg_match('/[\x00-\x20\x7F]/', $mimeType) === 1) {
            throw new \InvalidArgumentException('Invalid AppUI resource mime type');
        }
        $aliases = $this->resourceUriList($definition['aliases'] ?? []);
        foreach ($aliases as $alias) {
            if ($alias === $uri) {
                continue;
            }
            if (isset($this->resources[$alias])) {
                throw new \LogicException('AppUI alias collides with a resource URI: ' . $alias);
            }
            if (isset($this->aliases[$alias]) && $this->aliases[$alias] !== $uri) {
                throw new \LogicException('Duplicate AppUI resource alias: ' . $alias);
            }
        }
        if (isset($definition['permission']) && !is_callable($definition['permission'])) {
            throw new \InvalidArgumentException('AppUI resource permission must be callable');
        }

        $definition['uri'] = $uri;
        $definition['name'] = $this->boundedText($definition['name'] ?? $uri, 'AppUI resource name', 200);
        $definition['description'] = $this->boundedText(
            $definition['description'] ?? $definition['name'],
            'AppUI resource description',
            2000,
        );
        $definition['mime_type'] = $mimeType;
        $definition['aliases'] = array_values(array_filter($aliases, static fn (string $alias): bool => $alias !== $uri));
        $definition['clients'] = $this->stringList($definition['clients'] ?? ['mcp'], 'AppUI resource clients');
        $definition['required_scopes'] = $this->stringList(
            $definition['required_scopes'] ?? [],
            'AppUI resource required scopes',
        );

        if ($replace && isset($this->resources[$uri])) {
            foreach ((array)$this->resources[$uri]['aliases'] as $oldAlias) {
                if (($this->aliases[$oldAlias] ?? null) === $uri) {
                    unset($this->aliases[$oldAlias]);
                }
            }
        }
        $this->resources[$uri] = $definition;
        $this->aliases[$uri] = $uri;
        foreach ($definition['aliases'] as $alias) {
            $this->aliases[$alias] = $uri;
        }
        return $this;
    }

    /**
     * @param array<string,mixed> $options
     */
    public function bindTool(string $tool, string $resourceUri, array $options = [], bool $replace = false): self
    {
        $this->assertMutable();
        $tool = trim($tool);
        if (preg_match('/^[A-Za-z0-9_.-]{1,128}$/', $tool) !== 1) {
            throw new \InvalidArgumentException('Invalid AppUI tool name');
        }
        self::assertResourceUri($resourceUri);
        if (isset($this->toolBindings[$tool]) && !$replace) {
            throw new \LogicException('Duplicate AppUI tool binding: ' . $tool);
        }
        $visibility = $this->stringList($options['visibility'] ?? ['model', 'app'], 'AppUI visibility');
        if ($visibility === [] || array_diff($visibility, ['model', 'app']) !== []) {
            throw new \InvalidArgumentException('AppUI visibility must contain only model or app');
        }
        $this->toolBindings[$tool] = [
            'tool' => $tool,
            'resource_uri' => $resourceUri,
            'clients' => $this->stringList($options['clients'] ?? ['mcp'], 'AppUI tool clients'),
            'required_scopes' => $this->stringList(
                $options['required_scopes'] ?? [],
                'AppUI tool required scopes',
            ),
            'visibility' => $visibility,
            'widget_accessible' => ($options['widget_accessible'] ?? true) === true,
        ];
        if (isset($options['permission'])) {
            if (!is_callable($options['permission'])) {
                throw new \InvalidArgumentException('AppUI tool permission must be callable');
            }
            $this->toolBindings[$tool]['permission'] = $options['permission'];
        }
        return $this;
    }

    public function unbindTool(string $tool): self
    {
        $this->assertMutable();
        unset($this->toolBindings[$tool]);
        return $this;
    }
    public function freeze(): self
    {
        if ($this->state === self::FROZEN) {
            return $this;
        }
        foreach ($this->toolBindings as $binding) {
            $canonical = $this->aliases[$binding['resource_uri']] ?? null;
            if ($canonical === null || !isset($this->resources[$canonical])) {
                throw new \LogicException(
                    'AppUI tool binding references an unknown resource: ' . $binding['resource_uri'],
                );
            }
        }
        $this->state = self::FROZEN;
        return $this;
    }

    public function state(): string
    {
        return $this->state;
    }

    /**
     * @param array<string,mixed> $context
     * @return list<array<string,mixed>>
     */
    public function catalog(array $context = [], ?string $client = null): array
    {
        $this->assertFrozen();
        $result = [];
        foreach ($this->resources as $definition) {
            if (!$this->visible($definition, $context, $client)) {
                continue;
            }
            $descriptor = self::descriptor(
                $definition['uri'],
                $definition['name'],
                $definition['description'],
                $definition['mime_type'],
            );
            if (is_array($definition['descriptor_meta'] ?? null) && $definition['descriptor_meta'] !== []) {
                $descriptor['_meta'] = $definition['descriptor_meta'];
            }
            $result[] = $descriptor;
        }
        return $result;
    }

    /**
     * A project reader may return:
     * - a non-empty HTML string;
     * - an array with html/CSP presentation options;
     * - a complete MCP contents envelope for a compatibility extension;
     * - null when the resource is unavailable.
     *
     * @param array<string,mixed> $context
     * @return array<string,mixed>|null
     */
    public function read(string $uri, array $context = [], ?string $client = null): ?array
    {
        $this->assertFrozen();
        if (!self::validResourceUri($uri)) {
            return null;
        }
        $canonical = $this->aliases[$uri] ?? null;
        $definition = $canonical === null ? null : ($this->resources[$canonical] ?? null);
        if (!is_array($definition) || !$this->visible($definition, $context, $client)) {
            return null;
        }
        try {
            $payload = ($definition['reader'])($uri, $context, $this->serializable($definition));
        } catch (\Throwable) {
            return null;
        }
        if (is_string($payload)) {
            return $payload === ''
                ? null
                : self::contents($uri, $payload, mimeType: $definition['mime_type']);
        }
        if (!is_array($payload)) {
            return null;
        }
        if (isset($payload['contents']) && is_array($payload['contents'])) {
            return $this->validatedContentsEnvelope($payload, $uri);
        }
        $html = $payload['html'] ?? null;
        if (!is_string($html) || $html === '') {
            return null;
        }
        return self::contents(
            $uri,
            $html,
            is_array($payload['resource_domains'] ?? null) ? $payload['resource_domains'] : [],
            is_string($payload['domain'] ?? null) ? $payload['domain'] : null,
            (string)($payload['description'] ?? 'Renders a safe structured-data payload.'),
            is_array($payload['connect_domains'] ?? null) ? $payload['connect_domains'] : [],
            is_array($payload['frame_domains'] ?? null) ? $payload['frame_domains'] : [],
            ($payload['prefers_border'] ?? true) === true,
            $definition['mime_type'],
        );
    }

    /**
     * @param array<string,mixed> $context
     */
    public function resourceUriForTool(string $tool, array $context = [], ?string $client = null): ?string
    {
        $this->assertFrozen();
        $binding = $this->toolBindings[$tool] ?? null;
        if (!is_array($binding) || !$this->visible($binding, $context, $client)) {
            return null;
        }
        $canonical = $this->aliases[$binding['resource_uri']] ?? null;
        $resource = $canonical === null ? null : ($this->resources[$canonical] ?? null);
        return is_array($resource) && $this->visible($resource, $context, $client)
            ? $canonical
            : null;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function toolMetadataFor(string $tool, array $context = [], ?string $client = null): array
    {
        $uri = $this->resourceUriForTool($tool, $context, $client);
        if ($uri === null) {
            return [];
        }
        $binding = $this->toolBindings[$tool];
        return self::toolMetadata(
            $uri,
            $binding['visibility'],
            $binding['widget_accessible'],
        );
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function resultMetadataFor(string $tool, array $context = [], ?string $client = null): array
    {
        $uri = $this->resourceUriForTool($tool, $context, $client);
        return $uri === null ? [] : self::resultMetadata($uri);
    }

    /** @param array<string,mixed> $context @return array<string,array<string,bool>> */
    public function capabilities(array $context = [], ?string $client = null): array
    {
        return self::serverCapabilities($this->catalog($context, $client) !== []);
    }

    /** @param list<string> $visibility @return array<string,mixed> */
    public static function toolMetadata(
        string $resourceUri,
        array $visibility = ['model', 'app'],
        bool $widgetAccessible = true,
    ): array {
        self::assertResourceUri($resourceUri);
        $allowed = [];
        foreach ($visibility as $value) {
            if (in_array($value, ['model', 'app'], true)) {
                $allowed[$value] = true;
            }
        }
        if ($allowed === []) {
            throw new \InvalidArgumentException('AppUI visibility must include model or app');
        }
        return [
            'ui' => [
                'resourceUri' => $resourceUri,
                'visibility' => array_keys($allowed),
            ],
            'openai/outputTemplate' => $resourceUri,
            'openai/widgetAccessible' => $widgetAccessible,
        ];
    }

    /** @return array<string,mixed> */
    public static function resultMetadata(string $resourceUri): array
    {
        self::assertResourceUri($resourceUri);
        return [
            'ui' => ['resourceUri' => $resourceUri],
            'openai/outputTemplate' => $resourceUri,
        ];
    }

    /** @return array<string,mixed> */
    public static function descriptor(
        string $resourceUri,
        string $name,
        string $description,
        string $mimeType = self::MIME_TYPE,
    ): array {
        self::assertResourceUri($resourceUri);
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('AppUI resource name must not be empty');
        }
        return [
            'uri' => $resourceUri,
            'name' => $name,
            'description' => trim($description),
            'mimeType' => $mimeType,
        ];
    }

    /**
     * @param list<string> $resourceDomains
     * @param list<string> $connectDomains
     * @param list<string> $frameDomains
     * @return array{contents:list<array<string,mixed>>}
     */
    public static function contents(
        string $resourceUri,
        string $html,
        array $resourceDomains = [],
        ?string $domain = null,
        string $description = 'Renders a safe structured-data payload.',
        array $connectDomains = [],
        array $frameDomains = [],
        bool $prefersBorder = true,
        string $mimeType = self::MIME_TYPE,
    ): array {
        self::assertResourceUri($resourceUri);
        if ($html === '') {
            throw new \InvalidArgumentException('AppUI HTML must not be empty');
        }
        $resourceDomains = self::httpsOrigins($resourceDomains);
        $connectDomains = self::httpsOrigins($connectDomains);
        $frameDomains = self::httpsOrigins($frameDomains);
        $domain = $domain === null ? null : self::httpsOrigin($domain);
        $resourceMeta = [
            'ui' => [
                'prefersBorder' => $prefersBorder,
                'csp' => [
                    'connectDomains' => $connectDomains,
                    'resourceDomains' => $resourceDomains,
                    'frameDomains' => $frameDomains,
                ],
            ],
            'openai/widgetPrefersBorder' => $prefersBorder,
            'openai/widgetDescription' => trim($description),
            'openai/widgetCSP' => [
                'connect_domains' => $connectDomains,
                'resource_domains' => $resourceDomains,
                'frame_domains' => $frameDomains,
            ],
        ];
        if ($domain !== null) {
            $resourceMeta['ui']['domain'] = $domain;
            $resourceMeta['openai/widgetDomain'] = $domain;
        }
        return [
            'contents' => [[
                'uri' => $resourceUri,
                'mimeType' => $mimeType,
                'text' => $html,
                '_meta' => $resourceMeta,
            ]],
        ];
    }

    /** @return array<string,array<string,bool>> */
    public static function serverCapabilities(bool $enabled): array
    {
        return $enabled
            ? ['resources' => ['subscribe' => false, 'listChanged' => false]]
            : [];
    }

    public static function validResourceUri(string $resourceUri): bool
    {
        return preg_match('#^ui://[A-Za-z0-9._~!$&\'()*+,;=:@%/-]{1,500}$#', $resourceUri) === 1;
    }

    private static function assertResourceUri(string $resourceUri): void
    {
        if (!self::validResourceUri($resourceUri)) {
            throw new \InvalidArgumentException('Invalid AppUI resource URI');
        }
    }

    /** @param array<string,mixed> $definition */
    private function visible(array $definition, array $context, ?string $client): bool
    {
        $clients = is_array($definition['clients'] ?? null) ? $definition['clients'] : [];
        if ($client !== null && $client !== '' && $clients !== [] && !in_array($client, $clients, true)) {
            return false;
        }
        $requiredScopes = is_array($definition['required_scopes'] ?? null)
            ? $definition['required_scopes']
            : [];
        $actualScopes = is_array($context['auth']['scopes'] ?? null)
            ? $context['auth']['scopes']
            : [];
        if (array_diff($requiredScopes, $actualScopes) !== []) {
            return false;
        }
        $permission = $definition['permission'] ?? null;
        if ($permission === null) {
            return true;
        }
        try {
            return $permission($context) === true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** @param array<string,mixed> $definition @return array<string,mixed> */
    private function serializable(array $definition): array
    {
        unset($definition['reader'], $definition['permission']);
        return $definition;
    }

    /** @param array<string,mixed> $payload @return array<string,mixed>|null */
    private function validatedContentsEnvelope(array $payload, string $requestedUri): ?array
    {
        $contents = array_values($payload['contents']);
        if ($contents === []) {
            return null;
        }
        foreach ($contents as &$item) {
            if (!is_array($item) || !is_string($item['text'] ?? null) || $item['text'] === '') {
                return null;
            }
            $item['uri'] = $requestedUri;
            $mimeType = trim((string)($item['mimeType'] ?? self::MIME_TYPE));
            if ($mimeType === '' || strlen($mimeType) > 128) {
                return null;
            }
            $item['mimeType'] = $mimeType;
        }
        unset($item);
        $payload['contents'] = $contents;
        return $payload;
    }

    /** @return list<string> */
    private function resourceUriList(mixed $value): array
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Invalid AppUI aliases');
        }
        $result = [];
        foreach ($value as $uri) {
            $uri = trim((string)$uri);
            self::assertResourceUri($uri);
            $result[$uri] = true;
        }
        return array_keys($result);
    }

    /** @return list<string> */
    private function stringList(mixed $value, string $label): array
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Invalid ' . $label);
        }
        $result = [];
        foreach ($value as $item) {
            $item = trim((string)$item);
            if ($item === '' || strlen($item) > 256 || preg_match('/[\x00-\x1F\x7F]/', $item) === 1) {
                throw new \InvalidArgumentException('Invalid ' . $label);
            }
            $result[$item] = true;
        }
        return array_keys($result);
    }

    private function boundedText(mixed $value, string $label, int $maxLength): string
    {
        $value = trim((string)$value);
        if ($value === '' || strlen($value) > $maxLength || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) === 1) {
            throw new \InvalidArgumentException('Invalid ' . $label);
        }
        return $value;
    }

    /** @param list<string> $origins @return list<string> */
    private static function httpsOrigins(array $origins): array
    {
        $result = [];
        foreach ($origins as $origin) {
            $normalized = self::httpsOrigin((string)$origin);
            if ($normalized !== null) {
                $result[$normalized] = true;
            }
        }
        return array_keys($result);
    }

    private static function httpsOrigin(string $origin): ?string
    {
        $origin = rtrim(trim($origin), '/');
        if ($origin === '' || filter_var($origin, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        if (strtolower((string)parse_url($origin, PHP_URL_SCHEME)) !== 'https') {
            return null;
        }
        if ((string)parse_url($origin, PHP_URL_USER) !== '' || (string)parse_url($origin, PHP_URL_PASS) !== '') {
            return null;
        }
        $path = (string)parse_url($origin, PHP_URL_PATH);
        if ($path !== '' && $path !== '/') {
            return null;
        }
        if (parse_url($origin, PHP_URL_QUERY) !== null || parse_url($origin, PHP_URL_FRAGMENT) !== null) {
            return null;
        }
        return $origin;
    }

    private function assertMutable(): void
    {
        if ($this->state === self::FROZEN) {
            throw new \LogicException('AppUI catalog is frozen');
        }
    }

    private function assertFrozen(): void
    {
        if ($this->state !== self::FROZEN) {
            throw new \LogicException('AppUI catalog must be frozen before discovery or reading');
        }
    }
}
