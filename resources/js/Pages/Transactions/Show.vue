<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Printer, RotateCcw, CheckCircle2, XCircle, AlertTriangle, X } from 'lucide-vue-next';

const props = defineProps({
    transaction: Object,
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
const showRefundModal = ref(false);

const refundRequestForm = useForm({
    refund_reason: '',
});

const reviewForm = useForm({
    refund_review_notes: '',
});

const statusBadge = computed(() => {
    const s = props.transaction?.status;
    if (s === 'refund_requested') return { label: 'Menunggu Persetujuan Refund', cls: 'bg-amber-100 text-amber-800 border-amber-200' };
    if (s === 'refunded') return { label: 'Transaksi Direfund', cls: 'bg-red-100 text-red-700 border-red-200' };
    if (s === 'refund_rejected') return { label: 'Pengajuan Refund Ditolak', cls: 'bg-slate-100 text-slate-700 border-slate-200' };
    return { label: 'Transaksi Selesai', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
});

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const printPage = () => window.print();

const submitRefundRequest = () => {
    refundRequestForm.post(route('transactions.refund-request', props.transaction.id), {
        onSuccess: () => {
            showRefundModal.value = false;
            refundRequestForm.reset();
        },
    });
};

const approveRefund = () => {
    reviewForm.post(route('transactions.refund-approve', props.transaction.id));
};

const rejectRefund = () => {
    reviewForm.post(route('transactions.refund-reject', props.transaction.id));
};
</script>

<template>
    <Head :title="`Struk ${transaction.invoice_number}`" />

    <AuthenticatedLayout>
        <div class="max-w-lg mx-auto space-y-4">
            <div class="no-print flex flex-wrap items-center justify-between gap-2">
                <Link
                    :href="route('transactions.index')"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900"
                >
                    <ArrowLeft class="w-4 h-4" />
                    <span>Kembali ke Riwayat</span>
                </Link>
                <div class="flex items-center gap-2">
                    <button
                        v-if="transaction.status === 'completed'"
                        type="button"
                        @click="showRefundModal = true"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold hover:bg-amber-100"
                    >
                        <RotateCcw class="w-3.5 h-3.5" />
                        <span>Ajukan Refund</span>
                    </button>
                    <button
                        @click="printPage"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800"
                    >
                        <Printer class="w-4 h-4" />
                        <span>Cetak Ulang Struk</span>
                    </button>
                </div>
            </div>

            <!-- Status & Refund Review Box -->
            <div class="no-print bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Status Transaksi</span>
                    <span :class="statusBadge.cls" class="px-2.5 py-1 rounded-full text-xs font-bold border">
                        {{ statusBadge.label }}
                    </span>
                </div>

                <div v-if="transaction.refund_reason" class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                    <div class="font-semibold text-slate-700">Alasan Pengajuan Refund:</div>
                    <div class="text-slate-600">{{ transaction.refund_reason }}</div>
                    <div v-if="transaction.refund_requester" class="text-[11px] text-slate-400">
                        Diajukan oleh: {{ transaction.refund_requester.name }}
                    </div>
                    <div v-if="transaction.refund_reviewer" class="text-[11px] text-slate-500 pt-1 border-t border-slate-200">
                        Ditinjau oleh {{ transaction.refund_reviewer.name }}
                        <span v-if="transaction.refund_review_notes"> — "{{ transaction.refund_review_notes }}"</span>
                    </div>
                </div>

                <!-- Admin Approval Controls -->
                <div v-if="isAdmin && transaction.status === 'refund_requested'" class="p-3 rounded-xl bg-amber-50 border border-amber-200 space-y-2.5">
                    <div class="flex items-center gap-2 text-xs font-bold text-amber-800">
                        <AlertTriangle class="w-4 h-4 text-amber-600" />
                        <span>Persetujuan Pembatalan / Refund (Pemilik Toko)</span>
                    </div>
                    <input
                        v-model="reviewForm.refund_review_notes"
                        type="text"
                        placeholder="Catatan persetujuan / penolakan (opsional)..."
                        class="w-full rounded-xl border-amber-200 bg-white text-xs"
                    />
                    <div class="flex gap-2">
                        <button
                            type="button"
                            @click="approveRefund"
                            :disabled="reviewForm.processing"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold disabled:opacity-50"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            <span>Setujui &amp; Kembalikan Stok</span>
                        </button>
                        <button
                            type="button"
                            @click="rejectRefund"
                            :disabled="reviewForm.processing"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold disabled:opacity-50"
                        >
                            <XCircle class="w-3.5 h-3.5" />
                            <span>Tolak Refund</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Printable Receipt -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm font-mono text-sm space-y-4">
                <div class="text-center border-b border-dashed border-slate-300 pb-4">
                    <h1 class="font-bold text-lg">TOKO FIRMAN - NAIKOMZET</h1>
                    <p class="text-xs text-slate-500">Labuhan Ratu, Kedaton, Bandar Lampung</p>
                    <p class="text-xs mt-2 font-semibold">{{ transaction.invoice_number }}</p>
                    <p class="text-xs text-slate-500">
                        {{ new Date(transaction.created_at).toLocaleString('id-ID') }}
                    </p>
                    <p class="text-xs text-slate-500">Kasir: {{ transaction.user?.name }}</p>
                    <p class="text-xs text-slate-500">Pelanggan: {{ transaction.customer_name || 'Pelanggan Umum' }}</p>
                </div>

                <div class="space-y-2 border-b border-dashed border-slate-300 pb-4">
                    <div v-for="item in transaction.items" :key="item.id" class="flex justify-between gap-2">
                        <div>
                            <div class="font-semibold">{{ item.product?.name || 'Produk' }}</div>
                            <div class="text-xs text-slate-500">
                                {{ item.quantity }} {{ item.product?.unit }} × {{ formatRupiah(item.unit_price) }}
                            </div>
                        </div>
                        <div class="font-semibold">{{ formatRupiah(item.subtotal) }}</div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div v-if="transaction.discount_amount > 0" class="flex justify-between text-xs text-slate-600">
                        <span>DISKON</span>
                        <span>- {{ formatRupiah(transaction.discount_amount) }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-base">
                        <span>TOTAL</span>
                        <span>{{ formatRupiah(transaction.total_amount) }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span>BAYAR ({{ transaction.payment_method.toUpperCase() }})</span>
                        <span>{{ formatRupiah(transaction.paid_amount) }}</span>
                    </div>
                    <div v-if="transaction.payment_method === 'tunai'" class="flex justify-between text-xs">
                        <span>KEMBALI</span>
                        <span>{{ formatRupiah(transaction.change_amount) }}</span>
                    </div>
                    <div v-if="transaction.notes" class="pt-1.5 text-xs text-slate-500 border-t border-dashed border-slate-200">
                        Catatan: {{ transaction.notes }}
                    </div>
                </div>

                <div class="text-center text-xs text-slate-400 pt-2 border-t border-dashed border-slate-300">
                    Terima kasih telah berbelanja di Toko Firman!
                </div>
            </div>
        </div>

        <!-- Refund Request Modal -->
        <div
            v-if="showRefundModal"
            class="no-print fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-base text-slate-900">Ajukan Pembatalan / Refund</h3>
                    <button @click="showRefundModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>
                <p class="text-xs text-slate-500">
                    Pengajuan refund untuk <strong>{{ transaction.invoice_number }}</strong> akan dikirim ke Pemilik Toko untuk disetujui. Stok barang baru akan kembali setelah disetujui Admin.
                </p>
                <form @submit.prevent="submitRefundRequest" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Pembatalan / Refund</label>
                        <textarea
                            v-model="refundRequestForm.refund_reason"
                            rows="3"
                            required
                            placeholder="Contoh: Salah input jumlah barang / pelanggan batal membeli..."
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        ></textarea>
                        <p v-if="refundRequestForm.errors.refund_reason" class="text-xs text-red-600 mt-1">
                            {{ refundRequestForm.errors.refund_reason }}
                        </p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            @click="showRefundModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="refundRequestForm.processing"
                            class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold disabled:opacity-50"
                        >
                            {{ refundRequestForm.processing ? 'Mengirim...' : 'Kirim Pengajuan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
