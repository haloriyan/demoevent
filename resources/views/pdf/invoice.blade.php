
@php
    $ticket = $trx->ticket;
    $user = $trx->user;
    $workshops = json_decode($trx->workshops, true) ?? [];

    $eventName = env('EVENT_NAME');
    $amount = number_format($trx->payment_amount, 0, ',', '.');
    $invoiceDate = \Carbon\Carbon::parse($trx->created_at)->format('d M Y');
    $paymentStatus = strtoupper($trx->payment_status);
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        @page {
            size: A4;
            margin: 12mm;
        }

        html, body {
            width: auto;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 10pt;
            color: #292929;
            line-height: 1.5;
            background: #ffffff;
        }

        /* MAIN WRAPPER */

        .invoice-wrapper {
            width: auto;
            padding: 12mm;
            margin: 0;
            background: #ffffff;
        }

        /* HEADER */

        .header {
            width: 100%;
            border-bottom: 2px solid #b84f26;
            padding-bottom: 22px;
            margin-bottom: 30px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .brand-icon {
            width: 44px;
            height: 44px;
            background: #b84f26;
            color: #ffffff;
            text-align: center;
            vertical-align: middle;
            font-size: 18pt;
            font-weight: bold;
        }

        .brand-info {
            padding-left: 12px;
            vertical-align: middle;
        }

        .brand-name {
            font-size: 15pt;
            font-weight: bold;
            color: #b84f26;
        }

        .brand-caption {
            font-size: 7pt;
            color: #888888;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .invoice-meta {
            text-align: right;
            vertical-align: middle;
        }

        .invoice-label {
            font-size: 7pt;
            color: #888888;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .invoice-number {
            font-size: 13pt;
            font-weight: bold;
            color: #292929;
            margin-top: 3px;
            word-wrap: break-word;
        }

        .invoice-date {
            font-size: 8pt;
            color: #888888;
            margin-top: 3px;
        }

        /* TITLE */

        .title-section {
            margin-bottom: 28px;
        }

        .invoice-title {
            font-size: 23pt;
            font-weight: bold;
            color: #292929;
            margin-bottom: 5px;
        }

        .invoice-subtitle {
            font-size: 9pt;
            color: #777777;
        }

        .status {
            display: inline-block;
            background: #eaf5ed;
            color: #277443;
            font-size: 7pt;
            font-weight: bold;
            padding: 5px 10px;
            margin-top: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* INFORMATION CARDS */

        .details-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 30px;
        }

        .details-card {
            width: 50%;
            border: 1px solid #e8e8e8;
            background: #fafafa;
            padding: 12px;
            vertical-align: top;
        }

        .section-title {
            font-size: 8pt;
            font-weight: bold;
            color: #b84f26;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 13px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e5e5e5;
        }

        .detail-row {
            margin-bottom: 9px;
        }

        .detail-label {
            display: block;
            font-size: 7pt;
            color: #999999;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 2px;
        }

        .detail-value {
            display: block;
            font-size: 9pt;
            font-weight: bold;
            color: #333333;
            word-wrap: break-word;
        }

        /* REGISTRATION SUMMARY */

        .items-heading {
            font-size: 11pt;
            font-weight: bold;
            color: #292929;
            margin-bottom: 12px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 22px;
        }

        .items-table th {
            background: #b84f26;
            color: #ffffff;
            font-size: 7pt;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 12px 8px;
            text-align: left;
        }

        .items-table td {
            padding: 12px 8px;
            border-bottom: 1px solid #eeeeee;
            font-size: 9pt;
            vertical-align: top;
            word-wrap: break-word;
        }

        .items-table tbody tr:nth-child(even) td {
            background: #fafafa;
        }

        .item-name {
            font-weight: bold;
            color: #333333;
        }

        .item-description {
            font-size: 8pt;
            color: #888888;
        }

        .text-right {
            text-align: right !important;
        }

        .items-total td {
            border-top: 1px solid #dddddd;
            border-bottom: none;
            padding-top: 15px;
            font-weight: bold;
            color: #b84f26;
            font-size: 10pt;
        }

        /* TOTAL AMOUNT */

        .amount-wrapper {
            width: 100%;
            margin-top: 5px;
        }

        .amount-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .amount-card {
            background: #b84f26;
            color: #ffffff;
            padding: 18px;
            vertical-align: middle;
        }

        .amount-label {
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #f4d5c8;
            margin-bottom: 5px;
        }

        .amount-value {
            font-size: 23pt;
            font-weight: bold;
            color: #ffffff;
        }

        .amount-note {
            font-size: 7pt;
            color: #f4d5c8;
            margin-top: 5px;
        }

        .amount-right {
            width: 105px;
            text-align: right;
        }

        .paid-label {
            display: inline-block;
            font-size: 8pt;
            font-weight: bold;
            color: #ffffff;
            border: 1px solid #ffffff;
            padding: 7px 10px;
        }

        /* FOOTER */

        .footer {
            margin-top: 38px;
            padding-top: 15px;
            border-top: 1px solid #e5e5e5;
            text-align: center;
            color: #999999;
            font-size: 7pt;
        }

        .footer-event {
            font-weight: bold;
            color: #555555;
            font-size: 8pt;
            margin-bottom: 5px;
        }

        .footer p {
            margin-bottom: 3px;
        }

        .footer-note {
            margin-top: 12px;
            color: #bbbbbb;
            font-size: 6pt;
        }

        .header-table,
        .details-table,
        .items-table,
        .amount-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
    </style>
</head>

<body>
    <div class="invoice-wrapper">

        {{-- HEADER --}}
        <div class="header">
            <table class="header-table">
                <tr>
                    <td style="width: 44px;">
                        <div class="brand-icon">
                            {{ strtoupper(substr($eventName, 0, 1)) }}
                        </div>
                    </td>

                    <td class="brand-info">
                        <div class="brand-name">{{ $eventName }}</div>
                        <div class="brand-caption">
                            Official Event Registration
                        </div>
                    </td>

                    <td class="invoice-meta" style="width: 145px;">
                        <div class="invoice-label">Invoice Number</div>
                        <div class="invoice-number">
                            INV-{{ $trx->invoice_number }}
                        </div>
                        <div class="invoice-date">{{ $invoiceDate }}</div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- TITLE --}}
        <div class="title-section">
            <div class="invoice-title">Payment Confirmation</div>

            <div class="invoice-subtitle">
                Thank you for registering. Your transaction details are provided below.
            </div>

            <div class="status">
                {{ $paymentStatus }}
            </div>
        </div>

        {{-- PARTICIPANT & TRANSACTION INFORMATION --}}
        <table class="details-table">
            <tr>
                <td class="details-card">
                    <div class="section-title">
                        Participant Information
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Full Name</span>
                        <span class="detail-value">{{ $user->name }}</span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Email Address</span>
                        <span class="detail-value">{{ $user->email }}</span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">NIK</span>
                        <span class="detail-value">{{ $user->nik }}</span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Institution</span>
                        <span class="detail-value">
                            {{ $user->instansi ?? '-' }}
                        </span>
                    </div>
                </td>

                <td class="details-card">
                    <div class="section-title">
                        Transaction Information
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Invoice Number</span>
                        <span class="detail-value">
                            {{ $trx->invoice_number }}
                        </span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Payment Status</span>
                        <span class="detail-value">{{ $paymentStatus }}</span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Ticket Type</span>
                        <span class="detail-value">{{ $ticket->name }}</span>
                    </div>

                    @if ($workshops)
                        <div class="detail-row">
                            <span class="detail-label">Workshop Registration</span>
                            <span class="detail-value">
                                {{ count($workshops) }}
                                Session{{ count($workshops) > 1 ? 's' : '' }}
                            </span>
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        {{-- REGISTRATION SUMMARY --}}
        <div class="items-heading">
            Registration Summary
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 35%;">Item</th>
                    <th style="width: 35%;">Description</th>
                    <th class="text-right" style="width: 10%;">Qty</th>
                    <th class="text-right" style="width: 20%;">Amount</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>
                        <div class="item-name">{{ $ticket->name }}</div>
                    </td>

                    <td>
                        <div class="item-description">
                            {{ $ticket->description ?? 'Event Ticket' }}
                        </div>
                    </td>

                    <td class="text-right">1</td>

                    <td class="text-right">
                        Rp {{ $amount }}
                    </td>
                </tr>

                @foreach ($workshops as $ws)
                    <tr>
                        <td>
                            <div class="item-name">
                                {{ $ws['title'] ?? 'Workshop' }}
                            </div>
                        </td>

                        <td>
                            <div class="item-description">
                                Workshop Session
                            </div>
                        </td>

                        <td class="text-right">1</td>

                        <td class="text-right">Included</td>
                    </tr>
                @endforeach

                <tr class="items-total">
                    <td colspan="3">TOTAL</td>
                    <td class="text-right">Rp {{ $amount }}</td>
                </tr>
            </tbody>
        </table>

        {{-- TOTAL AMOUNT --}}
        <div class="amount-wrapper">
            <table class="amount-table">
                <tr>
                    <td class="amount-card">
                        <div class="amount-label">
                            Total Registration Amount
                        </div>

                        <div class="amount-value">
                            Rp {{ $amount }}
                        </div>

                        <div class="amount-note">
                            {{ $paymentStatus === 'PAID'
                                ? 'Payment successfully confirmed.'
                                : 'Please refer to your payment status for further information.' }}
                        </div>
                    </td>

                    <td class="amount-card amount-right">
                        <span class="paid-label">
                            {{ $paymentStatus }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>

        {{-- FOOTER --}}
        <div class="footer">
            <div class="footer-event">{{ $eventName }}</div>

            <p>{{ env('EVENT_PLACE', '') }}</p>

            <p>
                {{ env('EMAIL') }}
                &nbsp;&bull;&nbsp;
                {{ env('PHONE') }}
            </p>

            <div class="footer-note">
                Generated on {{ \Carbon\Carbon::now()->format('d M Y, H:i') }}
                &nbsp;&bull;&nbsp;
                This document is electronically generated and does not require a signature.
            </div>
        </div>

    </div>
</body>
</html>
