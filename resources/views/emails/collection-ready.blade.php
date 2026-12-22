<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your order is ready · {{ config('app.name') }}</title>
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
                                    <td style="color:#c94f68;font-size:17px;font-weight:bold;">{{ config('app.name') }}<br><span style="color:#806b63;font-size:11px;font-weight:normal;">Collection update</span></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 8px;color:#287348;font-size:12px;font-weight:bold;letter-spacing:.7px;text-transform:uppercase;">Ready for collection</p>
                            <h1 style="margin:0 0 10px;color:#382723;font-size:24px;line-height:1.25;">Your cookies are ready, {{ $order->customer_name }}!</h1>
                            <p style="margin:0;color:#6f5c55;font-size:14px;line-height:1.6;">Your self-collection order is ready. Please have your order number available when you come to collect it.</p>
                            <p style="margin:20px 0;padding:14px 16px;background:#fff7f2;border-radius:8px;color:#493832;font-size:14px;">
                                Order number: <strong style="color:#c94f68;">{{ $order->order_number }}</strong>
                            </p>
                            <p style="margin:0;color:#6f5c55;font-size:13px;line-height:1.6;">Thank you for choosing {{ config('app.name') }}. We look forward to seeing you!</p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:16px 24px;border-top:1px solid #eee4dd;color:#806b63;font-size:11px;line-height:1.5;">
                            This is an update about your self-collection order from {{ config('app.name') }}.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
