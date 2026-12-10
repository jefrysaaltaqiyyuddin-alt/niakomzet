<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Search, Activity } from 'lucide-vue-next';

const props = defineProps({
    logs: Object,
    users: Array,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const action = ref(props.filters?.action || '');
const userId = ref(props.filters?.user_id || '');

const applyFilters = () => {
    router.get(
        route('activity-logs.index'),
        {
            search: search.value || undefined,
            action: action.value || undefined,
            user_id: userId.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

watch([action, userId], applyFilters);

const formatDate = (iso) =>
    new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <Head title="Activity Log" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Activity Log</h1>
                <p class="text-sm text-slate-500">Catatan aktivitas pengguna pada sistem NaikOmzet</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-col md:flex-row gap-3">
                <form @submit.prevent="applyFilters" class="flex-1 flex gap-2">
                    <div class="relative flex-1">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari deskripsi aktivitas..."
                            class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm bg-slate-50/70"
                        />
                    </div>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">Cari</button>
                </form>

                <select v-model="action" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Aktivitas</option>
                    <option value="auth">Login / Logout</option>
                    <option value="transaction">Transaksi</option>
                    <option value="product">Produk</option>
                    <option value="stock">Stok</option>
                    <option value="category">Kategori</option>
                    <option value="supplier">Supplier</option>
                    <option value="user">Pengguna</option>
                </select>

                <select v-model="userId" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Pengguna</option>
                    <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }} ({{ u.role }})</option>
                </select>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Waktu</th>
                                <th class="px-5 py-3.5">Pengguna</th>
                                <th class="px-5 py-3.5">Aktivitas</th>
                                <th class="px-5 py-3.5">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">{{ formatDate(log.created_at) }}</td>
                                <td class="px-5 py-3 font-semibold text-slate-800">{{ log.user?.name || 'Sistem' }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-mono font-semibold bg-slate-100 text-slate-700">
                                        <Activity class="w-3 h-3 text-emerald-600" />
                                        {{ log.action }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-slate-700">{{ log.description }}</td>
                            </tr>
                            <tr v-if="logs.data.length === 0">
                                <td colspan="4" class="px-5 py-10 text-center text-slate-400">Belum ada catatan aktivitas.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="logs.links?.length > 3" class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1 justify-end">
                    <Link
                        v-for="link in logs.links"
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
    </AuthenticatedLayout>
</template>
