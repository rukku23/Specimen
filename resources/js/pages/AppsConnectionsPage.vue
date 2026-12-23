<script setup>
import { onMounted, ref } from 'vue';
import { apiRequest } from '../api/client';
import { useToastStore } from '../stores/toast';

const toast = useToastStore();

const PROVIDER_META = {
    github: {
        category: 'Source Code Management',
        name: 'GitHub',
        desc: 'Fetch open pull request counts using a personal access token (repo scope).',
        fields: [{ key: 'repository', label: 'Repository (owner/repo)', placeholder: 'acme/web-app' }],
    },
    gitlab: {
        category: 'Source Code Management',
        name: 'GitLab',
        desc: 'Connect a GitLab project with an API read token.',
        fields: [{ key: 'project', label: 'Project path', placeholder: 'group/project' }],
    },
    bitbucket: {
        category: 'Source Code Management',
        name: 'Bitbucket',
        desc: 'Connect a Bitbucket workspace repository.',
        fields: [{ key: 'repository', label: 'Workspace/repo', placeholder: 'team/repo' }],
    },
    coding_agent: {
        category: 'Coding Agents',
        name: 'Coding Agent Webhook',
        desc: 'Store a server-side webhook URL for automated coding agents.',
        fields: [{ key: 'endpoint', label: 'Endpoint URL', placeholder: 'https://...' }],
    },
    code_review: {
        category: 'Code Review Tools',
        name: 'Code Review Integration',
        desc: 'Configure an external code review service token.',
        fields: [{ key: 'endpoint', label: 'Service URL', placeholder: 'https://...' }],
    },
    security: {
        category: 'Security Tools',
        name: 'Security Scanner',
        desc: 'Configure vulnerability scanning credentials (Snyk, Dependabot, etc.).',
        fields: [{ key: 'endpoint', label: 'Scanner URL', placeholder: 'https://...' }],
    },
    ai_provider: {
        category: 'Ask AI',
        name: 'AI Provider (OpenAI-compatible)',
        desc: 'Enable the Ask AI assistant drawer using your own API key stored encrypted server-side.',
        fields: [
            { key: 'endpoint', label: 'Chat Completions URL', placeholder: 'https://api.openai.com/v1/chat/completions' },
            { key: 'model', label: 'Model name', placeholder: 'gpt-4o-mini' },
        ],
    },
};

const integrations = ref([]);
const loading = ref(true);
const editingProvider = ref(null);
const formConfig = ref({});
const formToken = ref('');
const saving = ref(false);

async function fetchIntegrations() {
    loading.value = true;
    try {
        integrations.value = await apiRequest('/integrations');
    } catch {
        integrations.value = [];
    } finally {
        loading.value = false;
    }
}

function startConfigure(item) {
    editingProvider.value = item.provider;
    formConfig.value = { ...(item.config || {}) };
    formToken.value = '';
}

async function saveIntegration(provider) {
    saving.value = true;
    try {
        const updated = await apiRequest(`/integrations/${provider}`, {
            method: 'PUT',
            body: {
                config: formConfig.value,
                token: formToken.value || undefined,
            },
        });
        const idx = integrations.value.findIndex((i) => i.provider === provider);
        if (idx !== -1) integrations.value[idx] = updated;
        editingProvider.value = null;
        formToken.value = '';
        toast.success(`${PROVIDER_META[provider].name} configuration saved.`);
    } catch (err) {
        toast.error(err.message);
    } finally {
        saving.value = false;
    }
}

async function disconnect(provider) {
    try {
        await apiRequest(`/integrations/${provider}`, { method: 'DELETE' });
        const idx = integrations.value.findIndex((i) => i.provider === provider);
        if (idx !== -1) {
            integrations.value[idx] = {
                provider,
                status: 'disconnected',
                config: {},
                has_token: false,
                last_checked_at: null,
            };
        }
        toast.success(`${PROVIDER_META[provider].name} disconnected.`);
    } catch (err) {
        toast.error(err.message);
    }
}

onMounted(fetchIntegrations);
</script>

<template>
    <div class="page-wrap">
        <h1>Apps &amp; Connections</h1>
        <p class="page-sub">
            Credentials are encrypted on the server and never exposed in the browser. Services stay disconnected until you add real credentials.
        </p>

        <p v-if="loading" class="muted">Loading connections…</p>

        <div v-else class="providers-grid">
            <article v-for="item in integrations" :key="item.provider" class="provider-card">
                <div class="prov-head">
                    <div>
                        <span class="prov-cat">{{ PROVIDER_META[item.provider]?.category }}</span>
                        <h3>{{ PROVIDER_META[item.provider]?.name }}</h3>
                    </div>
                    <span
                        class="status-badge"
                        :class="item.status === 'configured' ? 'status-on' : 'status-off'"
                    >
                        {{ item.status === 'configured' ? 'Configured' : 'Disconnected' }}
                    </span>
                </div>

                <p class="prov-desc">{{ PROVIDER_META[item.provider]?.desc }}</p>

                <form
                    v-if="editingProvider === item.provider"
                    class="config-form"
                    @submit.prevent="saveIntegration(item.provider)"
                >
                    <div
                        v-for="f in PROVIDER_META[item.provider]?.fields || []"
                        :key="f.key"
                        class="field"
                    >
                        <label :for="`${item.provider}-${f.key}`">{{ f.label }}</label>
                        <input
                            :id="`${item.provider}-${f.key}`"
                            v-model="formConfig[f.key]"
                            type="text"
                            class="input"
                            :placeholder="f.placeholder"
                        />
                    </div>

                    <div class="field">
                        <label :for="`${item.provider}-token`">
                            API Token {{ item.has_token ? '(leave blank to keep existing)' : '' }}
                        </label>
                        <input
                            :id="`${item.provider}-token`"
                            v-model="formToken"
                            type="password"
                            class="input"
                            autocomplete="off"
                            placeholder="Enter token…"
                        />
                    </div>

                    <div class="prov-actions">
                        <button type="submit" class="btn btn-primary btn-sm" :disabled="saving">
                            Save
                        </button>
                        <button type="button" class="btn btn-sm" @click="editingProvider = null">
                            Cancel
                        </button>
                    </div>
                </form>

                <div v-else class="prov-actions">
                    <button type="button" class="btn btn-sm btn-primary" @click="startConfigure(item)">
                        {{ item.status === 'configured' ? 'Configure' : 'Connect' }}
                    </button>
                    <button
                        v-if="item.status === 'configured'"
                        type="button"
                        class="btn btn-sm btn-ghost danger-text"
                        @click="disconnect(item.provider)"
                    >
                        Disconnect
                    </button>
                </div>
            </article>
        </div>
    </div>
</template>

<style scoped>
.page-wrap {
    padding: 1.5rem;
    max-width: 1100px;
}

.page-sub {
    margin: 0.25rem 0 1.25rem;
    color: var(--ink-secondary);
    font-size: var(--text-sm);
}

.providers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1rem;
}

.provider-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
}

.prov-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.5rem;
}

.prov-cat {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--ink-muted);
}

.status-badge {
    font-size: var(--text-xs);
    font-weight: 700;
    padding: 0.12rem 0.5rem;
    border-radius: 999px;
}

.status-on {
    background: var(--success-soft);
    color: var(--success);
}

.status-off {
    background: var(--bg-subtle);
    color: var(--ink-muted);
}

.prov-desc {
    margin: 0;
    font-size: var(--text-xs);
    color: var(--ink-secondary);
}

.prov-actions {
    display: flex;
    gap: 0.45rem;
    margin-top: auto;
}

.danger-text {
    color: var(--danger);
}

.muted {
    font-size: var(--text-sm);
    color: var(--ink-muted);
}
</style>
