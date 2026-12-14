<x-mail::message>
# Sua carta está guardada

A carta **"{{ $letter->subject }}"** será entregue em **{{ $deliveryDate }}**
@if ($letter->is_to_self)
no seu e-mail.
@else
para {{ $letter->recipient_name ?: $letter->recipient_email }}.
@endif

Até lá, você pode ver os detalhes ou cancelar o envio pelo link abaixo. **Guarde este e-mail**: o link é pessoal e não deve ser compartilhado.

<x-mail::button :url="$manageUrl">
Gerenciar minha carta
</x-mail::button>

Até o futuro,<br>
{{ config('app.name') }}
</x-mail::message>
