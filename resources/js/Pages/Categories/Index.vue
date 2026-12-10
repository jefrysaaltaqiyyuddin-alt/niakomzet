<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Plus, Search, Pencil, Trash2, X, Tags } from 'lucide-vue-next';

const props = defineProps({
    categories: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const showModal = ref(false);
const editingCategory = ref(null);
const deleteTarget = ref(null);

const form = useForm({
    name: '',
    description: '',
});

const applySearch = () => {
    router.get(route('categories.index'), { search: search.value || undefined }, { preserveState: true, replace: true });
};

const openCreate = () => {
    editingCategory.value = null;
    form.reset();
    showModal.value = true;
};

const openEdit = (cat) => {
    editingCategory.value = cat;
    form.name = cat.name;
    form.description = cat.description || '';
    showModal.value = true;
};

const submitForm = () => {
    if (editingCategory.value) {
        form.put(route('categories.update', editingCategory.value.id), {
            onSuccess: () => (showModal.value = false),
        });
    } else {
        form.post(route('categories.store'), {
            onSuccess: () => (showModal.value = false),
        });
    }
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(route('categories.destroy', deleteTarget.value.id), {
        onFinish: () => (deleteTarget.value = null),
    });
};
</script>

<template>
    <Head title="Kategori Produk" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Kategori Produk</h1>
                    <p class="text-sm text-slate-500">Kelompokkan produk sembako agar mudah dicari di kasir dan laporan</p>
                </div>
                <button
                    @click="openCreate"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition"
                >
                    <Plus class="w-4 h-4" />
                    <span>Tambah Kategori</span>
                </button>
            </div>

            <form @submit.prevent="applySearch" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex gap-2">
                <div class="relative flex-1">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama kategori..."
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
                                <th class="px-5 py-3.5">Nama Kategori</th>
                                <th class="px-5 py-3.5">Slug</th>
                                <th class="px-5 py-3.5">Deskripsi</th>
                                <th class="px-5 py-3.5 text-center">Jumlah Produk</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="cat in categories.data" :key="cat.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-bold text-slate-900 flex items-center gap-2">
                                    <Tags class="w-4 h-4 text-emerald-600" />
                                    <span>{{ cat.name }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-500 font-mono">{{ cat.slug }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ cat.description || '-' }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                                        {{ cat.products_count }} produk
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <button @click="openEdit(cat)" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" title="Edit">
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button @click="deleteTarget = cat" class="p-2 rounded-lg text-red-600 hover:bg-red-50" title="Hapus">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="categories.data.length === 0">
                                <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada kategori.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="categories.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in categories.links"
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
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-slate-900">{{ editingCategory ? 'Ubah Kategori' : 'Tambah Kategori' }}</h2>
                    <button @click="showModal = false" class="text-slate-400 hover:text-slate-600"><X class="w-5 h-5" /></button>
                </div>
                <form @submit.prevent="submitForm" class="space-y-4 text-sm">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nama Kategori</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Deskripsi (Opsional)</label>
                        <textarea v-model="form.description" rows="2" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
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
                <h3 class="text-lg font-bold text-slate-900">Hapus Kategori?</h3>
                <p class="text-sm text-slate-600">Yakin ingin menghapus kategori <strong>{{ deleteTarget.name }}</strong>?</p>
                <div class="flex justify-end gap-2">
                    <button @click="deleteTarget = null" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium">Batal</button>
                    <button @click="confirmDelete" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold">Hapus</button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
