<?php

declare(strict_types=1);

namespace Suzumaze\BearSundayMcp;

use Mcp\Schema\Content\TextResourceContents;
use Mcp\Schema\Extension\Apps\McpApps;
use Mcp\Schema\Extension\Apps\ToolVisibility;
use Mcp\Schema\Extension\Apps\UiResourceContentMeta;
use Mcp\Schema\Extension\Apps\UiToolMeta;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server;

final class McpServerFactory
{
    /** Maximum item count for contract coverage; project diagnostics preserves its published 200-item input range. */
    /** What a context adds to a tool that finds a Resource by URI. */
    private const URI_RESOLUTION = ' The URI is still looked up by class convention; coverage.uriResolution.status '
        . 'then says whether this context does the same: standard (BEAR\'s own rule; a Resource with resolvedVia '
        . 'heuristic is then not at that URI), application_defined (the application binds its own rule at '
        . 'replacedBy[].path and line, which is not evaluated, so the Resource, or not_found, is an estimate) or '
        . 'unknown.';

    private const PROJECT_REPORT_MAX_ITEMS = 100;

    public static function create(SemanticTools $tools, StandardLspTools $lspTools): Server
    {
        $reports = new ProjectReportTools($tools);
        $annotations = new ToolAnnotations(
            readOnlyHint: true,
            destructiveHint: false,
            idempotentHint: true,
            openWorldHint: false,
        );
        $builder = Server::builder()->setServerInfo(
            'bear-sunday-mcp-server',
            Version::CURRENT,
            'Read-only bridge to the BEAR Semantic API over Phpactor LSP.',
        );
        $builder->enableExtension(new McpApps());
        $builder->addResource(
            static fn (): TextResourceContents => new TextResourceContents(
                uri: ContractCoverageUi::URI,
                mimeType: McpApps::MIME_TYPE,
                text: ContractCoverageUi::html(),
                meta: [
                    'ui' => new UiResourceContentMeta(prefersBorder: true),
                ],
            ),
            uri: ContractCoverageUi::URI,
            name: 'bear-contract-coverage',
            title: 'BEAR Contract Coverage',
            description: 'Read-only visualization of JSON Schema and ALPS adoption facts.',
            mimeType: McpApps::MIME_TYPE,
            meta: [
                'ui' => McpApps::resourceMarker(),
            ],
        );

        $builder->addTool(
            [$tools, 'projectInfo'],
            name: 'bear_project_info',
            title: 'BEAR project information',
            description: 'Report the BEAR semantic protocol, advertised requests, capabilities, package versions, '
                . 'workspace metadata, and Resource count.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
            ]),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$reports, 'projectDiagnostics'],
            name: 'bear_project_diagnostics',
            title: 'Diagnose a BEAR project',
            description: 'Collect bounded, statically provable inconsistencies across saved project files. '
                . 'The outer result remains successful when individual inputs are broken; inspect total, '
                . 'offset, truncated, resourceScanTruncated, and skippedChecks before interpreting the items.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(),
                'limit' => self::limitSchema(
                    'Maximum number of diagnostic items per page (up to 200; byte budget may return fewer).',
                    200,
                ),
                'offset' => self::offsetSchema(),
            ]),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$reports, 'contractCoverage'],
            name: 'bear_contract_coverage',
            title: 'Inspect BEAR contract coverage',
            description: 'Report bounded JSON Schema and ALPS adoption facts for saved Resource methods. '
                . 'This is not an error report or quality score: inspect available, absent, dynamic, unresolved, '
                . 'and not_applicable surface states together with scan truncation before suggesting adoption work. '
                . 'Absent means not adopted, not required. An app or page URI scheme alone does not prove '
                . 'external exposure or JSON rendering. Use scheme to compare URI families, gapsOnly '
                . 'to retrieve adoption candidates, and offset to continue a bounded page.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(),
                'limit' => self::limitSchema(
                    'Maximum number of Resource method coverage items per page (byte budget may return fewer).',
                    self::PROJECT_REPORT_MAX_ITEMS,
                ),
                'offset' => self::offsetSchema(),
                'gapsOnly' => [
                    'type' => 'boolean',
                    'description' => 'Return only methods with at least one adoption gap.',
                ],
                'scheme' => [
                    'type' => 'string',
                    'enum' => ['app', 'page'],
                    'description' => 'Optional source URI scheme filter; '
                        . 'this does not imply public exposure or a media type.',
                ],
            ]),
            meta: [
                'ui' => new UiToolMeta(
                    resourceUri: ContractCoverageUi::URI,
                    visibility: [ToolVisibility::Model],
                ),
            ],
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$reports, 'appContextList'],
            name: 'bear_app_context_list',
            title: 'Find declared BEAR contexts',
            description: 'Find context candidates in saved Bootstrap and Injector entry points with source locations. '
                . 'This does not observe runtime usage or select a context. Inspect scanTruncated and unresolvedTotal; '
                . 'use the user-requested context for binding lookup, or clarify when candidates differ.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'contextPath' => self::pathSchema('Optional workspace-relative project context path.'),
                'limit' => self::limitSchema('Maximum contexts per page.', self::PROJECT_REPORT_MAX_ITEMS),
                'offset' => self::offsetSchema(),
            ]),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$reports, 'diBindingLookup'],
            name: 'bear_di_binding_lookup',
            title: 'Explain a context binding selection',
            description: 'Inspect source-derived binding selections, discarded declarations, and module import paths. '
                . 'The applicationContext is required and never guessed. Each item has a selectionStatus: '
                . 'source_selected; provisional (coverage.hasUnknowns is true, so an unknown elsewhere may change '
                . 'it); or branch_dependent, when the target is chosen by a condition the source cannot decide. '
                . 'A branch_dependent selected has no target: selected.branches lists every candidate target with '
                . 'when (condition_true or condition_false), and selected.condition gives the path, line, and the '
                . 'environment variable names the condition reads. Report every candidate; do not pick one. '
                . 'Empty results do not prove runtime unboundness. Instance values and environment values are '
                . 'never returned. This does not evaluate AOP applications.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(),
                'type' => ['type' => 'string', 'maxLength' => 2048,
                    'description' => 'Exact DI type; an empty string selects scalar bindings. Omit to list types.'],
                'name' => ['type' => 'string', 'maxLength' => 2048,
                    'description' => 'Exact qualifier; an empty string selects unqualified bindings.'],
                'contextPath' => self::pathSchema('Optional workspace-relative project context path.'),
                'limit' => self::limitSchema('Maximum bindings per page.', self::PROJECT_REPORT_MAX_ITEMS),
                'offset' => self::offsetSchema(),
                'overridesOnly' => ['type' => 'boolean', 'description' => 'Only keys with recorded binding conflicts.'],
                'resourcesOnly' => ['type' => 'boolean',
                    'description' => 'Only keys whose type or selected/discarded target is a known Resource subclass.'],
            ], ['applicationContext']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$reports, 'aopApplications'],
            name: 'bear_aop_applications',
            title: 'Inspect source-matched Resource AOP',
            description: 'List Resource methods and interceptor chains under an explicit context using the Ray.Aop '
                . 'PHP-attribute source matching model. Read status, unresolvedPointcuts and unknownTotal. '
                . 'This does not execute PHP, validate weaving or observe runtime applications. '
                . 'DI Resource replacements are followed only for source-selected class bindings.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(),
                'uri' => ['type' => 'string', 'maxLength' => 2048, 'description' => 'Exact Resource URI filter.'],
                'interceptor' => ['type' => 'string', 'maxLength' => 2048,
                    'description' => 'Exact interceptor FQCN among known matches; '
                        . 'inspect unresolvedPointcutTotal for omissions.'],
                'attribute' => ['type' => 'string', 'maxLength' => 2048,
                    'description' => 'Exact attribute FQCN referenced by a matching condition.'],
                'method' => ['type' => 'string', 'maxLength' => 255,
                    'description' => 'Exact public method filter; defaults to public on* Resource methods.'],
                'contextPath' => self::pathSchema('Optional workspace-relative project context path.'),
                'limit' => self::limitSchema('Maximum methods per page.', self::PROJECT_REPORT_MAX_ITEMS),
                'offset' => self::offsetSchema(),
                'detail' => ['type' => 'string', 'enum' => ['compact', 'full', 'shared'], 'default' => 'compact',
                    'description' => 'Compact omits matchers and module traversal paths; '
                        . 'shared also deduplicates chains via chainId.'],
                'includeUnknowns' => ['type' => 'boolean', 'default' => false,
                    'description' => 'Include unresolved details; counts and summaries are always returned.'],
            ], ['applicationContext']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$reports, 'attributeCatalog'],
            name: 'bear_attribute_catalog',
            title: 'List available PHP attribute definitions',
            description: 'Discover PHP attribute definitions from Composer source maps, including unused definitions. '
                . 'Return targets, constructor parameter signatures, source docblocks and locations. '
                . 'With an explicit context, include AOP condition references and interceptor invoke locations. '
                . 'References are not proof of application. Inspect scanTruncated and unknownTotal. '
                . 'Default argument values are never returned; arbitrary framework consumers are not inferred.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(),
                'attribute' => ['type' => 'string', 'maxLength' => 2048,
                    'description' => 'Exact attribute FQCN filter.'],
                'contextPath' => self::pathSchema('Optional workspace-relative project context path.'),
                'limit' => self::limitSchema('Maximum definitions per page.', self::PROJECT_REPORT_MAX_ITEMS),
                'offset' => self::offsetSchema(),
            ]),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$reports, 'diModuleTreeRead'],
            name: 'bear_di_module_tree_read',
            title: 'Read declared module relationships',
            description: 'Read either a bounded workspace Module map or one context source graph. '
                . 'Without applicationContext, output is capped at 300 nodes and 1,200 edges. '
                . 'Nodes include direct declaration counts and locations. '
                . 'Vendor expansion, dynamic edges and binding precedence are not evaluated. '
                . 'Use bear_di_module_declarations to inspect one Module and bear_di_binding_lookup for selections.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(),
            ]),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$reports, 'diModuleDeclarations'],
            name: 'bear_di_module_declarations',
            title: 'Inspect declarations in one Module',
            description: 'Read direct bind() and interceptor declarations for one exact Module FQCN. '
                . 'Without applicationContext this is only a saved-source view. With a context, '
                . 'source-graph membership is added; it does not establish a runtime winner. '
                . 'not_observed_in_workspace_graph does not prove exclusion. Bindings and pointcuts '
                . 'are separate lists, and either may stop early at the page size budget. To read both '
                . 'completely, pass bindingsOffset and pointcutsOffset and advance each by the number '
                . 'of items that list returned while it is truncated. '
                . 'Use bear_di_binding_lookup for context binding selections. Values are not returned, '
                . 'and vendor Modules or dynamic edges are not expanded.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'module' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 2048,
                    'description' => 'Exact Module class FQCN.'],
                'applicationContext' => self::applicationContextSchema(),
                'contextPath' => self::pathSchema('Optional workspace-relative project context path.'),
                'limit' => self::limitSchema('Maximum declarations per category page.', self::PROJECT_REPORT_MAX_ITEMS),
                'offset' => self::offsetSchema(),
                'bindingsOffset' => [
                    ...self::offsetSchema(),
                    'description' => 'Offset of the bindings list; defaults to offset.',
                ],
                'pointcutsOffset' => [
                    ...self::offsetSchema(),
                    'description' => 'Offset of the pointcuts list; defaults to offset.',
                ],
            ], ['module']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$reports, 'diBindings'],
            name: 'bear_di_bindings',
            title: 'Inspect Ray.Di binding declarations',
            description: 'Inventory direct static bind-to declarations from saved Ray.Di module source. '
                . 'This is declaration evidence, not an active application context or winning runtime binding. '
                . 'Dynamic and unsupported chains remain visible as reasoned unresolved items.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'type' => [
                    'type' => 'string',
                    'maxLength' => 2048,
                    'description' => 'Optional exact source type filter, without a required leading backslash.',
                ],
                'limit' => self::limitSchema(
                    'Maximum number of binding declarations per page (byte budget may return fewer).',
                    self::PROJECT_REPORT_MAX_ITEMS,
                ),
                'offset' => self::offsetSchema(),
            ]),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$reports, 'aopPointcuts'],
            name: 'bear_aop_pointcuts',
            title: 'Inspect Ray.Aop pointcut declarations',
            description: 'Inventory static interceptor declarations and matcher syntax trees from saved module source. '
                . 'This does not evaluate matchers or claim that interception is active or woven at runtime. '
                . 'Dynamic and unsupported arguments remain visible as reasoned unresolved items.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'interceptor' => [
                    'type' => 'string',
                    'maxLength' => 2048,
                    'description' => 'Optional exact interceptor class filter, without a required leading backslash.',
                ],
                'limit' => self::limitSchema(
                    'Maximum number of pointcut declarations per page (byte budget may return fewer).',
                    self::PROJECT_REPORT_MAX_ITEMS,
                ),
                'offset' => self::offsetSchema(),
            ]),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'resourceList'],
            name: 'bear_resource_list',
            title: 'List BEAR Resources',
            description: 'List deterministic Resource URI candidates in stable bounded pages.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'scheme' => [
                    'type' => 'string',
                    'enum' => ['app', 'page'],
                    'description' => 'Optional Resource URI scheme filter.',
                ],
                'prefix' => [
                    'type' => 'string',
                    'maxLength' => 2048,
                    'description' => 'Optional URI path prefix without the scheme.',
                ],
                'limit' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'description' => 'Maximum number of items to return in this page.',
                ],
                'offset' => self::offsetSchema(),
            ]),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'resourceDescribe'],
            name: 'bear_resource_describe',
            title: 'Describe a BEAR Resource',
            description: 'Resolve a Resource URI and return methods, Link/Embed relations, templates, and schemas. '
                . 'Each method has responseBody with the top-level body key names (not values) when the '
                . 'source proves them: one literal-keyed $this->body = [...] assignment, later literal key '
                . 'additions, and early-exit guards (if without else ending in return $this), which are listed '
                . 'in earlyExits; names are for the path that reaches the end. if, loop, switch and try '
                . 'statements that never touch $this->body, call no $this method and do not return, throw or '
                . 'exit are stepped over. Other control flow, helper calls as statements and dynamic keys give '
                . 'status unsupported with a reason; many real methods are unsupported. #[Embed] keys are '
                . 'added before the method runs; embedReplacements lists full '
                . 'body assignments that drop them. If the class docblock declares the body (@property '
                . 'array{...} $body), declaredBody lists its variants with keys and types as written (not '
                . 'resolved); responseBody.declaredVariant and earlyExits[].declaredVariant give the index of '
                . 'the variant the proven names fit, or "none" (the docblock may be out of date). The '
                . 'declaration never changes names. When names are proven, responseBody.inferredTypes (source '
                . 'phpactor) gives each value\'s inferred type, a kind (scalar, array, iterable: an array or '
                . 'Traversable, object, null, union, unknown) and classes: every class the type mentions, '
                . 'nested ones included, so entities or '
                . 'pagers inside arrays show up. It is inference, not proof, and can be narrower or wider than '
                . 'what runs; a value that reads a variable an earlier loop writes is unknown. When the Qiq '
                . 'template directory is known only at runtime, the Qiq template is left out of templates and '
                . 'templatesUnresolved lists qiq. Relations and Resource calls carry a 1-based line. A Link '
                . 'or Embed whose src, href or rel is an expression of constants, such as self::BASE . '
                . '\'/item\', is evaluated from source without running the application (resolvedFrom: '
                . 'constant_expression, template). One that cannot be evaluated, such as $base . \'/item\', is '
                . 'not in relationsOut: relationsOutCoverage.unresolved lists it with the expression, a '
                . 'reason, a detail and the line, and unresolvedTotal counts it. A method the Resource does not '
                . 'redeclare is the nearest parent\'s: methods and relations say where they are written '
                . '(sourcePath, declaringClass, line), and methodsIncomplete {reason, name} says why a parent '
                . 'or trait could not be read, so a method not listed may still exist. A class attribute whose '
                . 'class extends AbstractResourceLayout is returned as layout, and its parts are relations of '
                . 'onGet with origin layout; layout.problems and classAttributesNotRead report what could not '
                . 'be settled.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(self::URI_RESOLUTION),
                'uri' => self::uriSchema(),
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
                'incomingLimit' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'description' => 'Maximum incoming relations to return.',
                ],
            ], ['uri']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'resourceAttributes'],
            name: 'bear_resource_attributes',
            title: 'Describe BEAR Resource attributes',
            description: 'Return allowlisted class and Resource-method attributes, including NoHttpCache, '
                . 'RefreshCache, DependsOn and PurgeAll, with bounded static arguments. Each attribute says '
                . 'where it is written (file, line, declaringClass; byteRange is an offset in that file). '
                . 'They are declarations as written, not effects. Dynamic expressions are marked dynamic '
                . 'without a value; a src, href or uri written as an expression of constants stays dynamic and '
                . 'also carries evaluated and expression. Only arguments written in source are returned; '
                . 'omitted constructor defaults are not expanded. A DependsOn on an onGet the Resource '
                . 'overrides has origin overridden. A layout the Resource declares is returned as layout.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(self::URI_RESOLUTION),
                'resourceUri' => self::uriSchema(),
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
            ], ['resourceUri']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'resourceAttributeIndex'],
            name: 'bear_resource_attribute_index',
            title: 'Index BEAR Resource attributes',
            description: 'List paginated Resource attribute facts with an independent semantic status per Resource. '
                . 'Only arguments written in source are returned; omitted constructor defaults are not expanded. '
                . 'Attributes carry file, line and declaringClass as bear_resource_attributes does; a Resource '
                . 'with a layout has layout without its parts (partCount).',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'scheme' => [
                    'type' => 'string',
                    'enum' => ['app', 'page'],
                    'description' => 'Optional Resource URI scheme filter.',
                ],
                'prefix' => [
                    'type' => 'string',
                    'maxLength' => 2048,
                    'description' => 'Optional URI path prefix without the scheme.',
                ],
                'limit' => self::limitSchema('Maximum number of Resources to inspect.'),
                'offset' => self::offsetSchema(),
                'provenanceDetail' => ['type' => 'string', 'enum' => ['full', 'summary'],
                    'description' => 'Full evidence by default; summary omits entries and retains counts/freshness.'],
            ]),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'contractCompare'],
            name: 'bear_contract_compare',
            title: 'Compare BEAR contract surfaces',
            description: 'Compare exact name presence across a Resource request surface, JSON Schema, and ALPS. '
                . 'This does not claim type, meaning, or behavioral compatibility.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(self::URI_RESOLUTION),
                'resourceUri' => self::uriSchema(),
                'method' => self::identifierSchema('Exact Resource method name such as onGet or onPost.'),
                'schemaKind' => [
                    'type' => 'string',
                    'enum' => ['request', 'response'],
                    'description' => 'Contract surface to compare.',
                ],
                'descriptorId' => self::identifierSchema('Optional explicit ALPS descriptor ID override.'),
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
            ], ['resourceUri']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'schemaLookup'],
            name: 'bear_schema_lookup',
            title: 'Describe a Resource schema',
            description: 'Return bounded request or response JSON Schema facts for a Resource URI; '
                . 'raw JSON is never returned.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(self::URI_RESOLUTION),
                'resourceUri' => self::uriSchema(),
                'kind' => [
                    'type' => 'string',
                    'enum' => ['request', 'response'],
                    'description' => 'Schema kind. Method attributes take precedence over convention discovery.',
                ],
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
                'method' => ['type' => 'string', 'maxLength' => 255,
                    'description' => 'Optional exact method, e.g. onGet; omitted selection may be ambiguous.'],
            ], ['resourceUri']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'routeLookup'],
            name: 'bear_route_lookup',
            title: 'Resolve a BEAR route',
            description: 'Resolve a route name, or use input:path for static exact URL-path declarations. '
                . 'canonicalUri is derived from the class; runtime URI rewriting is not evaluated.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'route' => self::identifierSchema('Route name, or URL path without query/host with input:path.'),
                'input' => ['type' => 'string', 'enum' => ['name', 'path']],
                'httpMethod' => [
                    'type' => 'string', 'enum' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                    'description' => 'Optional path-mode filter; omitted preserves all declared method candidates.'],
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
            ], ['route']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'sqlLookup'],
            name: 'bear_sql_lookup',
            title: 'Resolve a BEAR SQL query',
            description: 'Resolve a static BEAR SQL query ID to its workspace-relative SQL file '
                . 'without returning SQL text.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'queryId' => self::identifierSchema('Static DbQuery or @Query identifier.'),
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
            ], ['queryId']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'templateLookup'],
            name: 'bear_template_lookup',
            title: 'Resolve a BEAR template reference',
            description: 'Resolve one explicit Twig or Qiq template name; relative Qiq names require contextPath.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'engine' => self::templateEngineSchema(),
                'name' => self::identifierSchema('Static template name supported by the BEAR extension.'),
                'contextPath' => self::pathSchema('Optional workspace-relative source template path.'),
            ], ['engine', 'name']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'templateForResource'],
            name: 'bear_template_for_resource',
            title: 'Resolve a Resource template',
            description: 'Resolve a convention-based Twig or Qiq template for a BEAR Resource URI. Qiq templates '
                . 'are looked up in the directory the application gives QiqModule, read from its DI modules '
                . 'without running them, or var/qiq/template when none is given; a directory known only at '
                . 'runtime gives unsupported. When the Resource exists but no template does, not_found has no '
                . 'success data and includes the Resource and searched paths in partial.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(
                    self::URI_RESOLUTION . ' It also selects the Qiq template directory.',
                ),
                'resourceUri' => self::uriSchema(),
                'engine' => self::templateEngineSchema(),
                'includeDependencies' => ['type' => 'boolean',
                    'description' => 'Opt in to a bounded Twig source dependency graph, including local conditions '
                        . 'and separate Resource calls. This is not a runtime render trace.'],
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
            ], ['resourceUri', 'engine']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'alpsDescriptorLookup'],
            name: 'bear_alps_descriptor_lookup',
            title: 'Describe an ALPS descriptor',
            description: 'Describe an explicit descriptor and its local relationships in the JSON ALPS profile '
                . 'selected by apidoc.xml.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'descriptorId' => self::identifierSchema('Exact ALPS descriptor ID.'),
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
            ], ['descriptorId']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'resourceReferences'],
            name: 'bear_resource_references',
            title: 'Find BEAR Resource references',
            description: 'Find bounded, deterministic static URI and Route references to a Resource. Only '
                . 'URIs written as one string literal are found, not ones built from constants; '
                . 'bear_resource_incoming_relations lists Link and Embed targets that cannot be read.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(self::URI_RESOLUTION),
                'resourceUri' => self::uriSchema(),
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
                'limit' => self::limitSchema('Maximum number of references to return.'),
            ], ['resourceUri']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'resourceIncomingRelations'],
            name: 'bear_resource_incoming_relations',
            title: 'Find incoming BEAR Resource relations',
            description: 'Find bounded, deterministic Link and Embed relations targeting a Resource, '
                . 'including the parts of a layout (origin layout) and ones written as an expression of '
                . 'constants. Links and embeds anywhere in the project whose target cannot be read are '
                . 'listed in unresolved (unresolvedTotal, unresolvedTruncated) because any of them may '
                . 'point here; total is a lower bound when unresolvedTotal is not 0.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(self::URI_RESOLUTION),
                'resourceUri' => self::uriSchema(),
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
                'limit' => self::limitSchema('Maximum number of incoming relations to return.'),
            ], ['resourceUri']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$tools, 'resourceFollowLinks'],
            name: 'bear_resource_follow_links',
            title: 'Follow a #link= URI chain',
            description: 'Follow a #link= URI chain (a story or link URI) from source, without running the '
                . 'application. Use it before running tests on a story URI, to see which #[Link] each hop '
                . 'uses, and to find where a chain breaks (missing_rel, no_method, unresolved_href, '
                . 'redirect_without_location, redirects_again). walks.default follows BEAR.Resource\'s Linker; '
                . 'walks.declared follows BEAR.DevTools\' DeclaredMethodLinker, the one story tests use; '
                . 'divergesAt is the first hop where they differ. Set linker to read only one. A hop or end '
                . 'that is needs_runtime or ambiguous is not decidable statically: the candidates are listed, '
                . 'none is chosen. inferred: next_rel marks a guess (the one candidate that declares the next '
                . 'rel), so the runtime may take another.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'applicationContext' => self::applicationContextSchema(self::URI_RESOLUTION),
                'uri' => [
                    'type' => 'string',
                    'maxLength' => 2048,
                    'pattern' => '^(app|page)://',
                    'description' => 'Root Resource URI with a #link= fragment, as written in code or a test, '
                        . 'such as page://self/#link=self:goContactForm,self:doSubmitContact{?form*}.',
                ],
                'contextPath' => self::pathSchema('Optional workspace-relative context path.'),
                'method' => [
                    'type' => 'string',
                    'enum' => ['get', 'post', 'put', 'patch', 'delete', 'head', 'options'],
                    'description' => 'HTTP method of the root request; get when omitted.',
                ],
                'linker' => [
                    'type' => 'string',
                    'enum' => ['default', 'declared'],
                    'description' => 'Read only that linker\'s walk; both when omitted.',
                ],
            ], ['uri']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$lspTools, 'definition'],
            name: 'lsp_definition',
            title: 'Go to definition with Phpactor',
            description: 'Run standard textDocument/definition at a position in a saved workspace file.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'path' => self::documentPathSchema(),
                'line' => self::lineSchema(),
                'character' => self::characterSchema(),
                'limit' => self::limitSchema('Maximum workspace locations to return.'),
            ], ['path', 'line', 'character']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$lspTools, 'typeDefinition'],
            name: 'lsp_type_definition',
            title: 'Go to type definition with Phpactor',
            description: 'Run standard textDocument/typeDefinition at a position in a saved workspace file.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'path' => self::documentPathSchema(),
                'line' => self::lineSchema(),
                'character' => self::characterSchema(),
                'limit' => self::limitSchema('Maximum workspace locations to return.'),
            ], ['path', 'line', 'character']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$lspTools, 'references'],
            name: 'lsp_references',
            title: 'Find references with Phpactor',
            description: 'Run standard textDocument/references at a position in a saved workspace file.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'path' => self::documentPathSchema(),
                'line' => self::lineSchema(),
                'character' => self::characterSchema(),
                'includeDeclaration' => [
                    'type' => 'boolean',
                    'description' => 'Whether the declaration should be included in the standard LSP result.',
                ],
                'limit' => self::limitSchema('Maximum workspace locations to return.'),
            ], ['path', 'line', 'character']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$lspTools, 'hover'],
            name: 'lsp_hover',
            title: 'Inspect hover information with Phpactor',
            description: 'Run standard textDocument/hover at a position in a saved workspace file.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'path' => self::documentPathSchema(),
                'line' => self::lineSchema(),
                'character' => self::characterSchema(),
            ], ['path', 'line', 'character']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$lspTools, 'completion'],
            name: 'lsp_completion',
            title: 'Complete with Phpactor',
            description: 'Run standard textDocument/completion at a position in a saved workspace file.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'path' => self::documentPathSchema(),
                'line' => self::lineSchema(),
                'character' => self::characterSchema(),
                'limit' => self::limitSchema('Maximum completion items to return.'),
            ], ['path', 'line', 'character']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$lspTools, 'documentSymbols'],
            name: 'lsp_document_symbols',
            title: 'List document symbols with Phpactor',
            description: 'Run standard textDocument/documentSymbol for a saved workspace file.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'path' => self::documentPathSchema(),
                'limit' => self::limitSchema('Maximum document symbols to return.'),
            ], ['path']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$lspTools, 'documentLinks'],
            name: 'lsp_document_links',
            title: 'List document links with Phpactor',
            description: 'Run standard textDocument/documentLink and return only targets in the configured workspace.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'path' => self::documentPathSchema(),
                'limit' => self::limitSchema('Maximum resolved document links to return.'),
            ], ['path']),
            outputSchema: self::envelopeSchema(),
        );
        $builder->addTool(
            [$lspTools, 'workspaceSymbols'],
            name: 'lsp_workspace_symbols',
            title: 'Search workspace symbols with Phpactor',
            description: 'Search Phpactor\'s workspace index for class, function, and constant records in the '
                . 'configured workspace. Methods are excluded, index freshness is unknown, and an empty result '
                . 'is not proof that a saved symbol does not exist.',
            annotations: $annotations,
            inputSchema: self::objectSchema([
                'query' => [
                    'type' => 'string',
                    'maxLength' => 512,
                    'description' => 'Symbol query. An empty query requests the server default inventory.',
                ],
                'limit' => self::limitSchema('Maximum workspace symbols to return.'),
            ]),
            outputSchema: self::envelopeSchema(),
        );

        return $builder->build();
    }

    /** @return array<string,mixed> */
    private static function applicationContextSchema(string $effect = ''): array
    {
        return [
            'type' => 'string',
            'maxLength' => 2048,
            'pattern' => '^[A-Za-z0-9_]+(?:-[A-Za-z0-9_]+)*$',
            'description' => 'Explicit BEAR context, such as prod-html-app. List the candidates with '
                . 'bear_app_context_list first; do not infer it from candidate order.' . $effect,
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $properties
     * @param list<string> $required
     * @return array<string, mixed>
     */
    private static function objectSchema(array $properties, array $required = []): array
    {
        $schema = [
            'type' => 'object',
            'properties' => $properties,
            'additionalProperties' => false,
        ];
        if ($required !== []) {
            $schema['required'] = $required;
        }

        return $schema;
    }

    /** @return array<string, mixed> */
    private static function pathSchema(string $description): array
    {
        return [
            'type' => 'string',
            'maxLength' => 4096,
            'description' => $description,
        ];
    }

    /** @return array<string, mixed> */
    private static function uriSchema(): array
    {
        return [
            'type' => 'string',
            'maxLength' => 2048,
            'pattern' => '^(app|page)://',
            'description' => 'BEAR Resource URI.',
        ];
    }

    /** @return array<string, mixed> */
    private static function documentPathSchema(): array
    {
        return [
            'type' => 'string',
            'minLength' => 1,
            'maxLength' => 4096,
            'description' => 'Workspace-relative path to a saved document.',
        ];
    }

    /** @return array<string, mixed> */
    private static function lineSchema(): array
    {
        return [
            'type' => 'integer',
            'minimum' => 0,
            'description' => 'Zero-based LSP line number.',
        ];
    }

    /** @return array<string, mixed> */
    private static function characterSchema(): array
    {
        return [
            'type' => 'integer',
            'minimum' => 0,
            'description' => 'Zero-based UTF-16 LSP character offset.',
        ];
    }

    /** @return array<string, mixed> */
    private static function identifierSchema(string $description): array
    {
        return [
            'type' => 'string',
            'minLength' => 1,
            'maxLength' => 2048,
            'description' => $description,
        ];
    }

    /** @return array<string, mixed> */
    private static function templateEngineSchema(): array
    {
        return [
            'type' => 'string',
            'enum' => ['twig', 'qiq'],
            'description' => 'Template engine.',
        ];
    }

    /** @return array<string, mixed> */
    private static function limitSchema(string $description, int $maximum = 200): array
    {
        return [
            'type' => 'integer',
            'minimum' => 1,
            'maximum' => $maximum,
            'description' => $description,
        ];
    }

    /** @return array<string, mixed> */
    private static function offsetSchema(): array
    {
        return [
            'type' => 'integer',
            'minimum' => 0,
            'description' => 'Zero-based offset in the stable result ordering.',
        ];
    }

    /** @return array<string, mixed> */
    private static function envelopeSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['status', 'candidates', 'provenance'],
            'properties' => [
                'status' => [
                    'type' => 'string',
                    'enum' => [
                        'ok',
                        'not_found',
                        'ambiguous',
                        'invalid_input',
                        'unsupported',
                        'parse_error',
                        'engine_unavailable',
                        'outside_workspace',
                        'timeout',
                    ],
                ],
                'data' => ['type' => ['object', 'null']],
                'partial' => [
                    'type' => ['object', 'null'],
                    'description' => 'Optional facts proven by a failed semantic query; status remains authoritative.',
                ],
                'candidates' => ['type' => 'array'],
                'provenance' => ['type' => 'array'],
                'error' => ['type' => 'object'],
            ],
            'additionalProperties' => true,
        ];
    }
}
