<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { apiRequest } from '../api/client';
import { useBoardsStore } from '../stores/boards';
import { useToastStore } from '../stores/toast';
import { PRIORITY_META, TYPE_META, formatRelativeTime } from '../utils/workItems';
import BoardTile from '../components/BoardTile.vue';
import BoardFormDialog from '../components/BoardFormDialog.vue';
import ConfirmDialog from '../components/ConfirmDialog.vue';

const router = useRouter();
const boardsStore = useBoardsStore();
const toast = useToastStore();

const overview = ref(null);
const loadingOverview = ref(true);

const searchQuery = ref('');
const formState = ref(null);
const formBusy = ref(false);
const formError = ref('');

const boardToDelete = ref(null);
const deleting = ref(false);

const filteredBoards = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return boardsStore.boards;
    return boardsStore.boards.filter((b) => b.name.toLowerCase().includes(q));
});

async function fetchOverview() {
    loadingOverview.value = true;
    try {
        overview.value = await apiRequest('/overview');
    } catch {
        overview.value = null;
    } finally {
        loadingOverview.value = false;
    }
}

function openCreate() {
    formError.value = '';
    formState.value = { mode: 'create' };
}

function openRename(board) {
    formError.value = '';
    formState.value = { mode: 'rename', board };
}

async function handleFormSubmit(name) {
    if (formBusy.value || !formState.value) return;
    formBusy.value = true;
    formError.value = '';

    try {
        if (formState.value.mode === 'create') {
            const created = await boardsStore.createBoard(name);
            formState.value = null;
            toast.success(`Board "${created.name}" created.`);
            router.push({ name: 'board', params: { id: created.id } });
        } else {
            await boardsStore.renameBoard(formState.value.board.id, name);
            formState.value = null;
            toast.success('Board renamed.');
        }
    } catch (err) {
        formError.value = err.errors?.name?.[0] || err.message;
    } finally {
        formBusy.value = false;
    }
}

async function confirmDeleteBoard() {
    if (!boardToDelete.value || deleting.value) return;
    deleting.value = true;
    const target = boardToDelete.value;

    try {
        await boardsStore.deleteBoard(target.id);
        boardToDelete.value = null;
        toast.success(`Deleted "${target.name}".`);
        fetchOverview();
    } catch (err) {
        toast.error(err.message);
        boardToDelete.value = null;
    } finally {
        deleting.value = false;
    }
}

onMounted(() => {
    boardsStore.fetchBoards({ withPreviews: true });
    fetchOverview();
});
</script>

<template>
    <div class="dashboard-page">
        <header class="dash-header">
            <div>
                <h1>Dashboard</h1>
                <p class="dash-sub">Overview of your boards and issues from live database records.</p>
            </div>
            <button type="button" class="btn btn-primary" @click="openCreate">
                Create Board
            </button>
        </header>

        <!-- Real DB overview metrics -->
        <section v-if="overview && !loadingOverview" class="overview-section" aria-label="Issue overview">
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-value">{{ overview.total_issues }}</div>
                    <div class="kpi-label">Total issues</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-value">{{ overview.open_issues }}</div>
                    <div class="kpi-label">Open issues</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-value">{{ overview.completed_issues }}</div>
                    <div class="kpi-label">Completed issues</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-value" :class="{ 'kpi-overdue': overview.overdue_issues > 0 }">
                        {{ overview.overdue_issues }}
                    </div>
                    <div class="kpi-label">Overdue issues</div>
                </div>
            </div>

            <div class="overview-panels">
                <div class="panel-card">
                    <h2 class="panel-title">By status</h2>
                    <p v-if="overview.by_status.length === 0" class="panel-empty">No issues yet.</p>
                    <div v-else class="bar-list">
                        <div v-for="s in overview.by_status" :key="s.name" class="bar-row">
                            <span class="bar-name">{{ s.name }}</span>
                            <div class="bar-track">
                                <div
                                    class="bar-fill"
                                    :style="{
                                        width: overview.total_issues ? `${(s.count / overview.total_issues) * 100}%` : '0%',
                                    }"
                                ></div>
                            </div>
                            <span class="bar-num">{{ s.count }}</span>
                        </div>
                    </div>
                </div>

                <div class="panel-card">
                    <h2 class="panel-title">By priority</h2>
                    <div class="bar-list">
                        <div v-for="p in overview.by_priority" :key="p.name" class="bar-row">
                            <span class="bar-name" :style="{ color: PRIORITY_META[p.name]?.color }">
                                {{ p.name }}
                            </span>
                            <div class="bar-track">
                                <div
                                    class="bar-fill"
                                    :style="{
                                        width: overview.total_issues ? `${(p.count / overview.total_issues) * 100}%` : '0%',
                                        backgroundColor: PRIORITY_META[p.name]?.color || 'var(--accent)',
                                    }"
                                ></div>
                            </div>
                            <span class="bar-num">{{ p.count }}</span>
                        </div>
                    </div>
                </div>

                <div class="panel-card panel-wide">
                    <h2 class="panel-title">Recently updated issues</h2>
                    <p v-if="overview.recently_updated.length === 0" class="panel-empty">
                        No issues updated yet.
                    </p>
                    <ul v-else class="recent-list">
                        <li v-for="item in overview.recently_updated" :key="item.id">
                            <RouterLink
                                :to="{ path: `/boards/${item.board_id}/board`, query: { item: String(item.id) } }"
                                class="recent-row"
                            >
                                <span
                                    class="recent-type"
                                    :style="{ color: TYPE_META[item.type]?.color, backgroundColor: TYPE_META[item.type]?.bg }"
                                >
                                    {{ item.type }}
                                </span>
                                <span class="recent-key">{{ item.key }}</span>
                                <span class="recent-title">{{ item.title }}</span>
                                <span class="recent-meta">{{ item.board_name }} · {{ item.status }}</span>
                                <span class="recent-time">{{ formatRelativeTime(item.updated_at) }}</span>
                            </RouterLink>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Boards section -->
        <div class="boards-section-head">
            <h2>My Boards</h2>
            <div v-if="boardsStore.boards.length > 0" class="dash-toolbar">
                <label for="board-search" class="sr-only">Search boards</label>
                <input
                    id="board-search"
                    v-model="searchQuery"
                    type="search"
                    class="input search-input"
                    placeholder="Search boards…"
                />
            </div>
        </div>

        <div v-if="boardsStore.error" class="banner-error" role="alert">
            <span>{{ boardsStore.error }}</span>
            <button type="button" class="btn btn-sm" @click="boardsStore.fetchBoards({ withPreviews: true })">
                Retry
            </button>
        </div>

        <div
            v-if="boardsStore.loading && boardsStore.boards.length === 0"
            class="tiles-grid"
            aria-busy="true"
            aria-label="Loading boards"
        >
            <div v-for="n in 3" :key="n" class="tile-skeleton">
                <div class="skel-line skel-title"></div>
                <div class="skel-box"></div>
                <div class="skel-line skel-meta"></div>
            </div>
        </div>

        <div v-else-if="boardsStore.boards.length === 0 && !boardsStore.error" class="empty-card">
            <h3>No boards yet</h3>
            <p>Create your first board to organize bug reports and track fixes.</p>
            <button type="button" class="btn btn-primary" @click="openCreate">
                Create Board
            </button>
        </div>

        <div v-else-if="filteredBoards.length === 0" class="empty-card">
            <h3>No matching boards</h3>
            <p>No boards matched "{{ searchQuery }}".</p>
            <button type="button" class="btn" @click="searchQuery = ''">Clear search</button>
        </div>

        <div v-else class="tiles-grid">
            <BoardTile
                v-for="board in filteredBoards"
                :key="board.id"
                :board="board"
                :preview="boardsStore.previews[board.id] || { status: 'loading', columns: [] }"
                @rename="openRename"
                @delete="boardToDelete = $event"
                @retry-preview="boardsStore.fetchPreview"
            />
        </div>

        <BoardFormDialog
            v-if="formState"
            :mode="formState.mode"
            :initial-name="formState.board?.name || ''"
            :busy="formBusy"
            :error="formError"
            @submit="handleFormSubmit"
            @close="formState = null"
        />

        <ConfirmDialog
            :open="Boolean(boardToDelete)"
            title="Delete board"
            :message="
                boardToDelete
                    ? `Delete '${boardToDelete.name}'? All columns and bug cards inside this board will be permanently removed.`
                    : ''
            "
            confirm-label="Delete board"
            :busy="deleting"
            @confirm="confirmDeleteBoard"
            @cancel="boardToDelete = null"
        />
    </div>
</template>

<style scoped>
.dashboard-page {
    padding: 1.5rem;
    max-width: 1200px;
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.dash-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.dash-sub {
    margin: 0.2rem 0 0;
    color: var(--ink-secondary);
    font-size: var(--text-sm);
}

.overview-section {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
}

.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 0.75rem;
}

.kpi-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.9rem 1rem;
}

.kpi-value {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--ink);
    line-height: 1.15;
}

.kpi-overdue {
    color: var(--danger);
}

.kpi-label {
    font-size: var(--text-xs);
    color: var(--ink-muted);
    margin-top: 0.2rem;
}

.overview-panels {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.85rem;
}

.panel-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.95rem 1rem;
}

.panel-wide {
    grid-column: span 2;
}

.panel-title {
    font-size: var(--text-sm);
    font-weight: 700;
    margin-bottom: 0.65rem;
}

.panel-empty {
    margin: 0;
    font-size: var(--text-xs);
    color: var(--ink-muted);
}

.bar-list {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
}

.bar-row {
    display: grid;
    grid-template-columns: 96px 1fr 28px;
    align-items: center;
    gap: 0.5rem;
    font-size: var(--text-xs);
}

.bar-name {
    font-weight: 600;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.bar-track {
    height: 7px;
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

.recent-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
}

.recent-row {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.45rem 0.4rem;
    border-bottom: 1px solid var(--bg-subtle);
    text-decoration: none;
    color: var(--ink);
    font-size: var(--text-xs);
    border-radius: 4px;
}

.recent-row:hover {
    background: var(--bg-canvas);
}

.recent-type {
    font-size: 0.68rem;
    font-weight: 700;
    padding: 0.08rem 0.35rem;
    border-radius: 4px;
    flex-shrink: 0;
}

.recent-key {
    font-weight: 700;
    color: var(--accent);
    flex-shrink: 0;
}

.recent-title {
    font-weight: 600;
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.recent-meta,
.recent-time {
    color: var(--ink-muted);
    flex-shrink: 0;
}

.boards-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.search-input {
    width: 240px;
    padding: 0.38rem 0.65rem;
    font-size: var(--text-sm);
}

.tiles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 340px));
    justify-content: start;
    gap: 1rem;
}

.empty-card {
    background: var(--bg-surface);
    border: 1px dashed var(--border-strong);
    border-radius: var(--radius-lg);
    padding: 1.75rem 1.5rem;
    max-width: 440px;
}

.empty-card p {
    margin: 0.35rem 0 1rem;
    color: var(--ink-secondary);
    font-size: var(--text-sm);
}

.tile-skeleton {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.skel-line {
    background: var(--bg-subtle);
    border-radius: 4px;
    height: 14px;
}

.skel-title {
    width: 60%;
    height: 18px;
}

.skel-box {
    height: 76px;
    background: var(--bg-subtle);
    border-radius: var(--radius-sm);
}

.skel-meta {
    width: 45%;
}

@media (max-width: 780px) {
    .overview-panels {
        grid-template-columns: 1fr;
    }

    .panel-wide {
        grid-column: span 1;
    }

    .recent-meta {
        display: none;
    }
}

@media (max-width: 640px) {
    .dashboard-page {
        padding: 1rem;
    }

    .tiles-grid {
        grid-template-columns: 1fr;
    }
}
</style>
