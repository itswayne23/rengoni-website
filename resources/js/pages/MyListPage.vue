<template>
    <div class="container-fluid px-3 px-lg-5 rg-page-pad" style="min-height: 75vh;">
        <h1 class="h2 fw-bold mb-1">My List</h1>
        <p class="text-secondary small mb-4">Your saved Rengoni TV serials, reality shows, and music playlists</p>

        <div v-if="!authState.loaded || loading" class="d-flex justify-content-center py-5">
            <div class="spinner-border text-danger"></div>
        </div>

        <div v-else-if="!authState.user" class="text-center py-5">
            <i class="bi bi-person-lock fs-1 text-warning d-block mb-3"></i>
            <h2 class="h5 text-white">Sign in to view your Watchlist</h2>
            <p class="text-secondary small mb-3">Save your favorite Rengoni TV serials and keep track of your shows.</p>
            <button class="btn btn-rg-primary" @click="openAuthModal('login')">Sign In</button>
        </div>

        <template v-else>
            <div v-if="!programs.length" class="text-center py-5 rounded-4 mb-5" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
                <i class="bi bi-bookmark-plus fs-1 text-secondary d-block mb-2"></i>
                <h3 class="h5 text-white">Your watchlist is empty</h3>
                <p class="text-secondary small mb-3">Tap the + button on any show to save it here.</p>
                <router-link to="/browse" class="btn btn-rg-primary btn-sm">Explore Catalog</router-link>
            </div>

            <div v-else class="row g-3 g-md-4 mb-5">
                <div class="col-12 col-sm-6 col-md-4 col-xl-3" v-for="program in programs" :key="program.id">
                    <ProgramCard :program="program" :landscape="true" class="w-100" style="flex: unset;" />
                </div>
            </div>
        </template>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import ProgramCard from '../components/ProgramCard.vue';
import { apiFetch, authState, openAuthModal } from '../store/auth';

const loading = ref(false);
const programs = ref([]);

async function loadWatchlist() {
    if (!authState.user) {
        programs.value = [];
        return;
    }
    loading.value = true;
    try {
        const wlRes = await apiFetch('/api/watchlist');
        programs.value = wlRes.programs || [];
        authState.watchlistIds = programs.value.map((p) => p.id);
    } finally {
        loading.value = false;
    }
}

watch(() => authState.user, () => {
    loadWatchlist();
}, { immediate: true });
</script>
