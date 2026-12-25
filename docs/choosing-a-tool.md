# Choosing between three tools

Three tools help you study a BEAR.Sunday application: BEAR MCP (this server), `qr-graph`, and the Semantic Log. Each sees
the same application from a different side, and none replaces another. [日本語](choosing-a-tool.ja.md)

| Tool | What it looks at | Context |
|---|---|---|
| BEAR MCP | The saved source. It does not run the application | Passed as `applicationContext` for DI and AOP questions |
| [`qr-graph`](https://github.com/bearsunday/BEAR.QueryRepositoryGraph) | The cache and dependency declarations on classes. It loads the classes but runs no request | Not used. It does not read Modules, so it cannot tell whether the cache is enabled |
| Semantic Log | A record of requests that really ran | Whichever was running when it was recorded. The log does not keep its name |

## Start from what you want to know

| Question | Tool |
|---|---|
| Which class, methods, schema and template belong to this URI? | BEAR MCP |
| Who embeds, links to or calls this, and on which line? | BEAR MCP |
| What is bound, and which interceptors apply, in this context? | BEAR MCP |
| If I write here, which caches should be invalidated? | `qr-graph` |
| How has the reach of the cache changed since the last version? | `qr-graph` (`snapshot`) |
| Was it really stored? Was it a hit? Which tags were invalidated? How many ms did it take? | Semantic Log |
| Do the embeds that ran agree with the declarations? | `qr-graph observe`, given the log |

## What each one cannot give you

No setting or version changes these.

| Tool | Out of reach |
|---|---|
| BEAR MCP | Values that depend on environment variables or a database, URIs built at runtime, elapsed time, cache hits. What it cannot settle it reports as `unresolved` or `provisional` |
| `qr-graph` | Dependencies that are not declared (calls made inside `onGet`, hand-written tags), differences between contexts, whether anything really happened |
| Semantic Log | Paths that were not run. Absence from the log does not prove that something is unused. It exists only where a recording Module is installed |

## One subject, three views

We are about to change `app://self/cache/author` in [BEAR.Kata](https://github.com/bearsunday/BEAR.Kata).
`app://self/cache/author-profile` embeds it with `#[Embed]`.

**1. Where is it written? (BEAR MCP)** From `bear_resource_incoming_relations` (some members omitted):

```json
{"kind": "embed", "rel": "author", "sourceUri": "app://self/cache/authorProfile",
 "sourcePath": "src/Resource/App/Cache/AuthorProfile.php", "line": 38}
```

**2. How far should a write reach? (`qr-graph`)** From `vendor/bin/qr-graph impact app://self/cache/author --method=onPut`:

```text
app://self/cache/author onPut
  app://self/cache/author (refresh, cacheable, ttl: never)
    app://self/cache/author-profile (embed, cacheable, ttl: never)
```

**3. Was it really invalidated? (Semantic Log)** A record of GET on the parent, PUT on the author, and GET on the parent
again. This is `vendor/bin/stree` output, cut down to the main lines of the PUT and the second GET.

```text
resource_request put 'app://self/cache/author?id=1&…'
├── command method=onPut
│   ├── invalidate tags=[_cache_author_id=1 +1 items] roPool=invalidated
resource_request get 'app://self/cache/author-profile?authorId=1'
├── get uri=app://self/cache/author-profile?authorId…
│   ├── resource_request get 'app://self/cache/author?id=1'
│   │   │   └── cache_hit layer=resource
│   └── cache_miss layer=resource
```

The PUT itself shows only that the author's tags were invalidated. That it reached the parent is seen in the next GET, where the
parent is a `cache_miss`. The author is a `cache_hit` because the PUT stored it again.

**4. Compare the declarations with what ran.** From `vendor/bin/qr-graph observe <log>` (a warning on stderr is omitted):

```json
{"page":"app://self/cache/author-profile","child":"app://self/cache/author","observed":["depends_on"],"declared":"embedded","verdict":"dependency"}
```

If they disagree, go back to the declaring line with BEAR MCP, fix it, and run it again.

- The three may spell the same Resource differently. BEAR MCP returns `authorProfile`, `qr-graph` returns
  `author-profile`, and the log keeps the spelling of the call. BEAR MCP accepts either spelling.
- `bear_aop_applications` in BEAR MCP does not list the `CommandInterceptor` that applies to this `onPut`. It cannot read the
  matching condition from the source, and says so with a non-zero `unresolvedPointcutTotal`. The log shows it as `command`.

## Setup

Install `qr-graph` with `composer require --dev bear/query-repository-graph`. The Semantic Log is written once a recording
Module is installed in a development context; see
[BEAR.EventSourcing](https://github.com/bearsunday/BEAR.EventSourcing) for how. BEAR MCP neither runs nor reads either of
them. The examples above were taken from BEAR.Kata with `qr-graph` 0.2.0 added, BEAR.QueryRepository 1.21.0, and
`DevObservationModule` of BEAR.EventSourcing 0.4.0.
