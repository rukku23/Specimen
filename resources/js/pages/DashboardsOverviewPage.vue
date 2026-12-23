<script setup>
import { useBoardsStore } from '../stores/boards';

const boardsStore = useBoardsStore();
</script>

<template>
    <div class="page-wrap">
        <h1>Dashboards</h1>
        <p class="page-sub">Open the customizable Project and team overview dashboard for any space.</p>

        <div v-if="boardsStore.boards.length === 0" class="empty-box">
            No spaces yet. Create a board from the Dashboard first.
        </div>
        <div v-else class="dash-list">
            <article v-for="b in boardsStore.boards" :key="b.id" class="dash-card">
                <div>
                    <h3>{{ b.name }} — Project and team overview</h3>
                    <span class="meta">Customizable widgets, trends, cycle time, and epic progress</span>
                </div>
                <RouterLink :to="`/boards/${b.id}/reports`" class="btn btn-primary btn-sm">
                    Open Reports
                </RouterLink>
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

.dash-list {
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
}

.dash-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.95rem 1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.meta {
    font-size: var(--text-xs);
    color: var(--ink-muted);
}
</style>
