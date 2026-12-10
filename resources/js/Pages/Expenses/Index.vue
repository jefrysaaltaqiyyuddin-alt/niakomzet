<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Plus, Wallet, CheckCircle2, XCircle, Clock, X } from 'lucide-vue-next';

const props = defineProps({
    expenses: Object,
    categories: Array,
    activeShift: Object,
    approvalThreshold: Number,
    filters: Object,
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
const categoryFilter = ref(props.filters?.category || '');
const statusFilter = ref(props.filters?.status || '');
const showAddModal = ref(false);

const form = useForm({
    category: props.categories?.[0] || 'Operasional',
    amount: 0,
    description: '',
    expense_date: new Date().toISOString().slice(0, 10),
});

const applyFilters = () => {
    router.get(
        route('expenses.index'),
        {
            category: categoryFilter.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const submitExpense = () => {
    form.post(route('expenses.store'), {
        onSuccess: () => {
            showAddModal.value = false;
            form.reset('amount', 'description');
        },
    });
};

const approveExpense = (expense) => {
    router.post(route('expenses.approve', expense.id));
};

const rejectExpense = (expense) => {
    router.post(route('expenses.reject', expense.id));
};

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const statusBadge = (status) => {
    if (status === 'pending_approval') return { label: 'Menunggu Admin', cls: 'bg-amber-100 text-amber-800' };
    if (status === 'rejected') return { label: 'Ditolak', cls: 'bg-red-100 text-red-700' };
    return { label: 'Disetujui', cls: 'bg-emerald-50 text-emerald-700' };
};
</script>

<template>
    <Head title="Pengeluaran Kas" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Pengeluaran Kas Toko</h1>
                    <p class="text-sm text-slate-500">
                        Catat pengeluaran operasional toko. Pengeluaran di atas {{ formatRupiah(approvalThreshold) }} memerlukan persetujuan Pemilik Toko.
                    </p>
                </div>
                <button
                    type="button"
                    @click="showAddModal = true"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm"
                >
                    <Plus class="w-4 h-4" />
                    <span>Catat Pengeluaran</span>
                </button>
            </div>

            <div
                v-if="activeShift"
                class="bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-3 flex items-center gap-2.5 text-xs text-emerald-800"
            >
                <Wallet class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>Shift kasir aktif terdeteksi. Pengeluaran yang Anda catat akan otomatis terhubung ke shift aktif Anda.</span>
            </div>
            <div
                v-else
                class="bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3 flex items-center gap-2.5 text-xs text-amber-800"
            >
                <Clock class="w-4 h-4 text-amber-600 shrink-0" />
                <span>Anda belum membuka shift. Jika pengeluaran berasal dari laci kas shift, buka shift terlebih dahulu di menu <strong>Shift Kasir</strong>.</span>
            </div>

            <!-- Filters -->
            <form @submit.prevent="applyFilters" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col sm:flex-row gap-3">
                <select v-model="categoryFilter" class="rounded-xl border-slate-200 text-sm flex-1">
                    <option value="">Semua Kategori</option>
                    <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                </select>
                <select v-model="statusFilter" class="rounded-xl border-slate-200 text-sm flex-1">
                    <option value="">Semua Status</option>
                    <option value="approved">Disetujui</option>
                    <option value="pending_approval">Menunggu Admin</option>
                    <option value="rejected">Ditolak</option>
                </select>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shrink-0">
                    Filter
                </button>
            </form>

            <!-- Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Tanggal</th>
                                <th class="px-5 py-3.5">Kategori</th>
                                <th class="px-5 py-3.5">Keterangan</th>
                                <th class="px-5 py-3.5">Petugas</th>
                                <th class="px-5 py-3.5 text-right">Nominal</th>
                                <th class="px-5 py-3.5 text-center">Status</th>
                                <th v-if="isAdmin" class="px-5 py-3.5 text-right">Persetujuan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="exp in expenses.data" :key="exp.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                    {{ new Date(exp.expense_date).toLocaleDateString('id-ID', { dateStyle: 'medium' }) }}
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ exp.category }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ exp.description }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ exp.user?.name }}</td>
                                <td class="px-5 py-3.5 text-right font-bold text-slate-900">{{ formatRupiah(exp.amount) }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    <span :class="statusBadge(exp.approval_status).cls" class="px-2.5 py-1 rounded-full text-xs font-bold">
                                        {{ statusBadge(exp.approval_status).label }}
                                    </span>
                                </td>
                                <td v-if="isAdmin" class="px-5 py-3.5 text-right">
                                    <div v-if="exp.approval_status === 'pending_approval'" class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="approveExpense(exp)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold"
                                        >
                                            <CheckCircle2 class="w-3.5 h-3.5" />
                                            <span>Setujui</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="rejectExpense(exp)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold"
                                        >
                                            <XCircle class="w-3.5 h-3.5" />
                                            <span>Tolak</span>
                                        </button>
                                    </div>
                                    <span v-else class="text-xs text-slate-400">-</span>
                                </td>
                            </tr>
                            <tr v-if="expenses.data.length === 0">
                                <td :colspan="isAdmin ? 7 : 6" class="px-5 py-10 text-center text-slate-400">
                                    Belum ada catatan pengeluaran kas.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="expenses.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in expenses.links"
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

        <!-- Add Expense Modal -->
        <div v-if="showAddModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-lg text-slate-900">Catat Pengeluaran Kas</h2>
                    <button @click="showAddModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitExpense" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                        <select v-model="form.category" class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                            <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal (Rp) *</label>
                        <input
                            v-model.number="form.amount"
                            type="number"
                            min="1"
                            required
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm font-bold"
                        />
                        <p v-if="form.errors.amount" class="text-xs text-red-600 mt-1">{{ form.errors.amount }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal *</label>
                        <input
                            v-model="form.expense_date"
                            type="date"
                            required
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan *</label>
                        <input
                            v-model="form.description"
                            type="text"
                            required
                            placeholder="Contoh: Beli kantong plastik ukuran sedang"
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        />
                        <p v-if="form.errors.description" class="text-xs text-red-600 mt-1">{{ form.errors.description }}</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showAddModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Pengeluaran' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
