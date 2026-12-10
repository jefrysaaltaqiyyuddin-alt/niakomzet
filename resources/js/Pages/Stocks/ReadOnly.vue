<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Search, CheckCircle2, AlertTriangle, AlertCircle } from 'lucide-vue-next';

const props = defineProps({
    products: Object,
    categories: Array,
    summary: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const categoryId = ref(props.filters?.category_id || '');
const status = ref(props.filters?.status || '');

const applyFilters = () => {
    router.get(
        route('stock-info.index'),
        {
            search: search.value || undefined,
            category_id: categoryId.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const stockBadge = (p) => {
    if (p.stock === 0) return { label: 'Habis', cls: 'bg-red-100 text-red-700 border-red-200' };
    if (p.stock <= p.min_stock) return { label: 'Hampir Habis', cls: 'bg-amber-100 text-amber-800 border-amber-200' };
    return { label: 'Tersedia', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
};
</script>

<template>
    <Head title="Informasi Stok" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Informasi Stok Produk</h1>
                <p class="text-sm text-slate-500">
                    Pantauan ketersediaan barang toko (hanya lihat). Hubungi Pemilik Toko jika ada stok yang perlu diisi ulang.
                </p>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-emerald-200 bg-emerald-50/30 p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold text-emerald-700">Stok Tersedia</div>
                        <div class="text-2xl font-extrabold text-emerald-800 mt-1">{{ summary.available }} produk</div>
                    </div>
                    <CheckCircle2 class="w-7 h-7 text-emerald-500" />
                </div>
                <div class="bg-white rounded-2xl border border-amber-200 bg-amber-50/40 p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold text-amber-700">Hampir Habis</div>
                        <div class="text-2xl font-extrabold text-amber-800 mt-1">{{ summary.low }} produk</div>
                    </div>
                    <AlertTriangle class="w-7 h-7 text-amber-500" />
                </div>
                <div class="bg-white rounded-2xl border border-red-200 bg-red-50/40 p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold text-red-700">Stok Habis</div>
                        <div class="text-2xl font-extrabold text-red-800 mt-1">{{ summary.out }} produk</div>
                    </div>
                    <AlertCircle class="w-7 h-7 text-red-500" />
                </div>
            </div>

            <!-- Filters -->
            <form @submit.prevent="applyFilters" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="relative sm:col-span-2">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama produk atau kode SKU..."
                        class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>
                <select v-model="categoryId" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Kategori</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                </select>
                <div class="flex gap-2">
                    <select v-model="status" class="w-full rounded-xl border-slate-200 text-sm">
                        <option value="">Semua Status</option>
                        <option value="available">Tersedia</option>
                        <option value="low">Hampir Habis</option>
                        <option value="out">Habis</option>
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shrink-0">
                        Filter
                    </button>
                </div>
            </form>

            <!-- Read-Only Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Produk</th>
                                <th class="px-5 py-3.5">Kategori</th>
                                <th class="px-5 py-3.5 text-right">Harga Jual</th>
                                <th class="px-5 py-3.5 text-center">Stok Tersedia</th>
                                <th class="px-5 py-3.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="p in products.data" :key="p.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ p.name }}</div>
                                    <div class="text-xs font-mono text-slate-400">{{ p.sku }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ p.category?.name || '-' }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold text-slate-800">
                                    {{ formatRupiah(p.selling_price) }}
                                </td>
                                <td class="px-5 py-3.5 text-center font-bold text-slate-900">
                                    {{ p.stock }} {{ p.unit }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span :class="stockBadge(p).cls" class="px-2.5 py-1 rounded-full text-xs font-bold border">
                                        {{ stockBadge(p).label }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="products.data.length === 0">
                                <td colspan="5" class="px-5 py-10 text-center text-slate-400">
                                    Tidak ada produk yang cocok dengan filter.
                                </td>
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
                            link.active ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200',
                            !link.url ? 'opacity-50 pointer-events-none' : '',
                        ]"
                    />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
