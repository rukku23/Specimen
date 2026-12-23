<script setup>
import { ref } from 'vue';
import { apiRequest } from '../api/client';
import { useBoardStore } from '../stores/board';

const emit = defineEmits(['close']);

const boardStore = useBoardStore();
const prompt = ref('');
const loading = ref(false);
const messages = ref([]);
const unconfiguredMsg = ref('');
const errorMsg = ref('');

const quickPrompts = [
    'Summarize the current space and recent activity',
    'Which high-priority bugs are currently open?',
    'Draft a bug report template for a login timeout',
];

async function sendPrompt(text) {
    const q = (text ?? prompt.value).trim();
    if (!q || loading.value) return;

    messages.value.push({ role: 'user', text: q });
    prompt.value = '';
    loading.value = true;
    errorMsg.value = '';
    unconfiguredMsg.value = '';

    try {
        const res = await apiRequest('/ai/ask', {
            method: 'POST',
            body: {
                prompt: q,
                board_id: boardStore.board?.id || null,
            },
        });

        if (!res.configured) {
            unconfiguredMsg.value = res.message;
        } else {
            messages.value.push({ role: 'assistant', text: res.reply });
        }
    } catch (err) {
        errorMsg.value = err.message || 'Could not reach Ask AI.';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <aside class="ai-drawer" aria-label="Ask AI assistant">
        <header class="ai-head">
            <div>
                <h2>Ask AI</h2>
                <p class="ai-sub">Scoped to spaces you own. Actions always require confirmation.</p>
            </div>
            <button type="button" class="btn btn-sm btn-ghost" aria-label="Close Ask AI" @click="emit('close')">
                &times;
            </button>
        </header>

        <div class="ai-body">
            <div v-if="unconfiguredMsg" class="ai-setup-card">
                <strong>AI provider not configured</strong>
                <p>{{ unconfiguredMsg }}</p>
                <RouterLink to="/apps" class="btn btn-primary btn-sm" @click="emit('close')">
                    Open Apps &amp; Connections
                </RouterLink>
            </div>

            <div v-if="errorMsg" class="banner-error">{{ errorMsg }}</div>

            <div v-if="messages.length === 0 && !unconfiguredMsg" class="ai-suggestions">
                <p class="ai-sug-label">Try asking:</p>
                <button
                    v-for="q in quickPrompts"
                    :key="q"
                    type="button"
                    class="ai-chip"
                    @click="sendPrompt(q)"
                >
                    {{ q }}
                </button>
            </div>

            <div class="ai-messages">
                <div
                    v-for="(m, idx) in messages"
                    :key="idx"
                    class="ai-msg"
                    :class="`ai-msg-${m.role}`"
                >
                    {{ m.text }}
                </div>
                <div v-if="loading" class="ai-msg ai-msg-assistant">Thinking…</div>
            </div>
        </div>

        <form class="ai-form" @submit.prevent="sendPrompt()">
            <label for="ai-prompt" class="sr-only">Ask AI</label>
            <input
                id="ai-prompt"
                v-model="prompt"
                type="text"
                class="input"
                placeholder="Ask about this board or draft a bug…"
                :disabled="loading"
            />
            <button type="submit" class="btn btn-primary btn-sm" :disabled="loading || !prompt.trim()">
                Send
            </button>
        </form>
    </aside>
</template>

<style scoped>
.ai-drawer {
    position: fixed;
    top: 52px;
    right: 0;
    bottom: 0;
    width: min(380px, 100vw);
    background: var(--bg-surface);
    border-left: 1px solid var(--border);
    box-shadow: var(--shadow-md);
    z-index: 55;
    display: flex;
    flex-direction: column;
}

.ai-head {
    padding: 0.9rem 1rem;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
}

.ai-sub {
    margin: 0.15rem 0 0;
    font-size: var(--text-xs);
    color: var(--ink-muted);
}

.ai-body {
    flex: 1;
    overflow-y: auto;
    padding: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.ai-setup-card {
    background: var(--bg-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.9rem;
    font-size: var(--text-sm);
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    align-items: flex-start;
}

.ai-setup-card p {
    margin: 0;
    color: var(--ink-secondary);
}

.ai-sug-label {
    margin: 0 0 0.4rem;
    font-size: var(--text-xs);
    font-weight: 700;
    color: var(--ink-muted);
}

.ai-suggestions {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
}

.ai-chip {
    text-align: left;
    background: var(--bg-canvas);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 0.5rem 0.65rem;
    font-size: var(--text-sm);
    cursor: pointer;
}

.ai-chip:hover {
    background: var(--accent-soft);
    border-color: var(--accent);
}

.ai-messages {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.ai-msg {
    padding: 0.6rem 0.75rem;
    border-radius: var(--radius);
    font-size: var(--text-sm);
    white-space: pre-wrap;
}

.ai-msg-user {
    background: var(--accent-soft);
    color: var(--ink);
    align-self: flex-end;
}

.ai-msg-assistant {
    background: var(--bg-subtle);
    color: var(--ink);
    align-self: flex-start;
}

.ai-form {
    padding: 0.75rem;
    border-top: 1px solid var(--border);
    display: flex;
    gap: 0.5rem;
}
</style>
