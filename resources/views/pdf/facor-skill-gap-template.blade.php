<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Skill Gap Analysis Report</title>
    <style>
        @page { margin: 0; size: A4 portrait; }

        html, body {
            width: 100%;
            margin: 0;
            padding: 0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: {{ $type['body'] }}pt;
            line-height: {{ $type['lineHeight'] }};
            color: #111;
        }

        table { border-collapse: collapse; width: 100%; }

        .sga-page-margin {
            width: 100%;
            border: none;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .sga-page-margin > tbody > tr > td {
            padding: {{ $type['pageMargin'] ?? 12 }}px;
            vertical-align: top;
            border: none;
        }

        .sga-doc-frame {
            width: 100%;
            border: 2px solid #1a3c8f;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .sga-doc-frame > tbody > tr > td {
            padding: 0;
            vertical-align: top;
            border: none;
        }

        table, td, th, tr, div, span, p, label, strong, b, h1, h2, h3 {
            font-family: 'DejaVu Sans', sans-serif;
        }

        .sga-doc {
            width: 100%;
            background: #fff;
        }

        .sga-doc td,
        .sga-doc th {
            border: 1px solid #1a3c8f;
        }

        /* Header */
        .sga-header td {
            vertical-align: middle;
            border-bottom: 2px solid #1a3c8f;
            border-top: none;
            border-left: none;
            border-right: none;
            padding: 2px 5px;
        }
        .sga-header td:first-child { border-left: none; }
        .sga-header td:last-child { border-right: none; }
        .sga-header .logo-l { width: 24%; border-left: none !important; }
        .sga-header .logo-r { width: 24%; text-align: right; border-right: none !important; }
        .sga-header .logo-l img { max-width: {{ max(90, (int) round(150 * ($type['scale'] ?? 1))) }}px; max-height: {{ $type['logoMaxH'] }}px; }
        .sga-header .logo-r img { max-width: {{ max(48, (int) round(80 * ($type['scale'] ?? 1))) }}px; max-height: {{ $type['logoMaxH'] }}px; }
        .sga-header .logo-ph {
            width: 100px; height: 40px; border: 1px dashed #ccc !important;
            font-size: {{ $type['small'] }}pt; color: #666; text-align: center; padding: 10px 4px;
        }
        .sga-header .center { text-align: center; border-left: none; border-right: none; }
        .sga-header h1 {
            margin: 0; padding: 0; font-size: {{ $type['h1'] }}pt;
            font-weight: bold; color: #1a3c8f; line-height: 1.15;
        }
        .sga-header h2 {
            margin: 0; padding: 0; font-size: {{ $type['h2'] }}pt;
            font-weight: bold; color: #1a3c8f; line-height: 1.1;
        }
        .sga-header h3 {
            margin: 0; padding: 0; font-size: {{ $type['h3'] }}pt;
            font-weight: bold; color: #1a3c8f; line-height: 1.15;
        }

        /* Section title row */
        .sga-section-row td {
            background: #1a3c8f;
            color: #fff;
            text-align: center;
            font-weight: bold;
            font-size: {{ $type['section'] }}pt;
            padding: {{ $type['sectionPad'] ?? '2px 6px' }};
            border: 1px solid #1a3c8f;
            line-height: 1.1;
        }

        /* Employee header bar */
        .sga-emp-header td {
            background: #fff3cd;
            padding: 1px 4px;
            font-weight: bold;
            font-size: {{ $type['empField'] }}pt;
            border: 1px solid #1a3c8f;
            border-bottom: none;
            line-height: 1.1;
        }
        .sga-emp-header .title {
            text-align: center;
            color: #1a3c8f;
            font-size: {{ $type['empTitle'] }}pt;
        }

        /* Employee grid */
        .sga-emp-grid { table-layout: fixed; }
        .sga-emp-grid td {
            padding: {{ $type['cellPad'] }};
            vertical-align: top;
            font-size: {{ $type['empField'] }}pt;
        }
        .sga-emp-grid .emp-field {
            width: 100%;
        }
        .sga-emp-grid .emp-field .lbl {
            color: #555;
            font-size: {{ $type['empField'] }}pt;
            font-weight: bold;
            display: inline;
            line-height: 1.1;
            margin: 0 3px 0 0;
        }
        .sga-emp-grid .emp-field .val {
            font-weight: bold;
            color: #111;
            font-size: {{ $type['empField'] }}pt;
            display: inline;
            line-height: 1.1;
            word-wrap: break-word;
            margin: 0;
        }
        .sga-photo-cell {
            width: {{ $type['photoColPct'] }}%;
            text-align: right;
            vertical-align: top;
            background: #fff;
            padding: 1px 2px 1px 0 !important;
        }
        .sga-photo-frame {
            width: {{ $type['photoW'] }}px;
            margin-left: auto;
            margin-right: 0;
            border-collapse: collapse;
            border: 1px solid #1a3c8f;
            background: #f8f8f8;
        }
        .sga-photo-frame td {
            width: {{ $type['photoW'] }}px;
            height: {{ $type['photoH'] }}px;
            padding: 0;
            text-align: center;
            vertical-align: middle;
            border: none;
        }
        .sga-photo-cell img {
            width: {{ $type['photoW'] }}px;
            max-width: {{ $type['photoW'] }}px;
            height: {{ $type['photoH'] }}px;
            max-height: {{ $type['photoH'] }}px;
            display: block;
            margin: 0 auto;
            object-fit: cover;
        }
        .sga-photo-ph {
            width: {{ $type['photoW'] }}px;
            height: {{ $type['photoH'] }}px;
            max-width: {{ $type['photoW'] }}px;
            background: #e8e8e8;
            color: #888;
            font-size: {{ max($type['small'], 6) }}pt;
            font-weight: bold;
            text-align: center;
            margin: 0 auto;
            border: none;
            display: table;
        }
        .sga-photo-ph span {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
            line-height: 1.2;
        }

        /* Criteria table — column widths match the on-screen form ratios */
        .sga-table {
            table-layout: fixed;
            width: 100%;
            font-size: {{ $type['table'] }}pt;
        }
        .sga-table th {
            background: #fff3cd;
            padding: {{ $type['tablePad'] }};
            text-align: center;
            font-weight: bold;
            font-size: {{ $type['table'] }}pt;
            color: #222;
            vertical-align: middle;
            line-height: {{ $type['tableLineHeight'] ?? '1.08' }};
        }
        .sga-table th.op-comp-head {
            background: #dbeafe;
            color: #1a3c8f;
            font-size: {{ max($type['table'] - 0.4, 4.2) }}pt;
            letter-spacing: 0;
            padding: 1px 0;
            white-space: normal;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .sga-table th.domain-comp-head {
            background: #dcfce7;
            color: #166534;
            font-size: {{ max($type['table'] - 0.4, 4.2) }}pt;
            letter-spacing: 0;
            padding: 1px 0;
            white-space: normal;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .sga-table td.domain-merged {
            background: #f0fdf4;
            vertical-align: middle;
            text-align: center;
            font-weight: bold;
        }
        .sga-table td {
            padding: {{ $type['tablePad'] }};
            vertical-align: top;
            color: #111;
            font-size: {{ $type['table'] }}pt;
            word-wrap: break-word;
            line-height: {{ $type['tableLineHeight'] ?? '1.08' }};
        }
        .sga-slno-cell {
            background: #fff3cd;
            text-align: center;
            font-weight: bold;
            vertical-align: middle;
        }
        .sga-table td.sga-cat-cell {
            background: #fff;
            text-align: center;
            font-weight: bold;
            color: #1a3c8f;
            vertical-align: middle;
            font-size: {{ $type['skillCategory'] }}pt !important;
            line-height: {{ $type['tableLineHeight'] ?? '1.08' }};
        }
        .sga-merged-cell {
            text-align: center;
            vertical-align: middle;
        }
        .sga-table td.sga-skill-cell {
            vertical-align: top;
            text-align: left;
            word-wrap: break-word;
            font-size: {{ $type['specificSkill'] }}pt !important;
            line-height: {{ $type['tableLineHeight'] ?? '1.08' }};
        }
        .sga-desc-cell {
            vertical-align: top;
            text-align: left;
            word-wrap: break-word;
            word-break: break-word;
            line-height: {{ $type['tableLineHeight'] ?? '1.08' }};
        }
        .sga-table td.sga-num-cell {
            vertical-align: middle;
            text-align: center;
            font-weight: bold;
            font-size: {{ $type['table'] }}pt;
        }
        .sga-table td.sga-num-cell.col-marks,
        .sga-table td.sga-num-cell.col-pass,
        .sga-table td.sga-num-cell.col-secure,
        .sga-table td.sga-num-cell.col-gap {
            font-size: {{ $type['numColBody'] }}pt !important;
        }
        .sga-table th.sl-col,
        .sga-table td.sga-slno-cell {
            width: 3%;
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
            padding: 2px 2px;
            font-size: {{ $type['table'] }}pt;
        }
        .sga-table th.sl-col {
            font-size: {{ max($type['table'] - 0.5, 5) }}pt;
            line-height: 1.15;
        }
        .sga-table th.num-col,
        .sga-table th.num-col-secure,
        .sga-table th.num-col-gap {
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
            padding: 1px 1px;
            line-height: 1.05;
            font-weight: bold;
            font-size: {{ max($type['table'] - 0.6, 4.2) }}pt;
            width: 4.5%;
        }
        .sga-table th.num-col,
        .sga-table th.num-col-secure,
        .sga-table th.num-col-gap,
        .sga-table td.col-marks,
        .sga-table td.col-pass,
        .sga-table td.col-secure,
        .sga-table td.col-gap,
        .sga-table td.domain-merged {
            width: 4.5%;
            padding-left: 1px;
            padding-right: 1px;
        }
        .sga-table th.sga-cat-head,
        .sga-table td.sga-cat-cell {
            width: 11%;
        }
        .sga-table th.sga-skill-head,
        .sga-table td.sga-skill-cell {
            width: 13%;
        }
        .sga-table th.sga-desc-head,
        .sga-table td.sga-desc-cell {
            width: 37%;
        }
        /* Summary */
        .sga-summary-wrap td {
            padding: 0;
            vertical-align: top;
            width: 50%;
        }
        .sga-summary-wrap td:first-child {
            border-right: 1px solid #1a3c8f;
        }
        .sga-sum-table, .sga-obs-table {
            table-layout: fixed;
        }
        .sga-sum-table {
            font-size: {{ $type['table'] }}pt;
        }
        .sga-obs-table {
            font-size: {{ $type['summary'] }}pt;
        }
        .sga-sum-table th, .sga-obs-table th {
            background: #fff3cd;
            padding: {{ $type['cellPad'] }};
            font-weight: bold;
            text-align: center;
        }
        .sga-sum-table th {
            font-size: {{ $type['table'] }}pt;
        }
        .sga-obs-table th {
            font-size: {{ $type['summary'] }}pt;
        }
        .sga-sum-table td {
            padding: {{ $type['cellPad'] }};
            vertical-align: middle;
            line-height: 1.15;
            font-size: {{ $type['table'] }}pt;
        }
        .sga-obs-table td {
            padding: {{ $type['cellPad'] }};
            vertical-align: top;
            line-height: 1.3;
            font-size: {{ $type['summary'] }}pt;
        }
        .sga-sum-table .total td { font-weight: bold; background: #f5f5f5; font-size: {{ $type['table'] }}pt; text-align: center; }
        .sga-sum-table .total.sum-op td { background: #dbeafe; color: #1a3c8f; }
        .sga-sum-table .total.sum-domain td { background: #dcfce7; color: #166534; }
        .sga-obs-table label { font-weight: bold; color: #222; font-size: {{ $type['summary'] }}pt; }
        .sga-obs-table .obs-val {
            font-size: {{ $type['summary'] }}pt;
            line-height: 1.3;
            font-weight: normal;
        }

        /* Training */
        .sga-training {
            table-layout: fixed;
            width: 100%;
        }
        .sga-training td {
            padding: {{ $type['cellPad'] }} 6px;
            vertical-align: top;
            line-height: 1.3;
        }
        .sga-training .tni-label {
            background: #fff3cd;
            font-weight: bold;
            width: 14%;
            vertical-align: middle;
            text-align: center;
            font-size: {{ $type['summary'] }}pt;
            line-height: 1.1;
            padding: 2px 2px;
            word-wrap: break-word;
        }
        .sga-training .tni-field {
            width: 43%;
            vertical-align: top;
        }
        .sga-training .tni-field label {
            font-weight: bold;
            font-size: {{ $type['summary'] }}pt;
            display: inline;
            margin: 0 3px 0 0;
        }
        .sga-training .tni-content {
            font-size: {{ $type['summary'] }}pt;
            line-height: 1.3;
            font-weight: normal;
            word-wrap: break-word;
            display: inline;
        }

        /* Remarks */
        .sga-remarks {
            table-layout: fixed;
            width: 100%;
        }
        .sga-remarks td {
            padding: {{ $type['cellPad'] }} 6px;
            vertical-align: top;
            line-height: 1.3;
        }
        .sga-remarks .lbl {
            background: #fff3cd;
            font-weight: bold;
            width: 14%;
            font-size: {{ $type['summary'] }}pt;
            vertical-align: middle;
            line-height: 1.1;
            padding: 2px 4px;
            word-wrap: break-word;
        }
        .sga-remarks .remarks-val {
            width: 86%;
            font-size: {{ $type['summary'] }}pt;
            font-weight: normal;
            line-height: 1.3;
            word-wrap: break-word;
        }

        /* Performance scale */
        .sga-perf-scale td {
            padding: 2px 4px;
            font-size: {{ $type['small'] }}pt;
            color: #444;
            line-height: 1.1;
        }
        .sga-perf-scale .assessor-id {
            text-align: right;
            font-weight: bold;
            font-size: {{ $type['summary'] }}pt;
            width: 28%;
        }

        /* Footer */
        .sga-footer {
            margin-top: 2px;
            font-size: {{ $type['footer'] }}pt;
            color: #444;
            line-height: 1.15;
        }
        .sga-footer td {
            border: none !important;
            vertical-align: bottom;
        }
        .sga-footer .right {
            text-align: right;
            font-style: italic;
            width: 38%;
        }
    </style>
</head>
<body>
@php
    $a = $assessment;
    $e = $employee;
    $t = $type;
    $dateStr = $a->assessment_date ? $a->assessment_date->format('d-m-Y') : '—';
    $companyBp = $a->company_bp_name ?: ($vendor?->name ?? 'N/A');
    $jobRoleName = $a->jobRole?->name ?? $e?->jobRole?->name ?? 'N/A';
@endphp

<table class="sga-page-margin" width="100%" cellpadding="0" cellspacing="0">
<tr><td>
<table class="sga-doc-frame" width="100%" cellpadding="0" cellspacing="0" style="border: 2px solid #1a3c8f;">
<tr><td>
<div class="sga-doc">
    <table class="sga-header">
        <tr>
            <td class="logo-l">
                @if($vendorLogoDataUri)
                    <img src="{{ $vendorLogoDataUri }}" alt="Vendor">
                @else
                    <div class="logo-ph">{{ $vendor?->name ?? 'Vendor Logo' }}</div>
                @endif
            </td>
            <td class="center">
                <h1>Skill Gap Analysis Report</h1>
                <h2>Upskilling Programme</h2>
                <h2>AT</h2>
                <h3>{{ $vendor?->name ?? '—' }}</h3>
            </td>
            <td class="logo-r">
                @if($cttcLogoDataUri)
                    <img src="{{ $cttcLogoDataUri }}" alt="CTTC">
                @endif
            </td>
        </tr>
    </table>

    <table class="sga-emp-header">
        <tr>
            <td style="width:33%;">Document number : &nbsp;{{ $documentNumber }}</td>
            <td class="title" style="width:34%;">Employee Details</td>
            <td style="width:33%; text-align:right;">Date : &nbsp;{{ $dateStr }}</td>
        </tr>
    </table>

    <table class="sga-emp-grid">
        <colgroup>
            <col style="width:34%;">
            <col style="width:33%;">
            <col style="width:25%;">
            <col style="width:{{ $type['photoColPct'] }}%;">
        </colgroup>
        <tr>
            <td><div class="emp-field"><div class="lbl">Employee Ref. No :</div><div class="val">{{ $e?->employee_ref_no ?? 'N/A' }}</div></div></td>
            <td><div class="emp-field"><div class="lbl">Company / BP Name :</div><div class="val">{{ $companyBp }}</div></div></td>
            <td><div class="emp-field"><div class="lbl">ID Type :</div><div class="val">{{ $e?->id_type ?? 'N/A' }}</div></div></td>
            <td rowspan="6" class="sga-photo-cell">
                <table class="sga-photo-frame" align="right">
                    <tr>
                        <td>
                            @if($employeePhotoDataUri)
                                <img src="{{ $employeePhotoDataUri }}" alt="Photo" width="{{ $type['photoW'] }}" height="{{ $type['photoH'] }}">
                            @else
                                <div class="sga-photo-ph"><span>No<br>Photo</span></div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td><div class="emp-field"><div class="lbl">Employee Name :</div><div class="val">{{ $e?->name ?? 'N/A' }}</div></div></td>
            <td><div class="emp-field"><div class="lbl">Plant Area / Location :</div><div class="val">{{ $e?->plant_area_location ?? 'N/A' }}</div></div></td>
            <td><div class="emp-field"><div class="lbl">ID Proof No :</div><div class="val">{{ $e?->id_proof_no ?? 'N/A' }}</div></div></td>
        </tr>
        <tr>
            <td><div class="emp-field"><div class="lbl">Gate Pass No :</div><div class="val">{{ $e?->gate_pass_no ?? 'N/A' }}</div></div></td>
            <td><div class="emp-field"><div class="lbl">Department :</div><div class="val">{{ $e?->department ?? 'N/A' }}</div></div></td>
            <td><div class="emp-field"><div class="lbl">Phone Number :</div><div class="val">{{ $e?->phone_number ?? 'N/A' }}</div></div></td>
        </tr>
        <tr>
            <td><div class="emp-field"><div class="lbl">Gender :</div><div class="val">{{ $e?->gender ?? 'N/A' }}</div></div></td>
            <td><div class="emp-field"><div class="lbl">Designation :</div><div class="val">{{ $e?->designation ?? 'N/A' }}</div></div></td>
            <td rowspan="3" style="vertical-align:top;"><div class="emp-field"><div class="lbl">Address :</div><div class="val">{{ $e?->address ?? 'N/A' }}</div></div></td>
        </tr>
        <tr>
            <td><div class="emp-field"><div class="lbl">Basic Qualification :</div><div class="val">{{ $e?->basic_qualification ?? 'N/A' }}</div></div></td>
            <td><div class="emp-field"><div class="lbl">Trade :</div><div class="val">{{ $e?->trade ?? 'N/A' }}</div></div></td>
        </tr>
        <tr>
            <td><div class="emp-field"><div class="lbl">Grade :</div><div class="val">{{ $e?->grade ?? 'N/A' }}</div></div></td>
            <td><div class="emp-field"><div class="lbl">Job Title / Role :</div><div class="val">{{ $jobRoleName }}</div></div></td>
        </tr>
    </table>

    @if(!empty($groupedCriteria))
    <table class="sga-section-row">
        <tr><td>Comprehensive Skill Gap Analysis</td></tr>
    </table>

    <table class="sga-table">
        <colgroup>
            {{-- Balanced columns: criteria not oversized; mark groups usable --}}
            <col width="3%">
            <col width="11%">
            <col width="13%">
            <col width="37%">
            <col width="4.5%">
            <col width="4.5%">
            <col width="4.5%">
            <col width="4.5%">
            <col width="4.5%">
            <col width="4.5%">
            <col width="4.5%">
            <col width="4.5%">
        </colgroup>
        <thead>
            <tr>
                <th class="sl-col" rowspan="2" width="3%" style="vertical-align:middle;">SL</th>
                <th class="sga-cat-head" rowspan="2" width="11%" style="vertical-align:middle;">Skill Category</th>
                <th class="sga-skill-head" rowspan="2" width="13%" style="vertical-align:middle;">Specific Skill</th>
                <th class="sga-desc-head" rowspan="2" width="37%" style="vertical-align:middle;">Assessment Criteria</th>
                <th class="op-comp-head" colspan="4" width="18%">Operational Competency</th>
                <th class="domain-comp-head" colspan="4" width="18%">Domain Knowledge</th>
            </tr>
            <tr>
                <th class="num-col" width="4.5%">Marks</th>
                <th class="num-col" width="4.5%">Pass</th>
                <th class="num-col-secure" width="4.5%">Sec.</th>
                <th class="num-col-gap" width="4.5%">Gap</th>
                <th class="num-col" width="4.5%">Marks</th>
                <th class="num-col" width="4.5%">Pass</th>
                <th class="num-col-secure" width="4.5%">Sec.</th>
                <th class="num-col-gap" width="4.5%">Gap</th>
            </tr>
        </thead>
        <tbody>
            @php
                $slIdx = 1;
                $domainMarksByCategory = $domainMarksByCategory ?? [];
            @endphp
            @foreach($groupedCriteria as $categoryName => $rows)
            @php
                $rowSpan = count($rows);
                $domainEntry = $domainMarksByCategory[$categoryName] ?? [];
                $domainFullForCat = (int) ($domainEntry['full_marks'] ?? 0);
                $domainPassForCat = (int) ($domainEntry['pass_marks'] ?? 0);
                $domainSecured = $domainEntry['secured'] ?? null;
                $domainSecuredDisplay = ($domainSecured !== null && $domainSecured !== '' && is_numeric($domainSecured))
                    ? rtrim(rtrim((string) $domainSecured, '0'), '.')
                    : '';
                $domainGap = \App\Support\SkillGapAssessmentReportBuilder::skillGap(
                    $domainSecured ?? '',
                    $domainPassForCat
                );
            @endphp
                @foreach($rows as $rIdx => $row)
                <tr>
                    @if($rIdx === 0)
                        <td class="sga-slno-cell sga-merged-cell" rowspan="{{ $rowSpan }}" style="vertical-align:middle;text-align:center;">{{ $slIdx }}</td>
                        <td class="sga-cat-cell sga-merged-cell" rowspan="{{ $rowSpan }}" style="vertical-align:middle;text-align:center;font-size:{{ $type['skillCategory'] }}pt;">{{ $categoryName }}</td>
                    @endif
                    <td class="sga-skill-cell" style="font-size:{{ $type['specificSkill'] }}pt;">{{ $row['specific_skill'] }}</td>
                    <td class="sga-desc-cell">{{ $row['description'] }}</td>
                    <td class="sga-num-cell col-marks" style="font-size:{{ $type['numColBody'] }}pt;">{{ $row['max_marks'] }}</td>
                    <td class="sga-num-cell col-pass" style="font-size:{{ $type['numColBody'] }}pt;">{{ $row['pass_marks'] }}</td>
                    <td class="sga-num-cell col-secure" style="font-size:{{ $type['numColBody'] }}pt;">{{ $marksSecured[$row['row_index']] ?? '' }}</td>
                    <td class="sga-num-cell col-gap" style="font-size:{{ $type['numColBody'] }}pt;">{{ \App\Support\SkillGapAssessmentReportBuilder::skillGap($marksSecured[$row['row_index']] ?? '', $row['pass_marks']) }}</td>

                    @if($rIdx === 0)
                        <td class="sga-num-cell domain-merged" rowspan="{{ $rowSpan }}" style="font-size:{{ $type['numColBody'] }}pt;">{{ $domainFullForCat }}</td>
                        <td class="sga-num-cell domain-merged" rowspan="{{ $rowSpan }}" style="font-size:{{ $type['numColBody'] }}pt;">{{ $domainPassForCat }}</td>
                        <td class="sga-num-cell domain-merged" rowspan="{{ $rowSpan }}" style="font-size:{{ $type['numColBody'] }}pt;">{{ $domainSecuredDisplay }}</td>
                        <td class="sga-num-cell domain-merged" rowspan="{{ $rowSpan }}" style="font-size:{{ $type['numColBody'] }}pt;">{{ $domainGap }}</td>
                    @endif
                </tr>
                @endforeach
            @php $slIdx++; @endphp
            @endforeach
        </tbody>
    </table>

    <table class="sga-section-row">
        <tr><td>Final Competency &amp; Training Recommended</td></tr>
    </table>

    <table class="sga-summary-wrap">
        <tr>
            <td>
                <table class="sga-sum-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th style="width:18%;">Full Marks</th>
                            <th style="width:15%;">Obtained</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $domainFull = (int) ($domainFull ?? 100);
                            $domainObt = $domainObtained ?? $a->competency_marks;
                            $overallFull = (int) $totalFull + $domainFull;
                            $overallObt = (float) $totalObtained + (float) ($domainObt ?? 0);
                            $overallPct = $overallFull > 0 ? ($overallObt / $overallFull) * 100 : 0;
                        @endphp
                        <tr class="total sum-op">
                            <td class="sga-num-cell">Operational Competency</td>
                            <td class="sga-num-cell">{{ $totalFull }}</td>
                            <td class="sga-num-cell">{{ $totalObtained }}</td>
                        </tr>
                        <tr class="total sum-domain">
                            <td class="sga-num-cell">Domain Knowledge Proficiency</td>
                            <td class="sga-num-cell">{{ $domainFull }}</td>
                            <td class="sga-num-cell">{{ $domainObt !== null ? rtrim(rtrim((string) $domainObt, '0'), '.') : '—' }}</td>
                        </tr>
                        <tr class="total">
                            <td class="sga-num-cell">Overall Performance Level</td>
                            <td class="sga-num-cell" colspan="2" style="font-weight:bold; color:#1a3c8f; text-align:center;">
                                {{ rtrim(rtrim(number_format($overallPct, 2, '.', ''), '0'), '.') }}%
                                <div style="margin-top:2px;">{{ $performanceLevel }}</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td>
                <table class="sga-obs-table">
                    <thead>
                        <tr><th colspan="2">Assessor's Observation</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="width:42%;"><label>1. Strength observed :</label></td>
                            <td class="obs-val">{{ $a->strength_observed ?? '' }}</td>
                        </tr>
                        <tr>
                            <td><label>2. Area of improvement :</label></td>
                            <td class="obs-val">{{ $a->area_of_improvement ?? '' }}</td>
                        </tr>
                        <tr>
                            <td><label>3. Recommended for training :</label></td>
                            <td class="obs-val">{{ $a->trainingRecommendedLabel() }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    @php
        $secondTrainingNeedValue = trim(strip_tags((string) ($secondTrainingNeed ?? '')));
        $showSecondTrainingNeed = $secondTrainingNeedValue !== ''
            && ! in_array(mb_strtolower($secondTrainingNeedValue), ['n/a', 'na', '-', 'nil', 'none', '.'], true);
    @endphp
    <table class="sga-training" width="100%" cellspacing="0" cellpadding="0">
        <colgroup>
            <col width="14%">
            @if ($showSecondTrainingNeed)
                <col width="43%">
                <col width="43%">
            @else
                <col width="86%">
            @endif
        </colgroup>
        <tr>
            <td class="tni-label" width="14%">Training<br>Recommended</td>
            <td class="tni-field" width="{{ $showSecondTrainingNeed ? '43%' : '86%' }}">
                <label>{{ $showSecondTrainingNeed ? '1. Training Needs :' : 'Training Needs :' }}</label>
                <div class="tni-content">{!! nl2br(e($trainingNeeds)) !!}</div>
            </td>
            @if ($showSecondTrainingNeed)
                <td class="tni-field" width="43%">
                    <label>2. Training Needs :</label>
                    <div class="tni-content">{!! nl2br(e($secondTrainingNeed)) !!}</div>
                </td>
            @endif
        </tr>
    </table>

    <table class="sga-remarks" width="100%" cellspacing="0" cellpadding="0">
        <colgroup>
            <col width="14%">
            <col width="86%">
        </colgroup>
        <tr>
            <td class="lbl" width="14%">Participant Assessment Remarks :</td>
            <td class="remarks-val" width="86%">{{ $a->participant_remarks ?? '' }}</td>
        </tr>
    </table>

    <table class="sga-perf-scale">
        <tr>
            <td># Marks (Out of 200) — Highly Competent (172–200), Competent (142–171), Satisfactorily Competent (112–141), Developing Competency (82–111), Needs Significant Improvement (0–81)</td>
            <td class="assessor-id">Assessor's ID: {{ $assessorPunchCode ?: '—' }}</td>
        </tr>
    </table>
    @endif

    <table class="sga-footer">
        <tr>
            <td>
                <strong>Central Tool Room and Training Centre (CTTC), Bhubaneswar</strong><br>
                B-36 Chandaka Industrial Area, Bhubaneswar-751024, Odisha &nbsp;|&nbsp; Phone: 91-674-2654700 &nbsp;|&nbsp; www.cttc.gov.in
            </td>
            <td class="right">This is a system-generated report and does not require a signature</td>
        </tr>
    </table>
</div>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
