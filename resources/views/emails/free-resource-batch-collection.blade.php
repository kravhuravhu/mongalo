@extends('emails.layouts.email')

@section('title', 'Ready for Collection · ' . $order->order_number)

@section('header')
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #0A1F33; padding: 32px 36px 28px; border-bottom: 4px solid #B8926A;">
        <tr>
            <td>
                <table width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: 20px; color: #ffffff;">
                            {{ env('PROJECT_NAME', 'The Collective') }}
                            <span style="color: #B8926A;">· Collection Details</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-top: 8px;">
                            <span style="display: inline-block; padding: 3px 16px; border-radius: 50px; font-family: 'Montserrat', sans-serif; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; background: #28A745; color: #ffffff;">
                                Ready to Collect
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
                    Come and Collect Your Books
                </h2>
                <p style="color: #6A6A7A; font-size: 15px; margin: 0 0 14px 0; line-height: 1.7;">
                    Hello <strong style="color: #0A1F33;">{{ $order->buyer_name }}</strong>,
                </p>
                <p style="color: #6A6A7A; font-size: 15px; margin: 0 0 22px 0; line-height: 1.7;">
                    Your requested free resources are ready! Please use the collection details below to pick up your copies.
                </p>

                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #FBF7F0; border-radius: 12px; padding: 20px; border: 2px solid #B8926A; margin-bottom: 22px;">
                    <tr>
                        <td>
                            <h4 style="font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: 16px; color: #B8926A; margin: 0 0 12px 0;">
                                Collection Location &amp; Time
                            </h4>
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="color: #6A6A7A; font-size: 13px; padding: 6px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.12);">Location</td>
                                    <td style="font-weight: 700; font-size: 13px; padding: 6px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.12); text-align: right; color: #0A1F33;">{{ $batch->location }}</td>
                                </tr>
                                @if($batch->collection_date)
                                    <tr>
                                        <td style="color: #6A6A7A; font-size: 13px; padding: 6px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.12);">Date</td>
                                        <td style="font-weight: 600; font-size: 13px; padding: 6px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.12); text-align: right; color: #0A1F33;">{{ $batch->collection_date->format('l, F j, Y') }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="color: #6A6A7A; font-size: 13px; padding: 6px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.12);">Time</td>
                                    <td style="font-weight: 600; font-size: 13px; padding: 6px 0; border-bottom: 1px solid rgba(184, 146, 106, 0.12); text-align: right; color: #0A1F33;">{{ $batch->collection_time }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #6A6A7A; font-size: 13px; padding: 6px 0;">Reference</td>
                                    <td style="font-weight: 700; font-size: 13px; padding: 6px 0; text-align: right; font-family: monospace; color: #B8926A;">{{ $order->order_number }}</td>
                                </tr>
                            </table>
                            @if($batch->instructions)
                                <p style="margin: 14px 0 0 0; padding: 12px 14px; background: #ffffff; border-radius: 8px; border-left: 3px solid #B8926A; font-size: 13px; color: #0A1F33; line-height: 1.6;">
                                    {{ $batch->instructions }}
                                </p>
                            @endif
                        </td>
                    </tr>
                </table>

                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #F7F4EE; border-radius: 10px; padding: 16px 20px; margin-bottom: 18px;">
                    <tr>
                        <td>
                            <h4 style="font-family: 'Playfair Display', Georgia, serif; font-weight: 700; font-size: 14px; color: #0A1F33; margin: 0 0 10px 0;">
                                Books in Your Request
                            </h4>
                            @foreach($items as $item)
                                @if($item->edition === 'hardcopy')
                                    <p style="margin: 4px 0; font-size: 13px; color: #0A1F33;">
                                        &bull; <strong>{{ $item->title }}</strong> &times; {{ $item->quantity }}
                                    </p>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                </table>

                <p style="font-size: 12px; color: #6A6A7A; margin: 0;">
                    Please bring your reference number (<strong>{{ $order->order_number }}</strong>) when collecting.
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
