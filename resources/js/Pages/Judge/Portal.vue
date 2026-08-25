<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import CalculatorKeypad from '@/Components/Judge/CalculatorKeypad.vue';
import PhotoLightbox from '@/Components/PhotoLightbox.vue';

const props = defineProps({
    event: {
        type: Object,
        required: true,
    },
    judge: {
        type: Object,
        required: true,
    },
    rounds: {
        type: Array,
        default: () => [],
    },
    lockedContestantIds: {
        type: Array,
        default: () => [],
    },
    existingScores: {
        type: [Object, Array],
        default: () => ({}),
    },
});

const contestants = props.event.contestants;
const activeContestantId = ref(contestants[0]?.id ?? null);
const activeContestant = computed(() => contestants.find((c) => c.id === activeContestantId.value));

// Every criterion across every round, flattened into one ordered scorecard —
// a judge now scores a contestant's whole performance in one pass instead of
// waiting for the admin to activate each round in turn.
const allCriteriaItems = props.rounds.flatMap((round) =>
    round.criteria_items.map((item) => ({ ...item, roundId: round.id, roundName: round.name }))
);

// Locking is per contestant now, not per round — a talent-show judge locks
// each contestant's ballot right after they perform.
const lockedContestantIds = ref(new Set(props.lockedContestantIds));
const showReviewModal = ref(false);
const reviewContestantId = ref(null);
const reviewContestant = computed(() => contestants.find((c) => c.id === reviewContestantId.value));
const locking = ref(false);
const lightboxContestant = ref(null);

function isContestantLocked(contestantId) {
    return lockedContestantIds.value.has(contestantId);
}

const activeContestantLocked = computed(() =>
    activeContestant.value ? isContestantLocked(activeContestant.value.id) : false
);

// Confirmed, persisted scores (source of truth for chips + review modal).
const savedScores = reactive({});
const saveStatus = reactive({});

function keyFor(contestantId, criteriaItemId) {
    return `${contestantId}:${criteriaItemId}`;
}

function savedValue(contestantId, criteriaItemId) {
    const key = keyFor(contestantId, criteriaItemId);
    if (savedScores[key] === undefined) {
        savedScores[key] = props.existingScores?.[contestantId]?.[criteriaItemId] ?? null;
    }
    return savedScores[key];
}

function isScored(contestantId, criteriaItemId) {
    return savedValue(contestantId, criteriaItemId) !== null;
}

function formattedSavedValue(contestantId, criteriaItemId) {
    const value = savedValue(contestantId, criteriaItemId);
    return value === null ? '—' : Number(value).toFixed(2);
}

function contestantProgress(contestantId) {
    const scored = allCriteriaItems.filter((item) => isScored(contestantId, item.id)).length;
    return { scored, total: allCriteriaItems.length };
}

function contestantPoints(contestantId) {
    const earned = allCriteriaItems.reduce((sum, item) => {
        const value = savedValue(contestantId, item.id);
        return sum + (value === null ? 0 : Number(value));
    }, 0);
    const possible = allCriteriaItems.reduce((sum, item) => sum + item.max_points, 0);
    return { earned, possible };
}

function focalPosition(contestant) {
    if (contestant.avatar_focal_x == null || contestant.avatar_focal_y == null) {
        return 'center';
    }
    return `${contestant.avatar_focal_x}% ${contestant.avatar_focal_y}%`;
}

function primeAllRounds() {
    contestants.forEach((contestant) => {
        allCriteriaItems.forEach((item) => {
            savedValue(contestant.id, item.id);
        });
    });
}

primeAllRounds();

function firstUnscoredCriterionId(contestantId) {
    const unscored = allCriteriaItems.find((item) => !isScored(contestantId, item.id));
    return (unscored ?? allCriteriaItems[0])?.id ?? null;
}

const activeCriterionId = ref(firstUnscoredCriterionId(activeContestantId.value));
const activeCriterion = computed(() =>
    allCriteriaItems.find((item) => item.id === activeCriterionId.value)
);

// The in-progress typed value for whichever criterion is currently active.
const draft = ref('');
const justConfirmed = ref(false);
let confirmPulseTimer = null;

function loadDraftFromSaved() {
    if (!activeContestant.value || !activeCriterion.value) {
        draft.value = '';
        return;
    }
    const value = savedValue(activeContestant.value.id, activeCriterion.value.id);
    draft.value = value === null ? '' : String(value);
}

watch(activeContestantId, () => {
    activeCriterionId.value = firstUnscoredCriterionId(activeContestantId.value);
    loadDraftFromSaved();
});

watch(activeCriterionId, () => {
    loadDraftFromSaved();
});

loadDraftFromSaved();

const canConfirm = computed(() => {
    if (draft.value === '' || !activeCriterion.value) return false;
    const numeric = Number(draft.value);
    return !Number.isNaN(numeric) && numeric >= 0 && numeric <= activeCriterion.value.max_points;
});

function pressDigit(digit) {
    if (activeContestantLocked.value || !activeCriterion.value) return;

    if (digit === '.') {
        if (draft.value.includes('.')) return;
        draft.value = draft.value === '' ? '0.' : draft.value + '.';
        return;
    }

    const candidate = draft.value === '0' ? digit : draft.value + digit;
    const numeric = Number(candidate);

    if (Number.isNaN(numeric) || numeric > activeCriterion.value.max_points) return;

    draft.value = candidate;
}

function pressBackspace() {
    if (activeContestantLocked.value) return;
    draft.value = draft.value.slice(0, -1);
}

function pressClear() {
    if (activeContestantLocked.value) return;
    draft.value = '';
}

function selectCriterion(criterionId) {
    activeCriterionId.value = criterionId;
}

function advanceToNextCriterion() {
    const currentIndex = allCriteriaItems.findIndex((item) => item.id === activeCriterionId.value);

    const next = allCriteriaItems.slice(currentIndex + 1).find((item) => !isScored(activeContestantId.value, item.id));
    if (next) {
        activeCriterionId.value = next.id;
        return;
    }

    const earlier = allCriteriaItems.slice(0, currentIndex).find((item) => !isScored(activeContestantId.value, item.id));
    if (earlier) {
        activeCriterionId.value = earlier.id;
    }
}

function confirmScore() {
    if (!canConfirm.value || !activeContestant.value || !activeCriterion.value || activeContestantLocked.value) return;

    const contestantId = activeContestant.value.id;
    const criterionId = activeCriterion.value.id;
    const key = keyFor(contestantId, criterionId);
    const numeric = Number(draft.value);

    saveStatus[key] = 'saving';

    window.axios
        .post(route('judge.scores.submit', props.event.id), {
            contestant_id: contestantId,
            criteria_item_id: criterionId,
            score_given: numeric,
        })
        .then(() => {
            savedScores[key] = numeric;
            saveStatus[key] = 'saved';
            justConfirmed.value = true;
            clearTimeout(confirmPulseTimer);
            confirmPulseTimer = setTimeout(() => {
                justConfirmed.value = false;
            }, 220);
            advanceToNextCriterion();
        })
        .catch(() => {
            saveStatus[key] = 'error';
        });
}

function resetScore() {
    if (!activeContestant.value || !activeCriterion.value || activeContestantLocked.value) return;
    if (!confirm(`Clear your score for ${activeCriterion.value.name}?`)) return;

    const contestantId = activeContestant.value.id;
    const criterionId = activeCriterion.value.id;
    const key = keyFor(contestantId, criterionId);

    saveStatus[key] = 'saving';

    window.axios
        .delete(route('judge.scores.destroy', [props.event.id, contestantId, criterionId]))
        .then(() => {
            savedScores[key] = null;
            saveStatus[key] = 'idle';
            draft.value = '';
        })
        .catch(() => {
            saveStatus[key] = 'error';
        });
}

const canLockActiveContestant = computed(() => {
    if (!activeContestant.value || activeContestantLocked.value) return false;
    const progress = contestantProgress(activeContestant.value.id);
    return progress.total > 0 && progress.scored === progress.total;
});

function openReview() {
    if (!canLockActiveContestant.value) return;
    reviewContestantId.value = activeContestantId.value;
    showReviewModal.value = true;
}

function advanceToNextUnlockedContestant() {
    const currentIndex = contestants.findIndex((c) => c.id === activeContestantId.value);
    const next = contestants.slice(currentIndex + 1).find((c) => !isContestantLocked(c.id));
    if (next) {
        activeContestantId.value = next.id;
    }
}

function confirmLock() {
    if (!reviewContestant.value) return;
    locking.value = true;

    const contestantId = reviewContestant.value.id;

    window.axios
        .post(route('judge.contestants.lock', [props.event.id, contestantId]))
        .then(() => {
            lockedContestantIds.value.add(contestantId);
            showReviewModal.value = false;
            advanceToNextUnlockedContestant();
        })
        .finally(() => {
            locking.value = false;
        });
}

let channel = null;

onMounted(() => {
    channel = window.Echo.join(`event.${props.event.id}`)
        .listen('.judge.lock.changed', (payload) => {
            if (payload.judge_id !== props.judge.id) return;

            if (payload.contestant_id === null) {
                // Admin bulk-unlock: every contestant's lock for this judge was cleared.
                lockedContestantIds.value.clear();
                return;
            }

            if (payload.locked) {
                lockedContestantIds.value.add(payload.contestant_id);
            } else {
                lockedContestantIds.value.delete(payload.contestant_id);
            }
        });
});

onBeforeUnmount(() => {
    window.Echo.leave(`event.${props.event.id}`);
    clearTimeout(confirmPulseTimer);
});
</script>

<template>
    <Head title="Judge Portal" />

    <div class="flex h-dvh flex-col overflow-hidden bg-gray-100 dark:bg-gray-900">
        <header class="shrink-0 bg-white shadow-sm dark:bg-gray-800">
            <div class="mx-auto flex max-w-2xl items-center justify-between px-4 py-3">
                <div>
                    <h1 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ event.name }}</h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Judge: {{ judge.name }}</p>
                </div>
                <span
                    v-if="allCriteriaItems.length > 0"
                    class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700 transition-colors duration-150 dark:bg-green-900 dark:text-green-300"
                >
                    {{ lockedContestantIds.size }}/{{ contestants.length }} locked
                </span>
            </div>
        </header>

        <main class="min-h-0 flex-1 overflow-y-auto">
            <div v-if="allCriteriaItems.length === 0" class="m-4 rounded-2xl bg-white p-10 text-center shadow-sm dark:bg-gray-800">
                <p class="text-lg text-gray-500 dark:text-gray-400">
                    Waiting for the admin to add criteria…
                </p>
            </div>

            <template v-else>
                <div class="mx-auto flex h-full max-w-2xl flex-col gap-2.5 px-4 py-2.5">
                    <div
                        v-if="activeContestantLocked"
                        class="shrink-0 rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-700 dark:bg-amber-900/40 dark:text-amber-300"
                    >
                        🔒 #{{ activeContestant?.number }} {{ activeContestant?.name }}'s scores are locked. Ask the
                        admin to unlock this contestant if you need to make changes.
                    </div>

                    <!-- Contestant switcher -->
                    <div class="-mx-4 flex shrink-0 snap-x snap-mandatory gap-2 overflow-x-auto px-4 pb-1">
                        <button
                            v-for="contestant in contestants"
                            :key="contestant.id"
                            type="button"
                            class="judge-pill judge-pill--contestant snap-center"
                            :class="[
                                contestant.id === activeContestantId ? 'judge-pill--active' : 'judge-pill--inactive',
                                contestant.id !== activeContestantId && isContestantLocked(contestant.id)
                                    ? 'judge-pill--locked'
                                    : '',
                                contestant.id !== activeContestantId && !isContestantLocked(contestant.id) && contestantProgress(contestant.id).scored === contestantProgress(contestant.id).total
                                    ? 'judge-pill--done'
                                    : '',
                            ]"
                            @click="activeContestantId = contestant.id"
                        >
                            <img
                                v-if="contestant.avatar_url"
                                :src="contestant.avatar_url"
                                :alt="contestant.name"
                                :style="{ objectPosition: focalPosition(contestant) }"
                                class="judge-pill__avatar"
                                @click.stop="lightboxContestant = contestant"
                            />
                            <svg
                                v-if="isContestantLocked(contestant.id)"
                                viewBox="0 0 24 24"
                                fill="none"
                                class="judge-pill__check"
                            >
                                <path d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <svg
                                v-else-if="contestantProgress(contestant.id).scored === contestantProgress(contestant.id).total"
                                viewBox="0 0 24 24"
                                fill="none"
                                class="judge-pill__check"
                            >
                                <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            #{{ contestant.number }} {{ contestant.name }}
                            <span class="judge-pill__progress">
                                {{ contestantProgress(contestant.id).scored }}/{{ contestantProgress(contestant.id).total }}
                            </span>
                        </button>
                    </div>

                    <template v-if="activeContestant">
                        <!-- Round progress -->
                        <div class="shrink-0 judge-progress">
                            <div class="judge-progress__bar">
                                <div
                                    class="judge-progress__fill"
                                    :style="{
                                        width: `${(contestantProgress(activeContestant.id).scored / Math.max(contestantProgress(activeContestant.id).total, 1)) * 100}%`,
                                    }"
                                />
                            </div>
                            <p class="judge-progress__label">
                                {{ contestantProgress(activeContestant.id).scored }} of {{ contestantProgress(activeContestant.id).total }}
                                criteria scored
                                <span class="judge-progress__points">
                                    · {{ contestantPoints(activeContestant.id).earned.toFixed(1) }} / {{ contestantPoints(activeContestant.id).possible }} pts so far
                                </span>
                            </p>
                        </div>

                        <!-- Criterion chips, grouped by round -->
                        <div :key="`contestant-${activeContestant.id}`" class="flex shrink-0 flex-col gap-2">
                            <div v-for="round in rounds" :key="round.id">
                                <p v-if="rounds.length > 1" class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                                    {{ round.name }}
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        v-for="(item, index) in round.criteria_items"
                                        :key="item.id"
                                        type="button"
                                        class="judge-pill judge-pill--criterion judge-chip-enter"
                                        :style="{ animationDelay: `${index * 45}ms` }"
                                        :class="[
                                            item.id === activeCriterionId
                                                ? 'judge-pill--active'
                                                : isScored(activeContestant.id, item.id)
                                                    ? 'judge-pill--scored'
                                                    : 'judge-pill--inactive',
                                        ]"
                                        @click="selectCriterion(item.id)"
                                    >
                                        <svg
                                            v-if="isScored(activeContestant.id, item.id)"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            class="judge-pill__check"
                                        >
                                            <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        {{ item.name }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Calculator: fills all remaining space, never shrinks below a usable size -->
                        <div class="min-h-[300px] flex-1 overflow-hidden rounded-2xl bg-white p-3 shadow-sm dark:bg-gray-800">
                            <CalculatorKeypad
                                v-if="activeCriterion"
                                class="h-full"
                                :criterion-name="activeCriterion.name"
                                :criterion-description="activeCriterion.description"
                                :max-points="activeCriterion.max_points"
                                :is-scored="isScored(activeContestant.id, activeCriterion.id)"
                                :display-value="draft"
                                :can-confirm="canConfirm"
                                :disabled="activeContestantLocked"
                                :save-status="saveStatus[keyFor(activeContestant.id, activeCriterion.id)] ?? 'idle'"
                                :just-confirmed="justConfirmed"
                                @digit="pressDigit"
                                @backspace="pressBackspace"
                                @clear="pressClear"
                                @confirm="confirmScore"
                                @reset="resetScore"
                            />
                        </div>

                        <div v-if="!activeContestantLocked" class="shrink-0">
                            <div class="flex justify-end">
                                <PrimaryButton class="!min-h-11 !px-5 !text-sm" :disabled="!canLockActiveContestant" @click="openReview">
                                    Review &amp; Lock #{{ activeContestant.number }} {{ activeContestant.name }}
                                </PrimaryButton>
                            </div>
                            <p v-if="!canLockActiveContestant" class="mt-1.5 text-right text-xs text-gray-400">
                                Score every criterion for this contestant to unlock this button.
                            </p>
                        </div>
                    </template>
                </div>
            </template>
        </main>

        <Modal :show="showReviewModal" @close="showReviewModal = false" max-width="lg">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                    Confirm your scores for #{{ reviewContestant?.number }} {{ reviewContestant?.name }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Once locked, you won't be able to change this contestant's scores unless the admin unlocks them.
                </p>

                <div v-if="reviewContestant" class="mt-4 max-h-80 space-y-3 overflow-y-auto">
                    <div v-for="round in rounds" :key="round.id">
                        <p v-if="rounds.length > 1" class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                            {{ round.name }}
                        </p>
                        <ul class="space-y-0.5 text-sm text-gray-600 dark:text-gray-400">
                            <li v-for="item in round.criteria_items" :key="item.id" class="flex justify-between">
                                <span>{{ item.name }}</span>
                                <span>{{ formattedSavedValue(reviewContestant.id, item.id) }} / {{ item.max_points }}</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="showReviewModal = false">Keep Editing</SecondaryButton>
                    <PrimaryButton :disabled="locking" @click="confirmLock">Confirm &amp; Lock</PrimaryButton>
                </div>
            </div>
        </Modal>

        <PhotoLightbox
            :show="!!lightboxContestant"
            :src="lightboxContestant?.avatar_url"
            :alt="lightboxContestant ? `#${lightboxContestant.number} — ${lightboxContestant.name}` : ''"
            @close="lightboxContestant = null"
        />
    </div>
</template>

<style scoped>
.judge-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    white-space: nowrap;
    border-radius: 9999px;
    padding: 0.75rem 1.25rem;
    font-size: 0.9375rem;
    font-weight: 600;
    transition: transform 130ms cubic-bezier(0.23, 1, 0.32, 1), background-color 130ms ease, color 130ms ease;
    touch-action: manipulation;
}

.judge-pill:active {
    transform: scale(0.96);
}

.judge-pill--active {
    background: rgb(79 70 229);
    color: white;
}

.judge-pill--inactive {
    background: white;
    color: rgb(55 65 81);
}
@media (prefers-color-scheme: dark) {
    .judge-pill--inactive {
        background: rgb(31 41 55);
        color: rgb(209 213 219);
    }
}

.judge-pill--scored {
    background: rgb(209 250 229);
    color: rgb(4 120 87);
}
@media (prefers-color-scheme: dark) {
    .judge-pill--scored {
        background: rgb(6 78 59 / 0.5);
        color: rgb(110 231 183);
    }
}

.judge-pill--done {
    background: rgb(209 250 229);
    color: rgb(4 120 87);
}
@media (prefers-color-scheme: dark) {
    .judge-pill--done {
        background: rgb(6 78 59 / 0.5);
        color: rgb(110 231 183);
    }
}

.judge-pill--locked {
    background: rgb(254 243 199);
    color: rgb(146 64 14);
}
@media (prefers-color-scheme: dark) {
    .judge-pill--locked {
        background: rgb(120 53 15 / 0.4);
        color: rgb(252 211 77);
    }
}

.judge-pill__check {
    width: 1rem;
    height: 1rem;
    flex-shrink: 0;
}

.judge-pill__avatar {
    width: 1.5rem;
    height: 1.5rem;
    flex-shrink: 0;
    border-radius: 9999px;
    margin-left: -0.375rem;
    object-fit: cover;
    border: 1.5px solid rgb(255 255 255 / 0.7);
    touch-action: manipulation;
    transition: transform 120ms cubic-bezier(0.23, 1, 0.32, 1);
}
.judge-pill__avatar:active {
    transform: scale(0.9);
}

.judge-pill__progress {
    font-size: 0.75rem;
    font-weight: 500;
    opacity: 0.7;
}

.judge-progress {
    padding: 0 0.25rem;
}

.judge-progress__bar {
    height: 0.375rem;
    border-radius: 9999px;
    background: rgb(229 231 235);
    overflow: hidden;
}
@media (prefers-color-scheme: dark) {
    .judge-progress__bar {
        background: rgb(55 65 81);
    }
}

.judge-progress__fill {
    height: 100%;
    border-radius: 9999px;
    background: rgb(16 185 129);
    transition: width 250ms cubic-bezier(0.23, 1, 0.32, 1);
}

.judge-progress__label {
    margin-top: 0.5rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: rgb(107 114 128);
}
@media (prefers-color-scheme: dark) {
    .judge-progress__label {
        color: rgb(156 163 175);
    }
}

.judge-progress__points {
    font-variant-numeric: tabular-nums;
}

.judge-chip-enter {
    animation: chip-enter 260ms cubic-bezier(0.23, 1, 0.32, 1) both;
}

@keyframes chip-enter {
    from {
        opacity: 0;
        transform: translateY(6px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@media (prefers-reduced-motion: reduce) {
    .judge-pill,
    .judge-chip-enter {
        animation: none !important;
        transition-duration: 1ms !important;
    }
    .judge-pill:active {
        transform: none;
    }
}
</style>
