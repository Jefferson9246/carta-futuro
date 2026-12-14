<script setup lang="ts">
import AdminShell from '@/components/admin/AdminShell.vue';
import Pager from '@/components/admin/Pager.vue';
import { Button } from '@/components/ui/button';
import { Head, router } from '@inertiajs/vue3';
import { RotateCw } from 'lucide-vue-next';

interface AdminCapsule {
    id: string;
    title: string;
    organizer: string;
    status: string;
    statusLabel: string;
    opensAt: string;
    contributions: number;
    canRetry: boolean;
}

defineProps<{
    capsules: {
        data: AdminCapsule[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();

const date = (iso: string) => new Date(iso).toLocaleDateString('pt-BR');
const retry = (capsule: AdminCapsule) => router.post(route('admin.capsules.retry', capsule.id), {}, { preserveScroll: true });
</script>

<template>
    <Head title="Cápsulas · Administração" />

    <AdminShell title="Cápsulas">
        <p class="text-sm text-muted-foreground">As mensagens das cápsulas não aparecem aqui.</p>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-normal">Cápsula</th>
                        <th class="px-4 py-2 font-normal">Organizador</th>
                        <th class="px-4 py-2 font-normal">Situação</th>
                        <th class="px-4 py-2 font-normal">Abertura</th>
                        <th class="px-4 py-2 text-right font-normal">Mensagens</th>
                        <th class="px-4 py-2" />
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!capsules.data.length">
                        <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Nenhuma cápsula.</td>
                    </tr>
                    <tr v-for="capsule in capsules.data" :key="capsule.id" class="border-t">
                        <td class="px-4 py-3 font-medium">{{ capsule.title }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ capsule.organizer }}</td>
                        <td class="px-4 py-3">
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs"
                                :class="capsule.canRetry ? 'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200' : 'bg-muted'"
                            >
                                {{ capsule.statusLabel }}
                            </span>
                        </td>
                        <td class="px-4 py-3 tabular-nums">{{ date(capsule.opensAt) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ capsule.contributions }}</td>
                        <td class="px-4 py-3 text-right">
                            <Button v-if="capsule.canRetry" size="sm" variant="outline" @click="retry(capsule)"
                                ><RotateCw /> Tentar abrir de novo</Button
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pager :meta="capsules" />
    </AdminShell>
</template>
