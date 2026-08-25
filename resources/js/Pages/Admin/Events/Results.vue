<script setup>
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    event: {
        type: Object,
        required: true,
    },
    leaderboard: {
        type: Array,
        required: true,
    },
    allRoundsLocked: {
        type: Boolean,
        required: true,
    },
});

const winner = props.leaderboard[0] ?? null;
const runnersUp = props.leaderboard.slice(1);

function print() {
    window.print();
}

const ordinal = (n) => {
    const s = ['th', 'st', 'nd', 'rd'];
    const v = n % 100;
    return n + (s[(v - 20) % 10] || s[v] || s[0]);
};
</script>

<template>
    <Head :title="`${event.name} — Results`" />

    <div class="min-h-screen bg-gray-100 dark:bg-gray-900 print:bg-white">
        <div class="mx-auto max-w-3xl px-6 py-8">
            <div class="mb-6 flex items-center justify-between print:hidden">
                <Link :href="route('admin.events.show', event.id)" class="press-feedback text-sm text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">
                    &larr; Back to Dashboard
                </Link>
                <button
                    type="button"
                    class="press-feedback rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-gray-700 dark:bg-gray-200 dark:text-gray-800"
                    @click="print"
                >
                    Print Results
                </button>
            </div>

            <div
                v-if="!allRoundsLocked"
                class="mb-6 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 print:border print:border-amber-500"
            >
                ⚠️ Not all rounds are locked yet — these are interim standings, not final results.
            </div>

            <div class="rounded-2xl bg-white p-8 text-center shadow-sm dark:bg-gray-800 print:rounded-none print:p-0 print:shadow-none">
                <div class="flex items-center justify-center gap-6 border-b border-gray-100 pb-6 dark:border-gray-700 print:border-black">
                    <img src="/images/tesda-logo.png" alt="TESDA" class="h-16 w-16 shrink-0 object-contain" />
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Republic of the Philippines</p>
                        <p class="text-sm font-bold uppercase tracking-wide text-gray-800 dark:text-gray-100">
                            Technical Education and Skills Development Authority
                        </p>
                    </div>
                    <img src="/images/BAGONG-PILIPINAS-LOGO-1-1920d3da.png" alt="Bagong Pilipinas" class="h-16 w-16 shrink-0 object-contain" />
                </div>
                <img
                    src="/images/kayang-kaya_logo-removebg-preview.png"
                    alt="Sa TESDA, Kayang Kaya"
                    class="mx-auto mt-4 h-10 object-contain"
                />

                <p class="mt-6 text-sm font-medium uppercase tracking-widest text-gray-400">{{ event.type }}</p>
                <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-gray-100">{{ event.name }}</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ allRoundsLocked ? 'Final Results' : 'Interim Standings' }}
                </p>

                <div v-if="winner" class="mx-auto mt-8 max-w-sm rounded-2xl border-2 border-amber-400 bg-amber-50 p-6 dark:border-amber-500 dark:bg-amber-900/20">
                    <p class="text-4xl">🏆</p>
                    <p class="mt-2 text-xs font-semibold uppercase tracking-widest text-amber-600 dark:text-amber-400">Winner</p>
                    <p class="mt-1 text-xl font-bold text-gray-900 dark:text-gray-100">
                        #{{ winner.contestant_number }} {{ winner.contestant_name }}
                    </p>
                    <p class="mt-1 font-mono text-lg text-gray-700 dark:text-gray-300">{{ winner.total.toFixed(2) }} pts</p>
                </div>

                <table v-if="runnersUp.length > 0" class="mx-auto mt-8 w-full max-w-md text-left text-sm">
                    <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        <tr>
                            <th class="py-2">Rank</th>
                            <th class="py-2">Contestant</th>
                            <th class="py-2 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <tr v-for="(row, index) in runnersUp" :key="row.contestant_id">
                            <td class="py-2 font-semibold text-gray-900 dark:text-gray-100">{{ ordinal(index + 2) }}</td>
                            <td class="py-2 text-gray-700 dark:text-gray-300">
                                #{{ row.contestant_number }} {{ row.contestant_name }}
                            </td>
                            <td class="py-2 text-right font-mono text-gray-900 dark:text-gray-100">{{ row.total.toFixed(2) }}</td>
                        </tr>
                    </tbody>
                </table>

                <p v-if="leaderboard.length === 0" class="mt-8 text-gray-400">No contestants scored yet.</p>
            </div>
        </div>
    </div>
</template>

<style>
@media print {
    :root {
        color-scheme: light;
    }
    * {
        background: white !important;
        color: black !important;
        box-shadow: none !important;
    }
    .print\:hidden {
        display: none !important;
    }
}
</style>
