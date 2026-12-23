<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    message: { type: String, required: true },
    confirmLabel: { type: String, default: 'Confirm' },
    busy: { type: Boolean, default: false },
});

const emit = defineEmits(['confirm', 'cancel']);
const dialogEl = ref(null);

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            dialogEl.value?.showModal();
        } else if (dialogEl.value?.open) {
            dialogEl.value.close();
        }
    }
);
</script>

<template>
    <dialog ref="dialogEl" class="modal" @cancel.prevent="emit('cancel')">
        <div class="modal-header">
            <h2>{{ title }}</h2>
        </div>
        <p class="confirm-msg">{{ message }}</p>
        <div class="modal-actions">
            <button type="button" class="btn" :disabled="busy" @click="emit('cancel')">
                Cancel
            </button>
            <button type="button" class="btn btn-danger" :disabled="busy" @click="emit('confirm')">
                {{ busy ? 'Deleting…' : confirmLabel }}
            </button>
        </div>
    </dialog>
</template>

<style scoped>
.confirm-msg {
    margin: 0;
    color: var(--ink-secondary);
    font-size: 0.9375rem;
}
</style>
