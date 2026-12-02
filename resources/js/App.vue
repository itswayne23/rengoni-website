<template>
    <div class="d-flex flex-column min-vh-100 rg-main-shell">
        <SidebarNav />
        <main class="flex-grow-1">
            <router-view v-slot="{ Component }">
                <transition name="rg-page" mode="out-in">
                    <component :is="Component" />
                </transition>
            </router-view>
        </main>
        <Footer />
        <AuthModal />
        <SearchOverlay />

        <!-- Global OTT Toast -->
        <div v-if="authState.toastMessage" class="rg-toast d-flex align-items-center gap-2 small fw-medium">
            <i class="bi bi-check-circle-fill text-warning"></i>
            <span>{{ authState.toastMessage }}</span>
        </div>

        <!-- Floating Scroll-to-Top -->
        <button
            v-if="showScrollTop"
            type="button"
            class="rg-scroll-top d-none d-lg-flex"
            @click="scrollToTop"
            aria-label="Scroll to top"
        >
            <i class="bi bi-arrow-up"></i>
        </button>
    </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import AuthModal from './components/AuthModal.vue';
import Footer from './components/Footer.vue';
import SearchOverlay from './components/SearchOverlay.vue';
import SidebarNav from './components/SidebarNav.vue';
import { authState, loadCurrentUser } from './store/auth';

const showScrollTop = ref(false);

function onScroll() {
    showScrollTop.value = window.scrollY > 420;
}

function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

onMounted(() => {
    loadCurrentUser();
    window.addEventListener('scroll', onScroll, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('scroll', onScroll);
});
</script>
