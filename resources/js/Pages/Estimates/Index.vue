<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatDate } from '@/utils/formatDate';
import { ref, watch } from 'vue';

const props = defineProps({
    estimates: Object,
    companies: Array,
    filters: Object,
    statusOptions: Array,
});

const q = ref(props.filters?.q ?? '');
const status = ref(props.filters?.status ?? '');
const companyId = ref(props.filters?.company_id ?? '');

const applyFilters = () => {
    router.get(route('estimates.index'), {
        q: q.value || undefined,
        status: status.value || undefined,
        company_id: companyId.value || undefined,
    }, { preserveState: true });
};

watch(q, applyFilters);
watch(status, applyFilters);
watch(companyId, applyFilters);

const statusOptions = props.statusOptions ?? [];
const statusLabel = (val) => statusOptions.find(o => o.value === val)?.label ?? val ?? '—';

const duplicate = (id) => {
    if (confirm('この見積を複製しますか？')) {
        router.post(route('estimates.duplicate', id));
    }
};
</script>

<template>
    <Head title="見積一覧" />
    <AppLayout>
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-semibold text-gray-800">見積一覧</h1>
            <Link
                :href="route('estimates.create')"
                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700"
            >
                新規作成
            </Link>
        </div>

        <div class="mb-4 flex flex-wrap gap-4 items-center">
            <input
                v-model="q"
                type="search"
                placeholder="検索（番号・件名・取引先・メッセージ・備考・明細）"
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 w-80"
            />
            <select
                v-model="companyId"
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="">取引先：すべて</option>
                <option v-for="c in (companies ?? [])" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <select
                v-model="status"
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
            </select>
        </div>

        <div v-if="$page.props.flash?.success" class="mb-4 p-3 bg-green-100 text-green-800 rounded">
            {{ $page.props.flash.success }}
        </div>

        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">見積番号</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">取引先</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">発行日</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">件名</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">ステータス</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <tr v-for="est in estimates.data" :key="est.id">
                        <td class="px-4 py-3 text-sm text-gray-900">{{ est.estimate_no }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ est.company?.name ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ formatDate(est.issue_date) || '—' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ est.title || '—' }}</td>
                        <td class="px-4 py-3 text-sm">
                            <span
                                class="inline-flex px-2 py-0.5 text-xs font-medium rounded"
                                :class="est.status === 'sent' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'"
                            >
                                {{ statusLabel(est.status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <Link
                                :href="route('estimates.show', est.id)"
                                class="text-indigo-600 hover:text-indigo-900 mr-3"
                            >
                                詳細
                            </Link>
                            <button
                                type="button"
                                class="text-gray-600 hover:text-gray-900 mr-3"
                                @click="duplicate(est.id)"
                            >
                                複製
                            </button>
                            <Link
                                :href="route('estimates.print', est.id)"
                                target="_blank"
                                class="text-gray-600 hover:text-gray-900"
                            >
                                印刷
                            </Link>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-if="!estimates.data?.length" class="px-4 py-8 text-gray-500 text-center">見積がありません。</p>

            <div v-if="estimates.links?.length > 3" class="px-4 py-3 border-t border-gray-200 flex gap-2 flex-wrap">
                <template v-for="(link, i) in estimates.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="px-3 py-1 rounded text-sm"
                        :class="link.active ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                        v-html="link.label"
                    />
                    <span v-else class="px-3 py-1 text-gray-400" v-html="link.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
