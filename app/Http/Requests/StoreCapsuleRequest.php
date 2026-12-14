<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCapsuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $timezone = in_array((string) $this->input('timezone'), timezone_identifiers_list(), true)
            ? (string) $this->input('timezone')
            : config('app.timezone');
        $today = CarbonImmutable::now($timezone)->toDateString();
        $tomorrow = CarbonImmutable::now($timezone)->addDay()->toDateString();
        $maxDate = CarbonImmutable::now($timezone)->addYears(StoreLetterRequest::MAX_YEARS_AHEAD)->toDateString();

        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'opens_on' => ['required', 'date_format:Y-m-d', "after_or_equal:{$tomorrow}", "before_or_equal:{$maxDate}"],
            'closes_on' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}", 'before_or_equal:opens_on'],
            'timezone' => ['required', 'timezone:all'],
            'organizer_email' => [Rule::requiredIf(! $this->user()), 'nullable', 'email:rfc', 'max:255'],
            'organizer_name' => ['nullable', 'string', 'max:100'],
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
            'email' => 'Informe um e-mail válido.',
            'max' => 'Texto muito longo (máximo de :max caracteres).',
            'opens_on.after_or_equal' => 'A abertura precisa ser a partir de amanhã.',
            'opens_on.before_or_equal' => 'A abertura pode ser no máximo daqui a '.StoreLetterRequest::MAX_YEARS_AHEAD.' anos.',
            'closes_on.after_or_equal' => 'O prazo para mensagens não pode estar no passado.',
            'closes_on.before_or_equal' => 'O prazo para mensagens precisa terminar até a data de abertura.',
            'website.prohibited' => 'Não foi possível criar a cápsula.',
        ];
    }
}
