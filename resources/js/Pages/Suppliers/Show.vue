<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Phone, Mail, MapPin, FileText } from 'lucide-vue-next';

defineProps({
    supplier: Object,
});

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
</script>

<template>
    <Head :title="`Detail Supplier - ${supplier.name}`" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <Link :href="route('suppliers.index')" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">
                <ArrowLeft class="w-4 h-4" />
                <span>Kembali ke Daftar Supplier</span>
            </Link>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                <h1 class="text-2xl font-extrabold text-slate-900">{{ supplier.name }}</h1>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-slate-600">
                    <div class="flex items-center gap-2"><Phone class="w-4 h-4 text-emerald-600" /> {{ supplier.phone }}</div>
                    <div class="flex items-center gap-2"><Mail class="w-4 h-4 text-emerald-600" /> {{ supplier.email || 'Tidak ada email' }}</div>
                    <div class="flex items-center gap-2"><MapPin class="w-4 h-4 text-emerald-600" /> {{ supplier.address }}</div>
                </div>
                <div v-if="supplier.notes" class="p-3 rounded-xl bg-slate-50 text-xs text-slate-600 flex items-start gap-2">
                    <FileText class="w-4 h-4 text-slate-400 shrink-0 mt-0.5" />
                    <span>{{ supplier.notes }}</span>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 font-bold text-slate-900">Riwayat Pembelian dari Supplier Ini</div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">No. Pembelian</th>
                                <th class="px-5 py-3">Tanggal</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Total</th>
                                <th class="px-5 py-3 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="po in supplier.purchases" :key="po.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-semibold text-slate-900">{{ po.purchase_number }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ po.purchase_date }}</td>
                                <td class="px-5 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase" :class="po.status === 'confirmed' ? 'bg-emerald-100 text-emerald-700' : po.status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700'">
                                        {{ po.status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right font-bold">{{ formatRupiah(po.total_amount) }}</td>
                                <td class="px-5 py-3 text-right">
                                    <Link :href="route('purchases.show', po.id)" class="text-xs font-semibold text-emerald-600 hover:underline">Lihat</Link>
                                </td>
                            </tr>
                            <tr v-if="!supplier.purchases?.length">
                                <td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada riwayat pembelian.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
