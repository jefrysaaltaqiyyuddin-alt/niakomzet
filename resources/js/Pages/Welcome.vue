<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Store,
    ShoppingCart,
    Package,
    BarChart3,
    ShieldCheck,
    ArrowRight,
    Clock,
    UserCheck,
    Bell,
    Sparkles,
    CheckCircle2,
    RotateCcw,
    Users,
} from 'lucide-vue-next';

const teamMembers = [
    { name: 'Faurel Ridho Permana', npm: '24312107', initials: 'FR' },
    { name: 'Jefry Altaqqiyuddin', npm: '24312109', initials: 'JA' },
    { name: 'Alfin Triwahyudi', npm: '24312135', initials: 'AT' },
    { name: 'M. Rizky Arya Seto', npm: '24312187', initials: 'MR' },
    { name: 'Ferdi Kurniawan', npm: '24312108', initials: 'FK' },
];

const page = usePage();
const user = computed(() => page.props.auth?.user);
const targetRoute = computed(() => {
    if (!user.value) return route('login');
    return user.value.role === 'admin' ? route('dashboard') : route('kasir.dashboard');
});
</script>

<template>
    <Head title="Smart Cashier UMKM — Toko Firman" />

    <div class="min-h-screen bg-slate-50 text-slate-900 selection:bg-emerald-200 selection:text-emerald-900">
        <!-- Decorative Top Gradient Background -->
        <div class="relative overflow-hidden bg-gradient-to-b from-emerald-50/90 via-white to-slate-50">
            <div class="pointer-events-none absolute -top-32 -right-32 w-96 h-96 rounded-full bg-emerald-300/25 blur-3xl"></div>
            <div class="pointer-events-none absolute top-40 -left-32 w-80 h-80 rounded-full bg-teal-300/20 blur-3xl"></div>

            <!-- Sticky Glass Navbar -->
            <header class="sticky top-0 z-30 backdrop-blur-md bg-white/80 border-b border-slate-200/70">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white shadow-md shadow-emerald-500/25">
                            <Store class="w-5 h-5" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-lg font-extrabold tracking-tight text-slate-900">NaikOmzet</span>
                                <span class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                    Toko Firman
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 hidden sm:block">Smart Cashier &amp; Manajemen Sembako Digital</p>
                        </div>
                    </div>

                    <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
                        <a href="#fitur" class="hover:text-emerald-700 transition">Fitur Utama</a>
                        <a href="#peran" class="hover:text-emerald-700 transition">Hak Akses</a>
                        <a href="#demo" class="hover:text-emerald-700 transition">Akun Demo</a>
                    </nav>

                    <Link
                        :href="targetRoute"
                        class="inline-flex items-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm transition shadow-md shadow-emerald-600/20"
                    >
                        <span>{{ user ? 'Buka Aplikasi' : 'Masuk ke Sistem' }}</span>
                        <ArrowRight class="w-4 h-4" />
                    </Link>
                </div>
            </header>

            <!-- Hero Section (Centered & Clean) -->
            <section class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-16 lg:pt-20 lg:pb-24 text-center">
                <div class="space-y-6">
                    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white border border-emerald-200 shadow-sm text-emerald-700 text-xs font-semibold">
                        <Sparkles class="w-3.5 h-3.5 text-emerald-500" />
                        <span>Toko Firman • Labuhan Ratu, Kedaton, Bandar Lampung</span>
                    </div>

                    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.12] text-slate-900">
                        Kelola Kasir, Shift &amp; Stok Sembako Lebih Rapi dengan
                        <span class="bg-gradient-to-r from-emerald-600 to-teal-600 bg-clip-text text-transparent">NaikOmzet</span>
                    </h1>

                    <p class="max-w-2xl mx-auto text-slate-600 text-base sm:text-lg leading-relaxed">
                        Sistem Smart Cashier modern untuk UMKM sembako. Catat transaksi Tunai, QRIS, dan Transfer dengan cepat, pantau shift serta pengeluaran kas, dan terima notifikasi stok menipis otomatis.
                    </p>

                    <div class="flex flex-wrap items-center justify-center gap-3.5 pt-2">
                        <Link
                            :href="targetRoute"
                            class="inline-flex items-center gap-2 px-7 py-3.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm shadow-lg shadow-emerald-600/25 transition hover:-translate-y-0.5"
                        >
                            <span>{{ user ? 'Lanjut ke Dashboard' : 'Masuk & Mulai Kasir' }}</span>
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                        <a
                            href="#fitur"
                            class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/40 text-slate-700 font-semibold text-sm transition"
                        >
                            <span>Lihat Fitur</span>
                        </a>
                    </div>

                    <!-- Highlight Strip -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 pt-8 max-w-3xl mx-auto">
                        <div class="bg-white/90 backdrop-blur-sm rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                            <div class="text-xl font-extrabold text-slate-900">150+</div>
                            <div class="text-xs text-slate-500 mt-0.5">Katalog Produk Sembako</div>
                        </div>
                        <div class="bg-white/90 backdrop-blur-sm rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                            <div class="text-xl font-extrabold text-emerald-600">3 Metode</div>
                            <div class="text-xs text-slate-500 mt-0.5">Tunai, QRIS, Transfer</div>
                        </div>
                        <div class="bg-white/90 backdrop-blur-sm rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                            <div class="text-xl font-extrabold text-slate-900">Shift &amp; Kas</div>
                            <div class="text-xs text-slate-500 mt-0.5">Hitung Selisih Otomatis</div>
                        </div>
                        <div class="bg-white/90 backdrop-blur-sm rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                            <div class="text-xl font-extrabold text-emerald-600">Real-Time</div>
                            <div class="text-xs text-slate-500 mt-0.5">Notifikasi Stok Menipis</div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Features Section -->
        <section id="fitur" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Fitur Lengkap UMKM</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">
                    Dirancang untuk Operasional Toko Sehari-hari
                </h2>
                <p class="text-sm text-slate-500 mt-2">
                    Semua aktivitas kasir langsung terhubung dengan laporan dan persetujuan Pemilik Toko.
                </p>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-emerald-300 transition">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
                        <ShoppingCart class="w-5 h-5" />
                    </div>
                    <h3 class="font-bold text-base text-slate-900">Kasir (POS) Cepat Tanpa Barcode</h3>
                    <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Cari produk berdasarkan nama atau kode SKU manual, edit jumlah langsung di keranjang, dukung diskon, catatan, Tunai, QRIS, dan Transfer Bank.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-emerald-300 transition">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-4">
                        <Bell class="w-5 h-5" />
                    </div>
                    <h3 class="font-bold text-base text-slate-900">Notifikasi &amp; Kontrol Stok Otomatis</h3>
                    <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Stok berkurang otomatis saat transaksi berhasil dan langsung memunculkan peringatan jika barang menipis atau habis.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-emerald-300 transition">
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mb-4">
                        <Clock class="w-5 h-5" />
                    </div>
                    <h3 class="font-bold text-base text-slate-900">Shift Kasir &amp; Pengeluaran Kas</h3>
                    <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Catat modal awal buka shift, pengeluaran operasional toko, dan hitung selisih uang fisik saat tutup shift secara akurat.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-emerald-300 transition">
                    <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center mb-4">
                        <UserCheck class="w-5 h-5" />
                    </div>
                    <h3 class="font-bold text-base text-slate-900">Pelanggan &amp; Riwayat Belanja</h3>
                    <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Simpan data pelanggan tetap untuk melihat riwayat transaksi dan total belanja, sambil tetap melayani Pelanggan Umum dengan cepat.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-emerald-300 transition">
                    <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-4">
                        <RotateCcw class="w-5 h-5" />
                    </div>
                    <h3 class="font-bold text-base text-slate-900">Pengajuan Refund Terkontrol</h3>
                    <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Kasir dapat mengajukan pembatalan transaksi, namun stok dan status refund hanya diproses setelah disetujui Pemilik Toko.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-emerald-300 transition">
                    <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center mb-4">
                        <BarChart3 class="w-5 h-5" />
                    </div>
                    <h3 class="font-bold text-base text-slate-900">Laporan Omzet &amp; Ekspor PDF/Excel</h3>
                    <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Pantau tren omzet harian hingga tahunan, estimasi laba kotor berbasis HPP, dan ekspor laporan langsung ke PDF maupun Excel.
                    </p>
                </div>
            </div>
        </section>

        <!-- Role & Demo Section -->
        <section id="peran" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
            <div class="grid lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-3xl border border-slate-200/90 p-7 shadow-sm space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center">
                            <ShieldCheck class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="font-bold text-lg text-slate-900">Pemilik Toko (Admin)</h3>
                            <p class="text-xs text-slate-500">Kontrol penuh produk, stok, supplier, laporan, &amp; persetujuan</p>
                        </div>
                    </div>
                    <ul class="space-y-2 text-sm text-slate-600">
                        <li class="flex items-center gap-2"><CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" /> Kelola 150+ produk, harga modal/jual, kategori, &amp; supplier</li>
                        <li class="flex items-center gap-2"><CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" /> Pantau shift kasir aktif, pengeluaran kas, &amp; setujui refund</li>
                        <li class="flex items-center gap-2"><CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" /> Analisis laba kotor &amp; ekspor laporan PDF/Excel</li>
                    </ul>
                </div>

                <div class="bg-white rounded-3xl border border-slate-200/90 p-7 shadow-sm space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center">
                            <Package class="w-5 h-5 text-emerald-400" />
                        </div>
                        <div>
                            <h3 class="font-bold text-lg text-slate-900">Petugas Kasir (Penjaga Toko)</h3>
                            <p class="text-xs text-slate-500">Fokus pelayanan cepat, shift harian, &amp; pantauan stok</p>
                        </div>
                    </div>
                    <ul class="space-y-2 text-sm text-slate-600">
                        <li class="flex items-center gap-2"><CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" /> Dashboard ringkas penjualan pribadi, kas laci, &amp; alert stok</li>
                        <li class="flex items-center gap-2"><CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" /> Buka/tutup shift kasir, catat pengeluaran kas, &amp; cetak ulang struk</li>
                        <li class="flex items-center gap-2"><CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" /> Terproteksi: tidak bisa mengubah harga atau menghapus data inti</li>
                    </ul>
                </div>
            </div>

            <!-- Demo Credentials Banner -->
            <div id="demo" class="mt-8 rounded-3xl bg-gradient-to-r from-slate-900 via-slate-800 to-emerald-950 text-white p-7 sm:p-8 shadow-xl flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">Siap Dicoba Langsung</span>
                    <h3 class="text-xl sm:text-2xl font-extrabold">Akun Demo Pengujian NaikOmzet</h3>
                    <p class="text-sm text-slate-300">
                        Gunakan akun berikut di halaman login (atau pakai tombol <strong>1-Click Demo Login</strong>).
                    </p>
                </div>

                <div class="grid sm:grid-cols-2 gap-3.5 shrink-0">
                    <div class="p-4 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-sm text-xs space-y-1">
                        <div class="font-bold text-sm text-white">Pemilik Toko (Admin)</div>
                        <div class="text-slate-300">Email: <code class="text-emerald-300 font-semibold">admin@naikomzet.com</code></div>
                        <div class="text-slate-300">Password: <code class="text-emerald-300 font-semibold">password</code></div>
                    </div>
                    <div class="p-4 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-sm text-xs space-y-1">
                        <div class="font-bold text-sm text-white">Petugas Kasir (POS)</div>
                        <div class="text-slate-300">Email: <code class="text-emerald-300 font-semibold">kasir@naikomzet.com</code></div>
                        <div class="text-slate-300">Password: <code class="text-emerald-300 font-semibold">password</code></div>
                    </div>
                </div>
            </div>
            <!-- Tim Perancang & Pengembang -->
            <div class="mt-14">
                <div class="text-center max-w-xl mx-auto mb-7">
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-emerald-600">
                        <Users class="w-3.5 h-3.5" />
                        <span>Tim Perancang &amp; Pengembang</span>
                    </span>
                    <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1">Kelas IF 23 Dx</h3>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        Dirancang dan dikembangkan untuk digitalisasi operasional UMKM Toko Firman.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                    <div
                        v-for="member in teamMembers"
                        :key="member.npm"
                        class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:shadow-md hover:border-emerald-300 transition flex items-center lg:flex-col lg:text-center gap-3"
                    >
                        <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white font-extrabold text-sm flex items-center justify-center shrink-0 shadow-sm">
                            {{ member.initials }}
                        </div>
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-slate-900 leading-snug">{{ member.name }}</div>
                            <div class="text-xs font-mono text-emerald-700 mt-0.5">NPM {{ member.npm }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <footer class="border-t border-slate-200 bg-white py-6 px-4 text-center text-xs text-slate-500">
            <p class="font-semibold text-slate-700">NaikOmzet — Smart Cashier &amp; Manajemen UMKM Toko Firman</p>
            <p class="mt-1">Proyek Akhir Kelas IF 23 Dx • Labuhan Ratu, Kedaton, Bandar Lampung</p>
        </footer>
    </div>
</template>
