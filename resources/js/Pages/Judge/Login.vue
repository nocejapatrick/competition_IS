<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    event: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    passkey: '',
});

function submit() {
    form.post(route('judge.login', props.event.id), {
        onFinish: () => form.reset('passkey'),
    });
}
</script>

<template>
    <Head title="Judge Login" />

    <GuestLayout>
        <div class="mb-4 text-center">
            <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ event.name }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Enter your judge pin code</p>
        </div>

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="passkey" value="Pin Code" />
                <TextInput
                    id="passkey"
                    v-model="form.passkey"
                    type="password"
                    inputmode="numeric"
                    class="mt-1 block w-full text-center text-2xl tracking-widest"
                    autofocus
                    required
                />
                <InputError class="mt-2" :message="form.errors.passkey" />
            </div>

            <div class="mt-4 flex justify-end">
                <PrimaryButton :disabled="form.processing">Enter</PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
