<x-mail::message>
# Sua carta está guardada

A carta {!! $letter->is_sealed ? '**selada**' : '**"'.e($letter->subject).'"**' !!} será entregue em **{{ $deliveryDate }}**
@if ($letter->is_to_self)
no seu e-mail.
@else
para {{ $letter->recipient_name ?: $letter->recipient_email }}.
@endif

@if ($letter->is_sealed)
Ela está selada: nem você poderá relê-la até lá. Se mudar de ideia, ainda dá para cancelar o envio pelo link abaixo.
@else
Até lá, você pode ver os detalhes ou cancelar o envio pelo link abaixo.
@endif **Guarde este e-mail**: o link é pessoal e não deve ser compartilhado.

<x-mail::button :url="$manageUrl">
Gerenciar minha carta
</x-mail::button>

Até o futuro,<br>
{{ config('app.name') }}
</x-mail::message>
