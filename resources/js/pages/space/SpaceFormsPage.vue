<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { apiRequest } from '../../api/client';
import { useBoardStore } from '../../stores/board';
import { useToastStore } from '../../stores/toast';
import { WORK_PRIORITIES, WORK_TYPES } from '../../utils/workItems';

const TEMPLATES = [
    { key: 'blank', label: 'Blank form', type: 'Task', title: 'Custom intake form' },
    { key: 'feature', label: 'Feature request', type: 'Feature', title: 'Feature request' },
    { key: 'bug', label: 'Bug report', type: 'Bug', title: 'Bug report' },
    { key: 'incident', label: 'Incident report', type: 'Bug', title: 'Incident report' },
    { key: 'review', label: 'Technical review', type: 'Task', title: 'Technical review' },
    { key: 'change', label: 'Change request', type: 'Task', title: 'Change request' },
];

const store = useBoardStore();
const toast = useToastStore();

const selectedTemplate = ref('bug');
const formTitle = ref('Bug report');
const targetColumnId = ref(null);
const workType = ref('Bug');
const priority = ref('Medium');
const summary = ref('');
const description = ref('');
const assigneeName = ref('');
const dueDate = ref('');
const submitting = ref(false);
const error = ref('');
const submittedItem = ref(null);

const savedForms = ref([]);

const hasColumns = computed(() => (store.board?.columns?.length || 0) > 0);

function selectTemplate(tpl) {
    selectedTemplate.value = tpl.key;
    formTitle.value = tpl.label;
    workType.value = tpl.type;
    submittedItem.value = null;
}

async function fetchForms() {
    if (!store.board) return;
    targetColumnId.value = store.board.columns[0]?.id || null;
    try {
        savedForms.value = await apiRequest(`/boards/${store.board.id}/forms`);
    } catch {
        savedForms.value = [];
    }
}

async function submitForm() {
    error.value = '';
    submittedItem.value = null;
    if (!targetColumnId.value) {
        error.value = 'Add a column on the Board tab before submitting a form.';
        return;
    }
    if (!summary.value.trim()) {
        error.value = 'Summary is required.';
        return;
    }

    submitting.value = true;
    try {
        const created = await apiRequest(`/boards/${store.board.id}/forms/submit`, {
            method: 'POST',
            body: {
                column_id: targetColumnId.value,
                title: summary.value,
                description: description.value.trim() || null,
                type: workType.value,
                priority: priority.value,
                assignee_name: assigneeName.value.trim() || null,
                due_date: dueDate.value || null,
            },
        });
        submittedItem.value = created;
        summary.value = '';
        description.value = '';
        assigneeName.value = '';
        dueDate.value = '';
        await store.loadBoard(store.board.id, { silent: true });
        toast.success(`Submitted ${created.key}.`);
    } catch (err) {
        error.value = err.message || 'Could not submit form.';
    } finally {
        submitting.value = false;
    }
}

async function saveTemplate() {
    if (!store.board) return;
    try {
        const created = await apiRequest(`/boards/${store.board.id}/forms`, {
            method: 'POST',
            body: {
                template: selectedTemplate.value,
                title: formTitle.value || 'Intake form',
                target_column_id: targetColumnId.value,
                fields_json: [
                    { name: 'title', label: 'Summary', required: true },
                    { name: 'description', label: 'Description', required: false },
                    { name: 'priority', label: 'Priority', required: true },
                    { name: 'assignee_name', label: 'Assignee', required: false },
                    { name: 'due_date', label: 'Due date', required: false },
                ],
            },
        });
        savedForms.value.unshift(created);
        toast.success('Form template saved.');
    } catch (err) {
        toast.error(err.message);
    }
}

onMounted(fetchForms);
watch(() => store.board?.id, fetchForms);
</script>

<template>
    <div v-if="store.board" class="forms-page">
        <div class="templates-row" role="tablist" aria-label="Form templates">
            <button
                v-for="tpl in TEMPLATES"
                :key="tpl.key"
                type="button"
                class="btn btn-sm"
                :class="{ 'btn-primary': selectedTemplate === tpl.key }"
                @click="selectTemplate(tpl)"
            >
                {{ tpl.label }}
            </button>
        </div>

        <div class="forms-layout">
            <section class="form-card">
                <div class="form-card-head">
                    <h2>{{ formTitle }}</h2>
                    <button type="button" class="btn btn-sm" @click="saveTemplate">
                        Save form template
                    </button>
                </div>

                <div v-if="submittedItem" class="success-banner">
                    <span>Created <strong>{{ submittedItem.key }}</strong>: {{ submittedItem.title }}</span>
                    <button type="button" class="btn btn-sm" @click="store.openCardDetail(submittedItem.id)">
                        Open item
                    </button>
                </div>

                <div v-if="error" class="banner-error">{{ error }}</div>

                <form @submit.prevent="submitForm" novalidate>
                    <div class="grid-two">
                        <div class="field">
                            <label for="f-col">Destination status</label>
                            <select id="f-col" v-model.number="targetColumnId" class="input" :disabled="!hasColumns">
                                <option v-if="!hasColumns" :value="null">No columns yet</option>
                                <option v-for="col in store.board.columns" :key="col.id" :value="col.id">
                                    {{ col.name }}
                                </option>
                            </select>
                        </div>

                        <div class="field">
                            <label for="f-type">Mapped work type</label>
                            <select id="f-type" v-model="workType" class="input">
                                <option v-for="t in WORK_TYPES" :key="t" :value="t">{{ t }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="field">
                        <label for="f-summary">Summary *</label>
                        <input id="f-summary" v-model="summary" type="text" class="input" maxlength="200" required />
                    </div>

                    <div class="field">
                        <label for="f-desc">Description</label>
                        <textarea id="f-desc" v-model="description" rows="4" class="input" maxlength="5000"></textarea>
                    </div>

                    <div class="grid-two">
                        <div class="field">
                            <label for="f-prio">Priority</label>
                            <select id="f-prio" v-model="priority" class="input">
                                <option v-for="p in WORK_PRIORITIES" :key="p" :value="p">{{ p }}</option>
                            </select>
                        </div>

                        <div class="field">
                            <label for="f-assignee">Assignee</label>
                            <input id="f-assignee" v-model="assigneeName" type="text" class="input" placeholder="Optional" />
                        </div>
                    </div>

                    <div class="field">
                        <label for="f-due">Due Date</label>
                        <input id="f-due" v-model="dueDate" type="date" class="input" />
                    </div>

                    <button type="submit" class="btn btn-primary" :disabled="submitting || !hasColumns">
                        {{ submitting ? 'Submitting…' : 'Submit form' }}
                    </button>
                </form>
            </section>

            <aside class="saved-forms-card">
                <h3>Saved forms ({{ savedForms.length }})</h3>
                <p v-if="savedForms.length === 0" class="muted">
                    No saved form templates for this space yet.
                </p>
                <ul v-else class="saved-list">
                    <li v-for="f in savedForms" :key="f.id" class="saved-item">
                        <strong>{{ f.title }}</strong>
                        <span class="saved-meta">{{ f.template }}</span>
                    </li>
                </ul>
            </aside>
        </div>
    </div>
</template>

<style scoped>
.forms-page {
    padding: 1.15rem 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    max-width: 1100px;
}

.templates-row {
    display: flex;
    gap: 0.45rem;
    flex-wrap: wrap;
}

.forms-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 280px;
    gap: 1rem;
    align-items: start;
}

.form-card,
.saved-forms-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1.15rem;
}

.form-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.grid-two {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
}

.success-banner {
    background: var(--success-soft);
    border: 1px solid #99F6E4;
    color: var(--success);
    border-radius: var(--radius-sm);
    padding: 0.65rem 0.85rem;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    font-size: var(--text-sm);
}

.muted {
    font-size: var(--text-xs);
    color: var(--ink-muted);
}

.saved-list {
    list-style: none;
    margin: 0.65rem 0 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
}

.saved-item {
    display: flex;
    justify-content: space-between;
    font-size: var(--text-xs);
    padding: 0.45rem 0.6rem;
    background: var(--bg-canvas);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
}

.saved-meta {
    color: var(--ink-muted);
}

@media (max-width: 820px) {
    .forms-layout {
        grid-template-columns: 1fr;
    }

    .grid-two {
        grid-template-columns: 1fr;
    }
}
</style>
