<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Search, ArrowUpDown, History, PackageCheck, AlertTriangle, XCircle } from 'lucide-vue-next';

const props = defineProps({
    products: Object,
    movements: Object,
    summary: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const status = ref(props.filters?.status || '');
const movementType = ref(props.filters?.movement_type || '');

const applyFilters = () => {
    router.get(
        route('stocks.index'),
        {
            search: search.value || undefined,
            status: status.value || undefined,
            movement_type: movementType.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

watch([status, movementType], applyFilters);

const adjustProduct = ref(null);
const adjustForm = useForm({
    type: 'in',
    quantity: 1,
    notes: '',
});

const openAdjust = (product) => {
    adjustProduct.value = product;
    adjustForm.type = 'in';
    adjustForm.quantity = 1;
    adjustForm.notes = '';
};

const submitAdjust = () => {
    adjustForm.post(route('products.adjust-stock', adjustProduct.value.id), {
        onSuccess: () => (adjustProduct.value = null),
    });
};

const typeBadge = (type) => {
    const map = {
        in: { label: 'Stok Masuk', cls: 'bg-emerald-100 text-emerald-700' },
        purchase: { label: 'Pembelian', cls: 'bg-teal-100 text-teal-700' },
        out: { label: 'Stok Keluar', cls: 'bg-red-100 text-red-700' },
        sale: { label: 'Penjualan', cls: 'bg-sky-100 text-sky-700' },
        adjustment: { label: 'Penyesuaian', cls: 'bg-amber-100 text-amber-700' },
        return: { label: 'Retur', cls: 'bg-indigo-100 text-indigo-700' },
    };
    return map[type] || { label: type, cls: 'bg-slate-100 text-slate-700' };
};

const formatDate = (iso) =>
    new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <Head title="Manajemen Stok" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Manajemen &amp; Riwayat Stok</h1>
                    <p class="text-sm text-slate-500">Pantau status persediaan barang dan seluruh pergerakan stok</p>
                </div>
                <Link
                    :href="route('purchases.index')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition"
                >
                    <span>Catat Pembelian / Restock</span>
                </Link>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <button
                    type="button"
                    @click="status = status === 'available' ? '' : 'available'"
                    class="text-left bg-white rounded-2xl border p-4 shadow-sm transition"
                    :class="status === 'available' ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-slate-200/80'"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-emerald-600 uppercase">Stok Tersedia</span>
                        <PackageCheck class="w-5 h-5 text-emerald-500" />
                    </div>
                    <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ summary.available }}</div>
                </button>
                <button
                    type="button"
                    @click="status = status === 'low' ? '' : 'low'"
                    class="text-left bg-white rounded-2xl border p-4 shadow-sm transition"
                    :class="status === 'low' ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-slate-200/80'"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-amber-600 uppercase">Stok Menipis</span>
                        <AlertTriangle class="w-5 h-5 text-amber-500" />
                    </div>
                    <div class="mt-1 text-2xl font-extrabold text-amber-600">{{ summary.low }}</div>
                </button>
                <button
                    type="button"
                    @click="status = status === 'out' ? '' : 'out'"
                    class="text-left bg-white rounded-2xl border p-4 shadow-sm transition"
                    :class="status === 'out' ? 'border-red-500 ring-2 ring-red-500/20' : 'border-slate-200/80'"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-red-600 uppercase">Stok Habis</span>
                        <XCircle class="w-5 h-5 text-red-500" />
                    </div>
                    <div class="mt-1 text-2xl font-extrabold text-red-600">{{ summary.out }}</div>
                </button>
            </div>

            <!-- Filter Bar -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-col md:flex-row gap-3">
                <form @submit.prevent="applyFilters" class="flex-1 flex gap-2">
                    <div class="relative flex-1">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama produk atau SKU..."
                            class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm bg-slate-50/70"
                        />
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">Cari</button>
                </form>

                <select v-model="status" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Status Stok</option>
                    <option value="available">Stok Tersedia</option>
                    <option value="low">Stok Menipis</option>
                    <option value="out">Stok Habis</option>
                </select>

                <select v-model="movementType" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Jenis Pergerakan</option>
                    <option value="in">Stok Masuk</option>
                    <option value="out">Stok Keluar</option>
                    <option value="adjustment">Penyesuaian</option>
                    <option value="sale">Penjualan POS</option>
                    <option value="purchase">Pembelian Supplier</option>
                </select>
            </div>

            <!-- Product Stock Table -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 font-bold text-slate-900 flex items-center gap-2">
                    <ArrowUpDown class="w-4 h-4 text-emerald-600" />
                    <span>Status Stok Produk</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Produk</th>
                                <th class="px-5 py-3">SKU</th>
                                <th class="px-5 py-3 text-center">Stok Saat Ini</th>
                                <th class="px-5 py-3 text-center">Stok Minimum</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="product in products.data" :key="product.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-semibold text-slate-900">{{ product.name }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ product.sku }}</td>
                                <td class="px-5 py-3 text-center font-bold">{{ product.stock }} {{ product.unit }}</td>
                                <td class="px-5 py-3 text-center text-slate-500">{{ product.min_stock }} {{ product.unit }}</td>
                                <td class="px-5 py-3 text-center">
                                    <span v-if="product.stock === 0" class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">Stok Habis</span>
                                    <span v-else-if="product.stock <= product.min_stock" class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Stok Menipis</span>
                                    <span v-else class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Stok Tersedia</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <button
                                        @click="openAdjust(product)"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold"
                                    >
                                        Sesuaikan Stok
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="products.data.length === 0">
                                <td colspan="6" class="px-5 py-8 text-center text-slate-400">Tidak ada produk yang sesuai filter.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="products.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in products.links"
                        :key="link.label"
                        :href="link.url || '#'"
                        v-html="link.label"
                        :class="[
                            'px-3 py-1 rounded-lg text-xs font-semibold',
                            link.active ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                            !link.url ? 'opacity-40 pointer-events-none' : '',
                        ]"
                    />
                </div>
            </div>

            <!-- Stock Movements History -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 font-bold text-slate-900 flex items-center gap-2">
                    <History class="w-4 h-4 text-indigo-600" />
                    <span>Riwayat Pergerakan Stok</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Waktu</th>
                                <th class="px-5 py-3">Produk</th>
                                <th class="px-5 py-3">Jenis</th>
                                <th class="px-5 py-3 text-center">Jumlah</th>
                                <th class="px-5 py-3 text-center">Sebelum → Sesudah</th>
                                <th class="px-5 py-3">Keterangan</th>
                                <th class="px-5 py-3">User</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="m in movements.data" :key="m.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">{{ formatDate(m.created_at) }}</td>
                                <td class="px-5 py-3 font-semibold text-slate-800">{{ m.product?.name || '-' }}</td>
                                <td class="px-5 py-3">
                                    <span :class="typeBadge(m.type).cls" class="px-2.5 py-0.5 rounded-full text-xs font-bold">
                                        {{ typeBadge(m.type).label }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-center font-bold">{{ m.quantity }}</td>
                                <td class="px-5 py-3 text-center text-xs text-slate-600">{{ m.stock_before }} → {{ m.stock_after }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ m.notes || '-' }}</td>
                                <td class="px-5 py-3 text-xs text-slate-500">{{ m.user?.name || 'Sistem' }}</td>
                            </tr>
                            <tr v-if="movements.data.length === 0">
                                <td colspan="7" class="px-5 py-8 text-center text-slate-400">Belum ada riwayat pergerakan stok.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="movements.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in movements.links"
                        :key="link.label"
                        :href="link.url || '#'"
                        v-html="link.label"
                        :class="[
                            'px-3 py-1 rounded-lg text-xs font-semibold',
                            link.active ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                            !link.url ? 'opacity-40 pointer-events-none' : '',
                        ]"
                    />
                </div>
            </div>
        </div>

        <!-- Adjust Stock Modal -->
        <div v-if="adjustProduct" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Sesuaikan Stok Produk</h2>
                <p class="text-sm text-slate-600">
                    {{ adjustProduct.name }} (Stok saat ini: <strong>{{ adjustProduct.stock }} {{ adjustProduct.unit }}</strong>)
                </p>
                <form @submit.prevent="submitAdjust" class="space-y-4 text-sm">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Jenis Perubahan</label>
                        <select v-model="adjustForm.type" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="in">Stok Masuk (+)</option>
                            <option value="out">Stok Keluar (-)</option>
                            <option value="adjustment">Penyesuaian Stok Akhir (Opname)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">
                            {{ adjustForm.type === 'adjustment' ? 'Stok Akhir Sebenarnya' : 'Jumlah' }}
                        </label>
                        <input
                            v-model.number="adjustForm.quantity"
                            type="number"
                            :min="adjustForm.type === 'adjustment' ? 0 : 1"
                            required
                            class="w-full rounded-xl border-slate-300 text-sm"
                        />
                        <p v-if="adjustForm.errors.quantity" class="text-xs text-red-600 mt-1">{{ adjustForm.errors.quantity }}</p>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Keterangan</label>
                        <input
                            v-model="adjustForm.notes"
                            type="text"
                            placeholder="Contoh: Stok opname gudang / barang rusak"
                            class="w-full rounded-xl border-slate-300 text-sm"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="adjustProduct = null" class="px-4 py-2 rounded-xl border border-slate-200 font-medium">Batal</button>
                        <button type="submit" :disabled="adjustForm.processing" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
