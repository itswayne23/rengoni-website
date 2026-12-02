<template>
    <footer class="rg-footer">
        <div class="container-fluid px-3 px-lg-5">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="rg-brand-logo mb-3">
                        <span class="rg-logo-pill">
                            <img :src="`${baseUrl}images/rengoni-logo.png`" alt="Rengoni TV" class="rg-logo-img" />
                        </span>
                    </div>
                    <p class="text-secondary small mb-3" style="max-width: 340px;">
                        Assam's premier destination for original Assamese serials, blockbuster cinema, Bihu specials, and music entertainment.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="#" class="btn btn-rg-glass btn-sm rounded-circle" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                        <a href="#" class="btn btn-rg-glass btn-sm rounded-circle" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="btn btn-rg-glass btn-sm rounded-circle" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="btn btn-rg-glass btn-sm rounded-circle" aria-label="Twitter"><i class="bi bi-twitter-x"></i></a>
                    </div>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <h6 class="text-white fw-semibold mb-3">Explore</h6>
                    <ul class="list-unstyled small d-flex flex-column gap-2">
                        <li><router-link to="/" class="text-secondary text-decoration-none">Home</router-link></li>
                        <li><router-link to="/browse?top=serials" class="text-secondary text-decoration-none">TV Serials</router-link></li>
                        <li><router-link to="/browse?top=reality" class="text-secondary text-decoration-none">Reality Shows</router-link></li>
                        <li><a href="https://rengonitv.com/wp-content/uploads/2026/11/registration_form.pdf" target="_blank" rel="noopener noreferrer" class="text-warning text-decoration-none">RMA 2025/26 Registration</a></li>
                    </ul>
                </div>

                <div class="col-6 col-md-4 col-lg-3">
                    <h6 class="text-white fw-semibold mb-3">Popular Genres</h6>
                    <ul class="list-unstyled small d-flex flex-column gap-2">
                        <li><router-link to="/browse?category=drama-serials" class="text-secondary text-decoration-none">Drama &amp; Serials</router-link></li>
                        <li><router-link to="/browse?category=comedy-satire" class="text-secondary text-decoration-none">Comedy &amp; Satire</router-link></li>
                        <li><router-link to="/browse?category=reality-talent" class="text-secondary text-decoration-none">Reality &amp; Talent</router-link></li>
                        <li><router-link to="/browse?category=bihu-folk" class="text-secondary text-decoration-none">Bihu &amp; Folk</router-link></li>
                    </ul>
                </div>

                <div class="col-md-4 col-lg-3">
                    <h6 class="text-white fw-semibold mb-3">Watch Anywhere</h6>
                    <p class="text-secondary small mb-2">Available on Web, Android TV, iOS &amp; Fire TV Stick.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="rg-badge-meta"><i class="bi bi-google-play me-1"></i>Google Play</span>
                        <span class="rg-badge-meta"><i class="bi bi-apple me-1"></i>App Store</span>
                        <span class="rg-badge-meta"><i class="bi bi-tv me-1"></i>Smart TV</span>
                    </div>
                </div>
            </div>

            <hr class="border-secondary opacity-25 my-4" />
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-secondary">
                <span>&copy; {{ new Date().getFullYear() }} Rengoni TV (AM Television Pvt. Ltd.). All rights reserved.</span>
                <span>Guwahati, Assam • Made for Assamese Entertainment</span>
            </div>
        </div>
    </footer>
</template>

<script setup>
import { appBaseUrl } from '../store/auth';
const baseUrl = appBaseUrl;
</script>
