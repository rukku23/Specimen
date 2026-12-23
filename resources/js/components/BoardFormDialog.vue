<script setup>
import { onMounted, ref } from 'vue';

const props = defineProps({
    mode: { type: String, default: 'create' }, // 'create' | 'rename'
    initialName: { type: String, default: '' },
    busy: { type: Boolean, default: false },
    error: { type: String, default: '' },
});

const emit = defineEmits(['submit', 'close']);

const dialogEl = ref(null);
const name = ref(props.initialName);
const inputEl = ref(null);

onMounted(() => {
    dialogEl.value?.showModal();
    inputEl.value?.focus();
    inputEl.value?.select();
});

function handleSubmit() {
    emit('submit', name.value);
}
</script>

<template>
    <dialog ref="dialogEl" class="modal" @cancel.prevent="emit('close')">
        <div class="modal-header">
            <h2>{{ mode === 'create' ? 'Create a new board' : 'Rename board' }}</h2>
        </div>

        <form @submit.prevent="handleSubmit">
            <div class="field">
                <label for="board-form-name">Board name</label>
                <input
                    id="board-form-name"
                    ref="inputEl"
                    v-model="name"
                    type="text"
                    class="input"
                    :class="{ 'input-error': Boolean(error) }"
                    placeholder="e.g. Checkout API Bugs"
                    maxlength="100"
                    required
                />
                <p v-if="error" class="field-error">{{ error }}</p>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn" :disabled="busy" @click="emit('close')">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary" :disabled="busy">
                    {{
                        busy
                            ? mode === 'create'
                                ? 'Creating…'
                                : 'Saving…'
                            : mode === 'create'
                              ? 'Create board'
                              : 'Save name'
                    }}
                </button>
            </div>
        </form>
    </dialog>
</template>
