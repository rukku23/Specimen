<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { apiRequest } from '../../api/client';
import { useBoardStore } from '../../stores/board';
import { useToastStore } from '../../stores/toast';
import {
    PRIORITY_META,
    TYPE_META,
    WORK_PRIORITIES,
    WORK_TYPES,
    formatShortDate,
} from '../../utils/workItems';
import CardDialog from '../../components/CardDialog.vue';
import { downloadCsv } from '../../utils/csv';

const route = useRoute();
const store = useBoardStore();
const toast = useToastStore();

const search = ref('');
const assigneeFilter = ref('');
const typeFilter = ref('');
const priorityFilter = ref('');
const statusFilter = ref('');
const groupBy = ref('none');
const sortKey = ref('id');
const sortDir = ref('desc');

const savedFilters = ref([]);
const savingFilter = ref(false);
const newFilterName = ref('');
const showSaveFilter = ref(false);

const createColumnId = ref(null);
const showCreateModal = ref(false);

const allColumns = [
    { key: 'type', label: 'Type' },
    { key: 'key', label: 'Key' },
    { key: 'title', label: 'Summary' },
    { key: 'assignee_name', label: 'Assignee' },
    { key: 'reporter_name', label: 'Reporter' },
    { key: 'priority', label: 'Priority' },
    { key: 'status', label: 'Status' },
    { key: 'resolution', label: 'Resolution' },
    { key: 'created_at', label: 'Created' },
    { key: 'updated_at', label: 'Updated' },
    { key: 'due_date', label: 'Due Date' },
];

const visibleCols = ref(allColumns.map((c) => c.key));

function applyRouteQuery() {
    if (route.query.status) statusFilter.value = String(route.query.status);
    if (route.query.type) typeFilter.value = String(route.query.type);
    if (route.query.priority) priorityFilter.value = String(route.query.priority);
    if (route.query.assignee) assigneeFilter.value = String(route.query.assignee);
}

watch(() => route.query, applyRouteQuery, { immediate: true });

const assignees = computed(() => {
    const set = new Set();
    for (const c of store.allCards) {
        if (c.assignee_name) set.add(c.assignee_name);
    }
    return [...set].sort();
});

const statuses = computed(() => (store.board?.columns || []).map((c) => c.name));

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase();
    const list = store.allCards.filter((card) => {
        if (q) {
            const hay = `${card.key} ${card.title} ${card.description || ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        if (assigneeFilter.value === 'Unassigned' && card.assignee_name) return false;
        if (assigneeFilter.value && assigneeFilter.value !== 'Unassigned' && card.assignee_name !== assigneeFilter.value) return false;
        if (typeFilter.value && card.type !== typeFilter.value) return false;
        if (priorityFilter.value && card.priority !== priorityFilter.value) return false;
        if (statusFilter.value && (card.status || card.column_name) !== statusFilter.value) return false;
        if (route.query.parent_id && Number(card.parent_id) !== Number(route.query.parent_id)) return false;
        return true;
    });

    return [...list].sort((a, b) => {
        const av = a[sortKey.value] ?? '';
        const bv = b[sortKey.value] ?? '';
        const cmp = typeof av === 'number' && typeof bv === 'number'
            ? av - bv
            : String(av).localeCompare(String(bv));
        return sortDir.value === 'asc' ? cmp : -cmp;
    });
});

const groupedRows = computed(() => {
    if (groupBy.value === 'none') {
        return [['All items', filteredRows.value]];
    }
    const groups = {};
    for (const row of filteredRows.value) {
        const key =
            groupBy.value === 'status'
                ? row.status || row.column_name
                : groupBy.value === 'assignee'
                  ? row.assignee_name || 'Unassigned'
                  : row[groupBy.value] || 'None';
        if (!groups[key]) groups[key] = [];
        groups[key].push(row);
    }
    return Object.entries(groups);
});

function toggleSort(key) {
    if (sortKey.value === key) {
        sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortKey.value = key;
        sortDir.value = 'asc';
    }
}

function toggleCol(key) {
    if (visibleCols.value.includes(key)) {
        if (visibleCols.value.length > 1) {
            visibleCols.value = visibleCols.value.filter((k) => k !== key);
        }
    } else {
        visibleCols.value = [...visibleCols.value, key];
    }
}

async function fetchSavedFilters() {
    if (!store.board) return;
    try {
        savedFilters.value = await apiRequest(`/saved-filters?board_id=${store.board.id}`);
    } catch {
        savedFilters.value = [];
    }
}

async function saveCurrentFilter() {
    if (!newFilterName.value.trim() || !store.board) return;
    savingFilter.value = true;
    try {
        const created = await apiRequest('/saved-filters', {
            method: 'POST',
            body: {
                name: newFilterName.value.trim(),
                board_id: store.board.id,
                query_json: {
                    search: search.value,
                    assignee: assigneeFilter.value,
                    type: typeFilter.value,
                    priority: priorityFilter.value,
                    status: statusFilter.value,
                },
            },
        });
        savedFilters.value.unshift(created);
        newFilterName.value = '';
        showSaveFilter.value = false;
        toast.success('Filter saved.');
    } catch (err) {
        toast.error(err.message);
    } finally {
        savingFilter.value = false;
    }
}

function applySavedFilter(f) {
    const q = f.query_json || {};
    search.value = q.search || '';
    assigneeFilter.value = q.assignee || '';
    typeFilter.value = q.type || '';
    priorityFilter.value = q.priority || '';
    statusFilter.value = q.status || '';
}

function openCreate() {
    createColumnId.value = store.board?.columns[0]?.id || null;
    if (!createColumnId.value) {
        toast.error('Add a column on the Board tab before creating a work item.');
        return;
    }
    showCreateModal.value = true;
}

function exportWorkCsv() {
    if (!filteredRows.value.length) {
        toast.info('No work items to export.');
        return;
    }
    const headers = ['Key', 'Type', 'Title', 'Status', 'Priority', 'Assignee', 'Due Date', 'Updated'];
    const rows = filteredRows.value.map((c) => [
        c.issue_key || `SP-${c.id}`,
        c.type || 'Bug',
        c.title,
        c.status || '',
        c.priority || 'Medium',
        c.assignee_name || '',
        c.due_date || '',
        c.updated_at || '',
    ]);
    downloadCsv(`${store.board.name.toLowerCase().replace(/[^a-z0-9]+/g, '-')}-work-items.csv`, headers, rows);
    toast.success('Work items exported to CSV.');
}

onMounted(fetchSavedFilters);
watch(() => store.board?.id, fetchSavedFilters);
</script>

<template>
    <div v-if="store.board" class="work-page">
        <div class="work-toolbar">
            <div class="work-filters">
                <input
                    v-model="search"
                    type="search"
                    class="input ctrl-search"
                    placeholder="Search work items…"
                    aria-label="Search work items"
                />
                <select v-model="assigneeFilter" class="input ctrl-select" aria-label="Filter by assignee">
                    <option value="">All assignees</option>
                    <option value="Unassigned">Unassigned</option>
                    <option v-for="a in assignees" :key="a" :value="a">{{ a }}</option>
                </select>
                <select v-model="typeFilter" class="input ctrl-select" aria-label="Filter by type">
                    <option value="">All types</option>
                    <option v-for="t in WORK_TYPES" :key="t" :value="t">{{ t }}</option>
                </select>
                <select v-model="priorityFilter" class="input ctrl-select" aria-label="Filter by priority">
                    <option value="">All priorities</option>
                    <option v-for="p in WORK_PRIORITIES" :key="p" :value="p">{{ p }}</option>
                </select>
                <select v-model="statusFilter" class="input ctrl-select" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    <option v-for="s in statuses" :key="s" :value="s">{{ s }}</option>
                </select>
                <select v-model="groupBy" class="input ctrl-select" aria-label="Group by">
                    <option value="none">Group: None</option>
                    <option value="status">Group: Status</option>
                    <option value="priority">Group: Priority</option>
                    <option value="type">Group: Type</option>
                    <option value="assignee">Group: Assignee</option>
                </select>
            </div>

            <div class="work-actions">
                <span class="result-count">
                    {{ filteredRows.length }} of {{ store.allCards.length }}
                </span>
                <button type="button" class="btn btn-sm" @click="exportWorkCsv">
                    Export CSV
                </button>
                <button type="button" class="btn btn-sm" @click="showSaveFilter = !showSaveFilter">
                    Save filter
                </button>
                <button type="button" class="btn btn-primary btn-sm" @click="openCreate">
                    Create work item
                </button>
            </div>
        </div>

        <div v-if="showSaveFilter" class="save-filter-bar">
            <input
                v-model="newFilterName"
                type="text"
                class="input"
                placeholder="Filter name (e.g. High priority bugs)…"
                style="max-width: 260px;"
            />
            <button type="button" class="btn btn-primary btn-sm" :disabled="savingFilter" @click="saveCurrentFilter">
                Save
            </button>
            <button type="button" class="btn btn-sm" @click="showSaveFilter = false">Cancel</button>
        </div>

        <div v-if="savedFilters.length > 0" class="saved-chips">
            <span class="chips-label">Saved filters:</span>
            <button
                v-for="f in savedFilters"
                :key="f.id"
                type="button"
                class="btn btn-sm"
                @click="applySavedFilter(f)"
            >
                {{ f.name }}
            </button>
        </div>

        <details class="col-vis-box">
            <summary>Column visibility ({{ visibleCols.length }}/{{ allColumns.length }})</summary>
            <div class="col-vis-checks">
                <label v-for="col in allColumns" :key="col.key" class="col-vis-item">
                    <input
                        type="checkbox"
                        :checked="visibleCols.includes(col.key)"
                        @change="toggleCol(col.key)"
                    />
                    <span>{{ col.label }}</span>
                </label>
            </div>
        </details>

        <div v-if="filteredRows.length === 0" class="empty-work">
            No work items match the current filters.
        </div>

        <div v-else class="table-scroll">
            <table class="work-table">
                <thead>
                    <tr>
                        <th v-for="col in allColumns.filter((c) => visibleCols.includes(c.key))" :key="col.key">
                            <button type="button" class="th-sort" @click="toggleSort(col.key)">
                                {{ col.label }}
                                <span v-if="sortKey === col.key">{{ sortDir === 'asc' ? '▲' : '▼' }}</span>
                            </button>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <template v-for="[groupName, rows] in groupedRows" :key="groupName">
                        <tr v-if="groupBy !== 'none'" class="group-row">
                            <td :colspan="visibleCols.length">
                                {{ groupName }} ({{ rows.length }})
                            </td>
                        </tr>
                        <tr
                            v-for="row in rows"
                            :key="row.id"
                            class="work-row"
                            tabindex="0"
                            @click="store.openCardDetail(row.id)"
                            @keydown.enter="store.openCardDetail(row.id)"
                        >
                            <td v-if="visibleCols.includes('type')">
                                <span
                                    class="type-tag"
                                    :style="{ color: TYPE_META[row.type]?.color, backgroundColor: TYPE_META[row.type]?.bg }"
                                >
                                    {{ row.type }}
                                </span>
                            </td>
                            <td v-if="visibleCols.includes('key')" class="mono-key">{{ row.key }}</td>
                            <td v-if="visibleCols.includes('title')" class="summary-cell">{{ row.title }}</td>
                            <td v-if="visibleCols.includes('assignee_name')">{{ row.assignee_name || 'Unassigned' }}</td>
                            <td v-if="visibleCols.includes('reporter_name')">{{ row.reporter_name || '—' }}</td>
                            <td v-if="visibleCols.includes('priority')">
                                <span :style="{ color: PRIORITY_META[row.priority]?.color, fontWeight: 600 }">
                                    {{ row.priority }}
                                </span>
                            </td>
                            <td v-if="visibleCols.includes('status')">
                                <span class="status-pill">{{ row.status || row.column_name }}</span>
                            </td>
                            <td v-if="visibleCols.includes('resolution')">{{ row.resolution || 'Unresolved' }}</td>
                            <td v-if="visibleCols.includes('created_at')">{{ formatShortDate(row.created_at) }}</td>
                            <td v-if="visibleCols.includes('updated_at')">{{ formatShortDate(row.updated_at) }}</td>
                            <td v-if="visibleCols.includes('due_date')">{{ formatShortDate(row.due_date) }}</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <CardDialog
            v-if="showCreateModal && createColumnId"
            :state="{ mode: 'create', columnId: createColumnId }"
            @close="showCreateModal = false"
        />
    </div>
</template>

<style scoped>
.work-page {
    padding: 1rem 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    min-width: 0;
}

.work-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.work-filters,
.work-actions {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
}

.ctrl-search {
    width: 190px;
    padding: 0.35rem 0.6rem;
}

.ctrl-select {
    width: auto;
    padding: 0.35rem 0.55rem;
    font-size: var(--text-xs);
}

.result-count {
    font-size: var(--text-xs);
    font-weight: 700;
    color: var(--ink-secondary);
}

.save-filter-bar,
.saved-chips {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.chips-label {
    font-size: var(--text-xs);
    font-weight: 700;
    color: var(--ink-muted);
}

.col-vis-box {
    font-size: var(--text-xs);
    color: var(--ink-secondary);
}

.col-vis-checks {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
    padding-top: 0.4rem;
}

.col-vis-item {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}

.empty-work {
    background: var(--bg-surface);
    border: 1px dashed var(--border-strong);
    border-radius: var(--radius);
    padding: 1.5rem;
    text-align: center;
    color: var(--ink-secondary);
    font-size: var(--text-sm);
}

.table-scroll {
    overflow-x: auto;
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
}

.work-table {
    width: 100%;
    border-collapse: collapse;
    font-size: var(--text-sm);
}

.work-table th,
.work-table td {
    padding: 0.55rem 0.7rem;
    border-bottom: 1px solid var(--border);
    text-align: left;
    white-space: nowrap;
}

.th-sort {
    background: transparent;
    border: none;
    padding: 0;
    font-weight: 700;
    font-size: var(--text-xs);
    color: var(--ink-secondary);
    cursor: pointer;
}

.group-row td {
    background: var(--bg-subtle);
    font-weight: 700;
    font-size: var(--text-xs);
    color: var(--ink);
}

.work-row {
    cursor: pointer;
}

.work-row:hover {
    background: var(--bg-canvas);
}

.mono-key {
    font-weight: 700;
    color: var(--accent);
    font-size: var(--text-xs);
}

.summary-cell {
    max-width: 280px;
    overflow: hidden;
    text-overflow: ellipsis;
    font-weight: 600;
}

.type-tag,
.status-pill {
    font-size: var(--text-xs);
    font-weight: 600;
    padding: 0.1rem 0.45rem;
    border-radius: 4px;
}

.status-pill {
    background: var(--bg-subtle);
    color: var(--ink);
}
</style>
