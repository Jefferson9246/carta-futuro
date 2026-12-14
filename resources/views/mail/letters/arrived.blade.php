<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Uma carta chegou</title>
</head>
<body style="margin:0;padding:0;background:#faf7f2;font-family:Georgia,'Times New Roman',serif;color:#292524;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf7f2;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
                    <tr>
                        <td style="background:#ffffff;border:1px solid #e7e5e4;border-radius:12px;padding:40px 32px;text-align:center;">
                            <div style="font-size:40px;line-height:1;">&#9993;</div>
                            <h1 style="margin:16px 0 12px;font-size:24px;line-height:1.3;font-weight:600;">
                                @if ($letter->is_to_self)
                                    Uma carta do seu passado chegou
                                @else
                                    {{ $senderLabel }} escreveu uma carta para você
                                @endif
                            </h1>
                            <p style="margin:0 0 28px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.6;color:#57534e;">
                                @if ($letter->is_to_self)
                                    Você escreveu esta carta em <strong>{{ $writtenOn }}</strong> e pediu que ela chegasse hoje.
                                @else
                                    A carta foi escrita em <strong>{{ $writtenOn }}</strong>{{ $letter->recipient_name ? ', para '.$letter->recipient_name : '' }}, e guardada até hoje.
                                @endif
                                Ela está lacrada esperando por você.
                            </p>
                            <a href="{{ $openUrl }}" style="display:inline-block;background:#b45309;color:#ffffff;text-decoration:none;font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;padding:14px 28px;border-radius:8px;">Abrir a carta</a>
                            <p style="margin:28px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.5;color:#a8a29e;">
                                O link é pessoal: quem tiver o link consegue ler a carta. Guarde este e-mail para reler quando quiser.
                            </p>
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
