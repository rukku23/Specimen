<script setup>
import { computed, ref } from 'vue';
import { useBoardStore } from '../../stores/board';
import { useToastStore } from '../../stores/toast';
import { WORK_PRIORITIES, WORK_TYPES } from '../../utils/workItems';
import BoardColumn from '../../components/BoardColumn.vue';
import CardDialog from '../../components/CardDialog.vue';
import MoveCardDialog from '../../components/MoveCardDialog.vue';
import ConfirmDialog from '../../components/ConfirmDialog.vue';

const COLUMN_ACCENTS = ['#4F46E5', '#D97706', '#0D9488', '#0284C7', '#E11D48'];

const store = useBoardStore();
const toast = useToastStore();

const searchQuery = ref('');
const assigneeFilter = ref('');
const typeFilter = ref('');
const priorityFilter = ref('');
const groupBy = ref('none'); // 'none' | 'priority' | 'type' | 'assignee'

const addingColumn = ref(false);
const newColumnName = ref('');
const columnError = ref('');

const cardDialogState = ref(null);
const cardToMove = ref(null);
const cardToDelete = ref(null);
const columnToDelete = ref(null);
const draggedCardId = ref(null);

const assignees = computed(() => {
    const set = new Set();
    for (const c of store.allCards) {
        if (c.assignee_name) set.add(c.assignee_name);
    }
    return [...set].sort();
});

const isFiltering = computed(
    () =>
        searchQuery.value.trim().length > 0 ||
        assigneeFilter.value !== '' ||
        typeFilter.value !== '' ||
        priorityFilter.value !== ''
);

const filteredColumns = computed(() => {
    if (!store.board) return [];
    const q = searchQuery.value.trim().toLowerCase();

    return store.board.columns.map((col) => {
        const cards = col.cards.filter((card) => {
            if (q) {
                const hay = `${card.key} ${card.title} ${card.description || ''}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            if (assigneeFilter.value === '__unassigned__' && card.assignee_name) return false;
            if (assigneeFilter.value && assigneeFilter.value !== '__unassigned__' && card.assignee_name !== assigneeFilter.value) return false;
            if (typeFilter.value && card.type !== typeFilter.value) return false;
            if (priorityFilter.value && card.priority !== priorityFilter.value) return false;
            return true;
        });
        return { ...col, cards };
    });
});

function clearFilters() {
    searchQuery.value = '';
    assigneeFilter.value = '';
    typeFilter.value = '';
    priorityFilter.value = '';
}

async function submitNewColumn() {
    columnError.value = '';
    try {
        await store.addColumn(newColumnName.value);
        newColumnName.value = '';
        addingColumn.value = false;
    } catch (err) {
        columnError.value = err.errors?.name?.[0] || err.message;
    }
}

async function handleDropCard({ cardId, targetColumnId, targetPosition }) {
    draggedCardId.value = null;
    if (!cardId || isFiltering.value) return;
    try {
        await store.moveCard(cardId, targetColumnId, targetPosition);
    } catch {
        // Store restores snapshot and shows error toast
    }
}

async function confirmDeleteColumn() {
    if (!columnToDelete.value) return;
    const col = columnToDelete.value;
    try {
        await store.deleteColumn(col.id);
        columnToDelete.value = null;
    } catch (err) {
        toast.error(err.message || 'Could not delete column.');
        columnToDelete.value = null;
    }
}

async function confirmDeleteCard() {
    if (!cardToDelete.value) return;
    const card = cardToDelete.value;
    try {
        await store.deleteCard(card.id);
        cardToDelete.value = null;
    } catch (err) {
        toast.error(err.message || 'Could not delete card.');
        cardToDelete.value = null;
    }
}
</script>

<template>
    <div v-if="store.board" class="board-view">
        <div class="board-controls-bar">
            <div class="controls-left">
                <label for="board-search" class="sr-only">Search board</label>
                <input
                    id="board-search"
                    v-model="searchQuery"
                    type="search"
                    class="input ctrl-search"
                    placeholder="Search board…"
                />

                <label for="board-assignee" class="sr-only">Filter by assignee</label>
                <select id="board-assignee" v-model="assigneeFilter" class="input ctrl-select">
                    <option value="">All assignees</option>
                    <option value="__unassigned__">Unassigned</option>
                    <option v-for="a in assignees" :key="a" :value="a">{{ a }}</option>
                </select>

                <label for="board-type" class="sr-only">Filter by type</label>
                <select id="board-type" v-model="typeFilter" class="input ctrl-select">
                    <option value="">All types</option>
                    <option v-for="t in WORK_TYPES" :key="t" :value="t">{{ t }}</option>
                </select>

                <label for="board-priority" class="sr-only">Filter by priority</label>
                <select id="board-priority" v-model="priorityFilter" class="input ctrl-select">
                    <option value="">All priorities</option>
                    <option v-for="p in WORK_PRIORITIES" :key="p" :value="p">{{ p }}</option>
                </select>

                <label for="board-group" class="sr-only">Group by</label>
                <select id="board-group" v-model="groupBy" class="input ctrl-select">
                    <option value="none">Group: None</option>
                    <option value="priority">Group: Priority</option>
                    <option value="type">Group: Type</option>
                    <option value="assignee">Group: Assignee</option>
                </select>
            </div>

            <div class="controls-right">
                <span
                    v-if="store.saveStatus !== 'idle'"
                    class="save-pill"
                    :class="`save-${store.saveStatus}`"
                    aria-live="polite"
                >
                    <template v-if="store.saveStatus === 'saving'">Saving…</template>
                    <template v-else-if="store.saveStatus === 'saved'">Saved</template>
                    <template v-else-if="store.saveStatus === 'error'">Save failed</template>
                </span>

                <button
                    v-if="!addingColumn"
                    type="button"
                    class="btn btn-primary btn-sm"
                    @click="addingColumn = true"
                >
                    Add Column
                </button>
            </div>
        </div>

        <div v-if="isFiltering" class="filter-notice" role="status">
            <span>
                Reordering is disabled while filtering because hidden cards would make the new position ambiguous.
            </span>
            <button type="button" class="btn btn-sm" @click="clearFilters">Clear filters</button>
        </div>

        <div v-if="store.board.columns.length === 0 && !addingColumn" class="board-empty-card">
            <h2>No columns yet</h2>
            <p>Add your first column (for example: To do, In Progress, Done) to start organizing work.</p>
            <button type="button" class="btn btn-primary" @click="addingColumn = true">
                Add Column
            </button>
        </div>

        <div v-else class="columns-viewport">
            <BoardColumn
                v-for="(col, idx) in filteredColumns"
                :key="col.id"
                :column="col"
                :index="idx"
                :total="filteredColumns.length"
                :accent="COLUMN_ACCENTS[idx % COLUMN_ACCENTS.length]"
                :filter-query="''"
                :reorder-disabled="isFiltering || store.saving || groupBy !== 'none'"
                :dragged-card-id="draggedCardId"
                :disabled="store.saving"
                @add-card="cardDialogState = { mode: 'create', columnId: col.id }"
                @edit-card="store.openCardDetail($event.id)"
                @move-card="cardToMove = $event"
                @delete-card="cardToDelete = $event"
                @delete-column="columnToDelete = col"
                @drag-start="draggedCardId = $event"
                @drag-end="draggedCardId = null"
                @drop-card="handleDropCard"
            />

            <div v-if="addingColumn" class="add-column-slot">
                <form class="add-column-card" @submit.prevent="submitNewColumn">
                    <label for="new-col-name" class="add-col-label">New column</label>
                    <input
                        id="new-col-name"
                        v-model="newColumnName"
                        type="text"
                        class="input"
                        placeholder="e.g. Triage"
                        maxlength="100"
                        autofocus
                    />
                    <p v-if="columnError" class="field-error">{{ columnError }}</p>
                    <div class="add-column-actions">
                        <button type="submit" class="btn btn-primary btn-sm" :disabled="store.saving">
                            Add column
                        </button>
                        <button
                            type="button"
                            class="btn btn-sm"
                            @click="addingColumn = false; columnError = ''"
                        >
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <CardDialog
            v-if="cardDialogState"
            :state="cardDialogState"
            @close="cardDialogState = null"
        />

        <MoveCardDialog
            v-if="cardToMove"
            :card="cardToMove"
            :columns="store.board.columns"
            @close="cardToMove = null"
        />

        <ConfirmDialog
            :open="Boolean(columnToDelete)"
            title="Delete column"
            :message="
                columnToDelete
                    ? `Delete '${columnToDelete.name}' and its ${columnToDelete.cards.length} item${columnToDelete.cards.length === 1 ? '' : 's'}? This cannot be undone.`
                    : ''
            "
            confirm-label="Delete column"
            :busy="store.saving"
            @confirm="confirmDeleteColumn"
            @cancel="columnToDelete = null"
        />

        <ConfirmDialog
            :open="Boolean(cardToDelete)"
            title="Delete work item"
            :message="
                cardToDelete
                    ? `Delete ${cardToDelete.key} '${cardToDelete.title}'? This cannot be undone.`
                    : ''
            "
            confirm-label="Delete"
            :busy="store.saving"
            @confirm="confirmDeleteCard"
            @cancel="cardToDelete = null"
        />
    </div>
</template>

<style scoped>
.board-view {
    flex: 1;
    display: flex;
    flex-direction: column;
    padding: 0.9rem 1.25rem;
    min-width: 0;
    overflow-x: hidden;
}

.board-controls-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.85rem;
    flex-wrap: wrap;
}

.controls-left,
.controls-right {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.ctrl-search {
    width: 185px;
    padding: 0.35rem 0.65rem;
    font-size: var(--text-sm);
}

.ctrl-select {
    width: auto;
    padding: 0.35rem 0.55rem;
    font-size: var(--text-xs);
}

.save-pill {
    font-size: var(--text-xs);
    font-weight: 600;
    padding: 0.15rem 0.55rem;
    border-radius: 999px;
}

.save-saving {
    background: var(--accent-soft);
    color: var(--accent);
}

.save-saved {
    background: var(--success-soft);
    color: var(--success);
}

.save-error {
    background: var(--danger-soft);
    color: var(--danger);
}

.filter-notice {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    background: var(--accent-soft);
    color: var(--accent);
    padding: 0.45rem 0.75rem;
    border-radius: var(--radius-sm);
    font-size: var(--text-xs);
    font-weight: 600;
    margin-bottom: 0.75rem;
    flex-wrap: wrap;
}

.board-empty-card {
    background: var(--bg-surface);
    border: 1px dashed var(--border-strong);
    border-radius: var(--radius-lg);
    padding: 2rem 1.5rem;
    max-width: 480px;
}

.board-empty-card p {
    color: var(--ink-secondary);
    font-size: var(--text-sm);
    margin: 0.4rem 0 1rem;
}

.columns-viewport {
    flex: 1;
    display: flex;
    align-items: flex-start;
    gap: 0.9rem;
    overflow-x: auto;
    padding-bottom: 1rem;
    min-width: 0;
}

.add-column-slot {
    flex: 0 0 300px;
}

.add-column-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.85rem;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    box-shadow: var(--shadow-xs);
}

.add-col-label {
    font-size: var(--text-xs);
    font-weight: 700;
    color: var(--ink-secondary);
}

.add-column-actions {
    display: flex;
    gap: 0.4rem;
}
</style>
