<?php

namespace App\Http\Requests;

class UpdateLetterRequest extends StoreLetterRequest
{
    /**
     * Mesmas regras da criação, mas o remetente (e-mail da conta) não muda.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['sender_email'], $rules['website']);

        return $rules;
    }
}
