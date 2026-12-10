<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {
    ShoppingCart,
    History,
    Wallet,
    Banknote,
    CreditCard,
    Receipt,
    AlertTriangle,
    AlertCircle,
    Clock,
    CheckCircle2,
    ArrowUpRight,
    Bell,
    PlayCircle,
    StopCircle,
} from 'lucide-vue-next';

const props = defineProps({
    summary: Object,
    operational: Object,
    lowStockProducts: Array,
    outOfStockProducts: Array,
    recentTransactions: Array,
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const showShiftNotice = ref(false);

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const formatDateTime = (val) => {
    if (!val) return '-';
    return new Date(val).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const paymentLabel = (method) => {
    if (method === 'qris') return 'QRIS';
    if (method === 'transfer') return 'Transfer';
    return 'Tunai';
};

const handleShiftAction = () => {
    if (!props.operational?.shift_module_ready) {
        showShiftNotice.value = true;
    }
};
</script>

<template>
    <Head title="Dashboard Kasir" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header & Quick Actions -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 mb-2">
                        <span>Panel Operasional Kasir</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
                        Halo, {{ user?.name }}
                    </h1>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Ringkasan penjualan pribadi, status kas, dan stok toko hari ini.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <Link
                        :href="route('pos.index')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm shadow-emerald-600/20 transition"
                    >
                        <ShoppingCart class="w-4 h-4" />
                        <span>Mulai Transaksi</span>
                    </Link>

                    <Link
                        :href="route('transactions.index')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold transition"
                    >
                        <History class="w-4 h-4" />
                        <span>Lihat Riwayat</span>
                    </Link>

                    <Link
                        v-if="!operational.shift_is_open"
                        :href="route('shifts.index')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition"
                    >
                        <PlayCircle class="w-4 h-4 text-emerald-400" />
                        <span>Buka Shift</span>
                    </Link>
                    <Link
                        v-else
                        :href="route('shifts.index')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold transition"
                    >
                        <StopCircle class="w-4 h-4" />
                        <span>Tutup Shift</span>
                    </Link>
                </div>
            </div>

            <!-- Shift Tahap 3 Notice -->
            <div
                v-if="showShiftNotice"
                class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-start justify-between gap-3 text-sm text-amber-800"
            >
                <div class="flex items-start gap-2.5">
                    <Clock class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
                    <div>
                        <p class="font-semibold">Modul Shift Kasir disiapkan pada Tahap 3</p>
                        <p class="text-xs text-amber-700 mt-0.5">
                            Saat ini Anda tetap bisa melakukan transaksi POS dan memantau kas harian. Fitur Buka/Tutup Shift &amp; Pengeluaran Kas akan aktif penuh setelah Tahap 3 selesai.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="showShiftNotice = false"
                    class="text-xs font-semibold text-amber-700 hover:text-amber-900"
                >
                    Tutup
                </button>
            </div>

            <!-- A. Ringkasan Penjualan Hari Ini -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Penjualan Hari Ini</span>
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <Wallet class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-extrabold text-slate-900">
                        {{ formatRupiah(summary.today_sales) }}
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Total omzet transaksi Anda hari ini</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jumlah Transaksi</span>
                        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                            <Receipt class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-extrabold text-slate-900">
                        {{ summary.today_transactions }}
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Struk tercatat hari ini</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pembayaran Tunai</span>
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <Banknote class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-extrabold text-emerald-700">
                        {{ formatRupiah(summary.today_cash) }}
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Uang tunai masuk dari penjualan</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Non-Tunai (QRIS/Transfer)</span>
                        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                            <CreditCard class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-extrabold text-slate-900">
                        {{ formatRupiah(summary.today_non_cash) }}
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Pembayaran digital tercatat hari ini</p>
                </div>
            </div>

            <!-- B. Informasi Operasional -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <Link
                    :href="route('shifts.index')"
                    class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:border-emerald-300 hover:shadow-md transition block"
                >
                    <div class="text-xs font-semibold text-slate-500">Status Shift Kasir</div>
                    <div class="mt-2 flex items-center gap-2">
                        <span
                            :class="operational.shift_is_open ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold"
                        >
                            <CheckCircle2 v-if="operational.shift_is_open" class="w-3.5 h-3.5" />
                            <Clock v-else class="w-3.5 h-3.5" />
                            <span>{{ operational.shift_is_open ? 'Shift Aktif' : 'Belum Dibuka' }}</span>
                        </span>
                    </div>
                </Link>

                <Link
                    :href="route('shifts.index')"
                    class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:border-emerald-300 hover:shadow-md transition block"
                >
                    <div class="text-xs font-semibold text-slate-500">Modal Awal Kasir</div>
                    <div class="mt-2 text-lg font-bold text-slate-900">
                        {{ formatRupiah(operational.opening_balance) }}
                    </div>
                </Link>

                <Link
                    :href="route('shifts.index')"
                    class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:border-emerald-300 hover:shadow-md transition block"
                >
                    <div class="text-xs font-semibold text-slate-500">Total Uang Kas Saat Ini</div>
                    <div class="mt-2 text-lg font-bold text-emerald-700">
                        {{ formatRupiah(operational.current_cash) }}
                    </div>
                </Link>

                <Link
                    :href="route('stock-info.index', { status: 'low' })"
                    class="bg-white rounded-2xl border border-amber-200 bg-amber-50/40 p-4 shadow-sm hover:border-amber-400 hover:bg-amber-50 hover:shadow-md transition block cursor-pointer"
                >
                    <div class="flex items-center justify-between text-xs font-semibold text-amber-700">
                        <span>Produk Stok Menipis</span>
                        <ArrowUpRight class="w-3.5 h-3.5" />
                    </div>
                    <div class="mt-2 flex items-center justify-between">
                        <span class="text-lg font-extrabold text-amber-800">{{ operational.low_stock_count }} produk</span>
                        <AlertTriangle class="w-5 h-5 text-amber-500" />
                    </div>
                    <div class="mt-1 text-[11px] font-medium text-amber-700">Klik untuk lihat daftar</div>
                </Link>

                <Link
                    :href="route('stock-info.index', { status: 'out' })"
                    class="bg-white rounded-2xl border border-red-200 bg-red-50/40 p-4 shadow-sm hover:border-red-400 hover:bg-red-50 hover:shadow-md transition block cursor-pointer"
                >
                    <div class="flex items-center justify-between text-xs font-semibold text-red-700">
                        <span>Produk Stok Habis</span>
                        <ArrowUpRight class="w-3.5 h-3.5" />
                    </div>
                    <div class="mt-2 flex items-center justify-between">
                        <span class="text-lg font-extrabold text-red-800">{{ operational.out_of_stock_count }} produk</span>
                        <AlertCircle class="w-5 h-5 text-red-500" />
                    </div>
                    <div class="mt-1 text-[11px] font-medium text-red-700">Klik untuk lihat daftar</div>
                </Link>
            </div>

            <!-- C & D. Transaksi Terbaru + Notifikasi -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Transaksi Terbaru -->
                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="font-bold text-base text-slate-900">Transaksi Terbaru</h2>
                            <p class="text-xs text-slate-500">5 transaksi terakhir yang Anda proses</p>
                        </div>
                        <Link
                            :href="route('transactions.index')"
                            class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 inline-flex items-center gap-1"
                        >
                            <span>Lihat Semua</span>
                            <ArrowUpRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>

                    <div v-if="recentTransactions.length > 0" class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                                <tr>
                                    <th class="text-left px-5 py-3 font-semibold">Invoice</th>
                                    <th class="text-left px-4 py-3 font-semibold">Pelanggan</th>
                                    <th class="text-left px-4 py-3 font-semibold">Metode</th>
                                    <th class="text-right px-5 py-3 font-semibold">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="trx in recentTransactions" :key="trx.id" class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3">
                                        <Link
                                            :href="route('transactions.show', trx.id)"
                                            class="font-semibold text-emerald-700 hover:underline"
                                        >
                                            {{ trx.invoice_number }}
                                        </Link>
                                        <div class="text-[11px] text-slate-400">{{ formatDateTime(trx.created_at) }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">
                                        {{ trx.customer_name || 'Pelanggan Umum' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                            {{ paymentLabel(trx.payment_method) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-right font-bold text-slate-900">
                                        {{ formatRupiah(trx.total_amount) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="p-10 text-center text-sm text-slate-400">
                        Belum ada transaksi yang Anda catat. Klik <strong>Mulai Transaksi</strong> untuk melayani pelanggan.
                    </div>
                </div>

                <!-- Notifikasi Operasional -->
                <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-2">
                        <Bell class="w-4 h-4 text-emerald-600" />
                        <div>
                            <h2 class="font-bold text-base text-slate-900">Notifikasi Operasional</h2>
                            <p class="text-xs text-slate-500">Hal penting yang perlu diperhatikan kasir</p>
                        </div>
                    </div>

                    <div class="p-5 space-y-3">
                        <div
                            v-if="!operational.shift_is_open"
                            class="p-3 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-2.5 text-xs text-amber-800"
                        >
                            <Clock class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-bold">Shift Kasir Belum Dibuka</div>
                                <div class="text-amber-700 mt-0.5">Pastikan modal awal laci kasir dicatat sebelum mulai shift.</div>
                            </div>
                        </div>

                        <Link
                            v-if="outOfStockProducts.length > 0"
                            :href="route('stock-info.index', { status: 'out' })"
                            class="block p-3 rounded-xl bg-red-50 border border-red-200 hover:border-red-400 text-xs text-red-800 space-y-1.5 transition"
                        >
                            <div class="flex items-center justify-between font-bold">
                                <span class="flex items-center gap-2">
                                    <AlertCircle class="w-4 h-4 text-red-600 shrink-0" />
                                    <span>Produk Stok Habis ({{ operational.out_of_stock_count }})</span>
                                </span>
                                <ArrowUpRight class="w-3.5 h-3.5" />
                            </div>
                            <ul class="space-y-1 pl-6 list-disc text-red-700">
                                <li v-for="item in outOfStockProducts" :key="item.id">
                                    {{ item.name }} ({{ item.sku }}) — <strong>0 {{ item.unit }}</strong>
                                </li>
                            </ul>
                        </Link>

                        <Link
                            v-if="lowStockProducts.length > 0"
                            :href="route('stock-info.index', { status: 'low' })"
                            class="block p-3 rounded-xl bg-amber-50 border border-amber-200 hover:border-amber-400 text-xs text-amber-800 space-y-1.5 transition"
                        >
                            <div class="flex items-center justify-between font-bold">
                                <span class="flex items-center gap-2">
                                    <AlertTriangle class="w-4 h-4 text-amber-600 shrink-0" />
                                    <span>Produk Stok Hampir Habis ({{ operational.low_stock_count }})</span>
                                </span>
                                <ArrowUpRight class="w-3.5 h-3.5" />
                            </div>
                            <ul class="space-y-1 pl-6 list-disc text-amber-700">
                                <li v-for="item in lowStockProducts" :key="item.id">
                                    {{ item.name }} — sisa <strong>{{ item.stock }} {{ item.unit }}</strong> (min: {{ item.min_stock }})
                                </li>
                            </ul>
                        </Link>

                        <div
                            v-if="recentTransactions.length > 0"
                            class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-start gap-2.5 text-xs text-emerald-800"
                        >
                            <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-bold">Transaksi Terakhir: {{ recentTransactions[0].invoice_number }}</div>
                                <div class="text-emerald-700 mt-0.5">
                                    {{ formatRupiah(recentTransactions[0].total_amount) }} ({{ paymentLabel(recentTransactions[0].payment_method) }})
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="operational.shift_is_open && outOfStockProducts.length === 0 && lowStockProducts.length === 0 && recentTransactions.length === 0"
                            class="py-6 text-center text-xs text-slate-400"
                        >
                            Semua kondisi operasional toko aman.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
