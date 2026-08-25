<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import PhotoLightbox from '@/Components/PhotoLightbox.vue';
import { detectFaceFocalPoint } from '@/lib/faceDetection';
import { normalizeAvatarUrl } from '@/lib/avatarUrl';

const props = defineProps({
    eventId: {
        type: Number,
        required: true,
    },
    contestants: {
        type: Array,
        required: true,
    },
});

const form = useForm({
    name: '',
    number: '',
    avatar_url: '',
    avatar_focal_x: null,
    avatar_focal_y: null,
});

const detectingAdd = ref(false);

async function submit() {
    if (form.avatar_url) {
        detectingAdd.value = true;
        const focal = await detectFaceFocalPoint(normalizeAvatarUrl(form.avatar_url));
        form.avatar_focal_x = focal?.x ?? null;
        form.avatar_focal_y = focal?.y ?? null;
        detectingAdd.value = false;
    }

    form.post(route('admin.events.contestants.store', props.eventId), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function destroy(contestantId) {
    router.delete(route('admin.events.contestants.destroy', [props.eventId, contestantId]), {
        preserveScroll: true,
    });
}

const editingId = ref(null);
const detectingPhoto = ref(false);
const photoForm = useForm({ avatar_url: '', avatar_focal_x: null, avatar_focal_y: null });

function startEditingPhoto(contestant) {
    editingId.value = contestant.id;
    photoForm.avatar_url = contestant.avatar_url ?? '';
    photoForm.avatar_focal_x = contestant.avatar_focal_x ?? null;
    photoForm.avatar_focal_y = contestant.avatar_focal_y ?? null;
}

function cancelEditingPhoto() {
    editingId.value = null;
}

async function savePhoto(contestantId) {
    if (photoForm.avatar_url) {
        detectingPhoto.value = true;
        const focal = await detectFaceFocalPoint(normalizeAvatarUrl(photoForm.avatar_url));
        photoForm.avatar_focal_x = focal?.x ?? null;
        photoForm.avatar_focal_y = focal?.y ?? null;
        detectingPhoto.value = false;
    } else {
        photoForm.avatar_focal_x = null;
        photoForm.avatar_focal_y = null;
    }

    photoForm.patch(route('admin.events.contestants.update', [props.eventId, contestantId]), {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
        },
    });
}

const lightboxContestant = ref(null);

function focalPosition(contestant) {
    if (contestant.avatar_focal_x == null || contestant.avatar_focal_y == null) {
        return 'center';
    }
    return `${contestant.avatar_focal_x}% ${contestant.avatar_focal_y}%`;
}

</script>

<template>
    <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
        <div class="border-b border-gray-200 p-6 dark:border-gray-700">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Contestants</h3>
        </div>

        <div class="p-6">
            <ul class="mb-4 divide-y divide-gray-200 dark:divide-gray-700">
                <li v-for="contestant in contestants" :key="contestant.id" class="py-2.5 text-sm text-gray-700 dark:text-gray-300">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <button
                                v-if="contestant.avatar_url"
                                type="button"
                                class="press-feedback shrink-0 rounded-full"
                                @click="lightboxContestant = contestant"
                            >
                                <img
                                    :src="contestant.avatar_url"
                                    :alt="contestant.name"
                                    :style="{ objectPosition: focalPosition(contestant) }"
                                    class="h-8 w-8 rounded-full object-cover transition hover:opacity-80"
                                />
                            </button>
                            <span
                                v-else
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-xs font-medium text-gray-400 dark:bg-gray-700"
                            >
                                {{ contestant.number }}
                            </span>
                            <span>#{{ contestant.number }} &mdash; {{ contestant.name }}</span>
                        </div>
                        <span class="flex items-center gap-3">
                            <button type="button" class="press-feedback text-indigo-500 hover:text-indigo-700" @click="startEditingPhoto(contestant)">
                                {{ contestant.avatar_url ? 'Change Photo' : 'Add Photo' }}
                            </button>
                            <button type="button" class="press-feedback text-red-500 hover:text-red-700" @click="destroy(contestant.id)">
                                Remove
                            </button>
                        </span>
                    </div>

                    <Transition name="banner-pop">
                        <form
                            v-if="editingId === contestant.id"
                            @submit.prevent="savePhoto(contestant.id)"
                            class="mt-2 flex flex-wrap items-end gap-2 pl-10"
                        >
                            <div class="flex-1">
                                <InputLabel :for="`avatar-${contestant.id}`" value="Photo URL" class="text-xs" />
                                <TextInput
                                    :id="`avatar-${contestant.id}`"
                                    v-model="photoForm.avatar_url"
                                    type="text"
                                    class="block w-full text-sm"
                                    placeholder="https://... or a Google Drive share link"
                                    autofocus
                                />
                                <p v-if="photoForm.errors.avatar_url" class="mt-1 text-xs text-red-500">
                                    {{ photoForm.errors.avatar_url }}
                                </p>
                                <p v-if="detectingPhoto" class="mt-1 text-xs text-indigo-500">Locating face…</p>
                            </div>
                            <PrimaryButton :disabled="photoForm.processing || detectingPhoto">Save</PrimaryButton>
                            <SecondaryButton type="button" @click="cancelEditingPhoto">Cancel</SecondaryButton>
                        </form>
                    </Transition>
                </li>
                <li v-if="contestants.length === 0" class="py-2 text-sm text-gray-400">
                    No contestants yet.
                </li>
            </ul>

            <form @submit.prevent="submit" class="flex flex-wrap items-end gap-2">
                <div>
                    <InputLabel for="contestant-number" value="No." class="text-xs" />
                    <TextInput
                        id="contestant-number"
                        v-model="form.number"
                        type="number"
                        min="1"
                        class="block w-20 text-sm"
                        required
                    />
                </div>
                <div>
                    <InputLabel for="contestant-name" value="Name" class="text-xs" />
                    <TextInput
                        id="contestant-name"
                        v-model="form.name"
                        type="text"
                        class="block w-48 text-sm"
                        required
                    />
                </div>
                <div>
                    <InputLabel for="contestant-avatar" value="Photo URL (optional)" class="text-xs" />
                    <TextInput
                        id="contestant-avatar"
                        v-model="form.avatar_url"
                        type="text"
                        class="block w-56 text-sm"
                        placeholder="https://... or a Drive share link"
                    />
                    <p v-if="detectingAdd" class="mt-1 text-xs text-indigo-500">Locating face…</p>
                </div>
                <PrimaryButton :disabled="form.processing || detectingAdd">Add Contestant</PrimaryButton>
            </form>
        </div>

        <PhotoLightbox
            :show="!!lightboxContestant"
            :src="lightboxContestant?.avatar_url"
            :alt="lightboxContestant ? `#${lightboxContestant.number} — ${lightboxContestant.name}` : ''"
            @close="lightboxContestant = null"
        />
    </div>
</template>
