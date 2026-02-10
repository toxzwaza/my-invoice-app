<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <nav class="bg-white border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-14">
                    <div class="flex space-x-8">
                        <Link
                            :href="route('estimates.index')"
                            class="inline-flex items-center px-1 pt-1 text-sm font-medium text-gray-900 border-b-2 border-transparent hover:border-gray-300 hover:text-gray-700"
                            :class="{ 'border-indigo-500 text-indigo-600': $page.url.startsWith('/estimates') && !$page.url.includes('print') }"
                        >
                            見積一覧
                        </Link>
                        <Link
                            :href="route('invoices.index')"
                            class="inline-flex items-center px-1 pt-1 text-sm font-medium text-gray-900 border-b-2 border-transparent hover:border-gray-300 hover:text-gray-700"
                            :class="{ 'border-indigo-500 text-indigo-600': $page.url.startsWith('/invoices') && !$page.url.includes('print') }"
                        >
                            請求一覧
                        </Link>
                        <Link
                            :href="route('companies.index')"
                            class="inline-flex items-center px-1 pt-1 text-sm font-medium text-gray-900 border-b-2 border-transparent hover:border-gray-300 hover:text-gray-700"
                            :class="{ 'border-indigo-500 text-indigo-600': $page.url.startsWith('/companies') }"
                        >
                            取引先
                        </Link>
                        <Link
                            :href="route('manual')"
                            class="inline-flex items-center px-1 pt-1 text-sm font-medium text-gray-900 border-b-2 border-transparent hover:border-gray-300 hover:text-gray-700"
                            :class="{ 'border-indigo-500 text-indigo-600': $page.url === '/manual' }"
                        >
                            マニュアル
                        </Link>
                    </div>
                </div>
            </div>
        </nav>

        <main class="py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <slot />
            </div>
        </main>
    </div>
</template>
