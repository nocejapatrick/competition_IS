<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Leaderboard from '@/Components/Admin/Leaderboard.vue';
import CriteriaManager from '@/Components/Admin/CriteriaManager.vue';
import ContestantManager from '@/Components/Admin/ContestantManager.vue';
import JudgeManager from '@/Components/Admin/JudgeManager.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    event: {
        type: Object,
        required: true,
    },
    leaderboard: {
        type: Array,
        required: true,
    },
    judgeLockCounts: {
        type: Object,
        default: () => ({}),
    },
    contestantCount: {
        type: Number,
        default: 0,
    },
    hasAnyLockedContestant: {
        type: Boolean,
        default: false,
    },
    allRoundsLocked: {
        type: Boolean,
        default: false,
    },
    scores: {
        type: Object,
        default: () => ({}),
    },
});

function setStatus(status) {
    router.patch(route('admin.events.update', props.event.id), { status }, { preserveScroll: true });
}

function judgeLoginUrl() {
    return route('judge.login.form', props.event.id);
}
</script>

<template>
    <Head :title="event.name" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                        {{ event.name }}
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ event.type }}</p>
                </div>

                <div class="flex items-center gap-2">
                    <a
                        :href="judgeLoginUrl()"
                        target="_blank"
                        class="press-feedback text-sm text-indigo-600 underline hover:text-indigo-800 dark:text-indigo-400"
                    >
                        Judge login link
                    </a>

                    <select
                        :value="event.status"
                        @change="setStatus($event.target.value)"
                        class="rounded-md border-gray-300 text-sm capitalize transition-colors duration-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                    >
                        <option value="draft">Draft</option>
                        <option value="active">Active</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
            </div>
        </template>

        <div class="py-12">
            <Transition name="banner-pop">
                <div v-if="allRoundsLocked" class="mx-auto mb-6 max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-amber-50 px-6 py-4 dark:bg-amber-900/30">
                        <p class="text-sm font-medium text-amber-800 dark:text-amber-300">
                            🏆 Every round is locked — final results are ready.
                        </p>
                        <Link
                            :href="route('admin.events.results', event.id)"
                            class="press-feedback rounded-md bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700"
                        >
                            View &amp; Print Results
                        </Link>
                    </div>
                </div>
            </Transition>

            <div class="mx-auto grid max-w-7xl grid-cols-1 gap-6 sm:px-6 lg:grid-cols-3 lg:px-8">
                <div class="space-y-6 lg:col-span-2">
                    <Leaderboard
                        :event-id="event.id"
                        :contestants="event.contestants"
                        :initial-leaderboard="leaderboard"
                        :judges="event.judges"
                        :criteria-groups="event.criteria_groups"
                        :scores="scores"
                    />
                    <CriteriaManager
                        :event-id="event.id"
                        :criteria-groups="event.criteria_groups"
                        :has-any-locked-contestant="hasAnyLockedContestant"
                    />
                </div>

                <div class="space-y-6">
                    <ContestantManager :event-id="event.id" :contestants="event.contestants" />
                    <JudgeManager
                        :event-id="event.id"
                        :judges="event.judges"
                        :judge-lock-counts="judgeLockCounts"
                        :contestant-count="contestantCount"
                    />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
