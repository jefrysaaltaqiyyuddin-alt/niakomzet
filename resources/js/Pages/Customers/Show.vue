<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Phone, MapPin, Receipt, Wallet, Eye } from 'lucide-vue-next';

defineProps({
    customer: Object,
    transactions: Object,
    stats: Object,
});

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const formatDate = (iso) =>
    new Date(iso).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
</script>

<template>
    <Head :title="`Pelanggan - ${customer.name}`" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <Link
                    :href="route('customers.index')"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900"
                >
                    <ArrowLeft class="w-4 h-4" />
                    <span>Kembali ke Daftar Pelanggan</span>
                </Link>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                    <h1 class="text-xl font-bold text-slate-900">{{ customer.name }}</h1>
                    <div class="space-y-2 text-sm text-slate-600">
                        <div class="flex items-center gap-2">
                            <Phone class="w-4 h-4 text-slate-400" />
                            <span>{{ customer.phone || 'Nomor HP belum diisi' }}</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <MapPin class="w-4 h-4 text-slate-400 shrink-0 mt-0.5" />
                            <span>{{ customer.address || 'Alamat belum diisi' }}</span>
                        </div>
                    </div>
                    <div v-if="customer.notes" class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                        {{ customer.notes }}
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold uppercase text-slate-500">Jumlah Transaksi</div>
                        <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ stats.total_transactions }}</div>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center">
                        <Receipt class="w-5 h-5" />
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold uppercase text-slate-500">Total Pembelian</div>
                        <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ formatRupiah(stats.total_spent) }}</div>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <Wallet class="w-5 h-5" />
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="font-bold text-base text-slate-900">Riwayat Belanja Pelanggan</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Invoice</th>
                                <th class="px-5 py-3.5">Tanggal</th>
                                <th class="px-5 py-3.5">Kasir</th>
                                <th class="px-5 py-3.5">Metode</th>
                                <th class="px-5 py-3.5 text-right">Total</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="tx in transactions.data" :key="tx.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-semibold text-slate-900">{{ tx.invoice_number }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ formatDate(tx.created_at) }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ tx.user?.name }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase bg-emerald-50 text-emerald-700">
                                        {{ tx.payment_method }}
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
                                <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                    Belum ada riwayat belanja untuk pelanggan ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
