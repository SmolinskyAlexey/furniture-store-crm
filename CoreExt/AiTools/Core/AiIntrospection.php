<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Core;

/**
 * Shared context and capability bootstrap for AI transports.
 *
 * Projects still own their business catalogs and ACL. This helper only keeps
 * the transport-facing getContext/getCapabilities shape and lookup behavior
 * consistent across product integrations, MCP, GPT Actions, chat, and voice.
 */
final class AiIntrospection
{
    public const CONTEXT_TOOL = 'getContext';
    public const CAPABILITIES_TOOL = 'getCapabilities';

    /** @return array<string,mixed> */
    public static function context(array $input): array
    {
        $actor = self::safeMap($input['actor'] ?? []);
        $connection = self::safeMap($input['connection'] ?? []);
        $portal = self::safeMap($input['portal'] ?? []);
        $capabilities = self::safeMap($input['capabilities'] ?? []);

        $result = [
            'schema_version' => '1.0',
            'actor' => $actor === [] ? (object)[] : $actor,
            'connection' => $connection === [] ? (object)[] : $connection,
            'capabilities' => $capabilities === [] ? (object)[] : $capabilities,
        ];
        if ($portal !== []) {
            $result['portal'] = $portal;
        }
        foreach (['channel', 'locale', 'timezone', 'capability_version'] as $key) {
            if (array_key_exists($key, $input) && is_scalar($input[$key])) {
                $result[$key] = (string)$input[$key];
            }
        }
        return $result;
    }

    /** @return array<string,mixed> */
    public static function capabilities(array $arguments, array $manifest, array $options = []): array
    {
        $mode = trim((string)($arguments['mode'] ?? 'summary'));
        if ($mode === '') {
            $mode = 'summary';
        }
        $modes = self::list($options['modes'] ?? [
            'summary', 'tool', 'object', 'action', 'workflow', 'analytics', 'report', 'resource', 'search',
        ]);
        if (!in_array($mode, $modes, true)) {
            throw self::invalidInput('arguments.mode', 'enum', $mode, $modes);
        }

        if ($mode === 'summary') {
            $result = self::summary($manifest, $options);
            $release = $options['server_release'] ?? $manifest['project_capabilities']['server_release'] ?? null;
            if (is_string($release) && $release !== '') { $result['server_release'] = $release; }
            if (array_key_exists('client_tool_names', $arguments) && !is_array($arguments['client_tool_names'])) {
                throw self::invalidInput('arguments.client_tool_names', 'array', null);
            }
            $result['tool_catalog_status'] = self::toolCatalogStatus($result['tools'], $arguments['client_tool_names'] ?? null);
            return $result;
        }
        if ($mode === 'search') {
            return self::search($arguments, $manifest);
        }

        $name = trim((string)($arguments['name'] ?? ''));
        if ($name === '') {
            throw self::invalidInput('arguments.name', 'required', $arguments['name'] ?? null);
        }
        return self::selected($mode, $name, $manifest, $options);
    }

    /** @return list<array<string,mixed>> */
    public static function toolDefinitions(array $options = []): array
    {
        $contextDescription = trim((string)($options['context_description'] ?? 'Get the current actor, connection, locale and compact capability map. Call once at the beginning of a session.'));
        $capabilitiesDescription = trim((string)($options['capabilities_description'] ?? 'Initialize the connection and discover available tools; then lazily inspect a specific tool, object, action, workflow, analytics report or resource.'));
        $capabilitiesDescription .= ' Compare this live catalog with callable tools. Missing tools require Refresh and a new chat.';
        return [
            self::readOnlyTool(self::CONTEXT_TOOL, 'Get context', $contextDescription, self::schema([])),
            self::readOnlyTool(self::CAPABILITIES_TOOL, 'Get capabilities', $capabilitiesDescription, self::schema([
                'mode' => [
                    'type' => 'string',
                    'enum' => self::list($options['modes'] ?? ['summary', 'tool', 'object', 'action', 'workflow', 'analytics', 'report', 'resource', 'search']),
                    'default' => 'summary',
                ],
                'name' => [
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => 128,
                ],
                'query' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 160],
                'client_tool_names' => ['type' => 'array', 'maxItems' => 512, 'uniqueItems' => true,
                    'description' => 'Optional exact MCP names actually callable by the client, only for summary diagnostics. Omit if unknown. Does not grant access or refresh tools.',
                    'items' => ['type' => 'string', 'pattern' => '^[A-Za-z0-9_.-]{1,128}$', 'maxLength' => 128]],
            ])),
        ];
    }

    /** The host cannot observe the client's cached callable tools without an explicit client report. */
    public static function toolCatalogStatus(array $tools, ?array $clientToolNames = null): array
    {
        $names = array_values(array_unique(array_map(
            static fn (array $tool): string => (string)$tool['name'], $tools,
        )));
        $status = [
            'source' => 'live_server',
            'comparison_performed' => $clientToolNames !== null,
            'client_snapshot_source' => $clientToolNames === null ? 'not_observable_by_server' : 'client_reported',
            'refresh_required' => null,
            'instruction' => 'Compare the tools in this summary with the tools actually callable in your session. If a required tool is missing, name it and ask the user to Refresh the existing MCP connection, then start a new chat. Reading a schema does not make that tool callable. Do not claim automatic catalog refresh or that a missing tool was executed.',
        ];
        if ($clientToolNames === null) { return $status; }
        if (count($clientToolNames) > 512 || !array_is_list($clientToolNames)) {
            throw self::invalidInput('arguments.client_tool_names', 'bounded_list', null);
        }
        foreach ($clientToolNames as $name) {
            if (!is_string($name) || preg_match('/^[A-Za-z0-9_.-]{1,128}$/D', $name) !== 1) {
                throw self::invalidInput('arguments.client_tool_names', 'tool_name', null);
            }
        }
        $clientToolNames = array_values(array_unique($clientToolNames));
        $status['missing_tools'] = array_values(array_diff($names, $clientToolNames));
        $status['tools_not_on_server'] = array_values(array_diff($clientToolNames, $names));
        $status['refresh_required'] = $status['missing_tools'] !== [] || $status['tools_not_on_server'] !== [];
        return $status;
    }

    /** @return array<string,mixed> */
    public static function toolOutputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['ok', 'data', 'warnings', 'meta'],
            'additionalProperties' => true,
            'properties' => [
                'ok' => ['type' => 'boolean', 'const' => true],
                'data' => ['type' => 'object', 'additionalProperties' => true],
                'warnings' => ['type' => 'array', 'items' => ['type' => 'string']],
                'meta' => ['type' => 'object', 'additionalProperties' => true],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function summary(array $manifest, array $options): array
    {
        $tools = self::toolList($manifest['tools'] ?? []);
        $connection = self::safeMap($manifest['connection'] ?? []);
        $actor = self::safeMap($manifest['actor'] ?? []);
        $project = self::safeMap($manifest['project_capabilities'] ?? []);
        $sections = self::sections($manifest);

        $result = [
            'schema_version' => '1.0',
            'connection' => $connection === [] ? (object)[] : $connection,
            'actor' => $actor === [] ? (object)[] : $actor,
            'tools' => $tools,
            'tool_catalog_hash' => self::hash($tools),
            'project_capabilities' => $project === [] ? (object)[] : $project,
        ];
        foreach ($sections as $name => $items) {
            $result[$name] = $items;
        }
        if (isset($manifest['resources']) && is_array($manifest['resources'])) {
            $result['resource_catalog_hash'] = self::hash($manifest['resources']);
        }
        $hashPayload = ['tools' => $tools] + $sections;
        if (isset($manifest['resources'])) {
            $hashPayload['resources'] = $manifest['resources'];
        }
        $result['catalog_hash'] = self::hash($hashPayload);

        $extras = is_callable($options['summary_extras'] ?? null)
            ? $options['summary_extras']($manifest, $result)
            : [];
        if (is_array($extras)) {
            $result += $extras;
        }
        return $result;
    }

    /** @return array<string,mixed> */
    private static function search(array $arguments, array $manifest): array
    {
        $query = self::lowercase(trim((string)($arguments['query'] ?? '')));
        if ($query === '') {
            throw self::invalidInput('arguments.query', 'required', $arguments['query'] ?? null);
        }
        $terms = array_values(array_unique(array_filter(
            preg_split('/\s+/', $query) ?: [],
            static fn (string $term): bool => $term !== '',
        )));
        $matches = [];
        foreach (self::searchableSections($manifest) as $section => $items) {
            foreach ($items as $name => $definition) {
                $haystack = self::searchText($section, (string)$name, $definition);
                $matchedTerms = array_values(array_filter(
                    $terms,
                    static fn (string $term): bool => str_contains($haystack, $term),
                ));
                if ($matchedTerms !== []) {
                    $matches[] = [
                        'type' => self::singular($section),
                        'name' => (string)$name,
                        'matched_terms' => $matchedTerms,
                    ];
                }
            }
        }
        return ['query' => $query, 'matches' => $matches];
    }

    /** @return array<string,mixed> */
    private static function selected(string $mode, string $name, array $manifest, array $options): array
    {
        if ($mode === 'action') {
            foreach (self::catalogMap($manifest['objects'] ?? []) as $entity => $definition) {
                foreach (self::map($definition['actions'] ?? []) as $actionName => $actionDefinition) {
                    if ($name === (string)$actionName || $name === $entity . '.' . (string)$actionName) {
                        return [
                            'type' => 'action',
                            'name' => (string)$actionName,
                            'entity' => $entity,
                            'definition' => $actionDefinition,
                        ];
                    }
                }
            }
            throw self::capabilityUnavailable($mode, $name, $manifest);
        }

        $section = match ($mode) {
            'tool' => 'tools',
            'object' => 'objects',
            'workflow' => 'workflows',
            'analytics' => 'analytics',
            'report' => isset($manifest['reports']) ? 'reports' : 'analytics',
            'resource' => 'resources',
            default => $mode . 's',
        };
        $items = $section === 'tools'
            ? self::toolMap($manifest['tools'] ?? [])
            : self::catalogMap($manifest[$section] ?? []);
        if (!array_key_exists($name, $items)) {
            throw self::capabilityUnavailable($mode, $name, $manifest);
        }

        $result = ['type' => $mode, 'name' => $name, 'definition' => $items[$name]];
        $projector = $options['projector'] ?? null;
        if (is_callable($projector)) {
            $extra = $projector($mode, $name, $items[$name], $manifest);
            if (is_array($extra)) {
                $result += $extra;
            }
        }
        return $result;
    }

    /** @return array<string,list<string>> */
    private static function sections(array $manifest): array
    {
        $sections = [];
        foreach (['objects', 'workflows', 'analytics', 'reports', 'resources'] as $section) {
            if (!isset($manifest[$section]) || !is_array($manifest[$section])) {
                continue;
            }
            $sections[$section] = self::catalogNames($manifest[$section]);
        }
        return $sections;
    }

    /** @return array<string,array<string,mixed>> */
    private static function searchableSections(array $manifest): array
    {
        $sections = ['tools' => self::toolMap($manifest['tools'] ?? [])];
        foreach (['objects', 'workflows', 'analytics', 'reports', 'resources'] as $section) {
            if (isset($manifest[$section]) && is_array($manifest[$section])) {
                $sections[$section] = self::catalogMap($manifest[$section]);
            }
        }
        return $sections;
    }

    /** @return list<array<string,mixed>> */
    private static function toolList(mixed $definitions, bool $includeSchema = false): array
    {
        $tools = [];
        $seen = [];
        foreach (is_array($definitions) ? $definitions : [] as $definition) {
            if (!is_array($definition)) {
                throw new \InvalidArgumentException('Capability tool definition must be an array');
            }
            $name = trim((string)($definition['name'] ?? ''));
            $description = trim((string)($definition['description'] ?? ''));
            $schema = $definition['inputSchema'] ?? $definition['input_schema'] ?? null;
            if (preg_match('/^[A-Za-z0-9_.-]{1,128}$/', $name) !== 1
                || $description === ''
                || !is_array($schema)
                || ($schema['type'] ?? null) !== 'object') {
                throw new \InvalidArgumentException('Invalid capability tool definition');
            }
            if (isset($seen[$name])) {
                throw new \LogicException('Duplicate capability tool: ' . $name);
            }
            $seen[$name] = true;
            $annotations = $definition['annotations'] ?? [];
            $tool = [
                'name' => $name,
                'title' => trim((string)($definition['title'] ?? '')) ?: $name,
                'description' => $description,
                'annotations' => is_array($annotations) ? $annotations : [],
                'risk' => is_array($definition['risk'] ?? null) ? $definition['risk'] : (object)[],
            ];
            if ($includeSchema) {
                $tool['input_schema'] = $schema;
            }
            $tools[] = $tool;
        }
        return $tools;
    }

    /** @return array<string,array<string,mixed>> */
    private static function toolMap(mixed $definitions): array
    {
        $map = [];
        foreach (self::toolList($definitions, true) as $definition) {
            $map[(string)$definition['name']] = $definition;
        }
        return $map;
    }

    /** @return array<string,mixed> */
    private static function readOnlyTool(string $name, string $title, string $description, array $inputSchema): array
    {
        return [
            'name' => $name,
            'title' => $title,
            'description' => $description,
            'input_schema' => $inputSchema,
            'output_schema' => self::toolOutputSchema(),
            'risk' => ['class' => 'safe_read', 'confirmation' => 'none'],
            'annotations' => [
                'readOnlyHint' => true,
                'destructiveHint' => false,
                'idempotentHint' => true,
                'openWorldHint' => false,
            ],
        ];
    }

    /** @param array<string,mixed> $properties @return array<string,mixed> */
    private static function schema(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties === [] ? (object)[] : $properties,
            'required' => [],
            'additionalProperties' => false,
        ];
    }

    /** @return list<string> */
    private static function list(mixed $value): array
    {
        $items = is_array($value) ? $value : [];
        $result = [];
        foreach ($items as $item) {
            $item = trim((string)$item);
            if ($item !== '') {
                $result[$item] = true;
            }
        }
        return array_keys($result);
    }

    /** @return array<string,mixed> */
    private static function safeMap(mixed $value): array
    {
        $map = self::map($value);
        foreach (['access_token', 'refresh_token', 'authorization_code', 'client_secret', 'cookie', 'raw_token'] as $secret) {
            unset($map[$secret]);
        }
        return $map;
    }

    /** @return array<string,mixed> */
    private static function map(mixed $value): array
    {
        return is_array($value) && !array_is_list($value) ? $value : [];
    }

    /** @return list<string> */
    private static function catalogNames(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        if (!array_is_list($value)) {
            return array_keys($value);
        }

        $names = [];
        foreach ($value as $item) {
            if (!is_array($item)) {
                $name = trim((string)$item);
            } else {
                $name = self::catalogPrimaryName($item);
            }
            if ($name !== '') {
                $names[$name] = true;
            }
        }
        return array_keys($names);
    }

    /** @return array<string,mixed> */
    private static function catalogMap(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        if (!array_is_list($value)) {
            return $value;
        }

        $map = [];
        foreach ($value as $item) {
            if (!is_array($item)) {
                continue;
            }
            foreach (self::catalogAliases($item) as $alias) {
                $map[$alias] = $item;
            }
        }
        return $map;
    }

    /** @return list<string> */
    private static function catalogAliases(array $item): array
    {
        $aliases = [];
        foreach (['name', 'uri', 'template_uri', 'id'] as $key) {
            if (isset($item[$key]) && is_scalar($item[$key])) {
                $alias = trim((string)$item[$key]);
                if ($alias !== '') {
                    $aliases[$alias] = true;
                }
            }
        }
        return array_keys($aliases);
    }

    private static function catalogPrimaryName(array $item): string
    {
        foreach (['name', 'uri', 'template_uri', 'id'] as $key) {
            if (isset($item[$key]) && is_scalar($item[$key])) {
                $name = trim((string)$item[$key]);
                if ($name !== '') {
                    return $name;
                }
            }
        }
        return '';
    }

    private static function hash(mixed $value): string
    {
        return hash('sha256', json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private static function searchText(string $section, string $name, mixed $definition): string
    {
        $parts = [$section, $name];
        self::appendSearchParts($definition, $parts);
        return self::lowercase(implode(' ', $parts));
    }

    /** @param list<string> $parts */
    private static function appendSearchParts(mixed $value, array &$parts): void
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                if (is_string($key)) {
                    $parts[] = $key;
                }
                self::appendSearchParts($item, $parts);
            }
            return;
        }
        if (is_scalar($value)) {
            $parts[] = (string)$value;
        }
    }

    private static function lowercase(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value) : strtolower($value);
    }

    private static function singular(string $section): string
    {
        return match ($section) {
            'objects' => 'object',
            'workflows' => 'workflow',
            'analytics' => 'analytics',
            'reports' => 'report',
            'resources' => 'resource',
            default => 'tool',
        };
    }

    private static function invalidInput(string $path, string $rule, mixed $actual = null, ?array $allowed = null): \InvalidArgumentException
    {
        $suffix = $allowed === null ? '' : ' Allowed: ' . implode(', ', array_map('strval', $allowed));
        return new \InvalidArgumentException($path . ' failed ' . $rule . '.' . $suffix);
    }

    private static function capabilityUnavailable(string $mode, string $name, array $manifest): \OutOfBoundsException
    {
        unset($manifest);
        return new \OutOfBoundsException('Capability is not available: ' . $mode . ' ' . $name);
    }
}
