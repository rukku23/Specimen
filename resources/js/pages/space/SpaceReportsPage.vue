<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { apiRequest } from '../../api/client';
import { useBoardStore } from '../../stores/board';
import { useToastStore } from '../../stores/toast';
import { WORK_PRIORITIES, WORK_TYPES } from '../../utils/workItems';
import { downloadCsv } from '../../utils/csv';
import EChartCard from '../../components/EChartCard.vue';

const store = useBoardStore();
const toast = useToastStore();

const DEFAULT_WIDGETS = [
    { id: 'kpis', title: 'Overview counts', span: 2, visible: true },
    { id: 'status', title: 'Work items by status', span: 1, visible: true },
    { id: 'type', title: 'Work items by type', span: 1, visible: true },
    { id: 'priority', title: 'Work items by priority', span: 1, visible: true },
    { id: 'assignee', title: 'Team workload', span: 1, visible: true },
    { id: 'trends', title: 'Creation & completion trends', span: 2, visible: true },
    { id: 'cycle', title: 'Cycle time & lead time', span: 1, visible: true },
    { id: 'health', title: 'Overdue, reopened & open bugs', span: 1, visible: true },
    { id: 'epics', title: 'Epic progress', span: 1, visible: true },
    { id: 'table', title: 'Work item details', span: 2, visible: true },
];

const report = ref(null);
const loading = ref(true);
const error = ref('');

const dateRange = ref('14');
const typeFilter = ref('');
const priorityFilter = ref('');
const assigneeFilter = ref('');

const editing = ref(false);
const savingLayout = ref(false);
const widgets = ref(JSON.parse(JSON.stringify(DEFAULT_WIDGETS)));

const visibleWidgets = computed(() => widgets.value.filter((w) => w.visible));
const hiddenWidgets = computed(() => widgets.value.filter((w) => !w.visible));

const assignees = computed(() => {
    const set = new Set();
    for (const c of store.allCards) {
        if (c.assignee_name) set.add(c.assignee_name);
    }
    return [...set].sort();
});

const maxTrend = computed(() => {
    if (!report.value?.trends?.length) return 1;
    return Math.max(
        1,
        ...report.value.trends.map((t) => Math.max(t.created, t.completed))
    );
});

async function fetchLayout() {
    if (!store.board) return;
    try {
        const res = await apiRequest(`/boards/${store.board.id}/dashboard-layout`);
        if (res.layout && Array.isArray(res.layout.widgets)) {
            widgets.value = res.layout.widgets;
            if (res.layout.dateRange) dateRange.value = String(res.layout.dateRange);
            if (res.layout.typeFilter !== undefined) typeFilter.value = res.layout.typeFilter;
            if (res.layout.priorityFilter !== undefined) priorityFilter.value = res.layout.priorityFilter;
            if (res.layout.assigneeFilter !== undefined) assigneeFilter.value = res.layout.assigneeFilter;
        }
    } catch {
        // Keep defaults
    }
}

async function fetchReports() {
    if (!store.board) return;
    loading.value = true;
    error.value = '';
    const params = new URLSearchParams();
    if (dateRange.value) params.set('days', dateRange.value);
    if (typeFilter.value) params.set('type', typeFilter.value);
    if (priorityFilter.value) params.set('priority', priorityFilter.value);
    if (assigneeFilter.value) params.set('assignee', assigneeFilter.value);

    try {
        report.value = await apiRequest(`/boards/${store.board.id}/reports?${params.toString()}`);
    } catch (err) {
        error.value = err.message || 'Could not load reports.';
    } finally {
        loading.value = false;
    }
}

function moveWidget(idx, delta) {
    const target = idx + delta;
    if (target < 0 || target >= widgets.value.length) return;
    const list = [...widgets.value];
    const [item] = list.splice(idx, 1);
    list.splice(target, 0, item);
    widgets.value = list;
}

function toggleSpan(widget) {
    widget.span = widget.span === 2 ? 1 : 2;
}

function removeWidget(widget) {
    widget.visible = false;
}

function addWidget(widget) {
    widget.visible = true;
}

async function saveLayout() {
    if (!store.board) return;
    savingLayout.value = true;
    try {
        await apiRequest(`/boards/${store.board.id}/dashboard-layout`, {
            method: 'PUT',
            body: {
                layout: {
                    widgets: widgets.value,
                    dateRange: dateRange.value,
                    typeFilter: typeFilter.value,
                    priorityFilter: priorityFilter.value,
                    assigneeFilter: assigneeFilter.value,
                },
            },
        });
        editing.value = false;
        toast.success('Dashboard layout saved.');
    } catch (err) {
        toast.error(err.message || 'Could not save dashboard layout.');
    } finally {
        savingLayout.value = false;
    }
}

function resetLayout() {
    widgets.value = JSON.parse(JSON.stringify(DEFAULT_WIDGETS));
    dateRange.value = '14';
    typeFilter.value = '';
    priorityFilter.value = '';
    assigneeFilter.value = '';
    fetchReports();
}

onMounted(async () => {
    await fetchLayout();
    await fetchReports();
});

watch(
    () => store.board?.id,
    async () => {
        await fetchLayout();
        await fetchReports();
    }
);

function exportCsv() {
    if (!report.value?.items?.length) {
        toast.info('No report items to export.');
        return;
    }
    const headers = ['Key', 'Title', 'Type', 'Priority', 'Status', 'Assignee', 'Due Date', 'Completed At'];
    const rows = report.value.items.map((item) => [
        item.issue_key || `SP-${item.id}`,
        item.title,
        item.type || 'Bug',
        item.priority || 'Medium',
        item.status || '',
        item.assignee_name || '',
        item.due_date || '',
        item.completed_at || '',
    ]);
    downloadCsv(`${store.board.name.toLowerCase().replace(/[^a-z0-9]+/g, '-')}-report.csv`, headers, rows);
    toast.success('Report exported to CSV.');
}

watch([dateRange, typeFilter, priorityFilter, assigneeFilter], fetchReports);
</script>

<template>
    <div v-if="store.board" class="reports-page">
        <header class="reports-header">
            <div>
                <h2>Project and team overview</h2>
                <p class="reports-sub">Real metrics calculated from work items in {{ store.board.name }}.</p>
            </div>

            <div class="header-actions">
                <button type="button" class="btn btn-sm" :disabled="loading || !report?.items?.length" @click="exportCsv">
                    Export CSV
                </button>
                <template v-if="editing">
                    <button type="button" class="btn btn-sm" @click="resetLayout">Reset defaults</button>
                    <button type="button" class="btn btn-sm" @click="editing = false">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm" :disabled="savingLayout" @click="saveLayout">
                        {{ savingLayout ? 'Saving…' : 'Save layout' }}
                    </button>
                </template>
                <button v-else type="button" class="btn btn-sm" @click="editing = true">
                    Edit dashboard
                </button>
            </div>
        </header>

        <div class="filters-bar">
            <select v-model="dateRange" class="input ctrl-select" aria-label="Date range">
                <option value="7">Last 7 days</option>
                <option value="14">Last 14 days</option>
                <option value="30">Last 30 days</option>
                <option value="all">All time</option>
            </select>

            <select v-model="typeFilter" class="input ctrl-select" aria-label="Filter by type">
                <option value="">All types</option>
                <option v-for="t in WORK_TYPES" :key="t" :value="t">{{ t }}</option>
            </select>

            <select v-model="priorityFilter" class="input ctrl-select" aria-label="Filter by priority">
                <option value="">All priorities</option>
                <option v-for="p in WORK_PRIORITIES" :key="p" :value="p">{{ p }}</option>
            </select>

            <select v-model="assigneeFilter" class="input ctrl-select" aria-label="Filter by assignee">
                <option value="">All assignees</option>
                <option value="Unassigned">Unassigned</option>
                <option v-for="a in assignees" :key="a" :value="a">{{ a }}</option>
            </select>
        </div>

        <div v-if="editing && hiddenWidgets.length > 0" class="add-widgets-bar">
            <span class="add-label">Add removed widgets:</span>
            <button
                v-for="w in hiddenWidgets"
                :key="w.id"
                type="button"
                class="btn btn-sm"
                @click="addWidget(w)"
            >
                + {{ w.title }}
            </button>
        </div>

        <div v-if="loading" class="state-box">Loading reports…</div>
        <div v-else-if="error" class="banner-error">{{ error }}</div>

        <div v-else-if="report" class="widgets-grid">
            <section
                v-for="w in visibleWidgets"
                :key="w.id"
                class="widget-card"
                :class="{ 'span-2': w.span === 2 }"
            >
                <div class="widget-head">
                    <h3>{{ w.title }}</h3>
                    <div v-if="editing" class="widget-edit-controls">
                        <button
                            type="button"
                            class="btn btn-sm btn-ghost btn-icon"
                            title="Move up"
                            @click="moveWidget(widgets.indexOf(w), -1)"
                        >
                            &uarr;
                        </button>
                        <button
                            type="button"
                            class="btn btn-sm btn-ghost btn-icon"
                            title="Move down"
                            @click="moveWidget(widgets.indexOf(w), 1)"
                        >
                            &darr;
                        </button>
                        <button type="button" class="btn btn-sm btn-ghost" @click="toggleSpan(w)">
                            {{ w.span === 2 ? 'Half width' : 'Full width' }}
                        </button>
                        <button type="button" class="btn btn-sm btn-ghost danger-text" @click="removeWidget(w)">
                            Remove
                        </button>
                    </div>
                </div>

                <!-- KPIs -->
                <div v-if="w.id === 'kpis'" class="kpi-row">
                    <div class="kpi-tile">
                        <div class="kpi-num">{{ report.completed_count }}</div>
                        <div class="kpi-lbl">Completed</div>
                    </div>
                    <div class="kpi-tile">
                        <div class="kpi-num">{{ report.updated_count }}</div>
                        <div class="kpi-lbl">Updated (7d)</div>
                    </div>
                    <div class="kpi-tile">
                        <div class="kpi-num">{{ report.created_count }}</div>
                        <div class="kpi-lbl">Created (7d)</div>
                    </div>
                    <div class="kpi-tile">
                        <div class="kpi-num">{{ report.due_soon_count }}</div>
                        <div class="kpi-lbl">Due soon (7d)</div>
                    </div>
                </div>

                <!-- Status / Type / Priority / Assignee bars -->
                <div v-else-if="['status', 'type', 'priority', 'assignee'].includes(w.id)" class="bar-list">
                    <div
                        v-for="row in report[`by_${w.id}`]"
                        :key="row.name"
                        class="bar-row"
                    >
                        <span class="bar-label">{{ row.name }}</span>
                        <div class="bar-track">
                            <div
                                class="bar-fill"
                                :style="{
                                    width: report.total_items > 0 ? `${(row.count / report.total_items) * 100}%` : '0%',
                                }"
                            ></div>
                        </div>
                        <span class="bar-num">{{ row.count }}</span>
                    </div>
                    <p v-if="report[`by_${w.id}`].length === 0" class="no-data">No data available.</p>
                </div>

                <!-- Trends -->
                <div v-else-if="w.id === 'trends'" class="trends-wrap">
                    <div class="trends-legend">
                        <span><i class="dot dot-created"></i> Created</span>
                        <span><i class="dot dot-completed"></i> Completed</span>
                    </div>
                    <div class="trends-chart">
                        <div v-for="t in report.trends" :key="t.date" class="trend-col" :title="`${t.date}: ${t.created} created, ${t.completed} completed`">
                            <div class="trend-bars">
                                <div
                                    class="trend-bar created"
                                    :style="{ height: `${(t.created / maxTrend) * 100}%` }"
                                ></div>
                                <div
                                    class="trend-bar completed"
                                    :style="{ height: `${(t.completed / maxTrend) * 100}%` }"
                                ></div>
                            </div>
                            <span class="trend-lbl">{{ t.date.slice(5) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Cycle / Lead Time -->
                <div v-else-if="w.id === 'cycle'" class="metric-detail">
                    <template v-if="report.cycle_time_hours !== null">
                        <div class="kpi-row">
                            <div class="kpi-tile">
                                <div class="kpi-num">{{ report.cycle_time_hours }}h</div>
                                <div class="kpi-lbl">Cycle time</div>
                            </div>
                            <div class="kpi-tile">
                                <div class="kpi-num">{{ report.lead_time_hours }}h</div>
                                <div class="kpi-lbl">Lead time</div>
                            </div>
                        </div>
                    </template>
                    <p v-else class="no-data">
                        No data available. Move at least one item to a Done/Completed column to calculate cycle and lead time.
                    </p>
                    <p class="definition-note">{{ report.cycle_time_definition }}</p>
                </div>

                <!-- Health -->
                <div v-else-if="w.id === 'health'" class="kpi-row">
                    <div class="kpi-tile">
                        <div class="kpi-num">{{ report.overdue_count }}</div>
                        <div class="kpi-lbl">Overdue</div>
                    </div>
                    <div class="kpi-tile">
                        <div class="kpi-num">{{ report.reopened_count }}</div>
                        <div class="kpi-lbl">Reopened</div>
                    </div>
                    <div class="kpi-tile">
                        <div class="kpi-num">{{ report.open_bugs_count }}</div>
                        <div class="kpi-lbl">Open bugs</div>
                    </div>
                </div>

                <!-- Epics -->
                <div v-else-if="w.id === 'epics'" class="bar-list">
                    <p v-if="report.epic_progress.length === 0" class="no-data">
                        No data available. Create an Epic and link child items to track progress.
                    </p>
                    <div v-for="e in report.epic_progress" :key="e.id" class="bar-row">
                        <span class="bar-label">{{ e.key }} {{ e.title }}</span>
                        <div class="bar-track">
                            <div class="bar-fill" :style="{ width: `${e.percent}%` }"></div>
                        </div>
                        <span class="bar-num">{{ e.completed_children }}/{{ e.total_children }}</span>
                    </div>
                </div>

                <!-- Table -->
                <div v-else-if="w.id === 'table'" class="mini-table-wrap">
                    <p v-if="report.items.length === 0" class="no-data">No matching items.</p>
                    <table v-else class="report-table">
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Assignee</th>
                                <th>Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="item in report.items"
                                :key="item.id"
                                @click="store.openCardDetail(item.id)"
                            >
                                <td class="key-cell">{{ item.key }}</td>
                                <td>{{ item.title }}</td>
                                <td>{{ item.type }}</td>
                                <td>{{ item.priority }}</td>
                                <td>{{ item.status }}</td>
                                <td>{{ item.assignee_name || 'Unassigned' }}</td>
                                <td>{{ item.due_date || '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</template>

<style scoped>
.reports-page {
    padding: 1.15rem 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    max-width: 1260px;
}

.reports-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.reports-sub {
    margin: 0.2rem 0 0;
    font-size: var(--text-sm);
    color: var(--ink-secondary);
}

.header-actions,
.filters-bar,
.add-widgets-bar {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.ctrl-select {
    width: auto;
    padding: 0.35rem 0.6rem;
    font-size: var(--text-xs);
}

.add-widgets-bar {
    background: var(--bg-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 0.55rem 0.75rem;
}

.add-label {
    font-size: var(--text-xs);
    font-weight: 700;
    color: var(--ink-secondary);
}

.widgets-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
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
    min-width: 0;
}

.span-2 {
    grid-column: span 2;
}

.widget-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.widget-edit-controls {
    display: flex;
    align-items: center;
    gap: 0.2rem;
}

.danger-text {
    color: var(--danger);
}

.kpi-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
    gap: 0.65rem;
}

.kpi-tile {
    background: var(--bg-canvas);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 0.75rem;
}

.kpi-num {
    font-size: var(--text-lg);
    font-weight: 700;
}

.kpi-lbl {
    font-size: var(--text-xs);
    color: var(--ink-muted);
}

.bar-list {
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
}

.bar-row {
    display: grid;
    grid-template-columns: 110px 1fr 32px;
    align-items: center;
    gap: 0.5rem;
    font-size: var(--text-xs);
}

.bar-label {
    font-weight: 600;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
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

.bar-num {
    text-align: right;
    font-weight: 700;
    color: var(--ink-secondary);
}

.trends-legend {
    display: flex;
    gap: 1rem;
    font-size: var(--text-xs);
    color: var(--ink-secondary);
    margin-bottom: 0.5rem;
}

.dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-right: 0.25rem;
}

.dot-created,
.trend-bar.created {
    background: var(--accent);
}

.dot-completed,
.trend-bar.completed {
    background: var(--success);
}

.trends-chart {
    display: flex;
    align-items: flex-end;
    gap: 0.35rem;
    height: 120px;
    overflow-x: auto;
    padding-bottom: 0.25rem;
}

.trend-col {
    flex: 1;
    min-width: 28px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    align-items: center;
    gap: 0.25rem;
}

.trend-bars {
    width: 100%;
    flex: 1;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    gap: 2px;
}

.trend-bar {
    width: 8px;
    min-height: 2px;
    border-radius: 2px 2px 0 0;
}

.trend-lbl {
    font-size: 0.65rem;
    color: var(--ink-muted);
}

.no-data,
.definition-note {
    margin: 0;
    font-size: var(--text-xs);
    color: var(--ink-muted);
}

.mini-table-wrap {
    overflow-x: auto;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
    font-size: var(--text-xs);
}

.report-table th,
.report-table td {
    padding: 0.45rem 0.6rem;
    border-bottom: 1px solid var(--border);
    text-align: left;
    white-space: nowrap;
}

.report-table tbody tr {
    cursor: pointer;
}

.report-table tbody tr:hover {
    background: var(--bg-canvas);
}

.key-cell {
    font-weight: 700;
    color: var(--accent);
}

@media (max-width: 900px) {
    .widgets-grid {
        grid-template-columns: 1fr;
    }

    .span-2 {
        grid-column: span 1;
    }
}
</style>
