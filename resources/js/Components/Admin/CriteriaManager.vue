<script setup>
import { onBeforeUnmount, onMounted } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';

const props = defineProps({
    eventId: {
        type: Number,
        required: true,
    },
    criteriaGroups: {
        type: Array,
        required: true,
    },
    hasAnyLockedContestant: {
        type: Boolean,
        default: false,
    },
});

const groupForm = useForm({
    name: '',
    weight: '',
    calculation_method: 'total_sum',
});

const itemForms = {};

function itemForm(groupId) {
    if (!itemForms[groupId]) {
        itemForms[groupId] = useForm({ name: '', description: '', max_points: '' });
    }
    return itemForms[groupId];
}

function submitGroup() {
    groupForm.post(route('admin.events.criteria-groups.store', props.eventId), {
        preserveScroll: true,
        onSuccess: () => groupForm.reset(),
    });
}

function submitItem(groupId) {
    const form = itemForm(groupId);
    form.post(route('admin.events.criteria-groups.criteria-items.store', [props.eventId, groupId]), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function destroyGroup(groupId) {
    if (!confirm('Delete this round and all its criteria?')) return;
    router.delete(route('admin.events.criteria-groups.destroy', [props.eventId, groupId]), { preserveScroll: true });
}

function destroyItem(groupId, itemId) {
    router.delete(
        route('admin.events.criteria-groups.criteria-items.destroy', [props.eventId, groupId, itemId]),
        { preserveScroll: true }
    );
}

function move(groupId, direction) {
    router.patch(
        route('admin.events.criteria-groups.move', [props.eventId, groupId]),
        { direction },
        { preserveScroll: true }
    );
}

const weightTotal = () =>
    props.criteriaGroups.reduce((sum, g) => sum + Number(g.weight), 0).toFixed(2);

onMounted(() => {
    window.Echo.join(`event.${props.eventId}`)
        .listen('.judge.lock.changed', () => router.reload({ preserveScroll: true }));
});

onBeforeUnmount(() => {
    window.Echo.leave(`event.${props.eventId}`);
});
</script>

<template>
    <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
        <div class="flex items-center justify-between border-b border-gray-200 p-6 dark:border-gray-700">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                Rounds &amp; Criteria
            </h3>
            <span
                class="text-sm transition-colors duration-200"
                :class="Number(weightTotal()) === 100 ? 'text-green-600 dark:text-green-400' : 'text-amber-600 dark:text-amber-400'"
            >
                Total weight: {{ weightTotal() }}%
            </span>
        </div>

        <p v-if="hasAnyLockedContestant" class="border-b border-gray-200 bg-amber-50 px-6 py-2 text-xs text-amber-600 dark:border-gray-700 dark:bg-amber-900/20 dark:text-amber-400">
            🔒 Judging has started — rounds and criteria are locked. Unlock a judge below to reopen editing.
        </p>

        <div class="divide-y divide-gray-200 p-6 dark:divide-gray-700">
            <div
                v-for="(group, index) in criteriaGroups"
                :key="group.id"
                class="rounded-md py-4 px-3 -mx-3 transition-colors duration-300 first:pt-0"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-2">
                        <div class="flex flex-col leading-none">
                            <button
                                type="button"
                                class="press-feedback text-gray-400 hover:text-gray-700 disabled:opacity-30 dark:hover:text-gray-200"
                                :disabled="index === 0"
                                @click="move(group.id, 'up')"
                            >
                                ▲
                            </button>
                            <button
                                type="button"
                                class="press-feedback text-gray-400 hover:text-gray-700 disabled:opacity-30 dark:hover:text-gray-200"
                                :disabled="index === criteriaGroups.length - 1"
                                @click="move(group.id, 'down')"
                            >
                                ▼
                            </button>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900 dark:text-gray-100">
                                {{ index + 1 }}. {{ group.name }}
                                <span class="ml-2 text-sm text-gray-500 dark:text-gray-400">
                                    {{ group.weight }}% &middot; {{ group.calculation_method.replace('_', ' ') }}
                                </span>
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <DangerButton v-if="!hasAnyLockedContestant" @click="destroyGroup(group.id)">Remove</DangerButton>
                    </div>
                </div>

                <ul class="mt-3 space-y-1 pl-4 text-sm text-gray-600 dark:text-gray-400">
                    <li v-for="item in group.criteria_items" :key="item.id" class="flex items-center justify-between">
                        <span>{{ item.name }} &middot; max {{ item.max_points }} pts</span>
                        <button
                            v-if="!hasAnyLockedContestant"
                            type="button"
                            class="press-feedback text-red-500 hover:text-red-700"
                            @click="destroyItem(group.id, item.id)"
                        >
                            &times;
                        </button>
                    </li>
                </ul>

                <form
                    v-if="!hasAnyLockedContestant"
                    @submit.prevent="submitItem(group.id)"
                    class="mt-3 flex flex-wrap items-end gap-2 pl-4"
                >
                    <div>
                        <InputLabel :for="`item-name-${group.id}`" value="Criterion" class="text-xs" />
                        <TextInput
                            :id="`item-name-${group.id}`"
                            v-model="itemForm(group.id).name"
                            type="text"
                            class="block w-40 text-sm"
                            required
                        />
                    </div>
                    <div>
                        <InputLabel :for="`item-max-${group.id}`" value="Max Points" class="text-xs" />
                        <TextInput
                            :id="`item-max-${group.id}`"
                            v-model="itemForm(group.id).max_points"
                            type="number"
                            min="1"
                            class="block w-24 text-sm"
                            required
                        />
                    </div>
                    <PrimaryButton :disabled="itemForm(group.id).processing">
                        Add Criterion
                    </PrimaryButton>
                </form>
            </div>

            <form @submit.prevent="submitGroup" class="flex flex-wrap items-end gap-2 pt-4">
                <div>
                    <InputLabel for="group-name" value="Round Name" class="text-xs" />
                    <TextInput
                        id="group-name"
                        v-model="groupForm.name"
                        type="text"
                        class="block w-40 text-sm"
                        placeholder="Evening Gown"
                        required
                    />
                </div>
                <div>
                    <InputLabel for="group-weight" value="Weight %" class="text-xs" />
                    <TextInput
                        id="group-weight"
                        v-model="groupForm.weight"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        class="block w-24 text-sm"
                        required
                    />
                </div>
                <div>
                    <InputLabel for="group-method" value="Method" class="text-xs" />
                    <select
                        id="group-method"
                        v-model="groupForm.calculation_method"
                        class="block rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                    >
                        <option value="total_sum">Total sum</option>
                        <option value="olympic_average">Olympic average</option>
                    </select>
                </div>
                <PrimaryButton :disabled="groupForm.processing">Add Round</PrimaryButton>
            </form>
        </div>
    </div>
</template>
