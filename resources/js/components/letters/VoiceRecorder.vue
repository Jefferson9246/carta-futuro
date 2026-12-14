<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import type { LetterAttachmentItem, LetterFormData } from '@/types';
import type { InertiaForm } from '@inertiajs/vue3';
import { Mic, Square, Trash2, Undo2 } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

/**
 * Grava uma mensagem de voz no navegador (MediaRecorder) e coloca o arquivo em form.voice.
 * Na edição, mostra a gravação salva e permite removê-la (via form.remove_attachments).
 */
const props = defineProps<{
    form: InertiaForm<LetterFormData>;
    existing?: LetterAttachmentItem | null;
}>();

const MAX_SECONDS = 180;
// Taxa baixa: 3 minutos ficam em torno de 1 MB, bem abaixo do limite do servidor.
const BITS_PER_SECOND = 48_000;

const supported = typeof window !== 'undefined' && 'MediaRecorder' in window && !!navigator.mediaDevices?.getUserMedia;

const recording = ref(false);
const elapsed = ref(0);
const previewUrl = ref<string | null>(null);
const localError = ref('');

let recorder: MediaRecorder | null = null;
let stream: MediaStream | null = null;
let chunks: Blob[] = [];
let timer: ReturnType<typeof setInterval> | null = null;

const existingRemoved = computed(() => !!props.existing && (props.form.remove_attachments ?? []).includes(props.existing.id));
const showExisting = computed(() => !!props.existing && !props.form.voice);

const clock = (seconds: number) => `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;

/** Primeiro formato que o navegador sabe gravar (Safari só grava MP4). */
function pickMimeType(): { mime: string; ext: string } {
    const options = [
        { mime: 'audio/webm;codecs=opus', ext: 'webm' },
        { mime: 'audio/ogg;codecs=opus', ext: 'ogg' },
        { mime: 'audio/mp4', ext: 'm4a' },
    ];
    return options.find((o) => MediaRecorder.isTypeSupported(o.mime)) ?? { mime: '', ext: 'webm' };
}

async function start() {
    localError.value = '';
    try {
        stream = await navigator.mediaDevices.getUserMedia({ audio: true });
    } catch {
        localError.value = 'Não foi possível usar o microfone. Verifique a permissão do navegador.';
        return;
    }

    const { mime, ext } = pickMimeType();
    recorder = new MediaRecorder(stream, { ...(mime ? { mimeType: mime } : {}), audioBitsPerSecond: BITS_PER_SECOND });
    chunks = [];
    recorder.ondataavailable = (event) => event.data.size && chunks.push(event.data);
    recorder.onstop = () => {
        const type = recorder?.mimeType || mime || 'audio/webm';
        const blob = new Blob(chunks, { type });
        setVoice(new File([blob], `mensagem-de-voz.${ext}`, { type: type.split(';')[0] }));
        releaseMicrophone();
    };

    recorder.start();
    recording.value = true;
    elapsed.value = 0;
    timer = setInterval(() => {
        elapsed.value += 1;
        if (elapsed.value >= MAX_SECONDS) stop();
    }, 1000);
}

function stop() {
    if (timer) clearInterval(timer);
    timer = null;
    recording.value = false;
    if (recorder?.state === 'recording') recorder.stop();
}

function setVoice(file: File | null) {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
    previewUrl.value = file ? URL.createObjectURL(file) : null;
    props.form.voice = file;
}

function discard() {
    setVoice(null);
    elapsed.value = 0;
}

function toggleExisting() {
    if (!props.existing) return;
    const id = props.existing.id;
    const list = props.form.remove_attachments ?? [];
    props.form.remove_attachments = list.includes(id) ? list.filter((x) => x !== id) : [...list, id];
}

function releaseMicrophone() {
    stream?.getTracks().forEach((track) => track.stop());
    stream = null;
}

onBeforeUnmount(() => {
    stop();
    releaseMicrophone();
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
});
</script>

<template>
    <div class="grid gap-2">
        <div class="flex items-baseline justify-between gap-2">
            <span class="flex items-center gap-1.5 text-sm font-medium">
                <Mic class="size-4" /> Mensagem de voz <span class="font-normal text-stone-400">(opcional)</span>
            </span>
            <span class="text-xs text-stone-500">até {{ MAX_SECONDS / 60 }} minutos</span>
        </div>

        <!-- Gravação já salva (edição) -->
        <div v-if="showExisting && existing" class="flex items-center gap-2">
            <audio :src="existing.url" controls preload="none" class="h-10 flex-1" :class="{ 'opacity-40': existingRemoved }" />
            <button
                type="button"
                class="rounded-md p-2 text-stone-500 hover:bg-stone-100 dark:hover:bg-stone-800"
                :aria-label="existingRemoved ? 'Manter a gravação' : 'Remover a gravação'"
                @click="toggleExisting"
            >
                <Undo2 v-if="existingRemoved" class="size-4" />
                <Trash2 v-else class="size-4" />
            </button>
        </div>

        <!-- Nova gravação -->
        <div v-if="form.voice && previewUrl" class="flex items-center gap-2">
            <audio :src="previewUrl" controls class="h-10 flex-1" />
            <button
                type="button"
                class="rounded-md p-2 text-stone-500 hover:bg-stone-100 dark:hover:bg-stone-800"
                aria-label="Descartar a gravação"
                @click="discard"
            >
                <Trash2 class="size-4" />
            </button>
        </div>

        <template v-if="!form.voice && (!existing || existingRemoved)">
            <p v-if="!supported" class="text-xs text-stone-500">Seu navegador não permite gravar áudio.</p>
            <button
                v-else-if="!recording"
                type="button"
                class="flex w-fit items-center gap-2 rounded-full border border-stone-300 px-4 py-2 text-sm transition hover:border-amber-500 hover:text-amber-700 dark:border-stone-700 dark:hover:text-amber-300"
                @click="start"
            >
                <Mic class="size-4" /> Gravar
            </button>
            <button
                v-else
                type="button"
                class="flex w-fit items-center gap-2 rounded-full bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700"
                @click="stop"
            >
                <span class="size-2 animate-pulse rounded-full bg-white" />
                <Square class="size-3.5 fill-current" /> Parar · {{ clock(elapsed) }} / {{ clock(MAX_SECONDS) }}
            </button>
        </template>
        <p v-if="existing && !existingRemoved && !form.voice" class="text-xs text-stone-500">Para gravar outra, remova esta primeiro.</p>

        <InputError :message="localError || form.errors.voice" />
    </div>
</template>
