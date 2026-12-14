<x-mail::message>
# Sua cápsula está pronta

A cápsula **"{{ $capsule->title }}"** já pode receber mensagens até **{{ $capsule->formattedCloseDate() }}** e será aberta em **{{ $capsule->formattedOpenDate() }}**.

**Link de convite** (compartilhe com quem vai participar):<br>
{{ $inviteUrl }}

Ninguém lê as mensagens antes da abertura, nem você. Pelo link abaixo você acompanha quem já participou, remove mensagens ou cancela a cápsula. **Ele é só seu: não compartilhe.**

<x-mail::button :url="$manageUrl">
Gerenciar a cápsula
</x-mail::button>

Até o futuro,<br>
{{ config('app.name') }}
</x-mail::message>
