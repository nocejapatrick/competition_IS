<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    events: {
        type: Array,
        required: true,
    },
});

const statusClasses = {
    draft: 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
    active: 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-200',
    completed: 'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-200',
};
</script>

<template>
    <Head title="Events" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2
                    class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200"
                >
                    Events
                </h2>
                <Link :href="route('admin.events.create')">
                    <PrimaryButton>New Event</PrimaryButton>
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div
                    class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg"
                >
                    <div v-if="events.length === 0" class="p-6 text-gray-500 dark:text-gray-400">
                        No events yet. Create one to get started.
                    </div>

                    <ul v-else class="divide-y divide-gray-200 dark:divide-gray-700">
                        <li v-for="(event, index) in events" :key="event.id" class="event-row" :style="{ animationDelay: `${Math.min(index, 8) * 40}ms` }">
                            <Link
                                :href="route('admin.events.show', event.id)"
                                class="flex items-center justify-between p-6 transition-colors duration-150 hover:bg-gray-50 dark:hover:bg-gray-700/50"
                            >
                                <div>
                                    <div class="flex items-center gap-3">
                                        <span class="font-medium text-gray-900 dark:text-gray-100">
                                            {{ event.name }}
                                        </span>
                                        <span
                                            class="rounded-full px-2 py-0.5 text-xs font-medium capitalize transition-colors duration-200"
                                            :class="statusClasses[event.status]"
                                        >
                                            {{ event.status }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        {{ event.type }} &middot;
                                        {{ event.contestants_count }} contestants &middot;
                                        {{ event.judges_count }} judges &middot;
                                        {{ event.criteria_groups_count }} rounds
                                    </p>
                                </div>
                            </Link>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.event-row {
    animation: event-row-in 260ms cubic-bezier(0.23, 1, 0.32, 1) both;
}

@keyframes event-row-in {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .event-row {
        animation: none;
    }
}
</style>
