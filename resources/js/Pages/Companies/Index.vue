<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, watch } from 'vue';

const props = defineProps({
    companies: Array,
    filters: Object,
});

const q = ref(props.filters?.q ?? '');

watch(q, (value) => {
    router.get(route('companies.index'), { q: value || undefined }, { preserveState: true });
});

const confirmDelete = (company) => {
    if (confirm('削除してよろしいですか？')) {
        router.delete(route('companies.destroy', company.id));
    }
};
</script>

<template>
    <Head title="取引先一覧" />
    <AppLayout>
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-semibold text-gray-800">取引先一覧</h1>
            <Link
                :href="route('companies.create')"
                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700"
            >
                新規登録
            </Link>
        </div>

        <div class="mb-4">
            <input
                v-model="q"
                type="search"
                placeholder="検索（会社名）"
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 w-64"
            />
        </div>

        <div v-if="$page.props.flash?.success" class="mb-4 p-3 bg-green-100 text-green-800 rounded">
            {{ $page.props.flash.success }}
        </div>

        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">会社名</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">担当者</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">TEL</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <tr v-for="company in companies" :key="company.id">
                        <td class="px-4 py-3 text-sm text-gray-900">{{ company.name }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ company.person || '—' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ company.tel || '—' }}</td>
                        <td class="px-4 py-3 text-sm">
                            <Link
                                :href="route('companies.edit', company.id)"
                                class="text-indigo-600 hover:text-indigo-900 mr-3"
                            >
                                編集
                            </Link>
                            <button
                                type="button"
                                class="text-red-600 hover:text-red-900"
                                @click="confirmDelete(company)"
                            >
                                削除
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-if="!companies?.length" class="px-4 py-8 text-gray-500 text-center">取引先がありません。</p>
        </div>
    </AppLayout>
</template>
