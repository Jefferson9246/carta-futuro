<script setup lang="ts">
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';

const page = usePage<SharedData>();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-[#faf7f2] text-stone-800 dark:bg-stone-950 dark:text-stone-100">
        <header class="mx-auto flex w-full max-w-5xl items-center justify-between px-6 py-5">
            <Link :href="route('home')" class="flex items-center gap-2 font-serif text-lg font-semibold tracking-tight">
                <Mail class="size-5 text-amber-700 dark:text-amber-400" />
                {{ page.props.name }}
            </Link>
            <nav class="flex items-center gap-1 text-sm">
                <Link :href="route('capsules.create')" class="rounded-md px-3 py-1.5 hover:bg-stone-200/60 dark:hover:bg-stone-800">
                    Cápsula em grupo
                </Link>
                <Link
                    v-if="page.props.auth.user"
                    :href="route('dashboard')"
                    class="rounded-md px-3 py-1.5 hover:bg-stone-200/60 dark:hover:bg-stone-800"
                >
                    Minhas cartas
                </Link>
                <template v-else>
                    <Link :href="route('login')" class="rounded-md px-3 py-1.5 hover:bg-stone-200/60 dark:hover:bg-stone-800">Entrar</Link>
                    <Link
                        :href="route('register')"
                        class="rounded-md border border-stone-300 px-3 py-1.5 hover:bg-stone-200/60 dark:border-stone-700 dark:hover:bg-stone-800"
                    >
                        Criar conta
                    </Link>
                </template>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-5xl flex-1 px-6 pb-16">
            <slot />
        </main>

        <footer class="border-t border-stone-200 py-6 text-center text-xs text-stone-500 dark:border-stone-800">
            {{ page.props.name }} · Escreva hoje, leia no futuro.
        </footer>
    </div>
</template>
