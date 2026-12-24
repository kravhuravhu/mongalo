<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', env('PROJECT_NAME', 'The Collective'))</title>
    <link rel="stylesheet" href="{{ secure_asset('css/email.css') }}">
</head>
<body style="margin:0; padding:0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f7f5f2; color: #1a1a2e; line-height: 1.6; -webkit-font-smoothing: antialiased;">

{{-- ─── OUTER TABLE ─── --}}
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f7f5f2; padding: 40px 20px;">
    <tr>
        <td align="center">
            {{-- ─── MAIN CONTAINER ─── --}}
            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 600px; background-color: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid rgba(166, 124, 78, 0.08); box-shadow: 0 8px 40px rgba(0, 0, 0, 0.04);">
                <tr>
                    <td style="padding: 0;">

                        {{-- ─── HEADER ─── --}}
                        @hasSection('header')
                            @yield('header')
                        @else
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#0A1F33;border-bottom:4px solid #B8926A;">
                                <tr><td style="padding:28px 36px;font-family:Georgia,serif;font-size:21px;font-weight:700;color:#ffffff;">{{ env('PROJECT_NAME', 'The Collective') }} <span style="color:#B8926A;">| Account updates</span></td></tr>
                            </table>
                        @endif

                        {{-- ─── BODY ─── --}}
                        @hasSection('header')
                            @yield('body')
                        @else
                            <table width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="email-content" style="padding:32px 36px;color:#565e68;font-family:Arial,sans-serif;font-size:15px;line-height:1.75;">
                                @yield('body')
                            </td></tr></table>
                        @endif

                        {{-- ─── FOOTER ─── --}}
                        @hasSection('footer')
                            @yield('footer')
                        @else
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:1px solid #E8DFD2;background:#FBFAF7;">
                                <tr><td align="center" style="padding:20px 36px;color:#6A6A7A;font-size:12px;">&copy; {{ date('Y') }} {{ env('PROJECT_NAME', 'The Collective') }} | Secure account communications</td></tr>
                            </table>
                        @endif

                    </td>
                </tr>
            </table>

            {{-- ─── POSTSCRIPT ─── --}}
            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 600px; margin-top: 16px;">
                <tr>
                    <td align="center" style="font-size: 11px; color: #9a9aae; padding: 8px 16px; text-align: center;">
                        <p style="margin: 0 0 4px 0; color: #9a9aae; font-size: 11px;">
                            <span style="display: inline-block; margin: 0 8px;">&bull;</span>
                            This is a system-generated email from {{ env('PROJECT_NAME', 'The Collective') }}
                            <span style="display: inline-block; margin: 0 8px;">&bull;</span>
                        </p>
                        <p style="margin: 0; color: #9a9aae; font-size: 10px;">
                            If you no longer wish to receive these emails, please <a href="{{ route('contact') }}" style="color: #a67c4e; text-decoration: underline;">contact us</a>.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

</body>
</html>