<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Plus, Search, Pencil, Trash2, Eye, X, Truck } from 'lucide-vue-next';

const props = defineProps({
    suppliers: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const showModal = ref(false);
const editingSupplier = ref(null);
const deleteTarget = ref(null);

const form = useForm({
    name: '',
    phone: '',
    address: '',
    email: '',
    notes: '',
});

const applySearch = () => {
    router.get(route('suppliers.index'), { search: search.value || undefined }, { preserveState: true, replace: true });
};

const openCreate = () => {
    editingSupplier.value = null;
    form.reset();
    showModal.value = true;
};

const openEdit = (sup) => {
    editingSupplier.value = sup;
    form.name = sup.name;
    form.phone = sup.phone;
    form.address = sup.address;
    form.email = sup.email || '';
    form.notes = sup.notes || '';
    showModal.value = true;
};

const submitForm = () => {
    if (editingSupplier.value) {
        form.put(route('suppliers.update', editingSupplier.value.id), {
            onSuccess: () => (showModal.value = false),
        });
    } else {
        form.post(route('suppliers.store'), {
            onSuccess: () => (showModal.value = false),
        });
    }
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(route('suppliers.destroy', deleteTarget.value.id), {
        onFinish: () => (deleteTarget.value = null),
    });
};
</script>

<template>
    <Head title="Supplier" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Manajemen Supplier</h1>
                    <p class="text-sm text-slate-500">Daftar pemasok barang sembako Toko Firman</p>
                </div>
                <button
                    @click="openCreate"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition"
                >
                    <Plus class="w-4 h-4" />
                    <span>Tambah Supplier</span>
                </button>
            </div>

            <form @submit.prevent="applySearch" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex gap-2">
                <div class="relative flex-1">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama, nomor telepon, atau email supplier..."
                        class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm bg-slate-50/70"
                    />
                </div>
                <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">Cari</button>
            </form>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Supplier</th>
                                <th class="px-5 py-3.5">Telepon</th>
                                <th class="px-5 py-3.5">Alamat</th>
                                <th class="px-5 py-3.5 text-center">Pembelian</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="sup in suppliers.data" :key="sup.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900 flex items-center gap-2">
                                        <Truck class="w-4 h-4 text-emerald-600 shrink-0" />
                                        <span>{{ sup.name }}</span>
                                    </div>
                                    <div v-if="sup.email" class="text-xs text-slate-400">{{ sup.email }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-700">{{ sup.phone }}</td>
                                <td class="px-5 py-3.5 text-slate-600 max-w-xs truncate">{{ sup.address }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                                        {{ sup.purchases_count }} PO
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <Link :href="route('suppliers.show', sup.id)" class="p-2 rounded-lg text-indigo-600 hover:bg-indigo-50" title="Detail">
                                            <Eye class="w-4 h-4" />
                                        </Link>
                                        <button @click="openEdit(sup)" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" title="Edit">
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button @click="deleteTarget = sup" class="p-2 rounded-lg text-red-600 hover:bg-red-50" title="Hapus">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="suppliers.data.length === 0">
                                <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada data supplier.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="suppliers.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in suppliers.links"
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
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-slate-900">{{ editingSupplier ? 'Ubah Supplier' : 'Tambah Supplier' }}</h2>
                    <button @click="showModal = false" class="text-slate-400 hover:text-slate-600"><X class="w-5 h-5" /></button>
                </div>
                <form @submit.prevent="submitForm" class="space-y-4 text-sm">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nama Supplier</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Nomor Telepon</label>
                            <input v-model="form.phone" type="text" required class="w-full rounded-xl border-slate-300 text-sm" />
                            <p v-if="form.errors.phone" class="text-xs text-red-600 mt-1">{{ form.errors.phone }}</p>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Email (Opsional)</label>
                            <input v-model="form.email" type="email" class="w-full rounded-xl border-slate-300 text-sm" />
                            <p v-if="form.errors.email" class="text-xs text-red-600 mt-1">{{ form.errors.email }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Alamat</label>
                        <textarea v-model="form.address" rows="2" required class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Catatan (Opsional)</label>
                        <textarea v-model="form.notes" rows="2" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-slate-200 font-medium">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Confirm Modal -->
        <div v-if="deleteTarget" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4">
                <h3 class="text-lg font-bold text-slate-900">Hapus Supplier?</h3>
                <p class="text-sm text-slate-600">Yakin ingin menghapus supplier <strong>{{ deleteTarget.name }}</strong>?</p>
                <div class="flex justify-end gap-2">
                    <button @click="deleteTarget = null" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium">Batal</button>
                    <button @click="confirmDelete" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold">Hapus</button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
