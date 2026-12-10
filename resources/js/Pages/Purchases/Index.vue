<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Plus, Search, Eye, CheckCircle2, XCircle, Trash2, X, ShoppingBasket } from 'lucide-vue-next';

const props = defineProps({
    purchases: Object,
    suppliers: Array,
    products: Array,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const status = ref(props.filters?.status || '');
const showModal = ref(false);

const applyFilters = () => {
    router.get(
        route('purchases.index'),
        { search: search.value || undefined, status: status.value || undefined },
        { preserveState: true, replace: true }
    );
};

watch(status, applyFilters);

const form = useForm({
    supplier_id: props.suppliers[0]?.id || '',
    purchase_date: new Date().toISOString().slice(0, 10),
    notes: '',
    confirm_now: true,
    items: [],
});

const openCreate = () => {
    form.reset();
    form.supplier_id = props.suppliers[0]?.id || '';
    form.purchase_date = new Date().toISOString().slice(0, 10);
    form.confirm_now = true;
    form.items = props.products.length > 0
        ? [{ product_id: props.products[0].id, quantity: 10, cost_price: props.products[0].cost_price || 0 }]
        : [];
    showModal.value = true;
};

const addItemRow = () => {
    if (props.products.length === 0) return;
    const p = props.products[0];
    form.items.push({ product_id: p.id, quantity: 1, cost_price: p.cost_price || 0 });
};

const onProductSelect = (row) => {
    const p = props.products.find((item) => Number(item.id) === Number(row.product_id));
    if (p) {
        row.cost_price = p.cost_price || 0;
    }
};

const removeItemRow = (idx) => {
    form.items.splice(idx, 1);
};

const totalPurchase = computed(() =>
    form.items.reduce((sum, item) => sum + Number(item.quantity || 0) * Number(item.cost_price || 0), 0)
);

const submitForm = () => {
    form.post(route('purchases.store'), {
        onSuccess: () => (showModal.value = false),
    });
};

const confirmPurchase = (po) => {
    router.post(route('purchases.confirm', po.id));
};

const cancelPurchase = (po) => {
    router.post(route('purchases.cancel', po.id));
};

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
</script>

<template>
    <Head title="Pembelian Barang" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Pembelian Barang (Restock)</h1>
                    <p class="text-sm text-slate-500">Catat pembelian barang dari supplier untuk menambah stok secara otomatis</p>
                </div>
                <button
                    @click="openCreate"
                    :disabled="suppliers.length === 0 || products.length === 0"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition disabled:opacity-50"
                >
                    <Plus class="w-4 h-4" />
                    <span>Buat Pembelian</span>
                </button>
            </div>

            <div v-if="suppliers.length === 0" class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-sm text-amber-800">
                Tambahkan minimal 1 data <Link :href="route('suppliers.index')" class="font-bold underline">Supplier</Link> terlebih dahulu sebelum membuat pembelian.
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-col md:flex-row gap-3">
                <form @submit.prevent="applyFilters" class="flex-1 flex gap-2">
                    <div class="relative flex-1">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nomor PO atau nama supplier..."
                            class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm bg-slate-50/70"
                        />
                    </div>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">Cari</button>
                </form>

                <select v-model="status" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="confirmed">Dikonfirmasi</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">No. PO</th>
                                <th class="px-5 py-3.5">Tanggal</th>
                                <th class="px-5 py-3.5">Supplier</th>
                                <th class="px-5 py-3.5 text-center">Item</th>
                                <th class="px-5 py-3.5 text-center">Status</th>
                                <th class="px-5 py-3.5 text-right">Total</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="po in purchases.data" :key="po.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-bold text-slate-900">{{ po.purchase_number }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ po.purchase_date?.slice(0, 10) }}</td>
                                <td class="px-5 py-3.5 font-medium text-slate-800">{{ po.supplier?.name }}</td>
                                <td class="px-5 py-3.5 text-center">{{ po.items_count }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    <span
                                        class="px-2.5 py-1 rounded-full text-xs font-bold uppercase"
                                        :class="po.status === 'confirmed' ? 'bg-emerald-100 text-emerald-700' : po.status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700'"
                                    >
                                        {{ po.status === 'confirmed' ? 'Dikonfirmasi' : po.status === 'cancelled' ? 'Dibatalkan' : 'Draft' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-slate-900">{{ formatRupiah(po.total_amount) }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <Link :href="route('purchases.show', po.id)" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" title="Detail">
                                            <Eye class="w-4 h-4" />
                                        </Link>
                                        <button
                                            v-if="po.status === 'draft'"
                                            @click="confirmPurchase(po)"
                                            class="p-2 rounded-lg text-emerald-600 hover:bg-emerald-50"
                                            title="Konfirmasi & Tambah Stok"
                                        >
                                            <CheckCircle2 class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="po.status === 'draft'"
                                            @click="cancelPurchase(po)"
                                            class="p-2 rounded-lg text-red-600 hover:bg-red-50"
                                            title="Batalkan"
                                        >
                                            <XCircle class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="purchases.data.length === 0">
                                <td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data pembelian.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="purchases.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in purchases.links"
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

        <!-- Create Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl max-h-[92vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <ShoppingBasket class="w-5 h-5 text-emerald-600" />
                        <h2 class="text-lg font-bold text-slate-900">Buat Pembelian Barang</h2>
                    </div>
                    <button @click="showModal = false" class="text-slate-400 hover:text-slate-600"><X class="w-5 h-5" /></button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-4 text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Supplier</label>
                            <select v-model="form.supplier_id" required class="w-full rounded-xl border-slate-300 text-sm">
                                <option v-for="sup in suppliers" :key="sup.id" :value="sup.id">{{ sup.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Tanggal Pembelian</label>
                            <input v-model="form.purchase_date" type="date" required class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="font-semibold text-slate-800">Daftar Barang</label>
                            <button type="button" @click="addItemRow" class="text-xs font-bold text-emerald-600 hover:underline">
                                + Tambah Baris
                            </button>
                        </div>

                        <div v-for="(row, idx) in form.items" :key="idx" class="grid grid-cols-12 gap-2 items-center bg-slate-50 p-2.5 rounded-xl border border-slate-200">
                            <div class="col-span-12 sm:col-span-5">
                                <select v-model="row.product_id" @change="onProductSelect(row)" class="w-full rounded-lg border-slate-300 text-xs">
                                    <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }} ({{ p.sku }})</option>
                                </select>
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <input v-model.number="row.quantity" type="number" min="1" placeholder="Qty" class="w-full rounded-lg border-slate-300 text-xs" />
                            </div>
                            <div class="col-span-6 sm:col-span-4">
                                <input v-model.number="row.cost_price" type="number" min="0" placeholder="Harga Modal" class="w-full rounded-lg border-slate-300 text-xs" />
                            </div>
                            <div class="col-span-2 sm:col-span-1 text-right">
                                <button type="button" @click="removeItemRow(idx)" :disabled="form.items.length === 1" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg disabled:opacity-30">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Catatan (Opsional)</label>
                        <input v-model="form.notes" type="text" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>

                    <div class="flex items-center justify-between p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-900 cursor-pointer">
                            <input v-model="form.confirm_now" type="checkbox" class="rounded border-emerald-300 text-emerald-600" />
                            <span>Langsung konfirmasi &amp; tambah stok sekarang</span>
                        </label>
                        <div class="text-right">
                            <div class="text-xs text-emerald-700">Total Pembelian</div>
                            <div class="text-base font-extrabold text-emerald-800">{{ formatRupiah(totalPurchase) }}</div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-slate-200 font-medium">Batal</button>
                        <button type="submit" :disabled="form.processing || form.items.length === 0" class="px-5 py-2 rounded-xl bg-emerald-600 text-white font-semibold">
                            Simpan Pembelian
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
