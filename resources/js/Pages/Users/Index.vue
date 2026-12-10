<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Plus, Search, Pencil, KeyRound, Power, Trash2, X, Users } from 'lucide-vue-next';

const props = defineProps({
    users: Object,
    filters: Object,
});

const page = usePage();
const currentUserId = page.props.auth?.user?.id;

const search = ref(props.filters?.search || '');
const role = ref(props.filters?.role || '');

const applyFilters = () => {
    router.get(
        route('users.index'),
        { search: search.value || undefined, role: role.value || undefined },
        { preserveState: true, replace: true }
    );
};

watch(role, applyFilters);

const showModal = ref(false);
const editingUser = ref(null);
const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'kasir',
});

const openCreate = () => {
    editingUser.value = null;
    form.reset();
    form.role = 'kasir';
    showModal.value = true;
};

const openEdit = (u) => {
    editingUser.value = u;
    form.name = u.name;
    form.email = u.email;
    form.password = '';
    form.role = u.role;
    showModal.value = true;
};

const submitForm = () => {
    if (editingUser.value) {
        form.put(route('users.update', editingUser.value.id), {
            onSuccess: () => (showModal.value = false),
        });
    } else {
        form.post(route('users.store'), {
            onSuccess: () => (showModal.value = false),
        });
    }
};

const resetTarget = ref(null);
const resetForm = useForm({
    password: '',
    password_confirmation: '',
});

const openReset = (u) => {
    resetTarget.value = u;
    resetForm.reset();
};

const submitReset = () => {
    resetForm.post(route('users.reset-password', resetTarget.value.id), {
        onSuccess: () => (resetTarget.value = null),
    });
};

const toggleActive = (u) => {
    router.post(route('users.toggle-active', u.id));
};

const deleteTarget = ref(null);
const confirmDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(route('users.destroy', deleteTarget.value.id), {
        onFinish: () => (deleteTarget.value = null),
    });
};
</script>

<template>
    <Head title="Manajemen Pengguna" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Manajemen Pengguna &amp; Kasir</h1>
                    <p class="text-sm text-slate-500">Kelola akun Pemilik Toko (Admin) dan Petugas Kasir</p>
                </div>
                <button
                    @click="openCreate"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition"
                >
                    <Plus class="w-4 h-4" />
                    <span>Tambah Akun</span>
                </button>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-col md:flex-row gap-3">
                <form @submit.prevent="applyFilters" class="flex-1 flex gap-2">
                    <div class="relative flex-1">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama atau email..."
                            class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm bg-slate-50/70"
                        />
                    </div>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">Cari</button>
                </form>

                <select v-model="role" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Role</option>
                    <option value="admin">Admin</option>
                    <option value="kasir">Kasir</option>
                </select>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Nama</th>
                                <th class="px-5 py-3.5">Email</th>
                                <th class="px-5 py-3.5 text-center">Role</th>
                                <th class="px-5 py-3.5 text-center">Status</th>
                                <th class="px-5 py-3.5 text-center">Transaksi</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="u in users.data" :key="u.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-bold text-slate-900 flex items-center gap-2">
                                    <Users class="w-4 h-4 text-emerald-600 shrink-0" />
                                    <span>{{ u.name }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ u.email }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase"
                                        :class="u.role === 'admin' ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700'"
                                    >
                                        {{ u.role }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-xs font-bold"
                                        :class="u.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-100 text-red-700'"
                                    >
                                        {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center text-slate-600">{{ u.transactions_count }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <button @click="openEdit(u)" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" title="Edit">
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button @click="openReset(u)" class="p-2 rounded-lg text-amber-600 hover:bg-amber-50" title="Reset Password">
                                            <KeyRound class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="u.id !== currentUserId"
                                            @click="toggleActive(u)"
                                            class="p-2 rounded-lg text-indigo-600 hover:bg-indigo-50"
                                            :title="u.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                                        >
                                            <Power class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="u.id !== currentUserId"
                                            @click="deleteTarget = u"
                                            class="p-2 rounded-lg text-red-600 hover:bg-red-50"
                                            title="Hapus"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="users.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in users.links"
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
                    <h2 class="text-lg font-bold text-slate-900">{{ editingUser ? 'Ubah Akun' : 'Tambah Akun Baru' }}</h2>
                    <button @click="showModal = false" class="text-slate-400 hover:text-slate-600"><X class="w-5 h-5" /></button>
                </div>
                <form @submit.prevent="submitForm" class="space-y-4 text-sm">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nama Lengkap</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Email</label>
                        <input v-model="form.email" type="email" required class="w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="form.errors.email" class="text-xs text-red-600 mt-1">{{ form.errors.email }}</p>
                    </div>
                    <div v-if="!editingUser">
                        <label class="block font-medium text-slate-700 mb-1">Kata Sandi (min. 8 karakter)</label>
                        <input v-model="form.password" type="password" required minlength="8" class="w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="form.errors.password" class="text-xs text-red-600 mt-1">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Role</label>
                        <select v-model="form.role" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="kasir">Petugas Kasir</option>
                            <option value="admin">Pemilik Toko (Admin)</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-slate-200 font-medium">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reset Password Modal -->
        <div v-if="resetTarget" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl">
                <h2 class="text-lg font-bold text-slate-900 mb-1">Reset Kata Sandi</h2>
                <p class="text-xs text-slate-500 mb-4">Akun: {{ resetTarget.name }}</p>
                <form @submit.prevent="submitReset" class="space-y-3 text-sm">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Kata Sandi Baru</label>
                        <input v-model="resetForm.password" type="password" required minlength="8" class="w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="resetForm.errors.password" class="text-xs text-red-600 mt-1">{{ resetForm.errors.password }}</p>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                        <input v-model="resetForm.password_confirmation" type="password" required minlength="8" class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="resetTarget = null" class="px-4 py-2 rounded-xl border border-slate-200 font-medium">Batal</button>
                        <button type="submit" :disabled="resetForm.processing" class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold">Reset</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Confirm Modal -->
        <div v-if="deleteTarget" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4">
                <h3 class="text-lg font-bold text-slate-900">Hapus Akun?</h3>
                <p class="text-sm text-slate-600">Yakin ingin menghapus akun <strong>{{ deleteTarget.name }}</strong>?</p>
                <div class="flex justify-end gap-2">
                    <button @click="deleteTarget = null" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium">Batal</button>
                    <button @click="confirmDelete" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold">Hapus</button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
