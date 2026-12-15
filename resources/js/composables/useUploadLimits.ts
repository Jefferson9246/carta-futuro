import type { LetterFormData, SharedData } from '@/types';
import type { InertiaForm } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Limite próprio do site para cada imagem (LetterAttachment::MAX_SIZE_KB). */
export const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

/** Folga para os campos de texto e o envelope multipart. */
const REQUEST_OVERHEAD_BYTES = 256 * 1024;

const toMb = (bytes: number) => (bytes / 1024 / 1024).toLocaleString('pt-BR', { maximumFractionDigits: 1 });

/**
 * Limites de upload do servidor (php.ini), para avisar antes de enviar um formulário
 * que seria recusado inteiro (o PHP descarta envios acima do post_max_size).
 */
export function useUploadLimits() {
    const page = usePage<SharedData>();

    const maxImageBytes = computed(() => Math.min(MAX_IMAGE_BYTES, page.props.uploadLimits?.maxFileBytes ?? Infinity));

    /** Mensagem de erro se os arquivos do formulário passam do limite por envio; null se cabem. */
    function requestSizeError(form: InertiaForm<LetterFormData>): string | null {
        const limit = page.props.uploadLimits?.maxRequestBytes;
        if (!limit) return null;

        const filesBytes = form.attachments.reduce((sum, file) => sum + file.size, 0) + (form.voice?.size ?? 0);
        if (filesBytes + REQUEST_OVERHEAD_BYTES <= limit) return null;

        return `Os arquivos somam ${toMb(filesBytes)} MB e o limite por envio é de ${toMb(limit - REQUEST_OVERHEAD_BYTES)} MB. Remova uma foto ou use imagens menores.`;
    }

    return { maxImageBytes, requestSizeError, toMb };
}
