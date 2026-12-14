<x-mail::message>
# Falta só um passo

Recebemos sua carta {!! $letter->is_sealed ? '**selada**' : '**"'.e($letter->subject).'"**' !!}, para ser entregue em **{{ $deliveryDate }}**{{ $letter->is_to_self ? '' : ' para '.($letter->recipient_name ?: $letter->recipient_email) }}.

Para garantir que este e-mail é mesmo seu, confirme o agendamento:

<x-mail::button :url="$confirmationUrl">
Confirmar minha carta
</x-mail::button>

O link vale por {{ $hours }} horas. Se você não escreveu esta carta, ignore este e-mail: nada será enviado.

Até o futuro,<br>
{{ config('app.name') }}
</x-mail::message>
