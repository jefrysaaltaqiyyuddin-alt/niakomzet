<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Search, Eye } from 'lucide-vue-next';

const props = defineProps({
    transactions: Object,
    cashiers: Array,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const date = ref(props.filters?.date || '');
const paymentMethod = ref(props.filters?.payment_method || '');
const statusFilter = ref(props.filters?.status || '');
const userId = ref(props.filters?.user_id || '');
const minAmount = ref(props.filters?.min_amount || '');
const maxAmount = ref(props.filters?.max_amount || '');

const applyFilters = () => {
    router.get(
        route('transactions.index'),
        {
            search: search.value || undefined,
            date: date.value || undefined,
            payment_method: paymentMethod.value || undefined,
            status: statusFilter.value || undefined,
            user_id: userId.value || undefined,
            min_amount: minAmount.value || undefined,
            max_amount: maxAmount.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const statusBadge = (status) => {
    if (status === 'refund_requested') return { label: 'Menunggu Refund', cls: 'bg-amber-100 text-amber-800' };
    if (status === 'refunded') return { label: 'Direfund', cls: 'bg-red-100 text-red-700' };
    if (status === 'refund_rejected') return { label: 'Refund Ditolak', cls: 'bg-slate-200 text-slate-700' };
    return { label: 'Selesai', cls: 'bg-emerald-50 text-emerald-700' };
};

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const formatDate = (iso) => {
    return new Date(iso).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
};
</script>

<template>
    <Head title="Riwayat Transaksi" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Riwayat Transaksi Penjualan</h1>
                <p class="text-sm text-slate-500">Daftar nota invoice Toko Firman</p>
            </div>

            <form @submit.prevent="applyFilters" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3">
                <div class="relative sm:col-span-2">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari invoice, pelanggan, atau barang..."
                        class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm"
                    />
                </div>
                <input v-model="date" type="date" class="rounded-xl border-slate-200 text-sm" />
                <select v-model="paymentMethod" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Metode</option>
                    <option value="tunai">Tunai</option>
                    <option value="qris">QRIS</option>
                    <option value="transfer">Transfer</option>
                </select>
                <select v-model="statusFilter" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Status</option>
                    <option value="completed">Selesai</option>
                    <option value="refund_requested">Menunggu Refund</option>
                    <option value="refunded">Direfund</option>
                    <option value="refund_rejected">Refund Ditolak</option>
                </select>
                <select v-if="cashiers?.length" v-model="userId" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Kasir</option>
                    <option v-for="c in cashiers" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <div class="flex gap-2" :class="cashiers?.length ? '' : 'lg:col-span-2'">
                    <input v-model="minAmount" type="number" min="0" placeholder="Min Rp" class="w-full rounded-xl border-slate-200 text-sm" />
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shrink-0">
                        Filter
                    </button>
                </div>
            </form>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Invoice</th>
                                <th class="px-5 py-3.5">Waktu</th>
                                <th class="px-5 py-3.5">Pelanggan</th>
                                <th class="px-5 py-3.5">Kasir</th>
                                <th class="px-5 py-3.5">Metode</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Total</th>
                                <th class="px-5 py-3.5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="tx in transactions.data" :key="tx.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-semibold text-slate-900">{{ tx.invoice_number }}</td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ formatDate(tx.created_at) }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ tx.customer_name || 'Pelanggan Umum' }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ tx.user?.name }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold uppercase bg-emerald-50 text-emerald-700">
                                        {{ tx.payment_method }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span :class="statusBadge(tx.status).cls" class="px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap">
                                        {{ statusBadge(tx.status).label }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-slate-900">{{ formatRupiah(tx.total_amount) }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <Link
                                        :href="route('transactions.show', tx.id)"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold"
                                    >
                                        <Eye class="w-3.5 h-3.5" />
                                        <span>Struk</span>
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="transactions.data.length === 0">
                                <td colspan="8" class="px-5 py-10 text-center text-slate-400">Belum ada transaksi.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="transactions.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in transactions.links"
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
    </AuthenticatedLayout>
</template>
