<x-mail::message>
# Falta só um passo

Recebemos sua mensagem para a cápsula **"{{ $capsule->title }}"**, que será aberta em **{{ $capsule->formattedOpenDate() }}**.

Confirme o seu e-mail para que ela entre na cápsula:

<x-mail::button :url="$confirmationUrl">
Confirmar minha mensagem
</x-mail::button>

O link vale por {{ $hours }} horas. Se não foi você, ignore este e-mail.

Até o futuro,<br>
{{ config('app.name') }}
</x-mail::message>
