<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { PRIORITY_META, TYPE_META } from '../utils/workItems';

const props = defineProps({
    card: { type: Object, required: true },
    parentCard: { type: Object, default: null },
    draggable: { type: Boolean, default: true },
    isDragging: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['open', 'edit', 'move', 'delete', 'drag-start', 'drag-end']);

const menuOpen = ref(false);
const menuWrapEl = ref(null);

const typeInfo = computed(() => TYPE_META[props.card.type] || TYPE_META.Bug);
const prioInfo = computed(() => PRIORITY_META[props.card.priority] || PRIORITY_META.Medium);

function onDragStart(event) {
    if (!props.draggable) return;
    menuOpen.value = false;
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', String(props.card.id));
    emit('drag-start');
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
    <article
        class="bug-card"
        :class="{ 'bug-card-dragging': isDragging, 'bug-card-draggable': draggable }"
        :data-card-id="card.id"
        :draggable="draggable"
        @dragstart="onDragStart"
        @dragend="emit('drag-end')"
        @click="emit('open')"
    >
        <div class="card-top">
            <div class="card-meta">
                <span
                    class="drag-handle"
                    :class="{ 'drag-handle-disabled': !draggable }"
                    aria-hidden="true"
                    :title="draggable ? 'Drag to move' : 'Reordering disabled while filtering'"
                >
                    &#8942;&#8942;
                </span>
                <span
                    class="type-chip"
                    :style="{ color: typeInfo.color, backgroundColor: typeInfo.bg }"
                    :title="typeInfo.label"
                >
                    {{ typeInfo.symbol }}
                </span>
                <span class="card-key">{{ card.key }}</span>
            </div>

            <div ref="menuWrapEl" class="menu-wrap">
                <button
                    type="button"
                    class="btn btn-sm btn-ghost btn-icon"
                    :aria-label="`Actions for ${card.key} ${card.title}`"
                    :aria-expanded="menuOpen"
                    aria-haspopup="menu"
                    :disabled="disabled"
                    @click.stop="menuOpen = !menuOpen"
                >
                    &#8943;
                </button>

                <div v-if="menuOpen" class="menu-list" role="menu">
                    <button
                        type="button"
                        class="menu-item"
                        role="menuitem"
                        @click="menuOpen = false; emit('open')"
                    >
                        Open details
                    </button>
                    <button
                        type="button"
                        class="menu-item"
                        role="menuitem"
                        @click="menuOpen = false; emit('move')"
                    >
                        Move…
                    </button>
                    <button
                        type="button"
                        class="menu-item menu-item-danger"
                        role="menuitem"
                        @click="menuOpen = false; emit('delete')"
                    >
                        Delete
                    </button>
                </div>
            </div>
        </div>

        <button type="button" class="card-title-btn" @click="emit('open')">
            <span class="card-title">{{ card.title }}</span>
        </button>

        <p v-if="card.description" class="card-desc">{{ card.description }}</p>

        <div v-if="parentCard" class="epic-tag">
            {{ parentCard.key }} · {{ parentCard.title }}
        </div>

        <div class="card-footer">
            <span class="prio-badge" :style="{ color: prioInfo.color }" :title="`Priority: ${prioInfo.label}`">
                {{ prioInfo.arrow }} {{ prioInfo.label }}
            </span>
            <span v-if="card.assignee_name" class="assignee-pill" :title="`Assignee: ${card.assignee_name}`">
                {{ card.assignee_name }}
            </span>
        </div>
    </article>
</template>

<style scoped>
.bug-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.65rem 0.7rem;
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
    box-shadow: var(--shadow-xs);
    transition: border-color var(--transition), box-shadow var(--transition), opacity var(--transition);
}

.bug-card-draggable {
    cursor: grab;
}

.bug-card-draggable:active {
    cursor: grabbing;
}

.bug-card:hover {
    border-color: var(--border-strong);
    box-shadow: var(--shadow-sm);
}

.bug-card-dragging {
    opacity: 0.4;
}

.card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.4rem;
}

.card-meta {
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

.drag-handle {
    color: var(--ink-muted);
    font-size: var(--text-xs);
    letter-spacing: -1px;
    user-select: none;
}

.drag-handle-disabled {
    opacity: 0.35;
}

.type-chip {
    font-size: 0.7rem;
    font-weight: 700;
    width: 18px;
    height: 18px;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.card-key {
    font-size: var(--text-xs);
    font-weight: 700;
    color: var(--ink-muted);
}

.card-title-btn {
    background: transparent;
    border: none;
    padding: 0;
    text-align: left;
    cursor: pointer;
    color: var(--ink);
}

.card-title-btn:hover .card-title {
    color: var(--accent);
}

.card-title {
    font-size: var(--text-sm);
    font-weight: 600;
    line-height: 1.35;
    overflow-wrap: anywhere;
}

.card-desc {
    margin: 0;
    font-size: var(--text-xs);
    color: var(--ink-secondary);
    line-height: 1.4;
    overflow-wrap: anywhere;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.epic-tag {
    font-size: 0.7rem;
    font-weight: 600;
    color: #6D28D9;
    background: #F3E8FF;
    border-radius: 4px;
    padding: 0.12rem 0.4rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.4rem;
    margin-top: 0.15rem;
}

.prio-badge {
    font-size: 0.72rem;
    font-weight: 600;
}

.assignee-pill {
    font-size: 0.72rem;
    font-weight: 600;
    color: var(--ink-secondary);
    background: var(--bg-subtle);
    padding: 0.08rem 0.4rem;
    border-radius: 999px;
    max-width: 120px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
</style>
