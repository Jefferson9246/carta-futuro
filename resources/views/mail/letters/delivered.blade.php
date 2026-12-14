<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $letter->subject }}</title>
</head>
<body style="margin:0;padding:0;background:#faf7f2;font-family:Georgia,'Times New Roman',serif;color:#292524;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf7f2;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                        <td style="padding:0 8px 20px;font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#78716c;">
                            @if ($letter->is_to_self)
                                Você escreveu esta carta em <strong>{{ $writtenOn }}</strong> e pediu que ela chegasse hoje.
                            @else
                                {{ $senderLabel }} escreveu esta carta para você em <strong>{{ $writtenOn }}</strong> e pediu que ela chegasse hoje.
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border:1px solid #e7e5e4;border-radius:12px;padding:36px 32px;">
                            <h1 style="margin:0 0 24px;font-size:24px;line-height:1.3;font-weight:600;">{{ $letter->subject }}</h1>
                            <div style="font-size:17px;line-height:1.7;">{!! nl2br(e($letter->body)) !!}</div>
                            @if (! $letter->is_to_self && $letter->sender_name)
                                <p style="margin:28px 0 0;font-size:17px;font-style:italic;">— {{ $letter->sender_name }}</p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 8px 0;font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#a8a29e;text-align:center;">
                            Entregue por {{ config('app.name') }} · <a href="{{ route('home') }}" style="color:#b45309;">Escreva uma carta para o futuro</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
