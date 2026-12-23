<script setup>
import { ref } from 'vue';

function initialColumns() {
    return [
        {
            id: 'triage',
            name: 'Triage',
            accent: '#4F46E5',
            cards: [
                { id: 104, title: 'OAuth callback 500 on empty state', desc: 'Missing state parameter triggers unhandled exception.' },
                { id: 107, title: 'CSV export drops UTF-8 BOM', desc: 'Excel opens accented characters as mojibake.' },
            ],
        },
        {
            id: 'progress',
            name: 'In Progress',
            accent: '#D97706',
            cards: [
                { id: 98, title: 'Debounce board search input', desc: 'Filter runs smoothly on large boards.' },
            ],
        },
        {
            id: 'verified',
            name: 'Verified',
            accent: '#0D9488',
            cards: [
                { id: 91, title: 'Preserve card order on reload', desc: 'Zero-based positions persist across sessions.' },
            ],
        },
    ];
}

const columns = ref(initialColumns());

function moveCard(fromColIdx, cardIdx, delta) {
    const targetColIdx = fromColIdx + delta;
    if (targetColIdx < 0 || targetColIdx >= columns.value.length) return;
    const [card] = columns.value[fromColIdx].cards.splice(cardIdx, 1);
    columns.value[targetColIdx].cards.push(card);
}

function resetDemo() {
    columns.value = initialColumns();
}
</script>

<template>
    <aside class="demo-panel" aria-label="Interactive Kanban demo">
        <div class="demo-header">
            <div>
                <span class="demo-badge">Interactive Demo</span>
                <h2 class="demo-title">Track bugs from triage to verified</h2>
                <p class="demo-sub">Try moving cards between columns below.</p>
            </div>
            <button type="button" class="btn btn-sm" @click="resetDemo">Reset</button>
        </div>

        <div class="demo-board">
            <div v-for="(col, colIdx) in columns" :key="col.id" class="demo-col">
                <div class="demo-col-bar" :style="{ backgroundColor: col.accent }"></div>
                <div class="demo-col-head">
                    <span class="demo-col-name">{{ col.name }}</span>
                    <span class="demo-col-count">{{ col.cards.length }}</span>
                </div>

                <div class="demo-cards">
                    <p v-if="col.cards.length === 0" class="demo-empty">No cards</p>
                    <div v-for="(card, cardIdx) in col.cards" :key="card.id" class="demo-card">
                        <div class="demo-card-id">#{{ card.id }}</div>
                        <div class="demo-card-title">{{ card.title }}</div>
                        <div class="demo-card-desc">{{ card.desc }}</div>
                        <div class="demo-card-actions">
                            <button
                                type="button"
                                class="demo-move-btn"
                                :disabled="colIdx === 0"
                                :aria-label="`Move #${card.id} left`"
                                @click="moveCard(colIdx, cardIdx, -1)"
                            >
                                &larr;
                            </button>
                            <button
                                type="button"
                                class="demo-move-btn"
                                :disabled="colIdx === columns.length - 1"
                                :aria-label="`Move #${card.id} right`"
                                @click="moveCard(colIdx, cardIdx, 1)"
                            >
                                &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </aside>
</template>

<style scoped>
.demo-panel {
    background: var(--bg-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.demo-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
}

.demo-badge {
    display: inline-block;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--accent);
    background: var(--accent-soft);
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    margin-bottom: 0.5rem;
}

.demo-title {
    font-size: 1.2rem;
    margin-bottom: 0.2rem;
}

.demo-sub {
    margin: 0;
    font-size: 0.875rem;
    color: var(--ink-secondary);
}

.demo-board {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.75rem;
    align-items: start;
}

.demo-col {
    background: rgba(255, 255, 255, 0.65);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.demo-col-bar {
    height: 3px;
    width: 100%;
}

.demo-col-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.55rem 0.65rem 0.35rem;
    font-size: 0.8125rem;
    font-weight: 700;
}

.demo-col-count {
    background: var(--bg-subtle);
    color: var(--ink-secondary);
    padding: 0.05rem 0.4rem;
    border-radius: 999px;
    font-size: 0.75rem;
}

.demo-cards {
    padding: 0.35rem 0.55rem 0.6rem;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.demo-empty {
    margin: 0;
    padding: 0.75rem 0.25rem;
    text-align: center;
    font-size: 0.78rem;
    color: var(--ink-muted);
}

.demo-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 0.55rem;
    box-shadow: var(--shadow-xs);
}

.demo-card-id {
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--ink-muted);
}

.demo-card-title {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ink);
    line-height: 1.3;
    margin: 0.15rem 0;
}

.demo-card-desc {
    font-size: 0.75rem;
    color: var(--ink-secondary);
    line-height: 1.35;
}

.demo-card-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.25rem;
    margin-top: 0.4rem;
}

.demo-move-btn {
    border: 1px solid var(--border-strong);
    background: var(--bg-surface);
    border-radius: 4px;
    padding: 0.1rem 0.4rem;
    font-size: 0.75rem;
    cursor: pointer;
    color: var(--ink-secondary);
}

.demo-move-btn:hover:not(:disabled) {
    background: var(--accent-soft);
    color: var(--accent);
    border-color: var(--accent);
}

.demo-move-btn:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}
</style>
