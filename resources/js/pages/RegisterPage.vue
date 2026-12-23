<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import AuthDemoPreview from '../components/AuthDemoPreview.vue';

const auth = useAuthStore();
const router = useRouter();

const name = ref('');
const email = ref('');
const password = ref('');
const showPassword = ref(false);
const submitting = ref(false);
const generalError = ref('');
const fieldErrors = ref({});

async function submit() {
    fieldErrors.value = {};
    generalError.value = '';

    const localErrors = {};
    if (!name.value.trim()) localErrors.name = ['Please enter your name.'];
    if (!email.value.trim()) localErrors.email = ['Please enter your email address.'];
    if (password.value.length < 8) {
        localErrors.password = ['Password must be at least 8 characters.'];
    }
    if (Object.keys(localErrors).length > 0) {
        fieldErrors.value = localErrors;
        return;
    }

    submitting.value = true;
    try {
        await auth.register(name.value, email.value, password.value);
        router.push({ name: 'boards' });
    } catch (err) {
        if (err.status === 422) {
            fieldErrors.value = err.errors || {};
        } else {
            generalError.value = err.message || 'Unable to register.';
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="auth-layout">
        <div class="auth-form-col">
            <section class="auth-card">
                <div class="auth-brand">
                    <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">
                        <rect x="2" y="3" width="20" height="18" rx="4" fill="#4F46E5" />
                        <rect x="5" y="7" width="4" height="10" rx="1.2" fill="#FFFFFF" />
                        <rect x="10.5" y="7" width="4" height="7" rx="1.2" fill="#C7D2FE" />
                        <rect x="16" y="7" width="3" height="10" rx="1.2" fill="#E0E7FF" />
                    </svg>
                    <span>Specimen</span>
                </div>

                <h1>Create your account</h1>
                <p class="auth-sub">Set up private bug boards for your projects.</p>

                <div v-if="generalError" class="banner-error" role="alert">
                    <span>{{ generalError }}</span>
                </div>

                <form @submit.prevent="submit" novalidate>
                    <div class="field">
                        <label for="reg-name">Name</label>
                        <input
                            id="reg-name"
                            v-model="name"
                            type="text"
                            class="input"
                            :class="{ 'input-error': fieldErrors.name }"
                            autocomplete="name"
                            placeholder="Ada Lovelace"
                            maxlength="100"
                            required
                        />
                        <p v-if="fieldErrors.name" class="field-error">
                            {{ fieldErrors.name[0] }}
                        </p>
                    </div>

                    <div class="field">
                        <label for="reg-email">Email</label>
                        <input
                            id="reg-email"
                            v-model="email"
                            type="email"
                            class="input"
                            :class="{ 'input-error': fieldErrors.email }"
                            autocomplete="email"
                            placeholder="you@company.com"
                            required
                        />
                        <p v-if="fieldErrors.email" class="field-error">
                            {{ fieldErrors.email[0] }}
                        </p>
                    </div>

                    <div class="field">
                        <label for="reg-password">Password (minimum 8 characters)</label>
                        <div class="password-wrap">
                            <input
                                id="reg-password"
                                v-model="password"
                                :type="showPassword ? 'text' : 'password'"
                                class="input password-input"
                                :class="{ 'input-error': fieldErrors.password }"
                                autocomplete="new-password"
                                required
                            />
                            <button
                                type="button"
                                class="password-toggle"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                :aria-pressed="showPassword"
                                @click="showPassword = !showPassword"
                            >
                                {{ showPassword ? 'Hide' : 'Show' }}
                            </button>
                        </div>
                        <p v-if="fieldErrors.password" class="field-error">
                            {{ fieldErrors.password[0] }}
                        </p>
                    </div>

                    <button type="submit" class="btn btn-primary auth-submit" :disabled="submitting">
                        {{ submitting ? 'Creating account…' : 'Create account' }}
                    </button>
                </form>

                <p class="auth-switch">
                    Already have an account?
                    <RouterLink to="/login">Sign in</RouterLink>
                </p>
            </section>
        </div>

        <div class="auth-preview-col">
            <AuthDemoPreview />
        </div>
    </div>
</template>

<style scoped>
.auth-layout {
    flex: 1;
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
    align-items: center;
    gap: 2.5rem;
    max-width: 1120px;
    width: 100%;
    margin: 0 auto;
    padding: 2rem 1.5rem;
}

.auth-form-col {
    display: flex;
    justify-content: center;
}

.auth-card {
    width: min(410px, 100%);
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 1.75rem;
    box-shadow: var(--shadow-sm);
}

.auth-brand {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    font-family: 'Bricolage Grotesque', system-ui, sans-serif;
    font-weight: 700;
    font-size: 1.125rem;
    margin-bottom: 1.25rem;
}

.auth-sub {
    margin: 0.3rem 0 1.35rem;
    color: var(--ink-secondary);
    font-size: 0.9375rem;
}

.password-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.password-input {
    padding-right: 4rem;
}

.password-toggle {
    position: absolute;
    right: 0.45rem;
    background: transparent;
    border: none;
    color: var(--ink-secondary);
    font-size: 0.8rem;
    font-weight: 600;
    padding: 0.25rem 0.45rem;
    border-radius: 4px;
    cursor: pointer;
}

.password-toggle:hover {
    background: var(--bg-subtle);
    color: var(--ink);
}

.auth-submit {
    width: 100%;
    margin-top: 0.35rem;
}

.auth-switch {
    margin: 1.15rem 0 0;
    text-align: center;
    font-size: 0.9rem;
    color: var(--ink-secondary);
}

@media (max-width: 960px) {
    .auth-layout {
        grid-template-columns: 1fr;
        padding: 1.5rem 1rem;
    }

    .auth-preview-col {
        display: none;
    }
}
</style>
