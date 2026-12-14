<x-mail::message>
# Confirme sua cápsula

Você criou a cápsula **"{{ $capsule->title }}"**, que será aberta em **{{ $capsule->formattedOpenDate() }}**.

Confirme o seu e-mail para receber o link de convite e começar a juntar as mensagens:

<x-mail::button :url="$confirmationUrl">
Confirmar cápsula
</x-mail::button>

O link vale por {{ $hours }} horas. Se não foi você, ignore este e-mail.

Até o futuro,<br>
{{ config('app.name') }}
</x-mail::message>
