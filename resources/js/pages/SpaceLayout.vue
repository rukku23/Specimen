<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useBoardStore } from '../stores/board';
import { useBoardsStore } from '../stores/boards';
import { useToastStore } from '../stores/toast';
import BoardFormDialog from '../components/BoardFormDialog.vue';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import WorkItemDetailDrawer from '../components/WorkItemDetailDrawer.vue';

const route = useRoute();
const router = useRouter();
const store = useBoardStore();
const boardsStore = useBoardsStore();
const toast = useToastStore();

const menuOpen = ref(false);
const renaming = ref(false);
const renameBusy = ref(false);
const renameError = ref('');
const confirmingDelete = ref(false);
const deleting = ref(false);

const boardId = computed(() => Number(route.params.id));

const tabs = computed(() => [
    { label: 'Summary', to: `/boards/${boardId.value}/summary`, name: 'space-summary' },
    { label: 'Work', to: `/boards/${boardId.value}/work`, name: 'space-work' },
    { label: 'Board', to: `/boards/${boardId.value}/board`, name: 'space-board' },
    { label: 'Development', to: `/boards/${boardId.value}/development`, name: 'space-development' },
    { label: 'Forms', to: `/boards/${boardId.value}/forms`, name: 'space-forms' },
    { label: 'Timeline', to: `/boards/${boardId.value}/timeline`, name: 'space-timeline' },
    { label: 'Reports', to: `/boards/${boardId.value}/reports`, name: 'space-reports' },
]);

function loadSpace() {
    boardsStore.recordRecent(boardId.value);
    store.loadBoard(boardId.value);
    if (route.query.item) {
        store.openCardDetail(Number(route.query.item));
    }
}

onMounted(loadSpace);
watch(() => route.params.id, loadSpace);

async function handleRename(newName) {
    renameBusy.value = true;
    renameError.value = '';
    try {
        await store.renameBoard(newName);
        const item = boardsStore.boards.find((b) => b.id === store.board.id);
        if (item) item.name = store.board.name;
        renaming.value = false;
    } catch (err) {
        renameError.value = err.errors?.name?.[0] || err.message;
    } finally {
        renameBusy.value = false;
    }
}

async function handleDeleteSpace() {
    if (!store.board || deleting.value) return;
    deleting.value = true;
    try {
        const name = store.board.name;
        await boardsStore.deleteBoard(store.board.id);
        confirmingDelete.value = false;
        toast.success(`Deleted "${name}".`);
        router.push('/');
    } catch (err) {
        toast.error(err.message);
        confirmingDelete.value = false;
    } finally {
        deleting.value = false;
    }
}
</script>

<template>
    <div class="space-shell">
        <div v-if="store.loading && !store.board" class="space-state">
            <p>Loading space…</p>
        </div>

        <div v-else-if="store.notFound" class="space-state">
            <h1>Space not found</h1>
            <p>This space does not exist or belongs to another account.</p>
            <RouterLink to="/" class="btn btn-primary">&larr; Back to Dashboard</RouterLink>
        </div>

        <template v-else-if="store.board">
            <header class="space-header">
                <div class="space-title-row">
                    <div class="space-identity">
                        <span class="space-icon">{{ store.board.key_prefix || 'SP' }}</span>
                        <h1 class="space-name">{{ store.board.name }}</h1>
                        <button
                            type="button"
                            class="btn btn-sm btn-ghost"
                            :aria-label="store.board.is_starred ? 'Unstar space' : 'Star space'"
                            @click="boardsStore.toggleStar(store.board.id).then((v) => (store.board.is_starred = v))"
                        >
                            {{ store.board.is_starred ? '&#9733;' : '&#9734;' }}
                        </button>
                    </div>

                    <div class="menu-wrap">
                        <button
                            type="button"
                            class="btn btn-sm btn-ghost btn-icon"
                            aria-label="Space actions"
                            :aria-expanded="menuOpen"
                            @click="menuOpen = !menuOpen"
                        >
                            &#8943;
                        </button>
                        <div v-if="menuOpen" class="menu-list" role="menu">
                            <button
                                type="button"
                                class="menu-item"
                                role="menuitem"
                                @click="menuOpen = false; renaming = true"
                            >
                                Rename space
                            </button>
                            <button
                                type="button"
                                class="menu-item menu-item-danger"
                                role="menuitem"
                                @click="menuOpen = false; confirmingDelete = true"
                            >
                                Delete space
                            </button>
                        </div>
                    </div>
                </div>

                <nav class="space-tabs" aria-label="Space sections">
                    <RouterLink
                        v-for="tab in tabs"
                        :key="tab.name"
                        :to="tab.to"
                        class="space-tab"
                        :class="{ 'space-tab-active': route.name === tab.name }"
                    >
                        <svg v-if="tab.name === 'space-summary'" class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 8v4l2.5 2.5" />
                        </svg>
                        <svg v-else-if="tab.name === 'space-work'" class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M8 6h13M8 12h13M8 18h13" />
                            <path d="M3 6h.01M3 12h.01M3 18h.01" />
                        </svg>
                        <svg v-else-if="tab.name === 'space-board'" class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="5" height="16" rx="1" />
                            <rect x="9.5" y="4" width="5" height="11" rx="1" />
                            <rect x="16" y="4" width="5" height="14" rx="1" />
                        </svg>
                        <svg v-else-if="tab.name === 'space-development'" class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="16 18 22 12 16 6" />
                            <polyline points="8 6 2 12 8 18" />
                        </svg>
                        <svg v-else-if="tab.name === 'space-forms'" class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="4" y="3" width="16" height="18" rx="2" />
                            <path d="M8 8h8M8 12h8M8 16h4" />
                        </svg>
                        <svg v-else-if="tab.name === 'space-timeline'" class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 6h10M7 12h12M11 18h10" />
                        </svg>
                        <svg v-else-if="tab.name === 'space-reports'" class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 20V10M10 20V4M16 20v-7M22 20H2" />
                        </svg>
                        <span>{{ tab.label }}</span>
                    </RouterLink>
                </nav>
            </header>

            <div class="space-content">
                <RouterView />
            </div>
        </template>

        <WorkItemDetailDrawer
            v-if="store.selectedCard"
            :card="store.selectedCard"
            @close="store.closeCardDetail()"
        />

        <BoardFormDialog
            v-if="renaming && store.board"
            mode="rename"
            :initial-name="store.board.name"
            :busy="renameBusy"
            :error="renameError"
            @submit="handleRename"
            @close="renaming = false"
        />

        <ConfirmDialog
            :open="confirmingDelete"
            title="Delete space"
            :message="store.board ? `Delete '${store.board.name}' and all its columns and work items? This cannot be undone.` : ''"
            confirm-label="Delete space"
            :busy="deleting"
            @confirm="handleDeleteSpace"
            @cancel="confirmingDelete = false"
        />
    </div>
</template>

<style scoped>
.space-shell {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.space-state {
    margin: 1.5rem;
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 2rem 1.5rem;
    max-width: 480px;
}

.space-state p {
    color: var(--ink-secondary);
    margin: 0.4rem 0 1rem;
}

.space-header {
    background: var(--bg-surface);
    border-bottom: 1px solid var(--border);
    padding: 0.85rem 1.25rem 0;
}

.space-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.65rem;
}

.space-identity {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    min-width: 0;
}

.space-icon {
    width: 28px;
    height: 28px;
    border-radius: var(--radius-sm);
    background: var(--accent);
    color: #FFFFFF;
    font-size: var(--text-xs);
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.space-name {
    font-size: var(--text-lg);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.space-tabs {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    overflow-x: auto;
    scrollbar-width: thin;
}

.space-tab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0.55rem 0.75rem;
    white-space: nowrap;
    text-decoration: none;
    font-size: var(--text-sm);
    font-weight: 600;
    color: var(--ink-secondary);
    border-bottom: 2px solid transparent;
    transition: color var(--transition), border-color var(--transition);
}

.tab-icon {
    width: 15px;
    height: 15px;
    flex-shrink: 0;
}

.space-tab:hover {
    color: var(--ink);
}

.space-tab-active {
    color: var(--accent);
    border-bottom-color: var(--accent);
}

.space-content {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-width: 0;
}
</style>
