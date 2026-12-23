<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useBoardStore } from '../stores/board';

const props = defineProps({
    card: { type: Object, required: true },
    columns: { type: Array, required: true },
});

const emit = defineEmits(['close']);

const store = useBoardStore();
const dialogEl = ref(null);
const columnSelectEl = ref(null);
const targetColumnId = ref(props.card.column_id);
const targetPosition = ref(props.card.position);
const submitting = ref(false);
const error = ref('');

const selectedColumn = computed(() =>
    props.columns.find((col) => col.id === targetColumnId.value)
);

const maxPosition = computed(() => {
    if (!selectedColumn.value) return 0;
    const count = selectedColumn.value.cards.length;
    return selectedColumn.value.id === props.card.column_id
        ? Math.max(0, count - 1)
        : count;
});

const positionOptions = computed(() => {
    const opts = [];
    for (let i = 0; i <= maxPosition.value; i++) {
        opts.push({
            value: i,
            label: i === 0 ? '1 (top of column)' : i === maxPosition.value ? `${i + 1} (bottom)` : `${i + 1}`,
        });
    }
    return opts;
});

watch(targetColumnId, (newColId) => {
    if (newColId === props.card.column_id) {
        targetPosition.value = props.card.position;
    } else {
        targetPosition.value = maxPosition.value;
    }
});

onMounted(() => {
    dialogEl.value?.showModal();
    columnSelectEl.value?.focus();
});

async function submit() {
    if (submitting.value) return;
    submitting.value = true;
    error.value = '';

    try {
        await store.moveCard(props.card.id, targetColumnId.value, targetPosition.value);
        emit('close');
    } catch (err) {
        error.value = err.errors?.position?.[0] || err.errors?.column_id?.[0] || err.message;
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <dialog ref="dialogEl" class="modal" @cancel.prevent="emit('close')">
        <div class="modal-header">
            <h2>Move card #{{ card.id }}</h2>
        </div>
        <p class="move-card-title">{{ card.title }}</p>

        <div v-if="error" class="banner-error" role="alert">
            <span>{{ error }}</span>
        </div>

        <form @submit.prevent="submit">
            <div class="field">
                <label for="move-column">Destination column</label>
                <select id="move-column" ref="columnSelectEl" v-model.number="targetColumnId" class="input">
                    <option v-for="col in columns" :key="col.id" :value="col.id">
                        {{ col.name }}
                    </option>
                </select>
            </div>

            <div class="field">
                <label for="move-position">Position in column</label>
                <select id="move-position" v-model.number="targetPosition" class="input">
                    <option v-for="opt in positionOptions" :key="opt.value" :value="opt.value">
                        {{ opt.label }}
                    </option>
                </select>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn" :disabled="submitting" @click="emit('close')">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary" :disabled="submitting">
                    {{ submitting ? 'Moving…' : 'Move card' }}
                </button>
            </div>
        </form>
    </dialog>
</template>

<style scoped>
.move-card-title {
    margin: 0 0 1rem;
    color: var(--ink-secondary);
    font-size: 0.9375rem;
}
</style>
