<?php

namespace App\Http\Requests;

use App\Models\Letter;
use App\Models\LetterAttachment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class UpdateLetterRequest extends StoreLetterRequest
{
    /**
     * Autoriza antes de validar: carta selada ou de outra pessoa recebe 403,
     * não erros de validação.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('letter')) ?? false;
    }

    /**
     * Mesmas regras da criação, mas o remetente (e-mail da conta) não muda
     * e é possível remover anexos que já existem.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['sender_email'], $rules['website']);

        $rules['remove_attachments'] = ['nullable', 'array'];
        $rules['remove_attachments.*'] = ['integer'];

        return $rules;
    }

    /**
     * Os anexos que ficam somados aos novos não podem passar do limite.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Letter $letter */
                $letter = $this->route('letter');

                $kept = $letter->attachments()
                    ->whereNotIn('id', (array) $this->input('remove_attachments', []))
                    ->count();
                $added = count((array) $this->file('attachments', []));

                if ($kept + $added > LetterAttachment::MAX_PER_LETTER) {
                    $validator->errors()->add('attachments', 'A carta pode ter no máximo '.LetterAttachment::MAX_PER_LETTER.' imagens.');
                }
            },
        ];
    }
}
