<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Calculator, Copy, Check, Delete, X, History } from 'lucide-vue-next';

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close']);

const expression = ref('');
const display = ref('0');
const history = ref([]);
const copied = ref(false);

const formattedDisplay = computed(() => {
    const raw = display.value;
    if (raw === 'Error' || raw === '') return raw || '0';
    if (raw.includes('.')) {
        const [intPart, decPart] = raw.split('.');
        const intNum = Number(intPart);
        if (Number.isNaN(intNum)) return raw;
        return `${intNum.toLocaleString('id-ID')}.${decPart}`;
    }
    const num = Number(raw);
    return Number.isNaN(num) ? raw : num.toLocaleString('id-ID');
});

const appendChar = (char) => {
    if (display.value === 'Error') {
        display.value = '0';
        expression.value = '';
    }

    const operators = ['+', '-', '*', '/'];
    if (operators.includes(char)) {
        if (expression.value === '' && display.value === '0') {
            if (char === '-') {
                expression.value = '-';
                display.value = '-';
            }
            return;
        }
        const last = expression.value.slice(-1);
        if (operators.includes(last)) {
            expression.value = expression.value.slice(0, -1) + char;
        } else {
            expression.value = (expression.value || display.value) + char;
        }
        display.value = '';
        return;
    }

    if (char === '.') {
        if (display.value.includes('.')) return;
        display.value = display.value === '' || display.value === '0' ? '0.' : display.value + '.';
        expression.value = expression.value === '' ? display.value : expression.value + (expression.value.endsWith('.') ? '' : '.');
        return;
    }

    if (display.value === '0') {
        display.value = char;
    } else {
        display.value += char;
    }
    expression.value += char;
};

const applyPercent = () => {
    const num = Number(display.value || 0);
    if (Number.isNaN(num)) return;
    const res = num / 100;
    display.value = String(res);
    expression.value = String(res);
};

const clearAll = () => {
    expression.value = '';
    display.value = '0';
};

const backspace = () => {
    if (display.value === 'Error') {
        clearAll();
        return;
    }
    if (expression.value.length > 0) {
        expression.value = expression.value.slice(0, -1);
    }
    if (display.value.length > 1) {
        display.value = display.value.slice(0, -1);
    } else {
        display.value = '0';
    }
};

const evaluate = () => {
    if (!expression.value) return;
    const sanitized = expression.value.replace(/[^0-9+\-*/.()]/g, '');
    if (!sanitized) return;

    try {
        // Evaluasi ekspresi aritmatika dasar secara aman
        const result = Function(`"use strict"; return (${sanitized})`)();
        if (typeof result !== 'number' || !Number.isFinite(result)) {
            display.value = 'Error';
            expression.value = '';
            return;
        }
        const rounded = Math.round(result * 100000) / 100000;
        history.value = [
            { expr: expression.value.replace(/\*/g, '×').replace(/\//g, '÷'), result: rounded },
            ...history.value.slice(0, 4),
        ];
        display.value = String(rounded);
        expression.value = String(rounded);
    } catch {
        display.value = 'Error';
        expression.value = '';
    }
};

const copyResult = async () => {
    if (display.value === 'Error') return;
    try {
        await navigator.clipboard.writeText(display.value);
        copied.value = true;
        setTimeout(() => (copied.value = false), 1500);
    } catch {
        // Abaikan jika clipboard diblokir
    }
};

const onKeyDown = (e) => {
    if (!props.open) return;
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;

    if (/^[0-9]$/.test(e.key)) {
        e.preventDefault();
        appendChar(e.key);
    } else if (['+', '-', '*', '/'].includes(e.key)) {
        e.preventDefault();
        appendChar(e.key);
    } else if (e.key === '.' || e.key === ',') {
        e.preventDefault();
        appendChar('.');
    } else if (e.key === 'Enter' || e.key === '=') {
        e.preventDefault();
        evaluate();
    } else if (e.key === 'Backspace') {
        e.preventDefault();
        backspace();
    } else if (e.key === 'Escape') {
        e.preventDefault();
        emit('close');
    } else if (e.key.toLowerCase() === 'c') {
        clearAll();
    }
};

onMounted(() => window.addEventListener('keydown', onKeyDown));
onUnmounted(() => window.removeEventListener('keydown', onKeyDown));
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 translate-y-4 scale-95"
        enter-to-class="opacity-100 translate-y-0 scale-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100 translate-y-0 scale-100"
        leave-to-class="opacity-0 translate-y-4 scale-95"
    >
        <div
            v-if="open"
            class="no-print fixed bottom-20 right-4 sm:right-6 z-50 w-80 bg-white rounded-3xl shadow-2xl border border-slate-200/90 overflow-hidden"
        >
            <!-- Header -->
            <div class="bg-gradient-to-r from-slate-900 to-emerald-900 px-4 py-3 text-white flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <Calculator class="w-4 h-4 text-emerald-400" />
                    <span class="font-bold text-sm">Kalkulator Cepat</span>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="p-1 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 transition"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Display -->
            <div class="bg-slate-50 px-4 py-3 border-b border-slate-200 text-right">
                <div class="text-xs text-slate-400 font-mono h-4 truncate">
                    {{ expression.replace(/\*/g, '×').replace(/\//g, '÷') || '0' }}
                </div>
                <div class="flex items-center justify-between gap-2 mt-1">
                    <button
                        type="button"
                        @click="copyResult"
                        title="Salin angka"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 transition"
                    >
                        <Check v-if="copied" class="w-4 h-4 text-emerald-600" />
                        <Copy v-else class="w-4 h-4" />
                    </button>
                    <div class="text-2xl font-extrabold text-slate-900 tracking-tight truncate">
                        {{ formattedDisplay }}
                    </div>
                </div>
            </div>

            <!-- History -->
            <div v-if="history.length > 0" class="px-4 py-2 bg-white border-b border-slate-100 max-h-20 overflow-y-auto space-y-1">
                <div class="flex items-center gap-1 text-[10px] font-semibold uppercase text-slate-400">
                    <History class="w-3 h-3" />
                    <span>Riwayat Hitung</span>
                </div>
                <button
                    v-for="(h, idx) in history"
                    :key="idx"
                    type="button"
                    @click="display = String(h.result); expression = String(h.result)"
                    class="w-full flex justify-between text-[11px] text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60 px-1.5 py-0.5 rounded transition"
                >
                    <span class="truncate">{{ h.expr }}</span>
                    <span class="font-bold">= {{ Number(h.result).toLocaleString('id-ID') }}</span>
                </button>
            </div>

            <!-- Keypad -->
            <div class="p-3 grid grid-cols-4 gap-2 bg-white text-sm font-bold">
                <button type="button" @click="clearAll" class="py-2.5 rounded-xl bg-red-50 text-red-600 hover:bg-red-100 active:scale-95 transition">C</button>
                <button type="button" @click="backspace" class="py-2.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 active:scale-95 transition flex items-center justify-center">
                    <Delete class="w-4 h-4" />
                </button>
                <button type="button" @click="applyPercent" class="py-2.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 active:scale-95 transition">%</button>
                <button type="button" @click="appendChar('/')" class="py-2.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 active:scale-95 transition">÷</button>

                <button v-for="n in ['7', '8', '9']" :key="n" type="button" @click="appendChar(n)" class="py-2.5 rounded-xl bg-slate-50 text-slate-800 hover:bg-slate-100 active:scale-95 transition">{{ n }}</button>
                <button type="button" @click="appendChar('*')" class="py-2.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 active:scale-95 transition">×</button>

                <button v-for="n in ['4', '5', '6']" :key="n" type="button" @click="appendChar(n)" class="py-2.5 rounded-xl bg-slate-50 text-slate-800 hover:bg-slate-100 active:scale-95 transition">{{ n }}</button>
                <button type="button" @click="appendChar('-')" class="py-2.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 active:scale-95 transition">−</button>

                <button v-for="n in ['1', '2', '3']" :key="n" type="button" @click="appendChar(n)" class="py-2.5 rounded-xl bg-slate-50 text-slate-800 hover:bg-slate-100 active:scale-95 transition">{{ n }}</button>
                <button type="button" @click="appendChar('+')" class="py-2.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 active:scale-95 transition">+</button>

                <button type="button" @click="appendChar('0')" class="col-span-2 py-2.5 rounded-xl bg-slate-50 text-slate-800 hover:bg-slate-100 active:scale-95 transition">0</button>
                <button type="button" @click="appendChar('.')" class="py-2.5 rounded-xl bg-slate-50 text-slate-800 hover:bg-slate-100 active:scale-95 transition">.</button>
                <button type="button" @click="evaluate" class="py-2.5 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-md shadow-emerald-600/20 active:scale-95 transition">=</button>
            </div>
        </div>
    </Transition>
</template>
