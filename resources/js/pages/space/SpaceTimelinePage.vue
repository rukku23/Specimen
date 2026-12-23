<script setup>
import { computed, ref } from 'vue';
import { useBoardStore } from '../../stores/board';
import { TYPE_META } from '../../utils/workItems';
import CardDialog from '../../components/CardDialog.vue';

const store = useBoardStore();

const search = ref('');
const assigneeFilter = ref('');
const zoom = ref('weeks'); // 'weeks' | 'months' | 'quarters'
const scrollEl = ref(null);
const showCreate = ref(false);

const assignees = computed(() => {
    const set = new Set();
    for (const c of store.allCards) {
        if (c.assignee_name) set.add(c.assignee_name);
    }
    return [...set].sort();
});

const dayWidth = computed(() => {
    if (zoom.value === 'weeks') return 26;
    if (zoom.value === 'months') return 12;
    return 6;
});

const timelineStart = computed(() => {
    const d = new Date();
    d.setDate(d.getDate() - 14);
    d.setHours(0, 0, 0, 0);
    return d;
});

const totalDays = computed(() => {
    if (zoom.value === 'weeks') return 60;
    if (zoom.value === 'months') return 120;
    return 240;
});

const headers = computed(() => {
    const list = [];
    const start = timelineStart.value;
    const step = zoom.value === 'weeks' ? 7 : zoom.value === 'months' ? 14 : 30;
    for (let i = 0; i < totalDays.value; i += step) {
        const d = new Date(start);
        d.setDate(d.getDate() + i);
        list.push({
            label: d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }),
            left: i * dayWidth.value,
            width: step * dayWidth.value,
        });
    }
    return list;
});

const filteredItems = computed(() => {
    const q = search.value.trim().toLowerCase();
    return store.allCards
        .filter((c) => {
            if (q && !`${c.key} ${c.title}`.toLowerCase().includes(q)) return false;
            if (assigneeFilter.value === 'Unassigned' && c.assignee_name) return false;
            if (assigneeFilter.value && assigneeFilter.value !== 'Unassigned' && c.assignee_name !== assigneeFilter.value) return false;
            return true;
        })
        .sort((a, b) => a.position - b.position);
});

const datedItems = computed(() =>
    filteredItems.value.filter((c) => c.start_date || c.due_date)
);

const undatedItems = computed(() =>
    filteredItems.value.filter((c) => !c.start_date && !c.due_date)
);

function barStyle(item) {
    const start = timelineStart.value;
    const itemStart = item.start_date ? new Date(item.start_date) : new Date(item.due_date);
    const itemEnd = item.due_date ? new Date(item.due_date) : new Date(item.start_date);
    const offsetDays = Math.floor((itemStart - start) / 86400000);
    const spanDays = Math.max(1, Math.floor((itemEnd - itemStart) / 86400000) + 1);
    return {
        left: `${Math.max(0, offsetDays * dayWidth.value)}px`,
        width: `${Math.max(24, spanDays * dayWidth.value)}px`,
        backgroundColor: TYPE_META[item.type]?.color || '#4F46E5',
    };
}

function jumpToday() {
    if (scrollEl.value) {
        scrollEl.value.scrollLeft = 10 * dayWidth.value;
    }
}

async function updateDate(card, field, value) {
    await store.updateCard(card.id, { [field]: value || null });
}
</script>

<template>
    <div v-if="store.board" class="timeline-page">
        <div class="timeline-toolbar">
            <div class="toolbar-left">
                <input
                    v-model="search"
                    type="search"
                    class="input ctrl-search"
                    placeholder="Search timeline…"
                    aria-label="Search timeline"
                />
                <select v-model="assigneeFilter" class="input ctrl-select" aria-label="Filter by assignee">
                    <option value="">All assignees</option>
                    <option value="Unassigned">Unassigned</option>
                    <option v-for="a in assignees" :key="a" :value="a">{{ a }}</option>
                </select>
                <button type="button" class="btn btn-sm" @click="jumpToday">Today</button>
            </div>

            <div class="toolbar-right">
                <select v-model="zoom" class="input ctrl-select" aria-label="Zoom level">
                    <option value="weeks">Weeks</option>
                    <option value="months">Months</option>
                    <option value="quarters">Quarters</option>
                </select>
                <button
                    v-if="store.board.columns.length > 0"
                    type="button"
                    class="btn btn-primary btn-sm"
                    @click="showCreate = true"
                >
                    Create work item
                </button>
            </div>
        </div>

        <section class="timeline-grid-card">
            <div class="timeline-head-row">
                <div class="label-col">Work item (ranked)</div>
                <div ref="scrollEl" class="dates-scroll">
                    <div class="dates-track" :style="{ width: `${totalDays * dayWidth}px` }">
                        <div
                            v-for="h in headers"
                            :key="h.label + h.left"
                            class="date-tick"
                            :style="{ left: `${h.left}px`, width: `${h.width}px` }"
                        >
                            {{ h.label }}
                        </div>
                    </div>
                </div>
            </div>

            <p v-if="datedItems.length === 0" class="timeline-empty">
                No dated work items yet. Add a start date or due date below or in the item details drawer.
            </p>

            <div v-else class="timeline-rows">
                <div v-for="item in datedItems" :key="item.id" class="timeline-row">
                    <div class="label-col item-label">
                        <button type="button" class="item-btn" @click="store.openCardDetail(item.id)">
                            <span class="item-key">{{ item.key }}</span>
                            <span class="item-title">{{ item.title }}</span>
                        </button>
                        <div class="date-inputs">
                            <input
                                type="date"
                                :value="item.start_date || ''"
                                class="mini-date"
                                :aria-label="`Start date for ${item.key}`"
                                @change="updateDate(item, 'start_date', $event.target.value)"
                            />
                            <input
                                type="date"
                                :value="item.due_date || ''"
                                class="mini-date"
                                :aria-label="`Due date for ${item.key}`"
                                @change="updateDate(item, 'due_date', $event.target.value)"
                            />
                        </div>
                    </div>

                    <div class="bar-track-area">
                        <div class="bar-canvas" :style="{ width: `${totalDays * dayWidth}px` }">
                            <button
                                type="button"
                                class="timeline-bar"
                                :style="barStyle(item)"
                                @click="store.openCardDetail(item.id)"
                            >
                                {{ item.key }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="undatedItems.length > 0" class="undated-section">
            <h3>Undated items ({{ undatedItems.length }})</h3>
            <div class="undated-list">
                <div v-for="item in undatedItems" :key="item.id" class="undated-row">
                    <button type="button" class="item-btn" @click="store.openCardDetail(item.id)">
                        <span class="item-key">{{ item.key }}</span>
                        <span class="item-title">{{ item.title }}</span>
                        <span v-if="item.assignee_name" class="item-assignee">{{ item.assignee_name }}</span>
                    </button>
                    <div class="date-inputs">
                        <input
                            type="date"
                            class="mini-date"
                            :aria-label="`Start date for ${item.key}`"
                            @change="updateDate(item, 'start_date', $event.target.value)"
                        />
                        <input
                            type="date"
                            class="mini-date"
                            :aria-label="`Due date for ${item.key}`"
                            @change="updateDate(item, 'due_date', $event.target.value)"
                        />
                    </div>
                </div>
            </div>
        </section>

        <CardDialog
            v-if="showCreate && store.board.columns[0]"
            :state="{ mode: 'create', columnId: store.board.columns[0].id }"
            @close="showCreate = false"
        />
    </div>
</template>

<style scoped>
.timeline-page {
    padding: 1rem 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    min-width: 0;
}

.timeline-toolbar,
.toolbar-left,
.toolbar-right {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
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

.timeline-grid-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
}

.timeline-head-row,
.timeline-row {
    display: grid;
    grid-template-columns: 280px 1fr;
    border-bottom: 1px solid var(--border);
}

.label-col {
    padding: 0.55rem 0.75rem;
    border-right: 1px solid var(--border);
    background: var(--bg-canvas);
    font-size: var(--text-xs);
    font-weight: 700;
}

.dates-scroll,
.bar-track-area {
    overflow-x: auto;
}

.dates-track,
.bar-canvas {
    position: relative;
    height: 36px;
}

.date-tick {
    position: absolute;
    top: 0;
    bottom: 0;
    border-right: 1px solid var(--border);
    padding: 0.5rem 0.35rem;
    font-size: 0.7rem;
    color: var(--ink-muted);
    white-space: nowrap;
}

.timeline-empty {
    margin: 0;
    padding: 1.5rem;
    text-align: center;
    font-size: var(--text-sm);
    color: var(--ink-muted);
}

.item-label {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
}

.item-btn {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    background: transparent;
    border: none;
    padding: 0;
    text-align: left;
    cursor: pointer;
    font-size: var(--text-xs);
    color: var(--ink);
}

.item-btn:hover .item-title {
    color: var(--accent);
}

.item-key {
    font-weight: 700;
    color: var(--accent);
    flex-shrink: 0;
}

.item-title {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.item-assignee {
    color: var(--ink-muted);
    font-size: 0.7rem;
}

.date-inputs {
    display: flex;
    gap: 0.3rem;
}

.mini-date {
    border: 1px solid var(--border);
    border-radius: 4px;
    padding: 0.1rem 0.25rem;
    font-size: 0.68rem;
    background: var(--bg-surface);
}

.timeline-bar {
    position: absolute;
    top: 8px;
    height: 22px;
    border: none;
    border-radius: 4px;
    color: #FFFFFF;
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0 0.4rem;
    cursor: pointer;
    overflow: hidden;
    white-space: nowrap;
}

.undated-section {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.9rem 1rem;
}

.undated-section h3 {
    margin-bottom: 0.65rem;
}

.undated-list {
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
}

.undated-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.45rem 0.6rem;
    background: var(--bg-canvas);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    flex-wrap: wrap;
}
</style>
