<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment confirmed · {{ config('app.name') }}</title>
</head>
<body style="margin:0;padding:24px 12px;background:#f7f5f2;color:#382723;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;border:1px solid #eee4dd;border-radius:12px;background:#ffffff;">
                    <tr>
                        <td style="padding:24px 28px;border-bottom:1px solid #eee4dd;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                                <tr>
                                    <td style="padding-right:10px;">
                                        <img src="{{ asset('images/newlogo.jpeg') }}" width="38" height="38" alt="{{ config('app.name') }}" style="display:block;width:38px;height:38px;border-radius:50%;object-fit:cover;">
                                    </td>
                                    <td style="color:#c94f68;font-size:17px;font-weight:bold;">{{ config('app.name') }}<br><span style="color:#806b63;font-size:11px;font-weight:normal;">Order notification</span></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 8px;color:#287348;font-size:12px;font-weight:bold;letter-spacing:.7px;text-transform:uppercase;">Payment confirmed</p>
                            <h1 style="margin:0 0 10px;color:#382723;font-size:24px;line-height:1.25;">Order {{ $order->order_number }} is paid</h1>
                            <p style="margin:0;color:#6f5c55;font-size:14px;line-height:1.6;">CHIP has confirmed payment. Review the order and prepare the cookies for fulfilment.</p>
                            <p style="margin:22px 0 26px;">
                                <a href="{{ route('admin.orders') }}" style="display:inline-block;padding:11px 18px;border-radius:7px;background:#a93450;color:#ffffff;font-size:13px;font-weight:bold;text-decoration:none;">Open order dashboard</a>
                            </p>

                            <h2 style="margin:0 0 10px;color:#382723;font-size:16px;">Customer</h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#fff7f2;">
                                <tr><td style="padding:12px 14px;color:#493832;font-size:13px;line-height:1.7;"><strong>{{ $order->customer_name }}</strong><br>{{ $order->email }}<br>{{ $order->phone }}</td></tr>
                            </table>

                            <h2 style="margin:22px 0 10px;color:#382723;font-size:16px;">Order summary</h2>
                            <table role="table" aria-label="Order items" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
                                <thead>
                                    <tr>
                                        <th align="left" style="padding:10px 8px;background:#a93450;color:#ffffff;">Cookie</th>
                                        <th align="right" style="padding:10px 8px;background:#a93450;color:#ffffff;">Qty</th>
                                        <th align="right" style="padding:10px 8px;background:#a93450;color:#ffffff;">Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->items as $item)
                                        <tr>
                                            <td style="padding:11px 8px;border-bottom:1px solid #f0e4dd;color:#493832;">{{ $item['name'] }}</td>
                                            <td align="right" style="padding:11px 8px;border-bottom:1px solid #f0e4dd;color:#493832;">{{ $item['quantity'] }}</td>
                                            <td align="right" style="padding:11px 8px;border-bottom:1px solid #f0e4dd;color:#493832;">RM {{ number_format((float) $item['price'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:14px;border-collapse:collapse;">
                                <tr>
                                    <td style="padding:6px 0;color:#6f5c55;font-size:13px;">Subtotal</td>
                                    <td align="right" style="padding:6px 0;color:#493832;font-size:13px;">RM {{ number_format((float) $order->subtotal, 2) }}</td>
                                </tr>
                                @if ($order->discount > 0)
                                    <tr>
                                        <td style="padding:6px 0;color:#287348;font-size:13px;">Festive bundle saving</td>
                                        <td align="right" style="padding:6px 0;color:#287348;font-size:13px;">− RM {{ number_format((float) $order->discount, 2) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding:6px 0;color:#6f5c55;font-size:13px;">Delivery charge</td>
                                    <td align="right" style="padding:6px 0;color:#493832;font-size:13px;">{{ $order->delivery_method === 'collection' ? 'Free' : 'RM '.number_format((float) $order->delivery_fee, 2) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 0;color:#6f5c55;font-size:14px;">Total paid</td>
                                    <td align="right" style="padding:12px 0;color:#c94f68;font-size:18px;font-weight:bold;">RM {{ number_format((float) $order->total, 2) }}</td>
                                </tr>
                            </table>

                            <h2 style="margin:18px 0 8px;color:#382723;font-size:16px;">Fulfilment</h2>
                            <p style="margin:0;color:#493832;font-size:13px;line-height:1.7;">
                                {{ $order->delivery_method === 'collection' ? 'Self-collection' : 'Home delivery' }}
                                @if ($order->delivery_address)
                                    <br>{{ $order->delivery_address }}
                                @endif
                            </p>
                            @if ($order->delivery_method === 'home' && $order->delivery_latitude !== null && $order->delivery_longitude !== null)
                                <p style="margin:8px 0 0;font-size:12px;">
                                    <a href="https://www.openstreetmap.org/?mlat={{ $order->delivery_latitude }}&amp;mlon={{ $order->delivery_longitude }}#map=18/{{ $order->delivery_latitude }}/{{ $order->delivery_longitude }}" style="color:#c94f68;">Open delivery pin in OpenStreetMap</a>
                                </p>
                            @endif
                            @if ($order->notes)
                                <p style="margin:12px 0 0;padding:11px 13px;background:#fff7f2;color:#493832;font-size:12px;line-height:1.6;"><strong>Customer notes:</strong> {{ $order->notes }}</p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:16px 24px;border-top:1px solid #eee4dd;color:#806b63;font-size:11px;line-height:1.5;">
                            Automated order notice from {{ config('app.name') }}.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
