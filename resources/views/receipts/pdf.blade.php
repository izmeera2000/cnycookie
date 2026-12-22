<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 38px 42px; }
        body { margin: 0; color: #382723; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        .receipt-header { display: flex; justify-content: space-between; align-items: center; padding-bottom: 15px; border-bottom: 2px solid #a93450; }
        .receipt-logo { color: #a93450; font-size: 16px; font-weight: bold; }
        .receipt-label { text-align: right; color: #c94f68; }
        .receipt-label strong, .receipt-label small { display: block; }
        .receipt-label small { margin-top: 4px; color: #8c736c; font-size: 9px; }
        .receipt-thanks { padding: 21px 0 15px; text-align: center; }
        .receipt-thanks h1 { margin: 0 0 6px; color: #c94f68; font-size: 20px; }
        .receipt-thanks p { margin: 0; color: #806b63; font-size: 10px; }
        .receipt-meta, .receipt-customer { display: flex; justify-content: space-between; gap: 20px; padding: 13px 15px; background: #fff5ed; border-radius: 6px; }
        .receipt-meta > div, .receipt-customer > div { width: 50%; }
        .receipt-meta small, .receipt-customer small, .receipt-meta strong, .receipt-customer strong, .receipt-customer span { display: block; }
        .receipt-meta small, .receipt-customer small { margin-bottom: 5px; color: #967c70; font-size: 8px; letter-spacing: .7px; }
        .receipt-meta strong, .receipt-customer strong { color: #412b25; font-size: 10px; }
        .receipt-customer { margin-top: 10px; background: #fff; border: 1px solid #f0dfd4; }
        .receipt-customer span { margin-top: 4px; color: #806b63; font-size: 9px; }
        .receipt-table { width: 100%; margin-top: 19px; border-collapse: collapse; }
        .receipt-table th { padding: 9px 7px; color: #fff; background: #a93450; text-align: left; }
        .receipt-table td { padding: 10px 7px; border-bottom: 1px solid #f0e4dd; }
        .receipt-table th:nth-child(n+2), .receipt-table td:nth-child(n+2) { text-align: right; }
        .receipt-totals { width: 230px; margin: 12px 0 0 auto; }
        .receipt-totals > div { display: flex; justify-content: space-between; padding: 6px 0; color: #705951; }
        .receipt-grand-total { margin-top: 4px; padding-top: 10px !important; color: #c94f68 !important; border-top: 1px solid #dfc5b7; font-size: 13px; font-weight: bold; }
        .receipt-footer { margin-top: 25px; padding-top: 13px; color: #806b63; border-top: 1px dashed #e2cfc3; text-align: center; }
        .receipt-footer span, .receipt-footer strong { display: block; margin-top: 4px; }
        .receipt-footer strong { color: #c94f68; }
    </style>
</head>
<body><article class="receipt-paper">@include('receipts.content', ['order' => $order])</article></body>
</html>
