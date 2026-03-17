<script setup>
import MobileBottomNav from '@/Components/Layout/MobileBottomNav.vue';
</script>

<template>
    <div>
        <div class="min-h-screen bg-gray-100 dark:bg-slate-950">
            <!-- Page Heading -->
            <header
                class="bg-white dark:bg-slate-900 shadow"
                v-if="$slots.header"
            >
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main class="pb-24 md:pb-0">
                <slot />
            </main>

            <MobileBottomNav />
        </div>
    </div>
</template>
