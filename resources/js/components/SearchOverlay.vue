<template>
    <div
        v-if="authState.showSearchOverlay"
        class="position-fixed top-0 start-0 end-0 bottom-0 d-flex align-items-start justify-content-center p-3 p-md-5"
        style="background: rgba(8, 8, 12, 0.94); backdrop-filter: blur(16px); z-index: 1060; overflow-y: auto;"
        @click.self="close"
    >
        <div class="w-100" style="max-width: 820px; margin-top: 4vh;">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="text-secondary small">Search Rengoni TV Shows, Movies &amp; Music</span>
                <button class="btn btn-sm btn-rg-glass rounded-circle" @click="close" aria-label="Close search">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="input-group input-group-lg mb-4 shadow-lg">
                <span class="input-group-text bg-dark border-secondary text-secondary">
                    <i class="bi bi-search"></i>
                </span>
                <input
                    ref="inputRef"
                    v-model="query"
                    type="search"
                    class="form-control bg-dark border-secondary text-white shadow-none"
                    placeholder="Type show name, movie, actor, or genre..."
                    @keyup.enter="goBrowse"
                />
                <button class="btn btn-rg-primary px-4" @click="goBrowse">Search</button>
            </div>

            <div v-if="loading" class="d-flex justify-content-center py-4">
                <div class="spinner-border text-danger spinner-border-sm"></div>
            </div>

            <div v-else-if="results.length" class="row g-3">
                <div class="col-12 col-sm-6 col-md-4" v-for="item in results" :key="item.id">
                    <router-link
                        :to="`/program/${item.slug}`"
                        class="rg-card h-100 d-block text-decoration-none"
                        @click="close"
                    >
                        <div class="rg-card-poster is-landscape">
                            <img :src="item.poster_url" :alt="item.title" />
                        </div>
                        <div class="p-2 px-3">
                            <div class="small fw-semibold text-white text-truncate">{{ item.title }}</div>
                            <div class="text-secondary" style="font-size: 0.72rem;">{{ item.category?.name }}</div>
                        </div>
                    </router-link>
                </div>
            </div>

            <div v-else-if="query.trim().length > 1" class="text-center text-secondary py-4">
                No matches found for "{{ query }}".
            </div>
        </div>
    </div>
</template>

<script setup>
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { apiFetch, authState } from '../store/auth';

const router = useRouter();
const query = ref('');
const results = ref([]);
const loading = ref(false);
const inputRef = ref(null);
let debounceTimer = null;

function close() {
    authState.showSearchOverlay = false;
}

function goBrowse() {
    const q = query.value.trim();
    close();
    router.push(q ? { path: '/browse', query: { q } } : { path: '/browse' });
}

function openProgram(item) {
    close();
    router.push(`/program/${item.slug}`);
}

watch(() => authState.showSearchOverlay, async (open) => {
    if (open) {
        await nextTick();
        inputRef.value?.focus();
    }
});

watch(query, (val) => {
    clearTimeout(debounceTimer);
    const trimmed = val.trim();
    if (!trimmed) {
        results.value = [];
        return;
    }
    debounceTimer = setTimeout(async () => {
        loading.value = true;
        try {
            const res = await apiFetch(`/api/programs?q=${encodeURIComponent(trimmed)}`);
            results.value = (res.programs || []).slice(0, 8);
        } finally {
            loading.value = false;
        }
    }, 240);
});

function onKeydown(e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        authState.showSearchOverlay = !authState.showSearchOverlay;
    } else if (e.key === 'Escape' && authState.showSearchOverlay) {
        close();
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>
