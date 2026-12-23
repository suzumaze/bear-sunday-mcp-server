# ユースケース

BEAR.Sunday MCP Serverは、保存済みの1つのworkspaceについて、AIクライアントへ構造化された
事実を提供します。テキスト検索を完全に置き換えるものではありません。対応済みのBEAR概念は
最初にSemantic toolで調べ、返されたファイルを読み、Semantic Model外のコードだけを検索します。

利用できる33 toolの入力と結果は[MCPツール一覧](tools.ja.md)、実装・検証状況は
[プロジェクト現在地点](project-status.ja.md)にまとめています。`qr-graph`や意味ログとの使い分けは
[3つの道具の選び方](choosing-a-tool.ja.md)を見てください。

## AIクライアント用Skill

同梱する[`bear-semantic` Skill](../skills/bear-semantic/SKILL.md)は、AIにこの文書の基本手順を
適用させます。既知のBEAR識別子にはsemantic toolを先に使い、statusとprovenanceを確認し、
対象外の部分だけを検索します。MCPを利用できない場合は、通常のLSP、`rg`、source確認へ
fallbackします。

SkillはMCP serverをinstall・起動・設定しません。また、BEAR applicationのComposer依存にも
なりません。MCP serverの接続とSkillの登録は、それぞれAIクライアント側で行います。

## Grepとの違い

| 質問 | テキスト検索 | Semantic MCPの結果 |
|---|---|---|
| project全体で静的に不整合な箇所はどこか | 独立した検索を繰り返し、未走査部分は分からない | 走査件数・打ち切り・skip情報を伴うbounded diagnostics |
| JSON SchemaやALPSをまだ導入していない箇所はどこか | 属性と規約fileを個別検索し、適用可能性や網羅性は人が判断 | methodごとのsurface状態とboundedなproject集計 |
| 明示したcontextで型やResourceに何が組み込まれるか | Moduleやattributeの断片を追い、経路と不明点を手で整理 | source由来のbinding選択・破棄候補、Resource methodごとのAOP候補と根拠位置 |
| Resource URIの実装は何か | 一致した文字列やクラス名の断片 | 正規化URI、FQN、workspace相対path |
| Resourceの公開APIは何か | `on*` methodを個別検索 | public `on*` methodと宣言されたparameter type |
| Resourceはどこで使われるか | 同じ文字列をすべて表示 | 同じcanonical Resourceへ解決された静的参照 |
| 誰がLink/Embedしているか | 属性テキストを人が解釈 | 種類付きのincoming/outgoing Link・Embed relation |
| Route、SQL ID、templateの実体は何か | 候補となる文字列一致 | 解決済みtarget、または明示的なsemantic failure status |
| ALPS descriptorは何と関係するか | JSON文字列の一致 | 明示されたlocal descriptor relationship |
| cache属性やResource属性はどこにあるか | short name、alias、comment、動的値が混在 | FQN allowlist済みのclass/method facts、型付きstatic引数、明示的な`dynamic` marker |
| Resource、Schema、ALPSの名前がずれていないか | 個別検索後に人が集合比較 | 面ごとのstatusと決定的なpresence matrix |

すべての検索問題をsemanticに扱うとは主張しません。コメント、任意の設定、未対応のframework拡張、
動的に組み立てられた値は、引き続きsource確認やテキスト検索が必要です。

## 1. Project全体の静的不整合を監査する

質問例:

```text
このprojectを静的に証明できる不整合について監査し、findingと、skipまたは打ち切られた検査を
分けて報告してください。
```

`bear_project_diagnostics`を使い、itemを解釈する前に`total`、`offset`、`truncated`、`scannedFiles`、
`scannedResources`、`resourceScanTruncated`、`skippedChecks`を確認します。個別の保存済みfileや
明示的参照が壊れていても外側のqueryは`ok`のままで、その失敗がdiagnostic itemになります。
概要を掴む最初の問い合わせは`limit: 20`程度の小さなpageにすると、全件の`total`と走査範囲を
保ったまま返却明細を減らせます。全件監査が必要なら`truncated`がfalseになるまで、実際の返却件数だけ
`offset`を進めて取得します。findingは静的な根拠であり、runtime behaviorや
architectureの良し悪しを判定するものではありません。

## 2. JSON Schema・ALPS導入を計画する

質問例:

```text
このprojectのcontract coverageを示してください。未導入候補と、dynamicまたはunresolvedな宣言を
分け、gapをerror扱いせずに小さな最初の導入batchを提案してください。
```

`bear_contract_coverage`を`gapsOnly: true`と小さな初回`limit`（例: 20）で使い、
`total`、`matchingTotal`、`offset`、
`truncated`、`scannedResources`、`analyzedResources`、`resourceScanTruncated`を確認します。
`scheme: "page"`または`"app"`でpagination前にURI schemeを選べます。`summary.schemes`は
全projectの内訳のままです。URI schemeだけではHTML/JSON表現や公開範囲を証明できず、
`absent`もSchemaが必須という意味ではありません。導入対象はprojectの境界で判断します。
`summary`は明細のpage sizeや`gapsOnly`とは独立した全体集計です。必要な明細だけを追加取得し、
全件一覧が必要なら`truncated`がfalseになるまで返却件数だけ`offset`を進めます。各Resource methodについてrequest
Schema、response Schema、ALPSを`available`、`absent`、`dynamic`、`unresolved`、
`not_applicable`に分けます。UIではrequest Schemaの`not_applicable`を「No request fields」と表示します。
`covered`は適用対象surfaceが静的に利用可能という意味だけで、
code品質scoreではありません。`absent`を導入候補にし、`dynamic`はsourceを確認し、明示参照が
壊れた`unresolved`は新しいartifactを生成する前に解決します。`coveredMethods`を増やすための
placeholder一括生成は行わず、1つの一貫したResource workflowを選び、既存のSchema・ALPS規約に
合わせます。

MCP Apps対応hostでは、同じ結果をinteractiveなread-only viewでも表示できます。summary barと
table filterは既存`structuredContent`の表示であり、別のcoverage計算ではありません。`absent`は
errorではなく任意の導入候補のまま扱い、`resourceScanTruncated`とresult打ち切りは未走査範囲が
あるwarningとして明示します。UI非対応hostには従来と同じsemantic resultを返します。
Resource methodを選ぶと3つのsurfaceの明細を確認できます。source操作はworkspace相対pathを
`ui/message`でhost assistantに渡します。editorを開けるかどうかはhost次第で、対応しない場合も
pathをコピーできます。

## 3. 未知のプロジェクトを把握する

質問例:

```text
このBEAR.Sundayプロジェクトを要約してください。Resource数とPage/App Resourceの先頭を一覧し、
入口に見えるResourceを詳しく説明してください。
```

Resource一覧で`truncated: true`なら、返却item数だけ`offset`を進めて次ページを取得します。
最大200件は1ページのサイズ上限であり、inventory全体の打ち切りではありません。

代表的なtool sequence:

1. `bear_project_info`
2. `scheme: page`を指定した`bear_resource_list`
3. `scheme: app`を指定した`bear_resource_list`
4. 選択したURIへの`bear_resource_describe`

アプリケーションを実行せずに、semantic protocol、利用可能なrequestとproject capability、Resource一覧、method、
relation、template、schemaを把握できます。

## 4. Resource変更の影響範囲を調べる

質問例:

```text
app://self/userを変更する前に、public method、外向きLink/Embed、incoming relation、
静的参照、template、schemaを表示してください。
```

代表的なtool sequence:

1. `bear_resource_describe`
2. `bear_resource_references`
3. `bear_resource_incoming_relations`

返されたpathとrangeから、関係するファイルだけを開けます。件数制限された結果には`total`と
`truncated`があります。`truncated`がtrueなら、返されたpageを全件と判断してはいけません。
incoming relationの`unresolvedTotal`が0でなければ、行き先が式で書かれたLink/Embedがあり、
`total`は下限です。

## 5. Request surfaceを追跡する

一度に1つの具体的な質問をします。

```text
Route /article/detailをPage Resourceへ解決してください。
page://self/article/detailのTwig templateを探してください。
app://self/articleのresponse schemaを表示してください。
query ID article_detailのSQLファイルを探してください。
ALPS descriptor goArticleを説明してください。
```

対応するtoolは`bear_route_lookup`、`bear_template_for_resource`、`bear_schema_lookup`、
`bear_sql_lookup`、`bear_alps_descriptor_lookup`です。

解決は意図的に保守的です。動的な式、custom loader、外部ALPS link、曖昧な規約は推測しません。

## 6. Resource属性を監査する

質問例:

```text
App ResourceのCacheable、NoHttpCache、Purge、PurgeAll、Refresh、RefreshCache、DependsOn、
Link、Embed、JsonSchema、Alps属性を監査し、静的引数と動的式を分け、file単位の失敗も
表示してください。
```

workspaceのbounded viewには`bear_resource_attribute_index`、単一Resourceの詳細には
`bear_resource_attributes`を使います。indexには`total`/`truncated`とResourceごとの独立した
`status`があるため、1つの壊れたfileで他のfactsを失いません。文書化されたFQNだけを認識し、
application PHPは実行しません。評価するのは、定数の式で書かれた`src`・`href`・`rel`・`uri`だけで、
sourceから求めます（引数は`dynamic`のままで、`evaluated`が加わります）。属性ごとに書かれた場所
（`file`・`line`・`declaringClass`）が付き、Resourceが書き直した`onGet()`にある`#[DependsOn]`は
`origin: overridden`になります。Resourceが宣言したlayoutは`layout`で返ります。
返るのは宣言であり、効果ではありません。`DependsOn`、`RefreshCache`、`NoHttpCache`などが
どこに宣言されているかを返し、その宣言が効くかどうかは判断しません。
両toolは引数policyを`explicit_only`として返します。属性で省略された引数はconstructorにdefaultが
無いことを意味せず、install済みpackageのdefault値を展開・推測しません。

## 7. context内のDI bindingとAOP候補を調べる

質問例:

```text
起動コードで宣言されたcontext候補を出典付きで示してください。このアプリで使うcontextはAppです。
そのcontextについて、指定した型のbinding選択候補とModule経路を示し、衝突・unknown・source位置も含めてください。
さらにResource methodへのAOP適用候補とinterceptor順を示し、未解決pointcutも残してください。
保存済みsourceから分かる範囲に限定し、runtimeの確定結果とは扱わないでください。
```

まず`bear_app_context_list`で起動コード上の候補とsource位置を確認します。利用者が指定したcontextを
`bear_di_binding_lookup`と`bear_aop_applications`に明示します。候補が複数なら自動で選ばず、どの構成を調べるか
利用者に確認します。前者はbindingの選択・破棄候補と組み込み経路を、後者はResource methodごとのinterceptor候補と
順番を返します。unknownがあるbindingは`provisional`、束縛先が条件で分かれるbindingは両方の候補を持つ`branch_dependent`となり、AOP側はunresolved pointcut数やunknown総数を確認します。

結果の`path`、`line`、provenanceから宣言元を開いて確認できます。全Moduleを一覧する専用画面は必要条件ではありません。
`bear_di_module_tree_read`は関係の概観が必要なときの補助で、contextなしではworkspace内Module map、contextありでは
source graphを返します。vendor Moduleはこのmapでは展開しません。一方、binding lookupはinstalled dependencyを含む
source compositionを追えます。いずれも実行済みアプリの観測ではありません。binding優先順位の実行時確定、AOP pointcutの
runtime評価、interceptor weavingは証明しません。直接宣言だけを調べるときは、従来どおり`bear_di_bindings`、
`bear_aop_pointcuts`、`bear_di_module_declarations`を使います。

## 8. PHP attribute定義とAOP condition参照を調べる

質問例:

```text
このprojectと依存packageで利用可能なPHP attribute定義、target、constructor signature、docblock、source位置を調べてください。
App contextで参照されるAOP condition attributeも示してください。参照を適用済みの証拠として扱わないでください。
```

`bear_attribute_catalog`はComposer source mapからattribute定義を見つけ、contextを指定した場合はAOP conditionによる参照も
追加します。参照先attributeがどこで定義されるかは返されたsource位置から確認します。これは定義・参照カタログであり、
Resourceへの適用やruntime評価を証明しません。`total`、`scanTruncated`、`unknownTotal`とpaginationを確認します。

## 9. Contract名のpresenceを比較する

質問例:

```text
app://self/userのonPostについて、Resource parameter、request JSON Schema、
ALPS operation descriptor間のrequest名presenceを比較してください。
```

`schemaKind: request`で`bear_contract_compare`を使います。各面は独立した`status`、`subject`、
名前を返し、2面以上が利用できる場合だけ比較を生成します。同名は綴りのpresenceの根拠にすぎず、
型、制約、意味、runtime互換性の一致を証明しません。response比較のResource body面は、直線的な
sourceがliteral-key `$this->body`の完全なshapeを証明できる場合だけ利用でき、dynamicまたは
条件付きの構築は`unsupported`のままです。

## 10. 正確なsource位置から移動する

保存済みファイルとcursor位置が分かる場合は、標準LSP toolを使います。

- `lsp_definition`
- `lsp_type_definition`
- `lsp_references`
- `lsp_hover`
- `lsp_completion`
- `lsp_document_links`
- `lsp_document_symbols`
- `lsp_workspace_symbols`

lineとcharacterは0-basedで、characterはLSPのUTF-16規約です。Resource URIなどのBEAR識別子は
分かるが信頼できるcursor位置がない場合は、identifier-basedのBEAR toolを優先します。

`lsp_workspace_symbols`はdocument symbolより対象が狭く、Phpactor indexのclass、function、constant
recordだけを返し、methodは対象外です。index freshnessは`unknown`なので、空結果だけでは不存在を
証明できず、新規保存fileがまだindexに無い可能性もあります。既知fileには
`lsp_document_symbols`、method探索や結論不能な空結果にはsource検索を使います。

## 11. AIが生成した変更を検証する

サーバー自身はファイルを編集しませんが、保存した変更がIDEと同じsemantic layerから認識されるかを
確認できます。

1. 通常のcoding workflowでファイルを生成・編集する。
2. ファイルを保存する。
3. `bear_resource_list`にResourceが現れることを確認する。
4. `bear_resource_describe`でmethodとrelationを確認する。
5. `bear_resource_attributes`で対応属性を再取得する。
6. 変更したrequest/response面を`bear_contract_compare`で比較する。
7. schemaとtemplateを解決する。
8. 呼び出し元からreferenceまたはdocument linkを確認する。
9. projectのtestとstatic analysisは別に実行する。

これは規約や解決の誤りを検出します。runtime behaviorを証明するものではありません。

## 12. Resourceのbodyのキーと型を調べる

質問例:

```text
page://self/articleListのテンプレートを書く前に、onGetがbodyに入れるキーと、それぞれの型を教えてください。
```

代表的なtool sequence:

1. `bear_resource_describe`
2. 必要なら、`inferredTypes`の`classes`に出たEntityを開く

BEAR.Kataでの結果（一部の項目を省略）:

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

読み方:

- `names`は、sourceから証明できたキーだけです。証明できないmethodは`status: unsupported`と`reason`を
  返します。BEAR.Kataでは61 methodのうち39が`ok`、22が`unsupported`でした。`unsupported`なら
  sourceを読みます。
- `inferredTypes`はPhpactorの型推論で、証明ではありません。`classes`に出たEntityを開けば、
  templateで使えるpropertyが分かります。
- `declaredVariant`は、classのdocblockにある`@property array{...} $body`宣言のうち、証明できたキーに
  合う形の番号です。`none`なら、docblockが古い可能性があります。
- `#[Embed]`で入るキーは、methodが`$this->body`を丸ごと置き換えると消えます。そうした箇所は
  `embedReplacements`に行番号付きで出ます。

## 13. キャッシュされる親が、どの子に頼っているかをたどる

質問例:

```text
app://self/cache/authorを変更します。これを埋め込んだりリンクしたりしている親と、
そのうちキャッシュされるものを洗い出してください。
```

代表的なtool sequence:

1. 子に対する`bear_resource_incoming_relations`（子を指すLink/Embed。ページがresource layoutで
   埋め込む部品も入り、`origin: layout`が付く）
2. `bear_resource_attribute_index`の全ページ（`#[DependsOn(uri: ...)]`が子を指すResourceを探す。
   attributeでの絞り込みはないので、`truncated`がfalseになるまでページを送る。`DependsOn`は
   手順1に出ない。`uri`が1つの文字列リテラルなら、手順3でも見つかる）
3. 子に対する`bear_resource_references`（1つの文字列リテラルで書かれたURI）
4. 見つかった親ごとの`bear_resource_attributes`（`#[Cacheable]`などのcache属性）
5. 子自身の`bear_resource_attributes`（`onGet`の`#[Link(rel: 'collection')]`、書き込みmethodの
   `#[Purge]`、`#[Refresh]`、`#[RefreshCache]`）
6. 親ごとの`bear_resource_describe`の`referencesOut`（`$this->resource->get()`などの直接呼び出し）

BEAR.Kataでの結果（一部の項目を省略）:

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

親の`app://self/cache/authorProfile`には、classに`#[Cacheable]`があります。

読み方:

- Embed、`#[DependsOn]`、Resource clientによる直接呼び出しは、別々の答えとして返ります。
  返るのは、どこに何が宣言されているかです。子の変更が親のcacheへ届くかどうかは、ライブラリの
  規則で決まります。BEAR MCPは、宣言が効くかどうかを判断しません。直接呼び出しは、親の
  `referencesOut`を見て、sourceで確かめます。
- BEAR.QueryRepository 1.21以降では、`#[Embed]`した子が本文つきで実行されると、子に`#[Cacheable]`、
  ETag、Surrogate-Keyがなくても、親の依存になります。子のタグは親の保存タグとSurrogate-Keyに
  入るので、子への書き込みで親が無効になります。`#[CacheableResponse]`や`#[DonutCache]`の
  ページにあるdonut holeは、保存されるときに本文がないので、この規則では依存になりません。
  1.21より前では、この規則が成り立つとは限りません。`composer.lock`で版を確かめます。
- テンプレートの中から`CacheDependencyInterface::depends()`を呼んでも、1.21以降は、
  `#[CacheableResponse]`や`#[DonutCache]`のページの保存済みtemplateにタグが付きません。
  そうした部品は、本文の最上位で`#[Embed]`します。
- `#[DependsOn(uri: ..., key: ...)]`は、`onGet()`に付けて、一覧が行に頼ることを宣言します。
  `key`は、行が入る本文のキーです。classに付けた`#[DependsOn]`は、1.21・1.22では読まれません。
  indexには、classかmethodかという宣言の場所が出ます。Resourceが`onGet()`を書き直していても、親をたどって
  書き直した`onGet()`の`#[DependsOn]`は集めます。それは`origin: overridden`で返ります。`bear_resource_incoming_relations`の
  `total`には`DependsOn`が入りません。手順2を省くか、`truncated`がtrueのまま止めると、親の一覧は下限です。
- 子の側にも宣言があります。行の`onGet`にある`#[Link(rel: 'collection', href: ...)]`は、行への
  書き込みで一覧を消します。`#[Purge]`、`#[Refresh]`、`#[RefreshCache]`は、`onPost`、`onPut`、
  `onPatch`、`onDelete`でだけ働きます。cache属性のないResourceへの書き込みは、そのResource自身の
  キーを無効にします。
- `unresolvedTotal`が0でなければ、行き先が式で書かれたLink/Embed（例:
  `src: $base . '/item'`）がprojectにあります。定数の式（`self::BASE . '/item'`など）で書かれた`src`は
  評価されるので、`unresolved`には入りません。そのどれかがこの子を指しているかもしれないので、
  `total`は下限です。`unresolved`の`expression`と`line`から、sourceを確かめます。
- MCPはcacheの実際の動きを観測しません。interceptorが足すheader、親classの`onGet`が書くheader、
  template helperから描画する部品は対象外なので、sourceを読みます。

書き込みや無効化が実際にどこへ届くかは、BEAR MCPでは出しません。上流の`qr-graph`で計算します。
BEAR MCPは宣言の場所を返し、`qr-graph`はその宣言から届く先を静的にたどります。resource layout
（`AbstractResourceLayout`のEMBED）も含みます。BEAR MCPはlayoutの部品をrelation（`origin: layout`）として
並べますが、書き込みがそこを通って届く先はたどりません。

```bash
composer require --dev bear/query-repository-graph
vendor/bin/qr-graph impact app://self/cache/author --json
```

書き込みmethodを指定するときは、`--method=onPut`を付けます。`dump`と`snapshot`もあります。
projectが`qr-graph.snapshot.txt`をcommitしているなら、それを読んでも構いません。`qr-graph`は
classをアプリのautoloaderで読み込みます。BEAR MCPは`qr-graph`を実行しません。詳しくは
[BEAR.QueryRepositoryGraphのREADME](https://github.com/bearsunday/BEAR.QueryRepositoryGraph)を
見てください。

## 14. `#link=`のURIを、テストの前にたどる

質問例:

```text
app://self/category?id=1#link=self:goCategoryList,self:goAuthor というURIは、最後までたどれますか。
どこかで切れるなら、その場所と、使えるrelを教えてください。
```

`bear_resource_follow_links`に、URIを書かれたまま渡します。

BEAR.Kataでの結果（`walks.default`の`hops`と`end`。一部の項目を省略）:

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

2つ目で切れます。`app://self/categories`の`onGet`には`goAuthor`がなく、使えるのは`goCategory`だけです。
実際に動かしても、BEAR.Resourceは同じ所で`LinkRelException`を投げます。
`#link=self:goCategoryList,self:goCategory?id=1`に直すと、2つとも`ok`になり、実際のリクエストも200を返します。

読み方:

- `walks.default`はBEAR.Resourceの`Linker`、`walks.declared`はストーリーテストが使うLinkerのたどり方です。
  結果が分かれるときは、最初に分かれるhopが`divergesAt`に出ます。
- `unresolved_href`は「切れている」ではなく「行き先をソースから決められなかった」です。今の版では、
  `app://self/author?id={authorId}`のように`{authorId}`をqueryの値に書いた`href`も、`reason: template_in_path`で
  止まります。実際にはたどれることがあるので、このときは動かして確かめます。
- `needs_runtime`と`ambiguous`も、ソースだけでは決まらないという意味です。
- 実際にどうたどったかは、[意味ログ](choosing-a-tool.ja.md)で見ます。

## 15. 結果を安全に解釈する

すべてのBEAR Semantic API resultは同じenvelopeを保ちます。

```json
{
  "status": "ok",
  "data": {},
  "candidates": [],
  "provenance": []
}
```

- `status`は成功、欠落、曖昧、不正入力、parse error、engine unavailableを区別します。
- `data`が存在して非nullになるのは`status: ok`だけで、null memberはstdio wire上で省略されます。
  失敗時の任意の`partial`は、失敗までに確定した
  狭い範囲の事実であり、成功として扱いません。Resource templateだけが無い場合は、解決済み
  Resourceと探索pathをこの形で保持できます。
- `candidates`は推測で1件を選ばず、件数制限された候補を保持します。
- `provenance`は結果の根拠となった保存済みworkspace fileとrangeを示します。
- pathはworkspace相対です。固定されたrootの外にあるファイルは公開しません。
- sourceから読めなかったものは、黙って落とさず`unresolved`などで返します。例えば、行き先が式で
  書かれたLink/Embedは`relationsOutCoverage.unresolved`に式と行番号付きで入ります。

空配列が常に「その概念は存在しない」を意味するとは限りません。結論を出す前に`status`、
capabilities、`available`、`truncated`を確認します。

## 境界

MCP serverはread-onlyで、保存済みファイルだけを扱います。次のことは行いません。

- BEAR applicationや任意PHPの実行
- templateのrender
- コードの編集・生成
- Composer、test、migration、deployment checkの実行
- 動的な式の推測による解決
- runtime cache behaviorの観測
- 未対応概念に対する一般的なsource searchの代替

これらはagent workflow、または専用のruntime evidence providerの責務です。
