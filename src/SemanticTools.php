<?php

declare(strict_types=1);

namespace Suzumaze\BearSundayMcp;

use Suzumaze\BearSundayMcp\Lsp\LspException;
use Suzumaze\BearSundayMcp\Lsp\LspRpcException;
use Suzumaze\BearSundayMcp\Lsp\LspTimeoutException;
use Suzumaze\BearSundayMcp\Lsp\SemanticLspClient;

final class SemanticTools
{
    private const SEMANTIC_PROTOCOL = 'bear-semantic';
    private const STATUSES = [
        'ok',
        'not_found',
        'ambiguous',
        'invalid_input',
        'unsupported',
        'parse_error',
        'engine_unavailable',
        'outside_workspace',
        'timeout',
    ];

    private bool $preflightComplete = false;

    /** @var array<string, true> */
    private array $availableRequests = [];

    /** @var array<string, true> */
    private array $availableCapabilities = [];

    public function __construct(private readonly SemanticLspClient $client)
    {
    }

    /** @return array<string, mixed> */
    public function projectInfo(?string $contextPath = null): array
    {
        $result = $this->forward('bear/project/info', ['contextPath' => $contextPath]);
        $checked = $this->checkDiscovery($result);
        if (($checked['status'] ?? null) === 'ok') {
            $this->rememberDiscovery($checked);
            // Lets a client confirm which server build it is connected to after a reconnect.
            $checked['data']['mcpServer'] = ['name' => 'bear-sunday-mcp-server', 'version' => Version::CURRENT];
        }

        return $checked;
    }

    /** @return array<string, mixed> */
    public function projectDiagnostics(
        int $limit = 100,
        int $offset = 0,
        ?string $applicationContext = null,
    ): array {
        return $this->query('bear/project/diagnostics', [
            'limit' => $limit,
            'offset' => $offset,
            ...($applicationContext === null ? [] : ['applicationContext' => $applicationContext]),
        ]);
    }

    /** @return array<string, mixed> */
    public function contractCoverage(
        int $limit = 100,
        int $offset = 0,
        bool $gapsOnly = false,
        ?string $scheme = null,
        ?string $applicationContext = null,
    ): array {
        $params = [
            'limit' => $limit,
            'offset' => $offset,
            'gapsOnly' => $gapsOnly,
            ...($applicationContext === null ? [] : ['applicationContext' => $applicationContext]),
        ];
        if ($scheme !== null) {
            $params['scheme'] = $scheme;
        }

        return $this->query('bear/project/contractCoverage', $params);
    }

    /** @return array<string, mixed> */
    public function diBindings(
        ?string $type = null,
        int $limit = 50,
        int $offset = 0,
        ?string $applicationContext = null,
    ): array {
        $params = [
            'limit' => $limit,
            'offset' => $offset,
        ];
        if ($type !== null) {
            $params['type'] = $type;
        }
        if ($applicationContext !== null) {
            $params['applicationContext'] = $applicationContext;
        }

        return $this->query(
            'bear/di/bindings',
            $params,
            $applicationContext === null ? null : 'contextScopedDiAopInventory',
        );
    }

    /** @return array<string, mixed> */
    public function aopPointcuts(
        ?string $interceptor = null,
        int $limit = 50,
        int $offset = 0,
        ?string $applicationContext = null,
    ): array {
        $params = [
            'limit' => $limit,
            'offset' => $offset,
        ];
        if ($interceptor !== null) {
            $params['interceptor'] = $interceptor;
        }
        if ($applicationContext !== null) {
            $params['applicationContext'] = $applicationContext;
        }

        return $this->query(
            'bear/aop/pointcuts',
            $params,
            $applicationContext === null ? null : 'contextScopedDiAopInventory',
        );
    }

    /** @return array<string, mixed> */
    public function diModuleGraph(?string $applicationContext = null): array
    {
        $params = [];
        if ($applicationContext !== null) {
            $params['applicationContext'] = $applicationContext;
        }

        return $this->query('bear/di/moduleGraph', $params, 'diModuleGraph');
    }

    /** @return array<string, mixed> */
    public function diModuleDeclarations(
        string $module,
        ?string $applicationContext = null,
        ?string $contextPath = null,
        int $limit = 50,
        int $offset = 0,
        ?int $bindingsOffset = null,
        ?int $pointcutsOffset = null,
    ): array {
        $params = [
            'module' => $module,
            'contextPath' => $contextPath,
            'limit' => $limit,
            'offset' => $offset,
        ];
        if ($applicationContext !== null) {
            $params['applicationContext'] = $applicationContext;
        }
        // Sent only when given, so engines without per-list offsets keep accepting the call.
        if ($bindingsOffset !== null) {
            $params['bindingsOffset'] = $bindingsOffset;
        }
        if ($pointcutsOffset !== null) {
            $params['pointcutsOffset'] = $pointcutsOffset;
        }

        $result = $this->query('bear/di/moduleDeclarations', $params, 'contextScopedDiAopInventory');
        if (($result['status'] ?? null) !== 'ok') {
            return $result;
        }
        // An engine without per-list offsets ignores them and returns the first page again,
        // which would make a client following them re-read that page forever.
        $data = is_array($result['data'] ?? null) ? $result['data'] : [];
        if (
            ($bindingsOffset !== null && ($data['bindings']['offset'] ?? null) !== $bindingsOffset)
            || ($pointcutsOffset !== null && ($data['pointcuts']['offset'] ?? null) !== $pointcutsOffset)
        ) {
            return self::failure(
                'unsupported',
                'semantic_parameter_unsupported',
                'The BEAR extension ignores bindingsOffset and pointcutsOffset; upgrade '
                    . 'suzumaze/bear-phpactor-extension or page both lists with offset.',
            );
        }

        return $result;
    }

    /** @return array<string, mixed> */
    public function appContextList(?string $contextPath = null, int $limit = 50, int $offset = 0): array
    {
        return $this->query('bear/app/contexts', [
            'contextPath' => $contextPath,
            'limit' => $limit,
            'offset' => $offset,
        ]);
    }

    /** @return array<string, mixed> */
    public function diBindingLookup(
        string $applicationContext,
        ?string $type = null,
        ?string $name = null,
        ?string $contextPath = null,
        int $limit = 50,
        int $offset = 0,
        bool $overridesOnly = false,
        bool $resourcesOnly = false,
    ): array {
        return $this->query('bear/di/bindingLookup', [
            'applicationContext' => $applicationContext,
            'type' => $type,
            'name' => $name,
            'contextPath' => $contextPath,
            'limit' => $limit,
            'offset' => $offset,
            'overridesOnly' => $overridesOnly,
            'resourcesOnly' => $resourcesOnly,
        ]);
    }

    /** @return array<string, mixed> */
    public function aopApplications(
        string $applicationContext,
        ?string $uri = null,
        ?string $interceptor = null,
        ?string $attribute = null,
        ?string $method = null,
        ?string $contextPath = null,
        int $limit = 50,
        int $offset = 0,
        string $detail = 'compact',
        bool $includeUnknowns = false,
    ): array {
        return $this->query('bear/aop/applications', [
            'applicationContext' => $applicationContext,
            'uri' => $uri,
            'interceptor' => $interceptor,
            'attribute' => $attribute,
            'method' => $method,
            'contextPath' => $contextPath,
            'limit' => $limit,
            'offset' => $offset,
            'detail' => $detail,
            'includeUnknowns' => $includeUnknowns,
        ]);
    }

    /** @return array<string, mixed> */
    public function attributeCatalog(
        ?string $applicationContext = null,
        ?string $attribute = null,
        ?string $contextPath = null,
        int $limit = 50,
        int $offset = 0,
    ): array {
        return $this->query('bear/attribute/catalog', [
            'applicationContext' => $applicationContext,
            'attribute' => $attribute,
            'contextPath' => $contextPath,
            'limit' => $limit,
            'offset' => $offset,
        ]);
    }

    /** @return array<string, mixed> */
    public function resourceList(
        ?string $scheme = null,
        string $prefix = '',
        int $limit = 50,
        int $offset = 0,
    ): array {
        return $this->query('bear/resource/list', [
            'scheme' => $scheme,
            'prefix' => $prefix,
            'limit' => $limit,
            'offset' => $offset,
        ]);
    }

    /** @return array<string, mixed> */
    public function resourceDescribe(
        string $uri,
        ?string $contextPath = null,
        int $incomingLimit = 50,
        ?string $applicationContext = null,
    ): array {
        return $this->query('bear/resource/describe', [
            'uri' => $uri,
            'contextPath' => $contextPath,
            ...($applicationContext === null ? [] : ['applicationContext' => $applicationContext]),
            'incomingLimit' => $incomingLimit,
        ]);
    }

    /** @return array<string, mixed> */
    public function resourceAttributes(
        string $resourceUri,
        ?string $contextPath = null,
        ?string $applicationContext = null,
    ): array {
        return $this->query('bear/resource/attributes', [
            'uri' => $resourceUri,
            'contextPath' => $contextPath,
            ...($applicationContext === null ? [] : ['applicationContext' => $applicationContext]),
        ], self::uriResolution($applicationContext));
    }

    /** @return array<string, mixed> */
    public function resourceAttributeIndex(
        ?string $scheme = null,
        string $prefix = '',
        int $limit = 50,
        int $offset = 0,
        string $provenanceDetail = 'full',
    ): array {
        $result = $this->query('bear/resource/attributeIndex', [
            'scheme' => $scheme,
            'prefix' => $prefix,
            'limit' => $limit,
            'offset' => $offset,
            ...($provenanceDetail === 'full' ? [] : ['provenanceDetail' => $provenanceDetail]),
        ]);
        if (
            $provenanceDetail === 'summary' && ($result['status'] ?? null) === 'ok'
            && ($result['coverage']['provenance']['detail'] ?? null) !== 'summary'
        ) {
            return self::failure(
                'unsupported',
                'semantic_parameter_unsupported',
                'The BEAR extension does not support provenance summaries; upgrade the extension.',
            );
        }

        return $result;
    }

    /** @return array<string, mixed> */
    public function contractCompare(
        string $resourceUri,
        string $method = 'onGet',
        string $schemaKind = 'response',
        ?string $descriptorId = null,
        ?string $contextPath = null,
        ?string $applicationContext = null,
    ): array {
        return $this->query('bear/contract/compare', [
            'uri' => $resourceUri,
            'method' => $method,
            'schemaKind' => $schemaKind,
            'descriptorId' => $descriptorId,
            'contextPath' => $contextPath,
            ...($applicationContext === null ? [] : ['applicationContext' => $applicationContext]),
        ]);
    }

    /** @return array<string, mixed> */
    public function schemaLookup(
        string $resourceUri,
        string $kind = 'response',
        ?string $contextPath = null,
        ?string $method = null,
        ?string $applicationContext = null,
    ): array {
        return $this->query('bear/schema/describeForResource', [
            'uri' => $resourceUri,
            'kind' => $kind,
            'contextPath' => $contextPath,
            ...($applicationContext === null ? [] : ['applicationContext' => $applicationContext]),
            ...($method === null ? [] : ['method' => $method]),
        ]);
    }

    /** @return array<string, mixed> */
    public function routeLookup(
        string $route,
        ?string $contextPath = null,
        string $input = 'name',
        ?string $httpMethod = null,
    ): array {
        $result = $this->query('bear/route/resolve', [
            'route' => $route,
            'contextPath' => $contextPath,
            ...($input === 'name' ? [] : ['input' => $input]),
            ...($httpMethod === null ? [] : ['httpMethod' => $httpMethod]),
        ]);
        if (
            $input === 'path' && in_array($result['status'] ?? null, ['ok', 'not_found', 'ambiguous'], true)
            && ($result['coverage']['routing']['input'] ?? null) !== 'path'
        ) {
            return self::failure(
                'unsupported',
                'semantic_parameter_unsupported',
                'The BEAR extension does not support URL path lookup; upgrade the extension.',
            );
        }

        return $result;
    }

    /** @return array<string, mixed> */
    public function sqlLookup(string $queryId, ?string $contextPath = null): array
    {
        return $this->query('bear/sql/resolve', [
            'queryId' => $queryId,
            'contextPath' => $contextPath,
        ]);
    }

    /** @return array<string, mixed> */
    public function templateLookup(string $engine, string $name, ?string $contextPath = null): array
    {
        return $this->query('bear/template/resolve', [
            'engine' => $engine,
            'name' => $name,
            'contextPath' => $contextPath,
        ]);
    }

    /** @return array<string, mixed> */
    public function templateForResource(
        string $resourceUri,
        string $engine,
        ?string $contextPath = null,
        bool $includeDependencies = false,
        ?string $applicationContext = null,
    ): array {
        $result = $this->query('bear/template/forResource', [
            'uri' => $resourceUri,
            'engine' => $engine,
            'contextPath' => $contextPath,
            ...($includeDependencies ? ['includeDependencies' => true] : []),
            ...($applicationContext === null ? [] : ['applicationContext' => $applicationContext]),
        ], self::uriResolution($applicationContext));
        if ($includeDependencies && ($result['status'] ?? null) === 'ok' && !isset($result['data']['dependencies'])) {
            return self::failure(
                'unsupported',
                'semantic_parameter_unsupported',
                'The BEAR extension does not support template dependencies; upgrade the extension.',
            );
        }

        return $result;
    }

    /** @return array<string, mixed> */
    public function alpsDescriptorLookup(string $descriptorId, ?string $contextPath = null): array
    {
        return $this->query('bear/alps/describeDescriptor', [
            'descriptorId' => $descriptorId,
            'contextPath' => $contextPath,
        ]);
    }

    /** @return array<string, mixed> */
    public function resourceReferences(
        string $resourceUri,
        ?string $contextPath = null,
        int $limit = 50,
        ?string $applicationContext = null,
    ): array {
        return $this->query('bear/resource/references', [
            'uri' => $resourceUri,
            'contextPath' => $contextPath,
            'limit' => $limit,
            ...($applicationContext === null ? [] : ['applicationContext' => $applicationContext]),
        ], self::uriResolution($applicationContext));
    }

    /** @return array<string, mixed> */
    public function resourceIncomingRelations(
        string $resourceUri,
        ?string $contextPath = null,
        int $limit = 50,
        ?string $applicationContext = null,
    ): array {
        return $this->query('bear/resource/incomingRelations', [
            'uri' => $resourceUri,
            'contextPath' => $contextPath,
            'limit' => $limit,
            ...($applicationContext === null ? [] : ['applicationContext' => $applicationContext]),
        ], self::uriResolution($applicationContext));
    }

    /** @return array<string, mixed> */
    public function resourceFollowLinks(
        string $uri,
        ?string $contextPath = null,
        string $method = 'get',
        ?string $linker = null,
        ?string $applicationContext = null,
    ): array {
        $params = [
            'uri' => $uri,
            'contextPath' => $contextPath,
            'method' => $method,
        ];
        // Sent only when given: omitted means both walks.
        if ($linker !== null) {
            $params['linker'] = $linker;
        }

        if ($applicationContext !== null) {
            $params['applicationContext'] = $applicationContext;
        }

        // An extension without the resourceLinkChain capability answers unsupported here.
        return $this->query('bear/resource/followLinks', $params, [
            'resourceLinkChain',
            ...self::uriResolution($applicationContext),
        ]);
    }

    /**
     * @param array<string, mixed> $params
     * @param string|list<string>|null $capabilities
     * @return array<string, mixed>
     */
    private function query(string $method, array $params, string|array|null $capabilities = null): array
    {
        $failure = $this->preflight($method);
        if ($failure !== null) {
            return $failure;
        }
        if (array_diff((array) $capabilities, array_keys($this->availableCapabilities)) !== []) {
            return self::failure(
                'unsupported',
                'semantic_capability_unavailable',
                'Phpactor does not advertise the required BEAR semantic capability.',
            );
        }

        return $this->forward($method, $params);
    }

    /**
     * An older extension does not know the context on these requests, so it is refused rather than ignored.
     *
     * @return list<string>
     */
    private static function uriResolution(?string $applicationContext): array
    {
        return $applicationContext === null ? [] : ['uriResolutionContext'];
    }

    /** @return array<string, mixed>|null */
    private function preflight(string $method): ?array
    {
        if (! $this->preflightComplete) {
            $result = $this->checkDiscovery($this->forward('bear/project/info', ['contextPath' => null]));
            if (($result['status'] ?? null) === 'ok') {
                $this->rememberDiscovery($result);
            } else {
                // A transient startup timeout must not poison every later tool call.
                return $result;
            }
        }

        if (! isset($this->availableRequests[$method])) {
            return self::failure(
                'unsupported',
                'semantic_request_unavailable',
                'Phpactor does not advertise the required BEAR semantic request.',
            );
        }

        return null;
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function forward(string $method, array $params): array
    {
        try {
            $result = $this->client->request($method, $params);
            if (!is_array($result) || array_is_list($result)) {
                return self::failure(
                    'parse_error',
                    'invalid_lsp_response',
                    'Phpactor returned an invalid BEAR semantic result.',
                );
            }

            return $this->validateEnvelope($result);
        } catch (LspTimeoutException) {
            return self::failure('timeout', 'lsp_timeout', StandardLspTools::TIMEOUT_MESSAGE);
        } catch (LspRpcException $exception) {
            if ($exception->rpcCode === -32601) {
                return self::failure(
                    'engine_unavailable',
                    'semantic_api_unavailable',
                    'Phpactor does not expose the required BEAR Semantic API.',
                );
            }

            return self::failure('engine_unavailable', 'lsp_request_failed', 'Phpactor rejected the semantic query.');
        } catch (LspException) {
            return self::failure('engine_unavailable', 'phpactor_unavailable', 'Phpactor is unavailable.');
        } catch (\Throwable) {
            return self::failure(
                'engine_unavailable',
                'adapter_failure',
                'The semantic adapter could not complete the query.',
            );
        }
    }

    /**
     * @param array<string, mixed> $result
     */
    private function rememberDiscovery(array $result): void
    {
        $this->preflightComplete = true;
        $this->availableRequests = [];
        $this->availableCapabilities = [];

        $data = $result['data'] ?? null;
        $requests = is_array($data) ? ($data['requests'] ?? []) : [];
        foreach ($requests as $request) {
            if (is_string($request)) {
                $this->availableRequests[$request] = true;
            }
        }
        $capabilities = $data['capabilities'] ?? [];
        if (is_array($capabilities)) {
            foreach ($capabilities as $capability) {
                if (is_string($capability)) {
                    $this->availableCapabilities[$capability] = true;
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function checkDiscovery(array $result): array
    {
        if (($result['status'] ?? null) !== 'ok') {
            return $result;
        }

        $data = $result['data'] ?? null;
        if (! is_array($data) || ($data['semanticProtocol'] ?? null) !== self::SEMANTIC_PROTOCOL) {
            return self::failure(
                'unsupported',
                'unsupported_semantic_protocol',
                'The BEAR semantic protocol is not supported by this adapter.',
            );
        }

        $requests = $data['requests'] ?? null;
        if (
            ! is_array($requests)
            || array_is_list($requests) === false
            || array_filter($requests, static fn (mixed $request): bool => ! is_string($request)) !== []
        ) {
            return self::failure(
                'parse_error',
                'invalid_semantic_discovery',
                'Phpactor returned invalid BEAR semantic request discovery.',
            );
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function validateEnvelope(array $result): array
    {
        $status = $result['status'] ?? null;
        if (!is_string($status) || !in_array($status, self::STATUSES, true)) {
            return self::failure(
                'parse_error',
                'invalid_lsp_response',
                'Phpactor returned an invalid BEAR semantic result.',
            );
        }

        return $result;
    }

    /** @return array<string, mixed> */
    private static function failure(string $status, string $code, string $message): array
    {
        return [
            'status' => $status,
            'data' => null,
            'candidates' => [],
            'provenance' => [],
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];
    }
}
