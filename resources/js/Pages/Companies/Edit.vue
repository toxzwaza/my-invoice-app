<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    company: Object,
    mode: String, // 'create' | 'edit'
});

const form = useForm({
    name: props.company?.name ?? '',
    department: props.company?.department ?? '',
    person: props.company?.person ?? '',
    email: props.company?.email ?? '',
    tel: props.company?.tel ?? '',
    postal_code: props.company?.postal_code ?? '',
    address1: props.company?.address1 ?? '',
    address2: props.company?.address2 ?? '',
    note: props.company?.note ?? '',
});

const submit = () => {
    if (props.mode === 'create') {
        form.post(route('companies.store'));
    } else {
        form.put(route('companies.update', props.company.id));
    }
};
</script>

<template>
    <Head :title="mode === 'create' ? '取引先登録' : '取引先編集'" />
    <AppLayout>
        <h1 class="text-2xl font-semibold text-gray-800 mb-6">
            {{ mode === 'create' ? '取引先登録' : '取引先編集' }}
        </h1>

        <form @submit.prevent="submit" class="space-y-4 max-w-2xl">
            <div>
                <label class="block text-sm font-medium text-gray-700">会社名 *</label>
                <input
                    v-model="form.name"
                    type="text"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <InputError :message="form.errors.name" />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">部署</label>
                <input
                    v-model="form.department"
                    type="text"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">担当者</label>
                <input
                    v-model="form.person"
                    type="text"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">メール</label>
                <input
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <InputError :message="form.errors.email" />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">TEL</label>
                <input
                    v-model="form.tel"
                    type="text"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">郵便番号</label>
                <input
                    v-model="form.postal_code"
                    type="text"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">住所1</label>
                <input
                    v-model="form.address1"
                    type="text"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">住所2</label>
                <input
                    v-model="form.address2"
                    type="text"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">備考</label>
                <textarea
                    v-model="form.note"
                    rows="3"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>
            <div class="flex gap-3">
                <button
                    type="submit"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-50"
                    :disabled="form.processing"
                >
                    保存
                </button>
                <a
                    :href="route('companies.index')"
                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50"
                >
                    一覧へ
                </a>
            </div>
        </form>
    </AppLayout>
</template>
