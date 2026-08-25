<script setup>
const props = defineProps({
    criterionName: {
        type: String,
        required: true,
    },
    criterionDescription: {
        type: String,
        default: '',
    },
    maxPoints: {
        type: Number,
        required: true,
    },
    isScored: {
        type: Boolean,
        default: false,
    },
    displayValue: {
        type: String,
        default: '',
    },
    canConfirm: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    saveStatus: {
        type: String,
        default: 'idle', // idle | saving | saved | error
    },
    justConfirmed: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['digit', 'backspace', 'clear', 'confirm', 'reset']);

const keys = ['7', '8', '9', '4', '5', '6', '1', '2', '3', '.', '0', '⌫'];

function pressKey(key) {
    if (props.disabled) return;
    if (key === '⌫') {
        emit('backspace');
    } else {
        emit('digit', key);
    }
}
</script>

<template>
    <div class="calculator" :class="{ 'calculator--disabled': disabled }">
        <div class="calculator-display">
            <div class="calculator-display__header">
                <span class="calculator-display__label">{{ criterionName }}</span>
                <span class="calculator-display__actions">
                    <button
                        v-if="isScored && !disabled"
                        type="button"
                        class="calculator-display__reset"
                        @click="emit('reset')"
                    >
                        Reset
                    </button>
                    <span
                        class="calculator-display__status"
                        :class="{
                            'calculator-display__status--saved': saveStatus === 'saved',
                            'calculator-display__status--error': saveStatus === 'error',
                        }"
                    >
                        <template v-if="saveStatus === 'saving'">Saving…</template>
                        <template v-else-if="saveStatus === 'saved'">Saved</template>
                        <template v-else-if="saveStatus === 'error'">Couldn't save</template>
                    </span>
                </span>
            </div>

            <p v-if="criterionDescription" class="calculator-display__description">{{ criterionDescription }}</p>

            <div class="calculator-display__value-row">
                <Transition name="digit-swap" mode="out-in">
                    <span :key="displayValue" class="calculator-display__value">{{ displayValue || '0' }}</span>
                </Transition>
                <span class="calculator-display__max">/ {{ maxPoints }}</span>
            </div>
        </div>

        <div class="calculator-grid">
            <button
                v-for="key in keys"
                :key="key"
                type="button"
                class="calculator-key"
                :class="{ 'calculator-key--action': key === '⌫' }"
                :disabled="disabled"
                @click="pressKey(key)"
            >
                <svg v-if="key === '⌫'" viewBox="0 0 24 24" fill="none" class="calculator-key__icon">
                    <path
                        d="M8.5 5h10A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-10a1.5 1.5 0 0 1-1.19-.585L3 12l4.31-6.415A1.5 1.5 0 0 1 8.5 5Z"
                        stroke="currentColor"
                        stroke-width="1.75"
                        stroke-linejoin="round"
                    />
                    <path d="M10.5 9.5 15.5 14.5M15.5 9.5 10.5 14.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
                </svg>
                <template v-else>{{ key }}</template>
            </button>
        </div>

        <div class="calculator-actions">
            <button
                type="button"
                class="calculator-clear"
                :disabled="disabled || !displayValue"
                @click="emit('clear')"
            >
                Clear
            </button>
            <button
                type="button"
                class="calculator-confirm"
                :class="{ 'calculator-confirm--pulse': justConfirmed }"
                :disabled="disabled || !canConfirm"
                @click="emit('confirm')"
            >
                <svg viewBox="0 0 24 24" fill="none" class="calculator-confirm__icon">
                    <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                Confirm
            </button>
        </div>
    </div>
</template>

<style scoped>
.calculator {
    --ease-out: cubic-bezier(0.23, 1, 0.32, 1);
    --ease-in-out: cubic-bezier(0.77, 0, 0.175, 1);
    display: flex;
    flex-direction: column;
    min-height: 0;
}

.calculator-display {
    flex-shrink: 0;
    border-radius: 1rem;
    padding: 0.875rem 1.25rem;
    background: rgb(249 250 251);
}
@media (prefers-color-scheme: dark) {
    .calculator-display {
        background: rgb(17 24 39);
    }
}

.calculator-display__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.calculator-display__label {
    font-size: 0.8125rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: rgb(107 114 128);
}
@media (prefers-color-scheme: dark) {
    .calculator-display__label {
        color: rgb(156 163 175);
    }
}

.calculator-display__actions {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.calculator-display__reset {
    font-size: 0.75rem;
    font-weight: 600;
    color: rgb(220 38 38);
    transition: opacity 130ms ease;
    touch-action: manipulation;
}
.calculator-display__reset:active {
    opacity: 0.6;
}

.calculator-display__description {
    margin-top: 0.375rem;
    font-size: 0.8125rem;
    line-height: 1.4;
    color: rgb(107 114 128);
}
@media (prefers-color-scheme: dark) {
    .calculator-display__description {
        color: rgb(156 163 175);
    }
}

.calculator-display__status {
    font-size: 0.75rem;
    color: rgb(156 163 175);
    transition: color 150ms var(--ease-out);
}
.calculator-display__status--saved {
    color: rgb(16 185 129);
}
.calculator-display__status--error {
    color: rgb(239 68 68);
}

.calculator-display__value-row {
    margin-top: 0.5rem;
    display: flex;
    align-items: baseline;
    gap: 0.5rem;
}

.calculator-display__value {
    font-size: clamp(2.25rem, 6vh, 3.5rem);
    line-height: 1;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: rgb(17 24 39);
}
@media (prefers-color-scheme: dark) {
    .calculator-display__value {
        color: rgb(243 244 246);
    }
}

.calculator-display__max {
    font-size: 1.25rem;
    font-weight: 500;
    color: rgb(156 163 175);
}

.digit-swap-enter-active,
.digit-swap-leave-active {
    transition: opacity 150ms var(--ease-out), transform 150ms var(--ease-out), filter 150ms ease;
}
.digit-swap-enter-from {
    opacity: 0;
    transform: translateY(-6px) scale(0.96);
    filter: blur(2px);
}
.digit-swap-leave-to {
    opacity: 0;
    transform: translateY(6px) scale(0.96);
    filter: blur(2px);
}

.calculator-grid {
    margin-top: 0.75rem;
    flex: 1;
    min-height: 160px;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    grid-template-rows: repeat(4, minmax(0, 1fr));
    gap: 0.5rem;
}

.calculator-key {
    min-height: 0;
    border-radius: 1rem;
    background: rgb(255 255 255);
    border: 1px solid rgb(229 231 235);
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.04);
    font-size: clamp(1.125rem, 4vh, 1.75rem);
    font-weight: 600;
    color: rgb(31 41 55);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 120ms var(--ease-out), background-color 120ms ease, border-color 120ms ease;
    touch-action: manipulation;
}
@media (prefers-color-scheme: dark) {
    .calculator-key {
        background: rgb(31 41 55);
        border-color: rgb(55 65 81);
        color: rgb(243 244 246);
    }
}

.calculator-key:active {
    transform: scale(0.93);
    background: rgb(243 244 246);
}
@media (prefers-color-scheme: dark) {
    .calculator-key:active {
        background: rgb(55 65 81);
    }
}

@media (hover: hover) and (pointer: fine) {
    .calculator-key:hover {
        border-color: rgb(199 210 254);
    }
}

.calculator-key--action {
    color: rgb(107 114 128);
}
.calculator-key__icon {
    width: 1.5rem;
    height: 1.5rem;
}

.calculator-key:disabled {
    opacity: 0.5;
    transform: none;
}

.calculator-actions {
    flex-shrink: 0;
    margin-top: 0.625rem;
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 0.625rem;
}

.calculator-clear {
    padding-inline: 1.25rem;
    border-radius: 1rem;
    font-size: 0.9375rem;
    font-weight: 600;
    color: rgb(107 114 128);
    background: rgb(243 244 246);
    transition: transform 120ms var(--ease-out), opacity 120ms ease;
    touch-action: manipulation;
}
@media (prefers-color-scheme: dark) {
    .calculator-clear {
        background: rgb(31 41 55);
        color: rgb(156 163 175);
    }
}
.calculator-clear:active {
    transform: scale(0.96);
}
.calculator-clear:disabled {
    opacity: 0.4;
}

.calculator-confirm {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    min-height: 3.5rem;
    border-radius: 1rem;
    font-size: 1.0625rem;
    font-weight: 600;
    color: white;
    background: rgb(79 70 229);
    transition: transform 130ms var(--ease-out), background-color 130ms ease, opacity 130ms ease;
    touch-action: manipulation;
}
.calculator-confirm__icon {
    width: 1.25rem;
    height: 1.25rem;
}
.calculator-confirm:active {
    transform: scale(0.97);
}
.calculator-confirm:disabled {
    opacity: 0.35;
}
.calculator-confirm--pulse {
    animation: confirm-pulse 220ms var(--ease-in-out);
    background: rgb(16 185 129);
}

@keyframes confirm-pulse {
    0% {
        transform: scale(1);
    }
    40% {
        transform: scale(1.04);
    }
    100% {
        transform: scale(1);
    }
}

.calculator--disabled .calculator-display {
    opacity: 0.75;
}

@media (prefers-reduced-motion: reduce) {
    .calculator-key,
    .calculator-clear,
    .calculator-confirm,
    .digit-swap-enter-active,
    .digit-swap-leave-active {
        transition-duration: 1ms !important;
    }
    .calculator-key:active,
    .calculator-clear:active,
    .calculator-confirm:active {
        transform: none;
    }
    .calculator-confirm--pulse {
        animation: none;
    }
    .digit-swap-enter-from,
    .digit-swap-leave-to {
        transform: none;
        filter: none;
    }
}
</style>
