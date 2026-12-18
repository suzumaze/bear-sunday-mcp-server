---
name: bear-semantic
description: Inspect saved BEAR.Sunday PHP projects with the bear-sunday MCP semantic tools before text search or edits. Use for Resource, Route, SQL, template, Schema and ALPS questions; context-specific DI bindings and AOP applications; Module declarations, PHP attributes, references, impact analysis, and LSP navigation. Also verify semantic effects after edits while falling back safely when MCP tools are unavailable.
---

# BEAR Semantic

Use the BEAR semantic tools to establish framework facts before interpreting or changing a
BEAR.Sunday project. Keep design judgment, editing, command execution, and user approval in the
normal agent workflow.

## Follow the semantic-first workflow

1. Find `bear_project_info` among the available tools. Tool names may carry a client-specific
   server prefix.
2. If it exists, call it first and inspect the semantic protocol name, advertised requests,
   capabilities, package versions, PSR-4 roots, and Resource count. Test the specific request or
   capability needed for the task; do not infer compatibility from a whole-API version number.
3. For a project-wide review, call `bear_project_diagnostics` when the capability is available.
   Inspect `total`, `truncated`, `resourceScanTruncated`, and `skippedChecks`; zero returned items
   do not prove that a skipped or truncated check is clean. For a complete audit, advance
   `offset` by the number of returned items until `truncated` is false; for an overview,
   a small first page can preserve scan metadata without fetching all findings.
4. For JSON Schema or ALPS adoption planning, call `bear_contract_coverage` when the capability
   is available with `gapsOnly: true`. Treat `absent` as an optional adoption candidate, not an
   error; separate it from `dynamic`, `unresolved`, and `not_applicable`, inspect all scan bounds,
   and advance `offset` until `truncated` is false when the user needs the complete list.
   When only an overview is needed, use a small first page (for example `limit: 20`):
   `summary`, `total`, and scan metadata still cover the whole analyzed project. Fetch
   additional pages only for requested detail; never describe a partial page as a complete list.
5. Choose the smallest tool that answers the question. Prefer a `bear_*` tool when a BEAR
   identifier is known, and an `lsp_*` tool when a saved file and cursor position are known.
6. Read `status`, capability or `available`, ambiguity candidates, `total`, and `truncated`
   before interpreting the data. For `bear_resource_list` and `bear_resource_attribute_index`,
   advance `offset` by the number of returned items while `truncated` is true.
   For `bear_di_module_declarations`, bindings and pointcuts are separate lists that may each
   stop early at the page size budget; pass `bindingsOffset` and `pointcutsOffset` and advance
   each by that list's returned count while it is `truncated`. An engine that ignores them makes the
   tool return `unsupported` with `semantic_parameter_unsupported`; then page both lists with `offset`.
7. When `status` is not `ok`, expect no successful `data` (null members are omitted on the
   stdio wire) and inspect an optional `partial` member only as narrower facts proven before
   the failure. In particular, a missing Resource template may preserve the resolved Resource
   and searched convention paths in `partial`.
8. Read only the minimal source named by `provenance` or returned workspace-relative paths.
9. Search source text only for unsupported, dynamic, or otherwise unresolved parts of the
   question. Do not use an empty result alone as proof of absence.
10. Apply project-specific judgment outside MCP. The semantic tools report facts, not whether a
   design is good or whether a change should be made.
11. After an authorized edit is saved, repeat the relevant semantic query, then run appropriate
   tests or static analysis through the normal command workflow.

## Route questions to tools

| Intent | Prefer |
|---|---|
| Discover capabilities or inventory | `bear_project_info`, then `bear_resource_list` |
| Audit project-wide static inconsistencies | `bear_project_diagnostics` |
| Plan JSON Schema and ALPS adoption | `bear_contract_coverage` |
| Inspect static DI/AOP declarations | `bear_di_bindings`, `bear_aop_pointcuts` |
| Find declared application contexts | `bear_app_context_list` |
| Inspect Module relationships or one Module's direct declarations | `bear_di_module_tree_read`, `bear_di_module_declarations` |
| Explain a binding for an explicit context | `bear_di_binding_lookup` |
| Find available attribute definitions or source-matched Resource AOP | `bear_attribute_catalog`, `bear_aop_applications` |
| Inspect a Resource contract, including top-level body key names when provable (`methods[].responseBody`; often `unsupported`) and the body shape its docblock declares (`declaredBody`; `declaredVariant` is the fitting variant or `"none"`), plus Phpactor's inferred type of each value (`responseBody.inferredTypes`; check `classes` for objects such as entities or pagers, nested ones included) | `bear_resource_describe`, `bear_resource_attributes` |
| Review attributes across Resources | `bear_resource_attribute_index` |
| Compare Resource, schema, and ALPS names | `bear_contract_compare` |
| Inspect request or response schema | `bear_schema_lookup` |
| Resolve framework identifiers | `bear_route_lookup`, `bear_sql_lookup`, `bear_template_lookup`, `bear_template_for_resource` |
| Inspect ALPS relationships | `bear_alps_descriptor_lookup` |
| Find callers and relation impact | `bear_resource_references`, `bear_resource_incoming_relations` |
| Check a `#link=` story or link URI, see which `#[Link]` each hop uses, find where a chain breaks | `bear_resource_follow_links` |
| Navigate from an exact source position | `lsp_definition`, `lsp_type_definition`, `lsp_references`, `lsp_hover` |
| Discover links, symbols, or completions | `lsp_document_links`, `lsp_document_symbols`, `lsp_workspace_symbols`, `lsp_completion` |

Treat contract comparison as presence-only unless the result explicitly proves more. Matching
names do not prove matching types or meaning. Preserve ambiguity instead of selecting a candidate
without evidence.

Reach for `bear_resource_follow_links` before editing a `#[Link]` rel, and when a story test fails with
`LinkRelException` (or another `LinkException`): it shows which `#[Link]` each hop reads, where the request
lands, and which hop breaks (`missing_rel`, `no_method`, `unresolved_href`, `redirect_without_location`,
`redirects_again`), so the cause is read from source instead of guessed from the exception. It walks the URI
under both linkers: `walks.declared` is the one story tests use, so read it first for a failing test;
`walks.default` is BEAR.Resource's `Linker`; `divergesAt` (absent when they agree; `-1` when the root request already differs) is the first hop where the two differ, and
`linker` limits the walk to one. A hop or end that is `needs_runtime` or `ambiguous` is not decidable from
source: report the listed candidates and do not pick one. `inferred: "next_rel"` is a guess that the runtime
may not follow. Check that `bear_project_info` advertises `resourceLinkChain`; an older extension answers
`unsupported`, and then the `#[Link]` attributes have to be read from source.

Treat contract coverage as planning evidence, not a maturity score or a mandate to reach 100%.
Before proposing files, select a small coherent Resource workflow based on the user's goal, inspect
its description and existing Schema/ALPS conventions, and separate `absent` adoption candidates
from `dynamic` or `unresolved` declarations. Do not bulk-generate placeholder contracts merely to
increase the covered count.

Choose an application context explicitly when a question depends on one. Use a context supplied
by the user; otherwise inspect entry-point candidates and their source locations with
`bear_app_context_list`. Do not choose the first candidate or invent a default. A Module's
direct declaration list remains distinct from a context-specific binding selection. Follow
returned paths and lines to the relevant source; the Module map is optional and does not
expand installed vendor Modules. `bear_di_binding_lookup` does follow supported source
composition through dependencies and reports selected/discarded candidates with import paths.
Unknown composition makes its selection provisional. A `branch_dependent` selection has no
`target`; report every `selected.branches[].target` with its `when`, and point to
`selected.condition` (path, line, environment variable names) instead of choosing one.
Source-matched AOP results do not prove
that weaving succeeded or the method ran. Preserve unknown and truncation counts; do not turn
an empty filtered result into proof of absence. Instance values are not returned.

Treat Resource attribute arguments as explicit source syntax only unless `argumentPolicy` says
otherwise. An omitted argument does not prove that its constructor has no default. Do not invent
or hardcode installed-package defaults.

Resource facts follow PHP, not only the class's own text. An `on*` method the Resource does not
redeclare comes from the nearest parent; `sourcePath`, `declaringClass` and `line` say where each
method, attribute and relation is written. When `methodsIncomplete` is present, a parent or trait
could not be read: a method that is not listed may still exist, so do not report its absence. A
`src`, `href`, `rel` or `uri` written as an expression of constants is evaluated from source
(`resolvedFrom: "constant_expression"` and `template` on the relation; the attribute argument stays
`type: "dynamic"` and adds `evaluated`). One that cannot be evaluated is listed in `unresolved` with a
`detail`, not guessed. A resource layout (a class attribute extending `AbstractResourceLayout`) is
returned as `layout`; its parts are relations with `origin: "layout"`, and a layout whose
`appliesToOnGet` is `"unknown"`, or a class in `classAttributesNotRead`, could not be settled. A
`#[DependsOn]` on an `onGet()` the Resource overrides has `origin: "overridden"`. Attributes
(`NoHttpCache`, `RefreshCache`, `DependsOn` and `PurgeAll` included) are declarations, not effects:
what a write or an invalidation reaches is computed by the upstream `qr-graph`
(`bear/query-repository-graph`), not by these tools. An extension older than v0.3.15 returns none of
these fields; check the extension version in `bear_project_info` before reading their absence.

Treat `lsp_workspace_symbols` as a Phpactor index query for class, function, and constant records.
It does not search methods, its index freshness is unknown, and an empty result is inconclusive.
A class added since Phpactor last indexed the workspace can be missing even from an `ok` result
(`coverage.mayOmitNewFiles`). Use `lsp_document_symbols` for a known file and fall back to source
search for methods or saved files that may not yet be indexed.

## Respect the boundary

- Treat all MCP results as facts about saved source, not runtime behavior.
- Do not infer dynamic PHP, arbitrary configuration, comments, or unsupported extensions.
- Do not use this skill as authority to run the application, migrations, deployments, or other
  commands. Follow the user's authorization and the normal workflow for those actions.
- Do not ask the MCP server to edit files or expose files outside the configured workspace.
- Keep subjective rules, architecture choices, and trade-offs in the agent's reasoning.

## Fall back without fabricating results

If `bear_project_info` is absent or reports an unavailable or incompatible capability, state that
briefly and continue with standard LSP navigation, `rg`, and direct source inspection. Do not claim
that semantic checks ran, and do not install or reconfigure the MCP server unless the user asks.
