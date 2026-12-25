# 3つの道具の選び方

BEAR.Sundayのアプリを調べる道具に、BEAR MCP（このサーバー）、`qr-graph`、意味ログ（Semantic Log）の3つがあります。
どれも同じアプリを別の側から見るもので、代わりにはなりません。[English](choosing-a-tool.md)

| 道具 | 見ているもの | コンテキスト |
|---|---|---|
| BEAR MCP | 保存されたソース。アプリは動かさない | DI・AOPの質問では`applicationContext`で渡す |
| [`qr-graph`](https://github.com/bearsunday/BEAR.QueryRepositoryGraph) | クラスに書かれたキャッシュと依存の宣言。クラスは読み込むが、リクエストは実行しない | 使わない。Moduleを読まないので、キャッシュが有効かどうかは分からない |
| 意味ログ | 実際に動いたリクエストの記録 | 記録したときに動いていたもの。名前はログに残らない |

## 知りたいことから選ぶ

| 知りたいこと | 道具 |
|---|---|
| このURIのクラス・メソッド・スキーマ・テンプレートはどれか | BEAR MCP |
| これを埋め込む・リンクする・呼ぶのは誰か。何行目か | BEAR MCP |
| このコンテキストで何が束縛され、どのインターセプターが掛かるか | BEAR MCP |
| ここに書き込むと、どのキャッシュまで消えるはずか | `qr-graph` |
| キャッシュの届く先が、前の版からどう変わったか | `qr-graph`（`snapshot`） |
| 実際に保存されたか、ヒットしたか、何のタグが消えたか、何msかかったか | 意味ログ |
| 実際に動いた埋め込みが、宣言と合っているか | `qr-graph observe`にログを渡す |

## それぞれに取れないもの

設定や版を変えても、その道具からは分からないものです。

| 道具 | 取れないもの |
|---|---|
| BEAR MCP | 環境変数やデータベースで変わる値、実行時に組み立てられるURI、かかった時間、キャッシュのヒット。読み切れないものは`unresolved`や`provisional`で知らせる |
| `qr-graph` | 宣言されていない依存（`onGet`の中からの呼び出しや、手で書いたタグ）、コンテキストごとの違い、実際に起きたかどうか |
| 意味ログ | 動かしていない経路。ログにないことは「使われていない」証拠にならない。記録用のModuleを入れた環境でしか残らない |

## 1つの題材を3つで見る

[BEAR.Kata](https://github.com/bearsunday/BEAR.Kata)の`app://self/cache/author`（著者）を変更します。
`app://self/cache/author-profile`が、これを`#[Embed]`しています。

**1. どこに書いてあるか（BEAR MCP）。** `bear_resource_incoming_relations`の答え（一部の項目を省略）:

```json
{"kind": "embed", "rel": "author", "sourceUri": "app://self/cache/authorProfile",
 "sourcePath": "src/Resource/App/Cache/AuthorProfile.php", "line": 38}
```

**2. 書き込みはどこまで届くはずか（`qr-graph`）。** `vendor/bin/qr-graph impact app://self/cache/author --method=onPut`の答え:

```text
app://self/cache/author onPut
  app://self/cache/author (refresh, cacheable, ttl: never)
    app://self/cache/author-profile (embed, cacheable, ttl: never)
```

**3. 本当に消えたか（意味ログ）。** 親をGET、著者をPUT、もう一度親をGETした記録です。`vendor/bin/stree`で表示し、
PUTと2回目のGETから主な行だけを抜き出しました。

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

PUTの行に出るのは、著者のタグが無効になったことだけです。親まで届いたことは、次のGETで親が`cache_miss`になったことから
分かります。著者が`cache_hit`なのは、PUTが著者を保存し直したからです。

**4. 宣言と実際を突き合わせる。** `vendor/bin/qr-graph observe <ログ>`の答え（標準エラーの警告は省略）:

```json
{"page":"app://self/cache/author-profile","child":"app://self/cache/author","observed":["depends_on"],"declared":"embedded","verdict":"dependency"}
```

食い違いが出たら、BEAR MCPで宣言の行に戻って直し、もう一度動かします。

- 3つは同じResourceを違うつづりで返すことがあります。BEAR MCPは`authorProfile`、`qr-graph`は`author-profile`、
  ログは呼んだときのつづりです。BEAR MCPには、どちらのつづりでも渡せます。
- BEAR MCPの`bear_aop_applications`は、この`onPut`に掛かる`CommandInterceptor`を並べません。掛ける条件を
  ソースから読み切れないためで、`unresolvedPointcutTotal`が0でないことで知らせます。ログには`command`として出ます。

## 準備

`qr-graph`は`composer require --dev bear/query-repository-graph`で入ります。意味ログは、開発用のコンテキストに
記録用のModuleを入れると残ります。入れ方は[BEAR.EventSourcing](https://github.com/bearsunday/BEAR.EventSourcing)を
見てください。BEAR MCPは、この2つを実行も読み取りもしません。上の例は、BEAR.Kataに`qr-graph` 0.2.0を足し、
BEAR.QueryRepository 1.21.0、BEAR.EventSourcing 0.4.0の`DevObservationModule`で取りました。
