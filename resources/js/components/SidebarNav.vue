<template>
    <!-- Desktop SonyLIV-style Expandable Left Icon Sidebar -->
    <aside class="rg-sidebar d-none d-lg-flex">
        <router-link to="/" class="rg-sidebar-logo">
            <span class="rg-logo-pill">
                <img :src="`${baseUrl}images/rengoni-logo.png`" alt="Rengoni TV" class="rg-logo-img" />
            </span>
            <span class="rg-sidebar-brand-label">Rengoni TV</span>
        </router-link>

        <nav class="rg-side-nav">
            <button type="button" class="rg-side-item" style="--i: 0;" @click="authState.showSearchOverlay = true">
                <i class="bi bi-search"></i>
                <span>Search</span>
            </button>

            <router-link to="/" class="rg-side-item" style="--i: 1;">
                <i class="bi bi-house-door-fill"></i>
                <span>Home</span>
            </router-link>

            <router-link to="/my-list" class="rg-side-item" style="--i: 2;">
                <i class="bi bi-plus-lg"></i>
                <span>My List</span>
            </router-link>

            <router-link :to="{ path: '/browse', query: { top: 'serials' } }" class="rg-side-item" style="--i: 3;">
                <i class="bi bi-tv"></i>
                <span>TV Serials</span>
            </router-link>

            <router-link :to="{ path: '/browse', query: { top: 'reality' } }" class="rg-side-item" style="--i: 4;">
                <i class="bi bi-mic-fill"></i>
                <span>Reality Shows</span>
            </router-link>

            <a href="https://rengonitv.com/wp-content/uploads/2026/11/registration_form.pdf" target="_blank" rel="noopener noreferrer" class="rg-side-item" style="--i: 5;">
                <i class="bi bi-trophy-fill text-warning"></i>
                <span>RMA 2026 Form</span>
            </a>

            <router-link to="/browse" class="rg-side-item" style="--i: 6;">
                <i class="bi bi-grid"></i>
                <span>All Genres</span>
            </router-link>

            <router-link v-if="authState.user?.is_admin" to="/admin" class="rg-side-item text-info" style="--i: 7;">
                <i class="bi bi-shield-lock-fill"></i>
                <span>Admin Panel</span>
            </router-link>
        </nav>

        <div class="pt-2">
            <template v-if="authState.user">
                <button type="button" class="rg-side-item text-warning" style="--i: 8;" @click="handleLogout" title="Sign Out">
                    <i class="bi bi-person-circle"></i>
                    <span>{{ authState.user.name }} • Sign Out</span>
                </button>
            </template>
            <template v-else>
                <button type="button" class="rg-side-item" style="--i: 8;" @click="openAuthModal('login')">
                    <i class="bi bi-person-circle"></i>
                    <span>Sign In</span>
                </button>
            </template>
        </div>
    </aside>

    <!-- Mobile / Tablet Top Navbar -->
    <nav class="navbar navbar-dark fixed-top rg-mobile-header d-lg-none px-3">
        <router-link to="/" class="text-decoration-none d-flex align-items-center">
            <span class="rg-logo-pill">
                <img :src="`${baseUrl}images/rengoni-logo.png`" alt="Rengoni TV" class="rg-logo-img" />
            </span>
        </router-link>

        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-rg-glass btn-sm px-2 py-1" @click="authState.showSearchOverlay = true" aria-label="Search">
                <i class="bi bi-search"></i>
            </button>
            <button
                v-if="!authState.user"
                class="btn btn-rg-primary btn-sm px-3 py-1"
                @click="openAuthModal('login')"
            >
                Sign In
            </button>
            <button
                class="btn btn-rg-glass btn-sm px-2 py-1"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#mobileMenu"
                aria-label="Menu"
            >
                <i class="bi bi-list fs-5"></i>
            </button>
        </div>
    </nav>

    <!-- Mobile Offcanvas Drawer -->
    <div class="offcanvas offcanvas-start text-bg-dark d-lg-none" tabindex="-1" id="mobileMenu" style="background: #0e0e14;">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
            <span class="rg-logo-pill">
                <img :src="`${baseUrl}images/rengoni-logo.png`" alt="Rengoni TV" class="rg-logo-img" />
            </span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-2">
            <router-link to="/" class="btn btn-dark text-start" data-bs-dismiss="offcanvas"><i class="bi bi-house-door me-2"></i>Home</router-link>
            <router-link to="/my-list" class="btn btn-dark text-start" data-bs-dismiss="offcanvas"><i class="bi bi-plus-lg me-2"></i>My List</router-link>
            <router-link :to="{ path: '/browse', query: { top: 'serials' } }" class="btn btn-dark text-start" data-bs-dismiss="offcanvas"><i class="bi bi-tv me-2"></i>TV Serials</router-link>
            <router-link :to="{ path: '/browse', query: { top: 'reality' } }" class="btn btn-dark text-start" data-bs-dismiss="offcanvas"><i class="bi bi-mic-fill me-2"></i>Reality Shows</router-link>
            <a href="https://rengonitv.com/wp-content/uploads/2026/11/registration_form.pdf" target="_blank" rel="noopener noreferrer" class="btn btn-dark text-start text-warning"><i class="bi bi-trophy-fill me-2"></i>RMA 2026 Form</a>
            <router-link to="/browse" class="btn btn-dark text-start" data-bs-dismiss="offcanvas"><i class="bi bi-grid me-2"></i>All Genres</router-link>
            <router-link v-if="authState.user?.is_admin" to="/admin" class="btn btn-dark text-start text-info" data-bs-dismiss="offcanvas"><i class="bi bi-shield-lock-fill me-2"></i>Admin Panel</router-link>
            <hr class="border-secondary opacity-25" />
            <button v-if="authState.user" class="btn btn-outline-danger text-start" data-bs-dismiss="offcanvas" @click="handleLogout">
                <i class="bi bi-box-arrow-right me-2"></i>Sign Out ({{ authState.user.name }})
            </button>
        </div>
    </div>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { appBaseUrl, authState, logoutUser, openAuthModal } from '../store/auth';

const router = useRouter();
const baseUrl = appBaseUrl;

async function handleLogout() {
    await logoutUser();
    router.push('/');
}
</script>
