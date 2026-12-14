@if ($letter->is_to_self)
Você escreveu esta carta em {{ $writtenOn }} e pediu que ela chegasse hoje.
@else
{{ $senderLabel }} escreveu esta carta para você em {{ $writtenOn }} e pediu que ela chegasse hoje.
@endif

{!! $letter->subject !!}

{!! $letter->body !!}

@if (! $letter->is_to_self && $letter->sender_name)
— {!! $letter->sender_name !!}
@endif

--
Entregue por {{ config('app.name') }} · {{ route('home') }}
