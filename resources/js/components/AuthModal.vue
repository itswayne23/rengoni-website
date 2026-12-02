<template>
    <div v-if="authState.showAuthModal" class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.75); backdrop-filter: blur(6px);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-secondary" style="background: #171721; border-radius: 16px;">
                <div class="modal-header border-secondary border-opacity-50">
                    <h5 class="modal-title font-display fw-bold">
                        {{ isLogin ? 'Sign In to Rengoni TV' : 'Create Rengoni Account' }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" @click="closeModal"></button>
                </div>

                <div class="modal-body p-4">
                    <div v-if="errorMsg" class="alert alert-danger py-2 small">{{ errorMsg }}</div>

                    <form @submit.prevent="submitForm">
                        <div class="mb-3" v-if="!isLogin">
                            <label class="form-label small text-secondary">Full Name</label>
                            <input v-model="form.name" type="text" class="form-control bg-dark border-secondary text-white" required />
                        </div>

                        <div class="mb-3">
                            <label class="form-label small text-secondary">Email Address</label>
                            <input v-model="form.email" type="email" class="form-control bg-dark border-secondary text-white" required />
                        </div>

                        <div class="mb-3">
                            <label class="form-label small text-secondary">Password</label>
                            <input v-model="form.password" type="password" class="form-control bg-dark border-secondary text-white" required />
                        </div>

                        <div class="mb-3" v-if="!isLogin">
                            <label class="form-label small text-secondary">Confirm Password</label>
                            <input v-model="form.password_confirmation" type="password" class="form-control bg-dark border-secondary text-white" required />
                        </div>

                        <button type="submit" class="btn btn-rg-primary w-100 py-2 mb-3" :disabled="loading">
                            <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
                            {{ isLogin ? 'Sign In' : 'Create Account' }}
                        </button>
                    </form>

                    <div v-if="isLogin" class="p-3 rounded-3 mb-3" style="background: rgba(245, 184, 46, 0.08); border: 1px solid rgba(245, 184, 46, 0.25);">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <div class="small">
                                <div class="text-warning fw-semibold">Demo Account</div>
                                <div class="text-secondary">demo@rengonitv.com / password</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-warning" @click="fillDemo">
                                Auto-Fill
                            </button>
                        </div>
                    </div>

                    <div class="text-center small text-secondary">
                        <template v-if="isLogin">
                            New to Rengoni TV?
                            <a href="#" class="text-white fw-semibold text-decoration-none" @click.prevent="switchMode('register')">Sign up now</a>
                        </template>
                        <template v-else>
                            Already have an account?
                            <a href="#" class="text-white fw-semibold text-decoration-none" @click.prevent="switchMode('login')">Sign in</a>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { apiFetch, authState } from '../store/auth';

const loading = ref(false);
const errorMsg = ref('');

const form = reactive({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const isLogin = computed(() => authState.authMode === 'login');

function closeModal() {
    authState.showAuthModal = false;
    errorMsg.value = '';
}

function switchMode(mode) {
    authState.authMode = mode;
    errorMsg.value = '';
}

function fillDemo() {
    form.email = 'demo@rengonitv.com';
    form.password = 'password';
}

async function submitForm() {
    loading.value = true;
    errorMsg.value = '';
    try {
        const endpoint = isLogin.value ? '/api/auth/login' : '/api/auth/register';
        const data = await apiFetch(endpoint, {
            method: 'POST',
            body: JSON.stringify(form),
        });
        authState.user = data.user;
        closeModal();
        window.dispatchEvent(new CustomEvent('rengoni-auth-changed'));
    } catch (e) {
        errorMsg.value = e.message || 'Authentication failed.';
    } finally {
        loading.value = false;
    }
}
</script>
