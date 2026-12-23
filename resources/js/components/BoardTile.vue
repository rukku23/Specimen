<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const ACCENTS = ['#4F46E5', '#D97706', '#0D9488', '#0284C7', '#E11D48'];

const props = defineProps({
    board: { type: Object, required: true },
    preview: { type: Object, default: () => ({ status: 'loading', columns: [] }) },
});

const emit = defineEmits(['rename', 'delete', 'retry-preview']);

const menuOpen = ref(false);
const menuWrapEl = ref(null);

const visibleColumns = computed(() => (props.preview?.columns || []).slice(0, 3));
const extraColumnsCount = computed(() =>
    Math.max(0, (props.preview?.columns?.length || 0) - 3)
);

const totalColumns = computed(() => props.preview?.columns?.length || 0);
const totalCards = computed(() =>
    (props.preview?.columns || []).reduce((sum, col) => sum + (col.cards?.length || 0), 0)
);

function formatDate(iso) {
    if (!iso) return '';
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return '';
    return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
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
    <article class="board-tile">
        <div class="tile-header">
            <RouterLink :to="`/boards/${board.id}`" class="tile-title-link">
                <h2 class="tile-title">{{ board.name }}</h2>
            </RouterLink>

            <div ref="menuWrapEl" class="menu-wrap">
                <button
                    type="button"
                    class="btn btn-sm btn-ghost btn-icon"
                    :aria-label="`Board actions for ${board.name}`"
                    :aria-expanded="menuOpen"
                    aria-haspopup="menu"
                    @click.stop="menuOpen = !menuOpen"
                >
                    &#8943;
                </button>

                <div v-if="menuOpen" class="menu-list" role="menu">
                    <button
                        type="button"
                        class="menu-item"
                        role="menuitem"
                        @click="menuOpen = false; emit('rename', board)"
                    >
                        Rename
                    </button>
                    <button
                        type="button"
                        class="menu-item menu-item-danger"
                        role="menuitem"
                        @click="menuOpen = false; emit('delete', board)"
                    >
                        Delete
                    </button>
                </div>
            </div>
        </div>

        <RouterLink :to="`/boards/${board.id}`" class="tile-preview-link" tabindex="-1">
            <div v-if="preview.status === 'loading'" class="preview-box preview-loading">
                <span>Loading preview…</span>
            </div>

            <div v-else-if="preview.status === 'error'" class="preview-box preview-error">
                <span>Preview unavailable</span>
                <button
                    type="button"
                    class="btn btn-sm"
                    @click.prevent.stop="emit('retry-preview', board.id)"
                >
                    Retry
                </button>
            </div>

            <div v-else-if="totalColumns === 0" class="preview-box preview-empty">
                <span>No columns yet</span>
            </div>

            <div v-else class="mini-board" aria-hidden="true">
                <div
                    v-for="(col, idx) in visibleColumns"
                    :key="col.id"
                    class="mini-col"
                >
                    <div
                        class="mini-col-accent"
                        :style="{ backgroundColor: ACCENTS[idx % ACCENTS.length] }"
                    ></div>
                    <div class="mini-col-bars">
                        <div
                            v-for="card in (col.cards || []).slice(0, 3)"
                            :key="card.id"
                            class="mini-card-bar"
                        ></div>
                        <span v-if="(col.cards?.length || 0) > 3" class="mini-more">
                            +{{ col.cards.length - 3 }}
                        </span>
                    </div>
                </div>
                <span v-if="extraColumnsCount > 0" class="mini-more-cols">
                    +{{ extraColumnsCount }}
                </span>
            </div>
        </RouterLink>

        <div class="tile-footer">
            <span v-if="preview.status === 'ready'" class="tile-counts">
                {{ totalColumns }} {{ totalColumns === 1 ? 'column' : 'columns' }} ·
                {{ totalCards }} {{ totalCards === 1 ? 'card' : 'cards' }}
            </span>
            <span v-else class="tile-counts">&nbsp;</span>

            <span v-if="board.updated_at" class="tile-updated">
                Board updated {{ formatDate(board.updated_at) }}
            </span>
        </div>
    </article>
</template>

<style scoped>
.board-tile {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 0.95rem 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    box-shadow: var(--shadow-xs);
    transition: border-color var(--transition), box-shadow var(--transition), transform var(--transition);
}

.board-tile:hover {
    border-color: var(--border-strong);
    box-shadow: var(--shadow-sm);
    transform: translateY(-1px);
}

.tile-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.5rem;
}

.tile-title-link {
    text-decoration: none;
    color: var(--ink);
    min-width: 0;
    flex: 1;
}

.tile-title {
    font-size: var(--text-base);
    font-weight: 700;
    overflow-wrap: anywhere;
}

.tile-title-link:hover .tile-title {
    color: var(--accent);
}

.tile-preview-link {
    text-decoration: none;
    color: inherit;
    display: block;
}

.preview-box {
    height: 76px;
    border-radius: var(--radius-sm);
    background: var(--bg-subtle);
    border: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    font-size: var(--text-xs);
    color: var(--ink-muted);
    padding: 0.5rem;
}

.mini-board {
    height: 76px;
    border-radius: var(--radius-sm);
    background: var(--bg-subtle);
    border: 1px solid var(--border);
    padding: 0.45rem;
    display: flex;
    align-items: stretch;
    gap: 0.35rem;
    overflow: hidden;
}

.mini-col {
    flex: 1;
    min-width: 0;
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: 4px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.mini-col-accent {
    height: 2px;
    width: 100%;
    flex-shrink: 0;
}

.mini-col-bars {
    padding: 0.3rem;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.mini-card-bar {
    height: 6px;
    border-radius: 2px;
    background: #CBD5E1;
}

.mini-more {
    font-size: 0.6875rem;
    font-weight: 700;
    color: var(--ink-secondary);
    line-height: 1;
}

.mini-more-cols {
    align-self: center;
    font-size: var(--text-xs);
    font-weight: 700;
    color: var(--ink-secondary);
    padding: 0 0.2rem;
    flex-shrink: 0;
}

.tile-footer {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
    font-size: var(--text-xs);
    color: var(--ink-muted);
}

.tile-counts {
    font-weight: 600;
    color: var(--ink-secondary);
}
</style>
