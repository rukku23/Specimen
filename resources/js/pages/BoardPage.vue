<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useBoardStore } from '../stores/board';
import { useBoardsStore } from '../stores/boards';
import { useToastStore } from '../stores/toast';
import BoardColumn from '../components/BoardColumn.vue';
import CardDialog from '../components/CardDialog.vue';
import MoveCardDialog from '../components/MoveCardDialog.vue';
import ConfirmDialog from '../components/ConfirmDialog.vue';

const COLUMN_ACCENTS = ['#4F46E5', '#D97706', '#0D9488', '#0284C7', '#E11D48'];

const route = useRoute();
const store = useBoardStore();
const boardsStore = useBoardsStore();
const toast = useToastStore();

const renamingBoard = ref(false);
const boardNameInput = ref('');
const boardRenameError = ref('');

const cardFilter = ref('');
const addingColumn = ref(false);
const newColumnName = ref('');
const columnError = ref('');

const cardDialogState = ref(null);
const cardToMove = ref(null);
const cardToDelete = ref(null);
const columnToDelete = ref(null);
const draggedCardId = ref(null);

const isFiltering = computed(() => cardFilter.value.trim().length > 0);

const totalCards = computed(() => {
    if (!store.board) return 0;
    return store.board.columns.reduce((sum, col) => sum + col.cards.length, 0);
});

function loadCurrent() {
    cardFilter.value = '';
    renamingBoard.value = false;
    addingColumn.value = false;
    store.loadBoard(route.params.id);
}

onMounted(loadCurrent);
watch(() => route.params.id, loadCurrent);

function columnAccent(index) {
    return COLUMN_ACCENTS[index % COLUMN_ACCENTS.length];
}

function startRenameBoard() {
    boardNameInput.value = store.board.name;
    boardRenameError.value = '';
    renamingBoard.value = true;
}

async function submitBoardRename() {
    boardRenameError.value = '';
    try {
        await store.renameBoard(boardNameInput.value);
        const sidebarBoard = boardsStore.boards.find((b) => b.id === store.board.id);
        if (sidebarBoard) {
            sidebarBoard.name = store.board.name;
        }
        renamingBoard.value = false;
    } catch (err) {
        boardRenameError.value = err.errors?.name?.[0] || err.message;
    }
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

function openCreateCard(columnId) {
    cardDialogState.value = { mode: 'create', columnId };
}

function openEditCard(card) {
    cardDialogState.value = { mode: 'edit', columnId: card.column_id, card };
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
    <div class="board-page">
        <div v-if="store.loading" class="board-state-card">
            <p class="state-muted">Loading board…</p>
        </div>

        <div v-else-if="store.notFound" class="board-state-card">
            <h1>Board not found</h1>
            <p class="state-muted">
                This board does not exist or belongs to another account.
            </p>
            <RouterLink to="/" class="btn btn-primary">&larr; Back to Dashboard</RouterLink>
        </div>

        <template v-else-if="store.board">
            <header class="board-header">
                <div class="board-header-left">
                    <form
                        v-if="renamingBoard"
                        class="board-rename-form"
                        @submit.prevent="submitBoardRename"
                    >
                        <label for="board-rename-input" class="sr-only">Board name</label>
                        <input
                            id="board-rename-input"
                            v-model="boardNameInput"
                            type="text"
                            class="input board-rename-input"
                            maxlength="100"
                        />
                        <button type="submit" class="btn btn-primary btn-sm" :disabled="store.saving">
                            Save
                        </button>
                        <button type="button" class="btn btn-sm" @click="renamingBoard = false">
                            Cancel
                        </button>
                        <p v-if="boardRenameError" class="field-error">{{ boardRenameError }}</p>
                    </form>

                    <div v-else class="board-title-row">
                        <h1>{{ store.board.name }}</h1>
                        <button type="button" class="btn btn-sm btn-ghost" @click="startRenameBoard">
                            Rename
                        </button>
                        <span class="board-counts">
                            {{ store.board.columns.length }}
                            {{ store.board.columns.length === 1 ? 'column' : 'columns' }} ·
                            {{ totalCards }}
                            {{ totalCards === 1 ? 'card' : 'cards' }}
                        </span>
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
                    </div>
                </div>

                <div class="board-header-right">
                    <div class="filter-wrap">
                        <label for="card-filter" class="sr-only">Filter cards</label>
                        <input
                            id="card-filter"
                            v-model="cardFilter"
                            type="search"
                            class="input filter-input"
                            placeholder="Filter cards…"
                        />
                    </div>
                    <button
                        v-if="!addingColumn"
                        type="button"
                        class="btn btn-primary btn-sm"
                        @click="addingColumn = true"
                    >
                        Add Column
                    </button>
                </div>
            </header>

            <div v-if="isFiltering" class="filter-notice" role="status">
                <span>
                    Reordering is disabled while filtering because hidden cards would make the new position ambiguous.
                </span>
                <button type="button" class="btn btn-sm" @click="cardFilter = ''">Clear filter</button>
            </div>

            <div v-if="store.error" class="banner-error" role="alert">
                <span>{{ store.error }}</span>
                <button type="button" class="btn btn-sm" @click="loadCurrent">Retry</button>
            </div>

            <div v-if="store.board.columns.length === 0 && !addingColumn" class="board-empty-card">
                <h2>No columns yet</h2>
                <p>Add your first column (for example: Triage, In Progress, Done) to start tracking bugs.</p>
                <button type="button" class="btn btn-primary" @click="addingColumn = true">
                    Add Column
                </button>
            </div>

            <div v-else class="columns-viewport">
                <BoardColumn
                    v-for="(col, idx) in store.board.columns"
                    :key="col.id"
                    :column="col"
                    :index="idx"
                    :total="store.board.columns.length"
                    :accent="columnAccent(idx)"
                    :filter-query="cardFilter"
                    :reorder-disabled="isFiltering || store.saving"
                    :dragged-card-id="draggedCardId"
                    :disabled="store.saving"
                    @add-card="openCreateCard(col.id)"
                    @edit-card="openEditCard"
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
        </template>

        <div v-else-if="store.error" class="board-state-card">
            <div class="banner-error" role="alert">
                <span>{{ store.error }}</span>
                <button type="button" class="btn btn-sm" @click="loadCurrent">Retry</button>
            </div>
        </div>

        <CardDialog
            v-if="cardDialogState"
            :state="cardDialogState"
            @close="cardDialogState = null"
        />

        <MoveCardDialog
            v-if="cardToMove && store.board"
            :card="cardToMove"
            :columns="store.board.columns"
            @close="cardToMove = null"
        />

        <ConfirmDialog
            :open="Boolean(columnToDelete)"
            title="Delete column"
            :message="
                columnToDelete
                    ? `Delete '${columnToDelete.name}' and its ${columnToDelete.cards.length} card${columnToDelete.cards.length === 1 ? '' : 's'}? This cannot be undone.`
                    : ''
            "
            confirm-label="Delete column"
            :busy="store.saving"
            @confirm="confirmDeleteColumn"
            @cancel="columnToDelete = null"
        />

        <ConfirmDialog
            :open="Boolean(cardToDelete)"
            title="Delete card"
            :message="
                cardToDelete
                    ? `Delete card #${cardToDelete.id} '${cardToDelete.title}'? This cannot be undone.`
                    : ''
            "
            confirm-label="Delete card"
            :busy="store.saving"
            @confirm="confirmDeleteCard"
            @cancel="cardToDelete = null"
        />
    </div>
</template>

<style scoped>
.board-page {
    flex: 1;
    display: flex;
    flex-direction: column;
    padding: 1rem 1.25rem;
    min-width: 0;
    overflow-x: hidden;
}

.board-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.85rem;
    padding-bottom: 0.85rem;
    margin-bottom: 0.85rem;
    border-bottom: 1px solid var(--border);
    flex-wrap: wrap;
}

.board-title-row,
.board-rename-form {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    flex-wrap: wrap;
}

.board-rename-input {
    width: 220px;
}

.board-counts {
    font-size: var(--text-xs);
    font-weight: 600;
    color: var(--ink-muted);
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

.board-header-right {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    flex-wrap: wrap;
}

.filter-input {
    width: 195px;
    padding: 0.35rem 0.65rem;
    font-size: var(--text-sm);
}

.filter-notice {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    background: var(--accent-soft);
    color: var(--accent);
    padding: 0.5rem 0.75rem;
    border-radius: var(--radius-sm);
    font-size: var(--text-xs);
    font-weight: 600;
    margin-bottom: 0.75rem;
    flex-wrap: wrap;
}

.board-state-card,
.board-empty-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 2rem 1.5rem;
    max-width: 480px;
    box-shadow: var(--shadow-xs);
}

.board-empty-card {
    border-style: dashed;
}

.state-muted,
.board-empty-card p {
    color: var(--ink-secondary);
    font-size: var(--text-sm);
    margin: 0.4rem 0 1rem;
}

.columns-viewport {
    flex: 1;
    display: flex;
    align-items: flex-start;
    gap: 1rem;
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

@media (max-width: 640px) {
    .board-page {
        padding: 0.85rem;
    }

    .filter-input {
        width: 150px;
    }
}
</style>
