<script setup>
import { onMounted, ref } from 'vue';
import { useBoardStore } from '../stores/board';

const props = defineProps({
    state: { type: Object, required: true }, // { mode: 'create'|'edit', columnId, card? }
});

const emit = defineEmits(['close']);

const store = useBoardStore();
const dialogEl = ref(null);
const titleInputEl = ref(null);
const title = ref(props.state.card?.title || '');
const description = ref(props.state.card?.description || '');
const submitting = ref(false);
const confirmingDelete = ref(false);
const fieldErrors = ref({});
const generalError = ref('');

onMounted(() => {
    dialogEl.value?.showModal();
    titleInputEl.value?.focus();
});

async function submit() {
    if (submitting.value) return;
    fieldErrors.value = {};
    generalError.value = '';

    if (!title.value.trim()) {
        fieldErrors.value = { title: ['Please enter a card title.'] };
        return;
    }

    submitting.value = true;
    const payload = {
        title: title.value,
        description: description.value.trim() === '' ? null : description.value,
    };

    try {
        if (props.state.mode === 'create') {
            await store.addCard(props.state.columnId, payload);
        } else {
            await store.updateCard(props.state.card.id, payload);
        }
        emit('close');
    } catch (err) {
        if (err.status === 422) {
            fieldErrors.value = err.errors || {};
        } else {
            generalError.value = err.message;
        }
    } finally {
        submitting.value = false;
    }
}

async function deleteCard() {
    if (submitting.value || !props.state.card) return;
    submitting.value = true;
    generalError.value = '';
    try {
        await store.deleteCard(props.state.card.id);
        emit('close');
    } catch (err) {
        generalError.value = err.message;
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <dialog ref="dialogEl" class="modal" @cancel.prevent="emit('close')">
        <div class="modal-header">
            <h2>{{ state.mode === 'create' ? 'New bug card' : `Edit #${state.card.id}` }}</h2>
        </div>

        <div v-if="generalError" class="banner-error" role="alert">
            <span>{{ generalError }}</span>
        </div>

        <form @submit.prevent="submit" novalidate>
            <div class="field">
                <label for="card-title">Title</label>
                <input
                    id="card-title"
                    ref="titleInputEl"
                    v-model="title"
                    type="text"
                    class="input"
                    :class="{ 'input-error': fieldErrors.title }"
                    placeholder="Short summary of the issue…"
                    maxlength="200"
                    required
                />
                <p v-if="fieldErrors.title" class="field-error">{{ fieldErrors.title[0] }}</p>
            </div>

            <div class="field">
                <label for="card-desc">Description <span class="optional-tag">(optional)</span></label>
                <textarea
                    id="card-desc"
                    v-model="description"
                    rows="4"
                    class="input"
                    :class="{ 'input-error': fieldErrors.description }"
                    placeholder="Steps to reproduce, expected behavior, or notes…"
                    maxlength="5000"
                ></textarea>
                <p v-if="fieldErrors.description" class="field-error">
                    {{ fieldErrors.description[0] }}
                </p>
            </div>

            <div class="modal-actions card-modal-actions">
                <div v-if="state.mode === 'edit'" class="delete-zone">
                    <button
                        v-if="!confirmingDelete"
                        type="button"
                        class="btn btn-sm btn-ghost-danger"
                        :disabled="submitting"
                        @click="confirmingDelete = true"
                    >
                        Delete card
                    </button>
                    <button
                        v-else
                        type="button"
                        class="btn btn-danger btn-sm"
                        :disabled="submitting"
                        @click="deleteCard"
                    >
                        Confirm delete
                    </button>
                </div>
                <div class="save-zone">
                    <button type="button" class="btn" :disabled="submitting" @click="emit('close')">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" :disabled="submitting">
                        {{ submitting ? 'Saving…' : state.mode === 'create' ? 'Add card' : 'Save changes' }}
                    </button>
                </div>
            </div>
        </form>
    </dialog>
</template>

<style scoped>
.optional-tag {
    font-weight: 400;
    color: var(--ink-muted);
    font-size: 0.8125rem;
}

.card-modal-actions {
    justify-content: space-between;
    align-items: center;
}

.btn-ghost-danger {
    background: transparent;
    border-color: transparent;
    box-shadow: none;
    color: var(--danger);
}

.btn-ghost-danger:hover:not(:disabled) {
    background: var(--danger-soft);
}

.save-zone {
    display: flex;
    gap: 0.5rem;
    margin-left: auto;
}
</style>
