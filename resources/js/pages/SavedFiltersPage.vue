<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { apiRequest } from '../api/client';
import { useBoardsStore } from '../stores/boards';
import { useToastStore } from '../stores/toast';

const router = useRouter();
const boardsStore = useBoardsStore();
const toast = useToastStore();

const filters = ref([]);
const loading = ref(true);

async function fetchFilters() {
    loading.value = true;
    try {
        filters.value = await apiRequest('/saved-filters');
    } catch {
        filters.value = [];
    } finally {
        loading.value = false;
    }
}

function boardName(boardId) {
    const found = boardsStore.boards.find((b) => b.id === boardId);
    return found ? found.name : `Space #${boardId}`;
}

function openFilter(f) {
    const q = f.query_json || {};
    const query = {};
    if (q.status) query.status = q.status;
    if (q.type) query.type = q.type;
    if (q.priority) query.priority = q.priority;
    if (q.assignee) query.assignee = q.assignee;
    router.push({ path: `/boards/${f.board_id}/work`, query });
}

async function deleteFilter(id) {
    try {
        await apiRequest(`/saved-filters/${id}`, { method: 'DELETE' });
        filters.value = filters.value.filter((f) => f.id !== id);
        toast.success('Filter deleted.');
    } catch (err) {
        toast.error(err.message);
    }
}

onMounted(fetchFilters);
</script>

<template>
    <div class="page-wrap">
        <h1>Saved Filters</h1>
        <p class="page-sub">Quickly reopen work item filters you saved from any space.</p>

        <p v-if="loading" class="muted">Loading saved filters…</p>
        <div v-else-if="filters.length === 0" class="empty-box">
            No saved filters yet. Open a space's <strong>Work</strong> tab and click <strong>Save filter</strong>.
        </div>
        <div v-else class="filters-list">
            <article v-for="f in filters" :key="f.id" class="filter-card">
                <div>
                    <h3>{{ f.name }}</h3>
                    <span class="meta">{{ f.board_id ? boardName(f.board_id) : 'All spaces' }}</span>
                </div>
                <div class="actions">
                    <button type="button" class="btn btn-sm btn-primary" :disabled="!f.board_id" @click="openFilter(f)">
                        Open
                    </button>
                    <button type="button" class="btn btn-sm btn-ghost danger-text" @click="deleteFilter(f.id)">
                        Delete
                    </button>
                </div>
            </article>
        </div>
    </div>
</template>

<style scoped>
.page-wrap {
    padding: 1.5rem;
    max-width: 900px;
}

.page-sub {
    margin: 0.25rem 0 1.25rem;
    color: var(--ink-secondary);
    font-size: var(--text-sm);
}

.empty-box {
    background: var(--bg-surface);
    border: 1px dashed var(--border-strong);
    border-radius: var(--radius);
    padding: 1.5rem;
    font-size: var(--text-sm);
    color: var(--ink-secondary);
}

.filters-list {
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
}

.filter-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.9rem 1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.meta {
    font-size: var(--text-xs);
    color: var(--ink-muted);
}

.actions {
    display: flex;
    gap: 0.4rem;
}

.danger-text {
    color: var(--danger);
}

.muted {
    font-size: var(--text-sm);
    color: var(--ink-muted);
}
</style>
