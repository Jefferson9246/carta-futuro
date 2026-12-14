@if ($letter->is_to_self)
Uma carta do seu passado chegou.

Você escreveu esta carta em {{ $writtenOn }} e pediu que ela chegasse hoje.
@else
{!! $senderLabel !!} escreveu uma carta para você.

A carta foi escrita em {{ $writtenOn }} e guardada até hoje.
@endif

Abrir a carta: {!! $openUrl !!}

O link é pessoal: quem tiver o link consegue ler a carta. Guarde este e-mail para reler quando quiser.

--
Entregue por {{ config('app.name') }} · {{ route('home') }}
