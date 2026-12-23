<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { apiRequest } from '../../api/client';
import { useBoardStore } from '../../stores/board';
import { formatRelativeTime } from '../../utils/workItems';

const router = useRouter();
const store = useBoardStore();

const summary = ref(null);
const loading = ref(true);
const error = ref('');
const noticeDismissed = ref(false);

const dismissKey = computed(() => `specimen_summary_notice_${store.board?.id}`);

async function fetchSummary() {
    if (!store.board) return;
    loading.value = true;
    error.value = '';
    noticeDismissed.value = localStorage.getItem(dismissKey.value) === '1';

    try {
        summary.value = await apiRequest(`/boards/${store.board.id}/summary`);
    } catch (err) {
        error.value = err.message || 'Could not load summary.';
    } finally {
        loading.value = false;
    }
}

function dismissNotice() {
    noticeDismissed.value = true;
    localStorage.setItem(dismissKey.value, '1');
}

function openFilteredWork(query = {}) {
    router.push({ path: `/boards/${store.board.id}/work`, query });
}

onMounted(fetchSummary);
watch(() => store.board?.id, fetchSummary);
</script>

<template>
    <div v-if="store.board" class="summary-page">
        <div v-if="!noticeDismissed" class="reports-notice">
            <span>Customize your Reports view to suit your space.</span>
            <div class="notice-actions">
                <RouterLink :to="`/boards/${store.board.id}/reports`" class="btn btn-primary btn-sm">
                    Take me to Reports
                </RouterLink>
                <button type="button" class="btn btn-sm" @click="dismissNotice">Dismiss</button>
            </div>
        </div>

        <div v-if="loading" class="state-box">Loading summary…</div>
        <div v-else-if="error" class="banner-error">{{ error }}</div>

        <template v-else-if="summary">
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-value">{{ summary.completed_last_7_days }}</div>
                    <div class="kpi-label">Completed in the last 7 days</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-value">{{ summary.updated_last_7_days }}</div>
                    <div class="kpi-label">Updated in the last 7 days</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-value">{{ summary.created_last_7_days }}</div>
                    <div class="kpi-label">Created in the last 7 days</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-value">{{ summary.due_next_7_days }}</div>
                    <div class="kpi-label">Due in the next 7 days</div>
                </div>
            </div>

            <div class="widgets-grid">
                <section class="widget-card">
                    <div class="widget-head">
                        <h2>Status overview ({{ summary.total_items }} total)</h2>
                        <button type="button" class="btn btn-sm btn-ghost" @click="openFilteredWork()">
                            View all work items
                        </button>
                    </div>
                    <p v-if="summary.status_overview.length === 0" class="widget-empty">No columns yet.</p>
                    <div v-else class="bar-list">
                        <button
                            v-for="s in summary.status_overview"
                            :key="s.column_id"
                            type="button"
                            class="bar-row"
                            @click="openFilteredWork({ status: s.name })"
                        >
                            <span class="bar-name">{{ s.name }}</span>
                            <div class="bar-track">
                                <div
                                    class="bar-fill"
                                    :style="{
                                        width: summary.total_items ? `${(s.count / summary.total_items) * 100}%` : '0%',
                                    }"
                                ></div>
                            </div>
                            <span class="bar-count">{{ s.count }}</span>
                        </button>
                    </div>
                </section>

                <section class="widget-card">
                    <div class="widget-head">
                        <h2>Recent activity</h2>
                    </div>
                    <p v-if="summary.recent_activity.length === 0" class="widget-empty">
                        No activity recorded yet.
                    </p>
                    <ul v-else class="activity-list">
                        <li v-for="act in summary.recent_activity" :key="act.id" class="activity-row">
                            <span class="act-text">
                                <strong>{{ act.actor_name }}</strong> — {{ act.summary }}
                            </span>
                            <span class="act-time">{{ formatRelativeTime(act.created_at) }}</span>
                        </li>
                    </ul>
                </section>

                <section class="widget-card">
                    <div class="widget-head">
                        <h2>Priority breakdown</h2>
                    </div>
                    <div class="bar-list">
                        <button
                            v-for="p in summary.priority_breakdown"
                            :key="p.priority"
                            type="button"
                            class="bar-row"
                            @click="openFilteredWork({ priority: p.priority })"
                        >
                            <span class="bar-name">{{ p.priority }}</span>
                            <div class="bar-track">
                                <div
                                    class="bar-fill"
                                    :style="{
                                        width: summary.total_items ? `${(p.count / summary.total_items) * 100}%` : '0%',
                                    }"
                                ></div>
                            </div>
                            <span class="bar-count">{{ p.count }}</span>
                        </button>
                    </div>
                </section>

                <section class="widget-card">
                    <div class="widget-head">
                        <h2>Types of work</h2>
                    </div>
                    <div class="bar-list">
                        <button
                            v-for="t in summary.type_breakdown"
                            :key="t.type"
                            type="button"
                            class="bar-row"
                            @click="openFilteredWork({ type: t.type })"
                        >
                            <span class="bar-name">{{ t.type }}</span>
                            <div class="bar-track">
                                <div class="bar-fill" :style="{ width: `${t.percent}%` }"></div>
                            </div>
                            <span class="bar-count">{{ t.count }} ({{ t.percent }}%)</span>
                        </button>
                    </div>
                </section>

                <section class="widget-card">
                    <div class="widget-head">
                        <h2>Team workload</h2>
                    </div>
                    <p v-if="summary.team_workload.length === 0" class="widget-empty">No work items yet.</p>
                    <div v-else class="bar-list">
                        <button
                            v-for="w in summary.team_workload"
                            :key="w.assignee"
                            type="button"
                            class="bar-row"
                            @click="openFilteredWork({ assignee: w.assignee })"
                        >
                            <span class="bar-name">{{ w.assignee }}</span>
                            <div class="bar-track">
                                <div
                                    class="bar-fill"
                                    :style="{
                                        width: summary.total_items ? `${(w.count / summary.total_items) * 100}%` : '0%',
                                    }"
                                ></div>
                            </div>
                            <span class="bar-count">{{ w.count }}</span>
                        </button>
                    </div>
                </section>

                <section class="widget-card">
                    <div class="widget-head">
                        <h2>Epic progress</h2>
                    </div>
                    <p v-if="summary.epic_progress.length === 0" class="widget-empty">
                        No Epics in this space yet.
                    </p>
                    <div v-else class="bar-list">
                        <button
                            v-for="e in summary.epic_progress"
                            :key="e.id"
                            type="button"
                            class="bar-row"
                            @click="openFilteredWork({ parent_id: String(e.id) })"
                        >
                            <span class="bar-name">{{ e.key }} {{ e.title }}</span>
                            <div class="bar-track">
                                <div class="bar-fill" :style="{ width: `${e.percent}%` }"></div>
                            </div>
                            <span class="bar-count">{{ e.completed_children }}/{{ e.total_children }}</span>
                        </button>
                    </div>
                </section>
            </div>
        </template>
    </div>
</template>

<style scoped>
.summary-page {
    padding: 1.15rem 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    max-width: 1200px;
}

.reports-notice {
    background: var(--accent-soft);
    border: 1px solid #C7D2FE;
    border-radius: var(--radius);
    padding: 0.7rem 0.9rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    font-size: var(--text-sm);
    font-weight: 600;
    flex-wrap: wrap;
}

.notice-actions {
    display: flex;
    gap: 0.45rem;
}

.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 0.85rem;
}

.kpi-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1rem;
}

.kpi-value {
    font-size: var(--text-lg);
    font-weight: 700;
    color: var(--ink);
}

.kpi-label {
    font-size: var(--text-xs);
    color: var(--ink-secondary);
    margin-top: 0.2rem;
}

.widgets-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 1rem;
}

.widget-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.widget-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}

.widget-empty {
    margin: 0;
    font-size: var(--text-sm);
    color: var(--ink-muted);
}

.bar-list {
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
}

.bar-row {
    display: grid;
    grid-template-columns: 115px 1fr auto;
    align-items: center;
    gap: 0.5rem;
    background: transparent;
    border: none;
    padding: 0.2rem 0.25rem;
    border-radius: 4px;
    cursor: pointer;
    text-align: left;
    font-size: var(--text-xs);
}

.bar-row:hover {
    background: var(--bg-canvas);
}

.bar-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-weight: 600;
}

.bar-track {
    height: 8px;
    background: var(--bg-subtle);
    border-radius: 999px;
    overflow: hidden;
}

.bar-fill {
    height: 100%;
    background: var(--accent);
    border-radius: 999px;
}

.bar-count {
    color: var(--ink-secondary);
    font-weight: 600;
}

.activity-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
    max-height: 220px;
    overflow-y: auto;
}

.activity-row {
    display: flex;
    justify-content: space-between;
    gap: 0.5rem;
    font-size: var(--text-xs);
    padding-bottom: 0.35rem;
    border-bottom: 1px solid var(--bg-subtle);
}

.act-time {
    color: var(--ink-muted);
    flex-shrink: 0;
}
</style>
