<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Store,
    LogIn,
    Mail,
    Lock,
    Eye,
    EyeOff,
    ArrowLeft,
    CheckCircle2,
    ShieldCheck,
    ShoppingCart,
} from 'lucide-vue-next';

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const demoLogin = (email) => {
    form.email = email;
    form.password = 'password';
    submit();
};
</script>

<template>
    <Head title="Masuk" />

    <div class="min-h-screen bg-gradient-to-br from-emerald-50 via-slate-50 to-teal-50 flex items-center justify-center p-4 sm:p-6">
        <div class="w-full max-w-4xl bg-white rounded-3xl shadow-2xl shadow-slate-900/10 border border-slate-200/80 overflow-hidden grid lg:grid-cols-12">
            <!-- Left Branding Showcase -->
            <div class="lg:col-span-5 bg-gradient-to-br from-slate-900 via-slate-800 to-emerald-950 text-white p-8 flex flex-col justify-between relative overflow-hidden">
                <div class="pointer-events-none absolute -bottom-16 -right-16 w-56 h-56 rounded-full bg-emerald-500/20 blur-2xl"></div>

                <div class="space-y-6 relative">
                    <Link
                        href="/"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-300 hover:text-white transition"
                    >
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>Kembali ke Beranda</span>
                    </Link>

                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 flex items-center justify-center text-slate-950 shadow-lg">
                            <Store class="w-6 h-6" />
                        </div>
                        <div>
                            <div class="text-xl font-extrabold tracking-tight">NaikOmzet</div>
                            <div class="text-xs text-emerald-300">Toko Firman • Bandar Lampung</div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <h2 class="text-xl font-bold leading-snug">
                            Kelola Penjualan &amp; Shift Harian Tanpa Ribet
                        </h2>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            Satu platform terintegrasi antara Pemilik Toko dan Petugas Kasir untuk transaksi cepat, stok akurat, dan rekap kas otomatis.
                        </p>
                    </div>

                    <ul class="space-y-2.5 text-xs text-slate-200 pt-2">
                        <li class="flex items-center gap-2">
                            <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" />
                            <span>150+ katalog sembako siap transaksi</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" />
                            <span>Pembayaran Tunai, QRIS, &amp; Transfer Bank</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" />
                            <span>Notifikasi stok menipis &amp; pengawasan shift kasir</span>
                        </li>
                    </ul>
                </div>

                <div class="pt-8 text-[11px] text-slate-400 relative">
                    Sistem Informasi UMKM • IF 23 Dx
                </div>
            </div>

            <!-- Right Login Form -->
            <div class="lg:col-span-7 p-7 sm:p-10 flex flex-col justify-center">
                <div class="mb-7">
                    <h1 class="text-2xl font-extrabold text-slate-900">Masuk ke Akun Anda</h1>
                    <p class="text-sm text-slate-500 mt-1">Silakan masukkan email dan kata sandi untuk mulai bekerja.</p>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email</label>
                        <div class="relative">
                            <Mail class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                required
                                autofocus
                                placeholder="nama@naikomzet.com"
                                class="w-full pl-10 pr-4 py-2.5 rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm bg-slate-50/50"
                            />
                        </div>
                        <p v-if="form.errors.email" class="mt-1.5 text-xs text-red-600 font-medium">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                placeholder="••••••••"
                                class="w-full pl-10 pr-10 py-2.5 rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm bg-slate-50/50"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                                :title="showPassword ? 'Sembunyikan sandi' : 'Lihat sandi'"
                            >
                                <EyeOff v-if="showPassword" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-1.5 text-xs text-red-600 font-medium">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            />
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm shadow-lg shadow-emerald-600/20 transition disabled:opacity-50"
                    >
                        <LogIn class="w-4 h-4" />
                        <span>{{ form.processing ? 'Memproses...' : 'Masuk ke Sistem' }}</span>
                    </button>
                </form>

                <div class="mt-7 pt-6 border-t border-slate-100">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 text-center mb-3">
                        1-Click Demo Login
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="demoLogin('admin@naikomzet.com')"
                            class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100 text-left transition group"
                        >
                            <div class="flex items-center gap-2 text-emerald-800 font-bold text-xs">
                                <ShieldCheck class="w-4 h-4 text-emerald-600" />
                                <span>Pemilik Toko (Admin)</span>
                            </div>
                            <div class="text-[11px] text-emerald-700/80 mt-0.5 truncate">admin@naikomzet.com</div>
                        </button>
                        <button
                            type="button"
                            @click="demoLogin('kasir@naikomzet.com')"
                            class="p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-left transition group"
                        >
                            <div class="flex items-center gap-2 text-slate-800 font-bold text-xs">
                                <ShoppingCart class="w-4 h-4 text-slate-600" />
                                <span>Petugas Kasir (POS)</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5 truncate">kasir@naikomzet.com</div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
