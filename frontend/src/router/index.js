import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import PublicLayout from '@/layouts/PublicLayout.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import HomePage from '@/pages/public/HomePage.vue';
import CarsPage from '@/pages/public/CarsPage.vue';
import BookingPage from '@/pages/public/BookingPage.vue';
import ReceiptPage from '@/pages/public/ReceiptPage.vue';
import TrackBookingPage from '@/pages/public/TrackBookingPage.vue';
import StaffPortalLogin from '@/pages/public/StaffPortalLogin.vue';
import ForceChangePasswordPage from '@/pages/public/ForceChangePasswordPage.vue';
import DashboardPage from '@/pages/admin/DashboardPage.vue';
import VehiclesPage from '@/pages/admin/VehiclesPage.vue';
import CategoriesPage from '@/pages/admin/CategoriesPage.vue';
import BookingsPage from '@/pages/admin/BookingsPage.vue';
import RentalsPage from '@/pages/admin/RentalsPage.vue';
import PaymentsPage from '@/pages/admin/PaymentsPage.vue';
import MaintenancePage from '@/pages/admin/MaintenancePage.vue';
import ReportsPage from '@/pages/admin/ReportsPage.vue';
import SecurityLogsPage from '@/pages/admin/SecurityLogsPage.vue';
import EmployeesPage from '@/pages/admin/EmployeesPage.vue';

const routes = [
    {
        path: '/',
        component: PublicLayout,
        children: [
            {
                path: '',
                name: 'home',
                component: HomePage,
                meta: { title: 'Car Rental - Home' },
            },
            {
                path: 'cars',
                name: 'cars',
                component: CarsPage,
                meta: { title: 'Car Rental - Cars' },
            },
            {
                path: 'book/:vehicleId?',
                name: 'book',
                component: BookingPage,
                meta: { title: 'Car Rental - Book a Vehicle' },
            },
            {
                path: 'receipt/:referenceCode',
                name: 'receipt',
                component: ReceiptPage,
                meta: { title: 'Car Rental - Booking Receipt' },
            },
            {
                path: 'track',
                name: 'track',
                component: TrackBookingPage,
                meta: { title: 'Car Rental - Track Booking' },
            },
            {
                path: 'staff-portal',
                name: 'staff-portal',
                component: StaffPortalLogin,
                meta: { title: 'Staff Portal', guestOnly: true },
            },
        ],
    },
    {
        path: '/change-password',
        name: 'force-change-password',
        component: ForceChangePasswordPage,
        meta: { title: 'Change Default Password', requiresAuth: true, passwordChangeOnly: true },
    },
    {
        path: '/admin',
        component: AdminLayout,
        meta: { requiresAuth: true },
        children: [
            {
                path: '',
                name: 'admin.dashboard',
                component: DashboardPage,
                meta: { title: 'Admin - Dashboard', pageTitle: 'Dashboard' },
            },
            {
                path: 'vehicles',
                name: 'admin.vehicles',
                component: VehiclesPage,
                meta: { title: 'Admin - Vehicles', pageTitle: 'Vehicles' },
            },
            {
                path: 'categories',
                name: 'admin.categories',
                component: CategoriesPage,
                meta: { title: 'Admin - Categories', pageTitle: 'Vehicle Categories', adminOnly: true },
            },
            {
                path: 'bookings',
                name: 'admin.bookings',
                component: BookingsPage,
                meta: { title: 'Staff - Bookings', pageTitle: 'Bookings' },
            },
            {
                path: 'rentals',
                name: 'admin.rentals',
                component: RentalsPage,
                meta: { title: 'Staff - Rentals', pageTitle: 'Rentals' },
            },
            {
                path: 'payments',
                name: 'admin.payments',
                component: PaymentsPage,
                meta: { title: 'Staff - Payments', pageTitle: 'Payments' },
            },
            {
                path: 'maintenance',
                name: 'admin.maintenance',
                component: MaintenancePage,
                meta: { title: 'Staff - Maintenance', pageTitle: 'Maintenance' },
            },
            {
                path: 'employees',
                name: 'admin.employees',
                component: EmployeesPage,
                meta: { title: 'Admin - Staff Accounts', pageTitle: 'Staff Accounts', adminOnly: true },
            },
            {
                path: 'reports',
                name: 'admin.reports',
                component: ReportsPage,
                meta: { title: 'Admin - Reports', pageTitle: 'Reports', adminOnly: true },
            },
            {
                path: 'security',
                name: 'admin.security',
                component: SecurityLogsPage,
                meta: { title: 'Admin - Security Logs', pageTitle: 'Security Logs', adminOnly: true },
            },
        ],
    },
    {
        path: '/:pathMatch(.*)*',
        redirect: '/',
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior() {
        return { top: 0 };
    },
});

router.beforeEach(async (to) => {
    const authStore = useAuthStore();

    if (authStore.isAuthenticated && !authStore.user) {
        await authStore.fetchUser();
    }

    // Strict first-login password change gate: no other page is accessible until password is changed
    if (authStore.isAuthenticated && authStore.mustChangePassword) {
        if (to.name !== 'force-change-password') {
            return { name: 'force-change-password' };
        }
        return true;
    }

    if (to.name === 'force-change-password') {
        if (!authStore.isAuthenticated) {
            return { name: 'staff-portal' };
        }
        return { name: 'admin.dashboard' };
    }

    if (to.matched.some((record) => record.meta.requiresAuth)) {
        if (!authStore.isAuthenticated) {
            return {
                name: 'staff-portal',
                query: { redirect: to.fullPath },
            };
        }

        if (to.matched.some((record) => record.meta.adminOnly) && !authStore.isAdmin) {
            return { name: 'admin.dashboard' };
        }
    }

    if (to.matched.some((record) => record.meta.guestOnly) && authStore.isAuthenticated) {
        return { name: 'admin.dashboard' };
    }

    return true;
});

router.afterEach((to) => {
    document.title = to.meta.title || 'Car Rental';
});

export default router;
