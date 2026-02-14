<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import { computed, ref } from 'vue';
import { DETAIL_COLUMNS, buildVisibleFromSettings, getVisibleKeys } from '@/detailColumns';
import { toDateInputValue } from '@/utils/formatDate';

const DEFAULT_VISIBLE_COLUMNS = DETAIL_COLUMNS.map(c => c.key);

const props = defineProps({
    mode: String,
    companies: Array,
    estimate: Object,
    statusOptions: Array,
});

const ITEMS_ROWS = 14;
const emptyRow = () => ({ name: '', description: '', quantity: 1, unit_price: 0, unit: '' });
const padToFourteen = (arr) => {
    const list = arr?.length ? [...arr] : [];
    while (list.length < ITEMS_ROWS) list.push(emptyRow());
    return list.slice(0, ITEMS_ROWS);
};

const form = useForm({
    estimate_no: props.estimate?.estimate_no ?? '',
    company_id: props.estimate?.company_id ?? (props.companies?.[0]?.id ?? null),
    issue_date: toDateInputValue(props.estimate?.issue_date) ?? '',
    valid_until: toDateInputValue(props.estimate?.valid_until) ?? '',
    title: props.estimate?.title ?? '',
    message: props.estimate?.message ?? '',
    note: props.estimate?.note ?? '',
    tax_rate: props.estimate?.tax_rate ?? 10,
    status: props.estimate?.status ?? 'draft',
    visible_columns: Array.isArray(props.estimate?.visible_columns) && props.estimate.visible_columns.length > 0
        ? [...props.estimate.visible_columns]
        : [...DEFAULT_VISIBLE_COLUMNS],
    items: padToFourteen(props.estimate?.items),
    pdf: null,
});

const subtotal = computed(() => {
    return form.items.reduce((sum, row) => sum + (Number(row.quantity) || 0) * (Number(row.unit_price) || 0), 0);
});

const visibleColumnsObject = computed(() => buildVisibleFromSettings(form.visible_columns));

const toggleColumn = (key) => {
    const current = buildVisibleFromSettings(form.visible_columns);
    if (current[key]) {
        const visibleCount = DETAIL_COLUMNS.filter(c => current[c.key]).length;
        if (visibleCount <= 1) return;
    }
    const next = { ...current, [key]: !current[key] };
    const keys = getVisibleKeys(next);
    if (keys.length === 0) return;
    form.visible_columns = keys;
};

const submit = () => {
    if (props.mode === 'create') {
        const file = pdfInputRef.value?.files?.[0];
        form.pdf = file || null;
        form.post(route('estimates.store'), file ? { forceFormData: true } : {});
    } else {
        form.put(route('estimates.update', props.estimate.id));
    }
};

const createInvoice = () => {
    if (!confirm('この見積書から請求書を作成しますか？')) return;
    router.post(route('estimates.create-invoice', props.estimate.id));
};

const pdfInputRef = ref(null);
const selectedPdfName = ref('');
const uploadPdf = () => {
    const file = pdfInputRef.value?.files?.[0];
    if (!file) {
        alert('PDFファイルを選択してください');
        return;
    }
    router.post(route('estimates.upload-pdf', props.estimate.id), { pdf: file }, { preserveState: true });
    pdfInputRef.value.value = '';
};
</script>

<template>
    <Head :title="mode === 'create' ? '見積作成' : '見積編集'" />
    <AppLayout>
        <h1 class="text-2xl font-semibold text-gray-800 mb-6">
            {{ mode === 'create' ? '見積作成' : '見積編集' }}
        </h1>

        <div v-if="$page.props.flash?.success" class="mb-4 p-3 bg-green-100 text-green-800 rounded">
            {{ $page.props.flash.success }}
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">見積番号 *</label>
                    <input
                        v-model="form.estimate_no"
                        type="text"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <InputError :message="form.errors.estimate_no" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">取引先 *</label>
                    <select
                        v-model="form.company_id"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option :value="null">選択してください</option>
                        <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <InputError :message="form.errors.company_id" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">発行日 *</label>
                    <input
                        v-model="form.issue_date"
                        type="date"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <InputError :message="form.errors.issue_date" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">有効期限</label>
                    <input
                        v-model="form.valid_until"
                        type="date"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">件名</label>
                    <input
                        v-model="form.title"
                        type="text"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">メッセージ</label>
                    <textarea
                        v-model="form.message"
                        rows="2"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">備考</label>
                    <textarea
                        v-model="form.note"
                        rows="2"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                </div>
                <div class="md:col-span-2">
                    <input v-model="form.tax_rate" type="hidden" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">ステータス</label>
                    <select
                        v-model="form.status"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                    </select>
                    <InputError :message="form.errors.status" />
                </div>
            </div>

            <div class="border-t pt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ mode === 'create' ? 'PDF（選択すると登録時に一緒に保存）' : 'PDF（アップロード済みは印刷画面で表示）' }}
                </label>
                <div class="flex flex-wrap items-center gap-3">
                    <input
                        ref="pdfInputRef"
                        type="file"
                        accept="application/pdf"
                        class="block text-sm text-gray-500 file:mr-2 file:py-1 file:px-3 file:rounded file:border-0 file:bg-indigo-50 file:text-indigo-700"
                        @change="selectedPdfName = pdfInputRef?.files?.[0]?.name ?? ''"
                    />
                    <template v-if="mode === 'edit'">
                        <button
                            type="button"
                            class="inline-flex items-center px-3 py-1 bg-gray-200 border border-gray-300 rounded-md text-sm hover:bg-gray-300"
                            @click="uploadPdf"
                        >
                            PDFをアップロード
                        </button>
                        <span v-if="estimate?.pdf_path" class="text-sm text-green-600">✓ PDF登録済み</span>
                    </template>
                    <span v-else-if="selectedPdfName" class="text-sm text-gray-600">選択済み: {{ selectedPdfName }}</span>
                </div>
            </div>

            <div class="mb-3 p-3 bg-gray-50 rounded border border-gray-100">
                <p class="text-xs font-medium text-gray-600 mb-2">表示する項目（詳細・印刷で表示するカラム）</p>
                <div class="flex flex-wrap gap-x-4 gap-y-1">
                    <label
                        v-for="col in DETAIL_COLUMNS"
                        :key="col.key"
                        class="inline-flex items-center gap-1.5 text-sm text-gray-700 cursor-pointer"
                    >
                        <input
                            type="checkbox"
                            :checked="visibleColumnsObject[col.key]"
                            @change="toggleColumn(col.key)"
                            class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span>{{ col.label }}</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">明細（14行固定）</label>
                <div class="overflow-x-auto border border-gray-200 rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 w-8">No</th>
                                <th class="px-2 py-2 text-left text-xs font-medium text-gray-500">品名 *</th>
                                <th class="px-2 py-2 text-left text-xs font-medium text-gray-500">説明</th>
                                <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 w-20">数量</th>
                                <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 w-16">単位</th>
                                <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 w-28">単価(円)</th>
                                <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 w-24">小計</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="(row, index) in form.items" :key="index">
                                <td class="px-2 py-1 text-center text-sm text-gray-500">{{ index + 1 }}</td>
                                <td class="px-2 py-1">
                                    <input
                                        v-model="row.name"
                                        type="text"
                                        class="block w-full rounded border-gray-300 shadow-sm text-sm"
                                    />
                                </td>
                                <td class="px-2 py-1">
                                    <input
                                        v-model="row.description"
                                        type="text"
                                        class="block w-full rounded border-gray-300 shadow-sm text-sm"
                                    />
                                </td>
                                <td class="px-2 py-1 text-right">
                                    <input
                                        v-model.number="row.quantity"
                                        type="number"
                                        min="0"
                                        class="block w-full rounded border-gray-300 shadow-sm text-sm text-right"
                                    />
                                </td>
                                <td class="px-2 py-1">
                                    <input
                                        v-model="row.unit"
                                        type="text"
                                        class="block w-full rounded border-gray-300 shadow-sm text-sm"
                                    />
                                </td>
                                <td class="px-2 py-1 text-right">
                                    <input
                                        v-model.number="row.unit_price"
                                        type="number"
                                        min="0"
                                        class="block w-full rounded border-gray-300 shadow-sm text-sm text-right"
                                    />
                                </td>
                                <td class="px-2 py-1 text-right text-sm">
                                    {{ ((row.quantity || 0) * (row.unit_price || 0)).toLocaleString() }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <InputError :message="form.errors.items" />
            </div>

            <div class="flex justify-end gap-4 items-center border-t pt-4">
                <div class="text-sm text-gray-600">
                    小計: {{ subtotal.toLocaleString() }} 円
                </div>
                <div class="flex gap-3">
                    <button
                        v-if="mode === 'edit'"
                        type="button"
                        class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700"
                        @click="createInvoice"
                    >
                        請求書を作成
                    </button>
                    <button
                        v-if="mode === 'edit'"
                        type="button"
                        class="inline-flex items-center px-4 py-2 bg-gray-200 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300"
                        @click="router.visit(route('estimates.print', props.estimate.id), { target: '_blank' })"
                    >
                        印刷
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-50"
                        :disabled="form.processing"
                    >
                        保存
                    </button>
                    <a
                        :href="route('estimates.index')"
                        class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50"
                    >
                        一覧へ
                    </a>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
