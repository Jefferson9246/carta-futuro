<x-mail::message>
# {{ $recipientName ? $recipientName.', a' : 'A' }} cápsula foi aberta

A cápsula **"{{ $capsule->title }}"**, criada em {{ $createdOn }}, chegou à data de abertura. Todas as mensagens estão esperando por você.

<x-mail::button :url="$openUrl">
Abrir a cápsula
</x-mail::button>

O link é pessoal. Guarde este e-mail para reler quando quiser.

Até o futuro,<br>
{{ config('app.name') }}
</x-mail::message>
