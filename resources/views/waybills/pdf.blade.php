<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 34px 38px; }
        body { margin: 0; color: #382723; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        .waybill-paper { padding: 30px; background: #fff; }
        .waybill-header, .waybill-addresses, .waybill-signatures { width: 100%; border-collapse: collapse; }
        .waybill-header { padding-bottom: 16px; border-bottom: 2px solid #bd2029; }
        .waybill-brand { color: #a51d24; font-size: 18px; font-weight: bold; vertical-align: middle; }
        .waybill-brand img { width: 34px; height: 34px; margin-right: 8px; vertical-align: middle; }
        .waybill-brand span { vertical-align: middle; }
        .waybill-brand small { display: block; margin-top: 5px; color: #806b63; font-size: 9px; font-weight: normal; }
        .waybill-title { text-align: right; }
        .waybill-title h1 { margin: 0; color: #a51d24; font-size: 19px; }
        .waybill-title p { margin: 5px 0 0; color: #6f5c55; font-size: 10px; }
        .waybill-addresses { margin-top: 20px; }
        .waybill-addresses td { width: 50%; padding: 13px 15px; vertical-align: top; border: 1px solid #eee4dd; }
        .waybill-addresses td:first-child { background: #fff5ed; }
        .waybill-addresses td:last-child { background: #fff; }
        .waybill-label { display: block; margin-bottom: 8px; color: #967c70; font-size: 8px; font-weight: bold; letter-spacing: .7px; }
        .waybill-addresses strong, .waybill-addresses span { display: block; margin-top: 4px; }
        .waybill-addresses strong { color: #412b25; font-size: 11px; }
        .waybill-meta { width: 100%; margin-top: 16px; border-collapse: collapse; }
        .waybill-meta th, .waybill-meta td { padding: 9px 10px; border: 1px solid #eee4dd; text-align: left; }
        .waybill-meta th { width: 25%; color: #6f5c55; background: #fcf8f5; font-size: 9px; }
        .waybill-items { width: 100%; margin-top: 20px; border-collapse: collapse; }
        .waybill-items th { padding: 10px 8px; color: #fff; background: #af2028; text-align: left; }
        .waybill-items td { padding: 11px 8px; border-bottom: 1px solid #f0e4dd; }
        .waybill-items th:last-child, .waybill-items td:last-child { width: 100px; text-align: center; }
        .waybill-notes { margin-top: 16px; padding: 12px 14px; background: #fff5ed; }
        .waybill-notes strong { display: block; margin-bottom: 5px; color: #6f5c55; font-size: 9px; text-transform: uppercase; }
        .waybill-signatures { margin-top: 28px; }
        .waybill-signatures td { width: 33.33%; padding: 10px 8px; border-top: 1px solid #dfc5b7; color: #6f5c55; font-size: 9px; }
        .waybill-footer { margin-top: 22px; padding-top: 12px; color: #806b63; border-top: 1px dashed #e2cfc3; text-align: center; font-size: 9px; }
    </style>
</head>
<body>
    <article class="waybill-paper">
        @include('waybills.content', ['order' => $order])
    </article>
</body>
</html>
