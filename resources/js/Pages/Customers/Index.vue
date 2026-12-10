<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Search, Plus, Eye, Trash2, UserCheck, Phone, MapPin, X } from 'lucide-vue-next';

const props = defineProps({
    customers: Object,
    filters: Object,
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
const search = ref(props.filters?.search || '');
const showAddModal = ref(false);

const form = useForm({
    name: '',
    phone: '',
    address: '',
    notes: '',
});

const applySearch = () => {
    router.get(
        route('customers.index'),
        { search: search.value || undefined },
        { preserveState: true, replace: true }
    );
};

const submitCustomer = () => {
    form.post(route('customers.store'), {
        onSuccess: () => {
            showAddModal.value = false;
            form.reset();
        },
    });
};

const deleteCustomer = (customer) => {
    if (!confirm(`Hapus pelanggan "${customer.name}"?`)) return;
    router.delete(route('customers.destroy', customer.id));
};

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);
</script>

<template>
    <Head title="Pelanggan" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Data Pelanggan</h1>
                    <p class="text-sm text-slate-500">Daftar pelanggan tetap dan riwayat transaksi pelanggan</p>
                </div>
                <button
                    type="button"
                    @click="showAddModal = true"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm"
                >
                    <Plus class="w-4 h-4" />
                    <span>Tambah Pelanggan</span>
                </button>
            </div>

            <form @submit.prevent="applySearch" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama pelanggan atau nomor HP..."
                        class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>
                <button
                    type="submit"
                    class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shrink-0"
                >
                    Cari
                </button>
            </form>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Nama Pelanggan</th>
                                <th class="px-5 py-3.5">Nomor HP</th>
                                <th class="px-5 py-3.5">Alamat</th>
                                <th class="px-5 py-3.5 text-center">Jumlah Transaksi</th>
                                <th class="px-5 py-3.5 text-right">Total Pembelian</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="cust in customers.data" :key="cust.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-semibold text-slate-900">
                                    <div class="flex items-center gap-2">
                                        <UserCheck class="w-4 h-4 text-emerald-600 shrink-0" />
                                        <span>{{ cust.name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">
                                    <span v-if="cust.phone" class="inline-flex items-center gap-1">
                                        <Phone class="w-3.5 h-3.5 text-slate-400" />
                                        {{ cust.phone }}
                                    </span>
                                    <span v-else class="text-slate-400">-</span>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 max-w-xs truncate">
                                    <span v-if="cust.address" class="inline-flex items-center gap-1">
                                        <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                        {{ cust.address }}
                                    </span>
                                    <span v-else class="text-slate-400">-</span>
                                </td>
                                <td class="px-5 py-3.5 text-center font-semibold text-slate-700">
                                    {{ cust.transactions_count || 0 }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-emerald-700">
                                    {{ formatRupiah(cust.transactions_sum_total_amount || 0) }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <Link
                                            :href="route('customers.show', cust.id)"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold"
                                        >
                                            <Eye class="w-3.5 h-3.5" />
                                            <span>Detail</span>
                                        </Link>
                                        <button
                                            v-if="isAdmin"
                                            type="button"
                                            @click="deleteCustomer(cust)"
                                            class="p-1.5 rounded-lg text-red-500 hover:bg-red-50"
                                            title="Hapus pelanggan"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="customers.data.length === 0">
                                <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                    Belum ada data pelanggan terdaftar.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="customers.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in customers.links"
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

        <!-- Add Customer Modal -->
        <div v-if="showAddModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-lg text-slate-900">Tambah Pelanggan Baru</h2>
                    <button @click="showAddModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitCustomer" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pelanggan *</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Nama lengkap pelanggan"
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor HP</label>
                        <input
                            v-model="form.phone"
                            type="text"
                            placeholder="08xxxxxxxxxx"
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        />
                        <p v-if="form.errors.phone" class="text-xs text-red-600 mt-1">{{ form.errors.phone }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat</label>
                        <input
                            v-model="form.address"
                            type="text"
                            placeholder="Alamat pelanggan (opsional)"
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                        <textarea
                            v-model="form.notes"
                            rows="2"
                            placeholder="Catatan tambahan (opsional)"
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        ></textarea>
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
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Pelanggan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
