# MCPツール一覧

BEAR.Sunday MCP Serverは、BEAR Semantic APIとPhpactorの標準LSPを
用途別の33個のread-only toolとして公開します。

- Resource URIなど、調べたいBEAR識別子が分かる場合は`bear_*` toolを使います。
- 保存済みファイルのcursor位置が分かる場合は`lsp_*` toolを使います。
- プロジェクトの対応requestやcapabilityが不明な場合は、最初に`bear_project_info`を使います。

具体的な調査手順は[ユースケース](use-cases.ja.md)、実装・検証状況は
[プロジェクト現在地点](project-status.ja.md)を参照してください。

## BEAR Semantic tools

| MCP tool | Semantic API request | 主な入力 | 得られる事実 |
|---|---|---|---|
| `bear_project_info` | `bear/project/info` | optionalなcontext path | protocol、request一覧、capability、package version、PSR-4 root、Resource数、このMCPサーバー自身の版（`data.mcpServer`） |
| `bear_project_diagnostics` | `bear/project/diagnostics` | limit、offset | project全体の静的に証明できる不整合、走査件数、pagination、skipされた検査 |
| `bear_contract_coverage` | `bear/project/contractCoverage` | limit、offset、gapsOnly、scheme | Resource methodごとのrequest/response SchemaとALPSの導入状態、URI scheme選択、全体集計、走査範囲 |
| `bear_di_bindings` | `bear/di/bindings` | type、limit、offset | 直接記述された静的なRay.Di `bind()->to()`宣言。active context、優先順位、最終bindingは主張しない |
| `bear_di_module_declarations` | `bear/di/moduleDeclarations` | exact module、optional applicationContext、limit、offset、bindingsOffset、pointcutsOffset | 1つのModuleの直接宣言とfile:line。context未指定はsource view、指定時もsource graph上のmembershipのみ。bindingsとpointcutsは別々のlistで、どちらも応答サイズの上限で早めに切れることがある。全件を読むときは、`truncated`のlistごとに、そのlistの返却件数だけ`bindingsOffset`・`pointcutsOffset`を進める。これらを無視する古い拡張では、同じページを返し続ける代わりに`unsupported`（`semantic_parameter_unsupported`）を返す |
| `bear_aop_pointcuts` | `bear/aop/pointcuts` | interceptor、limit、offset | 静的なRay.Aop interceptor宣言とmatcher構文木。pointcut評価やruntime weavingは主張しない |
| `bear_app_context_list` | `bear/app/contexts` | optional context path、limit、offset | 起動コードに宣言されたcontext候補とsource位置。実行時に使われたcontextを観測せず、自動選択もしない |
| `bear_di_binding_lookup` | `bear/di/bindingLookup` | 必須applicationContext、optional type/name、limit、offset、filters | 明示したcontextについて、sourceから導いたbinding選択候補、衝突時の破棄宣言、Module経路、未確定情報。unknownがあればprovisional、束縛先が条件で分かれるならbranch_dependent（両方の候補と条件の位置）。vendorを含むcompositionをたどるが、実行時結果ではない |
| `bear_di_module_tree_read` | `bear/di/moduleGraph` | optional applicationContext | context未指定ではworkspace内Module map、指定時はそのcontextのsource graph。workspace外vendor Moduleは展開せず、優先順位も評価しない |
| `bear_attribute_catalog` | `bear/attribute/catalog` | optional applicationContext、attribute、context path、limit、offset | Composer source mapから見つけたPHP attribute定義、target、constructor signature、docblock、source位置。context指定時はAOP condition参照も示すが、適用の証明ではない |
| `bear_aop_applications` | `bear/aop/applications` | 必須applicationContext、optional Resource/interceptor/attribute/method、limit、offset | 明示contextにおけるResource methodとsource上で一致したinterceptor候補・順序。未解決pointcutを保持し、PHP実行やruntime weavingは観測しない |
| `bear_resource_list` | `bear/resource/list` | scheme、prefix、limit、offset | 正規化されたResource URI、FQN、workspace相対pathの決定的なページ一覧 |
| `bear_resource_describe` | `bear/resource/describe` | Resource URI | public `on*` method（Resourceが書き直していない`on*`は、いちばん近い親のもの。親やtraitを読めないときは`methodsIncomplete`が理由を返す）、parameter、bodyの最上位キーと値の型の推論（`responseBody`）、Link/Embed（定数の式で書かれた`src`・`href`・`rel`は評価する。layoutの部品は`origin: layout`）、それぞれを書いたfile・行・クラス、template、schema |
| `bear_resource_attributes` | `bear/resource/attributes` | Resource URI | allowlist済みclass/method属性（`NoHttpCache`・`RefreshCache`・`DependsOn`・`PurgeAll`を含む）と明示引数、それぞれを書いたfile・行・クラス、Resourceのlayout。定数の式で書かれたURIは`evaluated`に評価結果が入る。省略されたconstructor defaultは展開しない |
| `bear_resource_attribute_index` | `bear/resource/attributeIndex` | scheme、prefix、limit、offset | workspace内Resource属性のページ一覧、Resourceごとのstatus、Resourceのlayout（部品は含めず`partCount`）、explicit-only引数policy |
| `bear_contract_compare` | `bear/contract/compare` | Resource URI、method、schema kind | Resource、JSON Schema、ALPS間の名前presence。型や意味の一致は主張しない |
| `bear_schema_lookup` | `bear/schema/describeForResource` | Resource URI、request/response | boundedなSchema factsとworkspace相対path。raw JSON全体は返さない |
| `bear_route_lookup` | `bear/route/resolve` | 明示的なRoute名 | Aura RouterのRouteからPage Resourceへの解決結果 |
| `bear_sql_lookup` | `bear/sql/resolve` | staticなquery ID | Ray.MediaQuery / Ray.QueryModuleのSQLファイル |
| `bear_template_lookup` | `bear/template/resolve` | engine、template名 | 明示的なTwig/Qiq template名からworkspace内ファイルへの解決結果 |
| `bear_template_for_resource` | `bear/template/forResource` | Resource URI、engine | 規約template。Resourceだけ解決できた`not_found`では成功`data`を持たず、`partial`にResourceと探索pathを保持 |
| `bear_alps_descriptor_lookup` | `bear/alps/describeDescriptor` | descriptor ID | ALPS descriptor factsと明示されたlocal relationship |
| `bear_resource_references` | `bear/resource/references` | Resource URI、limit | 同じcanonical Resourceへ解決されたstatic URI/Route参照とsource range。1つの文字列リテラルで書かれたURIだけを見つけ、定数をつないだURIは対象外 |
| `bear_resource_incoming_relations` | `bear/resource/incomingRelations` | Resource URI | 対象Resourceを指すLink/Embed relation。layoutの部品（`origin: layout`）や、定数の式で書かれたLink/Embedも含む。行き先を読めないLink/Embed（例：`src: $base . '/item'`）はプロジェクト全体から`unresolved`に式・理由・行番号付きで返り、どれもここを指している可能性があるので、`unresolvedTotal`が0でなければ`total`は下限 |
| `bear_resource_follow_links` | `bear/resource/followLinks` | `#link=`付きのURI、optionalなcontext path・method（既定はget）・linker（`default`か`declared`） | `#link=`の連鎖を、アプリを動かさずにソースからたどった結果。hopごとに、使う`#[Link]`（file:line）、リクエストの行き先、次のrelを読む場所、止まる所（`missing_rel`・`no_method`・`unresolved_href`・`redirect_without_location`・`redirects_again`）を示す。`walks.default`はBEAR.Resourceの`Linker`、`walks.declared`はストーリーテストが使うBEAR.DevToolsの`DeclaredMethodLinker`で、`divergesAt`は2つが最初に分かれるhop。拡張が`resourceLinkChain`を知らせないと`unsupported` |

`bear_resource_describe`の`responseBody`は、methodごとにbodyの最上位キーの名前を返します。値の中身や
入れ子のキーは返しません（値の型は、後で説明する`inferredTypes`に推論として入ります）。対象は、`$this->body`にキーが文字列の配列を1回代入し、その後に
`$this->body['key'] = …`でキーを足す書き方です。途中に、`else`のない`if`で`return $this;`して早めに抜ける
分岐があってもかまいません（条件式でヘルパーを呼んだり、bodyに触れたりしないもの）。その場合、`names`は最後まで進んだときのキーで、抜ける分岐は`earlyExits`に
行番号と、その時点のbody（分かる場合）を並べます。代入の右辺で`$this->getArticles()`のようなヘルパーを
呼ぶのはかまいません。`if`・ループ・`switch`・`try`も、中で`$this->body`に触れず、`$this`のメソッドを呼ばず、
`return`・`throw`・`exit`でメソッドを抜けないもの（ローカル変数に一覧を作る`foreach`など）は読み飛ばします。
それ以外（bodyに触れるループや`else`のある分岐、ヘルパーの単独呼び出し、キーが変数）は
`status: unsupported`と理由（`reason`）を返し、キーを推測しません。実際のアプリでは`unsupported`も多く出ます。

`#[Embed]`の`rel`は、methodが動く前にbodyのキーとして入ります（`_self`は相手のbodyを写します）。
その後に`$this->body = […]`と丸ごと代入すると、そのキーは消えます。`responseBody.embedReplacements`と、
`bear_project_diagnostics`の`embed_body_replaced`がこれを知らせます。`return`か`throw`でメソッドを抜ける
ブロック（`if`・`elseif`・`else`）の中での代入は`embed_body_replaced_on_early_exit`になり、エラー時に
わざと置き換えている場合がほとんどです。閉包・アロー関数・無名クラスの中の代入は数えません。

Resourceクラス自身のdocblockがbodyの形を宣言している場合（`@property array{...} $body`、`-read`や
`@phpstan-`・`@psalm-`付きの書き方も含む）、`declaredBody`にその宣言が入ります。`|`で並べた形の1つずつが
`variants`の1要素になり、配列の形ならキーの名前・書かれたままの型・省略できるか（`optional`）を、それ以外なら
型（`type`）を返します。型は書かれた文字列のままで、クラス名を解決したりはしません（`typesResolved: false`）。
親クラスやtraitのdocblockは読みません。読めないdocblockは`status: unsupported`になります。
宣言は書き手が書いたもので、コードから確かめたものではないので、`names`や`status`は変えません。
キーの名前が確かめられた所では、`responseBody.declaredVariant`（最後まで進んだとき）と
`earlyExits[].declaredVariant`（早く抜けるとき）に、その名前に合う最初の形の番号（0始まり）が入ります。
どの形にも合わなければ`"none"`で、docblockが古くなっていることが多いです。比べるものがなければこの項目はありません。

キーの名前が確かめられたmethodでは、`responseBody.inferredTypes`（`source: "phpactor"`）に、キーごとの値の型が入ります。
最後まで進んだときに、そのキーへ最後に書いた値の式を、Phpactorの型推論にかけたものです。`type`は推論した型
（分からなければ`<missing>`）、`kind`は外側の型の大まかな分類（`scalar`・`array`・`iterable`・`object`・`null`・`union`・`unknown`。`iterable`は、配列か、繰り返し処理できるオブジェクトのどちらか）、
`classes`は型の中に出てくるクラス名の一覧です。`classes`は配列の要素型・null許容・union・ジェネリクスの中まで
たどるので、Entityの配列やpagerが入っているかは、`kind`が`array`でもここで分かります。推論は証明ではなく、
実際より狭いことも広いこともあります（`$deleted === 1`は`true`と推論されます）。前のループで書き込む変数を
読む値は`unknown`にします（Phpactorはループが1回だけ回ったものとして型を付けるため）。そのため、`names`や`declaredBody`
とは別の欄にしています。`#[Embed]`だけで入るキーと、早く抜ける分岐のbodyは推論しません。型はほかのファイルにも
左右されるので、describeのたびに計算します。MCPを起動してから、PHPの標準関数を使う値を初めて推論するときだけ、
関数の定義の読み込みに時間がかかります（BEAR.Kataで約5秒）。

Resourceの参照・Link/Embed・Resource呼び出しの位置は、バイト位置に加えて1始まりの行番号（`line`）でも返ります。

`bear_resource_describe`と`bear_resource_attributes`、`bear_resource_attribute_index`は、書かれた場所も返します。
属性は`file`（workspace相対）・`line`・`declaringClass`、`byteRange`はその`file`の中の位置です。relationは
`sourcePath`・`byteOffset`・`line`・`declaringClass`、methodは`sourcePath`と`declaringClass`を持ちます。
Resourceが書き直していない`on*` methodは、PHPと同じく、いちばん近い親のものです。親は、projectの`composer.json`の
PSR-4（一致するprefixを長い順にすべて試す）と、Composerが作る`vendor/composer`のmapからファイルを読み、
`BEAR\Resource\ResourceObject`までたどります。継承したmethodの属性とrelationは、そのmethodを宣言した親のファイルが
根拠で、relationの`sourceUri`はResourceです。クラス属性とResource呼び出し（`referencesOut`）はResource自身のものだけです。
親を読めないとき（ファイルがない、traitを読めない、traitが`on*`を宣言している、`use`に`as`・`insteadof`がある）は、
`methodsIncomplete: {reason, name}`（`parent_not_read`・`trait_not_read`・`trait_declares_resource_method`・
`trait_adaptation`）を返します。載っていないmethodが実際にはあるかもしれない、という意味です。`#[DependsOn]`は、
親をたどって、すべての`onGet()`にあるものを集めます。Resourceが書き直した`onGet()`にあるものは`origin: "overridden"`です。

`#[Embed]`の`src`・`rel`、`#[Link]`の`href`・`rel`、`#[DependsOn]`・`#[Refresh]`・`#[Purge]`の`uri`が定数の式
（`self::BASE . '/item'`、`Routes::STOCK . '{?code}'`）で書かれているときは、アプリを動かさずに評価します。評価できたrelationは
`resolvedFrom: "constant_expression"`と、評価した文字列`template`を持ちます。属性の引数は書かれたとおり
`type: "dynamic"`・`value`なしのままで、`evaluated`と元の`expression`が加わります。global定数・enum・`static::`・関数呼び出し・
読めないクラスの定数などは推測せず、`unresolved`に`detail`（例：`constant_not_read: Acme\Routes::STOCK`）付きで返します。

`AbstractResourceLayout`を継承するクラスをクラス属性に付けたResourceは、`layout`（`name`・`class`・宣言した属性・`appliesToOnGet`・
`parts`・`problems`）を返します。layoutの`EMBED`の各要素は、`onGet`のrelationとして`origin: "layout"`で`relationsOut`と
`incomingRelations`にも入ります。BEAR.Resourceが`onGet()`の実行時に拒否するもの（`multiple_layouts`・`no_own_embed`・
`rel_in_layout_and_method`）は、投げずに`problems`で知らせます。layoutは`onGet()`に結びつくので、`onGet()`がなければ
`appliesToOnGet`は`false`、親を読み切れずに見つからなければ`"unknown"`です。クラス属性のクラスを読めないものは
`classAttributesNotRead`に並び、「layoutではない」とは扱いません。`layout`が返るのは宣言であり、書き込みや無効化が
どこへ届くかは、上流の`qr-graph`（`bear/query-repository-graph`）が静的に計算します。BEAR MCPは計算しません。

Resource URIを受け取る道具（`bear_resource_describe`・`bear_resource_attributes`・`bear_resource_references`・
`bear_resource_incoming_relations`・`bear_resource_follow_links`・`bear_template_for_resource`・`bear_schema_lookup`・
`bear_contract_compare`）は、BEARのクラスの規約でResourceを探します。`applicationContext`を渡すと、そのcontextでも同じ
決まりが使われるかを`coverage.uriResolution`で知らせます。見つかるResourceは変わりません。

| `status` | 意味 |
|---|---|
| `standard` | BEARの決まりのまま。URIどおりのクラスだけが見つかるので、`resolvedVia: heuristic`のResourceは、そのURIでは見つからない |
| `application_defined` | アプリがURIの決まりを差し替えている。場所は`replacedBy[]`の`path`と`line`。そのPHPは実行も再現もしないので、答え（`not_found`も）は推定 |
| `unknown` | 読み取れない。理由は`reason` |

`provisional: true`は、読めなかったmoduleがあり、差し替えを見落としている可能性があることを示します。この知らせを出せない
古い拡張では、`unsupported`を返します（以前から`applicationContext`を受け取る`describe`・`schema`・`contract`は、知らせが付かないだけです）。

`bear_resource_follow_links`は、`page://self/#link=self:goContactForm,self:doSubmitContact{?form*}`のような
`#link=`の連鎖を、アプリを動かさずにたどります。ストーリーやlinkのURIをテストの前に確かめるとき、hopごとにどの
`#[Link]`が使われるかを知りたいとき、連鎖がどこで切れるかを知りたいときに使います。URIは、コードやテストに書かれた
まま（展開前のURI templateを含む）で渡します。`#link=`の文法に合わない断片は、`status: ok`のまま
`data.status: "invalid_fragment"`と`message`・`segment`を返し、たどりません。

2つのLinkerを別々にたどります。`walks.default`はBEAR.Resourceの`Linker`で、リンクをすべてGETで要求します。
`walks.declared`はストーリーテストが使うBEAR.DevToolsの`DeclaredMethodLinker`で、`#[Link(method:)]`が宣言するmethodで
要求し、303や`Location`付きの201のときは、そのLocationのResourceをGETして次のrelを読みます。`linker`で片方だけにできます。
`divergesAt`は、2つが最初に分かれるhopの番号です（rootのリクエストの時点で違うときは`-1`）。2つが同じなら、項目ごと返りません。

hopの`status`は、`ok`のほか、`missing_rel`・`unresolved_href`・`no_method`・`redirect_without_location`・
`redirects_again`（ここで止まる。`unresolved_href`は、行き先をソースから決められないという意味で、実行時にはたどれることがある）、`not_followed`（`crawl`）、`needs_runtime`、`not_reached`（手前で止まった）です。
`needs_runtime`と、`end.status`の`ambiguous`は、ソースだけでは決められないという意味で、候補を並べて1つに決めません。
`inferred: "next_rel"`は推測です。候補が複数あり、次のrelを宣言しているものが1つだけだったのでそれを選んだもので、
実行時には別の候補になることがあります。`resourceLinkChain`を知らせない古い拡張では`unsupported`を返します。

## 標準LSP tools

位置は0-basedです。`character`はLSPのUTF-16 code unit規約に従います。対象は保存済みの
workspace fileに限られます。

| MCP tool | LSP method | 主な入力 | 得られる事実 |
|---|---|---|---|
| `lsp_definition` | `textDocument/definition` | path、line、character | cursor位置の定義先 |
| `lsp_type_definition` | `textDocument/typeDefinition` | path、line、character | 型定義先。Resource規約のJSON Schemaを含む |
| `lsp_references` | `textDocument/references` | path、line、character、limit | cursor位置の参照箇所 |
| `lsp_hover` | `textDocument/hover` | path、line、character | boundedなHover内容 |
| `lsp_completion` | `textDocument/completion` | path、line、character、limit | boundedな補完候補 |
| `lsp_document_links` | `textDocument/documentLink` | path、limit | Resource URIやtemplate参照から解決されたworkspace内link |
| `lsp_document_symbols` | `textDocument/documentSymbol` | path、limit | 保存済みファイルのflatten済みsymbol一覧 |
| `lsp_workspace_symbols` | `workspace/symbol` | query、limit | Phpactor indexのclass/function/constant。methodは対象外、index freshnessはunknown |

## 共通の結果と読み方

BEAR Semantic APIの結果は、coreの共通envelopeを保ちます。

```json
{
  "status": "ok",
  "data": {},
  "candidates": [],
  "provenance": []
}
```

- `status`は成功、欠落、曖昧、不正入力、parse error、engine unavailableなどを区別します。
- `data`が存在して非nullになるのは`status: ok`の場合だけです。Phpactorのstdio serializerはnullの
  object memberを省略します。失敗結果に任意の`partial`がある場合も、
  成功ではなく、失敗までに確定できた狭い範囲の事実として扱います。
- `candidates`は曖昧な候補を、推測で1件に絞らず返します。
- `provenance`は根拠となった保存済みfileとrangeを示します。
- `total`と`truncated`がある結果では、返された配列だけを全件と判断しません。
- pathはworkspace相対です。workspace外のtargetは公開しません。
- 空配列だけで「存在しない」と判断せず、`status`とcapabilityを併せて確認します。

`bear_template_for_resource`では、Resourceが解決済みでtemplateだけが無い場合に
`status: not_found`で成功`data`を持たず、`partial`へResourceと実際に確認した規約pathを格納します。
Resource自体が無い場合は`partial`もありません。
Qiqのtemplateは、アプリが`QiqModule`に渡すディレクトリ（`new QiqModule(dirname(__DIR__, 2) . '/templates')`など）
から探します。ディレクトリはDIモジュールを実行せずに読み取り、渡していなければ規約の`var/qiq/template`を探します。
ディレクトリが実行時にしか決まらない場合は`status: unsupported`を返し、`bear_resource_describe`ではQiqの
templateを`templates`から外して`templatesUnresolved: ["qiq"]`を付けます。

`lsp_workspace_symbols`は`data.coverage`に対象record種別、method非対応、index freshness、空結果が
決定的でないことを返します。既知fileのmemberは`lsp_document_symbols`、method名やindex未反映の
可能性がある新規fileはsource検索で確認します。`ok`の結果にも新規追加したclassが含まれない
ことがあるため、`coverage.mayOmitNewFiles`は常に`true`で、`coverage.newFileHint`が回避策を示します
（`ok`、`not_found`、失敗のいずれでも同じです）。案内には、classのパスの探し方（名前空間を
`bear_project_info`の`psr4Roots`に当てはめる）も含まれます。
`var/tmp/`（BEARがDI・AOP用に生成するclass）と`.claude/worktrees/`（エージェントが作るgit worktree）の
結果は、本物のclassを埋もれさせる複製なので、件数の上限を当てる前に除きます。除いた接頭辞は
`coverage.excludedPathPrefixes`、除いた件数は`coverage.excludedTotal`に出ます。Phpactorの索引と設定は変えません。
Phpactorの索引にも、これらの複製を入れません。Phpactorの索引はclass名ごとにファイルのパスを1つしか持たないため、
workspace内のgit worktree（別ブランチの同じclass）があると、workspace自身の記録が上書きされます。そこでserverは、
専用の索引ディレクトリ（Phpactorのcacheディレクトリ内の`bear-sunday-mcp-index`）でPhpactorを起動し、
Phpactorの既定の除外に加えて、`var/tmp/`、`.claude/worktrees/`、gitがworkspace内に記録しているすべてのworktree
（gitを実行せず`.git/worktrees/`を読んで求めます）を除外します。最初の起動では索引を一から作ります。
この除外リストは、利用者自身のPhpactor設定にある`indexer.exclude_patterns`を置き換えます。同梱のPhpactorだけでなく、
明示的に指定した外部のPhpactorにも適用します。

serverは自身の起動と同時にPhpactorを起動します（待つのは最長10秒）。そこで起動できなかった場合は、最初のLSP呼び出しが
Phpactorを起動し、エラーを返します。Phpactorは起動直後、workspaceの全ファイルを数え終えるまで何にも答えません。
約34万ファイルのアプリでは約25秒かかりました。`timeout`のメッセージは、起動直後の呼び出しは大きなworkspaceでは
上限を超えることがあり、もう一度呼べばたいてい通ることを伝えます。

保存済みdocumentの外を指す位置は`invalid_input`（エラーコード`invalid_position`）で拒否され、メッセージは存在しない行（最終行つき）か、
行末を超えたcharacter（その行のUTF-16長つき）のどちらが原因かを示します。メッセージの行とcharacterは0-basedで、長さはUTF-16 code unit数です。

存在しないpathは`not_found`で拒否され、メッセージは探した起点のworkspace rootを示します。pathは常に
server起動時のworkspaceを起点に解決されます。git worktreeや別のcheckoutで作業していても、読むのは
起動時のworkspaceのファイルです。

## 安全境界

全33 toolはread-onlyです。MCP serverは次の操作を行いません。

- BEAR applicationや任意PHPの実行
- templateのrender
- source fileの編集や生成
- Composer、test、migration、deploymentの実行
- network access
- workspace外のfileの公開
- 任意コマンド、workspace root、実行ファイル、任意LSP methodのtool引数からの指定

workspace rootとPhpactor commandはserver起動時に固定されます。tool callは、保存済みsourceから
得られる事実だけを問い合わせます。


## DI/AOPツールの使い分け

「このcontextでこの型はどこから来るか」「このResource methodにどのinterceptorが候補として並ぶか」のような
質問には、`bear_di_binding_lookup`または`bear_aop_applications`を使い、`applicationContext`を明示します。
context名が分からなければ、まず`bear_app_context_list`で起動コード上の候補と出典を調べます。`bootstrap/`が返す無名関数や`Bootstrap`クラスにcontextを渡す入口（例：`(require 'bootstrap/…')('prod-…', …)`）も、ソースから呼び出しを特定できれば候補に含まれます。追えなかった呼び出しは`unresolved`に残り、追える形は`coverage.forwarderForms`に示されます。候補が複数ある場合、
利用者の意図に合うcontextを選びます。Module群の関係を概観する必要があるときだけ`bear_di_module_tree_read`を使います。
専用のModule閲覧画面は前提にせず、結果の`path`/`line`とprovenanceから宣言元を開いて確認します。

`bear_di_binding_lookup`はinstalled dependencyを含むsource compositionをたどれます。対して
`bear_di_module_tree_read`のModule mapはworkspace内に限られます。どちらも保存済みsourceに基づく診断です。
`source_selected`は実行時の確定ではなく、未知条件が残る場合は`provisional`です。束縛先がsourceでは決まらない
条件（例：環境変数を比べる三項演算子）で選ばれる場合は`branch_dependent`になり、`selected`に`target`はありません。
代わりに`selected.branches`が候補ごとに`target`と`when`（`condition_true`／`condition_false`）を、
`selected.condition`が条件の`path`・`line`と読んでいる環境変数名を返します。候補はどれか1つに決めず、すべて示します。
AOPでは、このように束縛されたResourceを`resource_binding_branch`として未解決に入れます。AOPの一致候補もPHPを実行せずに
Ray.Aopのattribute source modelから求めるため、実際のpointcut評価やweavingを観測した結果ではありません。
設定値は返しません。各結果のunknown、unresolved、total、truncatedとsource位置を確認してください。

### URLパスとResourceの識別

`bear_route_lookup` の既定はルート名検索です。URLパスからは
`{"route":"/latest","input":"path","httpMethod":"GET"}` と指定します。
`aura.route.php` と `var/conf/aura.route.php` の静的な完全一致パスを対象とし、メソッド省略時は複数候補を保持します。
パターン・条件分岐・ルート設定変更は `coverage.routing.unresolved` に残ります。
`canonicalUri` はクラス規約から導く識別子、`routeUri` はルート名由来です。
`resource.uri` は解決に使った識別子で、`resolvedVia: "heuristic"` は候補探索によるものです。
bootstrapの実行時URI書き換えやルート優先順位は評価しません。

属性一覧は `provenanceDetail: "summary"` で出典を短縮できます（既定 `full`）。
`coverage.provenance` に、この応答に集めた出典の件数・鮮度・省略件数を返します。

### テンプレート依存候補

`bear_template_for_resource` に `includeDependencies: true` を指定すると、Twigの静的な
include・extends・embed・use・import・fromと関数呼び出しから依存候補を返します。
`dependencies.edges` の条件情報はそのソース内のものです。呼び出し元の条件や
継承・マクロの実行条件を評価しないため、無条件の表示を保証しません。
`dependencies.resources` は `resource(...)` 呼び出しで、Resourceの実行や展開はしません。
動的な参照、未発見、循環、探索上限は結果に明示します。`complete` は対応構文の探索範囲内の
完全性であり、実行時に描画される全テンプレートを保証しません。Qiqの依存グラフは未対応です。
