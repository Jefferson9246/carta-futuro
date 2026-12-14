<?php

namespace App\Http\Requests;

use App\Models\Capsule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreContributionRequest extends FormRequest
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
        return [
            'author_name' => ['required', 'string', 'max:100'],
            'author_email' => [Rule::requiredIf(! $this->user()), 'nullable', 'email:rfc', 'max:255'],
            'body' => ['required', 'string', 'min:2', 'max:10000'],
            'website' => ['prohibited'],
        ];
    }

    /**
     * Uma mensagem confirmada por e-mail em cada cápsula.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $capsule = Capsule::findByInviteToken((string) $this->route('invite'));
                $email = mb_strtolower((string) ($this->user()?->email ?? $this->input('author_email')));

                if ($capsule && $email && $capsule->contributions()->where('author_email', $email)->whereNotNull('confirmed_at')->exists()) {
                    $validator->errors()->add('author_email', 'Você já deixou uma mensagem nesta cápsula.');
                }
            },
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
            'body.min' => 'Escreva pelo menos :min caracteres.',
            'website.prohibited' => 'Não foi possível enviar a mensagem.',
        ];
    }
}
