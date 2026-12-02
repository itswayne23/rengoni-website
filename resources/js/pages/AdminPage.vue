<template>
    <div class="container-fluid px-3 px-lg-5 rg-page-pad" style="min-height: 82vh;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h2 fw-bold mb-1">Rengoni TV Admin Console</h1>
                <p class="text-secondary small mb-0">Manage shows, YouTube playlists, genres, RMA registration, and users</p>
            </div>
            <button v-if="authState.user?.is_admin" class="btn btn-rg-primary btn-sm px-3 py-2" @click="openProgramModal()">
                <i class="bi bi-plus-lg me-1"></i> Add New Show
            </button>
        </div>

        <div v-if="!authState.loaded" class="d-flex justify-content-center py-5">
            <div class="spinner-border text-danger"></div>
        </div>

        <div v-else-if="!authState.user" class="text-center py-5 rounded-4" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
            <i class="bi bi-shield-lock fs-1 text-warning d-block mb-3"></i>
            <h2 class="h5 text-white">Admin Sign In Required</h2>
            <p class="text-secondary small mb-3">Sign in with an administrator account (e.g. <code>admin@rengonitv.com</code>) to manage Rengoni TV.</p>
            <button class="btn btn-rg-primary" @click="openAuthModal('login')">Sign In</button>
        </div>

        <div v-else-if="!authState.user.is_admin" class="text-center py-5 rounded-4" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
            <i class="bi bi-exclamation-triangle fs-1 text-danger d-block mb-3"></i>
            <h2 class="h5 text-white">Access Denied</h2>
            <p class="text-secondary small mb-3">Your account (<code>{{ authState.user.email }}</code>) does not have administrator privileges.</p>
            <router-link to="/" class="btn btn-rg-glass btn-sm">Return Home</router-link>
        </div>

        <template v-else>
            <!-- Admin Tabs -->
            <div class="d-flex gap-2 overflow-auto pb-2 mb-4">
                <button class="rg-chip fw-semibold" :class="{ active: activeTab === 'overview' }" @click="activeTab = 'overview'">
                    <i class="bi bi-speedometer2"></i> Overview
                </button>
                <button class="rg-chip fw-semibold" :class="{ active: activeTab === 'programs' }" @click="activeTab = 'programs'">
                    <i class="bi bi-collection-play"></i> Shows ({{ programs.length }})
                </button>
                <button class="rg-chip fw-semibold" :class="{ active: activeTab === 'categories' }" @click="activeTab = 'categories'">
                    <i class="bi bi-tags"></i> Categories ({{ categories.length }})
                </button>
                <button class="rg-chip fw-semibold" :class="{ active: activeTab === 'settings' }" @click="activeTab = 'settings'">
                    <i class="bi bi-sliders"></i> RMA &amp; Homepage
                </button>
                <button class="rg-chip fw-semibold" :class="{ active: activeTab === 'users' }" @click="activeTab = 'users'">
                    <i class="bi bi-people"></i> Users ({{ users.length }})
                </button>
            </div>

            <!-- 1. OVERVIEW -->
            <div v-if="activeTab === 'overview'">
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3" v-for="kpi in kpiCards" :key="kpi.label">
                        <div class="p-3 rounded-4 h-100" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
                            <div class="small text-secondary mb-1">{{ kpi.label }}</div>
                            <div class="h3 fw-bold text-white mb-0">{{ kpi.value }}</div>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-4" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
                    <h2 class="h5 fw-bold mb-3">Quick Management</h2>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-rg-primary btn-sm" @click="openProgramModal()"><i class="bi bi-plus-lg me-1"></i>Add Show</button>
                        <button class="btn btn-rg-glass btn-sm" @click="activeTab = 'programs'"><i class="bi bi-trophy me-1"></i>Set #1 / Trending</button>
                        <button class="btn btn-rg-glass btn-sm" @click="activeTab = 'categories'"><i class="bi bi-tags me-1"></i>Manage Genres</button>
                        <button class="btn btn-rg-glass btn-sm" @click="activeTab = 'settings'"><i class="bi bi-file-earmark-pdf me-1"></i>Update RMA PDF</button>
                    </div>
                </div>
            </div>

            <!-- 2. PROGRAMS MANAGER -->
            <div v-if="activeTab === 'programs'">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <input
                        v-model="programSearch"
                        type="search"
                        class="form-control form-control-sm bg-dark border-secondary text-white"
                        style="max-width: 280px;"
                        placeholder="Search shows..."
                    />
                    <select v-model="programCatFilter" class="form-select form-select-sm bg-dark border-secondary text-white w-auto">
                        <option value="">All Categories</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>

                <div class="table-responsive rounded-4" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
                    <table class="table table-dark table-hover align-middle mb-0 small">
                        <thead>
                            <tr class="text-secondary">
                                <th>Show</th>
                                <th>Category</th>
                                <th>Placement</th>
                                <th>YouTube</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(p, idx) in filteredPrograms" :key="p.id">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="text-secondary fw-bold" style="min-width: 24px;">#{{ idx + 1 }}</span>
                                        <img :src="p.poster_url" :alt="p.title" class="rounded" style="width: 56px; height: 34px; object-fit: cover;" />
                                        <div>
                                            <div class="fw-semibold text-white">{{ p.title }}</div>
                                            <div class="text-secondary" style="font-size: 0.72rem;">{{ p.release_year }} • {{ p.age_rating }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-dark border border-secondary">{{ p.category?.name }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button
                                            class="btn btn-sm py-0 px-2"
                                            :class="p.is_featured ? 'btn-danger' : 'btn-outline-secondary'"
                                            style="font-size: 0.72rem;"
                                            @click="toggleFlag(p, 'is_featured')"
                                        >Hero</button>
                                        <button
                                            class="btn btn-sm py-0 px-2"
                                            :class="p.is_trending ? 'btn-warning text-dark' : 'btn-outline-secondary'"
                                            style="font-size: 0.72rem;"
                                            @click="toggleFlag(p, 'is_trending')"
                                        >Trending</button>
                                        <button
                                            class="btn btn-sm py-0 px-2"
                                            :class="p.is_new_release ? 'btn-info text-dark' : 'btn-outline-secondary'"
                                            style="font-size: 0.72rem;"
                                            @click="toggleFlag(p, 'is_new_release')"
                                        >New</button>
                                    </div>
                                </td>
                                <td>
                                    <a v-if="p.youtube_playlist_url" :href="p.youtube_playlist_url" target="_blank" class="text-info text-decoration-none">
                                        <i class="bi bi-youtube text-danger me-1"></i>Playlist
                                    </a>
                                    <span v-else class="text-secondary">—</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-outline-warning btn-sm py-0 px-2 me-1" title="Place #1 Everywhere" @click="makeTop(p)">
                                        #1
                                    </button>
                                    <button class="btn btn-outline-light btn-sm py-0 px-2 me-1" @click="openProgramModal(p)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-outline-danger btn-sm py-0 px-2" @click="deleteProgram(p)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. CATEGORIES MANAGER -->
            <div v-if="activeTab === 'categories'" class="row g-4">
                <div class="col-lg-5">
                    <div class="p-4 rounded-4" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
                        <h3 class="h5 fw-bold mb-3">{{ catForm.id ? 'Edit Category' : 'Add New Category' }}</h3>
                        <form @submit.prevent="saveCategory" class="d-flex flex-column gap-3">
                            <div>
                                <label class="form-label small text-secondary">Category Name</label>
                                <input v-model="catForm.name" type="text" class="form-control bg-dark border-secondary text-white" required />
                            </div>
                            <div>
                                <label class="form-label small text-secondary">Top Group</label>
                                <select v-model="catForm.top_group" class="form-select bg-dark border-secondary text-white">
                                    <option value="serials">TV Serials</option>
                                    <option value="reality">Reality Shows</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label small text-secondary">Bootstrap Icon Class (e.g. bi-film)</label>
                                <input v-model="catForm.icon" type="text" class="form-control bg-dark border-secondary text-white" />
                            </div>
                            <div>
                                <label class="form-label small text-secondary">Sort Order</label>
                                <input v-model.number="catForm.sort_order" type="number" class="form-control bg-dark border-secondary text-white" />
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-rg-primary btn-sm px-4">{{ catForm.id ? 'Update' : 'Create' }}</button>
                                <button v-if="catForm.id" type="button" class="btn btn-rg-glass btn-sm" @click="resetCatForm">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="table-responsive rounded-4" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
                        <table class="table table-dark table-hover align-middle mb-0 small">
                            <thead>
                                <tr class="text-secondary">
                                    <th>Order</th>
                                    <th>Name</th>
                                    <th>Group</th>
                                    <th>Shows</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="c in categories" :key="c.id">
                                    <td>{{ c.sort_order }}</td>
                                    <td><i :class="['bi', c.icon || 'bi-collection', 'me-2', 'text-warning']"></i>{{ c.name }}</td>
                                    <td><span class="badge bg-secondary">{{ c.top_group === 'reality' ? 'Reality Shows' : 'TV Serials' }}</span></td>
                                    <td>{{ c.programs_count ?? '—' }}</td>
                                    <td class="text-end">
                                        <button class="btn btn-outline-light btn-sm py-0 px-2 me-1" @click="editCategory(c)"><i class="bi bi-pencil"></i></button>
                                        <button class="btn btn-outline-danger btn-sm py-0 px-2" @click="deleteCategory(c)"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 4. RMA & HOMEPAGE SETTINGS -->
            <div v-if="activeTab === 'settings'">
                <form @submit.prevent="saveSettings" class="p-4 rounded-4" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <h3 class="h5 fw-bold mb-3">RMA / RGMA Registration Banner</h3>
                            <div class="mb-3 form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="rmaEnabled" v-model="rmaEnabledBool" />
                                <label class="form-check-label" for="rmaEnabled">Show RMA Registration Banner on Homepage</label>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-5">
                                    <label class="form-label small text-secondary">Badge</label>
                                    <input v-model="settingsForm.rma_badge" type="text" class="form-control bg-dark border-secondary text-white" />
                                </div>
                                <div class="col-7">
                                    <label class="form-label small text-secondary">Status Label</label>
                                    <input v-model="settingsForm.rma_status" type="text" class="form-control bg-dark border-secondary text-white" />
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small text-secondary">Banner Title</label>
                                <input v-model="settingsForm.rma_title" type="text" class="form-control bg-dark border-secondary text-white" />
                            </div>
                            <div class="mb-3">
                                <label class="form-label small text-secondary">Description</label>
                                <textarea v-model="settingsForm.rma_description" rows="2" class="form-control bg-dark border-secondary text-white"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small text-secondary">Registration Form PDF URL</label>
                                <input v-model="settingsForm.rma_pdf_url" type="text" class="form-control bg-dark border-secondary text-white" />
                            </div>
                            <div class="mb-3">
                                <label class="form-label small text-secondary">Or Upload New Registration PDF</label>
                                <input type="file" accept="application/pdf" class="form-control bg-dark border-secondary text-white" @change="e => rmaPdfFile = e.target.files[0] || null" />
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <h3 class="h5 fw-bold mb-3">Homepage Carousel Loop Durations (seconds)</h3>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Trending In Assam Today</label>
                                    <input v-model="settingsForm.speed_trending" type="number" min="10" max="120" class="form-control bg-dark border-secondary text-white" />
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary">New Releases (Reverse)</label>
                                    <input v-model="settingsForm.speed_new_releases" type="number" min="10" max="120" class="form-control bg-dark border-secondary text-white" />
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Popular TV Serials</label>
                                    <input v-model="settingsForm.speed_serials" type="number" min="10" max="120" class="form-control bg-dark border-secondary text-white" />
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Comedy &amp; Thriller (Reverse)</label>
                                    <input v-model="settingsForm.speed_comedy" type="number" min="10" max="120" class="form-control bg-dark border-secondary text-white" />
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Reality Shows &amp; Music</label>
                                    <input v-model="settingsForm.speed_reality" type="number" min="10" max="120" class="form-control bg-dark border-secondary text-white" />
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-rg-primary px-4">Save Settings</button>
                    </div>
                </form>
            </div>

            <!-- 5. USERS MANAGER -->
            <div v-if="activeTab === 'users'">
                <div class="table-responsive rounded-4" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
                    <table class="table table-dark table-hover align-middle mb-0 small">
                        <thead>
                            <tr class="text-secondary">
                                <th>Name</th>
                                <th>Email</th>
                                <th>Watchlist</th>
                                <th>Role</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="u in users" :key="u.id">
                                <td class="fw-semibold text-white">{{ u.name }}</td>
                                <td>{{ u.email }}</td>
                                <td>{{ u.watchlists_count }}</td>
                                <td>
                                    <span class="badge" :class="u.is_admin ? 'bg-info text-dark' : 'bg-secondary'">
                                        {{ u.is_admin ? 'Admin' : 'Viewer' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button
                                        v-if="u.id !== authState.user.id"
                                        class="btn btn-outline-warning btn-sm py-0 px-2 me-1"
                                        @click="toggleUserAdmin(u)"
                                    >{{ u.is_admin ? 'Revoke Admin' : 'Make Admin' }}</button>
                                    <button
                                        v-if="u.id !== authState.user.id"
                                        class="btn btn-outline-danger btn-sm py-0 px-2"
                                        @click="deleteUser(u)"
                                    ><i class="bi bi-trash"></i></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>

        <!-- ADD / EDIT SHOW MODAL -->
        <div v-if="showProgramModal" class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.78); backdrop-filter: blur(6px); overflow-y: auto;">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-secondary" style="background: #171721; border-radius: 16px;">
                    <div class="modal-header border-secondary border-opacity-50">
                        <h5 class="modal-title fw-bold">{{ programForm.id ? 'Edit Show' : 'Add New Show' }}</h5>
                        <button type="button" class="btn-close btn-close-white" @click="showProgramModal = false"></button>
                    </div>
                    <form @submit.prevent="saveProgram">
                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label small text-secondary">Show Title *</label>
                                    <input v-model="programForm.title" type="text" class="form-control bg-dark border-secondary text-white" required />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small text-secondary">Category *</label>
                                    <select v-model="programForm.category_id" class="form-select bg-dark border-secondary text-white" required>
                                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small text-secondary">Format</label>
                                    <select v-model="programForm.type" class="form-select bg-dark border-secondary text-white">
                                        <option value="show">TV Show</option>
                                        <option value="music_video">Music / Cultural</option>
                                        <option value="movie">Movie</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small text-secondary">Release Year</label>
                                    <input v-model.number="programForm.release_year" type="number" class="form-control bg-dark border-secondary text-white" required />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small text-secondary">Age Rating</label>
                                    <input v-model="programForm.age_rating" type="text" class="form-control bg-dark border-secondary text-white" />
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary">YouTube Playlist URL</label>
                                    <input v-model="programForm.youtube_playlist_url" type="url" class="form-control bg-dark border-secondary text-white" placeholder="https://youtube.com/playlist?list=..." />
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label small text-secondary">Poster / Thumbnail Image URL</label>
                                    <input v-model="programForm.poster_url" type="text" class="form-control bg-dark border-secondary text-white" />
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small text-secondary">Or Upload Image</label>
                                    <input type="file" accept="image/*" class="form-control bg-dark border-secondary text-white" @change="e => posterFile = e.target.files[0] || null" />
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary">Synopsis *</label>
                                    <textarea v-model="programForm.synopsis" rows="3" class="form-control bg-dark border-secondary text-white" required></textarea>
                                </div>
                                <div class="col-12 d-flex flex-wrap gap-4 pt-1">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="pFeat" v-model="programForm.is_featured" />
                                        <label class="form-check-label small" for="pFeat">Featured in Hero</label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="pTrend" v-model="programForm.is_trending" />
                                        <label class="form-check-label small" for="pTrend">Trending Now</label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="pNew" v-model="programForm.is_new_release" />
                                        <label class="form-check-label small" for="pNew">New Release</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-secondary border-opacity-50">
                            <button type="button" class="btn btn-rg-glass btn-sm" @click="showProgramModal = false">Cancel</button>
                            <button type="submit" class="btn btn-rg-primary btn-sm px-4" :disabled="savingProgram">
                                {{ savingProgram ? 'Saving...' : 'Save Show' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { apiFetch, authState, openAuthModal, showToast } from '../store/auth';

const activeTab = ref('overview');
const stats = reactive({});
const programs = ref([]);
const categories = ref([]);
const users = ref([]);
const settingsForm = reactive({});
const rmaPdfFile = ref(null);

const programSearch = ref('');
const programCatFilter = ref('');
const showProgramModal = ref(false);
const savingProgram = ref(false);
const posterFile = ref(null);

const programForm = reactive({
    id: null,
    title: '',
    category_id: '',
    type: 'show',
    release_year: 2026,
    age_rating: 'U/A 13+',
    youtube_playlist_url: '',
    poster_url: '',
    synopsis: '',
    is_featured: false,
    is_trending: false,
    is_new_release: true,
});

const catForm = reactive({
    id: null,
    name: '',
    top_group: 'serials',
    icon: 'bi-collection-play',
    sort_order: 1,
});

const rmaEnabledBool = computed({
    get: () => settingsForm.rma_enabled !== '0',
    set: (val) => { settingsForm.rma_enabled = val ? '1' : '0'; },
});

const kpiCards = computed(() => [
    { label: 'Total Shows', value: stats.total_programs ?? 0 },
    { label: 'TV Serials', value: stats.serials_count ?? 0 },
    { label: 'Reality Shows', value: stats.reality_count ?? 0 },
    { label: 'Hero Slides', value: stats.featured_count ?? 0 },
    { label: 'Trending Now', value: stats.trending_count ?? 0 },
    { label: 'New Releases', value: stats.new_releases_count ?? 0 },
    { label: 'Categories', value: stats.categories_count ?? 0 },
    { label: 'Registered Users', value: stats.users_count ?? 0 },
]);

const filteredPrograms = computed(() => {
    return programs.value.filter((p) => {
        const matchQ = !programSearch.value.trim() || p.title.toLowerCase().includes(programSearch.value.trim().toLowerCase());
        const matchC = !programCatFilter.value || p.category_id === Number(programCatFilter.value);
        return matchQ && matchC;
    });
});

async function loadAllAdminData() {
    if (!authState.user?.is_admin) return;
    const [dash, progs, cats, sets, usrs] = await Promise.all([
        apiFetch('/api/admin/dashboard'),
        apiFetch('/api/admin/programs'),
        apiFetch('/api/admin/categories'),
        apiFetch('/api/admin/settings'),
        apiFetch('/api/admin/users'),
    ]);
    Object.assign(stats, dash.stats || {});
    programs.value = progs.programs || [];
    categories.value = cats.categories || [];
    Object.assign(settingsForm, sets.settings || {});
    users.value = usrs.users || [];
}

function openProgramModal(p = null) {
    posterFile.value = null;
    if (p) {
        Object.assign(programForm, {
            id: p.id,
            title: p.title,
            category_id: p.category_id,
            type: p.type,
            release_year: p.release_year,
            age_rating: p.age_rating,
            youtube_playlist_url: p.youtube_playlist_url || '',
            poster_url: p.poster_url || '',
            synopsis: p.synopsis || '',
            is_featured: !!p.is_featured,
            is_trending: !!p.is_trending,
            is_new_release: !!p.is_new_release,
        });
    } else {
        Object.assign(programForm, {
            id: null,
            title: '',
            category_id: categories.value[0]?.id || '',
            type: 'show',
            release_year: 2026,
            age_rating: 'U/A 13+',
            youtube_playlist_url: '',
            poster_url: '',
            synopsis: '',
            is_featured: false,
            is_trending: false,
            is_new_release: true,
        });
    }
    showProgramModal.value = true;
}

async function saveProgram() {
    savingProgram.value = true;
    try {
        const fd = new FormData();
        fd.append('title', programForm.title);
        fd.append('category_id', programForm.category_id);
        fd.append('type', programForm.type);
        fd.append('release_year', programForm.release_year);
        fd.append('age_rating', programForm.age_rating || 'U/A 13+');
        fd.append('youtube_playlist_url', programForm.youtube_playlist_url || '');
        fd.append('poster_url', programForm.poster_url || '');
        fd.append('synopsis', programForm.synopsis);
        fd.append('is_featured', programForm.is_featured ? '1' : '0');
        fd.append('is_trending', programForm.is_trending ? '1' : '0');
        fd.append('is_new_release', programForm.is_new_release ? '1' : '0');
        if (posterFile.value) {
            fd.append('poster_file', posterFile.value);
        }

        const url = programForm.id ? `/api/admin/programs/${programForm.id}` : '/api/admin/programs';
        await apiFetch(url, { method: 'POST', body: fd });
        showProgramModal.value = false;
        showToast(programForm.id ? 'Show updated!' : 'Show created!');
        await loadAllAdminData();
    } catch (e) {
        showToast(e.message || 'Failed to save show');
    } finally {
        savingProgram.value = false;
    }
}

async function toggleFlag(p, field) {
    const res = await apiFetch(`/api/admin/programs/${p.id}/toggle`, {
        method: 'POST',
        body: JSON.stringify({ field }),
    });
    Object.assign(p, res.program);
    showToast('Updated placement');
}

async function makeTop(p) {
    await apiFetch(`/api/admin/programs/${p.id}/make-top`, { method: 'POST' });
    showToast(`${p.title} moved to #1 everywhere!`);
    await loadAllAdminData();
}

async function deleteProgram(p) {
    if (!confirm(`Delete "${p.title}"?`)) return;
    await apiFetch(`/api/admin/programs/${p.id}`, { method: 'DELETE' });
    showToast('Show deleted');
    await loadAllAdminData();
}

function editCategory(c) {
    Object.assign(catForm, {
        id: c.id,
        name: c.name,
        top_group: c.top_group || 'serials',
        icon: c.icon || 'bi-collection-play',
        sort_order: c.sort_order || 1,
    });
}

function resetCatForm() {
    Object.assign(catForm, { id: null, name: '', top_group: 'serials', icon: 'bi-collection-play', sort_order: 1 });
}

async function saveCategory() {
    const url = catForm.id ? `/api/admin/categories/${catForm.id}` : '/api/admin/categories';
    const method = catForm.id ? 'PUT' : 'POST';
    await apiFetch(url, { method, body: JSON.stringify(catForm) });
    resetCatForm();
    showToast('Category saved');
    await loadAllAdminData();
}

async function deleteCategory(c) {
    if (!confirm(`Delete category "${c.name}"?`)) return;
    try {
        await apiFetch(`/api/admin/categories/${c.id}`, { method: 'DELETE' });
        showToast('Category deleted');
        await loadAllAdminData();
    } catch (e) {
        showToast(e.message || 'Cannot delete category');
    }
}

async function saveSettings() {
    const fd = new FormData();
    Object.entries(settingsForm).forEach(([k, v]) => fd.append(k, v ?? ''));
    if (rmaPdfFile.value) {
        fd.append('rma_pdf_file', rmaPdfFile.value);
    }
    const res = await apiFetch('/api/admin/settings', { method: 'POST', body: fd });
    Object.assign(settingsForm, res.settings || {});
    rmaPdfFile.value = null;
    showToast('Settings saved!');
}

async function toggleUserAdmin(u) {
    const res = await apiFetch(`/api/admin/users/${u.id}/toggle-admin`, { method: 'POST' });
    Object.assign(u, res.user);
    showToast('User role updated');
}

async function deleteUser(u) {
    if (!confirm(`Delete user "${u.email}"?`)) return;
    await apiFetch(`/api/admin/users/${u.id}`, { method: 'DELETE' });
    showToast('User deleted');
    await loadAllAdminData();
}

watch(() => authState.user, () => {
    loadAllAdminData();
}, { immediate: true });
</script>
