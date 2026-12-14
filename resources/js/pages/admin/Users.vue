<script setup lang="ts">
import AdminShell from '@/components/admin/AdminShell.vue';
import Pager from '@/components/admin/Pager.vue';
import { Input } from '@/components/ui/input';
import { Head, router } from '@inertiajs/vue3';
import { BadgeCheck, Shield } from 'lucide-vue-next';
import { ref } from 'vue';

interface AdminUser {
    id: number;
    name: string;
    email: string;
    isAdmin: boolean;
    verified: boolean;
    createdAt: string;
    letters: number;
    capsules: number;
}

const props = defineProps<{
    users: { data: AdminUser[]; current_page: number; last_page: number; total: number; prev_page_url: string | null; next_page_url: string | null };
    search: string;
}>();

const query = ref(props.search);
const submit = () => router.get(route('admin.users'), query.value ? { busca: query.value } : {}, { preserveState: true });
</script>

<template>
    <Head title="Usuários · Administração" />

    <AdminShell title="Usuários">
        <form class="flex max-w-sm gap-2" @submit.prevent="submit">
            <Input v-model="query" type="search" placeholder="Buscar por nome ou e-mail" aria-label="Buscar usuários" />
        </form>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-normal">Nome</th>
                        <th class="px-4 py-2 font-normal">E-mail</th>
                        <th class="px-4 py-2 font-normal">Desde</th>
                        <th class="px-4 py-2 text-right font-normal">Cartas</th>
                        <th class="px-4 py-2 text-right font-normal">Cápsulas</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!users.data.length">
                        <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">Nenhum usuário encontrado.</td>
                    </tr>
                    <tr v-for="user in users.data" :key="user.id" class="border-t">
                        <td class="px-4 py-3">
                            <span class="flex items-center gap-1.5">
                                {{ user.name }}
                                <Shield v-if="user.isAdmin" class="size-3.5 text-amber-700 dark:text-amber-400" aria-label="Administrador" />
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="flex items-center gap-1">
                                {{ user.email }}
                                <BadgeCheck v-if="user.verified" class="size-3.5 text-emerald-600" aria-label="E-mail verificado" />
                            </span>
                        </td>
                        <td class="px-4 py-3 tabular-nums">{{ new Date(user.createdAt).toLocaleDateString('pt-BR') }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ user.letters }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ user.capsules }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pager :meta="users" />
    </AdminShell>
</template>
