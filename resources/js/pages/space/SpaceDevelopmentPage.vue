<script setup>
import { onMounted, ref, watch } from 'vue';
import { apiRequest } from '../../api/client';
import { useBoardStore } from '../../stores/board';

const store = useBoardStore();
const metrics = ref(null);
const loading = ref(true);

async function fetchDev() {
    if (!store.board) return;
    loading.value = true;
    try {
        metrics.value = await apiRequest(`/boards/${store.board.id}/development`);
    } catch {
        metrics.value = null;
    } finally {
        loading.value = false;
    }
}

onMounted(fetchDev);
watch(() => store.board?.id, fetchDev);
</script>

<template>
    <div v-if="store.board" class="dev-page">
        <div class="dev-header">
            <div>
                <h2>Development</h2>
                <p class="dev-sub">Real engineering metrics from your board and connected repositories.</p>
            </div>
            <RouterLink to="/apps" class="btn btn-sm btn-primary">Manage connections</RouterLink>
        </div>

        <div v-if="loading" class="state-box">Loading development metrics…</div>

        <template v-else-if="metrics">
            <div v-if="metrics.github_error" class="banner-error">{{ metrics.github_error }}</div>

            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-val">{{ metrics.completed_this_week }}</div>
                    <div class="metric-lbl">Work items completed this week</div>
                </div>
                <div class="metric-card">
                    <div class="metric-val">{{ metrics.connected_repositories }}</div>
                    <div class="metric-lbl">Connected repositories</div>
                </div>
                <div class="metric-card">
                    <div class="metric-val">{{ metrics.open_pull_requests ?? 'Not connected' }}</div>
                    <div class="metric-lbl">Open pull requests</div>
                </div>
                <div class="metric-card">
                    <div class="metric-val">{{ metrics.pr_cycle_time_hours ?? 'Not connected' }}</div>
                    <div class="metric-lbl">PR cycle time</div>
                </div>
                <div class="metric-card">
                    <div class="metric-val">{{ metrics.lead_time_for_changes_hours ?? 'Not connected' }}</div>
                    <div class="metric-lbl">Lead time for changes</div>
                </div>
                <div class="metric-card">
                    <div class="metric-val">{{ metrics.deployment_frequency ?? 'Not connected' }}</div>
                    <div class="metric-lbl">Deployment frequency</div>
                </div>
                <div class="metric-card">
                    <div class="metric-val">{{ metrics.open_vulnerabilities ?? 'Not connected' }}</div>
                    <div class="metric-lbl">Open vulnerabilities</div>
                </div>
                <div class="metric-card">
                    <div class="metric-val">{{ metrics.critical_vulnerabilities ?? 'Not connected' }}</div>
                    <div class="metric-lbl">Critical vulnerabilities</div>
                </div>
            </div>

            <div v-if="metrics.connected_repositories === 0" class="connect-callout">
                <h3>Connect GitHub, GitLab, or Bitbucket</h3>
                <p>
                    No source control provider is connected yet. Add an API token and repository in
                    <strong>Apps &amp; Connections</strong> to fetch live pull request counts.
                </p>
                <RouterLink to="/apps" class="btn btn-sm">Open Apps &amp; Connections</RouterLink>
            </div>
        </template>
    </div>
</template>

<style scoped>
.dev-page {
    padding: 1.15rem 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    max-width: 1120px;
}

.dev-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.dev-sub {
    margin: 0.2rem 0 0;
    font-size: var(--text-sm);
    color: var(--ink-secondary);
}

.metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 0.85rem;
}

.metric-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1rem;
}

.metric-val {
    font-size: var(--text-lg);
    font-weight: 700;
}

.metric-lbl {
    font-size: var(--text-xs);
    color: var(--ink-muted);
    margin-top: 0.2rem;
}

.connect-callout {
    background: var(--bg-surface);
    border: 1px dashed var(--border-strong);
    border-radius: var(--radius);
    padding: 1.25rem;
}

.connect-callout p {
    margin: 0.35rem 0 0.85rem;
    font-size: var(--text-sm);
    color: var(--ink-secondary);
}
</style>
