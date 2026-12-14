<?php

namespace App\Http\Requests;

use App\Models\LetterAttachment;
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

            'recipient_type' => ['required', Rule::in(['self', 'other'])],
            'recipient_email' => ['required_if:recipient_type,other', 'nullable', 'email:rfc', 'max:255'],
            'recipient_name' => ['nullable', 'string', 'max:100'],

            'is_sealed' => ['nullable', 'boolean'],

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
            'website.prohibited' => 'Não foi possível enviar a carta.',
        ];
    }

    private function validTimezone(): string
    {
        $timezone = (string) $this->input('timezone');

        return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : config('app.timezone');
    }
}
