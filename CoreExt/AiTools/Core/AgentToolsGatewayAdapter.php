<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Core;

use CoreExt\AiTools\Core\AiIntrospection;
use CoreExt\AiTools\Execution\ExecutionContext;

/**
 * Compact transport-neutral public catalog and runtime adapter.
 *
 * Business schemas remain lazy in getCapabilities. This file only
 * describes the stable verbs that every channel exposes.
 */
final class AgentToolsGatewayAdapter
{
    public const VERSION = '5.0.0';

    private const TOOL_NAMES = [
        'getContext',
        'getCapabilities',
        'records_query',
        'record_get',
        'record_save',
        'record_action',
        'workflow_execute',
        'analytics_get',
    ];

    /** @param \Closure(string,array,ExecutionContext):array $executor */
    public function __construct(private readonly \Closure $executor)
    {
    }

    /** @return list<array<string,mixed>> */
    public static function getToolDefinitions(): array
    {
        $selector = static fn (string $description, int $max = 96): array => [
            'type' => 'string',
            'minLength' => 1,
            'maxLength' => $max,
            'pattern' => '^[a-z][a-z0-9_.-]*$',
            'description' => $description,
        ];
        $recordFilters = self::recordFiltersSchema();
        $analyticsFilters = self::analyticsFiltersSchema();
        $taskData = self::taskDataSchema();
        $recordActionParams = self::recordActionParamsSchema();
        $workflowInput = self::workflowInputSchema();
        $fieldList = [
            'type' => 'array',
            'maxItems' => 64,
            'uniqueItems' => true,
            'items' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
        ];
        $sort = [
            'type' => 'object',
            'required' => ['field', 'dir'],
            'additionalProperties' => false,
            'properties' => [
                'field' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
                'dir' => ['type' => 'string', 'enum' => ['asc', 'desc']],
            ],
        ];
        $definitions = array_merge(AiIntrospection::toolDefinitions([
            'context_description' => 'Get the current actor, portal, locale and a compact session capability map. Call once at the beginning of a session.',
            'capabilities_description' => 'Initialize the authenticated connection, current actor category and executable tool catalog; then lazily get targeted tool, object, action, workflow, analytics or resource schemas.',
            'modes' => ['summary', 'tool', 'object', 'action', 'workflow', 'analytics', 'resource', 'search'],
        ]), [
            [
                'name' => 'records_query',
                'description' => 'List, count or total project records through one query tool. The result reports applied filters, sort and pagination.',
                'input_schema' => self::schema([
                    'entity' => $selector('Executable project object from getContext or getCapabilities.') + ['required' => true],
                    'mode' => ['type' => 'string', 'enum' => ['list', 'count', 'totals'], 'default' => 'list'],
                    'filters' => $recordFilters,
                    'fields' => $fieldList,
                    'include' => $fieldList + ['maxItems' => 12],
                    'sort' => $sort,
                    'page_size' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 15, 'default' => 15],
                    'page_offset' => ['type' => 'integer', 'minimum' => 0, 'default' => 0],
                    'totals' => $fieldList,
                ]),
            ],
            [
                'name' => 'record_get',
                'description' => 'Get one record by its canonical project integer ID.',
                'input_schema' => self::schema([
                    'entity' => $selector('Executable project object.') + ['required' => true],
                    'id' => ['type' => 'integer', 'minimum' => 1, 'required' => true],
                    'fields' => $fieldList,
                    'include' => $fieldList + ['maxItems' => 12],
                ]),
            ],
            [
                'name' => 'record_save',
                'description' => 'Create a writable record or update one by id. Get the selected entity save_schema via getCapabilities(mode=object).',
                'input_schema' => self::schema([
                    'entity' => $selector('Executable writable project object.') + ['required' => true],
                    'id' => ['type' => 'integer', 'minimum' => 1],
                    'data' => $taskData + ['required' => true, 'minProperties' => 1],
                ]),
            ],
            [
                'name' => 'record_action',
                'description' => 'Run one explicitly advertised business transition on an existing record. Generic delete is unavailable.',
                'input_schema' => self::schema([
                    'entity' => $selector('Executable project object.') + ['required' => true],
                    'id' => ['type' => 'integer', 'minimum' => 1, 'required' => true],
                    'action' => $selector('Advertised business action.', 128) + ['required' => true],
                    'params' => $recordActionParams,
                ]),
            ],
            [
                'name' => 'workflow_execute',
                'description' => 'Execute one declared synchronous composite workflow.',
                'input_schema' => self::schema([
                    'workflow' => $selector('Advertised workflow name.', 128) + ['required' => true],
                    'input' => $workflowInput + ['x-required-property' => true, 'minProperties' => 1],
                ]),
            ],
            [
                'name' => 'analytics_get',
                'description' => 'Run one executable project analytics report.',
                'input_schema' => self::schema([
                    'report_type' => self::analyticsReportTypeSchema() + ['required' => true],
                    'filters' => $analyticsFilters,
                ]),
            ],
        ]);

        foreach ($definitions as &$definition) {
            $definition['output_schema'] = self::getOutputSchema();
            $definition += self::metadata((string)$definition['name']);
        }
        unset($definition);
        return $definitions;
    }

    /** @return array<string,mixed> */
    public function execute(string $tool, array $arguments, ExecutionContext $context): array
    {
        return ($this->executor)($tool, $arguments, $context);
    }

    /** @return array<string,mixed> */
    public static function getOutputSchema(): array
    {
        $requestId = ['type' => 'string', 'minLength' => 1, 'maxLength' => 128];
        return [
            'type' => 'object',
            'properties' => [
                'ok' => ['type' => 'boolean'],
                'request_id' => $requestId,
            ],
            'oneOf' => [
                [
                    'type' => 'object',
                    'required' => ['ok', 'request_id', 'result', 'summary', 'warnings', 'meta'],
                    'additionalProperties' => false,
                    'properties' => [
                        'ok' => ['type' => 'boolean', 'const' => true],
                        'request_id' => $requestId,
                        'result' => ['type' => 'object', 'additionalProperties' => true],
                        'summary' => [
                            'type' => 'object',
                            'required' => ['status'],
                            'additionalProperties' => true,
                            'properties' => [
                                'status' => ['type' => 'string', 'enum' => ['completed', 'partial']],
                            ],
                        ],
                        'warnings' => ['type' => 'array', 'maxItems' => 64, 'items' => ['type' => 'string', 'maxLength' => 2000]],
                        'meta' => ['type' => 'object', 'additionalProperties' => true],
                        'openaiFileResponse' => ['type' => 'array', 'maxItems' => 10, 'items' => ['type' => 'string', 'format' => 'uri']],
                    ],
                ],
                [
                    'type' => 'object',
                    'required' => ['ok', 'request_id', 'error', 'is_error'],
                    'additionalProperties' => false,
                    'properties' => [
                        'ok' => ['type' => 'boolean', 'const' => false],
                        'request_id' => $requestId,
                        'is_error' => ['type' => 'boolean', 'const' => true],
                        'error' => [
                            'type' => 'object',
                            'required' => ['code', 'message'],
                            'additionalProperties' => false,
                            'properties' => [
                                'code' => ['type' => 'string', 'pattern' => '^[A-Z][A-Z0-9_]*$', 'maxLength' => 96],
                                'message' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 2000],
                                'retryable' => ['type' => 'boolean'],
                                'details' => ['type' => 'object', 'additionalProperties' => true],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /** @return array<string,mixed> */
    public static function getOpenApiRequestSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['tool', 'arguments'],
            'additionalProperties' => false,
            'properties' => [
                'tool' => [
                    'type' => 'string',
                    'enum' => self::TOOL_NAMES,
                    'description' => 'Product tool name from the public AgentAI catalog.',
                ],
                'arguments' => [
                    'type' => 'object',
                    'additionalProperties' => true,
                    'description' => 'Tool-specific arguments. Use {} for getContext or getCapabilities summary.',
                ],
            ],
        ];
    }

    /** @param array<string,mixed> $properties @return array<string,mixed> */
    private static function openObject(array $properties, string $description, int $maxProperties = 128): array
    {
        return [
            'type' => 'object',
            'description' => $description,
            'maxProperties' => $maxProperties,
            'properties' => $properties === [] ? (object)[] : $properties,
            'additionalProperties' => true,
        ];
    }

    /** @return array<string,mixed> */
    private static function recordFiltersSchema(): array
    {
        $integer = ['type' => 'integer', 'minimum' => 1];
        $date = ['type' => 'string', 'maxLength' => 32, 'description' => 'Date in Y-m-d or Y-m-d H:i:s format.'];
        return self::openObject([
            'id' => $integer,
            'search' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 160],
            'number' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
            'order_number' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
            'cargo' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 500],
            'status_id' => $integer,
            'client_id' => $integer,
            'contractor_id' => $integer,
            'owner_type' => self::fileOwnerTypeSchema() + ['description' => 'Owner namespace for owner-scoped entities and files. Plural entity aliases such as tasks are accepted where documented.'],
            'owner_id' => $integer,
            'manager_id' => $integer,
            'op_manager_id' => $integer,
            'assistant_id' => $integer,
            'creator_id' => $integer,
            'team_user_id' => $integer,
            'manager' => $integer,
            'sales_manager' => $integer,
            'salles_manager' => $integer,
            'order_id' => $integer,
            'payer_id' => $integer,
            'poo_id' => $integer,
            'pol_id' => $integer,
            'pod_id' => $integer,
            'fd_id' => $integer,
            'pol_country_id' => $integer,
            'pod_country_id' => $integer,
            'order_type_id' => $integer,
            'direction_type_id' => $integer,
            'department_id' => $integer,
            'rejection_reason_id' => $integer,
            'currency_id' => $integer,
            'org_id' => $integer,
            'organization' => $integer,
            'type_id' => $integer,
            'category_id' => $integer,
            'file_type' => $integer,
            'lookup' => self::lookupNameSchema(),
            'phone' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
            'plate' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
            'driver_id' => $integer,
            'truck_id' => $integer,
            'trailer_id' => $integer,
            'line_id' => $integer,
            'organization_id' => $integer,
            'group_id' => $integer,
            'country_id' => $integer,
            'date_from' => $date,
            'date_to' => $date,
            'date_payment_plan' => $date,
            'date_payment' => $date,
            'date_finished_from' => $date,
            'date_finished_to' => $date,
            'date_of_load_from' => $date,
            'date_of_load_to' => $date,
            'shipment_date_from' => $date,
            'shipment_date_to' => $date,
            'date_sending_cp_from' => $date,
            'date_sending_cp_to' => $date,
            'active' => ['type' => 'boolean'],
            'finished' => ['type' => 'boolean'],
            'canceled' => ['type' => 'boolean'],
            'rejection' => ['type' => 'boolean'],
            'without_tasks' => ['type' => 'boolean'],
            'overdue_tasks' => ['type' => 'boolean'],
            'is_import' => ['type' => 'boolean'],
            'is_export' => ['type' => 'boolean'],
            'has_debt' => ['type' => 'boolean'],
            'negative_profit' => ['type' => 'boolean'],
            'not_canceled' => ['type' => 'boolean'],
            'is_overdue' => ['type' => 'boolean'],
            'is_carrier' => ['type' => 'boolean'],
            'is_client' => ['type' => 'boolean'],
            'black_list' => ['type' => 'boolean'],
        ], 'Record filters. Use getCapabilities(mode=object) for the exact allowed fields of the selected entity.');
    }

    /** @return array<string,mixed> */
    private static function analyticsFiltersSchema(): array
    {
        $integer = ['type' => 'integer', 'minimum' => 1];
        $date = ['type' => 'string', 'maxLength' => 32, 'description' => 'Date in Y-m-d or Y-m-d H:i:s format.'];
        $identifier = ['type' => 'string', 'minLength' => 1, 'maxLength' => 128];
        return self::openObject([
            'date' => $date,
            'date_from' => $date,
            'date_to' => $date,
            'manager_id' => $integer,
            'manager' => $integer,
            'org_id' => $integer,
            'organization' => $integer,
            'client_id' => $integer,
            'status_id' => $integer,
            'source' => $identifier,
            'funnel_stage' => $identifier,
            'branch_office' => $identifier,
            'order_type' => $identifier,
            'direction' => $identifier,
            'contractors' => $identifier,
            'client' => $identifier,
            'not_empty_sum' => ['type' => 'boolean'],
            'is_auto_usa' => ['type' => 'boolean'],
        ], 'Analytics filters. Required fields depend on report_type and are returned by getCapabilities(mode=analytics).');
    }

    /** @return array<string,mixed> */
    private static function analyticsReportTypeSchema(): array
    {
        return [
            'type' => 'string',
            'enum' => [
                'accounts_receivable_total_stats',
                'invoice_payment_summary',
                'order_types',
                'performance',
                'quotes',
                'sales_funnel',
                'shipments_summary',
                'total_stats',
                'tracking_exceptions',
            ],
            'description' => 'Executable analytics report. total_stats and performance require filters.date_from and filters.date_to; other reports accept optional filters from getCapabilities(mode=analytics).',
        ];
    }


    /** @return array<string,mixed> */
    private static function taskDataSchema(): array
    {
        $id = ['type' => 'integer', 'minimum' => 1];
        $number = ['type' => 'number'];
        $date = ['type' => 'string', 'maxLength' => 32];
        $boolean = ['type' => 'boolean'];
        $string = ['type' => 'string', 'maxLength' => 255];

        return [
            'type' => 'object',
            'description' => 'Record create/update payload. The server applies the current user ACL and the selected entity save_schema from capabilities.',
            'maxProperties' => 128,
            // Object-specific writable fields are resolved by record_save against
            // the selected entity's save_schema. A static transport allow-list
            // inevitably drifts from those schemas (for example clients.name).
            // Keep transport open; ObjectEngine remains the authority that rejects
            // fields not advertised for the selected entity.
            'additionalProperties' => true,
            'properties' => [
                'order_id' => ['type' => 'integer', 'minimum' => 1],
                'poo_id' => ['type' => 'integer', 'minimum' => 1],
                'pol_id' => ['type' => 'integer', 'minimum' => 1],
                'pod_id' => ['type' => 'integer', 'minimum' => 1],
                'fd_id' => ['type' => 'integer', 'minimum' => 1],
                'poo' => ['type' => 'integer', 'minimum' => 1],
                'pol' => ['type' => 'integer', 'minimum' => 1],
                'pod' => ['type' => 'integer', 'minimum' => 1],
                'fd' => ['type' => 'integer', 'minimum' => 1],
                'route_id' => ['type' => 'integer', 'minimum' => 1],
                'pot_id' => ['type' => 'integer', 'minimum' => 1],
                'pot2_id' => ['type' => 'integer', 'minimum' => 1],
                'border_crossing_id' => ['type' => 'integer', 'minimum' => 1],
                'place_of_clearance_id' => ['type' => 'integer', 'minimum' => 1],
                'pot' => ['type' => 'integer', 'minimum' => 1],
                'pot2' => ['type' => 'integer', 'minimum' => 1],
                'transshipment_city_ids' => ['type' => 'array', 'maxItems' => 2, 'items' => ['type' => 'integer', 'minimum' => 1]],
                'transshipment_port_ids' => ['type' => 'array', 'maxItems' => 2, 'items' => ['type' => 'integer', 'minimum' => 1]],
                'transshipment_ports' => ['type' => 'array', 'maxItems' => 2, 'items' => ['type' => 'integer', 'minimum' => 1]],
                'number' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
                'type_id' => ['type' => 'integer', 'minimum' => 1],
                'type_iso_code' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 16],
                'iso_code' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 16],
                'status_id' => ['type' => 'integer', 'minimum' => 1],
                'seal' => ['type' => 'string', 'maxLength' => 255],
                'comment' => ['type' => 'string', 'maxLength' => 4000],
                'cargo' => ['type' => 'string', 'maxLength' => 500],
                'cargo_id' => ['type' => 'integer', 'minimum' => 1],
                'driver_id' => ['type' => 'integer', 'minimum' => 1],
                'truck_id' => ['type' => 'integer', 'minimum' => 1],
                'trailer_id' => ['type' => 'integer', 'minimum' => 1],
                'atp_id' => ['type' => 'integer', 'minimum' => 1],
                'weight' => ['type' => 'number'],
                'weight_cargo' => ['type' => 'number'],
                'weight_brutto' => ['type' => 'number'],
                'weight_container' => ['type' => 'number'],
                'volume' => ['type' => 'number'],
                'number_of_seats' => ['type' => 'integer', 'minimum' => 0],
                'date1' => ['type' => 'string', 'maxLength' => 32],
                'date2' => ['type' => 'string', 'maxLength' => 32],
                'atClient' => ['type' => 'string', 'maxLength' => 32],
                'fromClient' => ['type' => 'string', 'maxLength' => 32],
                'cmp_date' => ['type' => 'string', 'maxLength' => 32],
                'port_date' => ['type' => 'string', 'maxLength' => 32],
                'date_loading' => ['type' => 'string', 'maxLength' => 32],
                'date_unloading' => ['type' => 'string', 'maxLength' => 32],
                'date_arrival_on_station' => ['type' => 'string', 'maxLength' => 32],
                'date_arrival_plan' => ['type' => 'string', 'maxLength' => 32],
                'date_dep_plan' => ['type' => 'string', 'maxLength' => 32],
                'is_checked_out' => ['type' => 'boolean'],
                'is_inspected' => ['type' => 'boolean'],
                'description' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 16000],
                'client_id' => ['type' => 'integer', 'minimum' => 1],
                'base_type' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 80],
                'base_id' => ['type' => 'integer', 'minimum' => 1],
                'contact_person_id' => ['type' => 'integer', 'minimum' => 1],
                'expected_updated_at' => ['type' => 'string', 'maxLength' => 32],
                'expected_revision' => ['type' => 'string', 'maxLength' => 80],
                'manager_id' => $id,
                'op_manager_id' => $id,
                'organization_id' => $id,
                'org_id' => $id,
                'legal_entity_id' => $id,
                'order_type_id' => $id,
                'direction_type_id' => $id,
                'order_type_direction_id' => $id,
                'transportation_name' => ['type' => 'string', 'maxLength' => 140],
                'placeOfClearance_id' => $id,
                'terminal_id' => $id,
                'line_id' => $id,
                'incoterm_id' => $id,
                'load_unload_address' => ['type' => 'string', 'maxLength' => 200],
                'cargo_pickup_address' => $string,
                'transport_deadline' => $date,
                'special_conditions' => ['type' => 'string', 'maxLength' => 16000],
                'feedback_from_client' => ['type' => 'string', 'maxLength' => 8000],
                'valid_to' => $date,
                'valid_until' => $date,
                'reminder_date' => $date,
                'is_special_offer' => $boolean,
                'cargo_text' => ['type' => 'string', 'maxLength' => 50],
                'cargo_ready' => $date,
                'cargo_ready_at' => $date,
                'is_dangerous' => $boolean,
                'dangerous' => $boolean,
                'danger_class' => $string,
                'temp_regime' => ['type' => 'string', 'maxLength' => 25],
                'container_type_id' => $id,
                'containers_count' => ['type' => 'integer', 'minimum' => 0],
                'box_id' => $id,
                'is_pallet' => $boolean,
                'seats_quantity' => ['type' => 'integer', 'minimum' => 0],
                'is_loading_back' => $boolean,
                'is_loading_side' => $boolean,
                'is_loading_top' => $boolean,
                'length' => $number,
                'width' => $number,
                'height' => $number,
                'weight_in_KG' => $number,
                'weight_kg' => $number,
                'paid_weight' => $number,
                'total_sums_currency_id' => $id,
                'vat' => $number,
                'directions' => self::quoteDirectionsDataSchema(),
                'type_id' => ['type' => 'integer', 'minimum' => 1],
                'event_importance' => ['type' => 'integer', 'minimum' => 1],
                'date_from' => ['type' => 'string', 'maxLength' => 32],
                'date_to' => ['type' => 'string', 'maxLength' => 32],
                'members' => [
                    'type' => 'array',
                    'maxItems' => 128,
                    'items' => [
                        'type' => 'object',
                        'required' => ['member_id', 'can_finish'],
                        'additionalProperties' => false,
                        'properties' => [
                            'member_id' => ['type' => 'integer', 'minimum' => 1],
                            'can_finish' => ['type' => 'integer', 'enum' => [0, 1]],
                        ],
                    ],
                ],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function quoteDirectionsDataSchema(): array
    {
        $id = ['type' => 'integer', 'minimum' => 1];
        $number = ['type' => 'number'];
        $date = ['type' => 'string', 'maxLength' => 32];
        $boolean = ['type' => 'boolean'];
        $shortString = ['type' => 'string', 'maxLength' => 50];
        $longString = ['type' => 'string', 'maxLength' => 4000];
        $serviceSchema = [
            'type' => 'object',
            'additionalProperties' => false,
            'maxProperties' => 24,
            'properties' => [
                'id' => $id,
                'service_id' => $id,
                'contractor_id' => $id,
                'quantity' => $number,
                'sale_rate' => $number,
                'purchase_rate' => $number,
                'sale_currency_id' => $id,
                'purchase_currency_id' => $id,
                'sale_exchange_rate' => $number,
                'purchase_exchange_rate' => $number,
                'sale_payment_type_id' => $id,
                'purchase_payment_type_id' => $id,
                'sale_vat_id' => $id,
                'purchase_vat_id' => $id,
                'sale_without_vat' => $boolean,
                'purchase_without_vat' => $boolean,
                'payment_date' => $date,
                'comment' => $shortString,
                'sorting_order' => ['type' => 'integer', 'minimum' => 0],
            ],
        ];

        return [
            'type' => 'array',
            'maxItems' => 20,
            'items' => [
                'type' => 'object',
                'additionalProperties' => false,
                'maxProperties' => 40,
                'properties' => [
                    'id' => $id,
                    'is_default' => $boolean,
                    'sorting_order' => ['type' => 'integer', 'minimum' => 0],
                    'poo_id' => $id,
                    'pol_id' => $id,
                    'pod_id' => $id,
                    'fd_id' => $id,
                    'origin_id' => $id,
                    'port_of_loading_id' => $id,
                    'port_of_discharge_id' => $id,
                    'destination_id' => $id,
                    'loading_city_id' => $id,
                    'unloading_city_id' => $id,
                    'loading_date' => $date,
                    'unloading_date' => $date,
                    'loading_address' => $longString,
                    'unloading_address' => $longString,
                    'customs_address_from' => $longString,
                    'customs_address_to' => $longString,
                    'route_id' => $id,
                    'line_id' => $id,
                    'terminal_id' => $id,
                    'container_type_id' => $id,
                    'place_id' => $id,
                    'incoterm_id' => $id,
                    'agent_id' => $id,
                    'loading_method_id' => $id,
                    'unloading_method_id' => $id,
                    'transit_time' => $shortString,
                    'free_time' => $shortString,
                    'weight' => $number,
                    'quantity' => $number,
                    'total_sums_currency_id' => $id,
                    'comment' => ['type' => 'string', 'maxLength' => 500],
                    'services' => ['type' => 'array', 'maxItems' => 100, 'items' => $serviceSchema],
                ],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function recordActionParamsSchema(): array
    {
        return [
            'type' => 'object',
			'description' => 'Parameters for advertised record actions. Task actions accept finished_comment/date_finished/contact_result fields; quote actions accept status_id/expected_status_id/text; files.download accepts mode/access/disposition; files.attach accepts owner_type and request-local file inputs.',
            'maxProperties' => 12,
            'additionalProperties' => false,
            'properties' => [
                'finished' => ['type' => 'integer', 'enum' => [0, 1]],
                'finished_comment' => ['type' => 'string', 'maxLength' => 4000],
                'date_finished' => ['type' => 'string', 'maxLength' => 32],
                'contact_result' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 4000],
                'date_next_contact' => ['type' => 'string', 'maxLength' => 32],
                'status_id' => ['type' => 'integer', 'minimum' => 1],
                'expected_status_id' => ['type' => 'integer', 'minimum' => 1],
                'text' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 8000],
                'tag_ids' => ['type' => 'array', 'maxItems' => 50, 'items' => ['type' => 'integer', 'minimum' => 1]],
                'mode' => [
                    'type' => 'string',
                    'enum' => ['public_download', 'inline', 'api_download', 'api_inline', 'ai_file', 'all', 'download', 'preview', 'public_preview', 'ai_download', 'ai_inline'],
            'description' => 'files.download mode. ai_file materializes the product file as an AI conversation attachment via openaiFileResponse; public_download is a temporary URL for external recipients; inline is a browser preview URL; api_* modes require an auth header. Default public_download keeps the legacy short-lived token URL.',
                ],
                'access' => ['type' => 'string', 'enum' => ['public', 'api'], 'description' => 'files.download access family. public uses a token URL; api requires the current AgentAI API auth header.'],
                'disposition' => ['type' => 'string', 'enum' => ['download', 'attachment', 'inline', 'preview'], 'description' => 'files.download response disposition preference.'],
				'owner_type' => self::fileOwnerTypeSchema(),
				'description' => ['type' => 'string', 'maxLength' => 2000],
				'atomic' => ['type' => 'boolean', 'description' => 'When true (default), compensate all attachments if one file fails.'],
				'inlineTextFiles' => [
					'type' => 'array', 'maxItems' => 10,
					'items' => [
						'type' => 'object', 'additionalProperties' => false,
						'required' => ['name', 'content'],
						'properties' => [
							'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 180],
							'mime_type' => ['type' => 'string', 'enum' => ['text/plain']],
							'content' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 10485760],
						],
					],
				],
				'openaiFileIdRefs' => [
					'type' => 'array', 'maxItems' => 10,
					'items' => [
						'type' => 'object', 'additionalProperties' => false,
						'required' => ['name', 'mime_type'],
						'properties' => [
							'id' => ['type' => 'string', 'maxLength' => 256],
							'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 180],
							'mime_type' => ['type' => 'string', 'enum' => ['application/pdf', 'image/jpeg', 'image/png', 'text/plain', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']],
							'download_link' => ['type' => 'string', 'format' => 'uri', 'maxLength' => 4096],
							'content' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 10485760],
						],
					],
				],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function fileOwnerTypeSchema(): array
    {
        return [
            'type' => 'string',
            'enum' => [
                'order', 'orders',
                'container', 'containers',
                'invoice', 'invoices',
                'quote', 'quotes',
                'client', 'clients',
                'contractor', 'contractors',
                'contract', 'contracts',
                'lead', 'leads',
                'task', 'tasks',
                'register_of_complaint', 'complaints',
            ],
            'description' => 'File owner type. Singular values are canonical; common plural object names are accepted as aliases.',
        ];
    }

    /** @return array<string,mixed> */
    private static function lookupNameSchema(): array
    {
        return [
            'type' => 'string',
            'enum' => [
                'invoice_statuses', 'order_statuses', 'quote_statuses', 'lead_statuses', 'client_statuses',
                'task_types', 'cargoes', 'currencies', 'payment_types', 'order_types', 'order_direction_types', 'contact_types',
                'countries', 'cities', 'organizations', 'legal_entities', 'routes', 'services', 'lines', 'vessels',
                'container_types', 'container_statuses', 'bl_types', 'incoterms',
                'client_source_groups', 'lead_form_types', 'object_tags',
            ],
            'description' => 'Lookup dictionary key required for entity=lookups.',
        ];
    }

    /** @return array<string,mixed> */
    private static function workflowInputSchema(): array
    {
        $string = ['type' => 'string'];
        $stringList = ['type' => 'array', 'maxItems' => 20, 'items' => ['type' => 'string', 'maxLength' => 160]];
        $idList = ['type' => 'array', 'maxItems' => 20, 'items' => ['type' => 'integer', 'minimum' => 1]];
        $contactSchema = [
            'type' => 'object',
            'additionalProperties' => true,
            'properties' => [
                'ref' => ['type' => 'string', 'maxLength' => 80],
                'full_name' => ['type' => 'string', 'maxLength' => 150],
                'name' => ['type' => 'string', 'maxLength' => 150],
                'position' => ['type' => 'string', 'maxLength' => 120],
                'email' => ['type' => 'string', 'maxLength' => 160],
                'emails' => ['type' => 'array', 'maxItems' => 10, 'items' => ['type' => 'string', 'maxLength' => 160]],
                'phone' => ['type' => 'string', 'maxLength' => 80],
                'telephone' => ['type' => 'string', 'maxLength' => 80],
                'telephones' => ['type' => 'array', 'maxItems' => 10, 'items' => ['type' => 'string', 'maxLength' => 80]],
                'mobile' => ['type' => 'string', 'maxLength' => 80],
                'mobiles' => ['type' => 'array', 'maxItems' => 10, 'items' => ['type' => 'string', 'maxLength' => 80]],
                'phones' => ['type' => 'array', 'maxItems' => 10, 'items' => ['type' => 'string', 'maxLength' => 80]],
                'note' => ['type' => 'string', 'maxLength' => 4000],
            ],
        ];
        $messageSchema = [
            'type' => 'object',
            'additionalProperties' => true,
            'properties' => [
                'ref' => ['type' => 'string', 'maxLength' => 80],
                'kind' => ['type' => 'string', 'enum' => ['incoming', 'outgoing', 'internal_note', 'feedback']],
                'text' => ['type' => 'string', 'maxLength' => 8000],
                'message' => ['type' => 'string', 'maxLength' => 8000],
                'occurred_at' => ['type' => 'string', 'maxLength' => 80],
                'contact_ref' => ['type' => 'string', 'maxLength' => 80],
                'manager_id' => ['type' => 'integer', 'minimum' => 1],
                'reply_to_ref' => ['type' => 'string', 'maxLength' => 80],
            ],
        ];
        $companySchema = [
            'type' => 'object',
            'description' => 'lead.import company payload. company.name is required for single-row import and for every rows[] item.',
            'additionalProperties' => true,
            'properties' => [
                'client_id' => ['type' => 'integer', 'minimum' => 1],
                'external_id' => ['type' => 'string', 'maxLength' => 120],
                'source_url' => ['type' => 'string', 'maxLength' => 500],
                'source_reference' => ['type' => 'string', 'maxLength' => 255],
                'name' => ['type' => 'string', 'maxLength' => 150],
                'full_name' => ['type' => 'string', 'maxLength' => 150],
                'country' => ['type' => 'string', 'maxLength' => 120],
                'country_code' => ['type' => 'string', 'maxLength' => 3],
                'city' => ['type' => 'string', 'maxLength' => 120],
                'address' => ['type' => 'string', 'maxLength' => 500],
                'website' => ['type' => 'string', 'maxLength' => 255],
                'domain' => ['type' => 'string', 'maxLength' => 255],
                'business_profile' => $stringList,
                'comment' => ['type' => 'string', 'maxLength' => 4000],
                'registration_id' => ['type' => 'string', 'maxLength' => 120],
                'registration_number' => ['type' => 'string', 'maxLength' => 120],
                'tax_id' => ['type' => 'string', 'maxLength' => 120],
                'okpo' => ['type' => 'string', 'maxLength' => 80],
                'edrpou' => ['type' => 'string', 'maxLength' => 80],
                'inn' => ['type' => 'string', 'maxLength' => 80],
                'tag_ids' => $idList,
                'tags' => $stringList,
                'additional_manager_ids' => ['type' => 'array', 'maxItems' => 10, 'items' => ['type' => 'integer', 'minimum' => 1]],
            ],
        ];
        $leadSchema = [
            'type' => 'object',
            'additionalProperties' => true,
            'properties' => [
                'create' => ['type' => 'boolean'],
                'status_id' => ['type' => 'integer', 'minimum' => 1],
                'status' => ['type' => 'string', 'maxLength' => 120],
                'manager_id' => ['type' => 'integer', 'minimum' => 1],
                'source_group' => ['type' => 'string', 'maxLength' => 120],
                'source_group_id' => ['type' => 'integer', 'minimum' => 1],
                'form_type' => ['type' => 'string', 'maxLength' => 120],
                'form_type_id' => ['type' => 'integer', 'minimum' => 1],
                'form_type_external' => ['type' => 'string', 'maxLength' => 120],
                'description' => ['type' => 'string', 'maxLength' => 4000],
                'comment' => ['type' => 'string', 'maxLength' => 4000],
                'subject' => ['type' => 'string', 'maxLength' => 255],
                'occurred_at' => ['type' => 'string', 'maxLength' => 80],
                'transportation_name' => ['type' => 'string', 'maxLength' => 140],
                'tag_ids' => $idList,
                'tags' => $stringList,
                'messages' => ['type' => 'array', 'maxItems' => 5, 'items' => $messageSchema],
            ],
        ];
        $deduplicationSchema = [
            'type' => 'object',
            'additionalProperties' => true,
            'properties' => [
                'company_name' => ['type' => 'boolean'],
                'domain' => ['type' => 'boolean'],
                'email' => ['type' => 'boolean'],
                'phone' => ['type' => 'boolean'],
                'identifier' => ['type' => 'boolean'],
                'external_id' => ['type' => 'boolean'],
            ],
        ];
        return [
            'type' => 'object',
            'description' => 'Input for the selected workflow. shipment.tracking.get uses order_id; shipment.tracking.resolve uses identifier and optional identifier_type; client.receivables.get uses client_id; lead.import accepts either one company bundle or rows[] with up to 10 normalized import rows; quote.feedback.register uses quote/task/status/contact-result fields and optional quote_comment. Batch lead.import commit requires preview_checksum from a prior dry_run.',
            'maxProperties' => 16,
            'additionalProperties' => true,
            'properties' => [
                'order_id' => ['type' => 'integer', 'minimum' => 1],
                'client_id' => ['type' => 'integer', 'minimum' => 1],
                'identifier' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 160],
                'identifier_type' => [
                    'type' => 'string',
                    'enum' => ['auto', 'order_number', 'bl', 'booking', 'container'],
                ],
                'quote_id' => ['type' => 'integer', 'minimum' => 1],
                'task_id' => ['type' => 'integer', 'minimum' => 1],
                'quote_status_id' => ['type' => 'integer', 'minimum' => 1],
                'expected_quote_status_id' => ['type' => 'integer', 'minimum' => 1],
                'contact_result' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 4000],
                'date_next_contact' => ['type' => 'string', 'maxLength' => 32],
                'quote_comment' => ['type' => 'string', 'maxLength' => 8000],
                'dry_run' => ['type' => 'boolean'],
                'preview_checksum' => ['type' => 'string', 'maxLength' => 140],
                'company' => $companySchema,
                'contacts' => ['type' => 'array', 'maxItems' => 10, 'items' => $contactSchema],
                'lead' => $leadSchema,
                'deduplication' => $deduplicationSchema,
                'source' => [
                    'type' => 'object',
                    'additionalProperties' => true,
                    'properties' => [
                        'kind' => ['type' => 'string', 'maxLength' => 80],
                        'name' => ['type' => 'string', 'maxLength' => 255],
                        'sheet' => ['type' => 'string', 'maxLength' => 120],
                        'total_rows' => ['type' => 'integer', 'minimum' => 0],
                        'offset' => ['type' => 'integer', 'minimum' => 0],
                        'timezone' => ['type' => 'string', 'maxLength' => 80],
                    ],
                ],
                'defaults' => [
                    'type' => 'object',
                    'additionalProperties' => true,
                    'properties' => [
                        'lead_status_id' => ['type' => 'integer', 'minimum' => 1],
                        'lead_status' => ['type' => 'string', 'maxLength' => 120],
                        'lead_manager_id' => ['type' => 'integer', 'minimum' => 1],
                        'source_group_id' => ['type' => 'integer', 'minimum' => 1],
                        'source_group' => ['type' => 'string', 'maxLength' => 120],
                        'lead_source_id' => ['type' => 'integer', 'minimum' => 1],
                        'lead_source' => ['type' => 'string', 'maxLength' => 120],
                        'form_type_id' => ['type' => 'integer', 'minimum' => 1],
                        'form_type' => ['type' => 'string', 'maxLength' => 120],
                        'lead_form_type_id' => ['type' => 'integer', 'minimum' => 1],
                        'lead_form_type' => ['type' => 'string', 'maxLength' => 120],
                        'lead_tag_ids' => $idList,
                        'lead_tags' => $stringList,
                        'client_tag_ids' => $idList,
                        'client_tags' => $stringList,
                        'additional_client_manager_ids' => ['type' => 'array', 'maxItems' => 10, 'items' => ['type' => 'integer', 'minimum' => 1]],
                        'additional_client_managers' => ['type' => 'array', 'maxItems' => 10, 'items' => ['type' => 'integer', 'minimum' => 1]],
                    ],
                ],
                'policies' => [
                    'type' => 'object',
                    'additionalProperties' => true,
                    'properties' => [
                        'update_existing_client' => ['type' => 'string', 'enum' => ['fill_empty']],
                        'on_row_error' => ['type' => 'string', 'enum' => ['continue', 'stop']],
                        'create_missing' => [
                            'type' => 'object',
                            'additionalProperties' => true,
                            'properties' => [
                                'sources' => ['type' => 'boolean'],
                                'form_types' => ['type' => 'boolean'],
                                'tags' => ['type' => 'boolean'],
                            ],
                        ],
                    ],
                ],
                'rows' => [
                    'type' => 'array',
                    'maxItems' => 10,
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => true,
                        'properties' => [
                            'row_id' => ['type' => 'string', 'maxLength' => 80],
                            'company' => $companySchema,
                            'contacts' => ['type' => 'array', 'maxItems' => 10, 'items' => $contactSchema],
                            'lead' => $leadSchema,
                            'deduplication' => $deduplicationSchema,
                        ],
                    ],
                ],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function schema(array $properties): array
    {
        $required = [];
        foreach ($properties as $name => &$property) {
            if (is_array($property) && ($property['required'] ?? false) === true) {
                $required[] = (string)$name;
                unset($property['required']);
            }
            if (is_array($property) && ($property['x-required-property'] ?? false) === true) {
                $required[] = (string)$name;
                unset($property['x-required-property']);
            }
        }
        unset($property);
        return [
            'type' => 'object',
            'properties' => $properties === [] ? (object)[] : $properties,
            'required' => $required,
            'additionalProperties' => false,
        ];
    }

    /** @return array<string,mixed> */
    private static function metadata(string $tool): array
    {
        $sideEffect = match ($tool) {
            'record_save', 'record_action' => 'write',
            'workflow_execute' => 'capability_dependent',
            default => 'read',
        };
        $idempotency = match ($tool) {
            'record_save', 'record_action', 'workflow_execute' => 'non_idempotent',
            default => 'idempotent',
        };
        $openWorld = $tool === 'workflow_execute';
        $voiceLimits = match ($tool) {
            'records_query' => ['max_page_size' => 3, 'max_items' => 3, 'max_fields' => 12, 'max_includes' => 2, 'max_string_length' => 500],
            'record_get' => ['max_fields' => 16, 'max_includes' => 2, 'max_string_length' => 500],
            'analytics_get' => ['max_items' => 3, 'max_string_length' => 500],
            default => [],
        };
        return [
            'title' => self::toolTitle($tool),
            'short_summary' => self::toolTitle($tool),
            'side_effect' => $sideEffect,
            // Current ordinary writes are authorized by the product and complete in one
            // request. High-risk workflow definitions may override this lazily.
            'confirmation_level' => $tool === 'workflow_execute' ? 'capability' : 'none',
            'policy_source' => $tool === 'workflow_execute' ? 'workflows.{workflow}' : 'tool',
            'idempotency' => $idempotency,
            'open_world' => $openWorld,
            'annotations' => self::annotations($sideEffect, $idempotency, $openWorld),
            'channel_limits' => $voiceLimits === [] ? (object)[] : ['voice' => $voiceLimits],
        ];
    }

    private static function toolTitle(string $tool): string
    {
        return match ($tool) {
            'getContext' => 'Get project context',
            'getCapabilities' => 'Get project capabilities',
            'records_query' => 'Query project records',
            'record_get' => 'Get project record',
            'record_save' => 'Save project record',
            'record_action' => 'Run project record action',
            'workflow_execute' => 'Execute project workflow',
            'analytics_get' => 'Run project analytics',
            default => ucfirst(str_replace(['_', '-', '.'], ' ', $tool)),
        };
    }

    /** @return array<string,bool> */
    private static function annotations(string $sideEffect, string $idempotency, bool $openWorld): array
    {
        $sideEffect = strtolower(trim($sideEffect));
        return [
            'readOnlyHint' => $sideEffect === 'read',
            'destructiveHint' => in_array($sideEffect, ['delete', 'destructive'], true),
            'idempotentHint' => $idempotency === 'idempotent',
            'openWorldHint' => $openWorld,
        ];
    }
}
