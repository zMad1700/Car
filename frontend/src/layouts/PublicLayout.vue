<template>
    <v-app>
        <v-app-bar color="surface" elevation="0" height="72" class="d-print-none" style="border-bottom: 1px solid #E6E4DD;">
            <v-container fluid class="d-flex align-center ga-4 ga-sm-6 py-0 px-4 px-sm-6">
                <router-link
                    to="/"
                    class="d-flex align-center text-decoration-none flex-shrink-0"
                    style="color: #101D32;"
                >
                    <v-avatar color="primary" size="38" class="mr-3 flex-shrink-0" rounded="lg">
                        <v-icon icon="mdi-car-sports" color="secondary" size="22" />
                    </v-avatar>
                    <div class="text-no-wrap">
                        <div class="font-display text-h6 font-weight-bold" style="line-height: 1.15; color: #101D32;">
                            Car Rental
                        </div>
                        <div class="text-caption" style="color: #777777; font-size: 0.68rem !important; letter-spacing: 0.14em; text-transform: uppercase; line-height: 1.2;">
                            Executive Fleet
                        </div>
                    </div>
                </router-link>

                <v-spacer />

                <!-- Desktop & Tablet Navigation -->
                <div class="d-none d-sm-flex align-center ga-2 flex-shrink-0">
                    <v-btn to="/" variant="text" color="primary" exact class="text-body-2 font-weight-medium">
                        Home
                    </v-btn>
                    <v-btn to="/cars" variant="text" color="primary" class="text-body-2 font-weight-medium">
                        Cars
                    </v-btn>
                    <v-btn to="/track" variant="text" color="primary" class="text-body-2 font-weight-medium">
                        Track Booking
                    </v-btn>
                    <v-btn
                        to="/staff-portal"
                        variant="outlined"
                        color="primary"
                        size="small"
                        rounded="lg"
                        prepend-icon="mdi-login-variant"
                        class="text-body-2 font-weight-semibold ml-1 px-3"
                    >
                        Staff Login
                    </v-btn>
                </div>

                <!-- Mobile Menu Toggle -->
                <v-app-bar-nav-icon
                    class="d-sm-none"
                    color="primary"
                    aria-label="Open navigation menu"
                    @click="mobileDrawer = !mobileDrawer"
                />
            </v-container>
        </v-app-bar>

        <!-- Mobile Navigation Drawer (Vuetify) -->
        <v-navigation-drawer
            v-model="mobileDrawer"
            location="right"
            temporary
            class="d-print-none"
        >
            <div class="pa-4 d-flex align-center justify-space-between" style="border-bottom: 1px solid #E6E4DD;">
                <span class="font-display text-subtitle-1 font-weight-bold" style="color: #101D32;">
                    Menu
                </span>
                <v-btn icon="mdi-close" variant="text" size="small" color="primary" @click="mobileDrawer = false" />
            </div>
            <v-list nav density="comfortable" class="pa-3">
                <v-list-item
                    to="/"
                    exact
                    prepend-icon="mdi-home-outline"
                    title="Home"
                    rounded="lg"
                    color="primary"
                    @click="mobileDrawer = false"
                />
                <v-list-item
                    to="/cars"
                    prepend-icon="mdi-car-multiple"
                    title="Cars"
                    rounded="lg"
                    color="primary"
                    @click="mobileDrawer = false"
                />
                <v-list-item
                    to="/track"
                    prepend-icon="mdi-magnify"
                    title="Track Booking"
                    rounded="lg"
                    color="primary"
                    @click="mobileDrawer = false"
                />
                <v-divider class="my-2" style="border-color: #EFECE6;" />
                <v-list-item
                    to="/staff-portal"
                    prepend-icon="mdi-login-variant"
                    title="Staff Login"
                    rounded="lg"
                    color="primary"
                    @click="mobileDrawer = false"
                />
            </v-list>
        </v-navigation-drawer>

        <v-main class="bg-background">
            <router-view />
        </v-main>

        <v-footer color="primary" class="py-5 d-print-none" style="border-top: 2px solid #C6A15B;">
            <v-container class="d-flex align-center justify-space-between text-body-2">
                <div class="d-flex align-center ga-3">
                    <v-icon icon="mdi-car-sports" color="secondary" size="20" />
                    <span style="color: rgba(255, 255, 255, 0.78);">
                        &copy; {{ currentYear }} Car Rental. Classic Luxury &amp; Mobility.
                    </span>
                </div>

                <v-btn
                    to="/staff-portal"
                    variant="text"
                    size="small"
                    prepend-icon="mdi-login-variant"
                    style="color: rgba(198, 161, 91, 0.85);"
                >
                    Staff Portal
                </v-btn>
            </v-container>
        </v-footer>
    </v-app>
</template>

<script setup>
import { ref } from 'vue';

const currentYear = new Date().getFullYear();
const mobileDrawer = ref(false);
</script>
