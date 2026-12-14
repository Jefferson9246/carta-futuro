<?php

namespace App\Http\Requests;

use App\Enums\LetterStatus;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\LetterGoal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreLetterRequest extends FormRequest
{
    public const MAX_YEARS_AHEAD = 50;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $timezone = $this->validTimezone();
        $tomorrow = CarbonImmutable::now($timezone)->addDay()->toDateString();
        $maxDate = CarbonImmutable::now($timezone)->addYears(self::MAX_YEARS_AHEAD)->toDateString();

        return [
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:20000'],
            'deliver_on' => ['required', 'date_format:Y-m-d', "after_or_equal:{$tomorrow}", "before_or_equal:{$maxDate}"],
            'timezone' => ['required', 'timezone:all'],

            // Visitantes informam o próprio e-mail; usuários logados usam o da conta.
            'sender_email' => [Rule::requiredIf(! $this->user()), 'nullable', 'email:rfc', 'max:255'],
            'sender_name' => ['nullable', 'string', 'max:100'],

            'recipient_type' => ['required', Rule::in($this->allowedRecipientTypes())],
            'recipient_email' => ['required_if:recipient_type,other', 'nullable', 'email:rfc', 'max:255'],
            'recipient_name' => ['nullable', 'string', 'max:100'],

            'is_sealed' => ['nullable', 'boolean'],

            'goals' => ['nullable', 'array', 'max:'.LetterGoal::MAX_PER_LETTER],
            'goals.*' => ['nullable', 'string', 'max:'.LetterGoal::MAX_LENGTH],

            // Link de leitura da carta que está sendo respondida.
            'reply_token' => ['nullable', 'string', 'max:100'],

            'attachments' => ['nullable', 'array', 'max:'.LetterAttachment::MAX_PER_LETTER],
            'attachments.*' => [
                'bail',
                File::image()->types(LetterAttachment::ALLOWED_TYPES)->max(LetterAttachment::MAX_SIZE_KB),
            ],

            // Honeypot anti-robô: campo invisível que deve ficar vazio.
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Este campo é obrigatório.',
            'required_if' => 'Informe o e-mail de quem vai receber a carta.',
            'email' => 'Informe um e-mail válido.',
            'max' => 'Texto muito longo (máximo de :max caracteres).',
            'body.min' => 'Escreva pelo menos :min caracteres.',
            'deliver_on.date_format' => 'Escolha uma data válida.',
            'deliver_on.after_or_equal' => 'A data de entrega precisa ser a partir de amanhã.',
            'deliver_on.before_or_equal' => 'A data de entrega pode ser no máximo daqui a '.self::MAX_YEARS_AHEAD.' anos.',
            'timezone.timezone' => 'Fuso horário inválido.',
            'attachments.max' => 'Anexe no máximo :max imagens.',
            'attachments.*.uploaded' => 'Não foi possível enviar esta imagem. Tente um arquivo menor.',
            'attachments.*.image' => 'Envie apenas imagens JPG, PNG ou WebP.',
            'attachments.*.mimes' => 'Envie apenas imagens JPG, PNG ou WebP.',
            'attachments.*.max' => 'Cada imagem pode ter no máximo '.(LetterAttachment::MAX_SIZE_KB / 1024).' MB.',
            'goals.max' => 'Escreva no máximo :max metas.',
            'goals.*.max' => 'Cada meta pode ter no máximo :max caracteres.',
            'website.prohibited' => 'Não foi possível enviar a carta.',
        ];
    }

    private ?Letter $replyParent = null;

    private bool $replyParentResolved = false;

    /**
     * Carta entregue que está sendo respondida, encontrada pelo link de leitura.
     * Token inválido é ignorado: a carta é criada normalmente, sem vínculo.
     */
    public function replyParent(): ?Letter
    {
        if (! $this->replyParentResolved) {
            $token = $this->input('reply_token');
            $parent = is_string($token) && $token !== '' ? Letter::findByOpenToken($token) : null;

            $this->replyParent = $parent?->status === LetterStatus::Delivered ? $parent : null;
            $this->replyParentResolved = true;
        }

        return $this->replyParent;
    }

    /**
     * "sender" (para quem escreveu a carta original, sem revelar o e-mail dela)
     * só vale ao responder uma carta recebida de outra pessoa.
     *
     * @return list<string>
     */
    protected function allowedRecipientTypes(): array
    {
        $parent = $this->replyParent();

        return $parent && ! $parent->is_to_self ? ['self', 'other', 'sender'] : ['self', 'other'];
    }

    private function validTimezone(): string
    {
        $timezone = (string) $this->input('timezone');

        return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : config('app.timezone');
    }
}
