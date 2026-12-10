<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import QuickCalculator from '@/Components/QuickCalculator.vue';
import {
    Wallet,
    Receipt,
    Package,
    AlertTriangle,
    ArrowRight,
    Plus,
    TrendingUp,
    Clock,
    Calculator,
} from 'lucide-vue-next';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    ArcElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';
import { Bar, Doughnut } from 'vue-chartjs';

ChartJS.register(CategoryScale, LinearScale, BarElement, ArcElement, Title, Tooltip, Legend);

const props = defineProps({
    kpis: Object,
    period: String,
    chart: Object,
    lowStockProducts: Array,
    topProducts: Array,
    lowestProducts: Array,
    mostProfitableProducts: Array,
    recentTransactions: Array,
    kasirOps: Object,
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const showCalculator = ref(false);
const mounted = ref(false);

const animatedKpis = reactive({
    today_revenue: 0,
    today_gross_profit: 0,
    today_transactions: 0,
    total_products: 0,
    low_stock_count: 0,
    out_of_stock_count: 0,
});

const animateNumber = (key, target, duration = 800) => {
    const start = animatedKpis[key] || 0;
    const end = Number(target || 0);
    if (start === end) return;
    const startTime = performance.now();

    const step = (now) => {
        const progress = Math.min(1, (now - startTime) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        animatedKpis[key] = Math.round(start + (end - start) * eased);
        if (progress < 1) {
            requestAnimationFrame(step);
        } else {
            animatedKpis[key] = end;
        }
    };

    requestAnimationFrame(step);
};

const runAllCounters = () => {
    animateNumber('today_revenue', props.kpis?.today_revenue, 850);
    animateNumber('today_gross_profit', props.kpis?.today_gross_profit, 900);
    animateNumber('today_transactions', props.kpis?.today_transactions, 650);
    animateNumber('total_products', props.kpis?.total_products, 700);
    animateNumber('low_stock_count', props.kpis?.low_stock_count, 600);
    animateNumber('out_of_stock_count', props.kpis?.out_of_stock_count, 600);
};

onMounted(() => {
    mounted.value = true;
    runAllCounters();
});

watch(() => props.kpis, runAllCounters, { deep: true });

const formatRupiah = (value) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value || 0);

const todayLabel = new Date().toLocaleDateString('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const switchPeriod = (p) => {
    router.get(route('dashboard'), { period: p }, { preserveState: true, preserveScroll: true });
};

const fallbackImg = (e) => {
    e.target.src = '/images/products/default.svg';
};

const barChartData = computed(() => ({
    labels: props.chart?.labels || [],
    datasets: [
        {
            label: 'Omzet (Rp)',
            data: props.chart?.revenues || [],
            backgroundColor: (props.chart?.isCurrent || []).map((curr) =>
                curr ? 'rgba(16, 185, 129, 0.55)' : 'rgba(16, 185, 129, 0.92)'
            ),
            borderRadius: 10,
            barPercentage: 0.65,
        },
    ],
}));

const barChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    animation: {
        duration: 750,
        easing: 'easeOutQuart',
    },
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: '#0f172a',
            padding: 10,
            cornerRadius: 8,
            callbacks: {
                label: (ctx) => `Omzet: ${formatRupiah(ctx.parsed.y)}`,
            },
        },
    },
    scales: {
        x: { grid: { display: false } },
        y: {
            beginAtZero: true,
            grid: { color: '#f1f5f9' },
            ticks: {
                callback: (val) => `Rp ${Number(val).toLocaleString('id-ID')}`,
            },
        },
    },
};

const doughnutData = computed(() => ({
    labels: (props.topProducts || []).map((p) => p.name),
    datasets: [
        {
            data: (props.topProducts || []).map((p) => p.total_qty),
            backgroundColor: ['#10b981', '#6366f1', '#f59e0b', '#0ea5e9', '#ec4899'],
            borderWidth: 2,
            borderColor: '#ffffff',
        },
    ],
}));

const doughnutOptions = {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '62%',
    animation: {
        duration: 800,
        easing: 'easeOutQuart',
    },
    plugins: {
        legend: {
            position: 'bottom',
            labels: { boxWidth: 10, usePointStyle: true, padding: 14, font: { size: 11 } },
        },
    },
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Hero Header -->
            <div class="animate-fade-up relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-slate-800 to-emerald-900 p-6 sm:p-8 text-white shadow-xl">
                <div class="animate-float-slow absolute -right-10 -top-10 w-64 h-64 rounded-full bg-emerald-500/20 blur-3xl pointer-events-none"></div>
                <div class="animate-float-slow absolute left-1/3 -bottom-16 w-52 h-52 rounded-full bg-teal-400/15 blur-3xl pointer-events-none" style="animation-delay: 1.5s;"></div>
                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-emerald-300 text-xs font-medium mb-3">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            <Clock class="w-3.5 h-3.5" />
                            <span>{{ todayLabel }}</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                            Selamat Datang, {{ user?.name }}
                        </h1>
                        <p class="mt-1.5 text-sm text-slate-300 max-w-xl">
                            Pantau omzet penjualan, stok sembako menipis, dan performa Toko Firman secara real-time.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <button
                            type="button"
                            @click="showCalculator = !showCalculator"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-sm font-semibold backdrop-blur-sm transition active:scale-95"
                        >
                            <Calculator class="w-4 h-4 text-emerald-300" />
                            <span>Kalkulator</span>
                        </button>
                        <Link
                            :href="route('products.index')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-sm font-semibold backdrop-blur-sm transition active:scale-95"
                        >
                            <Plus class="w-4 h-4" />
                            <span>Kelola Produk</span>
                        </Link>
                        <Link
                            :href="route('pos.index')"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-sm font-bold shadow-lg shadow-emerald-500/25 transition hover:-translate-y-0.5 active:scale-95"
                        >
                            <span>Buka Kasir (POS)</span>
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                    </div>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="animate-fade-up grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4" style="animation-delay: 90ms;">
                <div class="group bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:shadow-xl hover:border-emerald-300 hover:-translate-y-1.5 transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Omzet Hari Ini</span>
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <Wallet class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2.5 text-xl font-extrabold text-slate-900 tabular-nums">
                        {{ formatRupiah(animatedKpis.today_revenue) }}
                    </div>
                    <p class="mt-1 text-[11px] text-slate-500">Rata-rata: {{ formatRupiah(kpis.avg_transaction) }}</p>
                </div>

                <div class="group bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:shadow-xl hover:border-teal-300 hover:-translate-y-1.5 transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Laba Kotor Hari Ini</span>
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-teal-500 to-emerald-600 text-white flex items-center justify-center shadow-sm group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <TrendingUp class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2.5 text-xl font-extrabold text-emerald-600 tabular-nums">
                        {{ formatRupiah(animatedKpis.today_gross_profit) }}
                    </div>
                    <p class="mt-1 text-[11px] text-slate-500">Omzet dikurangi HPP</p>
                </div>

                <div class="group bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:shadow-xl hover:border-indigo-300 hover:-translate-y-1.5 transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Transaksi Hari Ini</span>
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shadow-sm group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <Receipt class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2.5 text-xl font-extrabold text-slate-900 tabular-nums">
                        {{ animatedKpis.today_transactions }} <span class="text-xs font-medium text-slate-400">nota</span>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-500">Tercatat hari ini</p>
                </div>

                <div class="group bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:shadow-xl hover:border-sky-300 hover:-translate-y-1.5 transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Produk</span>
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shadow-sm group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <Package class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2.5 text-xl font-extrabold text-slate-900 tabular-nums">
                        {{ animatedKpis.total_products }} <span class="text-xs font-medium text-slate-400">item</span>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-500">Produk aktif dijual</p>
                </div>

                <div class="group bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:shadow-xl hover:border-amber-300 hover:-translate-y-1.5 transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Stok Menipis</span>
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white flex items-center justify-center shadow-sm group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <AlertTriangle class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2.5 text-xl font-extrabold tabular-nums" :class="kpis.low_stock_count > 0 ? 'text-amber-600' : 'text-slate-900'">
                        {{ animatedKpis.low_stock_count }} <span class="text-xs font-medium text-slate-400">produk</span>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-500">Perlu segera restock</p>
                </div>

                <div class="group bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:shadow-xl hover:border-red-300 hover:-translate-y-1.5 transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Stok Habis</span>
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-red-500 to-rose-600 text-white flex items-center justify-center shadow-sm group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <AlertTriangle class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2.5 text-xl font-extrabold tabular-nums" :class="kpis.out_of_stock_count > 0 ? 'text-red-600' : 'text-slate-900'">
                        {{ animatedKpis.out_of_stock_count }} <span class="text-xs font-medium text-slate-400">produk</span>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-500">Stok kosong (0)</p>
                </div>
            </div>

            <!-- Pantauan Operasional Kasir & Persetujuan Admin -->
            <div v-if="kasirOps" class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <!-- Shift Kasir Aktif -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Clock class="w-4 h-4 text-emerald-600" />
                            <h3 class="font-bold text-sm text-slate-900">Shift Kasir Aktif</h3>
                        </div>
                        <Link :href="route('shifts.index')" class="text-xs font-semibold text-emerald-600 hover:underline">
                            Lihat Semua
                        </Link>
                    </div>
                    <div v-if="kasirOps.active_shifts?.length > 0" class="space-y-2">
                        <div
                            v-for="s in kasirOps.active_shifts"
                            :key="s.id"
                            class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-200 text-xs space-y-1"
                        >
                            <div class="flex items-center justify-between font-bold text-slate-900">
                                <span>{{ s.cashier_name }}</span>
                                <span class="text-emerald-700">{{ formatRupiah(s.expected_cash) }}</span>
                            </div>
                            <div class="text-slate-500 flex justify-between">
                                <span>Modal: {{ formatRupiah(s.opening_cash) }}</span>
                                <span>Tunai: {{ formatRupiah(s.cash_sales_total) }}</span>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-xs text-slate-400 py-3">Belum ada kasir yang sedang membuka shift.</p>
                </div>

                <!-- Pengajuan Refund Menunggu Persetujuan -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <AlertTriangle class="w-4 h-4 text-amber-500" />
                            <h3 class="font-bold text-sm text-slate-900">
                                Pengajuan Refund ({{ kasirOps.pending_refunds_count || 0 }})
                            </h3>
                        </div>
                        <Link
                            :href="route('transactions.index', { status: 'refund_requested' })"
                            class="text-xs font-semibold text-emerald-600 hover:underline"
                        >
                            Tinjau
                        </Link>
                    </div>
                    <div v-if="kasirOps.pending_refunds?.length > 0" class="space-y-2">
                        <Link
                            v-for="rf in kasirOps.pending_refunds"
                            :key="rf.id"
                            :href="route('transactions.show', rf.id)"
                            class="block p-3 rounded-xl bg-amber-50/60 border border-amber-200 hover:bg-amber-50 text-xs space-y-1 transition"
                        >
                            <div class="flex items-center justify-between font-bold text-slate-900">
                                <span>{{ rf.invoice_number }}</span>
                                <span class="text-amber-800">{{ formatRupiah(rf.total_amount) }}</span>
                            </div>
                            <div class="text-slate-600 truncate">{{ rf.user?.name }}: {{ rf.refund_reason }}</div>
                        </Link>
                    </div>
                    <p v-else class="text-xs text-slate-400 py-3">Tidak ada pengajuan refund yang menunggu.</p>
                </div>

                <!-- Pengeluaran Kas & Persetujuan -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Wallet class="w-4 h-4 text-slate-700" />
                            <h3 class="font-bold text-sm text-slate-900">
                                Pengeluaran Kas ({{ kasirOps.pending_expenses_count || 0 }} pending)
                            </h3>
                        </div>
                        <Link :href="route('expenses.index')" class="text-xs font-semibold text-emerald-600 hover:underline">
                            Kelola
                        </Link>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between text-xs">
                        <span class="text-slate-600 font-medium">Total Disetujui Hari Ini</span>
                        <span class="font-extrabold text-slate-900">{{ formatRupiah(kpis.today_expenses) }}</span>
                    </div>
                    <div v-if="kasirOps.pending_expenses?.length > 0" class="space-y-1.5">
                        <Link
                            v-for="exp in kasirOps.pending_expenses"
                            :key="exp.id"
                            :href="route('expenses.index', { status: 'pending_approval' })"
                            class="block p-2.5 rounded-xl bg-amber-50/60 border border-amber-200 text-xs"
                        >
                            <div class="flex justify-between font-bold text-slate-900">
                                <span>{{ exp.category }} ({{ exp.user?.name }})</span>
                                <span class="text-amber-800">{{ formatRupiah(exp.amount) }}</span>
                            </div>
                            <div class="text-slate-600 truncate">{{ exp.description }}</div>
                        </Link>
                    </div>
                    <p v-else class="text-xs text-slate-400">Tidak ada pengeluaran yang menunggu persetujuan.</p>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="animate-fade-up grid grid-cols-1 lg:grid-cols-3 gap-6" style="animation-delay: 160ms;">
                <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                        <div>
                            <h2 class="font-bold text-lg text-slate-900">Tren Omzet Penjualan</h2>
                            <p class="text-xs text-slate-500">
                                Total periode: <span class="font-semibold text-emerald-600">{{ formatRupiah(chart.summary?.total_revenue) }}</span>
                                ({{ chart.summary?.total_transactions }} transaksi)
                                <span
                                    class="ml-2 px-2 py-0.5 rounded-full text-[11px] font-bold"
                                    :class="(chart.summary?.growth_percent || 0) >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'"
                                >
                                    {{ (chart.summary?.growth_percent || 0) >= 0 ? '+' : '' }}{{ chart.summary?.growth_percent || 0 }}% vs periode sebelumnya
                                </span>
                            </p>
                        </div>
                        <div class="inline-flex flex-wrap rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                            <button
                                @click="switchPeriod('weekly')"
                                :class="period === 'weekly' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition"
                            >
                                7 Hari
                            </button>
                            <button
                                @click="switchPeriod('12w')"
                                :class="period === '12w' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition"
                            >
                                12 Minggu
                            </button>
                            <button
                                @click="switchPeriod('monthly')"
                                :class="period === 'monthly' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition"
                            >
                                Bulanan
                            </button>
                            <button
                                @click="switchPeriod('yearly')"
                                :class="period === 'yearly' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition"
                            >
                                Tahunan
                            </button>
                        </div>
                    </div>
                    <div class="h-72">
                        <Bar :data="barChartData" :options="barChartOptions" />
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm flex flex-col">
                    <h2 class="font-bold text-lg text-slate-900 mb-1">5 Produk Terlaris</h2>
                    <p class="text-xs text-slate-500 mb-4">Proporsi unit sembako terjual</p>
                    <div v-if="topProducts.length > 0" class="flex-1 min-h-[240px]">
                        <Doughnut :data="doughnutData" :options="doughnutOptions" />
                    </div>
                    <div v-else class="flex-1 flex items-center justify-center text-sm text-slate-400">
                        Belum ada data penjualan.
                    </div>
                </div>
            </div>

            <!-- Bottom Row -->
            <div class="animate-fade-up grid grid-cols-1 lg:grid-cols-2 gap-6" style="animation-delay: 240ms;">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="font-bold text-lg text-slate-900">Peringatan Stok Menipis</h2>
                            <p class="text-xs text-slate-500">Barang dengan stok ≤ batas minimum</p>
                        </div>
                        <Link
                            :href="route('products.index', { low_stock: 1 })"
                            class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-lg"
                        >
                            Kelola Stok →
                        </Link>
                    </div>
                    <div v-if="lowStockProducts.length > 0" class="space-y-3">
                        <div
                            v-for="item in lowStockProducts"
                            :key="item.id"
                            class="p-3 rounded-xl border border-slate-100 bg-slate-50/70 flex items-center justify-between gap-3"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <img
                                    :src="item.image || '/images/products/default.svg'"
                                    @error="fallbackImg"
                                    :alt="item.name"
                                    class="w-12 h-12 rounded-xl object-cover bg-white border border-slate-200 shrink-0"
                                />
                                <div class="min-w-0">
                                    <div class="font-semibold text-sm text-slate-800 truncate">{{ item.name }}</div>
                                    <div class="text-xs text-slate-500">{{ item.category?.name }} • Min: {{ item.min_stock }} {{ item.unit }}</div>
                                    <div class="mt-1.5 w-32 h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-700 ease-out"
                                            :class="item.stock === 0 ? 'bg-red-500' : 'bg-amber-500'"
                                            :style="{ width: mounted ? Math.min(100, Math.round((item.stock / Math.max(1, item.min_stock)) * 100)) + '%' : '0%' }"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                            <span
                                :class="item.stock === 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700'"
                                class="px-2.5 py-1 rounded-full text-xs font-bold shrink-0"
                            >
                                Sisa {{ item.stock }} {{ item.unit }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-slate-400 py-8 text-center">Semua stok produk aman.</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="font-bold text-lg text-slate-900">Transaksi Terbaru</h2>
                            <p class="text-xs text-slate-500">5 nota penjualan terakhir</p>
                        </div>
                        <Link
                            :href="route('transactions.index')"
                            class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-lg"
                        >
                            Semua Riwayat →
                        </Link>
                    </div>
                    <div v-if="recentTransactions.length > 0" class="divide-y divide-slate-100">
                        <Link
                            v-for="tx in recentTransactions"
                            :key="tx.id"
                            :href="route('transactions.show', tx.id)"
                            class="py-3.5 flex items-center justify-between hover:bg-slate-50 hover:translate-x-1 -mx-2 px-3 rounded-xl transition-all duration-200"
                        >
                            <div>
                                <div class="font-bold text-sm text-slate-800">{{ tx.invoice_number }}</div>
                                <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-2">
                                    <span>{{ tx.customer_name || 'Pelanggan Umum' }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700">
                                        {{ tx.payment_method }}
                                    </span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-bold text-sm text-emerald-600">{{ formatRupiah(tx.total_amount) }}</div>
                                <div class="text-xs text-slate-400">{{ tx.user?.name }}</div>
                            </div>
                        </Link>
                    </div>
                    <p v-else class="text-sm text-slate-400 py-8 text-center">Belum ada transaksi.</p>
                </div>
            </div>

            <!-- Business Insights Row -->
            <div class="animate-fade-up grid grid-cols-1 lg:grid-cols-2 gap-6" style="animation-delay: 320ms;">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                    <h2 class="font-bold text-lg text-slate-900 mb-1">Produk Keuntungan Terbesar</h2>
                    <p class="text-xs text-slate-500 mb-4">Berdasarkan akumulasi laba kotor (harga jual - HPP)</p>
                    <div v-if="mostProfitableProducts?.length" class="divide-y divide-slate-100">
                        <div v-for="p in mostProfitableProducts" :key="p.name" class="py-2.5 flex items-center justify-between text-sm">
                            <div>
                                <div class="font-semibold text-slate-800">{{ p.name }}</div>
                                <div class="text-xs text-slate-500">Terjual {{ p.total_qty }} {{ p.unit }}</div>
                            </div>
                            <span class="font-bold text-indigo-600">{{ formatRupiah(p.gross_profit) }}</span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-slate-400 py-6 text-center">Belum ada data penjualan.</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                    <h2 class="font-bold text-lg text-slate-900 mb-1">Produk Penjualan Terendah</h2>
                    <p class="text-xs text-slate-500 mb-4">Produk aktif dengan jumlah terjual paling sedikit</p>
                    <div v-if="lowestProducts?.length" class="divide-y divide-slate-100">
                        <div v-for="p in lowestProducts" :key="p.name" class="py-2.5 flex items-center justify-between text-sm">
                            <div>
                                <div class="font-semibold text-slate-800">{{ p.name }}</div>
                                <div class="text-xs text-slate-500">Stok tersedia: {{ p.stock }} {{ p.unit }}</div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                                {{ p.total_qty }} terjual
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-slate-400 py-6 text-center">Belum ada produk aktif.</p>
                </div>
            </div>
        </div>

        <!-- Floating Calculator Toggle Button -->
        <button
            type="button"
            @click="showCalculator = !showCalculator"
            title="Buka Kalkulator Cepat"
            class="no-print fixed bottom-5 right-4 sm:right-6 z-40 inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-slate-900 hover:bg-emerald-700 text-white text-xs font-bold shadow-xl hover:scale-105 active:scale-95 transition-all duration-200"
        >
            <Calculator class="w-4 h-4 text-emerald-400" />
            <span>Kalkulator</span>
        </button>

        <QuickCalculator :open="showCalculator" @close="showCalculator = false" />
    </AuthenticatedLayout>
</template>
