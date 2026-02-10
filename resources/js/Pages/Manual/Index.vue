<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
</script>

<template>
    <Head title="マニュアル" />
    <AppLayout>
        <div class="max-w-4xl mx-auto prose prose-indigo">
            <h1 class="text-3xl font-bold text-gray-900 border-b pb-2">マニュアル</h1>
            <p class="text-gray-600 mt-2">
                個人用・見積書・請求書管理システムの使い方です。ログイン不要で利用できます。
            </p>

            <section class="mt-8">
                <h2 class="text-xl font-semibold text-gray-800 mt-6 mb-3">1. システム概要</h2>
                <ul class="list-disc pl-6 space-y-1 text-gray-700">
                    <li><strong>見積一覧</strong> … 見積書の一覧・新規作成・編集・複製・印刷。見積から請求書を作成できます。</li>
                    <li><strong>請求一覧</strong> … 請求書の一覧・新規作成・編集・複製・印刷。見積連携時は元の見積書を表示できます。</li>
                    <li><strong>取引先</strong> … 取引先マスタの登録・編集・削除。</li>
                    <li><strong>マニュアル</strong> … 本ページ。使い方の説明です。</li>
                </ul>
                <p class="mt-2 text-gray-600">
                    画面上部のナビゲーションで各画面に移動できます。
                </p>
            </section>

            <section class="mt-8">
                <h2 class="text-xl font-semibold text-gray-800 mt-6 mb-3">2. 取引先の管理</h2>
                <p class="text-gray-700">
                    見積・請求を作成する前に、取引先を登録しておきます。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">2-1. 一覧・検索</h3>
                <p class="text-gray-600">
                    「取引先」メニューで一覧を表示します。検索欄に会社名を入力すると絞り込めます。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">2-2. 新規登録</h3>
                <p class="text-gray-600">
                    「新規登録」ボタンから、会社名（必須）・部署・担当者・メール・TEL・住所・備考を入力して保存します。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">2-3. 編集・削除</h3>
                <p class="text-gray-600">
                    一覧の「編集」で内容を変更できます。「削除」で取引先を削除します（関連する見積・請求がある場合は削除できません）。
                </p>
            </section>

            <section class="mt-8">
                <h2 class="text-xl font-semibold text-gray-800 mt-6 mb-3">3. 見積書の作成・管理</h2>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">3-1. 新規作成</h3>
                <p class="text-gray-600">
                    「見積一覧」→「新規作成」で、見積番号・取引先・発行日・有効期限・件名・メッセージ・備考・税率・ステータスを入力します。見積番号は自動で付与されますが、変更も可能です。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">3-2. 明細行（14行固定）</h3>
                <p class="text-gray-600">
                    品名（必須）・説明・数量・単位・単価を、最大14行で入力します。明細は14行固定で、行の追加・削除はありません。空行は保存時に無視され、印刷時は「—」で表示されます。小計・税・合計は自動計算されます。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">3-3. 一覧・詳細・編集（間違い防止）</h3>
                <p class="text-gray-600">
                    一覧の「詳細」をクリックすると、見積の<strong>詳細画面</strong>（読み取り専用）が開きます。詳細画面の「編集」ボタンで編集画面に移り、内容を変更できます。一覧からいきなり編集せず、一度詳細で確認してから編集する流れで、誤操作を防ぎます。
                </p>
                <p class="text-gray-600 mt-2">
                    <strong>絞り込み</strong> … テキスト検索（見積番号・件名・取引先名・メッセージ・備考・明細から検索）、取引先ドロップダウン、「すべて」「下書き」「送付済」のステータスで一覧を絞り込めます。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">3-4. 複製</h3>
                <p class="text-gray-600">
                    一覧または詳細画面の「複製」で、その見積を丸ごとコピーした新規見積が作成され、<strong>新規見積の詳細画面</strong>に移動します。見積番号は新規番号、ステータスは「下書き」です。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">3-5. 印刷・PDF</h3>
                <p class="text-gray-600">
                    詳細画面または編集画面の「印刷」、一覧の「印刷」リンクで印刷用画面を開きます。「印刷 / PDF保存」でブラウザの印刷ダイアログが開くので、PDFに保存する場合は「PDFに保存」を選択してください。印刷画面の「詳細に戻る」で見積詳細に戻ります。<br />
                    <strong>PDFアップロード</strong> … 編集画面の「PDFをアップロード」で、既に作成したPDFファイルを登録できます。登録すると印刷画面ではそのPDFが表示されます。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">3-6. 見積から請求書を作成</h3>
                <p class="text-gray-600">
                    見積の<strong>詳細画面</strong>または編集画面の「請求書を作成」を押すと、その見積の内容をコピーした新規請求書が作成され、<strong>請求書の詳細画面</strong>に移動します。請求番号は自動付与、ステータスは「下書き」です。作成した請求書は元の見積と紐づき、請求書の詳細・編集画面の下部に「元になった見積書」が表示されます。
                </p>
            </section>

            <section class="mt-8">
                <h2 class="text-xl font-semibold text-gray-800 mt-6 mb-3">4. 請求書の作成・管理</h2>
                <p class="text-gray-600">
                    見積と同様、一覧の「詳細」で<strong>請求書の詳細画面</strong>（読み取り専用）を開き、詳細画面の「編集」で編集画面に移ります。請求番号・取引先・発行日・<strong>支払期限</strong>・件名・メッセージ・備考・明細（14行固定）を入力して作成・編集できます。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">4-1. 一覧・絞り込み検索</h3>
                <p class="text-gray-600">
                    テキスト検索・取引先ドロップダウン・ステータス（「すべて」「下書き」「送付済」「入金済」）で一覧を絞り込めます。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">4-2. 見積連携（元の見積書の表示）</h3>
                <p class="text-gray-600">
                    見積から「請求書を作成」で作った請求書では、請求書の詳細・編集画面の下部に「元になった見積書」が表示されます。「見積書を表示」リンクから元の見積の<strong>詳細画面</strong>に移動できます。見積の内容を変更する場合は、見積詳細画面の「編集」から編集してください。
                </p>
                <h3 class="text-lg font-medium text-gray-800 mt-4 mb-2">4-3. 印刷・PDF</h3>
                <p class="text-gray-600">
                    見積と同様、編集画面の「印刷」で印刷用画面を開き、ブラウザの印刷でPDF保存できます。編集画面で「PDFをアップロード」すると、印刷画面ではそのPDFが表示されます。
                </p>
                <p class="text-gray-600 mt-2">
                    ステータスは「下書き」「送付済」「<strong>入金済</strong>」の3種類です。
                </p>
            </section>

            <section class="mt-8">
                <h2 class="text-xl font-semibold text-gray-800 mt-6 mb-3">5. ステータスについて</h2>
                <p class="text-gray-600">
                    発行済みの見積・請求も同じように管理できるよう、ステータスで状態を区別します。
                </p>
                <ul class="list-disc pl-6 mt-2 space-y-1 text-gray-700">
                    <li><strong>下書き</strong> … 作成中・未送付。新規作成・複製・見積から請求書作成時はここから。</li>
                    <li><strong>送付済</strong> … 取引先に送った状態。</li>
                    <li><strong>入金済</strong> … 請求書のみ。入金が確認できた場合に選択。</li>
                </ul>
                <p class="text-gray-600 mt-2">
                    編集画面でステータスを変更して保存できます。ステータスを変えても編集・印刷・複製は従来どおり利用できます。
                </p>
            </section>

            <section class="mt-8">
                <h2 class="text-xl font-semibold text-gray-800 mt-6 mb-3">6. 起動方法（開発時）</h2>
                <ol class="list-decimal pl-6 space-y-1 text-gray-700">
                    <li><code class="bg-gray-100 px-1 rounded">php artisan key:generate</code> … APP_KEY が未設定の場合のみ実行</li>
                    <li><code class="bg-gray-100 px-1 rounded">php artisan migrate</code> … マイグレーション未実行の場合のみ実行</li>
                    <li><code class="bg-gray-100 px-1 rounded">npm run dev</code> … フロントエンドのビルド・監視</li>
                    <li><code class="bg-gray-100 px-1 rounded">php artisan serve</code> … 別ターミナルでサーバ起動</li>
                </ol>
                <p class="text-gray-600 mt-2">
                    ブラウザで <code class="bg-gray-100 px-1 rounded">http://127.0.0.1:8000</code> にアクセスすると見積一覧が表示されます。
                </p>
            </section>

            <section class="mt-8">
                <h2 class="text-xl font-semibold text-gray-800 mt-6 mb-3">7. その他</h2>
                <p class="text-gray-600">
                    本システムはログイン不要の個人用です。認証は使用していないため、サーバやネットワークのアクセス制限で利用者を制限してください。データベースは .env で設定した MySQL を使用します。
                </p>
            </section>
        </div>
    </AppLayout>
</template>
