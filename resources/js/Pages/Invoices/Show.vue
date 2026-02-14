<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { computed, ref, watch } from 'vue';
import { DETAIL_COLUMNS, buildVisibleFromSettings, getVisibleKeys } from '@/detailColumns';
import { formatDate } from '@/utils/formatDate';

const props = defineProps({
    invoice: Object,
    linkedEstimate: Object,
    memos: Array,
});

const visibleColumns = ref(buildVisibleFromSettings(props.invoice?.visible_columns));
watch(() => props.invoice?.visible_columns, (v) => {
    visibleColumns.value = buildVisibleFromSettings(v || []);
}, { immediate: false });

const visibleColumnsList = computed(() =>
    DETAIL_COLUMNS.filter(col => visibleColumns.value[col.key])
);

const getCellValue = (row, index, key) => {
    switch (key) {
        case 'no': return index + 1;
        case 'name': return row.name || '—';
        case 'description': return row.description || '—';
        case 'quantity': return row.quantity ?? '—';
        case 'unit': return row.unit || '—';
        case 'unit_price': return row.unit_price != null ? Number(row.unit_price).toLocaleString() : '—';
        case 'subtotal': return ((row.quantity ?? 0) * (row.unit_price ?? 0)).toLocaleString();
        default: return '—';
    }
};

const saveColumnSettings = () => {
    const keys = getVisibleKeys(visibleColumns.value);
    if (keys.length === 0) return;
    router.put(route('invoices.column-settings.update', props.invoice?.id), {
        visible_columns: keys,
        redirect: route('invoices.show', props.invoice?.id),
    }, { preserveScroll: true });
};

const toggleColumn = (key) => {
    if (visibleColumns.value[key]) {
        const visibleCount = DETAIL_COLUMNS.filter(c => visibleColumns.value[c.key]).length;
        if (visibleCount <= 1) return;
    }
    visibleColumns.value = { ...visibleColumns.value, [key]: !visibleColumns.value[key] };
    saveColumnSettings();
};

const memoBody = ref('');
const editingMemoId = ref(null);
const editingBody = ref('');

const startEditMemo = (m) => {
    editingMemoId.value = m.id;
    editingBody.value = m.body;
};
const cancelEditMemo = () => {
    editingMemoId.value = null;
    editingBody.value = '';
};
const saveEditMemo = () => {
    const body = editingBody.value?.trim();
    if (!body) {
        alert('メモを入力してください');
        return;
    }
    router.put(route('invoices.memos.update', [props.invoice.id, editingMemoId.value]), { body }, {
        preserveScroll: true,
        onSuccess: () => { editingMemoId.value = null; editingBody.value = ''; },
    });
};
const deleteMemo = (m) => {
    if (!confirm('このメモを削除しますか？')) return;
    router.delete(route('invoices.memos.destroy', [props.invoice.id, m.id]), { preserveScroll: true });
};

const statusLabel = (val) => {
    const opts = { draft: '下書き', sent: '送付済', paid: '入金済' };
    return opts[val] ?? val ?? '—';
};
const statusBadgeClass = (val) => {
    if (val === 'paid') return 'bg-green-100 text-green-800';
    if (val === 'sent') return 'bg-blue-100 text-blue-800';
    return 'bg-gray-100 text-gray-800';
};

const subtotal = computed(() => {
    const items = props.invoice?.items ?? [];
    return items.reduce((sum, row) => sum + (Number(row.quantity) || 0) * (Number(row.unit_price) || 0), 0);
});
const tax = computed(() => Math.floor(subtotal.value * (Number(props.invoice?.tax_rate) || 0) / 100));
const total = computed(() => subtotal.value + tax.value);

const duplicate = () => {
    if (!confirm('この請求書を複製しますか？')) return;
    router.post(route('invoices.duplicate', props.invoice.id));
};

const submitMemo = () => {
    const body = memoBody.value?.trim();
    if (!body) {
        alert('メモを入力してください');
        return;
    }
    router.post(route('invoices.memos.store', props.invoice.id), { body }, {
        preserveScroll: true,
        onSuccess: () => { memoBody.value = ''; },
    });
};

const pdfInputRef = ref(null);
const uploadPdf = () => {
    const file = pdfInputRef.value?.files?.[0];
    if (!file) {
        alert('PDFファイルを選択してください');
        return;
    }
    router.post(route('invoices.upload-pdf', props.invoice.id), { pdf: file }, { preserveState: true });
    pdfInputRef.value.value = '';
};
</script>

<template>
    <Head title="請求書詳細" />
    <AppLayout>
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-semibold text-gray-800">請求書詳細</h1>
            <div class="flex gap-3">
                <Link
                    :href="route('invoices.edit', invoice.id)"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700"
                >
                    編集
                </Link>
                <button
                    type="button"
                    class="inline-flex items-center px-4 py-2 bg-gray-200 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300"
                    @click="duplicate"
                >
                    複製
                </button>
                <Link
                    :href="route('invoices.print', invoice.id)"
                    target="_blank"
                    class="inline-flex items-center px-4 py-2 bg-gray-200 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300"
                >
                    印刷
                </Link>
                <Link
                    :href="route('invoices.index')"
                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50"
                >
                    一覧へ
                </Link>
            </div>
        </div>

        <div v-if="$page.props.flash?.success" class="mb-4 p-3 bg-green-100 text-green-800 rounded">
            {{ $page.props.flash.success }}
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- 左: 詳細 -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white border border-gray-200 rounded-lg p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm font-medium text-gray-500">請求番号</p>
                            <p class="mt-0.5 text-gray-900">{{ invoice.invoice_no }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">取引先</p>
                            <p class="mt-0.5 text-gray-900">{{ invoice.company?.name ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">発行日</p>
                            <p class="mt-0.5 text-gray-900">{{ formatDate(invoice.issue_date) || '—' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">支払期限</p>
                            <p class="mt-0.5 text-gray-900">{{ formatDate(invoice.due_date) || '—' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-sm font-medium text-gray-500">件名</p>
                            <p class="mt-0.5 text-gray-900">{{ invoice.title || '—' }}</p>
                        </div>
                        <div class="md:col-span-2" v-if="invoice.message">
                            <p class="text-sm font-medium text-gray-500">メッセージ</p>
                            <p class="mt-0.5 text-gray-900 whitespace-pre-wrap">{{ invoice.message }}</p>
                        </div>
                        <div class="md:col-span-2" v-if="invoice.note">
                            <p class="text-sm font-medium text-gray-500">備考</p>
                            <p class="mt-0.5 text-gray-900 whitespace-pre-wrap">{{ invoice.note }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">税率 (%)</p>
                            <p class="mt-0.5 text-gray-900">{{ invoice.tax_rate ?? 10 }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">ステータス</p>
                            <p class="mt-0.5">
                                <span
                                    class="inline-flex px-2 py-0.5 text-xs font-medium rounded"
                                    :class="statusBadgeClass(invoice.status)"
                                >
                                    {{ statusLabel(invoice.status) }}
                                </span>
                            </p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-sm font-medium text-gray-500 mb-2">PDF（アップロード済みは印刷画面で表示）</p>
                            <div class="flex flex-wrap items-center gap-3">
                                <input
                                    ref="pdfInputRef"
                                    type="file"
                                    accept="application/pdf"
                                    class="block text-sm text-gray-500 file:mr-2 file:py-1 file:px-3 file:rounded file:border-0 file:bg-indigo-50 file:text-indigo-700"
                                />
                                <button
                                    type="button"
                                    class="inline-flex items-center px-3 py-1 bg-gray-200 border border-gray-300 rounded-md text-sm hover:bg-gray-300"
                                    @click="uploadPdf"
                                >
                                    PDFをアップロード
                                </button>
                                <span v-if="invoice?.pdf_path" class="text-sm text-green-600">✓ PDF登録済み</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6">
                        <p class="text-sm font-medium text-gray-500 mb-2">明細</p>
                        <div class="mb-3 p-2 bg-gray-50 rounded border border-gray-100">
                            <p class="text-xs font-medium text-gray-600 mb-2">表示する項目（品名など）</p>
                            <div class="flex flex-wrap gap-x-4 gap-y-1">
                                <label
                                    v-for="col in DETAIL_COLUMNS"
                                    :key="col.key"
                                    class="inline-flex items-center gap-1.5 text-sm text-gray-700 cursor-pointer"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="visibleColumns[col.key]"
                                        @change="toggleColumn(col.key)"
                                        class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    />
                                    <span>{{ col.label }}</span>
                                </label>
                            </div>
                        </div>
                        <div class="overflow-x-auto border border-gray-200 rounded-lg">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            v-for="col in visibleColumnsList"
                                            :key="col.key"
                                            class="px-2 py-2 text-xs font-medium text-gray-500"
                                            :class="[col.width ?? '', col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left']"
                                        >
                                            {{ col.label }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="(row, index) in (invoice.items ?? [])" :key="index">
                                        <td
                                            v-for="col in visibleColumnsList"
                                            :key="col.key"
                                            class="px-2 py-2 text-sm"
                                            :class="[col.align === 'right' ? 'text-right text-gray-900' : col.align === 'center' ? 'text-center text-gray-500' : 'text-left text-gray-900']"
                                        >
                                            {{ getCellValue(row, index, col.key) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="border-t pt-4 mt-4 text-sm text-gray-600">
                        小計: {{ subtotal.toLocaleString() }} 円
                        | 税({{ invoice.tax_rate }}%): {{ tax.toLocaleString() }} 円
                        | <strong>合計: {{ total.toLocaleString() }} 円</strong>
                    </div>
                </div>
            </div>

            <!-- 右: メモ -->
            <div class="lg:col-span-1">
                <div class="bg-white border border-gray-200 rounded-lg p-4 sticky top-4">
                    <h2 class="text-sm font-semibold text-gray-800 mb-3">メモ（管理用・書類には記載されません）</h2>
                    <form @submit.prevent="submitMemo" class="mb-4">
                        <textarea
                            v-model="memoBody"
                            rows="3"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            placeholder="メモを入力..."
                        />
                        <button
                            type="submit"
                            class="mt-2 w-full inline-flex justify-center items-center px-3 py-2 bg-indigo-600 border border-transparent rounded-md font-medium text-xs text-white hover:bg-indigo-700"
                        >
                            登録
                        </button>
                    </form>
                    <div class="space-y-3 max-h-[400px] overflow-y-auto">
                        <div
                            v-for="m in (memos ?? [])"
                            :key="m.id"
                            class="text-sm p-3 bg-gray-50 rounded border border-gray-100"
                        >
                            <template v-if="editingMemoId === m.id">
                                <textarea
                                    v-model="editingBody"
                                    rows="3"
                                    class="w-full rounded border-gray-300 text-sm mb-2"
                                />
                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        class="px-2 py-1 bg-indigo-600 text-white text-xs rounded hover:bg-indigo-700"
                                        @click="saveEditMemo"
                                    >
                                        保存
                                    </button>
                                    <button
                                        type="button"
                                        class="px-2 py-1 bg-gray-300 text-gray-700 text-xs rounded hover:bg-gray-400"
                                        @click="cancelEditMemo"
                                    >
                                        キャンセル
                                    </button>
                                </div>
                            </template>
                            <template v-else>
                                <p class="text-gray-500 text-xs mb-1">{{ m.created_at }}</p>
                                <p class="text-gray-900 whitespace-pre-wrap break-words">{{ m.body }}</p>
                                <div class="mt-2 flex gap-2">
                                    <button
                                        type="button"
                                        class="text-indigo-600 text-xs hover:underline"
                                        @click="startEditMemo(m)"
                                    >
                                        編集
                                    </button>
                                    <button
                                        type="button"
                                        class="text-red-600 text-xs hover:underline"
                                        @click="deleteMemo(m)"
                                    >
                                        削除
                                    </button>
                                </div>
                            </template>
                        </div>
                        <p v-if="!(memos?.length)" class="text-gray-400 text-sm">メモはまだありません</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 元になった見積書 -->
        <section
            v-if="linkedEstimate"
            class="mt-12 pt-8 border-t border-gray-200"
        >
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-800">元になった見積書</h2>
                <Link
                    :href="route('estimates.show', linkedEstimate.id)"
                    class="inline-flex items-center px-3 py-1.5 bg-indigo-100 text-indigo-700 rounded-md text-sm font-medium hover:bg-indigo-200"
                >
                    見積書を表示
                </Link>
            </div>
            <div class="bg-gray-50 rounded-lg border border-gray-200 p-4 space-y-3">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-sm">
                    <div>
                        <span class="text-gray-500">見積番号</span>
                        <p class="font-medium">{{ linkedEstimate.estimate_no }}</p>
                    </div>
                    <div>
                        <span class="text-gray-500">取引先</span>
                        <p class="font-medium">{{ linkedEstimate.company?.name ?? '—' }}</p>
                    </div>
                    <div>
                        <span class="text-gray-500">発行日</span>
                        <p class="font-medium">{{ formatDate(linkedEstimate.issue_date) || '—' }}</p>
                    </div>
                    <div>
                        <span class="text-gray-500">有効期限</span>
                        <p class="font-medium">{{ formatDate(linkedEstimate.valid_until) || '—' }}</p>
                    </div>
                </div>
                <div v-if="linkedEstimate.title" class="text-sm">
                    <span class="text-gray-500">件名</span>
                    <p class="font-medium">{{ linkedEstimate.title }}</p>
                </div>
            </div>
            <div class="mt-3 overflow-x-auto border border-gray-200 rounded-lg bg-white">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-2 py-2 text-left text-xs font-medium text-gray-600 w-8">No</th>
                            <th class="px-2 py-2 text-left text-xs font-medium text-gray-600">品名</th>
                            <th class="px-2 py-2 text-left text-xs font-medium text-gray-600">説明</th>
                            <th class="px-2 py-2 text-right text-xs font-medium text-gray-600 w-20">数量</th>
                            <th class="px-2 py-2 text-left text-xs font-medium text-gray-600 w-16">単位</th>
                            <th class="px-2 py-2 text-right text-xs font-medium text-gray-600 w-24">単価(円)</th>
                            <th class="px-2 py-2 text-right text-xs font-medium text-gray-600 w-24">小計</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr
                            v-for="(row, index) in linkedEstimate.items"
                            :key="index"
                            class="text-gray-700"
                        >
                            <td class="px-2 py-1.5 text-center">{{ index + 1 }}</td>
                            <td class="px-2 py-1.5">{{ row.name || '—' }}</td>
                            <td class="px-2 py-1.5">{{ row.description || '—' }}</td>
                            <td class="px-2 py-1.5 text-right">{{ row.quantity ?? '—' }}</td>
                            <td class="px-2 py-1.5">{{ row.unit || '—' }}</td>
                            <td class="px-2 py-1.5 text-right">{{ (row.unit_price ?? 0).toLocaleString() }}</td>
                            <td class="px-2 py-1.5 text-right">
                                {{ ((row.quantity || 0) * (row.unit_price || 0)).toLocaleString() }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AppLayout>
</template>
