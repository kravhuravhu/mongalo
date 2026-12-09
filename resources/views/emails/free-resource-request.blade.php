@extends('emails.layouts.email')

@section('title', 'Resource Request Received: ' . $order->order_number)

@section('header')
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #0A1F33; padding: 32px 36px 28px; border-bottom: 4px solid #B8926A;">
        <tr>
            <td>
                <table width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: 20px; color: #ffffff; margin: 0;">
                            {{ env('PROJECT_NAME', 'The Collective') }}
                            <span style="color: #B8926A;">· Free Resources</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-top: 8px;">
                            <span style="display: inline-block; padding: 3px 16px; border-radius: 50px; font-family: 'Montserrat', sans-serif; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; background: #B8926A; color: #ffffff;">
                                Request Received
                            </span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('body')
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="padding: 32px 36px 28px;">
        <tr>
            <td>
                <h2 style="font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: 22px; color: #0A1F33; margin: 0 0 10px 0;">
                    Thank you for your request!
                </h2>
                <p style="color: #6A6A7A; font-size: 15px; margin: 0 0 14px 0; line-height: 1.7;">
                    Hello <strong style="color: #0A1F33;">{{ $order->buyer_name }}</strong>,
                </p>
                <p style="color: #6A6A7A; font-size: 15px; margin: 0 0 22px 0; line-height: 1.7;">
                    Thank you for your request. We have recorded your requested free resources below and <strong>we will get back to you with the next collection details</strong> (location, date, and time to collect).
                </p>

                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #F7F4EE; border-radius: 10px; padding: 18px 20px; border: 1px solid rgba(184, 146, 106, 0.12); margin-bottom: 22px;">
                    <tr>
                        <td>
                            <h4 style="font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: 15px; color: #B8926A; margin: 0 0 12px 0;">
                                Request Summary
                            </h4>
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="color: #6A6A7A; font-size: 13px; padding: 6px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.08);">Reference</td>
                                    <td style="font-weight: 700; font-size: 13px; padding: 6px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.08); text-align: right; font-family: monospace; color: #B8926A;">{{ $order->order_number }}</td>
                                </tr>
                                @if($order->collection_location)
                                    <tr>
                                        <td style="color: #6A6A7A; font-size: 13px; padding: 6px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.08);">Your Area / Location</td>
                                        <td style="font-weight: 600; font-size: 13px; padding: 6px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.08); text-align: right; color: #0A1F33;">{{ $order->collection_location }}</td>
                                    </tr>
                                @endif
                                @foreach($items as $item)
                                    <tr>
                                        <td style="color: #0A1F33; font-size: 13px; font-weight: 600; padding: 8px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.08);">
                                            {{ $item->title }} ({{ ucfirst($item->edition) }}) &times; {{ $item->quantity }}
                                        </td>
                                        <td style="font-size: 12px; padding: 8px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.08); text-align: right; color: #155724; font-weight: 600;">
                                            Free
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>
                </table>

                @php $digitalItems = $items->filter(fn ($i) => $i->edition === 'digital' && $i->download_token); @endphp
                @if($digitalItems->isNotEmpty())
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: rgba(184, 146, 106, 0.06); border-radius: 12px; padding: 20px; border: 1px solid rgba(184, 146, 106, 0.15); margin-bottom: 18px;">
                        <tr>
                            <td align="center">
                                <div style="font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: 16px; color: #0A1F33; margin-bottom: 12px;">
                                    Instant Soft Copy Downloads
                                </div>
                                @foreach($digitalItems as $dItem)
                                    <p style="margin: 8px 0;">
                                        <a href="{{ route('payment.download', $dItem->download_token) }}" style="display: inline-block; padding: 10px 26px; border-radius: 50px; background: #B8926A; color: #ffffff; font-family: 'Montserrat', sans-serif; font-weight: 600; font-size: 12px; text-decoration: none;">
                                            Download {{ $dItem->title }}
                                        </a>
                                    </p>
                                @endforeach
                            </td>
                        </tr>
                    </table>
                @endif

                <p style="font-size: 13px; color: #6A6A7A; margin: 0;">
                    Have a question? <a href="{{ route('contact') }}" style="color: #B8926A; font-weight: 600; text-decoration: underline;">Contact us</a> anytime.
                </p>
            </td>
        </tr>
    </table>
@endsection

@section('footer')
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="padding: 20px 36px; border-top: 1px solid rgba(184, 146, 106, 0.08); text-align: center; background: #FBFAF7;">
        <tr>
            <td>
                <p style="font-size: 11px; color: #6A6A7A; margin: 0;">
                    &copy; {{ date('Y') }} {{ env('PROJECT_NAME', 'The Collective') }} &middot; Gauteng, South Africa
                </p>
            </td>
        </tr>
    </table>
@endsection
