<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { apiRequest } from '../api/client';
import { useBoardStore } from '../stores/board';
import {
    STANDARD_STATUSES,
    WORK_PRIORITIES,
    WORK_TYPES,
    formatRelativeTime,
    formatShortDate,
} from '../utils/workItems';

const props = defineProps({
    card: { type: Object, required: true },
});

const emit = defineEmits(['close']);
const store = useBoardStore();

const title = ref('');
const description = ref('');
const type = ref('Bug');
const priority = ref('Medium');
const resolution = ref('');
const assigneeName = ref('');
const reporterName = ref('');
const startDate = ref('');
const dueDate = ref('');
const parentId = ref('');
const selectedStatusKey = ref('');

const currentColumn = computed(() =>
    (store.board?.columns || []).find((col) => col.id === props.card.column_id) || null
);

const currentStatusKey = computed(() => currentColumn.value?.status_key || '');

const isUnassigned = computed(() => !currentStatusKey.value);

const saving = ref(false);
const error = ref('');
const confirmingDelete = ref(false);
const activity = ref([]);
const loadingActivity = ref(false);

const parentOptions = computed(() =>
    store.allCards.filter((c) => c.id !== props.card.id)
);

const groupedActivity = computed(() => {
    const groups = {};
    for (const log of activity.value) {
        const day = (log.created_at || '').slice(0, 10) || 'Recent';
        if (!groups[day]) groups[day] = [];
        groups[day].push(log);
    }
    return Object.entries(groups);
});

function syncFromCard(c) {
    title.value = c.title || '';
    description.value = c.description || '';
    type.value = c.type || 'Bug';
    priority.value = c.priority || 'Medium';
    resolution.value = c.resolution || '';
    assigneeName.value = c.assignee_name || '';
    reporterName.value = c.reporter_name || '';
    startDate.value = c.start_date || '';
    dueDate.value = c.due_date || '';
    parentId.value = c.parent_id ? String(c.parent_id) : '';
    const col = (store.board?.columns || []).find((item) => item.id === c.column_id);
    selectedStatusKey.value = col?.status_key || '';
    confirmingDelete.value = false;
}

async function fetchActivity() {
    if (!store.board) return;
    loadingActivity.value = true;
    try {
        activity.value = await apiRequest(`/boards/${store.board.id}/activity?card_id=${props.card.id}`);
    } catch {
        activity.value = [];
    } finally {
        loadingActivity.value = false;
    }
}

watch(
    () => props.card,
    (c, oldC) => {
        if (!saving.value || c?.id !== oldC?.id) {
            syncFromCard(c);
            fetchActivity();
        }
    },
    { immediate: true }
);

onMounted(fetchActivity);

async function saveChanges() {
    if (saving.value) return;
    error.value = '';
    if (!title.value.trim()) {
        error.value = 'Title cannot be blank.';
        return;
    }

    const targetStatusKey = selectedStatusKey.value;
    const previousStatusKey = currentStatusKey.value;
    const statusChanged = Boolean(targetStatusKey && targetStatusKey !== previousStatusKey);

    saving.value = true;
    let fieldsSaved = false;
    try {
        await store.updateCard(props.card.id, {
            title: title.value,
            description: description.value.trim() || null,
            type: type.value,
            priority: priority.value,
            resolution: resolution.value.trim() || null,
            assignee_name: assigneeName.value.trim() || null,
            reporter_name: reporterName.value.trim() || null,
            start_date: startDate.value || null,
            due_date: dueDate.value || null,
            parent_id: parentId.value ? Number(parentId.value) : null,
        });
        fieldsSaved = true;

        if (statusChanged) {
            await store.setCardStatus(props.card.id, targetStatusKey);
        }

        syncFromCard(props.card);
        await fetchActivity();
    } catch (err) {
        if (fieldsSaved) {
            error.value = `Fields were saved, but the status change failed: ${err.message || 'Unknown error.'}`;
            await store.loadBoard(store.board.id, { silent: true });
        } else {
            error.value = err.message || 'Failed to save changes.';
        }
    } finally {
        saving.value = false;
    }
}

async function handleDelete() {
    if (saving.value) return;
    saving.value = true;
    try {
        await store.deleteCard(props.card.id);
        emit('close');
    } catch (err) {
        error.value = err.message || 'Could not delete item.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <aside class="detail-drawer" aria-label="Work item details">
        <header class="drawer-head">
            <div class="drawer-key-row">
                <span class="key-pill">{{ card.key }}</span>
                <span class="type-pill">{{ card.type }}</span>
            </div>
            <div class="drawer-head-actions">
                <button
                    v-if="!confirmingDelete"
                    type="button"
                    class="btn btn-sm btn-ghost danger-text"
                    @click="confirmingDelete = true"
                >
                    Delete
                </button>
                <button
                    v-else
                    type="button"
                    class="btn btn-sm btn-danger"
                    :disabled="saving"
                    @click="handleDelete"
                >
                    Confirm Delete
                </button>
                <button type="button" class="btn btn-sm btn-ghost" aria-label="Close details" @click="emit('close')">
                    &times;
                </button>
            </div>
        </header>

        <div class="drawer-body">
            <div v-if="error" class="banner-error">{{ error }}</div>

            <form @submit.prevent="saveChanges">
                <div class="field">
                    <label for="det-title">Summary</label>
                    <input id="det-title" v-model="title" type="text" class="input" maxlength="200" required />
                </div>

                <div class="field">
                    <label for="det-desc">Description</label>
                    <textarea id="det-desc" v-model="description" rows="4" class="input" maxlength="5000"></textarea>
                </div>

                <div class="fields-grid">
                    <div class="field">
                        <label for="det-status">Status</label>
                        <select id="det-status" v-model="selectedStatusKey" class="input">
                            <option v-if="isUnassigned" value="" disabled>Unassigned</option>
                            <option
                                v-for="s in STANDARD_STATUSES"
                                :key="s.key"
                                :value="s.key"
                            >
                                {{ s.label }}
                            </option>
                        </select>
                        <p v-if="isUnassigned && currentColumn" class="field-hint">
                            Currently in column "{{ currentColumn.name }}". Select a status to move it.
                        </p>
                    </div>

                    <div class="field">
                        <label for="det-type">Type</label>
                        <select id="det-type" v-model="type" class="input">
                            <option v-for="t in WORK_TYPES" :key="t" :value="t">{{ t }}</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="det-priority">Priority</label>
                        <select id="det-priority" v-model="priority" class="input">
                            <option v-for="p in WORK_PRIORITIES" :key="p" :value="p">{{ p }}</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="det-resolution">Resolution</label>
                        <select id="det-resolution" v-model="resolution" class="input">
                            <option value="">Unresolved</option>
                            <option value="Fixed">Fixed</option>
                            <option value="Done">Done</option>
                            <option value="Won't Fix">Won't Fix</option>
                            <option value="Duplicate">Duplicate</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="det-assignee">Assignee</label>
                        <input id="det-assignee" v-model="assigneeName" type="text" class="input" placeholder="Unassigned" />
                    </div>

                    <div class="field">
                        <label for="det-reporter">Reporter</label>
                        <input id="det-reporter" v-model="reporterName" type="text" class="input" />
                    </div>

                    <div class="field">
                        <label for="det-start">Start Date</label>
                        <input id="det-start" v-model="startDate" type="date" class="input" />
                    </div>

                    <div class="field">
                        <label for="det-due">Due Date</label>
                        <input id="det-due" v-model="dueDate" type="date" class="input" />
                    </div>
                </div>

                <div class="field">
                    <label for="det-parent">Parent Epic / Work Item</label>
                    <select id="det-parent" v-model="parentId" class="input">
                        <option value="">None</option>
                        <option v-for="p in parentOptions" :key="p.id" :value="String(p.id)">
                            {{ p.key }} — {{ p.title }}
                        </option>
                    </select>
                </div>

                <div class="timestamps-row">
                    <span>Created: {{ formatShortDate(card.created_at) }}</span>
                    <span>Updated: {{ formatRelativeTime(card.updated_at) }}</span>
                </div>

                <div class="save-bar">
                    <button type="submit" class="btn btn-primary" :disabled="saving">
                        {{ saving ? 'Saving…' : 'Save changes' }}
                    </button>
                </div>
            </form>

            <section class="activity-section">
                <h3>Activity History</h3>
                <p v-if="loadingActivity" class="act-muted">Loading activity…</p>
                <p v-else-if="groupedActivity.length === 0" class="act-muted">No recorded activity yet.</p>
                <div v-else class="act-groups">
                    <div v-for="[day, logs] in groupedActivity" :key="day" class="act-group">
                        <div class="act-day">{{ formatShortDate(day) }}</div>
                        <ul class="act-list">
                            <li v-for="log in logs" :key="log.id" class="act-item">
                                <div class="act-summary">
                                    <strong>{{ log.actor_name }}</strong> — {{ log.summary }}
                                </div>
                                <div v-if="log.field" class="act-diff">
                                    {{ log.field }}: <code>{{ log.old_value ?? 'none' }}</code> &rarr;
                                    <code>{{ log.new_value ?? 'none' }}</code>
                                </div>
                                <div class="act-time">{{ formatRelativeTime(log.created_at) }}</div>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>
        </div>
    </aside>
</template>

<style scoped>
.detail-drawer {
    position: fixed;
    top: 52px;
    right: 0;
    bottom: 0;
    width: min(480px, 100vw);
    background: var(--bg-surface);
    border-left: 1px solid var(--border);
    box-shadow: var(--shadow-md);
    z-index: 52;
    display: flex;
    flex-direction: column;
}

.drawer-head {
    padding: 0.85rem 1rem;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}

.drawer-key-row {
    display: flex;
    align-items: center;
    gap: 0.45rem;
}

.key-pill {
    font-size: var(--text-xs);
    font-weight: 700;
    color: var(--accent);
    background: var(--accent-soft);
    padding: 0.15rem 0.5rem;
    border-radius: 4px;
}

.type-pill {
    font-size: var(--text-xs);
    font-weight: 600;
    color: var(--ink-secondary);
    background: var(--bg-subtle);
    padding: 0.15rem 0.5rem;
    border-radius: 4px;
}

.drawer-head-actions {
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

.danger-text {
    color: var(--danger);
}

.drawer-body {
    flex: 1;
    overflow-y: auto;
    padding: 1rem 1.15rem 2rem;
}

.fields-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.65rem;
}

.timestamps-row {
    display: flex;
    justify-content: space-between;
    font-size: var(--text-xs);
    color: var(--ink-muted);
    margin: 0.5rem 0 0.85rem;
}

.save-bar {
    display: flex;
    justify-content: flex-end;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border);
}

.activity-section {
    margin-top: 1rem;
}

.activity-section h3 {
    margin-bottom: 0.6rem;
}

.act-muted {
    font-size: var(--text-sm);
    color: var(--ink-muted);
}

.act-groups {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.act-day {
    font-size: var(--text-xs);
    font-weight: 700;
    color: var(--ink-muted);
    margin-bottom: 0.3rem;
}

.act-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
}

.act-item {
    background: var(--bg-canvas);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 0.5rem 0.65rem;
    font-size: var(--text-xs);
}

.act-diff {
    color: var(--ink-secondary);
    margin-top: 0.2rem;
}

.act-time {
    color: var(--ink-muted);
    margin-top: 0.2rem;
}
</style>
