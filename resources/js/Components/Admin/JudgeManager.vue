<script setup>
import { useForm, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    eventId: {
        type: Number,
        required: true,
    },
    judges: {
        type: Array,
        required: true,
    },
    judgeLockCounts: {
        type: [Object, Array],
        default: () => ({}),
    },
    contestantCount: {
        type: Number,
        default: 0,
    },
});

function lockedCount(judgeId) {
    return Number(props.judgeLockCounts?.[judgeId] ?? 0);
}

function hasAnyLock(judgeId) {
    return lockedCount(judgeId) > 0;
}

function unlock(judgeId) {
    router.delete(
        route('admin.events.judges.locks.unlock', [props.eventId, judgeId]),
        { preserveScroll: true }
    );
}

const form = useForm({
    name: '',
});

const page = usePage();
const generatedPasskey = computed(() => page.props.flash?.generated_passkey);

function submit() {
    form.post(route('admin.events.judges.store', props.eventId), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function destroy(judgeId) {
    router.delete(route('admin.events.judges.destroy', [props.eventId, judgeId]), {
        preserveScroll: true,
    });
}

function toggleStatus(judge) {
    router.patch(
        route('admin.events.judges.update', [props.eventId, judge.id]),
        { status: judge.status === 'active' ? 'inactive' : 'active' },
        { preserveScroll: true }
    );
}
</script>

<template>
    <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
        <div class="border-b border-gray-200 p-6 dark:border-gray-700">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Judges</h3>
        </div>

        <div class="p-6">
            <Transition name="banner-pop">
                <div
                    v-if="generatedPasskey"
                    class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700 dark:bg-green-900/40 dark:text-green-300"
                >
                    New judge pin code: <span class="font-mono font-semibold">{{ generatedPasskey }}</span>
                    &mdash; share this with the judge now, it won't be shown again.
                </div>
            </Transition>

            <ul class="mb-4 divide-y divide-gray-200 dark:divide-gray-700">
                <li
                    v-for="judge in judges"
                    :key="judge.id"
                    class="flex items-center justify-between py-2 text-sm text-gray-700 dark:text-gray-300"
                >
                    <span>
                        {{ judge.name }}
                        <span
                            class="ml-2 rounded-full px-2 py-0.5 text-xs capitalize transition-colors duration-200"
                            :class="judge.status === 'active'
                                ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300'
                                : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                        >
                            {{ judge.status }}
                        </span>
                        <Transition name="badge-pop">
                            <span
                                v-if="hasAnyLock(judge.id)"
                                class="ml-2 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-700 dark:bg-amber-900 dark:text-amber-300"
                            >
                                🔒 {{ lockedCount(judge.id) }}/{{ contestantCount }} locked
                            </span>
                        </Transition>
                    </span>
                    <span class="flex items-center gap-3">
                        <button
                            v-if="hasAnyLock(judge.id)"
                            type="button"
                            class="press-feedback text-amber-600 hover:text-amber-800"
                            @click="unlock(judge.id)"
                        >
                            Unlock
                        </button>
                        <button type="button" class="press-feedback text-indigo-500 hover:text-indigo-700" @click="toggleStatus(judge)">
                            {{ judge.status === 'active' ? 'Deactivate' : 'Activate' }}
                        </button>
                        <button type="button" class="press-feedback text-red-500 hover:text-red-700" @click="destroy(judge.id)">
                            Remove
                        </button>
                    </span>
                </li>
                <li v-if="judges.length === 0" class="py-2 text-sm text-gray-400">
                    No judges yet.
                </li>
            </ul>

            <form @submit.prevent="submit" class="flex flex-wrap items-end gap-2">
                <div>
                    <InputLabel for="judge-name" value="Name" class="text-xs" />
                    <TextInput
                        id="judge-name"
                        v-model="form.name"
                        type="text"
                        class="block w-48 text-sm"
                        required
                    />
                </div>
                <PrimaryButton :disabled="form.processing">Add Judge</PrimaryButton>
            </form>
        </div>
    </div>
</template>
