<script setup lang="ts">
import type { LetterAttachmentItem } from '@/types';
import { Trash2 } from 'lucide-vue-next';

/** Miniaturas das imagens anexadas; cada uma abre a imagem inteira em outra aba. */
defineProps<{
    attachments: LetterAttachmentItem[];
    removable?: boolean;
    disabled?: boolean;
}>();

const emit = defineEmits<{ remove: [attachment: LetterAttachmentItem] }>();
</script>

<template>
    <div v-if="attachments.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <div v-for="attachment in attachments" :key="attachment.id" class="group relative overflow-hidden rounded-lg border">
            <a :href="attachment.url" target="_blank" rel="noopener" :title="attachment.name">
                <img
                    :src="attachment.url"
                    :alt="attachment.name"
                    loading="lazy"
                    class="aspect-square w-full object-cover transition group-hover:scale-105"
                />
            </a>
            <button
                v-if="removable"
                type="button"
                class="absolute right-1.5 top-1.5 rounded-full bg-black/60 p-1.5 text-white hover:bg-red-700 disabled:opacity-50"
                :disabled="disabled"
                :aria-label="`Remover ${attachment.name}`"
                @click="emit('remove', attachment)"
            >
                <Trash2 class="size-3.5" />
            </button>
        </div>
    </div>
</template>
