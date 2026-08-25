<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    eventId: {
        type: Number,
        required: true,
    },
    contestants: {
        type: Array,
        required: true,
    },
    initialLeaderboard: {
        type: Array,
        required: true,
    },
    judges: {
        type: Array,
        default: () => [],
    },
    criteriaGroups: {
        type: Array,
        default: () => [],
    },
    scores: {
        type: Object,
        default: () => ({}),
    },
});

const rows = ref(buildRows(props.initialLeaderboard));

watch(
    () => props.initialLeaderboard,
    (leaderboard) => {
        rows.value = buildRows(leaderboard);
    }
);

function buildRows(leaderboard) {
    const byId = new Map(leaderboard.map((row) => [row.contestant_id, row]));

    return props.contestants
        .map((contestant) => byId.get(contestant.id) ?? {
            contestant_id: contestant.id,
            contestant_name: contestant.name,
            contestant_number: contestant.number,
            breakdown: [],
            total: 0,
        })
        .sort((a, b) => b.total - a.total);
}

const justUpdatedId = ref(null);
let highlightTimer = null;

function applyUpdate(payload) {
    const index = rows.value.findIndex((row) => row.contestant_id === payload.contestant_id);
    const contestant = props.contestants.find((c) => c.id === payload.contestant_id);

    const updated = {
        contestant_id: payload.contestant_id,
        contestant_name: contestant?.name ?? rows.value[index]?.contestant_name,
        contestant_number: contestant?.number ?? rows.value[index]?.contestant_number,
        breakdown: payload.breakdown,
        total: payload.contestant_total,
    };

    const next = index === -1 ? [...rows.value, updated] : rows.value.map((row, i) => (i === index ? updated : row));
    rows.value = next.sort((a, b) => b.total - a.total);

    justUpdatedId.value = payload.contestant_id;
    clearTimeout(highlightTimer);
    highlightTimer = setTimeout(() => {
        justUpdatedId.value = null;
    }, 900);
}

// Static per-contestant breakdown — a snapshot of scores at page load, not
// wired to live updates (the leaderboard totals already cover that).
const breakdownContestantId = ref(null);
const breakdownContestant = computed(() =>
    props.contestants.find((c) => c.id === breakdownContestantId.value) ?? null
);

function scoreFor(contestantId, judgeId, criteriaItemId) {
    const value = props.scores?.[contestantId]?.[judgeId]?.[criteriaItemId];
    return value === undefined || value === null ? null : Number(value);
}

function judgeRoundTotal(contestantId, judgeId, round) {
    return round.criteria_items.reduce((sum, item) => {
        const value = scoreFor(contestantId, judgeId, item.id);
        return sum + (value ?? 0);
    }, 0);
}

let channel = null;

onMounted(() => {
    channel = window.Echo.join(`event.${props.eventId}`)
        .listen('.score.submitted', applyUpdate);
});

onBeforeUnmount(() => {
    window.Echo.leave(`event.${props.eventId}`);
    clearTimeout(highlightTimer);
});
</script>

<template>
    <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
        <div class="border-b border-gray-200 p-6 dark:border-gray-700">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                Live Leaderboard
            </h3>
        </div>

        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900/40 dark:text-gray-400">
                <tr>
                    <th class="px-6 py-3">Rank</th>
                    <th class="px-6 py-3">Contestant</th>
                    <th class="px-6 py-3">Total</th>
                    <th class="px-6 py-3"></th>
                </tr>
            </thead>
            <TransitionGroup
                tag="tbody"
                name="rank"
                class="divide-y divide-gray-200 dark:divide-gray-700"
            >
                <tr
                    v-for="(row, index) in rows"
                    :key="row.contestant_id"
                    class="leaderboard-row"
                    :class="{
                        'leaderboard-row--first': index === 0,
                        'leaderboard-row--flash': justUpdatedId === row.contestant_id,
                    }"
                >
                    <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">
                        <span v-if="index === 0">🏆</span>
                        #{{ index + 1 }}
                    </td>
                    <td class="px-6 py-4 text-gray-700 dark:text-gray-300">
                        {{ row.contestant_number }}. {{ row.contestant_name }}
                    </td>
                    <td class="px-6 py-4 font-mono text-gray-900 dark:text-gray-100">
                        {{ Number(row.total).toFixed(2) }}
                    </td>
                    <td class="px-6 py-4 text-right">
                        <button
                            type="button"
                            class="press-feedback text-xs font-medium text-indigo-600 hover:text-indigo-800 dark:text-indigo-400"
                            @click="breakdownContestantId = row.contestant_id"
                        >
                            View Scores
                        </button>
                    </td>
                </tr>
            </TransitionGroup>
        </table>
    </div>

    <Modal :show="!!breakdownContestant" max-width="2xl" @close="breakdownContestantId = null">
        <div class="p-6" v-if="breakdownContestant">
            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                #{{ breakdownContestant.number }} {{ breakdownContestant.name }} — Score Breakdown
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Each judge's raw score per criterion, as of this page load.
            </p>

            <div class="mt-4 max-h-[28rem] space-y-5 overflow-y-auto">
                <div v-for="round in criteriaGroups" :key="round.id">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                        {{ round.name }} &middot; {{ round.weight }}%
                    </p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="text-xs uppercase text-gray-400 dark:text-gray-500">
                                <tr>
                                    <th class="py-1.5 pr-3 font-medium">Criterion</th>
                                    <th
                                        v-for="judge in judges"
                                        :key="judge.id"
                                        class="py-1.5 px-3 text-right font-medium"
                                    >
                                        {{ judge.name }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                                <tr v-for="item in round.criteria_items" :key="item.id">
                                    <td class="py-1.5 pr-3 text-gray-700 dark:text-gray-300">
                                        {{ item.name }} <span class="text-gray-400">/ {{ item.max_points }}</span>
                                    </td>
                                    <td
                                        v-for="judge in judges"
                                        :key="judge.id"
                                        class="py-1.5 px-3 text-right font-mono text-gray-900 dark:text-gray-100"
                                    >
                                        {{ scoreFor(breakdownContestant.id, judge.id, item.id)?.toFixed(2) ?? '—' }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-gray-200 font-medium dark:border-gray-700">
                                    <td class="py-1.5 pr-3 text-gray-500 dark:text-gray-400">Round total</td>
                                    <td
                                        v-for="judge in judges"
                                        :key="judge.id"
                                        class="py-1.5 px-3 text-right font-mono text-gray-900 dark:text-gray-100"
                                    >
                                        {{ judgeRoundTotal(breakdownContestant.id, judge.id, round).toFixed(2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <SecondaryButton @click="breakdownContestantId = null">Close</SecondaryButton>
            </div>
        </div>
    </Modal>
</template>

<style scoped>
.rank-move {
    transition: transform 320ms cubic-bezier(0.77, 0, 0.175, 1);
}

.rank-enter-active,
.rank-leave-active {
    transition: opacity 200ms cubic-bezier(0.23, 1, 0.32, 1);
}
.rank-enter-from,
.rank-leave-to {
    opacity: 0;
}
.rank-leave-active {
    position: absolute;
}

.leaderboard-row {
    transition: background-color 250ms ease;
}

.leaderboard-row--first {
    background: rgb(255 251 235);
}
@media (prefers-color-scheme: dark) {
    .leaderboard-row--first {
        background: rgb(120 53 15 / 0.15);
    }
}

.leaderboard-row--flash {
    background-color: rgb(199 250 214) !important;
    transition: background-color 150ms cubic-bezier(0.23, 1, 0.32, 1);
}
@media (prefers-color-scheme: dark) {
    .leaderboard-row--flash {
        background-color: rgb(6 78 59 / 0.6) !important;
    }
}

@media (prefers-reduced-motion: reduce) {
    .rank-move,
    .rank-enter-active,
    .rank-leave-active,
    .leaderboard-row {
        transition-duration: 1ms !important;
    }
}
</style>
