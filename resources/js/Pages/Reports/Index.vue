<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { FileDown, FileSpreadsheet, TrendingUp, Receipt, Wallet, Package } from 'lucide-vue-next';

const props = defineProps({
    filters: Object,
    summary: Object,
    paymentBreakdown: Object,
    periodRows: Array,
    productRows: Array,
    salesRows: Array,
});

const startDate = ref(props.filters?.start_date || '');
const endDate = ref(props.filters?.end_date || '');
const groupBy = ref(props.filters?.group_by || 'daily');
const activeTab = ref('omzet');

const applyFilter = () => {
    router.get(
        route('reports.index'),
        {
            start_date: startDate.value,
            end_date: endDate.value,
            group_by: groupBy.value,
        },
        { preserveState: true, replace: true }
    );
};

const pdfUrl = computed(() =>
    route('reports.export.pdf', {
        start_date: startDate.value,
        end_date: endDate.value,
        group_by: groupBy.value,
    })
);

const excelUrl = computed(() =>
    route('reports.export.excel', {
        start_date: startDate.value,
        end_date: endDate.value,
        group_by: groupBy.value,
    })
);

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const formatDateTime = (iso) =>
    new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <Head title="Laporan Omzet &amp; Keuntungan" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Laporan Penjualan, Omzet &amp; Laba Kotor</h1>
                    <p class="text-sm text-slate-500">Perhitungan laba kotor menggunakan snapshot HPP pada setiap transaksi</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a
                        :href="pdfUrl"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm transition"
                    >
                        <FileDown class="w-4 h-4" />
                        <span>Export PDF</span>
                    </a>
                    <a
                        :href="excelUrl"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition"
                    >
                        <FileSpreadsheet class="w-4 h-4" />
                        <span>Export Excel</span>
                    </a>
                </div>
            </div>

            <form @submit.prevent="applyFilter" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Mulai</label>
                    <input v-model="startDate" type="date" class="rounded-xl border-slate-200 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Akhir</label>
                    <input v-model="endDate" type="date" class="rounded-xl border-slate-200 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Rekap Periode</label>
                    <select v-model="groupBy" class="rounded-xl border-slate-200 text-sm">
                        <option value="daily">Harian</option>
                        <option value="weekly">Mingguan</option>
                        <option value="monthly">Bulanan</option>
                        <option value="yearly">Tahunan</option>
                    </select>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800">
                    Tampilkan Laporan
                </button>
            </form>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-400 uppercase">
                        <span>Total Omzet</span>
                        <Wallet class="w-4 h-4 text-emerald-600" />
                    </div>
                    <div class="mt-2 text-2xl font-extrabold text-emerald-600">{{ formatRupiah(summary.total_revenue) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-400 uppercase">
                        <span>Total HPP Terjual</span>
                        <Package class="w-4 h-4 text-slate-500" />
                    </div>
                    <div class="mt-2 text-2xl font-extrabold text-slate-800">{{ formatRupiah(summary.total_cost) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-400 uppercase">
                        <span>Estimasi Laba Kotor</span>
                        <TrendingUp class="w-4 h-4 text-indigo-600" />
                    </div>
                    <div class="mt-2 text-2xl font-extrabold text-indigo-600">{{ formatRupiah(summary.gross_profit) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-400 uppercase">
                        <span>Transaksi Tunai</span>
                        <Receipt class="w-4 h-4 text-emerald-600" />
                    </div>
                    <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ summary.total_transactions }} nota</div>
                    <div class="text-xs text-slate-500 mt-1">Tunai: {{ formatRupiah(paymentBreakdown.tunai.total) }}</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
                <button
                    @click="activeTab = 'omzet'"
                    :class="activeTab === 'omzet' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition"
                >
                    Omzet &amp; Laba per Periode
                </button>
                <button
                    @click="activeTab = 'produk'"
                    :class="activeTab === 'produk' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition"
                >
                    Laporan Produk
                </button>
                <button
                    @click="activeTab = 'penjualan'"
                    :class="activeTab === 'penjualan' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition"
                >
                    Daftar Penjualan
                </button>
            </div>

            <!-- Tab 1: Omzet per Periode -->
            <div v-if="activeTab === 'omzet'" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Periode</th>
                                <th class="px-5 py-3 text-center">Jumlah Transaksi</th>
                                <th class="px-5 py-3 text-right">Omzet</th>
                                <th class="px-5 py-3 text-right">Total HPP</th>
                                <th class="px-5 py-3 text-right">Estimasi Laba Kotor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in periodRows" :key="row.period_key">
                                <td class="px-5 py-3 font-semibold text-slate-800">{{ row.label }}</td>
                                <td class="px-5 py-3 text-center">{{ row.transaction_count }}</td>
                                <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ formatRupiah(row.total_revenue) }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ formatRupiah(row.total_cost) }}</td>
                                <td class="px-5 py-3 text-right font-bold text-indigo-600">{{ formatRupiah(row.gross_profit) }}</td>
                            </tr>
                            <tr v-if="!periodRows?.length">
                                <td colspan="5" class="px-5 py-8 text-center text-slate-400">Tidak ada transaksi pada rentang tanggal ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 2: Laporan Produk -->
            <div v-if="activeTab === 'produk'" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Produk</th>
                                <th class="px-5 py-3 text-center">Qty Terjual</th>
                                <th class="px-5 py-3 text-right">Total Omzet</th>
                                <th class="px-5 py-3 text-right">Total HPP</th>
                                <th class="px-5 py-3 text-right">Estimasi Laba Kotor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in productRows" :key="row.name">
                                <td class="px-5 py-3 font-semibold text-slate-800">{{ row.name }}</td>
                                <td class="px-5 py-3 text-center font-bold">{{ row.total_qty }} {{ row.unit }}</td>
                                <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ formatRupiah(row.total_revenue) }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ formatRupiah(row.total_cost) }}</td>
                                <td class="px-5 py-3 text-right font-bold text-indigo-600">{{ formatRupiah(row.gross_profit) }}</td>
                            </tr>
                            <tr v-if="!productRows?.length">
                                <td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada produk terjual pada periode ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 3: Daftar Penjualan -->
            <div v-if="activeTab === 'penjualan'" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Invoice</th>
                                <th class="px-5 py-3">Tanggal</th>
                                <th class="px-5 py-3">Kasir</th>
                                <th class="px-5 py-3 text-center">Qty Item</th>
                                <th class="px-5 py-3">Metode</th>
                                <th class="px-5 py-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="tx in salesRows" :key="tx.id">
                                <td class="px-5 py-3 font-bold">
                                    <Link :href="route('transactions.show', tx.id)" class="text-emerald-700 hover:underline">
                                        {{ tx.invoice_number }}
                                    </Link>
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-500">{{ formatDateTime(tx.created_at) }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ tx.cashier_name }}</td>
                                <td class="px-5 py-3 text-center">{{ tx.items_count }}</td>
                                <td class="px-5 py-3 uppercase text-xs font-bold text-emerald-700">{{ tx.payment_method }}</td>
                                <td class="px-5 py-3 text-right font-bold">{{ formatRupiah(tx.total_amount) }}</td>
                            </tr>
                            <tr v-if="!salesRows?.length">
                                <td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada transaksi pada periode ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
