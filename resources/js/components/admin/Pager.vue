<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

/** Paginação simples a partir do paginator do Laravel. */
defineProps<{
    meta: { current_page: number; last_page: number; total: number; prev_page_url: string | null; next_page_url: string | null };
}>();
</script>

<template>
    <div v-if="meta.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
        <span>Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} no total</span>
        <span class="flex gap-2">
            <Link v-if="meta.prev_page_url" :href="meta.prev_page_url" preserve-scroll class="rounded-md border px-3 py-1 hover:bg-accent"
                >Anterior</Link
            >
            <Link v-if="meta.next_page_url" :href="meta.next_page_url" preserve-scroll class="rounded-md border px-3 py-1 hover:bg-accent"
                >Próxima</Link
            >
        </span>
    </div>
</template>
