<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Plus, Search, Pencil, Trash2, PackagePlus, X, ImagePlus } from 'lucide-vue-next';

const props = defineProps({
    products: Object,
    stats: Object,
    categories: Array,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const categoryId = ref(props.filters?.category_id || '');
const lowStock = ref(Boolean(props.filters?.low_stock));
const stockStatus = ref(props.filters?.stock_status || '');
const sortBy = ref(props.filters?.sort_by || 'name');
const sortDir = ref(props.filters?.sort_dir || 'asc');

const productList = computed(() => props.products?.data || []);

const applyFilters = () => {
    router.get(
        route('products.index'),
        {
            search: search.value || undefined,
            category_id: categoryId.value || undefined,
            low_stock: lowStock.value ? 1 : undefined,
            stock_status: stockStatus.value || undefined,
            sort_by: sortBy.value || undefined,
            sort_dir: sortDir.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

watch([categoryId, lowStock, stockStatus, sortBy, sortDir], applyFilters);

const showModal = ref(false);
const editingProduct = ref(null);
const previewUrl = ref('');

const form = useForm({
    category_id: '',
    sku: '',
    name: '',
    image: '',
    image_file: null,
    unit: 'pcs',
    cost_price: 0,
    selling_price: 0,
    stock: 0,
    min_stock: 5,
    is_active: true,
});

const openCreate = () => {
    editingProduct.value = null;
    form.reset();
    form.category_id = props.categories[0]?.id || '';
    form.unit = 'pcs';
    form.min_stock = 5;
    form.is_active = true;
    previewUrl.value = '';
    showModal.value = true;
};

const openEdit = (product) => {
    editingProduct.value = product;
    form.category_id = product.category_id;
    form.sku = product.sku;
    form.name = product.name;
    form.image = product.image || '';
    form.image_file = null;
    form.unit = product.unit;
    form.cost_price = product.cost_price;
    form.selling_price = product.selling_price;
    form.stock = product.stock;
    form.min_stock = product.min_stock;
    form.is_active = Boolean(product.is_active);
    previewUrl.value = product.image || '';
    showModal.value = true;
};

const onFileChange = (e) => {
    const file = e.target.files?.[0];
    if (file) {
        form.image_file = file;
        previewUrl.value = URL.createObjectURL(file);
    }
};

const submitForm = () => {
    if (editingProduct.value) {
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(route('products.update', editingProduct.value.id), {
                forceFormData: true,
                onSuccess: () => (showModal.value = false),
            });
    } else {
        form.post(route('products.store'), {
            forceFormData: true,
            onSuccess: () => (showModal.value = false),
        });
    }
};

const stockModalProduct = ref(null);
const stockForm = useForm({ addition: 10 });

const openStockModal = (product) => {
    stockModalProduct.value = product;
    stockForm.addition = 10;
};

const submitStock = () => {
    stockForm.post(route('products.adjust-stock', stockModalProduct.value.id), {
        onSuccess: () => (stockModalProduct.value = null),
    });
};

const deleteTarget = ref(null);
const deleteProduct = (product) => {
    deleteTarget.value = product;
};
const confirmDeleteProduct = () => {
    if (!deleteTarget.value) return;
    router.delete(route('products.destroy', deleteTarget.value.id), {
        onFinish: () => (deleteTarget.value = null),
    });
};

const fallbackImg = (e) => {
    e.target.src = '/images/products/default.svg';
};

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);
</script>

<template>
    <Head title="Produk & Stok" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Pengelolaan Produk &amp; Stok</h1>
                    <p class="text-sm text-slate-500">Katalog barang sembako Toko Firman lengkap dengan foto &amp; status stok</p>
                </div>
                <button
                    @click="openCreate"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-sm font-bold shadow-md shadow-emerald-600/20 transition"
                >
                    <Plus class="w-4 h-4" />
                    <span>Tambah Produk</span>
                </button>
            </div>

            <!-- Stats Mini Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-400 uppercase">Total Produk</div>
                    <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ stats.total }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-emerald-600 uppercase">Stok Aman</div>
                    <div class="mt-1 text-2xl font-extrabold text-emerald-600">{{ stats.aman }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-amber-600 uppercase">Stok Menipis</div>
                    <div class="mt-1 text-2xl font-extrabold text-amber-600">{{ stats.menipis }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-red-600 uppercase">Stok Habis</div>
                    <div class="mt-1 text-2xl font-extrabold text-red-600">{{ stats.habis }}</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-col md:flex-row gap-3 md:items-center">
                <form @submit.prevent="applyFilters" class="relative flex-1 flex gap-2">
                    <div class="relative flex-1">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama produk atau SKU..."
                            class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500 bg-slate-50/60"
                        />
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800">
                        Cari
                    </button>
                </form>

                <select
                    v-model="categoryId"
                    class="rounded-xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
                    <option value="">Semua Kategori</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                </select>

                <select v-model="stockStatus" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Status Stok</option>
                    <option value="available">Stok Aman</option>
                    <option value="low">Stok Menipis</option>
                    <option value="out">Stok Habis</option>
                </select>

                <select v-model="sortBy" class="rounded-xl border-slate-200 text-sm">
                    <option value="name">Urut: Nama</option>
                    <option value="stock">Urut: Stok</option>
                    <option value="selling_price">Urut: Harga Jual</option>
                    <option value="created_at">Urut: Terbaru</option>
                </select>

                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer select-none px-3 py-2 rounded-xl bg-amber-50 border border-amber-200/70">
                    <input
                        v-model="lowStock"
                        type="checkbox"
                        class="rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                    />
                    <span class="font-medium text-amber-900">Hanya Stok Menipis</span>
                </label>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Produk</th>
                                <th class="px-5 py-3.5">Kategori</th>
                                <th class="px-5 py-3.5 text-right">Harga Modal</th>
                                <th class="px-5 py-3.5 text-right">Harga Jual</th>
                                <th class="px-5 py-3.5 text-center">Stok</th>
                                <th class="px-5 py-3.5 text-center">Status</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="product in productList" :key="product.id" class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <img
                                            :src="product.image || '/images/products/default.svg'"
                                            @error="fallbackImg"
                                            :alt="product.name"
                                            class="w-12 h-12 rounded-xl object-cover bg-slate-100 border border-slate-200 shrink-0"
                                        />
                                        <div>
                                            <div class="font-bold text-slate-900">{{ product.name }}</div>
                                            <div class="text-xs text-slate-400">{{ product.sku }} • Satuan: {{ product.unit }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ product.category?.name }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-500">{{ formatRupiah(product.cost_price) }}</td>
                                <td class="px-5 py-3.5 text-right font-bold text-slate-900">{{ formatRupiah(product.selling_price) }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="font-bold text-slate-900">{{ product.stock }} {{ product.unit }}</div>
                                    <div class="text-[11px] text-slate-400">Min: {{ product.min_stock }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span
                                        v-if="!product.is_active"
                                        class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500"
                                    >
                                        Nonaktif
                                    </span>
                                    <span
                                        v-else-if="product.stock === 0"
                                        class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700"
                                    >
                                        Habis
                                    </span>
                                    <span
                                        v-else-if="product.stock <= product.min_stock"
                                        class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700"
                                    >
                                        Menipis
                                    </span>
                                    <span
                                        v-else
                                        class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700"
                                    >
                                        Aman
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            @click="openStockModal(product)"
                                            title="Tambah Stok"
                                            class="p-2 rounded-lg text-emerald-600 hover:bg-emerald-50"
                                        >
                                            <PackagePlus class="w-4 h-4" />
                                        </button>
                                        <button
                                            @click="openEdit(product)"
                                            title="Ubah Produk"
                                            class="p-2 rounded-lg text-slate-600 hover:bg-slate-100"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            @click="deleteProduct(product)"
                                            title="Nonaktifkan / Hapus"
                                            class="p-2 rounded-lg text-red-600 hover:bg-red-50"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="productList.length === 0">
                                <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                    Tidak ada produk yang cocok.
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
                            link.active ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                            !link.url ? 'opacity-40 pointer-events-none' : '',
                        ]"
                    />
                </div>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl max-h-[92vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ editingProduct ? 'Ubah Produk' : 'Tambah Produk Baru' }}
                    </h2>
                    <button @click="showModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-4 text-sm">
                    <!-- Photo upload & preview -->
                    <div class="flex items-center gap-4 p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <img
                            :src="previewUrl || form.image || '/images/products/default.svg'"
                            @error="fallbackImg"
                            alt="Preview"
                            class="w-16 h-16 rounded-xl object-cover bg-white border border-slate-200 shrink-0"
                        />
                        <div class="flex-1 space-y-1.5">
                            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                <ImagePlus class="w-3.5 h-3.5" />
                                <span>Upload Foto Produk</span>
                                <input type="file" accept="image/*" @change="onFileChange" class="hidden" />
                            </label>
                            <input
                                v-model="form.image"
                                type="text"
                                placeholder="Atau tempel URL foto produk (https://...)"
                                class="w-full rounded-lg border-slate-200 text-xs"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">SKU</label>
                            <input v-model="form.sku" type="text" required class="w-full rounded-xl border-slate-300 text-sm" />
                            <p v-if="form.errors.sku" class="text-xs text-red-600 mt-1">{{ form.errors.sku }}</p>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Kategori</label>
                            <select v-model="form.category_id" required class="w-full rounded-xl border-slate-300 text-sm">
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nama Produk</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Satuan</label>
                            <input v-model="form.unit" type="text" required placeholder="kg / pcs / bks" class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Harga Modal</label>
                            <input v-model.number="form.cost_price" type="number" min="0" required class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Harga Jual</label>
                            <input v-model.number="form.selling_price" type="number" min="1" required class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Stok Saat Ini</label>
                            <input v-model.number="form.stock" type="number" min="0" required class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Batas Minimum Stok</label>
                            <input v-model.number="form.min_stock" type="number" min="0" required class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>

                    <div v-if="editingProduct" class="flex items-center gap-2">
                        <input v-model="form.is_active" type="checkbox" id="is_active" class="rounded border-slate-300 text-emerald-600" />
                        <label for="is_active" class="text-slate-700">Produk Aktif Dijual</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 font-medium">
                            Batal
                        </button>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Stock Modal -->
        <div v-if="stockModalProduct" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Tambah Stok Masuk</h2>
                <p class="text-sm text-slate-600">
                    {{ stockModalProduct.name }} (Stok saat ini: {{ stockModalProduct.stock }} {{ stockModalProduct.unit }})
                </p>
                <form @submit.prevent="submitStock" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah Penambahan</label>
                        <input v-model.number="stockForm.addition" type="number" min="1" required class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="stockModalProduct = null" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium">
                            Batal
                        </button>
                        <button type="submit" :disabled="stockForm.processing" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold">
                            Tambah Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Delete Confirm Modal -->
        <div v-if="deleteTarget" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4">
                <h3 class="text-lg font-bold text-slate-900">Hapus / Nonaktifkan Produk?</h3>
                <p class="text-sm text-slate-600">
                    Produk <strong>{{ deleteTarget.name }}</strong> akan dinonaktifkan jika sudah memiliki riwayat transaksi, atau dihapus permanen jika belum pernah terjual.
                </p>
                <div class="flex justify-end gap-2">
                    <button @click="deleteTarget = null" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium">Batal</button>
                    <button @click="confirmDeleteProduct" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold">Lanjutkan</button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
