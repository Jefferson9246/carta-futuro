<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';

/** Moldura das páginas do admin: layout do app + abas. */
defineProps<{ title: string }>();

const page = usePage<SharedData>();

const tabs = [
    { label: 'Visão geral', route: 'admin.dashboard' },
    { label: 'Cartas', route: 'admin.letters' },
    { label: 'Cápsulas', route: 'admin.capsules' },
    { label: 'Usuários', route: 'admin.users' },
];

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Administração', href: '/admin' }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h1 class="text-2xl font-semibold tracking-tight">{{ title }}</h1>
                <nav class="flex gap-1 rounded-lg border p-1 text-sm">
                    <Link
                        v-for="tab in tabs"
                        :key="tab.route"
                        :href="route(tab.route)"
                        class="rounded-md px-3 py-1.5 transition"
                        :class="route().current(tab.route) ? 'bg-accent font-medium' : 'text-muted-foreground hover:bg-accent/60'"
                    >
                        {{ tab.label }}
                    </Link>
                </nav>
            </div>

            <div
                v-if="page.props.flash.status"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200"
            >
                {{ page.props.flash.status }}
            </div>

            <slot />
        </div>
    </AppLayout>
</template>
