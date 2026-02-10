<script setup>
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { DETAIL_COLUMNS, visibleColumnsList } from '@/detailColumns';
import { formatDate } from '@/utils/formatDate';

const props = defineProps({
    invoice: Object,
    totals: Object,
    pdf_url: String,
    column_settings: Array,
});

const printColumns = computed(() =>
    visibleColumnsList(props.column_settings || DETAIL_COLUMNS.map(c => c.key))
);

const getCellValue = (item, i, key) => {
    switch (key) {
        case 'no': return i + 1;
        case 'name': return item.name || '—';
        case 'description': return item.description || '—';
        case 'quantity': return item.name ? (item.quantity ?? '—') : '—';
        case 'unit': return item.unit || '—';
        case 'unit_price': return item.name && item.unit_price != null ? Number(item.unit_price).toLocaleString() : '—';
        case 'subtotal': return item.name ? ((item.quantity ?? 0) * (item.unit_price ?? 0)).toLocaleString() : '—';
        default: return '—';
    }
};

const doPrint = () => window.print();

const clientName = computed(() => {
    const c = props.invoice?.company;
    if (!c?.name) return '';
    let s = c.name;
    if (c.department) s += `\n${c.department}`;
    if (c.person) s += `\n${c.person} 様`;
    return s;
});

const clientAddress = computed(() => {
    const c = props.invoice?.company;
    if (!c?.postal_code && !c?.address1) return '';
    return [c?.postal_code ? `〒${c.postal_code}` : '', [c?.address1, c?.address2].filter(Boolean).join('')].filter(Boolean).join('\n');
});

const ITEMS_ROWS = 14;
const emptyItem = () => ({ name: '', description: '', quantity: 0, unit_price: 0, unit: '' });
const itemsPadded = computed(() => {
    const list = [...(props.invoice?.items ?? [])];
    while (list.length < ITEMS_ROWS) list.push(emptyItem());
    return list.slice(0, ITEMS_ROWS);
});
</script>

<template>
    <Head :title="`請求書 ${invoice?.invoice_no}`" />
    <div class="print-wrap">
        <div class="no-print actions">
            <a :href="route('invoices.show', invoice?.id)" class="link-back">← 詳細に戻る</a>
            <button type="button" class="btn-print" @click="doPrint">印刷 / PDF保存</button>
        </div>

        <!-- アップロード済みPDFがある場合はそれを表示 -->
        <div v-if="pdf_url" class="pdf-view no-print-pdf">
            <iframe :src="pdf_url" title="請求書PDF" class="pdf-iframe" />
        </div>

        <!-- PDFが無い場合はHTMLで表示 -->
        <article v-else class="doc-invoice">
            <div class="header">
                <h1>請 求 書</h1>
            </div>
            <div class="top">
                <div class="client">
                    <p class="client-name" v-html="clientName ? clientName.replace(/\n/g, '<br/>') : '—'"></p>
                    <p v-if="clientAddress" v-html="clientAddress.replace(/\n/g, '<br/>')"></p>
                </div>
                <div class="meta">
                    <table>
                        <tr>
                            <th>発行日</th>
                            <td>{{ formatDate(invoice?.issue_date) }}</td>
                        </tr>
                        <tr>
                            <th>請求書No.</th>
                            <td>{{ invoice?.invoice_no ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>支払期限</th>
                            <td>{{ invoice?.due_date ? formatDate(invoice.due_date) : '—' }}</td>
                        </tr>
                    </table>
                </div>
            </div>
            <p class="message">{{ invoice?.message || '下記のとおり、御請求申し上げます。' }}</p>
            <div v-if="invoice?.title" class="summary">
                <table>
                    <tr>
                        <th>件名</th>
                        <td>{{ invoice.title }}</td>
                    </tr>
                </table>
            </div>
            <div class="issuer">
                <p class="issuer-name">（発行元）</p>
                <p class="issuer-info">OnsiteSolution</p>
                <p class="issuer-info">〒701-0221 岡山市南区藤田564-4</p>
                <p class="issuer-bank">楽天銀行[0036] タイコ支店[242]</p>
                <p class="issuer-bank">預金種別: 普通 / 口座番号: 2487908 / 口座名義: 村上飛羽</p>
            </div>
            <div class="total-box">
                <span>合計</span>
                <span class="total-amount">¥{{ totals?.subtotal?.toLocaleString() ?? '0' }}</span>
            </div>
            <table class="items">
                <thead>
                    <tr>
                        <th
                            v-for="col in printColumns"
                            :key="col.key"
                            :class="[col.key === 'subtotal' ? 'amount' : '', col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : '']"
                        >
                            {{ col.key === 'subtotal' ? '金額(円)' : col.label }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(item, i) in itemsPadded" :key="i">
                        <td
                            v-for="col in printColumns"
                            :key="col.key"
                            :class="[col.key === 'subtotal' ? 'amount' : '', col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : '']"
                        >
                            {{ getCellValue(item, i, col.key) }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="footer-amounts">
                <p>小計: ¥{{ totals?.subtotal?.toLocaleString() ?? '0' }}</p>
                <p class="tax-exempt-notice">当社は消費税の免税事業者です。本請求書には消費税額を明記しておりません。<br>振込手数料は貴社にてご負担をお願いいたします。</p>
            </div>
            <div v-if="invoice?.note" class="remarks">
                <h3>備考</h3>
                <div class="remarks-box">{{ invoice.note }}</div>
            </div>
        </article>
    </div>
</template>

<style scoped>
.print-wrap { font-family: "Hiragino Kaku Gothic ProN", "Meiryo", sans-serif; }
    .no-print.actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding: 0 1rem;
    }
    .link-back { color: #4f46e5; text-decoration: none; }
    .link-back:hover { text-decoration: underline; }
    .btn-print {
        padding: 0.5rem 1rem;
        background: #4f46e5;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
    }
    .btn-print:hover { background: #4338ca; }

    @page { size: A4; margin: 15mm; }
    @media print {
        .no-print { display: none !important; }
        body { margin: 0; padding: 0; }
        .doc-invoice {
            margin: 0; padding: 10mm 12mm;
            min-height: 267mm;
            page-break-inside: avoid;
            page-break-after: avoid;
            page-break-before: avoid;
        }
    }
    .doc-invoice {
        border-top: 4px solid #2e7d32;
        color: #000;
        padding: 10mm 12mm;
        max-width: 210mm;
        min-height: 267mm;
        margin: 0 auto;
        background: white;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
    }
    .header { flex-shrink: 0; padding-bottom: 1rem; }
    .header h1 {
        text-align: center;
        letter-spacing: 0.3em;
        margin: 6px 0;
        font-size: 20px;
    }
    .top {
        display: flex;
        justify-content: space-between;
        margin-bottom: 6px;
        flex-shrink: 0;
    }
    .client { width: 55%; font-size: 12px; }
    .client-name { font-weight: bold; margin-bottom: 2px; font-size: 14px; }
    .client p { margin: 1px 0; font-size: 12px; }
    .meta table { border-collapse: collapse; font-size: 11px; }
    .meta th, .meta td { border: 1px solid #000; padding: 3px 6px; font-size: 11px; }
    .meta th { background: #f5f5f5; width: 80px; }
    .message { margin: 6px 0; font-size: 12px; flex-shrink: 0; }
    .summary { width: 50%; margin-bottom: 6px; font-size: 11px; flex-shrink: 0; }
    .summary table { width: 100%; border-collapse: collapse; }
    .summary th, .summary td { border: 1px solid #000; padding: 3px; font-size: 11px; }
    .summary th { background: #f5f5f5; width: 80px; }
    .issuer { text-align: right; margin-top: -40px; font-size: 11px; flex-shrink: 0; }
    .issuer-name { font-weight: bold; font-size: 14px; margin-bottom: 4px; }
    .issuer-info { margin: 1px 0; font-size: 11px; }
    .issuer-bank { margin: 1px 0; font-size: 10px; line-height: 1.4; }
    .total-box {
        display: flex;
        justify-content: space-between;
        width: 280px;
        border: 2px solid #000;
        padding: 6px;
        margin: 8px 0;
        font-size: 16px;
        font-weight: bold;
        flex-shrink: 0;
    }
    .items {
        width: 100%;
        border-collapse: collapse;
        margin-top: 6px;
        font-size: 12px;
        flex: 1;
        min-height: 0;
    }
    .items th, .items td { border: 1px solid #000; padding: 2px 4px; font-size: 11px; line-height: 1.2; }
    .items tbody tr { height: 22px; }
    .items th { background: #333; color: #fff; padding: 3px 4px; }
    .items .amount { text-align: right; width: 100px; }
    .items .text-right { text-align: right; }
    .footer-amounts { margin-top: 6px; font-size: 11px; flex-shrink: 0; }
    .footer-amounts p { margin: 2px 0; }
    .footer-amounts .tax-exempt-notice { margin-top: 6px; font-size: 10px; line-height: 1.5; }
    .remarks { margin-top: auto; flex-shrink: 0; padding-bottom: 1rem; }
    .remarks h3 { background: #333; color: #fff; padding: 3px; font-size: 12px; margin: 0; }
    .remarks-box { border: 1px dashed #000; min-height: 80px; padding: 8px; white-space: pre-wrap; font-size: 11px; }
.pdf-view { width: 100%; max-width: 210mm; margin: 0 auto; min-height: 80vh; }
.pdf-iframe { width: 100%; height: 85vh; border: 1px solid #ddd; }
@media print {
    .no-print-pdf .pdf-iframe { height: 100vh; }
}
</style>
