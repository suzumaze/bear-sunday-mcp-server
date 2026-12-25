# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

## [0.12.20] - 2026-12-24

- Bundles BEAR extension v0.3.16. `bear_resource_describe` is fast from the second call on in applications with more
  than 2,000 PHP files, and with `applicationContext` it finds the Qiq template through that context alone.
- `bear_resource_follow_links` follows an `href` with a variable in its query value, such as
  `app://self/author?id={authorId}`. It stopped there with `unresolved_href` before. A variable in the path still stops.
- `bear_resource_attributes`, `bear_resource_references`, `bear_resource_incoming_relations`,
  `bear_resource_follow_links` and `bear_template_for_resource` accept `applicationContext`. These and the tools that
  already accepted it with a Resource URI (`bear_resource_describe`, `bear_schema_lookup`, `bear_contract_compare`) then
  report in `coverage.uriResolution` whether that context finds Resources by BEAR's own rule. When the application binds
  its own rule, the answer is `application_defined` with the file and line; that PHP is not run or imitated, so the
  Resource found is an estimate. Answers without a context do not change. Needs an extension that advertises
  `uriResolutionContext`; the five tools answer `unsupported` to a context otherwise.
- Documentation: a page on choosing between BEAR MCP, `qr-graph` and the Semantic Log, a use case for
  `bear_resource_follow_links`, and the tool count corrected to 33.

## [0.12.19] - 2026-12-18

- Bundles BEAR extension v0.3.15, which reads Resources the way PHP and BEAR.QueryRepository 1.21 see them.
  No tool is added or changed in its input; the replies of `bear_resource_describe`,
  `bear_resource_attributes`, `bear_resource_attribute_index` and `bear_resource_incoming_relations`
  gain the fields below. An extension older than v0.3.15 returns none of them.
- `bear_resource_attributes` and `bear_resource_attribute_index` also return `NoHttpCache`,
  `RefreshCache`, `DependsOn` and `PurgeAll` (new in BEAR.QueryRepository 1.21), matched by fully qualified
  class name. They are declarations as written: a `#[Purge]` on a method that is not a write method, or
  a `#[DependsOn]` on a class, is reported but has no effect in 1.21 or 1.22. What a write invalidates is left
  to `qr-graph impact --json`. Each attribute now says where it is written (`file`, `line`,
  `declaringClass`; `byteRange` is an offset in that `file`), and each relation of
  `bear_resource_describe` carries its `declaringClass` next to `sourcePath` and `byteOffset`.
- Positional `#[Link]` and `#[Embed]` arguments are read for both constructor signatures of these attributes,
  before and from BEAR.Resource 1.36. With 1.36, `#[Embed('author', 'app://self/author')]` was read with the URI as `rel` and
  `src` reported as missing. The definition jump from an embedded template variable also reads
  positional `#[Embed]` arguments now.
- A class is found under every matching PSR-4 prefix of `composer.json`, longest first, and then through
  the maps Composer generates in `vendor/composer` (read as text, never run). A page whose parent sits
  under a shorter prefix than an `autoload-dev` entry is now recognised as a Resource, and a Resource
  using an injection trait from `vendor` is no longer reported with `methodsIncomplete: trait_not_read`.
- `bear_resource_describe` follows PHP for inherited methods. An `on*` method the Resource does not
  redeclare is the nearest parent's, with that method's attributes and relations, read up to
  `ResourceObject`; `sourcePath`, `declaringClass` and `line` point into the parent's file, and editing the
  parent refreshes the child. When a parent, a trait, or a trait's `as` / `insteadof` block cannot be
  read, the reply says why in `methodsIncomplete` (`{reason, name}`: `parent_not_read`,
  `trait_not_read`, `trait_declares_resource_method`, `trait_adaptation`): a method that is not listed may
  still exist. A `#[DependsOn]` is collected from every `onGet()` up the parent chain; the ones on an
  `onGet()` the Resource overrides have `origin: "overridden"`.
- A `src`, `href` or `rel` of `#[Embed]` / `#[Link]`, and the `uri` of `#[DependsOn]`, `#[Refresh]` and
  `#[Purge]`, written as an expression of constants (`self::BASE . '/item'`, `Routes::STOCK`) is
  evaluated from source without running anything. The relation says `resolvedFrom: "constant_expression"`
  and `template`; the attribute argument stays `type: "dynamic"` and adds `evaluated` and `expression`.
  What cannot be evaluated is not guessed: it stays in `relationsOutCoverage.unresolved`, now with a
  `detail` such as `constant_not_read: Acme\Routes::STOCK`. `self::` is read from the Resource's own
  file, not from a same-named class in `autoload-dev`.
- Resource layouts: a class attribute whose class extends BEAR.Resource's `AbstractResourceLayout`
  is returned by `bear_resource_describe` and `bear_resource_attributes` as `layout` (`name`, `class`,
  `attribute`, `appliesToOnGet`, `parts`, `problems`), and by `bear_resource_attribute_index` without the
  parts. Each part is also a relation of `onGet` with `origin: "layout"`, so
  `bear_resource_incoming_relations` finds the pages that embed a resource through their layout. What
  BEAR.Resource rejects when `onGet()` runs (`multiple_layouts`, `no_own_embed`,
  `rel_in_layout_and_method`) is reported in `problems`, not thrown. A class attribute that could not be
  read is listed in `classAttributesNotRead` and never taken for "not a layout".
  `bear_project_diagnostics` reports a missing target of a layout part once.
- A cached result is refreshed when a parent, trait or constant holder it was read through now resolves to
  another file, and each class file is parsed once while it is unchanged, so reading every Resource of a
  large application is faster.
- The extension's `tools/qr-graph-parity.php <app-root> <dump.jsonl>` compares what the extension reads
  with `qr-graph dump` on the declarations both read. It is a script of the extension, not an MCP tool.
- The descriptions of `bear_resource_describe`, `bear_resource_attributes`,
  `bear_resource_attribute_index` and `bear_resource_incoming_relations`, `docs/tools.ja.md` and the
  `bear-semantic` skill describe these fields.
- Documentation only: rewrite the use case "Trace which children a cached parent depends on"
  (English and Japanese) for BEAR.QueryRepository 1.21: an embedded child that ran with a body is a dependency of its
  parent, `#[DependsOn]` is found through `bear_resource_attribute_index` and is not in
  `bear_resource_incoming_relations`, and what a write or invalidation reaches is computed by the
  upstream `qr-graph` (`bear/query-repository-graph`), not by BEAR MCP. The attribute lists now
  include `DependsOn`, `RefreshCache`, `PurgeAll` and `NoHttpCache`, with a note that they are
  declarations, not effects. The use cases now say that a `src` written as an expression of
  constants is evaluated, and that a layout's parts are relations with `origin: layout`.

## [0.12.18] - 2026-12-03

- Bundles BEAR extension v0.3.14, which also reads a resource URI ending with `/` as the `Index`
  resource there (`page://self/` is `Page\Index`), as BEAR.Resource does.
- Adds `bear_resource_follow_links`, which follows a `#link=` URI chain such as
  `page://self/#link=self:goContactForm,self:doSubmitContact{?form*}` from source, without running the
  application. For each hop it reports the `#[Link]` used (file and line), where the request lands, where
  the next rel is read and where the chain breaks (`missing_rel`, `no_method`, `unresolved_href`,
  `redirect_without_location`, `redirects_again`), under both BEAR.Resource's `Linker`
  (`walks.default`) and BEAR.DevTools' `DeclaredMethodLinker`, the one story tests use
  (`walks.declared`); `divergesAt` is the first hop where they differ (`-1` when the root request
  already differs) and is absent when they agree.
  `needs_runtime` and `ambiguous` mean the answer is not decidable from source and the candidates are
  listed; `inferred: next_rel` marks a guess. With an extension older than v0.3.14 (no `resourceLinkChain`
  capability) the tool answers `unsupported`.

## [0.12.17] - 2026-11-10

- Bundles BEAR extension v0.3.13. `bear_resource_describe` no longer leaves out a `#[Link]` or
  `#[Embed]` whose target is not a literal URI, such as `src: self::BASE . '/item'`, without a word:
  `relationsOutCoverage.unresolved` lists it with the expression, a reason and the line, and
  `unresolvedTotal` counts it.
  `bear_resource_incoming_relations` and `relationsIn` return the same items from the whole project,
  since any of them may point at the target, so `total` is a lower bound when `unresolvedTotal` is
  not 0. `bear_resource_references` now says it finds only URIs written as one string literal.
- The `applicationContext` parameter tells clients to list the candidates with
  `bear_app_context_list` first.

## [0.12.16] - 2026-11-08

- Bundles BEAR extension v0.3.12. `bear_resource_describe` steps over `if`, loop, `switch` and
  `try` statements that never touch `$this->body`, call no `$this` method and do not leave the
  method, so a method that builds a local list in a `foreach` before assigning the body now gets
  proven names. A value that reads a variable an earlier loop writes is inferred as `unknown`.
- Qiq templates are found in the directory the application gives BEAR.QiqModule, read from the DI
  modules without running them, instead of only in `var/qiq/template`. A directory known only at
  runtime is `unsupported`, and `bear_resource_describe` reports it as
  `templatesUnresolved: ["qiq"]`. The Qiq and JSON Schema directories are reused across calls while
  the files they were read from are unchanged.

## [0.12.15] - 2026-11-07

- Bundles BEAR extension v0.3.11. In `responseBody.inferredTypes`, a value declared `iterable` (for
  example a Ray.Query `RowListInterface` result) now has `kind` `iterable` instead of `unknown`,
  since it may be an array or a Traversable. A plain assignment in the value position
  (`'id' => $id = $this->save($x)`) is inferred from its right-hand side, and a union's `kind` is
  taken from its members, so `iterable<mixed>|array{}` is `union` instead of `unknown`.

## [0.12.14] - 2026-11-07

- Bundles BEAR extension v0.3.10. `bear_resource_describe` adds `responseBody.inferredTypes` to
  methods whose body names are proven: for each name, Phpactor's inferred type of the value written
  last, a coarse `kind` (`scalar`, `array`, `object`, `null`, `union` or `unknown`) and `classes`,
  every class the type mentions, nested ones included, so entities and pagers inside an array are
  visible. It is labelled `source: "phpactor"` and kept apart from the proven `names` and the
  docblock declaration, since inference can be narrower or wider than what runs. The first describe
  that infers a value calling a PHP built-in function after startup takes a few seconds longer while
  Phpactor loads its stubs.
- The bundled extension's documentation now says that null members are absent on the stdio wire.

## [0.12.13] - 2026-11-05

- Bundles BEAR extension v0.3.9. `bear_resource_describe` returns `declaredBody`, the body a
  Resource class declares in its own docblock (`@property array{...} $body`, also `-read` and the
  `@phpstan-` / `@psalm-` forms): each union member is a variant with its top-level keys, their
  types as written (not resolved) and whether they are optional. `responseBody.declaredVariant` and
  `earlyExits[].declaredVariant` give the index of the variant the proven names fit, or `"none"`
  when none fits, which usually means the docblock is out of date. The declaration never changes
  the proven `names`. Parents and traits are not read.

## [0.12.12] - 2026-11-05

- Two more patches for the bundled Phpactor stop it from piling up `find` processes over the workspace.
  Phpactor restarts its file watcher on every reindex (every 300 seconds), and each restart during a
  search left one more poll loop running for the life of the process; on a large application dozens of
  full-tree `find` runs ended up running at once and the machine slowed down. The watcher now keeps one
  loop (`patches/amp-fswatch-one-poll-loop-per-watcher.patch`). Phpactor also ignored its closed input,
  so a server that was killed without shutting Phpactor down left it running, watcher included, until
  someone killed it by hand; it now exits when its input closes
  (`patches/language-server-exit-when-stdio-closes.patch`).

## [0.12.11] - 2026-11-03

- Bundles BEAR extension v0.3.8. `bear_resource_describe` finds body key names in methods that
  return early: an `if` without `else` whose block ends in `return $this;` or `return;` no longer
  makes the method `unsupported`, `names` describe the path that reaches the end, and
  `responseBody.earlyExits` lists each guard with its line. `bear_contract_compare` covers these
  methods too. The names are still only top-level keys; value types are not reported.
- A full `$this->body = ...` assignment in a method with `#[Embed]` drops the embedded keys.
  `bear_resource_describe` lists it as `responseBody.embedReplacements`, and `bear_project_diagnostics`
  reports it as `embed_body_replaced`, or `embed_body_replaced_on_early_exit` inside a block that
  leaves the method with `return` or `throw`.
- Resource references, incoming relations, and the relations and Resource calls in a description
  carry a 1-based `line`. Their provenance lists each file once without a byte range, so the answers
  are shorter. The tool description, the Japanese manual and the bundled skill explain all of this.

## [0.12.10] - 2026-10-31

- Bundles BEAR extension v0.3.7. `bear_di_binding_lookup` now reports a binding whose target is chosen
  by a ternary with an unknown condition, such as `$provider === 'auth0' ? Auth0::class : Google::class`,
  as `branch_dependent`: `selected` has no `target`, `selected.branches` lists both candidate targets
  with the arm that selects each, and `selected.condition` gives the condition's path, line and the
  environment variable names it reads (never their values). Previously such a binding was left out,
  so an earlier binding for the same key was reported as the selection. The tool description, the
  manuals and the bundled skill explain the new status and ask the AI to present every candidate.

## [0.12.9] - 2026-10-30

- The bundled Phpactor is patched (`patches/`, applied by `cweagans/composer-patches` on install) so that
  its index file list builds each include/exclude glob's regular expression once instead of once per file
  and pattern. Which files are indexed does not change (same 5,520 files on BEAR.Kata). The startup file
  scan got about twice as fast on BEAR.Kata; since 0.12.8 starts Phpactor with the server, this mainly
  shortens a call made in the first seconds and the CPU spent at each session start. Installing now needs
  Git, and fails if the patch no longer applies.

## [0.12.8] - 2026-10-29

- Lock symfony/yaml (used by the bundled Phpactor) to 5.4.54, which fixes
  [CVE-2026-109413](https://symfony.com/cve-2026-109413): deeply nested YAML could crash the process.
  The vulnerable 5.4.53 was in earlier releases too.

- Phpactor now starts together with the server instead of on the first LSP call. Right after it starts,
  Phpactor lists every file in the workspace before it answers anything; on an application with about
  340,000 files this took about 25 seconds and landed on the first call. That wait now passes while the
  session gets going, so a first call made later returns at once (0.9 seconds measured, against 23–25).
  A call made sooner still waits for the rest. The server waits at most 10 seconds for Phpactor at
  startup, and if Phpactor cannot start, the first call reports the error as before.
  The cost: every session now starts Phpactor and lists the files, and after an upgrade builds the
  index, even when no LSP tool is used.

## [0.12.7] - 2026-10-29

- **The first start after upgrading builds a new Phpactor index from scratch.** On a large application this
  took about four minutes; until it finishes, `lsp_workspace_symbols` can miss classes (as
  `coverage.mayOmitNewFiles` already states).

- `bear_project_info` reports this server's own name and version in `data.mcpServer`, so a client can
  confirm which build it is connected to after a reconnect.

- A position outside the saved document now carries the error code `invalid_position` instead of
  `invalid_document`. The status stays `invalid_input`.

- A missing document's message names the workspace root the path was resolved against, and says that
  paths do not follow a git worktree or another checkout.

- The `lsp_workspace_symbols` new-file hint says how to find a class's path from its namespace and the
  `psr4Roots` of `bear_project_info`.

- `lsp_workspace_symbols` drops results under `var/tmp/` (BEAR's generated DI/AOP classes) and
  `.claude/worktrees/` (agent git worktrees) before the limit applies, and reports them in
  `coverage.excludedPathPrefixes` and `coverage.excludedTotal`.

- Phpactor now runs with its own index directory (`bear-sunday-mcp-index`) that excludes `var/tmp/`,
  `.claude/worktrees/` and every git worktree recorded inside the workspace. Phpactor keeps one file
  path per class name, so worktree copies overwrote the workspace's own entries. The first start
  rebuilds the index; an `indexer.exclude_patterns` list in your own Phpactor configuration is replaced,
  also for an external Phpactor selected with `--phpactor`.

- A `timeout` message says the first call after startup also starts Phpactor, so calling again usually
  succeeds, and that `--timeout` can be raised up to 60 seconds.

## [0.12.6] - 2026-10-16

- Bundle `suzumaze/bear-phpactor-extension` 0.3.6 with Twig dependency graphs, exact URL-path
  declaration lookup, and compact attribute provenance.

- Resource template lookup accepts `includeDependencies: true` for a bounded Twig dependency graph,
  local conditional contexts, separate Resource calls, cycles and unresolved references.

- Route lookup accepts `input: "path"` with optional `httpMethod` for static exact path declarations.
  Route-name lookup is unchanged. Runtime rewriting and unsupported route syntax remain explicit uncertainties.

- Attribute index accepts opt-in `provenanceDetail: "summary"`, preserving evidence counts and freshness.

## [0.12.5] - 2026-10-15

- Bundle `suzumaze/bear-phpactor-extension` 0.3.5 with schema consensus recovery,
  shared directory evidence, Twig diagnostic fixes, canonical URIs and bounded SQL suggestions.

- Resource descriptions, schema lookup, contract comparison, coverage and diagnostics accept
  an optional `applicationContext` for source-derived schema directory selection.

- AOP reports accept `detail: "shared"` for page-local shared chains with per-method references.

### Changed

- Resource schema discovery now shares method attribute selection across description, lookup,
  and contract comparison. Lookup accepts `method`; description covers request and response
  schemas and distinguishes explicit attributes, adjacent-file BC fallback, and convention-only
  discovery. Directory selection follows source-composed configuration; these facts do not prove runtime validation.

- AOP applications now default to compact output: module traversal paths, matcher definitions,
  and unresolved details are omitted explicitly. Use `detail: "full"` and
  `includeUnknowns: true` for the previous detail level. Counts, chain order, and provisional
  status are retained. `nextOffset` and `truncatedBy` explain pagination.

### Known limitations

- Project diagnostics may exceed the configured timeout under concurrent CPU load;
  retry when load subsides or increase `--timeout`.

## [0.12.4] - 2026-10-13

### Changed

- Bundle `suzumaze/bear-phpactor-extension` 0.3.4. `bear_app_context_list` now lists the
  production contexts of an application whose entry points pass the context to a bootstrap
  closure or class (`(require 'bootstrap/…')('prod-…', …)`, `(new Bootstrap())('…')`, a closure
  variable) instead of only the contexts in demo scripts and tests; on BEAR.Kata it goes from 5 to
  9 contexts and its one unresolved site disappears. A source file that is still being typed no
  longer makes the whole listing fail.
- Position tools (`lsp_hover`, `lsp_definition`, `lsp_references`, `lsp_completion`, and the (`lsp_hover`, `lsp_definition`, `lsp_references`, `lsp_completion`, and the
  other `lsp_*` tools that take `line` and `character`) now say why a position is rejected. A line
  that does not exist reports the last line; a character past the end of its line reports the
  line's UTF-16 length. Previously every case returned "Position is outside the saved document."
  The status stays `invalid_input` and `error.code` stays `invalid_document`.
- `lsp_workspace_symbols.data.coverage` gains `mayOmitNewFiles` (always `true`) and `newFileHint`
  on `ok`, `not_found`, and failure results. On a copy of BEAR.Kata, a class created after
  Phpactor had indexed the workspace did not appear in `lsp_workspace_symbols` within 120 seconds,
  while `lsp_document_symbols` on the file returned it at once. Existing coverage fields and
  `provenance.freshness` are unchanged.

## [0.12.3] - 2026-10-02

### Changed

- Bundle `suzumaze/bear-phpactor-extension` 0.3.3, which recognizes the Ray.Di 2.23.1
  `AssistedInjectMatcher` source. On Ray.Di 2.23.1, `bear_aop_applications` no longer marks every
  Resource method with two unresolved `AssistedInjectModule` pointcuts or lists methods without
  interceptors.

### Documentation

- Mention `semantic_parameter_unsupported` for `bindingsOffset`/`pointcutsOffset` in the Japanese
  tool reference and the bundled skill.

## [0.12.2] - 2026-09-30

### Added

- Accept `bindingsOffset` and `pointcutsOffset` in `bear_di_module_declarations`. Each list can
  stop early at the page size budget, so advancing both by `limit` could skip declarations.
  The values are forwarded only when given, and an engine that ignores them returns
  `unsupported` (`semantic_parameter_unsupported`) instead of repeating the first page.

### Fixed

- Keep the running Phpactor after a request timeout or a rejected request. Restarting on every
  timeout could prevent a large project from ever finishing its first response. A Phpactor
  that exits or whose stream becomes unreadable is still replaced on the next call.
- Stop reporting a write to an exited Phpactor as a PHP notice; the failure is still returned.
- Make the use-case section numbers unique.

### Changed

- Bundle `suzumaze/bear-phpactor-extension` 0.3.2, which keeps remaining source uncertainty
  visible and supports per-list Module declaration offsets.

### Documentation

- Document `--timeout`, restart behavior, and the `pcntl` requirement for SIGTERM cleanup.

## [0.12.1] - 2026-09-29

### Fixed

- Retry semantic capability discovery after transient failures, keep PHP diagnostics off MCP
  stdout, and close the Phpactor child when the server receives SIGTERM.
- Correct the released create-project version, document independent Module declaration
  pagination, and complete the v0.12.0 tool and extension changelog entries.
- Clarify the supported extension version range and make use-case section numbers unique.

### Changed

- Bundle `suzumaze/bear-phpactor-extension` 0.3.1 with corrected uncertainty propagation
  and AOP attribute ordering.

## [0.12.0] - 2026-09-29

### Added

- Add `bear_app_context_list`, `bear_di_binding_lookup`, and `bear_di_module_tree_read`
  for context discovery, source-derived binding selection, and Module relationships. Context
  selection is explicit; binding evidence preserves provisional status, source locations and
  independent bounds. Binding lookup follows composition through installed dependencies; the
  Module map remains limited to workspace Modules and does not evaluate precedence.
- Add `bear_di_module_declarations` for direct declarations in one Module.
- Add `bear_attribute_catalog` for PHP attribute definitions, source documentation and
  optional context-specific AOP condition references, without exposing default argument values.
- Add `bear_aop_applications` for source-matched Resource methods and interceptor order under
  an explicit context. Preserve unknowns and weaving limitations; this is not a runtime trace.
  Verify both tools through real MCP-to-Phpactor integration tests.

### Changed

- Bundle `suzumaze/bear-phpactor-extension` 0.3.0 and advertise 32 read-only tools.

### Documentation

- Update the English and Japanese tool references and use cases for the released DI/AOP
  inspection workflow, including explicit context selection, source locations, uncertainty,
  and the distinction between workspace Module maps and dependency-aware binding lookup.
- Document Module browsing as an optional overview; source paths and lines support direct
  inspection without requiring a dedicated UI.

## [0.11.0] - 2026-09-24

### Added

- `bear_di_bindings` exposes bounded, source-only inventories of direct static Ray.Di
  `bind()->to()` declarations, retaining unsupported chains as reasoned unresolved items.
- `bear_aop_pointcuts` exposes bounded, source-only Ray.Aop interceptor declarations and
  matcher syntax trees without evaluating pointcuts or claiming runtime weaving.

### Changed

- Bundle `suzumaze/bear-phpactor-extension` 0.2.0 and advertise 26 read-only tools.
- The bundled `bear-semantic` skill distinguishes saved-source DI/AOP declarations from
  active contexts, winning bindings, evaluated matchers, and runtime behavior.

## [0.10.2] - 2026-09-24

### Changed

- Discover the stable `bear-semantic` protocol and individual request names instead of
  requiring a whole-API version number. Each MCP tool now checks that its backing request
  is advertised before calling it.

## [0.10.1] - 2026-09-23

### Documentation

- Add a Japanese Feynman-style introduction that explains the MCP server through a library
  analogy, its read-only boundary, installation, and the distinction between static diagnostic
  items and confirmed bugs.

## [0.10.0] - 2026-09-22

### Changed

- A standard `composer create-project` installation now includes a compatible Phpactor and
  BEAR Phpactor extension. Composer generates the extension registration, and the MCP server
  selects its bundled Phpactor by default while preserving explicit external overrides.
- Installation documentation distinguishes the bundled MCP runtime from direct editor/LSP
  use, which still needs its own Phpactor extension configuration.

## [0.9.1] - 2026-09-22

### Changed

- Project diagnostics and contract coverage retain complete structured and text results,
  but serialize the text fallback as compact JSON instead of pretty-printed JSON.
- The bundled skill and English/Japanese use cases recommend small first pages for
  overviews while requiring all pages for a complete audit.

## [0.9.0] - 2026-09-22

### Added

- `bear_contract_coverage` for bounded project-wide JSON Schema and ALPS adoption facts,
  preserving absent, dynamic, unresolved, available, and non-applicable states without
  treating optional contract gaps as errors or a quality score.
- An optional, read-only MCP Apps view for `bear_contract_coverage`, with surface summaries,
  local filtering, explicit scan-truncation warnings, and a structured/text fallback for hosts
  that do not render MCP Apps.

### Changed

- Project diagnostics and contract coverage now use stable offset pagination and an approximate
  serialized-byte page budget; diagnostics preserves its published 1–200 `limit` range,
  and contract coverage can select only adoption gaps with `gapsOnly`.
- Project diagnostics exposes skipped Schema and ALPS reference checks when their roots
  are absent, and limits name-difference samples to five names per surface with full totals.
- Project diagnostics and contract coverage now analyze the complete Resource inventory;
  `bear_resource_list` and `bear_resource_attribute_index` expose stable `offset` pagination.
- The contract coverage view labels request-Schema `not_applicable` as “No request fields” and
  displays the current page range.

## [0.8.0] - 2026-09-20

### Added

- `bear_project_diagnostics` for bounded, project-wide static inconsistency checks through
  `bear/project/diagnostics`, including scan coverage, truncation, and skipped-check metadata.

### Changed

- Require `suzumaze/bear-phpactor-extension` 0.1.7 or newer for the documented installation.
- `lsp_workspace_symbols` now reports its Phpactor index coverage, excludes methods
  explicitly, marks index freshness as unknown, and states that an empty result is not
  definitive. Coverage is retained on empty and engine-failure responses.
- Resource attribute tool descriptions and Semantic API data identify arguments as
  explicit-only; omitted constructor defaults are not expanded or guessed.
- `bear_template_for_resource` documents the optional `partial` member that preserves a
  resolved Resource and searched convention paths while `not_found` has no successful
  `data`; null members remain omitted by Phpactor's stdio serializer.

## [0.7.0] - 2026-09-18

### Added

- Add a distributable `bear-semantic` agent skill that applies the semantic-first workflow and
  falls back safely when the MCP tools are unavailable.

### Documentation

- Add a complete Japanese reference for all 22 MCP tools and connect it to the README,
  Japanese use cases, and project-status documents.
- Record the published v0.1.6 core / v0.6.0 server boundary and the post-release read-only
  real-workspace verification.

## [0.6.0] - 2026-09-16

### Added

- `bear_resource_attributes` and `bear_resource_attribute_index` for allowlisted,
  bounded Resource metadata with explicit dynamic values and per-Resource status.
- `bear_contract_compare` for presence-only Resource, JSON Schema, and ALPS name
  comparison without claiming type, meaning, or behavioral compatibility.
- English and Japanese audit/contract workflows and a BEAR.Skills responsibility map.

### Changed

- Disable Phpactor language-server auto-configuration for MCP-managed processes so
  inspecting a workspace does not create or rewrite its `.phpactor.json` file.

### Documentation

- Record end-to-end verification against a temporary, read-only copy of a production-scale
  276-Resource BEAR.Sunday workspace.
- Mark QueryRepository semantic-log MCP integration as deferred until its upstream reader
  and format contracts stabilize; no runtime-log tool or dependency is shipped.

## [0.5.0] - 2026-09-15

### Added

- `lsp_type_definition` for standard Type Definition queries, including BEAR Resource
  convention JSON Schema targets.
- `lsp_document_links` for resolved Resource URI and Twig/Qiq template links in a saved
  document, with workspace-only target filtering and deterministic bounds.

## [0.4.0] - 2026-09-15

### Added

- `lsp_completion`, `lsp_document_symbols`, and `lsp_workspace_symbols` as bounded adapters
  to Phpactor's standard LSP discovery methods.
- Deterministic Completion and Symbol normalization, workspace-only Symbol filtering,
  bounded text fields, and real Phpactor end-to-end coverage.

## [0.3.1] - 2026-09-15

### Fixed

- Retry one transient Phpactor `InternalError` for read-only standard LSP tools, which can
  occur while the References index warms up on the first request.
- Classify non-method-not-found LSP RPC failures as request failures instead of process failures.

## [0.3.0] - 2026-09-15

### Added

- `lsp_definition`, `lsp_references`, and `lsp_hover` as bounded adapters to Phpactor's
  standard position-based LSP methods.
- Saved-document validation, workspace-only Location filtering, traversal/symlink rejection,
  deterministic ordering, and bounded Hover output for standard LSP tools.

## [0.2.0] - 2026-09-15

### Added

- `bear_route_lookup` and `bear_sql_lookup` for explicit Route names and SQL query IDs.
- `bear_template_lookup` and `bear_template_for_resource` for Twig/Qiq template resolution.
- `bear_alps_descriptor_lookup` for ALPS descriptor facts and explicit relationships.
- `bear_resource_references` and `bear_resource_incoming_relations` for bounded static
  references and Link/Embed relationships.
- Real Phpactor MCP end-to-end coverage for all eleven tools.

## [0.1.1] - 2026-09-15

### Fixed

- Correct the executable path used by `create-project`, Codex, Claude Code, and generic MCP
  client examples.
- Report the release version consistently in MCP server and Phpactor LSP client metadata.

## [0.1.0] - 2026-09-15

### Added

- A read-only stdio MCP server backed by Phpactor's BEAR Semantic API version 1.
- `bear_project_info`, `bear_resource_list`, `bear_resource_describe`, and `bear_schema_lookup`.
- Bounded LSP framing, fixed workspace/process configuration, structured failure results, and
  fake and real stdio integration coverage.

[Unreleased]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.12.4...HEAD
[0.12.4]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.12.3...v0.12.4
[0.12.3]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.12.2...v0.12.3
[0.12.2]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.12.1...v0.12.2
[0.12.1]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.12.0...v0.12.1
[0.12.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.11.0...v0.12.0
[0.11.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.10.2...v0.11.0
[0.10.2]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.10.1...v0.10.2
[0.10.1]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.10.0...v0.10.1
[0.10.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.9.1...v0.10.0
[0.9.1]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.9.0...v0.9.1
[0.9.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.8.0...v0.9.0
[0.8.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.3.1...v0.4.0
[0.3.1]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/suzumaze/bear-sunday-mcp-server/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/suzumaze/bear-sunday-mcp-server/releases/tag/v0.1.0
