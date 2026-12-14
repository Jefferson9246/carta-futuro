<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Hourglass, LoaderCircle, Users } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    invite: string;
    capsule: {
        title: string;
        description: string | null;
        organizerName: string | null;
        openDate: string;
        closeDate: string;
        contributionsCount: number;
        acceptsContributions: boolean;
        isOpen: boolean;
    };
}>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);

const form = useForm({
    author_name: user.value?.name ?? '',
    author_email: '',
    body: '',
    website: '',
});

const submit = () => form.post(route('capsules.contribute', props.invite), { preserveScroll: true });
</script>

<template>
    <Head :title="capsule.title">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <PublicLayout>
        <section class="mx-auto max-w-2xl pb-8 pt-10 text-center">
            <p class="flex items-center justify-center gap-1.5 text-sm uppercase tracking-wide text-stone-500">
                <Users class="size-4" /> {{ capsule.organizerName ? `${capsule.organizerName} convidou você` : 'Cápsula do tempo em grupo' }}
            </p>
            <h1 class="mt-2 font-serif text-4xl font-semibold tracking-tight">{{ capsule.title }}</h1>
            <p v-if="capsule.description" class="mt-4 whitespace-pre-line text-lg text-stone-600 dark:text-stone-400">{{ capsule.description }}</p>
            <p class="mt-4 text-sm text-stone-500">
                Abre em <strong>{{ capsule.openDate }}</strong> ·
                {{ capsule.contributionsCount === 1 ? '1 pessoa já participou' : `${capsule.contributionsCount} pessoas já participaram` }}
            </p>
        </section>

        <div
            v-if="!capsule.acceptsContributions"
            class="mx-auto max-w-xl rounded-2xl border border-dashed border-stone-300 p-8 text-center dark:border-stone-700"
        >
            <Hourglass class="mx-auto size-10 text-stone-400" />
            <p class="mt-3 font-medium">{{ capsule.isOpen ? 'Esta cápsula já foi aberta.' : 'Esta cápsula não recebe mais mensagens.' }}</p>
            <p class="mt-1 text-sm text-stone-500">
                {{ capsule.isOpen ? 'Quem participou recebeu o link por e-mail.' : `Ela será aberta em ${capsule.openDate}.` }}
            </p>
        </div>

        <form
            v-else
            class="mx-auto grid max-w-2xl gap-6 rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-stone-800 dark:bg-stone-900 sm:p-8"
            @submit.prevent="submit"
        >
            <div class="grid gap-2">
                <Label for="body">Sua mensagem</Label>
                <textarea
                    id="body"
                    v-model="form.body"
                    rows="10"
                    maxlength="10000"
                    required
                    placeholder="O que você quer dizer para todo mundo no dia da abertura?"
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 font-serif text-base leading-relaxed shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                />
                <InputError :message="form.errors.body" />
                <p class="text-xs text-stone-500">Ninguém lê antes de {{ capsule.openDate }}. Mensagens aceitas até {{ capsule.closeDate }}.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="author_name">Como você assina</Label>
                    <Input id="author_name" v-model="form.author_name" maxlength="100" required autocomplete="name" />
                    <InputError :message="form.errors.author_name" />
                </div>
                <div v-if="!user" class="grid gap-2">
                    <Label for="author_email">Seu e-mail</Label>
                    <Input id="author_email" v-model="form.author_email" type="email" required autocomplete="email" />
                    <InputError :message="form.errors.author_email" />
                </div>
            </div>
            <p v-if="!user" class="-mt-3 text-xs text-stone-500">Vamos confirmar o e-mail. É por ele que você recebe a cápsula aberta.</p>
            <InputError v-else :message="form.errors.author_email" />

            <div class="hidden" aria-hidden="true">
                <label for="website">Não preencha este campo</label>
                <input id="website" v-model="form.website" type="text" tabindex="-1" autocomplete="off" />
            </div>
            <InputError :message="form.errors.website" />

            <Button type="submit" size="lg" class="w-full" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                Colocar na cápsula
            </Button>
        </form>
    </PublicLayout>
</template>
