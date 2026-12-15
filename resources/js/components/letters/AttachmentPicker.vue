<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { useUploadLimits } from '@/composables/useUploadLimits';
import type { LetterAttachmentItem, LetterFormData } from '@/types';
import type { InertiaForm } from '@inertiajs/vue3';
import { ImagePlus, Undo2, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

/**
 * Escolha de imagens para anexar à carta, com prévia. Na edição, também
 * mostra os anexos já salvos e permite marcá-los para remoção.
 * Os limites repetem os do servidor (LetterAttachment) para avisar antes do envio.
 */
const props = defineProps<{
    form: InertiaForm<LetterFormData>;
    existing?: LetterAttachmentItem[];
}>();

const MAX_FILES = 5;
const { maxImageBytes, toMb } = useUploadLimits();
const ACCEPTED = ['image/jpeg', 'image/png', 'image/webp'];

const input = ref<HTMLInputElement | null>(null);
const localError = ref('');

const removed = computed(() => props.form.remove_attachments ?? []);
const keptCount = computed(() => (props.existing ?? []).filter((a) => !removed.value.includes(a.id)).length);
const total = computed(() => keptCount.value + props.form.attachments.length);

// Prévias das imagens novas (object URLs liberadas ao sair da página).
const previews = new Map<File, string>();
const previewOf = (file: File) => {
    if (!previews.has(file)) previews.set(file, URL.createObjectURL(file));
    return previews.get(file)!;
};
onBeforeUnmount(() => previews.forEach((url) => URL.revokeObjectURL(url)));

function onSelect(event: Event) {
    const target = event.target as HTMLInputElement;
    const files = Array.from(target.files ?? []);
    target.value = '';
    localError.value = '';

    for (const file of files) {
        if (total.value >= MAX_FILES) {
            localError.value = `A carta pode ter no máximo ${MAX_FILES} imagens.`;
            break;
        }
        if (!ACCEPTED.includes(file.type)) {
            localError.value = `"${file.name}" não é uma imagem JPG, PNG ou WebP.`;
            continue;
        }
        if (file.size > maxImageBytes.value) {
            localError.value = `"${file.name}" tem mais de ${toMb(maxImageBytes.value)} MB.`;
            continue;
        }
        props.form.attachments.push(file);
    }
}

function removeNew(index: number) {
    const [file] = props.form.attachments.splice(index, 1);
    const url = previews.get(file);
    if (url) URL.revokeObjectURL(url);
    previews.delete(file);
    localError.value = '';
}

function toggleExisting(id: number) {
    const list = props.form.remove_attachments ?? [];
    props.form.remove_attachments = list.includes(id) ? list.filter((x) => x !== id) : [...list, id];
    localError.value = '';
}

// Erros do servidor chegam como "attachments", "attachments.0", "attachments.1"…
const serverErrors = computed(() =>
    Object.entries(props.form.errors as Record<string, string>)
        .filter(([key]) => key === 'attachments' || key.startsWith('attachments.'))
        .map(([key, message]) => {
            const index = Number(key.split('.')[1]);
            const file = Number.isNaN(index) ? undefined : props.form.attachments[index];
            return file ? `${file.name}: ${message}` : message;
        }),
);
</script>

<template>
    <div class="grid gap-2">
        <div class="flex items-baseline justify-between gap-2">
            <span class="text-sm font-medium">Imagens <span class="font-normal text-stone-400">(opcional)</span></span>
            <span class="text-xs text-stone-500">{{ total }}/{{ MAX_FILES }} · JPG, PNG ou WebP até {{ toMb(maxImageBytes) }} MB</span>
        </div>

        <div class="grid grid-cols-3 gap-3 sm:grid-cols-5">
            <div
                v-for="attachment in existing ?? []"
                :key="`saved-${attachment.id}`"
                class="relative aspect-square overflow-hidden rounded-lg border border-stone-200 dark:border-stone-700"
            >
                <img
                    :src="attachment.url"
                    :alt="attachment.name"
                    loading="lazy"
                    class="size-full object-cover transition"
                    :class="{ 'opacity-30 grayscale': removed.includes(attachment.id) }"
                />
                <button
                    type="button"
                    class="absolute right-1 top-1 rounded-full bg-black/60 p-1 text-white hover:bg-black/80"
                    :aria-label="removed.includes(attachment.id) ? `Manter ${attachment.name}` : `Remover ${attachment.name}`"
                    @click="toggleExisting(attachment.id)"
                >
                    <Undo2 v-if="removed.includes(attachment.id)" class="size-3.5" />
                    <X v-else class="size-3.5" />
                </button>
            </div>

            <div
                v-for="(file, index) in form.attachments"
                :key="`new-${index}-${file.name}`"
                class="relative aspect-square overflow-hidden rounded-lg border border-amber-300 dark:border-amber-700"
            >
                <img :src="previewOf(file)" :alt="file.name" class="size-full object-cover" />
                <button
                    type="button"
                    class="absolute right-1 top-1 rounded-full bg-black/60 p-1 text-white hover:bg-black/80"
                    :aria-label="`Remover ${file.name}`"
                    @click="removeNew(index)"
                >
                    <X class="size-3.5" />
                </button>
            </div>

            <button
                v-if="total < MAX_FILES"
                type="button"
                class="flex aspect-square flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-stone-300 text-xs text-stone-500 transition hover:border-amber-500 hover:text-amber-700 dark:border-stone-700 dark:hover:border-amber-400 dark:hover:text-amber-300"
                @click="input?.click()"
            >
                <ImagePlus class="size-5" />
                Adicionar
            </button>
        </div>

        <input ref="input" type="file" class="hidden" multiple :accept="ACCEPTED.join(',')" @change="onSelect" />

        <InputError :message="localError" />
        <InputError v-for="message in serverErrors" :key="message" :message="message" />
    </div>
</template>
