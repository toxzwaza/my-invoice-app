# Laravel + Inertia + Vue で「個人用 見積書・請求書 管理システム」を作る（Cursor向け手順/指示)

> 目的:ログイン不要の個人用アプリ  
> 機能:取引先マスタ選択 / 見積・請求の作成・編集・一覧 / 明細行 / 複製ボタンで丸ごとコピー→編集 / 印刷(ブラウザ印刷でPDF保存)

---

## 0. 前提
- PHP 8.2+
- Laravel 10/11 どちらでもOK(ここでは Laravel 11 想定)
- DB:SQLite(最短) or MySQL(運用向き)
- Inertia + Vue 3

---

## 1. 新規プロジェクト作成
```bash
composer create-project laravel/laravel invoice_app
cd invoice_app
```

### SQLite を使う場合(最短)
```bash
touch database/database.sqlite
```

`.env` を編集:
```
DB_CONNECTION=sqlite
# DB_DATABASE=/absolute/path/to/database.sqlite(必要なら指定)
```

## 2. Inertia + Vue 導入
```bash
composer require inertiajs/inertia-laravel
php artisan inertia:middleware
npm i
npm i @inertiajs/vue3
```

### Vue 3 セットアップ(Laravel標準がVite前提の場合)
```bash
npm i vue
```

`resources/js/app.js`(Laravelデフォルトを Inertia 構成に):
```javascript
import './bootstrap'
import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'

createInertiaApp({
  resolve: (name) => import(`./Pages/${name}.vue`),
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el)
  },
})
```

`resources/views/app.blade.php` を Inertia 用に:
```html
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  @vite('resources/js/app.js')
  @inertiaHead
</head>
<body>
  @inertia
</body>
</html>
```

`app/Http/Middleware/HandleInertiaRequests.php` が作成済みであることを確認。

## 3. ルーティング方針
- `/companies`:取引先マスタ CRUD
- `/estimates`:見積 CRUD + 複製 + 印刷
- `/invoices`:請求 CRUD + 複製 + 印刷

ログイン不要なので認証ミドルウェアは付けない。

## 4. マイグレーション作成
```bash
php artisan make:model Company -m
php artisan make:model Estimate -m
php artisan make:model EstimateItem -m
php artisan make:model Invoice -m
php artisan make:model InvoiceItem -m
```

### 4-1. companies
`database/migrations/*create_companies_table.php`
```php
Schema::create('companies', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('department')->nullable();
    $table->string('person')->nullable();
    $table->string('email')->nullable();
    $table->string('tel')->nullable();
    $table->string('postal_code')->nullable();
    $table->string('address1')->nullable();
    $table->string('address2')->nullable();
    $table->text('note')->nullable();
    $table->timestamps();
});
```

### 4-2. estimates / estimate_items
`database/migrations/*create_estimates_table.php`
```php
Schema::create('estimates', function (Blueprint $table) {
    $table->id();
    $table->string('estimate_no')->unique();
    $table->foreignId('company_id')->constrained()->cascadeOnDelete();
    $table->date('issue_date');
    $table->date('valid_until')->nullable();
    $table->string('title')->nullable();
    $table->text('message')->nullable();
    $table->text('note')->nullable();
    $table->unsignedInteger('tax_rate')->default(10);
    $table->timestamps();
});
```

`database/migrations/*create_estimate_items_table.php`
```php
Schema::create('estimate_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('estimate_id')->constrained()->cascadeOnDelete();
    $table->unsignedInteger('sort')->default(0);
    $table->string('name');
    $table->text('description')->nullable();
    $table->unsignedInteger('quantity')->default(1);
    $table->unsignedInteger('unit_price')->default(0); // 円(整数)
    $table->string('unit')->nullable();
    $table->timestamps();
});
```

### 4-3. invoices / invoice_items(請求は支払期限など追加)
`database/migrations/*create_invoices_table.php`
```php
Schema::create('invoices', function (Blueprint $table) {
    $table->id();
    $table->string('invoice_no')->unique();
    $table->foreignId('company_id')->constrained()->cascadeOnDelete();
    $table->date('issue_date');
    $table->date('due_date')->nullable(); // 支払期限
    $table->string('title')->nullable();
    $table->text('message')->nullable();
    $table->text('note')->nullable();
    $table->unsignedInteger('tax_rate')->default(10);
    $table->timestamps();
});
```

`database/migrations/*create_invoice_items_table.php`
```php
Schema::create('invoice_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
    $table->unsignedInteger('sort')->default(0);
    $table->string('name');
    $table->text('description')->nullable();
    $table->unsignedInteger('quantity')->default(1);
    $table->unsignedInteger('unit_price')->default(0);
    $table->string('unit')->nullable();
    $table->timestamps();
});
```

### migrate 実行
```bash
php artisan migrate
```

## 5. Eloquent リレーション設定

### Company
`app/Models/Company.php`
```php
class Company extends Model {
  protected $fillable = ['name','department','person','email','tel','postal_code','address1','address2','note'];
}
```

### Estimate / EstimateItem
`app/Models/Estimate.php`
```php
class Estimate extends Model {
  protected $fillable = ['estimate_no','company_id','issue_date','valid_until','title','message','note','tax_rate'];
  protected $casts = ['issue_date'=>'date','valid_until'=>'date'];
  public function company(){ return $this->belongsTo(Company::class); }
  public function items(){ return $this->hasMany(EstimateItem::class)->orderBy('sort'); }
}
```

`app/Models/EstimateItem.php`
```php
class EstimateItem extends Model {
  protected $fillable = ['estimate_id','sort','name','description','quantity','unit_price','unit'];
  public function estimate(){ return $this->belongsTo(Estimate::class); }
}
```

### Invoice / InvoiceItem(同様)
`app/Models/Invoice.php`
```php
class Invoice extends Model {
  protected $fillable = ['invoice_no','company_id','issue_date','due_date','title','message','note','tax_rate'];
  protected $casts = ['issue_date'=>'date','due_date'=>'date'];
  public function company(){ return $this->belongsTo(Company::class); }
  public function items(){ return $this->hasMany(InvoiceItem::class)->orderBy('sort'); }
}
```

`app/Models/InvoiceItem.php`
```php
class InvoiceItem extends Model {
  protected $fillable = ['invoice_id','sort','name','description','quantity','unit_price','unit'];
  public function invoice(){ return $this->belongsTo(Invoice::class); }
}
```

## 6. コントローラ作成
```bash
php artisan make:controller CompanyController
php artisan make:controller EstimateController
php artisan make:controller InvoiceController
```

## 7. ルーティング作成(複製ルートが肝)
`routes/web.php`
```php
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\EstimateController;
use App\Http\Controllers\InvoiceController;

Route::get('/', fn() => redirect()->route('estimates.index'));

Route::resource('companies', CompanyController::class)->except(['show']);

Route::resource('estimates', EstimateController::class)->except(['show']);
Route::post('estimates/{estimate}/duplicate', [EstimateController::class,'duplicate'])->name('estimates.duplicate');
Route::get('estimates/{estimate}/print', [EstimateController::class,'print'])->name('estimates.print');

Route::resource('invoices', InvoiceController::class)->except(['show']);
Route::post('invoices/{invoice}/duplicate', [InvoiceController::class,'duplicate'])->name('invoices.duplicate');
Route::get('invoices/{invoice}/print', [InvoiceController::class,'print'])->name('invoices.print');
```

## 8. 見積:EstimateController(作成/更新/複製/印刷)
Cursorには「このファイルを丸ごと作成して」と指示すればOK

`app/Http/Controllers/EstimateController.php`

- `index`:一覧 + 検索
- `create`:初期値(会社プルダウン用 companies を渡す)
- `edit`:items と company を load
- `store/update`:ヘッダ + items を transaction 保存
- `duplicate`:見積を丸ごとコピーして edit にリダイレクト
- `print`:印刷用 Inertia ページへ

実装は前回提示のコントローラをそのまま貼り付ければOK
- `nextEstimateNo()` を含める
- `calcTotals()` を含める
- `validated()` を含める

**Cursorへの指示例:**
```
app/Http/Controllers/EstimateController.php を新規作成。前回提示の完全版を貼り付けて。route名も一致させて。
```

## 9. 請求:InvoiceController
EstimateController をコピペして
- `estimate_no` → `invoice_no`
- `valid_until` → `due_date`
- `Estimate/EstimateItem` → `Invoice/InvoiceItem`

に置換して作る。

**Cursorへの指示例:**
```
EstimateController をベースに InvoiceController を作成し、invoice_no と due_date に対応させて。duplicate/print も実装して。
```

## 10. CompanyController
最低限:
- `index`:一覧
- `create/edit`:フォーム
- `store/update/destroy`:CRUD

**Cursorへの指示例:**
```
CompanyController を作成し、Inertiaで Companies/Index と Companies/Edit をレンダー。簡易CRUDでOK。
```

## 11. Inertia Pages(Vue)を作る

### 11-1. ディレクトリ
```
resources/js/Pages/Companies/Index.vue
resources/js/Pages/Companies/Edit.vue

resources/js/Pages/Estimates/Index.vue
resources/js/Pages/Estimates/Edit.vue
resources/js/Pages/Estimates/Print.vue

resources/js/Pages/Invoices/Index.vue
resources/js/Pages/Invoices/Edit.vue
resources/js/Pages/Invoices/Print.vue
```

## 12. Vue実装の要件(重要)

### 12-1. 会社マスタ選択
- Edit画面のヘッダに `company_id` の select を用意
- props で `companies: [{id,name}]` を受け取り表示

### 12-2. 明細行(items)
- `items` は配列で管理(行追加/削除)
- 行順は配列index → 保存時 `sort` をコントローラが付ける
- 小計:`quantity * unit_price`
- 合計:itemsの合計 + 税

### 12-3. 複製ボタン
- 一覧で `router.post(route('estimates.duplicate', id))`
- サーバ側で複製完了後 edit へ redirect される → そのまま編集可能

## 13. Cursor向け:Vue画面を一気に作らせる指示テンプレ
以下を Cursor にそのまま貼って指示してください。

### 指示(Estimates/Edit.vue)
`resources/js/Pages/Estimates/Edit.vue` を作成

要件:
- props: mode(create|edit), companies, estimate
- フォーム:estimate_no, company_id, issue_date, valid_until, title, message, note, tax_rate
- itemsテーブル:name/description/quantity/unit/unit_price、行追加・削除ボタン
- 合計表示:subtotal/tax/total をリアルタイム計算
- 保存ボタン:createなら POST /estimates、editなら PUT /estimates/{id}
- 印刷ボタン:edit時のみ表示、/estimates/{id}/print に遷移

**Cursorへの指示文(コピペ)**
```
resources/js/Pages/Estimates/Edit.vue を作成してください。
Inertia + Vue3 のComposition APIで実装。
props は mode, companies, estimate。
estimate をフォーム状態にし、items配列の行追加/削除、subtotal/tax/total のリアルタイム計算を表示。
保存ボタンは mode=create なら router.post(route('estimates.store')), mode=edit なら router.put(route('estimates.update', estimate.id)).
edit時のみ印刷ボタンを表示し route('estimates.print', estimate.id) に遷移。
シンプルなHTMLでOK。バリデーションエラー表示も付けて。
```

### 指示(Estimates/Index.vue)
```
resources/js/Pages/Estimates/Index.vue を作成。
一覧テーブルに estimate_no, company.name, issue_date, title を表示。
各行に 編集(route('estimates.edit'))、複製(router.post(route('estimates.duplicate')))、印刷(route('estimates.print'))を付ける。
上部に新規作成ボタン(route('estimates.create'))。
検索欄 q でフィルタ(router.get でクエリ維持)。
```

### 指示(Estimates/Print.vue)
```
resources/js/Pages/Estimates/Print.vue を作成。
props: estimate, totals。
A4印刷前提のレイアウト(会社情報、見積番号、発行日、件名、明細、合計)。
window.print() を呼べる「印刷」ボタンを付ける。
印刷時はボタン等を非表示にするCSSを入れる。
```

## 14. まずは「見積だけ」完成 → 次に請求へ展開
請求は見積のVue/Controllerを複製して名称だけ置換すると最速。

**Cursor指示:**
```
Estimates 一式が動いたら Invoices を同構成で作成し、due_date と invoice_no に置換。
```

## 15. 起動
```bash
npm run dev
php artisan serve
```

ブラウザ:
```
http://127.0.0.1:8000/
```

## 16. "個人用"で実用度を上げる追加(任意)
- 発行元情報(自分の住所/屋号/振込先)を settings テーブルで保持
- ステータス:下書き/送付済/入金済
- 見積→請求変換(見積から請求書を1クリック生成)

## 17. 追加で必要なら(次のステップ)
このプロジェクトをより「実運用」寄りにするなら、以下を決めると設計が固まります。

- 見積番号/請求番号のルール(例:E-YYYYMMDD-0001 / I-YYYYMMDD-0001)
- 税:外税固定 or 内税、端数処理(切捨て/四捨五入)
- 会社ごとに「敬称」「宛名フォーマット」「支払サイト」を持たせるか

(決めなくても作れます。まずは最小でOK)
