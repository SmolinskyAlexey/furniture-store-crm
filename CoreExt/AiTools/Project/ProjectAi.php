<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Project;

use CoreExt\AiTools\Core\AiKernel;

/**
 * Furniture composition point for the portable AI catalog.
 *
 * It deliberately owns domain registration instead of teaching the shared
 * core about Furniture models, controllers or routes. Portal injection is
 * added later only by an installed Furniture portal.
 */
final class ProjectAi
{
    public const SERVER_RELEASE = 'furniture-2026.12.06.3';
    public static function kernel(): AiKernel
    {
        $kernel = new AiKernel();
        $kernel->inject('project', static fn (AiKernel $target): null => self::register($target));
        return $kernel->freeze();
    }

    public static function register(AiKernel $kernel): void
    {
        self::registerBusinessTools($kernel);
        $kernel->registerTool([
            'name' => 'catalog_search',
            'title' => 'Search product catalog',
            'description' => 'Read-only search of the current Furniture product catalog.',
            'input_schema' => self::catalogSearchInputSchema(),
            'output_schema' => self::catalogSearchOutputSchema(),
            'risk' => ['class' => 'safe_read', 'confirmation' => 'none'],
            'annotations' => [
                'readOnlyHint' => true,
                'destructiveHint' => false,
                'idempotentHint' => true,
                'openWorldHint' => false,
            ],
            'permission' => static fn (array $context): bool => self::canReadCatalog($context),
            'handler' => static function (array $arguments): array {
                return [
                    'data' => \Services\Api\CatalogService::search($arguments),
                    'warnings' => [],
                ];
            },
        ]);
    }

    /**
     * Builds the transport-neutral context after the entry point has restored
     * the authenticated project context through System\Auth.
     *
     * @return array<string,mixed>
     */
    public static function context(string $channel = 'internal'): array
    {
        $hostAuth = \System\Auth::getAuthContext();
        // Only OAuth's freshly verified principal can supply these in-process grants.
        $scopes = \System\Auth::$auth_api['_mcp_scopes'] ?? [];
        $version = \System\Auth::$auth_api['_business_version'] ?? 0;
        $business = ['user'=>\System\Auth::$auth_user, 'scopes'=>$scopes, 'version'=>$version];
        $access = \Services\Api\FurnitureBusinessService::access(['auth'=>['authenticated'=>!empty($hostAuth['is_api'])], 'business_auth'=>$business]);
        return [
            'channel' => $channel,
            'auth' => [
                'authenticated' => !empty($hostAuth['is_api']),
                'scopes' => $scopes,
            ],
            'actor' => [
                'id' => (int) ($hostAuth['user_id'] ?? 0),
                'category' => 'api_agent',
            ],
            'connection' => [
                'initialized' => !empty($hostAuth['is_api']),
                'client_kind' => $channel,
                'business_access_version' => $version,
                'granted_scopes' => $scopes,
                'business_access' => array_diff_key($access, ['authorized'=>1,'scopes'=>1]),
                'business_consent_required' => $version !== 1,
                'consent_instruction' => 'Existing catalog tokens stay catalog-only after refresh. Start OAuth again and explicitly approve business reading. Refresh tools and a new chat are separate steps.',
            ],
            'project_capabilities' => [
                'project' => 'furniture',
                'transport' => $channel,
                'server_release' => self::SERVER_RELEASE,
            ],
            // This is an in-process authorization input, never a transport
            // payload and never a model-visible context field.
            'host_auth' => $hostAuth,
            'business_auth' => $business,
        ];
    }

    /** @return array<string,mixed> */
    private static function catalogSearchInputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'search' => ['type' => 'string'],
                'id' => ['type' => 'integer'],
                'sku' => ['type' => 'string'],
                'source_sku' => ['type' => 'string'],
                'barcode' => ['type' => 'string'],
                'source_barcode' => ['type' => 'string'],
                'source_pr_id' => ['type' => 'string'],
                'category_id' => ['type' => 'integer'],
                'warehouse_id' => ['type' => 'integer'],
                'in_stock' => ['type' => 'boolean'],
                'page_size' => ['type' => 'integer'],
                'page_offset' => ['type' => 'integer'],
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string,mixed> */
    private static function catalogSearchOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'list' => ['type' => 'array'],
                'total_num' => ['type' => 'integer'],
                'page_size' => ['type' => 'integer'],
                'page_offset' => ['type' => 'integer'],
                'has_more' => ['type' => 'boolean'],
            ],
            'additionalProperties' => true,
        ];
    }

    private static function registerBusinessTools(AiKernel $kernel): void
    {
        $integer = ['type'=>'integer','minimum'=>1,'maximum'=>2147483647];
        $date = ['type'=>'string','pattern'=>'^\\d{4}-\\d{2}-\\d{2}$','description'=>'Database Europe/Kyiv calendar date, YYYY-MM-DD'];
        $page = ['warehouse_id'=>$integer,'page_size'=>['type'=>'integer','minimum'=>1,'maximum'=>50],
            'page_offset'=>['type'=>'integer','minimum'=>0,'maximum'=>10000]];
        $definitions = [
            'furniture_cash_report'=>['title'=>'Furniture cash report','scope'=>\Services\Api\FurnitureBusinessService::CASH_SCOPE,
                'description'=>'Read calendar cash from the frozen 2026-03-25 balance, or assigned-shift movements. DECIMAL strings; payment_method_id is a cash account and warehouse_id is entry store. Requires new business consent and root/warehouse-admin access. No physical shortage inference.',
                'properties'=>$page+['mode'=>['type'=>'string','enum'=>['calendar','shift']],'date_from'=>$date,'date_to'=>$date,'shift_id'=>$integer,'payment_method_id'=>['type'=>'integer','minimum'=>0,'maximum'=>2147483647]],'required'=>[]],
            'furniture_reconciliation'=>['title'=>'Furniture reconciliation queue','scope'=>\Services\Api\FurnitureBusinessService::ORDERS_SCOPE,
                'description'=>'Read bounded exceptions, never mutate. Range selects relevant orders; checks inspect current full history. Target order_id includes historical missing dates. Finish page_offset pages then advance both source cursors; exhausted source cursor=2147483647. Mismatch may be reclassification, not missing money. Sellers see own orders in assigned store; warehouse admins their store.',
                'properties'=>$page+['date_from'=>$date,'date_to'=>$date,'order_id'=>$integer,'after_order_id'=>['type'=>'integer','minimum'=>0,'maximum'=>2147483647],'after_cash_id'=>['type'=>'integer','minimum'=>0,'maximum'=>2147483647]],'required'=>[]],
            'furniture_order_brief'=>['title'=>'Furniture order brief','scope'=>\Services\Api\FurnitureBusinessService::ORDERS_SCOPE,
                'description'=>'Read an accessible active order: items, status, warehouse, planned delivery, explicit completion date, goods payments/debt, separate services and linked cash conflicts. No customer contacts. Missing dates remain null. page_size/offset apply independently to items and cash.',
                'properties'=>$page+['order_id'=>$integer],'required'=>['order_id']],
        ];
        foreach ($definitions as $name=>$d) {
            $kernel->registerTool(['name'=>$name,'title'=>$d['title'],'description'=>$d['description'],
                'input_schema'=>['type'=>'object','properties'=>$d['properties'],'required'=>$d['required'],'additionalProperties'=>false],
                'output_schema'=>['type'=>'object','additionalProperties'=>true],
                'required_scopes'=>[$d['scope']],
                'risk'=>['class'=>'safe_read','confirmation'=>'none'],
                'annotations'=>['readOnlyHint'=>true,'destructiveHint'=>false,'idempotentHint'=>true,'openWorldHint'=>false],
                'permission'=>static fn(array $context): bool=>\Services\Api\FurnitureBusinessService::allowed($d['scope'],$context),
                'handler'=>static fn(array $arguments,array $context): array=>\Services\Api\FurnitureBusinessService::execute($name,$arguments,$context),
            ]);
        }
    }

    /** @param array<string,mixed> $context */
    private static function canReadCatalog(array $context): bool
    {
        $hostAuth = is_array($context['host_auth'] ?? null) ? $context['host_auth'] : [];
        return \System\Roles::userCan('catalog.read', $hostAuth);
    }
}
