<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    ShoppingCart,
    Package,
    Tags,
    Boxes,
    Truck,
    ShoppingBasket,
    History,
    BarChart3,
    Users,
    UserCheck,
    Activity,
    Clock,
    Wallet,
    LogOut,
    Menu,
    X,
    Store,
    CheckCircle2,
    AlertCircle,
    AlertTriangle,
    Bell,
} from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => user.value?.role === 'admin');
const stockAlerts = computed(() => page.props.stockAlerts);
const totalAlertCount = computed(() =>
    (stockAlerts.value?.low_stock_count || 0) + (stockAlerts.value?.out_of_stock_count || 0)
);
const mobileOpen = ref(false);
const showAlertPopover = ref(false);

const toast = ref({ visible: false, type: 'success', message: '' });
let toastTimer = null;

const showToast = (type, message) => {
    toast.value = { visible: true, type, message };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.value.visible = false;
    }, 6000);
};

watch(
    () => [page.props.flash?.success, page.props.flash?.error, page.props.flash?.warning],
    ([success, error, warning]) => {
        if (error) showToast('error', error);
        else if (warning) showToast('warning', warning);
        else if (success) showToast('success', success);
    },
    { immediate: true }
);

const navGroups = computed(() => {
    if (isAdmin.value) {
        return [
            {
                title: 'Utama',
                items: [
                    { label: 'Dashboard', href: route('dashboard'), active: route().current('dashboard'), icon: LayoutDashboard },
                    { label: 'Kasir (POS)', href: route('pos.index'), active: route().current('pos.*'), icon: ShoppingCart },
                ],
            },
            {
                title: 'Operasional Toko',
                items: [
                    { label: 'Riwayat Transaksi', href: route('transactions.index'), active: route().current('transactions.*'), icon: History },
                    { label: 'Pelanggan', href: route('customers.index'), active: route().current('customers.*'), icon: UserCheck },
                    { label: 'Shift Kasir', href: route('shifts.index'), active: route().current('shifts.*'), icon: Clock },
                    { label: 'Pengeluaran Kas', href: route('expenses.index'), active: route().current('expenses.*'), icon: Wallet },
                ],
            },
            {
                title: 'Inventaris & Suplai',
                items: [
                    { label: 'Produk', href: route('products.index'), active: route().current('products.*'), icon: Package },
                    { label: 'Kategori', href: route('categories.index'), active: route().current('categories.*'), icon: Tags },
                    { label: 'Stok', href: route('stocks.index'), active: route().current('stocks.*'), icon: Boxes, badge: totalAlertCount.value },
                    { label: 'Supplier', href: route('suppliers.index'), active: route().current('suppliers.*'), icon: Truck },
                    { label: 'Pembelian', href: route('purchases.index'), active: route().current('purchases.*'), icon: ShoppingBasket },
                ],
            },
            {
                title: 'Laporan & Sistem',
                items: [
                    { label: 'Laporan', href: route('reports.index'), active: route().current('reports.*'), icon: BarChart3 },
                    { label: 'Pengguna', href: route('users.index'), active: route().current('users.*'), icon: Users },
                    { label: 'Activity Log', href: route('activity-logs.index'), active: route().current('activity-logs.*'), icon: Activity },
                ],
            },
        ];
    }

    return [
        {
            title: 'Kasir',
            items: [
                { label: 'Dashboard Kasir', href: route('kasir.dashboard'), active: route().current('kasir.dashboard'), icon: LayoutDashboard },
                { label: 'Kasir (POS)', href: route('pos.index'), active: route().current('pos.*'), icon: ShoppingCart },
            ],
        },
        {
            title: 'Operasional',
            items: [
                { label: 'Riwayat Transaksi', href: route('transactions.index'), active: route().current('transactions.*'), icon: History },
                { label: 'Pelanggan', href: route('customers.index'), active: route().current('customers.*'), icon: UserCheck },
                { label: 'Informasi Stok', href: route('stock-info.index'), active: route().current('stock-info.*'), icon: Boxes, badge: totalAlertCount.value },
                { label: 'Shift Kasir', href: route('shifts.index'), active: route().current('shifts.*'), icon: Clock },
                { label: 'Pengeluaran Kas', href: route('expenses.index'), active: route().current('expenses.*'), icon: Wallet },
            ],
        },
    ];
});

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="min-h-screen bg-slate-50 flex">
        <!-- Toast Notification -->
        <div
            v-if="toast.visible"
            class="no-print fixed top-4 right-4 z-50 max-w-sm w-full rounded-2xl shadow-lg border px-4 py-3 flex items-start gap-3 transition"
            :class="toast.type === 'error' ? 'bg-red-50 border-red-200 text-red-800' : toast.type === 'warning' ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800'"
        >
            <AlertCircle v-if="toast.type === 'error'" class="w-5 h-5 text-red-600 shrink-0 mt-0.5" />
            <AlertTriangle v-else-if="toast.type === 'warning'" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
            <CheckCircle2 v-else class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
            <div class="flex-1 text-sm font-medium">{{ toast.message }}</div>
            <button @click="toast.visible = false" class="text-slate-400 hover:text-slate-600">
                <X class="w-4 h-4" />
            </button>
        </div>

        <!-- Desktop Left Sidebar -->
        <aside class="no-print hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 bg-white border-r border-slate-200 z-30">
            <!-- Brand -->
            <div class="h-16 px-5 border-b border-slate-100 flex items-center gap-2.5 shrink-0">
                <Link :href="isAdmin ? route('dashboard') : route('kasir.dashboard')" class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white shadow-sm shrink-0">
                        <Store class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="font-bold text-slate-900 text-base leading-tight tracking-tight">NaikOmzet</div>
                        <div class="text-[11px] font-medium text-emerald-700">Toko Firman</div>
                    </div>
                </Link>
            </div>

            <!-- Nav Groups -->
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                <div v-for="group in navGroups" :key="group.title" class="space-y-1">
                    <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        {{ group.title }}
                    </div>
                    <Link
                        v-for="item in group.items"
                        :key="item.label"
                        :href="item.href"
                        :class="[
                            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition',
                            item.active
                                ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/20'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                        ]"
                    >
                        <component :is="item.icon" class="w-4 h-4 shrink-0" />
                        <span class="truncate flex-1">{{ item.label }}</span>
                        <span
                            v-if="item.badge > 0"
                            :class="item.active ? 'bg-white text-emerald-700' : 'bg-amber-100 text-amber-800'"
                            class="px-2 py-0.5 rounded-full text-[11px] font-bold shrink-0"
                        >
                            {{ item.badge }}
                        </span>
                    </Link>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="p-3 border-t border-slate-100 bg-slate-50/70">
                <div class="flex items-center justify-between gap-2 px-2 py-1.5">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-800 truncate">{{ user?.name }}</div>
                        <div class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">
                            {{ isAdmin ? 'Pemilik Toko' : 'Petugas Kasir' }}
                        </div>
                    </div>
                    <button
                        @click="logout"
                        class="p-2 rounded-xl text-slate-500 hover:text-red-600 hover:bg-red-50 transition shrink-0"
                        title="Keluar"
                    >
                        <LogOut class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="flex-1 flex flex-col lg:pl-64 min-w-0">
            <!-- Mobile / Tablet Top Header -->
            <header class="no-print lg:hidden bg-white border-b border-slate-200 sticky top-0 z-30">
                <div class="px-4 h-16 flex items-center justify-between gap-4">
                    <Link :href="isAdmin ? route('dashboard') : route('kasir.dashboard')" class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white shadow-sm">
                            <Store class="w-5 h-5" />
                        </div>
                        <div>
                            <span class="font-bold text-slate-900 text-base tracking-tight">NaikOmzet</span>
                            <span class="ml-2 text-xs font-medium px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Toko Firman
                            </span>
                        </div>
                    </Link>

                    <button
                        @click="mobileOpen = !mobileOpen"
                        class="p-2 rounded-lg text-slate-600 hover:bg-slate-100"
                    >
                        <Menu v-if="!mobileOpen" class="w-6 h-6" />
                        <X v-else class="w-6 h-6" />
                    </button>
                </div>

                <!-- Mobile Nav Drawer -->
                <div v-if="mobileOpen" class="border-t border-slate-200 bg-white px-4 py-4 space-y-4 max-h-[80vh] overflow-y-auto">
                    <div v-for="group in navGroups" :key="group.title" class="space-y-1">
                        <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            {{ group.title }}
                        </div>
                        <Link
                            v-for="item in group.items"
                            :key="item.label"
                            :href="item.href"
                            @click="mobileOpen = false"
                            :class="[
                                'flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold',
                                item.active
                                    ? 'bg-emerald-600 text-white'
                                    : 'text-slate-600 hover:bg-slate-100',
                            ]"
                        >
                            <component :is="item.icon" class="w-4 h-4" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <div class="text-xs text-slate-600">
                            <div class="font-semibold text-sm text-slate-800">{{ user?.name }}</div>
                            <div>{{ isAdmin ? 'Pemilik Toko' : 'Petugas Kasir' }}</div>
                        </div>
                        <button
                            @click="logout"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium text-red-600 bg-red-50"
                        >
                            <LogOut class="w-4 h-4" />
                            <span>Keluar</span>
                        </button>
                    </div>
                </div>
            </header>

            <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
                <!-- Automatic Stock Alert Notification Banner -->
                <div
                    v-if="totalAlertCount > 0"
                    class="no-print mb-5 relative bg-white rounded-2xl border border-amber-200 shadow-sm px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                >
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                            <Bell class="w-4 h-4" />
                        </div>
                        <div class="text-xs sm:text-sm">
                            <span class="font-bold text-slate-900">Notifikasi Stok Otomatis:</span>
                            <span class="text-slate-600 ml-1">
                                Ada
                                <strong v-if="stockAlerts.low_stock_count > 0" class="text-amber-700">
                                    {{ stockAlerts.low_stock_count }} produk stok menipis
                                </strong>
                                <span v-if="stockAlerts.low_stock_count > 0 && stockAlerts.out_of_stock_count > 0"> dan </span>
                                <strong v-if="stockAlerts.out_of_stock_count > 0" class="text-red-700">
                                    {{ stockAlerts.out_of_stock_count }} produk habis
                                </strong>.
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="showAlertPopover = !showAlertPopover"
                            class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold border border-amber-200 transition"
                        >
                            {{ showAlertPopover ? 'Tutup Rincian' : 'Lihat Rincian' }}
                        </button>
                        <Link
                            :href="isAdmin ? route('stocks.index', { status: 'low' }) : route('stock-info.index', { status: 'low' })"
                            class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition"
                        >
                            Cek Daftar Stok
                        </Link>
                    </div>

                    <!-- Popover Detail -->
                    <div
                        v-if="showAlertPopover"
                        class="absolute left-0 right-0 top-full mt-2 z-40 bg-white rounded-2xl border border-slate-200 shadow-xl p-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs"
                    >
                        <div>
                            <div class="font-bold text-amber-800 mb-2 flex items-center gap-1.5">
                                <AlertTriangle class="w-4 h-4 text-amber-500" />
                                <span>Stok Hampir Habis ({{ stockAlerts.low_stock_count }})</span>
                            </div>
                            <ul v-if="stockAlerts.low_stock_items?.length" class="space-y-1.5">
                                <li v-for="p in stockAlerts.low_stock_items" :key="p.id" class="flex justify-between gap-2 text-slate-700 bg-amber-50/50 px-2.5 py-1.5 rounded-lg">
                                    <span class="truncate font-medium">{{ p.name }}</span>
                                    <span class="font-bold text-amber-700 shrink-0">{{ p.stock }} {{ p.unit }}</span>
                                </li>
                            </ul>
                            <p v-else class="text-slate-400">Tidak ada produk menipis.</p>
                        </div>

                        <div>
                            <div class="font-bold text-red-700 mb-2 flex items-center gap-1.5">
                                <AlertCircle class="w-4 h-4 text-red-500" />
                                <span>Stok Habis ({{ stockAlerts.out_of_stock_count }})</span>
                            </div>
                            <ul v-if="stockAlerts.out_of_stock_items?.length" class="space-y-1.5">
                                <li v-for="p in stockAlerts.out_of_stock_items" :key="p.id" class="flex justify-between gap-2 text-slate-700 bg-red-50/50 px-2.5 py-1.5 rounded-lg">
                                    <span class="truncate font-medium">{{ p.name }}</span>
                                    <span class="font-bold text-red-700 shrink-0">0 {{ p.unit }}</span>
                                </li>
                            </ul>
                            <p v-else class="text-slate-400">Tidak ada produk habis.</p>
                        </div>
                    </div>
                </div>

                <slot />
            </main>
        </div>
    </div>
</template>
