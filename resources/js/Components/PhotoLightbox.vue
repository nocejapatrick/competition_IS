<script setup>
import Modal from '@/Components/Modal.vue';

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    src: {
        type: String,
        default: null,
    },
    alt: {
        type: String,
        default: '',
    },
});

defineEmits(['close']);
</script>

<template>
    <Modal :show="show" max-width="lg" @close="$emit('close')">
        <div class="p-4">
            <img
                v-if="src"
                :src="src"
                :alt="alt"
                class="mx-auto max-h-[75vh] w-full rounded-lg object-contain"
            />
            <p v-if="alt" class="mt-3 text-center text-sm font-medium text-gray-700 dark:text-gray-300">
                {{ alt }}
            </p>
        </div>
    </Modal>
</template>
