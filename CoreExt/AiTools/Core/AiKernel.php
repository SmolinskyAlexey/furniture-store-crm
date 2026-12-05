<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Core;

use CoreExt\AiTools\Execution\MachineError;

/**
 * Transport-neutral catalog, discovery, capability and tool-dispatch owner.
 *
 * Definitions are normalized arrays because every external boundary is JSON.
 * Concrete object/workflow/report/resource handlers are registered by a host
 * project; this class contains no project names, models, SQL or routes.
 */
final class AiKernel
{
    public const BUILDING = 'building';
    public const PROJECT_INJECTED = 'project_injected';
    public const PORTAL_INJECTED = 'portal_injected';
    public const FROZEN = 'frozen';

    /** @var array<string,array<string,array<string,mixed>>> */
    private array $catalog = ['tools' => []];

    private string $state = self::BUILDING;
    private ObjectEngine $objects;
    private WorkflowEngine $workflows;
    private ReportEngine $reports;
    private AppUiEngine $appUi;

    /** @param array<string,mixed> $options */
    public function __construct(
        array $options = [],
        ?ObjectEngine $objects = null,
        ?WorkflowEngine $workflows = null,
        ?ReportEngine $reports = null,
        ?AppUiEngine $appUi = null,
    )
    {
        $this->objects = $objects ?? new ObjectEngine();
        $this->workflows = $workflows ?? new WorkflowEngine();
        $this->reports = $reports ?? new ReportEngine();
        $this->appUi = $appUi ?? new AppUiEngine();
        if (($options['register_capabilities'] ?? true) !== true) {
            return;
        }
        foreach (AiIntrospection::toolDefinitions() as $definition) {
            $name = (string)$definition['name'];
            $isContext = $name === AiIntrospection::CONTEXT_TOOL;
            $definition['publication'] = [
                'kind' => 'business_data',
                'http_action' => [
                    'operation_id' => $name,
                    'path' => $isContext ? '/api/gpt-actions/context/' : '/api/gpt-actions/capabilities/',
                    'method' => 'post',
                ],
            ];
            $definition['required_scopes'] = $options['introspection_required_scopes'] ?? $options['capabilities_required_scopes'] ?? [];
            $definition['handler'] = function (array $arguments, array $context) use ($name): array {
                $data = $name === AiIntrospection::CONTEXT_TOOL
                    ? $this->context($context, (string)($context['channel'] ?? ''))
                    : $this->capabilities(
                        $context,
                        is_array($context['connection'] ?? null)
                            ? $context['connection']
                            : (is_array($context['auth'] ?? null) ? $context['auth'] : []),
                        is_array($context['project_capabilities'] ?? null) ? $context['project_capabilities'] : [],
                        (string)($context['channel'] ?? ''),
                        $arguments,
                    );
                return ['ok' => true, 'data' => $data, 'warnings' => []];
            };
            $this->registerTool($definition);
        }
    }

    /** @param array<string,mixed> $definition */
    public function registerTool(array $definition, bool $replace = false): self
    {
        $definition = $this->normalizeTool($definition);
        $name = $definition['name'];
        if (isset($this->catalog['tools'][$name]) && !$replace) {
            throw new \LogicException('Duplicate tool: ' . $name);
        }
        if (isset($definition['ui_resource']) && $definition['ui_resource'] !== null) {
            $this->appUi->bindTool($name, (string)$definition['ui_resource'], [
                'required_scopes' => $definition['required_scopes'],
                'permission' => $definition['permission'] ?? null,
                'visibility' => $definition['ui_visibility'] ?? ['model', 'app'],
                'widget_accessible' => ($definition['ui_widget_accessible'] ?? true) === true,
            ], $replace);
            $definition['_meta'] = (is_array($definition['_meta'] ?? null) ? $definition['_meta'] : [])
                + AppUiEngine::toolMetadata(
                    (string)$definition['ui_resource'],
                    is_array($definition['ui_visibility'] ?? null)
                        ? $definition['ui_visibility']
                        : ['model', 'app'],
                    ($definition['ui_widget_accessible'] ?? true) === true,
                );
        } elseif ($replace) {
            $this->appUi->unbindTool($name);
        }
        $this->registerByKey('tools', $name, $definition, $replace);
        return $this;
    }

    /** @param iterable<array<string,mixed>> $definitions */
    public function registerTools(iterable $definitions, bool $replace = false): self
    {
        foreach ($definitions as $definition) {
            if (!is_array($definition)) {
                throw new \InvalidArgumentException('Tool definitions must be arrays');
            }
            $this->registerTool($definition, $replace);
        }
        return $this;
    }

    /** @param array<string,mixed> $definition */
    public function registerObject(array $definition, bool $replace = false): self
    {
        $this->assertMutable();
        $this->objects->register($definition, $replace);
        return $this;
    }

    /** @param array<string,mixed> $definition */
    public function registerWorkflow(array $definition, bool $replace = false): self
    {
        $this->assertMutable();
        $this->workflows->register($definition, $replace);
        return $this;
    }

    /** @param array<string,mixed> $definition */
    public function registerReport(array $definition, bool $replace = false): self
    {
        $this->assertMutable();
        $this->reports->register($definition, $replace);
        $publication = $definition['publish_tool'] ?? null;
        if (is_array($publication)) {
            $report = trim((string)($definition['name'] ?? ''));
            $filters = is_array($definition['filter_schema'] ?? null)
                ? $definition['filter_schema']
                : [];
            $requiredFilters = is_array($definition['required_filters'] ?? null)
                ? array_values($definition['required_filters'])
                : [];
            $tool = [
                'name' => (string)($publication['name'] ?? str_replace('.', '_', $report)),
                'title' => (string)($publication['title'] ?? $definition['title'] ?? $report),
                'description' => (string)($publication['description'] ?? $definition['description'] ?? $report),
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'filters' => [
                            'type' => 'object',
                            'properties' => $filters === [] ? (object)[] : $filters,
                            'required' => $requiredFilters,
                            'additionalProperties' => false,
                        ],
                    ],
                    'additionalProperties' => false,
                ],
                'risk' => ['class' => 'safe_read', 'confirmation' => 'none'],
                'annotations' => [
                    'readOnlyHint' => true,
                    'destructiveHint' => false,
                    'idempotentHint' => true,
                    'openWorldHint' => false,
                ],
                'required_scopes' => $publication['required_scopes']
                    ?? $definition['required_scopes']
                    ?? [],
                'publication' => is_array($publication['publication'] ?? null)
                    ? $publication['publication']
                    : (is_array($definition['publication'] ?? null) ? $definition['publication'] : null),
                'permission' => $publication['permission'] ?? $definition['permission'] ?? null,
                'handler' => fn (array $arguments, array $context): array =>
                    $this->reports->execute($report, [
                        'filters' => is_array($arguments['filters'] ?? null)
                            ? $arguments['filters']
                            : [],
                    ], $context),
            ];
            if ($tool['permission'] === null) {
                unset($tool['permission']);
            }
            if ($tool['publication'] === null) {
                unset($tool['publication']);
            }
            $this->registerTool($tool, $replace);
        }
        return $this;
    }

    /** @param array<string,mixed> $definition */
    public function registerResource(array $definition, bool $replace = false): self
    {
        $this->assertMutable();
        $this->appUi->register($definition, $replace);
        return $this;
    }

    /** @param array<string,mixed> $options */
    public function bindAppUiTool(
        string $tool,
        string $resourceUri,
        array $options = [],
        bool $replace = false,
    ): self {
        $this->assertMutable();
        $this->appUi->bindTool($tool, $resourceUri, $options, $replace);
        return $this;
    }

    /**
     * Runs a project or portal hook without importing its class into common.
     * The callback receives this kernel and must register through public APIs.
     */
    public function inject(string $scope, callable $injector): self
    {
        $this->assertMutable();
        if ($scope === 'project') {
            if ($this->state !== self::BUILDING) {
                throw new \LogicException('Project injection must run once after common registration');
            }
            $injector($this);
            $this->state = self::PROJECT_INJECTED;
            return $this;
        }
        if ($scope === 'portal') {
            if ($this->state !== self::PROJECT_INJECTED) {
                throw new \LogicException('Portal injection must follow project injection');
            }
            $injector($this);
            $this->state = self::PORTAL_INJECTED;
            return $this;
        }
        throw new \InvalidArgumentException('Unknown catalog injection scope');
    }

    public function freeze(): self
    {
        if ($this->state === self::BUILDING) {
            throw new \LogicException('Project injection must complete before catalog freeze');
        }
        if ($this->state === self::FROZEN) {
            return $this;
        }
        $this->objects->freeze();
        $this->workflows->freeze();
        $this->reports->freeze();
        $this->appUi->freeze();
        $this->validateEffectiveTools();
        $this->state = self::FROZEN;
        return $this;
    }

    public function state(): string
    {
        return $this->state;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,list<array<string,mixed>>>
     */
    public function catalog(array $context = [], ?string $client = null): array
    {
        $this->assertFrozen();
        $result = [
            'objects' => $this->objects->catalog($context),
            'workflows' => $this->workflows->catalog($context, $client),
            'reports' => $this->reports->catalog($context, $client),
            'resources' => $this->appUi->catalog($context, $client),
        ];
        foreach ($this->catalog as $kind => $definitions) {
            $result[$kind] = [];
            foreach ($definitions as $definition) {
                if (!$this->visible($definition, $context, $client)) {
                    continue;
                }
                $result[$kind][] = $this->serializable($definition);
            }
        }
        return $result;
    }

    /**
     * Projects and transports consume this projection instead of rebuilding
     * tool schemas independently.
     *
     * @param array<string,mixed> $context
     * @return list<array<string,mixed>>
     */
    public function toolDefinitions(
        array $context = [],
        ?string $client = null,
        string $format = 'canonical',
    ): array {
        $tools = $this->catalog($context, $client)['tools'];
        if ($format === 'canonical') {
            return $tools;
        }
        if (!in_array($format, ['mcp', 'gateway'], true)) {
            throw new \InvalidArgumentException('Unknown tool definition format');
        }
        return array_map(function (array $tool) use ($format, $context, $client): array {
            if ($format === 'mcp') {
                $meta = is_array($tool['_meta'] ?? null) ? $tool['_meta'] : [];
                $scopes = is_array($tool['required_scopes'] ?? null)
                    ? array_values($tool['required_scopes'])
                    : [];
                if ($scopes !== [] && !isset($meta['securitySchemes'])) {
                    $meta['securitySchemes'] = [['type' => 'oauth2', 'scopes' => $scopes]];
                }
                $uiMeta = $this->appUi->toolMetadataFor($tool['name'], $context, $client);
                if ($uiMeta !== []) {
                    $meta = array_replace_recursive($meta, $uiMeta);
                }
                if ($meta !== []) {
                    $tool['_meta'] = $meta;
                }
            }
            $definition = [];
            $hidden = array_fill_keys([
                'required_scopes',
                'ui_resource',
                'ui_visibility',
                'ui_widget_accessible',
                'publication',
                'risk',
            ], true);
            foreach ($tool as $key => $value) {
                if (isset($hidden[$key])) {
                    continue;
                }
                if ($key === 'title' && $format === 'gateway') {
                    continue;
                }
                if ($key === 'input_schema') {
                    $definition[$format === 'mcp' ? 'inputSchema' : 'input_schema'] = $value;
                    continue;
                }
                if ($key === 'output_schema') {
                    if (is_array($value) && $value !== []) {
                        $definition[$format === 'mcp' ? 'outputSchema' : 'output_schema'] = $value;
                    }
                    continue;
                }
                if (in_array($key, ['annotations', '_meta'], true) && (!is_array($value) || $value === [])) {
                    continue;
                }
                $definition[$key] = $value;
            }
            return $definition;
        }, $tools);
    }

    /** @param array<string,mixed> $context @return array<string,mixed>|null */
    public function toolDefinition(
        string $name,
        array $context = [],
        ?string $client = null,
        string $format = 'canonical',
    ): ?array {
        foreach ($this->toolDefinitions($context, $client, $format) as $definition) {
            if (($definition['name'] ?? null) === $name) {
                return $definition;
            }
        }
        return null;
    }

    /** @param array<string,mixed> $context */
    public function toolCatalogHash(
        array $context = [],
        ?string $client = null,
        string $format = 'canonical',
    ): string {
        return self::catalogHashFor($this->toolDefinitions($context, $client, $format));
    }

    /** @param array<mixed> $value */
    private static function catalogHashFor(array $value): string
    {
        return hash('sha256', json_encode(
            $value,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        ));
    }

    /** @param array<string,mixed> $context @return list<array<string,mixed>> */
    public function resources(array $context = [], ?string $client = null): array
    {
        $this->assertFrozen();
        return $this->appUi->catalog($context, $client);
    }

    /** @param array<string,mixed> $context @return array<string,mixed>|null */
    public function readResource(string $uri, array $context = [], ?string $client = null): ?array
    {
        $this->assertFrozen();
        return $this->appUi->read($uri, $context, $client);
    }

    /** @param array<string,mixed> $context @return array<string,array<string,bool>> */
    public function appUiCapabilities(array $context = [], ?string $client = null): array
    {
        $this->assertFrozen();
        return $this->appUi->capabilities($context, $client);
    }

    /**
     * @param array<string,mixed> $arguments
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function dispatchObject(
        string $object,
        string $operation,
        array $arguments,
        array $context = [],
    ): array {
        $this->assertFrozen();
        return $this->objects->execute($object, $operation, $arguments, $context);
    }

    /**
     * @param array<string,mixed> $arguments
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function dispatchWorkflow(
        string $workflow,
        array $arguments,
        array $context = [],
    ): array {
        $this->assertFrozen();
        return $this->workflows->execute($workflow, $arguments, $context);
    }

    /**
     * @param array<string,mixed> $arguments
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function dispatchReport(
        string $report,
        array $arguments,
        array $context = [],
    ): array {
        $this->assertFrozen();
        return $this->reports->execute($report, $arguments, $context);
    }

    /**
     * Builds the transport-neutral connection bootstrap from any frozen tool
     * projection. This is the single shared owner used by product integrations.
     *
     * @param list<array<string,mixed>> $definitions
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $actor
     * @param array<string,mixed> $projectCapabilities
     * @return array<string,mixed>
     */
    public static function bootstrapCapabilities(
        array $definitions,
        array $connection = [],
        array $actor = [],
        array $projectCapabilities = [],
    ): array {
        $summary = AiIntrospection::capabilities([], [
            'tools' => $definitions,
            'connection' => $connection,
            'actor' => $actor,
            'project_capabilities' => $projectCapabilities,
        ], ['modes' => ['summary']]);
        $summary['catalog_hash'] = $summary['tool_catalog_hash'];
        return $summary;
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $projectCapabilities
     * @param array<string,mixed> $arguments
     * @return array<string,mixed>
     */
    public function capabilities(
        array $context = [],
        array $connection = [],
        array $projectCapabilities = [],
        ?string $client = null,
        array $arguments = [],
    ): array {
        $catalog = $this->catalog($context, $client);
        $actor = is_array($context['actor'] ?? null) ? $context['actor'] : [];
        return AiIntrospection::capabilities($arguments, [
            'tools' => $catalog['tools'],
            'objects' => $catalog['objects'],
            'workflows' => $catalog['workflows'],
            'reports' => $catalog['reports'],
            'resources' => $catalog['resources'],
            'connection' => $connection === [] ? [] : $this->safeContextPart($connection),
            'actor' => $actor === [] ? [] : $this->safeContextPart($actor),
            'project_capabilities' => $projectCapabilities,
        ]);
    }

    /** @param array<string,mixed> $context @return array<string,mixed> */
    public function context(array $context = [], ?string $client = null): array
    {
        $capabilities = $this->capabilities(
            $context,
            is_array($context['connection'] ?? null)
                ? $context['connection']
                : (is_array($context['auth'] ?? null) ? $context['auth'] : []),
            is_array($context['project_capabilities'] ?? null) ? $context['project_capabilities'] : [],
            $client,
        );
        $compact = [
            'tools' => array_values(array_filter(array_map(
                static fn (mixed $tool): string => is_array($tool) ? (string)($tool['name'] ?? '') : '',
                is_array($capabilities['tools'] ?? null) ? $capabilities['tools'] : [],
            ))),
            'objects' => array_values(array_map('strval', is_array($capabilities['objects'] ?? null) ? $capabilities['objects'] : [])),
            'workflows' => array_values(array_map('strval', is_array($capabilities['workflows'] ?? null) ? $capabilities['workflows'] : [])),
            'reports' => array_values(array_map('strval', is_array($capabilities['reports'] ?? null) ? $capabilities['reports'] : [])),
            'resources' => array_values(array_map('strval', is_array($capabilities['resources'] ?? null) ? $capabilities['resources'] : [])),
            'catalog_hash' => (string)($capabilities['catalog_hash'] ?? ''),
        ];
        return AiIntrospection::context([
            'actor' => is_array($context['actor'] ?? null) ? $this->safeContextPart($context['actor']) : [],
            'connection' => is_array($context['connection'] ?? null)
                ? $this->safeContextPart($context['connection'])
                : (is_array($context['auth'] ?? null) ? $this->safeContextPart($context['auth']) : []),
            'capabilities' => $compact,
            'channel' => $client ?? (string)($context['channel'] ?? ''),
        ]);
    }

    /**
     * @param array<string,mixed> $arguments
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function dispatch(string $tool, array $arguments, array $context = []): array
    {
        $this->assertFrozen();
        $requestId = $this->requestId($context);
        $definition = $this->catalog['tools'][$tool] ?? null;
        if (!is_array($definition)) {
            return $this->error('CAPABILITY_NOT_AVAILABLE', 'Capability is not available', $requestId, $tool);
        }
        if (!$this->visible($definition, $context, (string)($context['channel'] ?? ''))) {
            return $this->error('CAPABILITY_NOT_AVAILABLE', 'Capability is not available', $requestId, $tool);
        }
        try {
            $this->validateValue($arguments, $definition['input_schema'], 'arguments');
            $result = ($definition['handler'])($arguments, $context);
            if (!is_array($result)) {
                throw new \UnexpectedValueException('Tool handler must return an array');
            }
            if (($definition['passthrough_result'] ?? false) === true) {
                return $result;
            }
            if (($result['ok'] ?? null) === false) {
                $error = is_array($result['error'] ?? null) ? $result['error'] : [];
                return $this->error(
                    (string)($error['code'] ?? 'INTERNAL_ERROR'),
                    (string)($error['message'] ?? 'The tool could not complete safely'),
                    $requestId,
                    $tool,
                    is_array($error['details'] ?? null) ? $error['details'] : [],
                    is_array($result['warnings'] ?? null) ? $result['warnings'] : [],
                    (bool)($error['retryable'] ?? false),
                );
            }
            $data = array_key_exists('data', $result) && is_array($result['data'])
                ? $result['data']
                : $result;
            $execution = [
                'ok' => true,
                'data' => $data === [] ? (object)[] : $data,
                'warnings' => $this->warnings($result['warnings'] ?? []),
                'meta' => [
                    'request_id' => $requestId,
                    'tool' => $tool,
                    'schema_version' => '3.0',
                ] + (is_array($result['meta'] ?? null) ? $result['meta'] : []),
            ];
            $appUiMetadata = $this->appUi->resultMetadataFor(
                $tool,
                $context,
                (string)($context['channel'] ?? ''),
            );
            if ($appUiMetadata !== []) {
                $execution['_meta'] = $appUiMetadata;
            }
            return $execution;
        } catch (MachineError $error) {
            return $this->error(
                $error->getMachineCode(),
                $error->getMessage(),
                $requestId,
                $tool,
                $error->getDetails(),
                [],
                $error->isRetryable(),
            );
        } catch (\OutOfBoundsException) {
            return $this->error('CAPABILITY_NOT_AVAILABLE', 'Capability is not available', $requestId, $tool);
        } catch (\InvalidArgumentException $error) {
            return $this->error('INVALID_INPUT', $error->getMessage(), $requestId, $tool);
        } catch (\Throwable) {
            return $this->error('INTERNAL_ERROR', 'The tool could not complete safely', $requestId, $tool);
        }
    }

    private function validateEffectiveTools(): void
    {
        foreach ($this->catalog['tools'] as $name => $definition) {
            try {
                $this->objectSchema($definition['input_schema'] ?? null, 'Tool ' . $name . ' input schema');
                $this->objectSchema($definition['output_schema'] ?? null, 'Tool ' . $name . ' output schema');
                $this->requireCallable($definition, 'handler', 'Tool ' . $name);
                $annotations = $this->normalizeAnnotations($definition['annotations'] ?? null);
                $risk = $this->normalizeRisk($definition['risk'] ?? null);
                $this->assertRiskContract($name, $risk, $annotations);
            } catch (\Throwable $error) {
                throw new \InvalidArgumentException('Invalid effective tool definition for ' . $name . ': ' . $error->getMessage(), 0, $error);
            }
        }
    }

    /** @param array<string,mixed> $definition */
    private function normalizeTool(array $definition): array
    {
        $definition = $this->normalizeNamedDefinition('tool', $definition);
        $this->requireCallable($definition, 'handler', 'Tool');
        $definition['input_schema'] = $this->objectSchema(
            $definition['input_schema'] ?? $definition['inputSchema'] ?? null,
            'Tool input schema',
        );
        $definition['output_schema'] = $this->objectSchema(
            $definition['output_schema'] ?? $definition['outputSchema'] ?? null,
            'Tool output schema',
        );
        $definition['risk'] = $this->normalizeRisk($definition['risk'] ?? null);
        $definition['annotations'] = $this->normalizeAnnotations($definition['annotations'] ?? null);
        $this->assertRiskContract((string)$definition['name'], $definition['risk'], $definition['annotations']);
        $definition['passthrough_result'] = ($definition['passthrough_result'] ?? false) === true;
        // `clients` was a historical transport allow-list. A client must not
        // change business tool visibility or authorization; AppUI owns its
        // separate presentation binding. Ignore legacy declarations here.
        unset($definition['clients']);
        $definition['required_scopes'] = $this->stringList($definition['required_scopes'] ?? [], 'required scopes');
        if (isset($definition['permission']) && !is_callable($definition['permission'])) {
            throw new \InvalidArgumentException('Tool permission must be callable');
        }
        if (isset($definition['ui_resource']) && $definition['ui_resource'] !== null
            && preg_match('#^ui://#', (string)$definition['ui_resource']) !== 1) {
            throw new \InvalidArgumentException('Invalid tool AppUI resource');
        }
        return $definition;
    }

    /** @return array{class:string,confirmation:string} */
    private function normalizeRisk(mixed $risk): array
    {
        if (!is_array($risk)) {
            throw new \InvalidArgumentException('Tool risk must be declared');
        }
        $class = (string)($risk['class'] ?? '');
        $confirmation = (string)($risk['confirmation'] ?? '');
        if (!in_array($class, ['safe_read', 'external_read', 'additive_write', 'critical_external', 'destructive'], true)) {
            throw new \InvalidArgumentException('Tool risk class is invalid');
        }
        if (!in_array($confirmation, ['none', 'explicit_once', 'always'], true)) {
            throw new \InvalidArgumentException('Tool risk confirmation is invalid');
        }
        return ['class' => $class, 'confirmation' => $confirmation];
    }

    /** @return array{readOnlyHint:bool,destructiveHint:bool,idempotentHint:bool,openWorldHint:bool} */
    private function normalizeAnnotations(mixed $annotations): array
    {
        if (!is_array($annotations)) {
            throw new \InvalidArgumentException('Tool annotations must be declared');
        }
        $result = [];
        foreach (['readOnlyHint', 'destructiveHint', 'idempotentHint', 'openWorldHint'] as $key) {
            if (!array_key_exists($key, $annotations) || !is_bool($annotations[$key])) {
                throw new \InvalidArgumentException('Tool annotation ' . $key . ' must be boolean');
            }
            $result[$key] = $annotations[$key];
        }
        return $result;
    }

    /** @param array{class:string,confirmation:string} $risk @param array<string,bool> $annotations */
    private function assertRiskContract(string $name, array $risk, array $annotations): void
    {
        $class = $risk['class'];
        $confirmation = $risk['confirmation'];
        if (in_array($class, ['safe_read', 'external_read'], true)) {
            if ($annotations['readOnlyHint'] !== true || $annotations['destructiveHint'] !== false || $confirmation !== 'none') {
                throw new \InvalidArgumentException('Tool ' . $name . ' read risk must be read-only, non-destructive and confirmation-free');
            }
        }
        if (in_array($class, ['additive_write', 'critical_external', 'destructive'], true) && $annotations['readOnlyHint'] !== false) {
            throw new \InvalidArgumentException('Tool ' . $name . ' mutation risk must not be read-only');
        }
        if ($class === 'destructive') {
            if ($annotations['destructiveHint'] !== true || $confirmation !== 'always') {
                throw new \InvalidArgumentException('Tool ' . $name . ' destructive risk must be destructive and always confirmed');
            }
        } elseif ($annotations['destructiveHint'] !== false) {
            throw new \InvalidArgumentException('Tool ' . $name . ' non-destructive risk must not set destructiveHint');
        }
        if ($class === 'critical_external' && $confirmation === 'none') {
            throw new \InvalidArgumentException('Tool ' . $name . ' critical external action must require confirmation');
        }
    }

    /** @param array<string,mixed> $definition @return array<string,mixed> */
    private function normalizeNamedDefinition(string $kind, array $definition): array
    {
        $this->assertMutable();
        $name = trim((string)($definition['name'] ?? ''));
        if (preg_match('/^[A-Za-z0-9_.-]{1,128}$/', $name) !== 1) {
            throw new \InvalidArgumentException('Invalid ' . $kind . ' name');
        }
        $definition['name'] = $name;
        $definition['title'] = $this->boundedText($definition['title'] ?? $name, ucfirst($kind) . ' title', 200);
        $definition['description'] = $this->boundedText(
            $definition['description'] ?? $definition['title'],
            ucfirst($kind) . ' description',
            2000,
        );
        if (isset($definition['input_schema'])) {
            $definition['input_schema'] = $this->objectSchema($definition['input_schema'], ucfirst($kind) . ' input schema');
        }
        if (isset($definition['permission']) && !is_callable($definition['permission'])) {
            throw new \InvalidArgumentException(ucfirst($kind) . ' permission must be callable');
        }
        return $definition;
    }

    /** @param array<string,mixed> $definition */
    private function register(string $kind, array $definition, bool $replace): void
    {
        $this->registerByKey($kind, $definition['name'], $definition, $replace);
    }

    /** @param array<string,mixed> $definition */
    private function registerByKey(string $kind, string $key, array $definition, bool $replace): void
    {
        $this->assertMutable();
        if (isset($this->catalog[$kind][$key]) && !$replace) {
            throw new \LogicException('Duplicate ' . rtrim($kind, 's') . ': ' . $key);
        }
        $this->catalog[$kind][$key] = $definition;
    }

    /** @param array<string,mixed> $definition */
    private function visible(array $definition, array $context, ?string $client): bool
    {
        unset($client);
        $requiredScopes = is_array($definition['required_scopes'] ?? null) ? $definition['required_scopes'] : [];
        $actualScopes = is_array($context['auth']['scopes'] ?? null) ? $context['auth']['scopes'] : [];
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
        $clean = [];
        foreach ($definition as $key => $value) {
            if (in_array($key, ['handler', 'permission', 'reader', 'passthrough_result', 'clients'], true) || $this->isRuntimeCallable($value)) {
                continue;
            }
            if (is_array($value)) {
                $clean[$key] = $this->serializableArray($value);
                continue;
            }
            $clean[$key] = $value;
        }
        return $clean;
    }

    private function serializableArray(array $value): array
    {
        $clean = [];
        foreach ($value as $key => $item) {
            if ($this->isRuntimeCallable($item)) {
                $clean[$key] = true;
            } elseif (is_array($item)) {
                $clean[$key] = $this->serializableArray($item);
            } else {
                $clean[$key] = $item;
            }
        }
        return $clean;
    }

    private function isRuntimeCallable(mixed $value): bool
    {
        if ($value instanceof \Closure || (is_object($value) && is_callable($value))) {
            return true;
        }
        if (!is_array($value) || count($value) !== 2 || !is_string($value[1] ?? null)) {
            return false;
        }
        $owner = $value[0] ?? null;
        return is_object($owner)
            ? method_exists($owner, $value[1])
            : (is_string($owner) && class_exists($owner, false) && method_exists($owner, $value[1]));
    }

    /** @return array<string,mixed> */
    private function objectSchema(mixed $schema, string $label): array
    {
        if (!is_array($schema) || ($schema['type'] ?? null) !== 'object') {
            throw new \InvalidArgumentException($label . ' must be an object schema');
        }
        return $schema;
    }

    /** @param array<string,mixed> $definition */
    private function requireCallable(array $definition, string $key, string $label): void
    {
        if (!is_callable($definition[$key] ?? null)) {
            throw new \InvalidArgumentException($label . ' handler must be callable');
        }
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

    /** @param array<string,mixed> $schema */
    private function validateValue(mixed $value, array $schema, string $path): void
    {
        if (isset($schema['oneOf']) && is_array($schema['oneOf'])) {
            $matches = 0;
            foreach ($schema['oneOf'] as $branch) {
                if (!is_array($branch)) {
                    continue;
                }
                try {
                    $this->validateValue($value, $branch, $path);
                    $matches++;
                } catch (\InvalidArgumentException) {
                    // A oneOf branch is allowed to reject this value; the
                    // enclosing schema reports the useful aggregate error.
                }
            }
            if ($matches !== 1) {
                throw new \InvalidArgumentException($path . ' does not match exactly one schema');
            }
            return;
        }
        $type = (string)($schema['type'] ?? '');
        $valid = match ($type) {
            'object' => is_array($value),
            'array' => is_array($value) && array_is_list($value),
            'string' => is_string($value),
            'integer' => is_int($value),
            'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            'null' => $value === null,
            '' => true,
            default => throw new \InvalidArgumentException($path . ' has unsupported schema type'),
        };
        if (!$valid) {
            throw new \InvalidArgumentException($path . ' must be ' . $type);
        }
        if (isset($schema['enum']) && is_array($schema['enum']) && !in_array($value, $schema['enum'], true)) {
            throw new \InvalidArgumentException($path . ' is not an allowed value');
        }
        if ($type === 'object') {
            $requiredNames = is_array($schema['required'] ?? null) ? $schema['required'] : [];
            foreach ($requiredNames as $required) {
                if (!is_string($required) || !array_key_exists($required, $value)) {
                    throw new \InvalidArgumentException($path . '.' . (string)$required . ' is required');
                }
            }
            $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
            if (($schema['additionalProperties'] ?? true) === false) {
                $unknown = array_diff(array_keys($value), array_keys($properties));
                if ($unknown !== []) {
                    throw new \InvalidArgumentException($path . '.' . (string)reset($unknown) . ' is not allowed');
                }
            }
            foreach ($properties as $name => $propertySchema) {
                if (array_key_exists($name, $value) && $value[$name] === null
                    && !in_array($name, $requiredNames, true)) {
                    // JSON clients commonly serialize an omitted optional
                    // property as null. Treat it as omitted; required
                    // properties still fail their declared type check.
                    continue;
                }
                if (array_key_exists($name, $value) && is_array($propertySchema)) {
                    $this->validateValue($value[$name], $propertySchema, $path . '.' . $name);
                }
            }
        }
        if ($type === 'array' && is_array($schema['items'] ?? null)) {
            foreach ($value as $index => $item) {
                $this->validateValue($item, $schema['items'], $path . '[' . $index . ']');
            }
        }
        if (is_string($value)) {
            if (isset($schema['minLength']) && strlen($value) < (int)$schema['minLength']) {
                throw new \InvalidArgumentException($path . ' is too short');
            }
            if (isset($schema['maxLength']) && strlen($value) > (int)$schema['maxLength']) {
                throw new \InvalidArgumentException($path . ' is too long');
            }
            if (isset($schema['pattern']) && @preg_match('/' . str_replace('/', '\\/', (string)$schema['pattern']) . '/', $value) !== 1) {
                throw new \InvalidArgumentException($path . ' has invalid format');
            }
        }
        if ((is_int($value) || is_float($value)) && isset($schema['minimum']) && $value < $schema['minimum']) {
            throw new \InvalidArgumentException($path . ' is below minimum');
        }
        if ((is_int($value) || is_float($value)) && isset($schema['maximum']) && $value > $schema['maximum']) {
            throw new \InvalidArgumentException($path . ' is above maximum');
        }
    }

    /** @return list<array<string,mixed>|string> */
    private function warnings(mixed $warnings): array
    {
        if (!is_array($warnings)) {
            return [];
        }
        return array_slice(array_values(array_filter(
            $warnings,
            static fn (mixed $warning): bool => is_string($warning) || is_array($warning),
        )), 0, 64);
    }

    /**
     * @param array<string,mixed> $details
     * @param array<mixed> $warnings
     * @return array<string,mixed>
     */
    private function error(
        string $code,
        string $message,
        string $requestId,
        string $tool,
        array $details = [],
        array $warnings = [],
        bool $retryable = false,
    ): array {
        $code = preg_match('/^[A-Z][A-Z0-9_]{0,95}$/', $code) === 1 ? $code : 'INTERNAL_ERROR';
        $message = trim($message);
        if ($message === '' || strlen($message) > 2000) {
            $message = 'The tool could not complete safely';
        }
        return [
            'ok' => false,
            'request_id' => $requestId,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details === [] ? (object)[] : $details,
                'retryable' => $retryable,
            ],
            'is_error' => true,
        ];
    }

    /** @param array<string,mixed> $context */
    private function requestId(array $context): string
    {
        $requestId = trim((string)($context['request_id'] ?? ''));
        if ($requestId !== '' && strlen($requestId) <= 128 && preg_match('/[\x00-\x20\x7F]/', $requestId) !== 1) {
            return $requestId;
        }
        return 'req_' . bin2hex(random_bytes(12));
    }

    /** @param array<string,mixed> $value @return array<string,mixed> */
    private function safeContextPart(array $value): array
    {
        foreach (['access_token', 'refresh_token', 'authorization_code', 'client_secret', 'cookie', 'raw_token'] as $secret) {
            unset($value[$secret]);
        }
        return $value;
    }

    private function assertMutable(): void
    {
        if ($this->state === self::FROZEN) {
            throw new \LogicException('AI catalog is frozen');
        }
    }

    private function assertFrozen(): void
    {
        if ($this->state !== self::FROZEN) {
            throw new \LogicException('AI catalog must be frozen before discovery or execution');
        }
    }
}
