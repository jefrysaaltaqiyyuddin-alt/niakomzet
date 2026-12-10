<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Clock, PlayCircle, StopCircle, Wallet, Banknote, CreditCard, ArrowDownCircle, CheckCircle2 } from 'lucide-vue-next';

const props = defineProps({
    activeShift: Object,
    activeTotals: Object,
    shifts: Object,
});

const openForm = useForm({
    opening_cash: 0,
    opening_notes: '',
});

const closeForm = useForm({
    actual_cash: props.activeTotals?.expected_cash ?? 0,
    closing_notes: '',
});

const liveDifference = computed(() => {
    if (!props.activeTotals) return 0;
    return Number(closeForm.actual_cash || 0) - Number(props.activeTotals.expected_cash || 0);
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

const submitOpenShift = () => {
    openForm.post(route('shifts.open'), {
        preserveScroll: true,
        onSuccess: () => openForm.reset(),
    });
};

const submitCloseShift = () => {
    if (!props.activeShift) return;
    if (!confirm('Tutup shift kasir sekarang dan simpan rekap kas?')) return;
    closeForm.post(route('shifts.close', props.activeShift.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Shift Kasir" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Shift Kasir</h1>
                <p class="text-sm text-slate-500">Buka shift dengan modal awal, pantau arus kas laci, dan tutup shift untuk menghitung selisih kas.</p>
            </div>

            <!-- Active Shift OR Open Shift Form -->
            <div v-if="!activeShift" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm max-w-xl space-y-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <PlayCircle class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="font-bold text-base text-slate-900">Buka Shift Baru</h2>
                        <p class="text-xs text-slate-500">Catat modal awal laci kasir sebelum mulai melayani transaksi.</p>
                    </div>
                </div>

                <form @submit.prevent="submitOpenShift" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Modal Awal Kasir (Rp) *</label>
                        <input
                            v-model.number="openForm.opening_cash"
                            type="number"
                            min="0"
                            required
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-base font-bold"
                        />
                        <p v-if="openForm.errors.opening_cash" class="text-xs text-red-600 mt-1">{{ openForm.errors.opening_cash }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Buka Shift (Opsional)</label>
                        <input
                            v-model="openForm.opening_notes"
                            type="text"
                            placeholder="Contoh: Uang pecahan lengkap..."
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        />
                    </div>

                    <button
                        type="submit"
                        :disabled="openForm.processing"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm disabled:opacity-50"
                    >
                        <PlayCircle class="w-4 h-4" />
                        <span>{{ openForm.processing ? 'Membuka Shift...' : 'Buka Shift Sekarang' }}</span>
                    </button>
                </form>
            </div>

            <div v-else class="space-y-5">
                <!-- Active Shift Summary -->
                <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                                <CheckCircle2 class="w-3.5 h-3.5" />
                                <span>Shift Aktif</span>
                            </span>
                            <span class="text-xs text-slate-500">Dibuka: {{ formatDateTime(activeShift.opened_at) }}</span>
                        </div>
                        <span class="text-xs font-semibold text-slate-600">Kasir: {{ activeShift.user?.name }}</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                            <div class="text-xs text-slate-500 flex items-center gap-1"><Wallet class="w-3.5 h-3.5" /> Modal Awal</div>
                            <div class="text-lg font-extrabold text-slate-900 mt-1">{{ formatRupiah(activeShift.opening_cash) }}</div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200">
                            <div class="text-xs text-emerald-700 flex items-center gap-1"><Banknote class="w-3.5 h-3.5" /> Penjualan Tunai</div>
                            <div class="text-lg font-extrabold text-emerald-700 mt-1">{{ formatRupiah(activeTotals.cash_sales_total) }}</div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                            <div class="text-xs text-slate-500 flex items-center gap-1"><CreditCard class="w-3.5 h-3.5" /> Non-Tunai (Terpisah)</div>
                            <div class="text-lg font-extrabold text-slate-800 mt-1">{{ formatRupiah(activeTotals.non_cash_sales_total) }}</div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-amber-50/60 border border-amber-200">
                            <div class="text-xs text-amber-700 flex items-center gap-1"><ArrowDownCircle class="w-3.5 h-3.5" /> Pengeluaran Kas</div>
                            <div class="text-lg font-extrabold text-amber-800 mt-1">{{ formatRupiah(activeTotals.expenses_total) }}</div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-900 text-white">
                            <div class="text-xs text-slate-300">Kas Seharusnya di Laci</div>
                            <div class="text-lg font-extrabold text-emerald-400 mt-1">{{ formatRupiah(activeTotals.expected_cash) }}</div>
                        </div>
                    </div>

                    <!-- Close Shift Form -->
                    <form @submit.prevent="submitCloseShift" class="border-t border-slate-100 pt-4 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Uang Fisik di Laci (Rp) *</label>
                            <input
                                v-model.number="closeForm.actual_cash"
                                type="number"
                                min="0"
                                required
                                class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm font-bold"
                            />
                            <p v-if="closeForm.errors.actual_cash" class="text-xs text-red-600 mt-1">{{ closeForm.errors.actual_cash }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Selisih Kas:
                                <span :class="liveDifference === 0 ? 'text-emerald-600' : liveDifference > 0 ? 'text-blue-600' : 'text-red-600'">
                                    {{ formatRupiah(liveDifference) }}
                                </span>
                            </label>
                            <input
                                v-model="closeForm.closing_notes"
                                type="text"
                                placeholder="Catatan tutup shift (opsional)..."
                                class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                            />
                        </div>

                        <button
                            type="submit"
                            :disabled="closeForm.processing"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold shadow-sm disabled:opacity-50"
                        >
                            <StopCircle class="w-4 h-4" />
                            <span>{{ closeForm.processing ? 'Menutup Shift...' : 'Tutup Shift & Simpan Rekap' }}</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Shift History -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-2">
                    <Clock class="w-4 h-4 text-emerald-600" />
                    <h2 class="font-bold text-base text-slate-900">Riwayat Shift Kasir</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Kasir</th>
                                <th class="px-4 py-3">Waktu Shift</th>
                                <th class="px-4 py-3 text-right">Modal Awal</th>
                                <th class="px-4 py-3 text-right">Tunai</th>
                                <th class="px-4 py-3 text-right">Non-Tunai</th>
                                <th class="px-4 py-3 text-right">Pengeluaran</th>
                                <th class="px-4 py-3 text-right">Kas Seharusnya</th>
                                <th class="px-4 py-3 text-right">Uang Fisik</th>
                                <th class="px-4 py-3 text-right">Selisih</th>
                                <th class="px-4 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="s in shifts.data" :key="s.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-semibold text-slate-900">{{ s.user?.name }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <div>Buka: {{ formatDateTime(s.opened_at) }}</div>
                                    <div v-if="s.closed_at" class="text-slate-400">Tutup: {{ formatDateTime(s.closed_at) }}</div>
                                </td>
                                <td class="px-4 py-3 text-right">{{ formatRupiah(s.opening_cash) }}</td>
                                <td class="px-4 py-3 text-right text-emerald-700 font-semibold">{{ formatRupiah(s.cash_sales_total) }}</td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ formatRupiah(s.non_cash_sales_total) }}</td>
                                <td class="px-4 py-3 text-right text-amber-700">{{ formatRupiah(s.expenses_total) }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ formatRupiah(s.expected_cash) }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ s.actual_cash !== null ? formatRupiah(s.actual_cash) : '-' }}</td>
                                <td
                                    class="px-4 py-3 text-right font-bold"
                                    :class="s.cash_difference === 0 ? 'text-emerald-600' : s.cash_difference < 0 ? 'text-red-600' : 'text-blue-600'"
                                >
                                    {{ s.status === 'closed' ? formatRupiah(s.cash_difference) : '-' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        :class="s.status === 'open' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'"
                                        class="px-2.5 py-1 rounded-full text-xs font-bold"
                                    >
                                        {{ s.status === 'open' ? 'Aktif' : 'Ditutup' }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="shifts.data.length === 0">
                                <td colspan="10" class="px-5 py-10 text-center text-slate-400">
                                    Belum ada riwayat shift kasir.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="shifts.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in shifts.links"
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
