<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>@yield('title') - Miu Travel</title>
    <style>
        @font-face {
            font-family: 'Be Vietnam Pro';
            font-style: normal;
            font-weight: 400;
            src: url('file://{{ public_path('shared/fonts/be-vietnam-pro-400.ttf') }}') format('truetype');
        }
        @font-face {
            font-family: 'Be Vietnam Pro';
            font-style: normal;
            font-weight: 700;
            src: url('file://{{ public_path('shared/fonts/be-vietnam-pro-700.ttf') }}') format('truetype');
        }
        @page { margin: 32pt 34pt 48pt; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #24354b; font-family: 'Be Vietnam Pro', sans-serif; font-size: 10pt; line-height: 14pt; }
        h1, h2, h3, p { margin: 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { vertical-align: top; overflow-wrap: break-word; word-wrap: break-word; }
        .document-header { border-top: 4pt solid #3159aa; margin-bottom: 16pt; }
        .document-header td { padding: 11pt 0 10pt; border-bottom: 1pt solid #dce3ed; }
        .brand { color: #3159aa; font-size: 16pt; line-height: 21pt; font-weight: 700; letter-spacing: 1pt; }
        .brand-caption, .muted { color: #59697d; }
        .brand-caption { font-size: 8pt; line-height: 11pt; margin-top: 2pt; }
        .generated-at { text-align: right; font-size: 8pt; line-height: 11pt; }
        .generated-at strong { display: block; margin-top: 3pt; color: #24354b; font-size: 9pt; }
        .eyebrow { color: #59697d; font-size: 8pt; margin-bottom: 5pt; }
        h1 { color: #1c3153; font-size: 22pt; font-weight: 700; line-height: 28pt; margin-bottom: 6pt; }
        .intro { color: #59697d; font-size: 9pt; line-height: 13pt; margin-bottom: 12pt; }
        .section { margin-top: 14pt; }
        h2 { color: #24467f; font-size: 11pt; line-height: 15pt; margin-bottom: 8pt; page-break-after: avoid; }
        .section-number { color: #7183a1; padding-right: 6pt; }
        .summary { margin: 12pt 0; background: #f0f4fa; border: 1pt solid #dce3ed; page-break-inside: avoid; }
        .summary td { padding: 9pt 13pt; border-right: 1pt solid #dce3ed; }
        .summary td:last-child { border-right: 0; }
        .label { color: #59697d; font-size: 8pt; line-height: 11pt; margin-bottom: 3pt; }
        .value { font-size: 11pt; font-weight: 700; }
        .accent { color: #3159aa; }
        .details td { padding: 0 14pt 8pt 0; }
        .details td:last-child { padding-right: 0; }
        .details .field-value { font-size: 10pt; }
        .tour-name { font-size: 12pt; font-weight: 700; margin-bottom: 9pt; line-height: 17pt; }
        .data-table thead { display: table-header-group; }
        .data-table th { padding: 8pt 10pt; background: #eaf0f8; border-bottom: 1pt solid #ccd7e6; text-align: left; font-size: 8pt; font-weight: 700; color: #304c77; }
        .data-table td { padding: 8pt 10pt; border-bottom: 0.6pt solid #e0e6ee; }
        .data-table tbody tr:nth-child(even) { background: #f7f9fc; }
        .data-table tr { page-break-inside: avoid; }
        .data-table .right, .right { text-align: right; }
        .data-table .center, .center { text-align: center; }
        .amount { white-space: nowrap; }
        .row-number { white-space: nowrap; }
        .total { margin-top: 0; background: #eaf0f8; page-break-inside: avoid; }
        .total td { padding: 11pt 10pt; font-weight: 700; }
        .total .amount { color: #24467f; font-size: 14pt; }
        .badge { display: inline-block; padding: 3pt 7pt; color: #465773; background: #edf0f5; font-size: 8pt; line-height: 11pt; font-weight: 700; border-radius: 3pt; }
        .status-2 { color: #244e9b; background: #e9f0ff; }
        .status-3 { color: #216048; background: #e5f3eb; }
        .status-4 { color: #725018; background: #fff1d9; }
        .status-5 { color: #9b3545; background: #fcecf0; }
        .note { margin-top: 12pt; padding: 9pt 13pt; background: #f4f6fa; border-left: 3pt solid #91a8d0; }
        .note h2 { margin-bottom: 5pt; font-size: 10pt; }
        .note p { white-space: pre-line; overflow-wrap: break-word; }
        .note-danger { background: #fdf1f3; border-color: #c77584; }
        .note-danger h2 { color: #9b3545; }
        .notice { margin-top: 12pt; color: #59697d; font-size: 8pt; line-height: 11pt; }
        .document-footer { position: fixed; bottom: -28pt; left: 0; right: 0; border-top: 0.6pt solid #dce3ed; padding-top: 7pt; color: #59697d; font-size: 8pt; }
        .export-title { font-size: 21pt; }
        .export-table { font-size: 9pt; line-height: 13pt; }
        .export-table td { padding: 8pt 7pt; }
        .export-table th { padding: 8pt 7pt; }
        .export-table .meta { font-size: 8pt; line-height: 11pt; color: #59697d; margin-top: 3pt; }
        .export-table .code { color: #24467f; font-weight: 700; font-size: 8pt; }
        .export-table .badge { font-size: 7.5pt; padding: 3pt 5pt; }
        .export-table .cancel-reason { color: #9b3545; margin-top: 5pt; font-size: 8pt; }
        .empty-state { padding: 32pt 16pt; text-align: center; border: 1pt solid #dce3ed; color: #59697d; }
    </style>
</head>
<body>
    <div class="document-footer">Miu Travel &nbsp; | &nbsp; @yield('footer-label')</div>
    @if($showHeader ?? true)
    <table class="document-header">
        <tr>
            <td><div class="brand">MIU TRAVEL</div><div class="brand-caption">Thông tin đặt tour</div></td>
            <td class="generated-at"><span class="muted">Ngày xuất tài liệu</span><strong>{{ $generatedAt->format('d/m/Y - H:i') }} (GMT+7)</strong></td>
        </tr>
    </table>
    @endif
    @yield('content')
</body>
</html>
