<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Core;

/**
 * Project-agnostic renderer for text artifacts backed by project templates.
 *
 * Projects own artifact definitions, template lookup, dynamic context and any
 * host/portal hooks. The shared engine only enforces the rendering contract.
 */
final class ArtifactEngine
{
    /** @var array<string,array<string,mixed>> */
    private array $definitions = [];

    /** @var \Closure(string,array<string,mixed>,array<string,mixed>):string */
    private \Closure $templateLoader;

    /** @var \Closure(string,array<string,mixed>,array<string,mixed>):array<string,mixed> */
    private \Closure $contextProvider;

    /** @var (\Closure(string,array<string,mixed>,array<string,mixed>):array<string,mixed>)|null */
    private ?\Closure $contextDecorator;

    /** @var (\Closure(string,string,array<string,mixed>,array<string,mixed>):string)|null */
    private ?\Closure $contentDecorator;

    /**
     * @param array<string,array<string,mixed>> $definitions
     * @param callable(string,array<string,mixed>,array<string,mixed>):string $templateLoader
     * @param callable(string,array<string,mixed>,array<string,mixed>):array<string,mixed> $contextProvider
     * @param (callable(string,array<string,mixed>,array<string,mixed>):array<string,mixed>)|null $contextDecorator
     * @param (callable(string,string,array<string,mixed>,array<string,mixed>):string)|null $contentDecorator
     */
    public function __construct(
        array $definitions,
        callable $templateLoader,
        callable $contextProvider,
        ?callable $contextDecorator = null,
        ?callable $contentDecorator = null,
    ) {
        if ($definitions === []) {
            throw new \InvalidArgumentException('Artifact definitions must not be empty');
        }
        foreach ($definitions as $name => $definition) {
            $this->definitions[$this->normalizeName($name)] = $this->normalizeDefinition($definition);
        }
        $this->templateLoader = \Closure::fromCallable($templateLoader);
        $this->contextProvider = \Closure::fromCallable($contextProvider);
        $this->contextDecorator = $contextDecorator === null
            ? null
            : \Closure::fromCallable($contextDecorator);
        $this->contentDecorator = $contentDecorator === null
            ? null
            : \Closure::fromCallable($contentDecorator);
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->definitions);
    }

    /** @return array<string,mixed> */
    public function metadata(string $name): array
    {
        return $this->definition($name);
    }

    /** @param array<string,mixed> $runtimeContext */
    public function render(string $name, array $runtimeContext = []): string
    {
        $name = $this->normalizeName($name);
        $definition = $this->definition($name);
        $template = ($this->templateLoader)($name, $definition, $runtimeContext);
        if ($template === '') {
            throw new \RuntimeException('Artifact template is empty: ' . $name);
        }
        $this->assertUtf8($template, 'template', $name);

        $context = ($this->contextProvider)($name, $definition, $runtimeContext);
        if ($this->contextDecorator !== null) {
            $context = ($this->contextDecorator)($name, $context, $runtimeContext);
        }
        if (!is_array($context)) {
            throw new \RuntimeException('Artifact context decorator must return an array: ' . $name);
        }

        $replacementContext = $context;
        $template = $this->filterConditionalSections($template, $replacementContext, $name);
        $content = strtr($template, $this->replacements($replacementContext, $name));
        $this->assertResolved($content, $name);
        if ($this->contentDecorator !== null) {
            $content = ($this->contentDecorator)($name, $content, $context, $runtimeContext);
        }
        if (!is_string($content)) {
            throw new \RuntimeException('Artifact content decorator must return a string: ' . $name);
        }

        $this->assertResolved($content, $name);
        $this->assertUtf8($content, 'content', $name);
        $content = trim(str_replace(["\r\n", "\r"], "\n", $content)) . "\n";
        if (strlen($content) > (int)$definition['max_bytes']) {
            throw new \LengthException('Rendered artifact exceeds max_bytes: ' . $name);
        }
        return $content;
    }

    /** @return array<string,mixed> */
    private function definition(string $name): array
    {
        if (!isset($this->definitions[$name])) {
            throw new \InvalidArgumentException('Unknown artifact: ' . $name);
        }
        return $this->definitions[$name];
    }

    private function normalizeName(mixed $name): string
    {
        $name = trim((string)$name);
        if (preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,127}$/', $name) !== 1) {
            throw new \InvalidArgumentException('Artifact name is invalid');
        }
        return $name;
    }

    /** @param array<string,mixed> $definition @return array<string,mixed> */
    private function normalizeDefinition(array $definition): array
    {
        $template = trim((string)($definition['template'] ?? ''));
        if ($template === '' || str_contains($template, "\0")) {
            throw new \InvalidArgumentException('Artifact template identifier is invalid');
        }
        $maxBytes = filter_var($definition['max_bytes'] ?? 1048576, FILTER_VALIDATE_INT);
        if ($maxBytes === false || $maxBytes < 1 || $maxBytes > 16777216) {
            throw new \InvalidArgumentException('Artifact max_bytes is invalid');
        }
        $definition['template'] = $template;
        $definition['content_type'] = trim((string)($definition['content_type'] ?? 'text/plain; charset=utf-8'));
        $definition['max_bytes'] = (int)$maxBytes;
        return $definition;
    }

    /**
     * Templates may keep project-owned guidance in named blocks while PHP
     * selects the effective subset from portal flags and authenticated ACL.
     * Conditional blocks are intentionally flat and use this form:
     * <!-- AI-SECTION:NAME -->...<!-- /AI-SECTION:NAME -->
     *
     * @param array<string,mixed> $context
     */
    private function filterConditionalSections(string $template, array &$context, string $name): string
    {
        $rawSections = $context['ENABLED_SECTIONS'] ?? [];
        unset($context['ENABLED_SECTIONS']);
        if (!is_array($rawSections)) {
            throw new \InvalidArgumentException('ENABLED_SECTIONS must be an array for ' . $name);
        }

        $enabled = [];
        foreach ($rawSections as $section) {
            $section = strtoupper(trim((string)$section));
            if (preg_match('/^[A-Z][A-Z0-9_]{0,127}$/', $section) !== 1) {
                throw new \InvalidArgumentException('Conditional artifact section is invalid for ' . $name);
            }
            $enabled[$section] = true;
        }

        $pattern = '~<!--\s*AI-SECTION:([A-Z][A-Z0-9_]*)\s*-->\s*(.*?)\s*<!--\s*/AI-SECTION:\1\s*-->~s';
        $filtered = preg_replace_callback(
            $pattern,
            static fn (array $matches): string => isset($enabled[$matches[1]]) ? trim($matches[2]) : '',
            $template,
        );
        if (!is_string($filtered)) {
            throw new \RuntimeException('Unable to render conditional sections for ' . $name);
        }
        if (preg_match('~<!--\s*/?AI-SECTION:~', $filtered) === 1) {
            throw new \RuntimeException('Unmatched conditional artifact section for ' . $name);
        }
        return preg_replace("/\n{3,}/", "\n\n", $filtered) ?? $filtered;
    }

    /** @param array<string,mixed> $context @return array<string,string> */
    private function replacements(array $context, string $name): array
    {
        $replacements = [];
        foreach ($context as $key => $value) {
            $key = (string)$key;
            if (preg_match('/^\{\{([A-Z][A-Z0-9_]*)\}\}$/', $key, $matches) === 1) {
                $placeholder = $key;
            } elseif (preg_match('/^[A-Z][A-Z0-9_]*$/', $key) === 1) {
                $placeholder = '{{' . $key . '}}';
            } else {
                throw new \InvalidArgumentException('Artifact context key is invalid for ' . $name . ': ' . $key);
            }

            if ($value === null) {
                $replacements[$placeholder] = '';
            } elseif (is_bool($value)) {
                $replacements[$placeholder] = $value ? 'true' : 'false';
            } elseif (is_scalar($value) || $value instanceof \Stringable) {
                $replacements[$placeholder] = (string)$value;
            } else {
                throw new \InvalidArgumentException('Artifact context value must be scalar for ' . $name . ': ' . $key);
            }
        }
        return $replacements;
    }

    private function assertResolved(string $content, string $name): void
    {
        if (preg_match('/\{\{[A-Z][A-Z0-9_]*\}\}/', $content, $matches) === 1) {
            throw new \RuntimeException('Unresolved artifact placeholder for ' . $name . ': ' . $matches[0]);
        }
    }

    private function assertUtf8(string $value, string $kind, string $name): void
    {
        if (preg_match('//u', $value) !== 1) {
            throw new \RuntimeException('Artifact ' . $kind . ' must be UTF-8: ' . $name);
        }
    }
}
