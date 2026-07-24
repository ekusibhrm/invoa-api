<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->number }}</title>
    <style>
        @font-face {
            font-family: 'noto';
            font-weight: normal;
            font-style: normal;
            src: url('{{ base_path('resources/fonts/NotoSansJP-Regular.ttf') }}') format('truetype');
        }
        @font-face {
            font-family: 'noto';
            font-weight: bold;
            font-style: normal;
            src: url('{{ base_path('resources/fonts/NotoSansJP-Bold.ttf') }}') format('truetype');
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'noto', sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
        }

        .title {
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 4px;
            text-align: center;
            margin-bottom: 24px;
            color: #0f172a;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .header-table td {
            vertical-align: top;
        }

        .number {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 4px;
        }

        .client-name {
            font-size: 15px;
            font-weight: bold;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }

        .issuer {
            text-align: right;
        }

        .issuer .company {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .total-box {
            background: #0f172a;
            color: #ffffff;
            padding: 10px 14px;
            margin: 16px 0 20px;
        }

        .total-box .label {
            font-size: 10px;
            letter-spacing: 2px;
        }

        .total-box .amount {
            font-size: 22px;
            font-weight: bold;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        table.items th {
            background: #0f172a;
            color: #ffffff;
            font-weight: normal;
            font-size: 9px;
            padding: 6px 8px;
            text-align: left;
        }

        table.items td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
        }

        table.items td.num,
        table.items th.num {
            text-align: right;
        }

        table.summary {
            width: 240px;
            margin-left: auto;
            border-collapse: collapse;
        }

        table.summary td {
            padding: 4px 8px;
            text-align: right;
        }

        table.summary tr.grand td {
            border-top: 2px solid #0f172a;
            font-weight: bold;
            font-size: 13px;
            padding-top: 8px;
        }

        .notes {
            margin-top: 24px;
            padding: 10px 12px;
            background: #f8fafc;
            font-size: 9px;
            color: #475569;
        }

        .bank {
            margin-top: 14px;
            font-size: 9px;
            color: #475569;
        }
    </style>
</head>
<body>
    <div class="title">{{ $invoice->type->label() }}</div>

    <table class="header-table">
        <tr>
            <td width="55%">
                <div class="number">No. {{ $invoice->number }}</div>
                <div class="client-name">{{ $invoice->client->name }} 御中</div>
                @if($invoice->client->postal_code)
                    <div>〒{{ $invoice->client->postal_code }}</div>
                @endif
                @if($invoice->client->address)
                    <div>{{ $invoice->client->address }}</div>
                @endif
            </td>
            <td width="45%" class="issuer">
                <div>発行日: {{ $invoice->issue_date->format('Y年m月d日') }}</div>
                @if($invoice->due_date)
                    <div>支払期限: {{ $invoice->due_date->format('Y年m月d日') }}</div>
                @endif
                <div style="margin-top: 10px;" class="company">{{ $invoice->user->company_name ?: $invoice->user->name }}</div>
                @if($invoice->user->postal_code)
                    <div>〒{{ $invoice->user->postal_code }}</div>
                @endif
                @if($invoice->user->address)
                    <div>{{ $invoice->user->address }}</div>
                @endif
                @if($invoice->user->phone)
                    <div>TEL: {{ $invoice->user->phone }}</div>
                @endif
            </td>
        </tr>
    </table>

    @if($invoice->subject)
        <div style="margin-bottom: 10px;">件名: {{ $invoice->subject }}</div>
    @endif

    <div class="total-box">
        <div class="label">ご{{ $invoice->type === \App\Enums\InvoiceType::Estimate ? '見積' : '請求' }}金額（税込）</div>
        <div class="amount">&yen;{{ number_format($invoice->total) }}</div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th width="46%">品目</th>
                <th class="num" width="12%">数量</th>
                <th width="10%">単位</th>
                <th class="num" width="16%">単価</th>
                <th class="num" width="16%">金額</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                    <td>{{ $item->unit }}</td>
                    <td class="num">&yen;{{ number_format($item->unit_price) }}</td>
                    <td class="num">&yen;{{ number_format($item->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>小計</td>
            <td>&yen;{{ number_format($invoice->subtotal) }}</td>
        </tr>
        <tr>
            <td>消費税（{{ rtrim(rtrim(number_format((float) $invoice->tax_rate, 2), '0'), '.') }}%）</td>
            <td>&yen;{{ number_format($invoice->tax_amount) }}</td>
        </tr>
        <tr class="grand">
            <td>合計</td>
            <td>&yen;{{ number_format($invoice->total) }}</td>
        </tr>
    </table>

    @if($invoice->type === \App\Enums\InvoiceType::Invoice && $invoice->user->bank_name)
        <div class="bank">
            <strong>お振込先</strong><br>
            {{ $invoice->user->bank_name }} {{ $invoice->user->bank_branch }} {{ $invoice->user->bank_account_type }}<br>
            口座番号: {{ $invoice->user->bank_account_number }}　名義: {{ $invoice->user->bank_account_holder }}
        </div>
    @endif

    @if($invoice->notes)
        <div class="notes">{{ $invoice->notes }}</div>
    @endif
</body>
</html>
