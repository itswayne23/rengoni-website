import { createRouter, createWebHistory } from 'vue-router';
import { appBaseUrl } from './store/auth';
import AdminPage from './pages/AdminPage.vue';
import BrowsePage from './pages/BrowsePage.vue';
import HomePage from './pages/HomePage.vue';
import MyListPage from './pages/MyListPage.vue';
import ProgramDetailPage from './pages/ProgramDetailPage.vue';
import WatchPage from './pages/WatchPage.vue';

const routes = [
    { path: '/', name: 'home', component: HomePage },
    { path: '/browse', name: 'browse', component: BrowsePage },
    { path: '/program/:slug', name: 'program-detail', component: ProgramDetailPage },
    { path: '/watch/:slug', name: 'watch', component: WatchPage },
    { path: '/my-list', name: 'my-list', component: MyListPage },
    { path: '/admin', name: 'admin', component: AdminPage },
    { path: '/:pathMatch(.*)*', redirect: '/' },
];

export default createRouter({
    history: createWebHistory(appBaseUrl),
    routes,
    scrollBehavior() {
        return { top: 0 };
    },
});
