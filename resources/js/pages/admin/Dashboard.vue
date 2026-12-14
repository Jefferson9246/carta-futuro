<script setup lang="ts">
import AdminShell from '@/components/admin/AdminShell.vue';
import MeterList from '@/components/admin/MeterList.vue';
import MonthlyColumns from '@/components/admin/MonthlyColumns.vue';
import StatTile from '@/components/admin/StatTile.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CircleAlert } from 'lucide-vue-next';
import { computed } from 'vue';

type Item = { key?: string; label: string; value: number };

const props = defineProps<{
    kpis: { users: number; newUsers30d: number; upcoming: number; delivered: number; opened: number; failed: number };
    lettersByStatus: Item[];
    features: { total: number; items: Item[] };
    goalOutcomes: Item[];
    capsules: { collecting: number; opened: number; stuck: number; contributions: number };
    deliveriesByMonth: { month: string; label: string; value: number }[];
}>();

const openRate = computed(() => (props.kpis.delivered ? `${Math.round((props.kpis.opened / props.kpis.delivered) * 100)}%` : '–'));
const goalsTotal = computed(() => props.goalOutcomes.reduce((sum, g) => sum + g.value, 0));
</script>

<template>
    <Head title="Administração" />

    <AdminShell title="Visão geral">
        <div
            v-if="kpis.failed || capsules.stuck"
            class="flex flex-wrap items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-200"
        >
            <CircleAlert class="size-4" />
            <span v-if="kpis.failed">
                {{ kpis.failed }} {{ kpis.failed === 1 ? 'carta falhou' : 'cartas falharam' }} na entrega.
                <Link :href="route('admin.letters', { status: 'failed' })" class="underline underline-offset-2">Ver e reenviar</Link>.
            </span>
            <span v-if="capsules.stuck">
                {{ capsules.stuck }} {{ capsules.stuck === 1 ? 'cápsula está travada' : 'cápsulas estão travadas' }} abrindo.
                <Link :href="route('admin.capsules')" class="underline underline-offset-2">Ver</Link>.
            </span>
        </div>

        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatTile label="Cartas a caminho" :value="kpis.upcoming" />
            <StatTile label="Cartas entregues" :value="kpis.delivered" :detail="`Taxa de abertura: ${openRate}`" />
            <StatTile label="Usuários" :value="kpis.users" :detail="`${kpis.newUsers30d} nos últimos 30 dias`" />
            <StatTile label="Cápsulas recebendo mensagens" :value="capsules.collecting" :detail="`${capsules.opened} já abertas`" />
        </section>

        <section class="rounded-xl border p-5">
            <h2 class="font-medium">Entregas por mês</h2>
            <p class="mb-4 text-sm text-muted-foreground">Cartas entregues nos últimos 12 meses.</p>
            <MonthlyColumns :data="deliveriesByMonth" unit="cartas" />
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border p-5">
                <h2 class="font-medium">Cartas por situação</h2>
                <p class="mb-4 text-sm text-muted-foreground">Todas as cartas já escritas.</p>
                <MeterList :items="lettersByStatus" />
            </section>

            <section class="rounded-xl border p-5">
                <h2 class="font-medium">Uso dos recursos</h2>
                <p class="mb-4 text-sm text-muted-foreground">Entre {{ features.total }} cartas confirmadas.</p>
                <MeterList :items="features.items" :total="features.total" show-percent />
            </section>

            <section class="rounded-xl border p-5">
                <h2 class="font-medium">Metas das cartas entregues</h2>
                <p class="mb-4 text-sm text-muted-foreground">{{ goalsTotal }} metas no total.</p>
                <MeterList :items="goalOutcomes" :total="goalsTotal" show-percent />
            </section>

            <section class="rounded-xl border p-5">
                <h2 class="font-medium">Cápsulas em grupo</h2>
                <p class="mb-4 text-sm text-muted-foreground">{{ capsules.contributions }} mensagens confirmadas no total.</p>
                <MeterList
                    :items="[
                        { label: 'Recebendo mensagens', value: capsules.collecting },
                        { label: 'Abertas', value: capsules.opened },
                        { label: 'Travadas abrindo', value: capsules.stuck },
                    ]"
                />
            </section>
        </div>
    </AdminShell>
</template>
