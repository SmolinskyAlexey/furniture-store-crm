<?php

namespace Controllers\API;

use CoreExt\AiTools\Project\ProjectAi;

/**
 * Direct AgentAI API gateway for the frozen, transport-neutral catalog.
 * Future MCP/GPT/Claude transports must call the same ProjectAi entry point.
 */
class AiTools extends Base
{
    public function tools(): void
    {
        $this->requireAgentAi();
        $context = ProjectAi::context('agent_api');
        $kernel = ProjectAi::kernel();

        $this->ok([
            'tools' => $kernel->toolDefinitions($context, 'agent_api', 'gateway'),
            'catalog_hash' => $kernel->toolCatalogHash($context, 'agent_api', 'gateway'),
        ]);
    }

    public function call(): void
    {
        $this->requireAgentAi();
        $tool = trim((string) ($this->input['tool'] ?? ''));
        $arguments = $this->input['arguments'] ?? [];
        if ($tool === '' || !is_array($arguments)) {
            \System\Response::showJSONError('tool and object arguments are required', 400);
        }

        $context = ProjectAi::context('agent_api');
        $this->ok(ProjectAi::kernel()->dispatch($tool, $arguments, $context));
    }

    private function requireAgentAi(): void
    {
        if (!\System\Auth::isAuthApi_AgentAI()) {
            \System\Response::showJSONError('AgentAI API key is required', 403);
        }
    }
}
