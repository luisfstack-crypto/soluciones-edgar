<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;color:#334155;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.6;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f1f5f9" style="width:100%;background-color:#f1f5f9;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <!--[if mso]>
                <table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td>
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="width:100%;max-width:600px;table-layout:fixed;background-color:#ffffff;border:1px solid #cbd5e1;">
                    <tr>
                        <td bgcolor="#0369a1" height="5" style="height:5px;font-size:0;line-height:0;background-color:#0369a1;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td bgcolor="#ffffff" style="padding:24px;background-color:#ffffff;border-bottom:1px solid #e2e8f0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="left">
                                        @if(is_file(public_path('images/logo.png')) && is_readable(public_path('images/logo.png')))
                                            {{-- Brevo's API uses a public URL; other mail transports can embed the local logo. --}}
                                            @if(isset($message) && config('mail.default') !== 'brevo')
                                                <img src="{{ $message->embed(public_path('images/logo.png')) }}" alt="Soluciones Edgar" width="180" height="65" style="display:block;width:180px;height:65px;max-width:100%;border:0;color:#0f172a;font-size:18px;font-weight:bold;">
                                            @else
                                                <img src="{{ asset('images/logo.png') }}" alt="Soluciones Edgar" width="180" height="65" style="display:block;width:180px;height:65px;max-width:100%;border:0;color:#0f172a;font-size:18px;font-weight:bold;">
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                                <tr><td style="padding-top:4px;font-size:13px;color:#475569;line-height:20px;">Soluciones Edgar</td></tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 24px;color:#334155;font-size:16px;line-height:1.6;word-wrap:break-word;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td bgcolor="#f8fafc" style="padding:20px 24px;background-color:#f8fafc;border-top:1px solid #e2e8f0;color:#475569;font-size:13px;line-height:1.6;">
                            @yield('footer')
                        </td>
                    </tr>
                </table>
                <!--[if mso]>
                </td></tr></table>
                <![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
