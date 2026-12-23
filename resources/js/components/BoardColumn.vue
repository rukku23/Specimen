<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { apiRequest } from '../api/client';
import { useBoardStore } from '../stores/board';
import CardItem from './CardItem.vue';

const props = defineProps({
    column: { type: Object, required: true },
    index: { type: Number, required: true },
    total: { type: Number, required: true },
    accent: { type: String, default: '#4F46E5' },
    filterQuery: { type: String, default: '' },
    reorderDisabled: { type: Boolean, default: false },
    draggedCardId: { type: Number, default: null },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits([
    'add-card',
    'edit-card',
    'move-card',
    'delete-card',
    'delete-column',
    'drag-start',
    'drag-end',
    'drop-card',
]);

const store = useBoardStore();
const renaming = ref(false);
const nameInput = ref('');
const renameError = ref('');

const menuOpen = ref(false);
const menuWrapEl = ref(null);

const isDropTarget = ref(false);
const dropIndex = ref(null);

const visibleCards = computed(() => {
    const q = props.filterQuery.trim().toLowerCase();
    if (!q) return props.column.cards;

    return props.column.cards.filter((card) => {
        const titleMatch = card.title.toLowerCase().includes(q);
        const descMatch = (card.description || '').toLowerCase().includes(q);
        return titleMatch || descMatch;
    });
});

function startRename() {
    nameInput.value = props.column.name;
    renameError.value = '';
    renaming.value = true;
}

async function toggleDone() {
    const next = !props.column.is_done;
    try {
        await apiRequest(`/columns/${props.column.id}`, { method: 'PATCH', body: { is_done: next } });
        props.column.is_done = next;
    } catch {
        // Ignore error
    }
}

async function saveRename() {
    renameError.value = '';
    try {
        await store.renameColumn(props.column.id, nameInput.value);
        renaming.value = false;
    } catch (err) {
        renameError.value = err.errors?.name?.[0] || err.message;
    }
}

function computeDropIndex(event) {
    const listEl = event.currentTarget;
    const cardEls = [...listEl.querySelectorAll('[data-card-id]')];
    if (cardEls.length === 0) return 0;

    for (let i = 0; i < cardEls.length; i++) {
        const rect = cardEls[i].getBoundingClientRect();
        const midpoint = rect.top + rect.height / 2;
        if (event.clientY < midpoint) {
            return i;
        }
    }

    return cardEls.length;
}

function onDragOver(event) {
    if (props.reorderDisabled) return;
    event.preventDefault();
    isDropTarget.value = true;
    dropIndex.value = computeDropIndex(event);
}

function onDragLeave(event) {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        isDropTarget.value = false;
        dropIndex.value = null;
    }
}

function onDrop(event) {
    if (props.reorderDisabled) return;
    event.preventDefault();

    const rawId = event.dataTransfer?.getData('text/plain');
    const cardId = Number(rawId) || props.draggedCardId;
    let targetPos = dropIndex.value ?? props.column.cards.length;

    const existingIdx = props.column.cards.findIndex((c) => c.id === cardId);
    if (existingIdx !== -1 && existingIdx < targetPos) {
        targetPos = Math.max(0, targetPos - 1);
    }

    isDropTarget.value = false;
    dropIndex.value = null;

    if (cardId) {
        emit('drop-card', {
            cardId,
            targetColumnId: props.column.id,
            targetPosition: targetPos,
        });
    }
}

function handleDocumentClick(event) {
    if (menuOpen.value && menuWrapEl.value && !menuWrapEl.value.contains(event.target)) {
        menuOpen.value = false;
    }
}

function handleKeydown(event) {
    if (event.key === 'Escape' && menuOpen.value) {
        menuOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', handleDocumentClick);
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick);
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <section class="column-tray" :aria-label="column.name">
        <div class="column-accent-bar" :style="{ backgroundColor: accent }"></div>

        <header class="column-header">
            <form v-if="renaming" class="column-rename-form" @submit.prevent="saveRename">
                <label :for="`col-rename-${column.id}`" class="sr-only">Column name</label>
                <input
                    :id="`col-rename-${column.id}`"
                    v-model="nameInput"
                    type="text"
                    class="input"
                    maxlength="100"
                    autofocus
                />
                <div class="column-rename-actions">
                    <button type="submit" class="btn btn-primary btn-sm" :disabled="disabled">
                        Save
                    </button>
                    <button type="button" class="btn btn-sm" @click="renaming = false">
                        Cancel
                    </button>
                </div>
                <p v-if="renameError" class="field-error">{{ renameError }}</p>
            </form>

            <div v-else class="column-title-row">
                <div class="column-title-wrap">
                    <h2 class="column-title">{{ column.name }}</h2>
                    <span class="column-count" :aria-label="`${column.cards.length} cards`">
                        {{ column.cards.length }}
                    </span>
                    <span v-if="column.is_done" class="column-done-badge" title="Marks issues as done">Done</span>
                </div>

                <div ref="menuWrapEl" class="menu-wrap">
                    <button
                        type="button"
                        class="btn btn-sm btn-ghost btn-icon"
                        :aria-label="`Column actions for ${column.name}`"
                        :aria-expanded="menuOpen"
                        aria-haspopup="menu"
                        :disabled="disabled"
                        @click="menuOpen = !menuOpen"
                    >
                        &#8943;
                    </button>

                    <div v-if="menuOpen" class="menu-list" role="menu">
                        <button
                            type="button"
                            class="menu-item"
                            role="menuitem"
                            @click="menuOpen = false; toggleDone()"
                        >
                            {{ column.is_done ? '✓ Marks issues as done' : 'Marks issues as done' }}
                        </button>
                        <button
                            type="button"
                            class="menu-item"
                            role="menuitem"
                            @click="menuOpen = false; startRename()"
                        >
                            Rename
                        </button>
                        <button
                            type="button"
                            class="menu-item"
                            role="menuitem"
                            :disabled="reorderDisabled || index === 0"
                            @click="menuOpen = false; store.moveColumn(column.id, index - 1)"
                        >
                            Move left
                        </button>
                        <button
                            type="button"
                            class="menu-item"
                            role="menuitem"
                            :disabled="reorderDisabled || index === total - 1"
                            @click="menuOpen = false; store.moveColumn(column.id, index + 1)"
                        >
                            Move right
                        </button>
                        <button
                            type="button"
                            class="menu-item menu-item-danger"
                            role="menuitem"
                            @click="menuOpen = false; emit('delete-column')"
                        >
                            Delete
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <div
            class="column-cards"
            :class="{ 'column-drop-active': isDropTarget }"
            @dragover="onDragOver"
            @dragleave="onDragLeave"
            @drop="onDrop"
        >
            <p v-if="visibleCards.length === 0 && !isDropTarget" class="column-empty">
                {{ filterQuery ? 'No matching cards.' : 'No cards yet.' }}
            </p>

            <template v-for="(card, idx) in visibleCards" :key="card.id">
                <div
                    v-if="isDropTarget && dropIndex === idx"
                    class="drop-placeholder"
                    aria-hidden="true"
                >
                    Drop card here
                </div>

                <CardItem
                    :card="card"
                    :parent-card="card.parent_id ? store.allCards.find((c) => c.id === card.parent_id) || null : null"
                    :draggable="!reorderDisabled"
                    :is-dragging="draggedCardId === card.id"
                    :disabled="disabled"
                    @open="emit('edit-card', card)"
                    @edit="emit('edit-card', card)"
                    @move="emit('move-card', card)"
                    @delete="emit('delete-card', card)"
                    @drag-start="emit('drag-start', card.id)"
                    @drag-end="emit('drag-end')"
                />
            </template>

            <div
                v-if="isDropTarget && dropIndex === visibleCards.length"
                class="drop-placeholder"
                aria-hidden="true"
            >
                Drop card here
            </div>
        </div>

        <button
            type="button"
            class="btn btn-sm add-card-btn"
            :disabled="disabled"
            @click="emit('add-card')"
        >
            + Add card
        </button>
    </section>
</template>

<style scoped>
.column-tray {
    flex: 0 0 300px;
    background: var(--bg-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: visible;
    display: flex;
    flex-direction: column;
    max-height: calc(100vh - 10.5rem);
}

.column-accent-bar {
    height: 3px;
    width: 100%;
    flex-shrink: 0;
    border-top-left-radius: var(--radius);
    border-top-right-radius: var(--radius);
}

.column-header {
    padding: 0.65rem 0.75rem 0.45rem;
}

.column-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}

.column-title-wrap {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    min-width: 0;
}

.column-title {
    font-size: var(--text-base);
    font-weight: 700;
    overflow-wrap: anywhere;
}

.column-count {
    font-size: var(--text-xs);
    font-weight: 700;
    color: var(--ink-secondary);
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: 999px;
    padding: 0.05rem 0.45rem;
    flex-shrink: 0;
}

.column-rename-form {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
}

.column-rename-actions {
    display: flex;
    gap: 0.35rem;
}

.column-cards {
    padding: 0.25rem 0.65rem 0.5rem;
    display: flex;
    flex-direction: column;
    gap: 0.55rem;
    overflow-y: auto;
    min-height: 52px;
    transition: background-color var(--transition);
}

.column-drop-active {
    background: rgba(79, 70, 229, 0.05);
}

.drop-placeholder {
    height: 44px;
    border: 2px dashed var(--accent);
    background: var(--accent-soft);
    color: var(--accent);
    border-radius: var(--radius);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: var(--text-xs);
    font-weight: 700;
}

.column-empty {
    margin: 0;
    padding: 0.75rem 0.35rem;
    color: var(--ink-muted);
    font-size: var(--text-sm);
    text-align: center;
}

.add-card-btn {
    margin: 0.25rem 0.65rem 0.65rem;
    justify-content: flex-start;
    background: var(--bg-surface);
}
</style>
