<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, CheckCircle2, XCircle } from 'lucide-vue-next';

const props = defineProps({
    purchase: Object,
});

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

const confirmPurchase = () => router.post(route('purchases.confirm', props.purchase.id));
const cancelPurchase = () => router.post(route('purchases.cancel', props.purchase.id));
</script>

<template>
    <Head :title="`Detail Pembelian - ${purchase.purchase_number}`" />

    <AuthenticatedLayout>
        <div class="max-w-3xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <Link :href="route('purchases.index')" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">
                    <ArrowLeft class="w-4 h-4" />
                    <span>Kembali ke Pembelian</span>
                </Link>
                <div v-if="purchase.status === 'draft'" class="flex gap-2">
                    <button @click="confirmPurchase" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold">
                        <CheckCircle2 class="w-4 h-4" />
                        <span>Konfirmasi &amp; Tambah Stok</span>
                    </button>
                    <button @click="cancelPurchase" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-50 text-red-700 text-sm font-semibold">
                        <XCircle class="w-4 h-4" />
                        <span>Batalkan</span>
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h1 class="text-xl font-extrabold text-slate-900">{{ purchase.purchase_number }}</h1>
                        <p class="text-xs text-slate-500">Tanggal: {{ purchase.purchase_date?.slice(0, 10) }} • Dibuat oleh: {{ purchase.user?.name }}</p>
                    </div>
                    <span
                        class="px-3 py-1 rounded-full text-xs font-bold uppercase self-start"
                        :class="purchase.status === 'confirmed' ? 'bg-emerald-100 text-emerald-700' : purchase.status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700'"
                    >
                        {{ purchase.status }}
                    </span>
                </div>

                <div class="text-sm">
                    <div class="font-semibold text-slate-800">Supplier: {{ purchase.supplier?.name }}</div>
                    <div class="text-xs text-slate-500">{{ purchase.supplier?.phone }} • {{ purchase.supplier?.address }}</div>
                    <div v-if="purchase.notes" class="mt-2 text-xs text-slate-600">Catatan: {{ purchase.notes }}</div>
                </div>

                <div class="overflow-x-auto border rounded-xl border-slate-200">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Produk</th>
                                <th class="px-4 py-3 text-center">Qty</th>
                                <th class="px-4 py-3 text-right">Harga Modal</th>
                                <th class="px-4 py-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in purchase.items" :key="item.id">
                                <td class="px-4 py-3 font-medium">{{ item.product?.name }} ({{ item.product?.sku }})</td>
                                <td class="px-4 py-3 text-center">{{ item.quantity }} {{ item.product?.unit }}</td>
                                <td class="px-4 py-3 text-right">{{ formatRupiah(item.cost_price) }}</td>
                                <td class="px-4 py-3 text-right font-bold">{{ formatRupiah(item.subtotal) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-slate-50 font-bold">
                            <tr>
                                <td colspan="3" class="px-4 py-3 text-right">Total Pembelian</td>
                                <td class="px-4 py-3 text-right text-emerald-700">{{ formatRupiah(purchase.total_amount) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
