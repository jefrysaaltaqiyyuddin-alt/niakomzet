<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {
    Search,
    Plus,
    Minus,
    Trash2,
    ShoppingBag,
    Printer,
    CheckCircle2,
    X,
    Banknote,
    QrCode,
    Landmark,
    User,
    Tag,
    FileText,
} from 'lucide-vue-next';

const props = defineProps({
    products: Array,
    categories: Array,
    customers: Array,
});

const page = usePage();
const search = ref('');
const selectedCategory = ref('');
const stockFilter = ref('');
const cart = ref([]);
const selectedCustomerId = ref('');
const customerName = ref('');
const paymentMethod = ref('tunai');
const discountAmount = ref(0);
const paidAmount = ref(0);
const notes = ref('');
const showReceiptModal = ref(false);
const activeReceipt = ref(null);

watch(
    () => page.props.flash?.receipt,
    (receipt) => {
        if (receipt) {
            activeReceipt.value = receipt;
            showReceiptModal.value = true;
            cart.value = [];
            selectedCustomerId.value = '';
            customerName.value = '';
            paymentMethod.value = 'tunai';
            discountAmount.value = 0;
            paidAmount.value = 0;
            notes.value = '';
        }
    },
    { immediate: true }
);

const lowStockCount = computed(() =>
    props.products.filter((p) => p.stock > 0 && p.stock <= p.min_stock).length
);

const outOfStockCount = computed(() =>
    props.products.filter((p) => p.stock === 0).length
);

const filteredProducts = computed(() => {
    const keyword = search.value.trim().toLowerCase();
    return props.products.filter((p) => {
        const matchSearch =
            keyword === '' ||
            p.name.toLowerCase().includes(keyword) ||
            (p.sku && p.sku.toLowerCase().includes(keyword));
        const matchCategory =
            selectedCategory.value === '' || Number(p.category_id) === Number(selectedCategory.value);
        const matchStock =
            stockFilter.value === '' ||
            (stockFilter.value === 'low' && p.stock > 0 && p.stock <= p.min_stock) ||
            (stockFilter.value === 'out' && p.stock === 0);
        return matchSearch && matchCategory && matchStock;
    });
});

const totalItemsCount = computed(() =>
    cart.value.reduce((sum, item) => sum + item.quantity, 0)
);

const subtotalAmount = computed(() =>
    cart.value.reduce((sum, item) => sum + item.selling_price * item.quantity, 0)
);

const sanitizedDiscount = computed(() => {
    const raw = Math.max(0, Number(discountAmount.value || 0));
    return Math.min(raw, subtotalAmount.value);
});

const totalAmount = computed(() =>
    Math.max(0, subtotalAmount.value - sanitizedDiscount.value)
);

const changeAmount = computed(() => {
    if (paymentMethod.value !== 'tunai') return 0;
    return Math.max(0, Number(paidAmount.value || 0) - totalAmount.value);
});

const canSubmit = computed(() => {
    if (cart.value.length === 0 || form.processing) return false;
    if (paymentMethod.value === 'tunai') {
        return Number(paidAmount.value || 0) >= totalAmount.value;
    }
    return true;
});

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

const fallbackImg = (e) => {
    e.target.src = '/images/products/default.svg';
};

const getCartQty = (productId) => {
    const found = cart.value.find((i) => i.id === productId);
    return found ? found.quantity : 0;
};

const addToCart = (product) => {
    if (product.stock <= 0) return;
    const existing = cart.value.find((item) => item.id === product.id);
    if (existing) {
        if (existing.quantity < product.stock) {
            existing.quantity += 1;
        }
    } else {
        cart.value.push({
            id: product.id,
            sku: product.sku,
            name: product.name,
            image: product.image,
            unit: product.unit,
            selling_price: product.selling_price,
            stock: product.stock,
            quantity: 1,
        });
    }
};

const updateQty = (item, delta) => {
    const next = item.quantity + delta;
    if (next <= 0) {
        cart.value = cart.value.filter((i) => i.id !== item.id);
    } else if (next <= item.stock) {
        item.quantity = next;
    }
};

const setItemQty = (item, rawValue) => {
    const parsed = parseInt(rawValue, 10);
    if (Number.isNaN(parsed) || parsed <= 0) {
        item.quantity = 1;
        return;
    }
    item.quantity = Math.min(parsed, item.stock);
};

const removeFromCart = (id) => {
    cart.value = cart.value.filter((i) => i.id !== id);
};

const addCashPreset = (amount) => {
    paidAmount.value = Number(paidAmount.value || 0) + amount;
};

const setExactCash = () => {
    paidAmount.value = totalAmount.value;
};

const selectPaymentMethod = (method) => {
    paymentMethod.value = method;
    if (method !== 'tunai') {
        paidAmount.value = totalAmount.value;
    }
};

const form = useForm({
    customer_id: null,
    customer_name: '',
    payment_method: 'tunai',
    discount_amount: 0,
    paid_amount: 0,
    notes: '',
    items: [],
});

const submitTransaction = () => {
    if (!canSubmit.value) return;
    form.customer_id = selectedCustomerId.value ? Number(selectedCustomerId.value) : null;
    form.customer_name = customerName.value.trim() || 'Pelanggan Umum';
    form.payment_method = paymentMethod.value;
    form.discount_amount = sanitizedDiscount.value;
    form.paid_amount = paymentMethod.value === 'tunai' ? Number(paidAmount.value || 0) : totalAmount.value;
    form.notes = notes.value.trim();
    form.items = cart.value.map((i) => ({
        product_id: i.id,
        quantity: i.quantity,
    }));

    form.post(route('pos.store'), {
        preserveScroll: true,
    });
};

const printReceipt = () => {
    window.print();
};
</script>

<template>
    <Head title="Kasir (POS)" />

    <AuthenticatedLayout>
        <div class="no-print grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Left: Product Catalog -->
            <div class="lg:col-span-7 xl:col-span-8 space-y-4">
                <!-- Search & Category Pills -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm space-y-3">
                    <div class="relative">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Ketik nama produk atau kode SKU secara manual..."
                            class="w-full pl-10 pr-9 py-2.5 rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm bg-slate-50/70"
                        />
                        <button
                            v-if="search"
                            type="button"
                            @click="search = ''"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                            title="Hapus pencarian"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>

                    <div class="flex items-center gap-2 overflow-x-auto pb-1">
                        <button
                            type="button"
                            @click="selectedCategory = ''; stockFilter = ''"
                            :class="selectedCategory === '' && stockFilter === '' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition"
                        >
                            Semua ({{ products.length }})
                        </button>
                        <button
                            v-if="lowStockCount > 0"
                            type="button"
                            @click="stockFilter = stockFilter === 'low' ? '' : 'low'; selectedCategory = ''"
                            :class="stockFilter === 'low' ? 'bg-amber-500 text-white shadow-sm' : 'bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition"
                        >
                            Stok Menipis ({{ lowStockCount }})
                        </button>
                        <button
                            v-if="outOfStockCount > 0"
                            type="button"
                            @click="stockFilter = stockFilter === 'out' ? '' : 'out'; selectedCategory = ''"
                            :class="stockFilter === 'out' ? 'bg-red-600 text-white shadow-sm' : 'bg-red-50 text-red-700 border border-red-200 hover:bg-red-100'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition"
                        >
                            Stok Habis ({{ outOfStockCount }})
                        </button>
                        <button
                            v-for="cat in categories"
                            :key="cat.id"
                            type="button"
                            @click="selectedCategory = cat.id; stockFilter = ''"
                            :class="Number(selectedCategory) === Number(cat.id) ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition"
                        >
                            {{ cat.name }}
                        </button>
                    </div>
                </div>

                <!-- Product Grid (scrollable container optimized for laptop height) -->
                <div class="max-h-[calc(100vh-14.5rem)] overflow-y-auto pr-1">
                    <div v-if="filteredProducts.length > 0" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3.5">
                        <button
                            v-for="product in filteredProducts"
                            :key="product.id"
                            type="button"
                            @click="addToCart(product)"
                            :disabled="product.stock <= 0"
                            :class="[
                                'group text-left bg-white rounded-2xl border overflow-hidden transition flex flex-col justify-between relative',
                                product.stock <= 0
                                    ? 'border-slate-200 opacity-55 cursor-not-allowed'
                                    : getCartQty(product.id) > 0
                                      ? 'border-emerald-500 ring-2 ring-emerald-500/20 shadow-md cursor-pointer'
                                      : 'border-slate-200/80 hover:border-emerald-400 hover:shadow-md cursor-pointer',
                            ]"
                        >
                            <div class="relative aspect-[4/3] w-full bg-slate-100 overflow-hidden">
                                <img
                                    :src="product.image || '/images/products/default.svg'"
                                    @error="fallbackImg"
                                    :alt="product.name"
                                    class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                />
                                <span
                                    :class="[
                                        'absolute top-2 right-2 text-[11px] font-bold px-2 py-0.5 rounded-full shadow-sm backdrop-blur-sm',
                                        product.stock === 0
                                            ? 'bg-red-600 text-white'
                                            : product.stock <= product.min_stock
                                              ? 'bg-amber-500 text-white'
                                              : 'bg-white/90 text-slate-800',
                                    ]"
                                >
                                    {{ product.stock === 0 ? 'Habis' : `${product.stock} ${product.unit}` }}
                                </span>
                                <span
                                    v-if="getCartQty(product.id) > 0"
                                    class="absolute top-2 left-2 w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-extrabold flex items-center justify-center shadow"
                                >
                                    {{ getCartQty(product.id) }}
                                </span>
                            </div>

                            <div class="p-3 flex-1 flex flex-col justify-between w-full">
                                <div>
                                    <div class="flex items-center justify-between gap-1 text-[10px] font-medium text-slate-400">
                                        <span class="truncate">{{ product.category?.name }}</span>
                                        <span class="font-mono shrink-0">{{ product.sku }}</span>
                                    </div>
                                    <h3 class="font-bold text-sm text-slate-900 line-clamp-2 mt-0.5 leading-snug">
                                        {{ product.name }}
                                    </h3>
                                </div>
                                <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between">
                                    <div>
                                        <span class="font-extrabold text-emerald-600 text-sm">
                                            {{ formatRupiah(product.selling_price) }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">/{{ product.unit }}</span>
                                    </div>
                                    <span
                                        v-if="product.stock > 0"
                                        class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center transition"
                                    >
                                        <Plus class="w-4 h-4" />
                                    </span>
                                </div>
                            </div>
                        </button>
                    </div>

                    <div v-else class="bg-white rounded-2xl border border-slate-200 p-12 text-center space-y-2">
                        <Search class="w-8 h-8 text-slate-300 mx-auto" />
                        <p class="text-sm font-semibold text-slate-600">Produk tidak ditemukan</p>
                        <p class="text-xs text-slate-400">Coba ubah kata kunci nama produk, kode SKU, atau pilih kategori lain.</p>
                    </div>
                </div>
            </div>

            <!-- Right: Cart & Payment -->
            <div class="lg:col-span-5 xl:col-span-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-md sticky top-20 overflow-hidden">
                    <div class="bg-gradient-to-r from-slate-900 to-emerald-900 px-5 py-3.5 text-white flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <ShoppingBag class="w-5 h-5 text-emerald-400" />
                            <div>
                                <h2 class="font-bold text-base leading-tight">Keranjang Kasir</h2>
                                <p class="text-[11px] text-slate-300">Toko Firman Smart POS</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-white/15 text-emerald-300">
                            {{ totalItemsCount }} barang
                        </span>
                    </div>

                    <div class="p-4 space-y-3.5 max-h-[calc(100vh-11rem)] overflow-y-auto">
                        <div
                            v-if="form.errors.items || form.errors.paid_amount || form.errors.payment_method || form.errors.discount_amount"
                            class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 font-medium"
                        >
                            {{ form.errors.items || form.errors.paid_amount || form.errors.payment_method || form.errors.discount_amount }}
                        </div>

                        <!-- Cart Items -->
                        <div v-if="cart.length > 0" class="max-h-52 overflow-y-auto divide-y divide-slate-100 pr-1">
                            <div v-for="item in cart" :key="item.id" class="py-2.5 flex items-center gap-2.5">
                                <img
                                    :src="item.image || '/images/products/default.svg'"
                                    @error="fallbackImg"
                                    :alt="item.name"
                                    class="w-10 h-10 rounded-xl object-cover bg-slate-100 border border-slate-200 shrink-0"
                                />
                                <div class="min-w-0 flex-1">
                                    <div class="font-semibold text-xs text-slate-800 truncate">{{ item.name }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ formatRupiah(item.selling_price) }} × {{ item.quantity }} {{ item.unit }}
                                    </div>
                                    <div class="text-xs font-bold text-emerald-700">
                                        {{ formatRupiah(item.selling_price * item.quantity) }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <button
                                        type="button"
                                        @click="updateQty(item, -1)"
                                        class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-700"
                                    >
                                        <Minus class="w-3 h-3" />
                                    </button>
                                    <input
                                        :value="item.quantity"
                                        @change="setItemQty(item, $event.target.value)"
                                        type="number"
                                        min="1"
                                        :max="item.stock"
                                        class="w-11 text-center text-xs font-bold rounded-lg border-slate-200 py-1 px-1 focus:border-emerald-500 focus:ring-emerald-500"
                                    />
                                    <button
                                        type="button"
                                        @click="updateQty(item, 1)"
                                        :disabled="item.quantity >= item.stock"
                                        class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-700 disabled:opacity-40"
                                    >
                                        <Plus class="w-3 h-3" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="removeFromCart(item.id)"
                                        class="w-6 h-6 rounded-lg text-red-500 hover:bg-red-50 flex items-center justify-center ml-0.5"
                                        title="Hapus barang"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div v-else class="py-8 text-center space-y-2">
                            <ShoppingBag class="w-9 h-9 text-slate-300 mx-auto" />
                            <p class="text-xs text-slate-400">Klik produk di kiri untuk menambahkan ke keranjang.</p>
                        </div>

                        <div class="border-t border-slate-200 pt-3 space-y-3">
                            <!-- Customer -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="text-xs font-semibold text-slate-600">Pelanggan</label>
                                    <button
                                        type="button"
                                        @click="selectedCustomerId = ''; customerName = ''"
                                        class="text-[11px] font-semibold text-emerald-600 hover:text-emerald-700"
                                    >
                                        Pelanggan Umum
                                    </button>
                                </div>
                                <select
                                    v-model="selectedCustomerId"
                                    class="w-full mb-1.5 rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-xs"
                                >
                                    <option value="">-- Pelanggan Umum / Input Manual --</option>
                                    <option v-for="cust in customers" :key="cust.id" :value="cust.id">
                                        {{ cust.name }}{{ cust.phone ? ` (${cust.phone})` : '' }}
                                    </option>
                                </select>
                                <div v-if="!selectedCustomerId" class="relative">
                                    <User class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                    <input
                                        v-model="customerName"
                                        type="text"
                                        placeholder="Pelanggan Umum (atau ketik nama)"
                                        class="w-full pl-9 pr-3 py-1.5 rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-xs"
                                    />
                                </div>
                            </div>

                            <!-- Discount & Notes -->
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Diskon (Rp)</label>
                                    <div class="relative">
                                        <Tag class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
                                        <input
                                            v-model.number="discountAmount"
                                            type="number"
                                            min="0"
                                            :max="subtotalAmount"
                                            class="w-full pl-8 pr-2 py-1.5 rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-xs font-semibold"
                                        />
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan</label>
                                    <div class="relative">
                                        <FileText class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
                                        <input
                                            v-model="notes"
                                            type="text"
                                            placeholder="Opsional..."
                                            class="w-full pl-8 pr-2 py-1.5 rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-xs"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Method -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Metode Pembayaran</label>
                                <div class="grid grid-cols-3 gap-1.5">
                                    <button
                                        type="button"
                                        @click="selectPaymentMethod('tunai')"
                                        :class="paymentMethod === 'tunai' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                        class="py-2 px-2 rounded-xl border text-xs font-semibold flex items-center justify-center gap-1 transition"
                                    >
                                        <Banknote class="w-3.5 h-3.5" />
                                        <span>Tunai</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="selectPaymentMethod('qris')"
                                        :class="paymentMethod === 'qris' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                        class="py-2 px-2 rounded-xl border text-xs font-semibold flex items-center justify-center gap-1 transition"
                                    >
                                        <QrCode class="w-3.5 h-3.5" />
                                        <span>QRIS</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="selectPaymentMethod('transfer')"
                                        :class="paymentMethod === 'transfer' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                        class="py-2 px-2 rounded-xl border text-xs font-semibold flex items-center justify-center gap-1 transition"
                                    >
                                        <Landmark class="w-3.5 h-3.5" />
                                        <span>Transfer</span>
                                    </button>
                                </div>
                                <p v-if="paymentMethod !== 'tunai'" class="text-[11px] text-slate-500 mt-1">
                                    Pastikan bukti {{ paymentMethod.toUpperCase() }} sudah diterima sebelum menyimpan transaksi.
                                </p>
                            </div>

                            <!-- Cash Input -->
                            <div v-if="paymentMethod === 'tunai'" class="space-y-1.5">
                                <label class="block text-xs font-semibold text-slate-600">Uang Diterima (Rp)</label>
                                <input
                                    v-model.number="paidAmount"
                                    type="number"
                                    min="0"
                                    class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm font-bold py-2"
                                />
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        type="button"
                                        @click="setExactCash"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-bold hover:bg-emerald-100"
                                    >
                                        Uang Pas
                                    </button>
                                    <button
                                        v-for="nominal in [10000, 20000, 50000, 100000]"
                                        :key="nominal"
                                        type="button"
                                        @click="addCashPreset(nominal)"
                                        class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200"
                                    >
                                        +{{ nominal / 1000 }}rb
                                    </button>
                                </div>
                            </div>

                            <!-- Summary Box -->
                            <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-3.5 space-y-1.5">
                                <div v-if="sanitizedDiscount > 0" class="flex justify-between items-center text-xs text-slate-600">
                                    <span>Subtotal</span>
                                    <span>{{ formatRupiah(subtotalAmount) }}</span>
                                </div>
                                <div v-if="sanitizedDiscount > 0" class="flex justify-between items-center text-xs text-amber-700">
                                    <span>Diskon</span>
                                    <span>- {{ formatRupiah(sanitizedDiscount) }}</span>
                                </div>
                                <div class="flex justify-between items-center font-extrabold text-slate-900 text-base">
                                    <span>Total Tagihan</span>
                                    <span class="text-emerald-600 text-lg">{{ formatRupiah(totalAmount) }}</span>
                                </div>
                                <div v-if="paymentMethod === 'tunai'" class="flex justify-between items-center text-xs text-slate-600">
                                    <span>Kembalian</span>
                                    <span class="font-bold text-slate-800">{{ formatRupiah(changeAmount) }}</span>
                                </div>
                            </div>

                            <p
                                v-if="cart.length > 0 && paymentMethod === 'tunai' && Number(paidAmount || 0) < totalAmount"
                                class="text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2"
                            >
                                Masukkan <strong>Uang Diterima</strong> minimal {{ formatRupiah(totalAmount) }} atau klik <strong>Uang Pas</strong>.
                            </p>

                            <button
                                type="button"
                                @click="submitTransaction"
                                :disabled="!canSubmit"
                                class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm shadow-lg shadow-emerald-600/20 transition disabled:opacity-50 disabled:shadow-none"
                            >
                                {{ form.processing ? 'Menyimpan Transaksi...' : 'Bayar & Simpan Transaksi' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Receipt Modal -->
        <div
            v-if="showReceiptModal && activeReceipt"
            class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4">
                <div class="no-print flex items-center justify-between">
                    <div class="flex items-center gap-2 text-emerald-600 font-bold">
                        <CheckCircle2 class="w-5 h-5" />
                        <span>Transaksi Berhasil</span>
                    </div>
                    <button @click="showReceiptModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div class="border border-dashed border-slate-300 rounded-xl p-4 text-xs font-mono space-y-2.5">
                    <div class="text-center border-b border-dashed border-slate-300 pb-2">
                        <div class="font-bold text-sm">TOKO FIRMAN - NAIKOMZET</div>
                        <div>Labuhan Ratu, Kedaton, Bandar Lampung</div>
                        <div class="mt-1 font-semibold">{{ activeReceipt.invoice_number }}</div>
                        <div class="text-[11px] text-slate-500">{{ formatDateTime(activeReceipt.created_at) }}</div>
                        <div class="text-[11px] text-slate-500">Kasir: {{ activeReceipt.user?.name }}</div>
                        <div class="text-[11px] text-slate-500">Pelanggan: {{ activeReceipt.customer_name || 'Pelanggan Umum' }}</div>
                    </div>
                    <div class="space-y-1.5 border-b border-dashed border-slate-300 pb-2">
                        <div v-for="item in activeReceipt.items" :key="item.id" class="flex justify-between gap-2">
                            <div>
                                <div class="font-semibold">{{ item.product?.name }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ item.quantity }} {{ item.product?.unit }} × {{ formatRupiah(item.unit_price) }}
                                </div>
                            </div>
                            <span class="font-semibold">{{ formatRupiah(item.subtotal) }}</span>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <div v-if="activeReceipt.discount_amount > 0" class="flex justify-between text-slate-600">
                            <span>DISKON</span>
                            <span>- {{ formatRupiah(activeReceipt.discount_amount) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-sm">
                            <span>TOTAL</span>
                            <span>{{ formatRupiah(activeReceipt.total_amount) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>BAYAR ({{ activeReceipt.payment_method.toUpperCase() }})</span>
                            <span>{{ formatRupiah(activeReceipt.paid_amount) }}</span>
                        </div>
                        <div v-if="activeReceipt.payment_method === 'tunai'" class="flex justify-between">
                            <span>KEMBALI</span>
                            <span>{{ formatRupiah(activeReceipt.change_amount) }}</span>
                        </div>
                        <div v-if="activeReceipt.notes" class="pt-1 text-[11px] text-slate-500 border-t border-dashed border-slate-200">
                            Catatan: {{ activeReceipt.notes }}
                        </div>
                    </div>
                </div>

                <div class="no-print flex gap-2">
                    <button
                        type="button"
                        @click="printReceipt"
                        class="flex-1 inline-flex items-center justify-center gap-2 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800"
                    >
                        <Printer class="w-4 h-4" />
                        <span>Cetak Struk</span>
                    </button>
                    <button
                        type="button"
                        @click="showReceiptModal = false"
                        class="flex-1 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700"
                    >
                        Transaksi Baru
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
