# Use cases

The BEAR.Sunday MCP server gives an AI client structured facts about one saved
workspace. It complements text search: use semantic tools first for supported BEAR
concepts, then inspect the returned files or fall back to search for code outside the
semantic model. For when to use `qr-graph` or the Semantic Log instead, see
[Choosing between three tools](choosing-a-tool.md).

## Why this is different from grep

| Question | Text search | Semantic MCP result |
|---|---|---|
| What is statically inconsistent across the project? | Many independent searches with no coverage signal | Bounded diagnostics with scan counts, truncation, and skipped checks |
| Where are JSON Schema or ALPS contracts not adopted yet? | Attribute and convention searches with no applicability or completeness signal | Per-method surface states and a bounded project summary |
| What is selected for a type or Resource under an explicit context? | Manually trace Module and attribute fragments with no clear path or uncertainty summary | Source-derived binding selections and discarded candidates, plus source-matched Resource AOP candidates with evidence locations |
| What implements a Resource URI? | Matching string or class fragments | Normalized URI, FQN, and workspace-relative path |
| What is the Resource interface? | Separate searches for `on*` methods | Public `on*` methods and declared parameter types |
| Where is the Resource used? | Every matching string | Static references that resolve to the same canonical Resource |
| Who links to or embeds it? | Attribute text requiring manual interpretation | Typed incoming and outgoing Link/Embed relations |
| What file implements a route, SQL ID, or template? | Candidate text matches | A resolved target or an explicit semantic failure status |
| What does an ALPS descriptor relate to? | JSON text matches | Explicit local descriptor relationships |
| Which cache or Resource attributes are present? | Short-name matches, aliases, comments, and dynamic values mixed together | FQN-allowlisted class/method facts with typed static arguments and explicit `dynamic` markers |
| Did Resource, Schema, and ALPS names drift? | Separate searches and manual set comparison | Per-surface status plus a deterministic presence matrix |

The server does not claim that every search problem is semantic. Comments, arbitrary
configuration, unsupported framework extensions, and dynamically constructed values still
require source inspection or text search.

## 1. Audit project-wide static inconsistencies

Ask:

```text
Audit this project for statically provable inconsistencies. Separate findings from checks
that were skipped or truncated.
```

Use `bear_project_diagnostics`, then inspect `total`, `offset`, `truncated`, `scannedFiles`,
`scannedResources`, `resourceScanTruncated`, and `skippedChecks` before interpreting the
items. The outer query remains `ok` when an individual saved file or explicit reference is
broken; those failures are diagnostic items. Findings are static evidence, not runtime or
architectural judgments. A small initial `limit` (for example 20) is useful for an overview;
the scan count and `total` still cover the whole project. For a complete audit, continue
with the next `offset` until `truncated` is false, advancing by the returned item count.

## 2. Plan JSON Schema and ALPS adoption

Ask:

```text
Show the project's contract coverage. Separate absent adoption opportunities from dynamic or
unresolved declarations, and suggest a small first batch without treating gaps as errors.
```

Use `bear_contract_coverage` with `gapsOnly: true` and a small initial `limit` (for example 20),
then inspect `total`, `matchingTotal`,
`offset`, `truncated`, `scannedResources`, `analyzedResources`, and `resourceScanTruncated`.
Optionally select `scheme: "page"` or `"app"` before pagination; `summary.schemes`
still counts the complete project. These are URI families, not proven HTML/JSON
representations or public/private exposure. An `absent` surface is not a requirement
violation; choose which boundaries merit a contract using project context.
The `summary` is computed across all analyzed methods regardless of page size or `gapsOnly`.
Fetch more pages when the question needs more individual methods; for a complete list,
continue with the next `offset` while `truncated` is true, advancing by the returned item count.
Each Resource method reports request Schema,
response Schema, and ALPS states as `available`, `absent`, `dynamic`, `unresolved`, or
`not_applicable`. In the UI, request-Schema `not_applicable` is labelled “No request fields”.
`covered` only means every applicable surface is statically available; it is
not a code-quality score. Prefer `absent` surfaces as adoption candidates, inspect source for
`dynamic`, and resolve explicit broken references reported as `unresolved` before generating
new artifacts. Do not bulk-generate placeholders to raise `coveredMethods`; select one coherent
Resource workflow and follow the project's existing Schema and ALPS conventions.

An MCP Apps-compatible host can render the same result as an interactive, read-only view. Its
summary bars and table filters are presentation of the existing `structuredContent`, not a second
coverage calculation. `absent` remains an optional adoption opportunity rather than an error,
while `resourceScanTruncated` and result truncation are shown as incomplete-coverage warnings.
Select a Resource method to inspect its three surface facts. The source action sends the
workspace-relative path to the host assistant via `ui/message`; whether that opens an editor is
host-dependent. Copying the path remains available when the host cannot handle that request.
Text-only hosts continue to receive the same semantic result.

## 3. Learn an unfamiliar project

Ask:

```text
Summarize this BEAR.Sunday project. List its Resource counts and the first Page and App
Resources, then describe the Resources that look like entry points.
```

Typical tool sequence:

1. `bear_project_info`
2. `bear_resource_list` with `scheme: page`
3. `bear_resource_list` with `scheme: app`
4. `bear_resource_describe` for selected URIs

This establishes the semantic protocol, advertised requests, project capabilities, Resource inventory,
methods, relations, templates, and schemas without executing the application.
Advance `offset` by the returned item count while a Resource list page reports
`truncated: true`; the 200-item maximum is a page-size bound, not an inventory cutoff.

## 4. Estimate the impact of changing a Resource

Ask:

```text
Before I change app://self/user, show its public methods, outgoing Link/Embed relations,
incoming relations, static references, templates, and schemas.
```

Typical tool sequence:

1. `bear_resource_describe`
2. `bear_resource_references`
3. `bear_resource_incoming_relations`

Use the returned paths and ranges to open only the relevant files. A bounded result reports
`total` and `truncated`; do not treat the returned page as the complete set when
`truncated` is true. When an incoming relation result has a non-zero `unresolvedTotal`, some
Link/Embed targets are expressions and `total` is a lower bound.

## 5. Trace a request surface

Ask one concrete question at a time:

```text
Resolve route /article/detail to its Page Resource.
Find the Twig template for page://self/article/detail.
Show the response schema for app://self/article.
Find the SQL file for query ID article_detail.
Describe the ALPS descriptor goArticle.
```

The corresponding tools are `bear_route_lookup`, `bear_template_for_resource`,
`bear_schema_lookup`, `bear_sql_lookup`, and `bear_alps_descriptor_lookup`.

Resolution is deliberately conservative. Dynamic expressions, custom loaders, external
ALPS links, and ambiguous conventions are not guessed.

## 6. Audit Resource attributes

Ask:

```text
Audit App Resources for Cacheable, NoHttpCache, Purge, PurgeAll, Refresh, RefreshCache,
DependsOn, Link, Embed, JsonSchema, and Alps attributes. Separate static arguments from dynamic
expressions and show per-file failures.
```

Use `bear_resource_attribute_index` for the bounded workspace view, then
`bear_resource_attributes` for one Resource. The index has `total`/`truncated` and an
independent `status` per Resource, so one malformed file does not erase facts from the
others. Only the documented FQNs are recognized; application PHP is never evaluated, and
only a `src`, `href`, `rel` or `uri` written as an expression of constants is evaluated, from
source (the argument stays `dynamic` and adds `evaluated`). Each attribute says where it is
written (`file`, `line`, `declaringClass`); a `#[DependsOn]` on an `onGet()` that the Resource
overrides has `origin: overridden`. A layout the Resource declares comes back as `layout`.
These are declarations, not effects: the tools report where `DependsOn`, `RefreshCache`,
`NoHttpCache` and the other attributes are declared, and do not judge whether a declaration
takes effect. Both tools return an explicit-only argument policy. An omitted attribute argument does
not mean that the constructor has no default, and installed-package defaults are not
expanded or guessed.

## 7. Inspect context-specific DI bindings and AOP candidates

Ask:

```text
List contexts declared in the startup source with locations. This application uses the App
context. For that explicit context, explain the source-derived binding selection and Module
path for a type, including conflicts and unknowns. Also show source-matched AOP candidates and
interceptor order for Resource methods, retaining unresolved pointcuts. Do not present source
analysis as an observation of runtime behavior.
```

Start with `bear_app_context_list` to see context candidates declared in startup code and their
source locations. Pass the user-selected context explicitly to `bear_di_binding_lookup` and
`bear_aop_applications`; when several candidates exist, do not choose one silently. Binding
lookup reports source-derived selected and discarded candidates and their composition paths.
A binding result is `provisional` when unknown conditions remain, and `branch_dependent` with
every candidate target and the condition's location when the target depends on a condition the
source cannot decide. AOP applications reports
interceptor candidates per Resource method and their order; inspect unresolved-pointcut and
unknown counts.

Use the returned paths, lines, and provenance to inspect the declarations. A dedicated screen
for browsing every Module is not required: `bear_di_module_tree_read` is available when a
relationship overview helps, and `bear_di_module_declarations` can inspect one known Module.
The Module map covers workspace Modules and does not expand vendor packages. Binding lookup can
follow source composition through installed dependencies. Both are analyses of saved source,
not observations of the running application. They cannot establish runtime binding winners,
evaluated pointcuts, or whether weaving occurred. For direct declaration inventories, the
existing `bear_di_bindings` and `bear_aop_pointcuts` tools remain available.

## 8. Catalog attribute definitions and AOP condition references

Ask:

```text
List PHP attribute definitions available in the project and installed dependencies, with
targets, constructor signatures, docs, and source locations. Under the App context, show AOP
condition attribute references too, but do not treat a reference as proof of application.
```

Use `bear_attribute_catalog` to discover definitions from Composer source maps. Supplying a
context adds AOP condition references. This catalog identifies definitions and references; it
does not prove an attribute was applied to a Resource or evaluated at runtime. Inspect
`total`, `scanTruncated`, `unknownTotal`, and pagination.

## 9. Compare contract name presence

Ask:

```text
For app://self/user onPost, compare request-name presence across Resource parameters,
the request JSON Schema, and its ALPS operation descriptor.
```

Use `bear_contract_compare` with `schemaKind: request`. Each surface reports its own
`status`, `subject`, and names. A comparison appears only when two or more surfaces are
available. Equal names are evidence of spelling presence only—not type, constraint,
meaning, or runtime compatibility. For response comparison the Resource body surface is
available only when the source proves a complete literal-key `$this->body` shape;
dynamic or conditional construction remains `unsupported`.

## 10. Navigate from an exact source position

When the client already knows a saved file and cursor position, use the standard LSP tools:

- `lsp_definition`
- `lsp_type_definition`
- `lsp_references`
- `lsp_hover`
- `lsp_completion`
- `lsp_document_links`
- `lsp_document_symbols`
- `lsp_workspace_symbols`

Line and character are zero-based. Character positions use the LSP UTF-16 convention.
Identifier-based BEAR tools are preferable when the client has a Resource URI or another
BEAR identifier but no reliable cursor position.

`lsp_workspace_symbols` is narrower than document symbols. Phpactor's workspace provider
returns indexed class, function, and constant records, not methods. Its index freshness is
reported as unknown, so an empty result is not proof of absence and a newly saved file may
not be indexed yet. For a known file, use `lsp_document_symbols`; for method discovery or
an inconclusive empty result, fall back to source search.

## 11. Validate an AI-generated change

The server never edits files, but it can verify that a saved change is visible through the
same semantic layer used by the IDE:

1. Generate or edit files with the normal coding workflow.
2. Save them.
3. Confirm the Resource appears in `bear_resource_list`.
4. Confirm its methods and relations with `bear_resource_describe`.
5. Re-read supported attributes with `bear_resource_attributes`.
6. Run `bear_contract_compare` for the changed request/response surface.
7. Resolve its schema and template.
8. Check references or document links from the call site.
9. Run the project's tests and static analysis separately.

This catches convention and resolution mistakes. It does not prove runtime behavior.

## 12. Inspect the keys and types a Resource puts in its body

Ask:

```text
Before I write the template for page://self/articleList, list the keys onGet puts in the
body and the type of each.
```

Typical tool sequence:

1. `bear_resource_describe`
2. If needed, open the entities listed in `classes` of `inferredTypes`

Result on BEAR.Kata (some items left out):

```json
"responseBody": {
  "status": "ok",
  "names": ["articles", "author", "category", "filter", "hasNext", "page", "perPage", "tag"],
  "declaredVariant": 0,
  "inferredTypes": {
    "source": "phpactor",
    "items": [
      {"name": "articles", "type": "array<int,BEAR\\Kata\\Entity\\Article>", "kind": "array",
       "classes": ["BEAR\\Kata\\Entity\\Article"]},
      {"name": "author", "type": "null|BEAR\\Kata\\Entity\\Author", "kind": "object",
       "classes": ["BEAR\\Kata\\Entity\\Author"]},
      {"name": "hasNext", "type": "bool", "kind": "scalar", "classes": []}
    ]
  }
}
```

How to read it:

- `names` holds only the keys the source proves. A method the source cannot prove returns
  `status: unsupported` with a `reason`. On BEAR.Kata, 39 of 61 methods are `ok` and 22 are
  `unsupported`; read the source for those.
- `inferredTypes` is Phpactor's inference, not proof. Open the entities in `classes` to see the
  properties a template can use.
- `declaredVariant` is the index of the shape in the class docblock's `@property array{...} $body`
  that fits the proven keys. `none` means the docblock may be out of date.
- Keys set by `#[Embed]` are lost when the method replaces `$this->body` as a whole. Such
  assignments are listed in `embedReplacements` with their line.

## 13. Trace which children a cached parent depends on

Ask:

```text
I am changing app://self/cache/author. List the parents that embed or link to it, and which
of them are cached.
```

Typical tool sequence:

1. `bear_resource_incoming_relations` for the child (Link/Embed pointing at it, including the
   parts a page embeds through its resource layout, which have `origin: layout`)
2. `bear_resource_attribute_index`, all pages (look for Resources whose
   `#[DependsOn(uri: ...)]` points at the child; the index cannot filter by attribute, so page
   until `truncated` is false; `DependsOn` does not appear in step 1, and step 3 finds it too if
   its `uri` is one string literal)
3. `bear_resource_references` for the child (URIs written as one string literal)
4. `bear_resource_attributes` for each parent found (cache attributes such as `#[Cacheable]`)
5. `bear_resource_attributes` for the child itself (`#[Link(rel: 'collection')]` on `onGet`;
   `#[Purge]`, `#[Refresh]` and `#[RefreshCache]` on its write methods)
6. `referencesOut` of `bear_resource_describe` for each parent (direct calls such as
   `$this->resource->get()`)

Result on BEAR.Kata (some items left out):

```json
{
  "items": [
    {"kind": "embed", "rel": "author", "sourceUri": "app://self/cache/authorProfile",
     "targetUri": "app://self/cache/author", "sourcePath": "src/Resource/App/Cache/AuthorProfile.php",
     "line": 38}
  ],
  "total": 1,
  "truncated": false,
  "unresolved": [],
  "unresolvedTotal": 0
}
```

The parent `app://self/cache/authorProfile` has `#[Cacheable]` on its class.

How to read it:

- Embed, `#[DependsOn]` and direct Resource client calls come back as separate answers. What
  comes back is what is declared where. Whether a child's change reaches the parent's cache is
  decided by the library's rules, and the server does not judge whether a declaration takes
  effect. For a direct call, look at the parent's `referencesOut` and check the source.
- In BEAR.QueryRepository 1.21 and later, an embedded (`#[Embed]`) child that ran with a body
  is a dependency of its parent, even without `#[Cacheable]`, an ETag or a Surrogate-Key on the
  child. The child's tags go into the parent's stored tags and Surrogate-Key, so a write to the
  child invalidates the parent. A donut hole on a `#[CacheableResponse]` or `#[DonutCache]`
  page has no body when it is stored, so this rule does not make it a dependency. Before 1.21
  the rule may not hold; check the installed version in `composer.lock`.
- As of 1.21, calling `CacheDependencyInterface::depends()` from a template no longer tags the stored
  template on `#[CacheableResponse]` and `#[DonutCache]` pages. Embed such parts at the top
  level of the body with `#[Embed]` instead.
- `#[DependsOn(uri: ..., key: ...)]` goes on `onGet()` and declares that a list depends on its
  rows. `key` names the body key that holds the rows. A `#[DependsOn]` on a class is not read in
  1.21 or 1.22. The index shows where it is declared, on the class or on a method. A Resource
  that overrides `onGet()` still has the `#[DependsOn]` of the `onGet()` it overrides, up the
  parent chain; those come back with `origin: overridden`.
  `bear_resource_incoming_relations` does not count `DependsOn` in `total`, so if you skip
  step 2 or stop while `truncated` is true, the list of parents is a lower bound.
- The child has declarations too. `#[Link(rel: 'collection', href: ...)]` on a row's `onGet`
  purges the list when the row is written. `#[Purge]`, `#[Refresh]` and `#[RefreshCache]` act
  only on `onPost`, `onPut`, `onPatch` and `onDelete`. A write to a Resource with no cache
  attribute invalidates that Resource's own key.
- When `unresolvedTotal` is not 0, the project has Link/Embed whose target is an expression,
  such as `src: $base . '/item'`. (A `src` written as an expression of constants, such as
  `self::BASE . '/item'`, is evaluated and is not in `unresolved`.) Any of them may point at this
  child, so `total` is a lower bound. Check the source from `expression` and `line` in `unresolved`.
- The server does not observe cache behavior. Headers added by interceptors or written by a
  parent class's `onGet`, and parts rendered from template helpers, are out of scope; read the
  source for those.

What a write or an invalidation actually reaches is not answered by BEAR MCP. Use the upstream
`qr-graph`. BEAR MCP reports where things are declared; `qr-graph` follows those declarations
statically to what they reach, including resource layouts (`AbstractResourceLayout`, `EMBED`).
BEAR MCP lists a layout's parts as relations (`origin: layout`) but does not follow what a write
reaches through them.

```bash
composer require --dev bear/query-repository-graph
vendor/bin/qr-graph impact app://self/cache/author --json
```

Add `--method=onPut` to name a write method. `dump` and `snapshot` are also available. If the
project commits a `qr-graph.snapshot.txt`, you can read that instead. `qr-graph` loads classes
through the application's autoloader. BEAR MCP does not run `qr-graph`. See the
[BEAR.QueryRepositoryGraph README](https://github.com/bearsunday/BEAR.QueryRepositoryGraph).

## 14. Follow a `#link=` URI before running the test

Ask:

```text
Can app://self/category?id=1#link=self:goCategoryList,self:goAuthor be followed to the end?
If it breaks, tell me where, and which rels are available there.
```

Pass the URI to `bear_resource_follow_links` as it is written.

Result on BEAR.Kata (`hops` and `end` of `walks.default`, some members omitted):

```json
{
  "hops": [
    {"index": 0, "rel": "goCategoryList", "status": "ok",
     "link": {"file": "src/Resource/App/Category.php", "line": 29, "href": "app://self/categories"}},
    {"index": 1, "rel": "goAuthor", "status": "missing_rel", "declaredRels": ["goCategory"]}
  ],
  "end": {"status": "stopped", "stoppedAt": 1, "reason": "missing_rel"}
}
```

It breaks at the second hop. `onGet` of `app://self/categories` declares no `goAuthor`; the only rel there is `goCategory`.
When it really runs, BEAR.Resource throws `LinkRelException` at the same place. With
`#link=self:goCategoryList,self:goCategory?id=1`, both hops are `ok` and the real request returns 200.

How to read it:

- `walks.default` follows BEAR.Resource's `Linker`; `walks.declared` follows the linker that story tests use. When they
  differ, `divergesAt` is the first hop where they do.
- `unresolved_href` means "the target could not be settled from the source", not "the chain is broken". The walk stops there
  when the `href` is not written as a string, or has a variable in its path, such as `app://self/author/{id}`. A variable that
  is only a query value, such as `app://self/author?id={authorId}`, is followed.
- `needs_runtime` and `ambiguous` also mean that the source alone does not settle it.
- To see how a chain was really followed, use the [Semantic Log](choosing-a-tool.md).

## 15. Interpret results safely

Every BEAR Semantic API result preserves the same envelope:

```json
{
  "status": "ok",
  "data": {},
  "candidates": [],
  "provenance": []
}
```

- `status` distinguishes success, absence, ambiguity, invalid input, parse errors, and an
  unavailable engine.
- `data` is present and non-null only for `status: ok`; null members are omitted on the
  stdio wire. An optional `partial` on a failure contains
  narrower facts proven before that failure and must not be treated as success. A missing
  Resource template can preserve the resolved Resource and searched paths this way.
- `candidates` preserves bounded alternatives instead of selecting one by guesswork.
- `provenance` identifies saved workspace files and ranges that support the result.
- Paths are workspace-relative. The adapter does not expose files outside its fixed root.
- What the source cannot settle is reported, not dropped. For example, a Link/Embed whose
  target is an expression is listed in `relationsOutCoverage.unresolved` with the expression and
  the line.

An empty list is not always equivalent to "the concept does not exist." Check `status`,
capabilities, `available`, and `truncated` before drawing a conclusion.

## Boundaries

The MCP server is read-only and operates on saved files. It does not:

- execute the BEAR application or arbitrary PHP;
- render templates;
- edit or generate code;
- run Composer, tests, migrations, or deployment checks;
- resolve dynamic expressions by guessing;
- inspect runtime cache behavior;
- replace general source search for unsupported concepts.

Those activities belong to an agent workflow or a specialized runtime evidence provider.
