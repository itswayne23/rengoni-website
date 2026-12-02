<template>
    <nav class="navbar navbar-expand-lg fixed-top rg-navbar" :class="{ scrolled: isScrolled }">
        <div class="container-fluid px-3 px-lg-5">
            <router-link to="/" class="rg-brand-logo me-lg-4">
                <span class="rg-logo-pill">
                    <img src="/images/rengoni-logo.png" alt="Rengoni TV" class="rg-logo-img" />
                </span>
            </router-link>

            <button
                class="navbar-toggler border-0 text-white"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#rengoniNav"
                aria-controls="rengoniNav"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <i class="bi bi-list fs-2"></i>
            </button>

            <div class="collapse navbar-collapse" id="rengoniNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1 align-items-lg-center">
                    <li class="nav-item">
                        <router-link class="nav-link rg-nav-link" to="/">Home</router-link>
                    </li>
                    <li class="nav-item">
                        <router-link class="nav-link rg-nav-link" to="/browse?type=show">TV Shows</router-link>
                    </li>
                    <li class="nav-item">
                        <router-link class="nav-link rg-nav-link" to="/browse?type=movie">Movies</router-link>
                    </li>
                    <li class="nav-item">
                        <router-link class="nav-link rg-nav-link" to="/browse?type=music_shorts">Music &amp; Shorts</router-link>
                    </li>
                    <li class="nav-item" v-if="authState.user">
                        <router-link class="nav-link rg-nav-link" to="/my-list">
                            <i class="bi bi-bookmark-heart me-1"></i>My List
                        </router-link>
                    </li>
                </ul>

                <form class="d-flex align-items-center me-lg-3 my-2 my-lg-0" @submit.prevent="submitSearch">
                    <div class="input-group input-group-sm" style="min-width: 180px; max-width: 220px;">
                        <span class="input-group-text bg-dark border-secondary text-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <input
                            v-model="searchQuery"
                            type="search"
                            class="form-control bg-dark border-secondary text-white shadow-none"
                            placeholder="Search shows, movies..."
                            aria-label="Search"
                        />
                    </div>
                </form>

                <div class="d-flex align-items-center gap-2">
                    <template v-if="authState.user">
                        <div class="dropdown">
                            <button
                                class="btn btn-rg-glass btn-sm dropdown-toggle d-flex align-items-center gap-2"
                                type="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >
                                <span
                                    class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold"
                                    style="width: 26px; height: 26px; background: var(--rg-gradient); font-size: 0.78rem;"
                                >
                                    {{ userInitial }}
                                </span>
                                <span class="d-none d-xl-inline">{{ authState.user.name }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark border-secondary shadow-lg">
                                <li>
                                    <router-link class="dropdown-item" to="/my-list">
                                        <i class="bi bi-bookmark-heart me-2"></i>My Watchlist
                                    </router-link>
                                </li>
                                <li><hr class="dropdown-divider border-secondary" /></li>
                                <li>
                                    <button class="dropdown-item text-danger" @click="handleLogout">
                                        <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </template>
                    <template v-else>
                        <button class="btn btn-rg-primary btn-sm px-3" @click="openAuthModal('login')">
                            <i class="bi bi-person-circle me-1"></i> Sign In
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </nav>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { authState, logoutUser, openAuthModal } from '../store/auth';

const router = useRouter();
const isScrolled = ref(false);
const searchQuery = ref('');

const userInitial = computed(() => {
    return authState.user?.name?.charAt(0)?.toUpperCase() || 'R';
});

function onScroll() {
    isScrolled.value = window.scrollY > 30;
}

function submitSearch() {
    const q = searchQuery.value.trim();
    router.push(q ? { path: '/browse', query: { q } } : { path: '/browse' });
}

async function handleLogout() {
    await logoutUser();
    router.push('/');
}

onMounted(() => window.addEventListener('scroll', onScroll, { passive: true }));
onUnmounted(() => window.removeEventListener('scroll', onScroll));
</script>
