<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Skill Gap Analysis Report</title>
    <style>
        @page { margin: 3mm 4mm; size: A4 portrait; }

        * {
            box-sizing: border-box;
            font-family: 'DejaVu Sans', sans-serif;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: {{ $type['body'] }}pt;
            line-height: {{ $type['lineHeight'] }};
            color: #111;
            margin: 0;
            padding: 0;
        }

        table, td, th, tr, div, span, p, label, strong, b, h1, h2, h3 {
            font-family: 'DejaVu Sans', sans-serif;
        }

        table { border-collapse: collapse; width: 100%; }

        .sga-doc {
            border: 2px solid #1a3c8f;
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
            padding: 4px 6px;
        }
        .sga-header td:first-child { border-left: none; }
        .sga-header td:last-child { border-right: none; }
        .sga-header .logo-l { width: 24%; border-left: none !important; }
        .sga-header .logo-r { width: 24%; text-align: right; border-right: none !important; }
        .sga-header .logo-l img { max-width: 130px; max-height: {{ $type['logoMaxH'] }}px; }
        .sga-header .logo-r img { max-width: 70px; max-height: {{ $type['logoMaxH'] }}px; }
        .sga-header .logo-ph {
            width: 100px; height: 40px; border: 1px dashed #ccc !important;
            font-size: {{ $type['small'] }}pt; color: #666; text-align: center; padding: 10px 4px;
        }
        .sga-header .center { text-align: center; border-left: none; border-right: none; }
        .sga-header h1 {
            margin: 0; padding: 0; font-size: {{ $type['h1'] }}pt;
            font-weight: bold; color: #1a3c8f; line-height: 1.25;
        }
        .sga-header h2 {
            margin: 0; padding: 0; font-size: {{ $type['h2'] }}pt;
            font-weight: bold; color: #1a3c8f; line-height: 1.25;
        }
        .sga-header h3 {
            margin: 0; padding: 0; font-size: {{ $type['h3'] }}pt;
            font-weight: bold; color: #1a3c8f; line-height: 1.25;
        }

        /* Section title row */
        .sga-section-row td {
            background: #1a3c8f;
            color: #fff;
            text-align: center;
            font-weight: bold;
            font-size: {{ $type['section'] }}pt;
            padding: 3px 8px;
            border: 1px solid #1a3c8f;
        }

        /* Employee header bar */
        .sga-emp-header td {
            background: #fff3cd;
            padding: 3px 8px;
            font-weight: bold;
            font-size: {{ $type['body'] }}pt;
            border: 1px solid #1a3c8f;
            border-bottom: none;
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
            vertical-align: middle;
            font-size: {{ $type['body'] }}pt;
        }
        .sga-emp-grid .emp-field {
            display: table;
            width: 100%;
            table-layout: fixed;
        }
        .sga-emp-grid .emp-field .lbl {
            color: #555;
            font-size: {{ $type['label'] }}pt;
            font-weight: bold;
            display: table-cell;
            width: 42%;
            vertical-align: top;
            line-height: 1.2;
            padding-right: 4px;
        }
        .sga-emp-grid .emp-field .val {
            font-weight: bold;
            color: #111;
            font-size: {{ $type['body'] }}pt;
            display: table-cell;
            vertical-align: top;
            line-height: 1.2;
            word-wrap: break-word;
        }
        .sga-photo-cell {
            width: {{ $type['photoColW'] }}px;
            max-width: {{ $type['photoColW'] }}px;
            text-align: center;
            vertical-align: middle;
            background: #f8f8f8;
            padding: 0 !important;
        }
        .sga-photo-cell img {
            width: {{ $type['photoW'] }}px;
            max-width: {{ $type['photoW'] }}px;
            height: {{ $type['photoH'] }}px;
            max-height: {{ $type['photoH'] }}px;
            display: block;
            margin: 0;
        }
        .sga-photo-ph {
            width: {{ $type['photoW'] }}px;
            height: {{ $type['photoH'] }}px;
            max-width: {{ $type['photoW'] }}px;
            background: #e0e0e0;
            color: #999;
            font-size: {{ $type['small'] }}pt;
            text-align: center;
            line-height: {{ $type['photoH'] }}px;
            margin: 0;
            border: 1px solid #1a3c8f !important;
        }

        /* Criteria table — column widths match the on-screen form ratios */
        .sga-table {
            table-layout: fixed;
            width: 100%;
            font-size: {{ $type['table'] }}pt;
        }
        .sga-table th {
            background: #fff3cd;
            padding: {{ $type['cellPad'] }};
            text-align: center;
            font-weight: bold;
            font-size: {{ $type['table'] }}pt;
            color: #222;
            vertical-align: middle;
        }
        .sga-table td {
            padding: {{ $type['cellPad'] }};
            vertical-align: middle;
            color: #111;
            font-size: {{ $type['table'] }}pt;
            word-wrap: break-word;
        }
        .sga-slno-cell {
            background: #fff3cd;
            text-align: center;
            font-weight: bold;
            vertical-align: middle;
        }
        .sga-cat-cell {
            background: #fff;
            text-align: center;
            font-weight: bold;
            color: #1a3c8f;
            vertical-align: middle;
        }
        .sga-merged-cell {
            text-align: center;
            vertical-align: middle;
        }
        .sga-skill-cell {
            vertical-align: middle;
            text-align: left;
            word-wrap: break-word;
        }
        .sga-desc-cell {
            vertical-align: middle;
            text-align: left;
            word-wrap: break-word;
            word-break: break-word;
        }
        .sga-table td.sga-num-cell {
            vertical-align: middle;
            text-align: center;
        }
        .sga-table th.sl-col,
        .sga-table td.sga-slno-cell {
            width: 4%;
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
            padding: 2px 3px;
            font-size: {{ $type['table'] }}pt;
        }
        .sga-table th.sl-col {
            font-size: {{ max($type['table'] - 0.5, 5) }}pt;
            line-height: 1.15;
        }
        .sga-table th.num-col,
        .sga-table th.num-col-secure,
        .sga-table th.num-col-gap,
        .sga-table td.sga-num-cell {
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
            padding: 2px 3px;
            font-size: {{ $type['table'] }}pt;
        }
        .sga-table th.num-col,
        .sga-table th.num-col-gap,
        .sga-table td.col-marks,
        .sga-table td.col-pass,
        .sga-table td.col-gap {
            width: 5%;
        }
        .sga-table th.num-col-secure,
        .sga-table td.col-secure {
            width: 6%;
        }
        .sga-table th.num-col,
        .sga-table th.num-col-secure,
        .sga-table th.num-col-gap {
            line-height: 1.15;
            font-weight: bold;
            font-size: {{ max($type['table'] - 0.5, 5) }}pt;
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
            font-size: {{ $type['table'] }}pt;
        }
        .sga-sum-table th, .sga-obs-table th {
            background: #fff3cd;
            padding: {{ $type['cellPad'] }};
            font-weight: bold;
            text-align: center;
        }
        .sga-sum-table td, .sga-obs-table td {
            padding: {{ $type['cellPad'] }};
            vertical-align: middle;
        }
        .sga-sum-table .total td { font-weight: bold; background: #f5f5f5; }
        .sga-obs-table label { font-weight: bold; color: #222; }

        /* Training */
        .sga-training td {
            padding: {{ $type['cellPad'] }} 6px;
            vertical-align: top;
            font-size: {{ $type['table'] }}pt;
        }
        .sga-training .tni-label {
            background: #fff3cd;
            font-weight: bold;
            width: 130px;
            vertical-align: middle;
        }
        .sga-training .tni-field label { font-weight: bold; }

        /* Remarks */
        .sga-remarks .lbl {
            background: #fff3cd;
            font-weight: bold;
            width: 130px;
        }

        /* Performance scale */
        .sga-perf-scale td {
            padding: 3px 8px;
            font-size: {{ $type['small'] }}pt;
            color: #444;
        }

        /* Footer */
        .sga-footer {
            margin-top: 6px;
            font-size: {{ $type['small'] }}pt;
            color: #444;
            line-height: 1.4;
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
            <td style="width:33%;">Document number : &nbsp;<span style="font-size:{{ $t['docNum'] }}pt;">{{ $documentNumber }}</span></td>
            <td class="title" style="width:34%;">Employee Details</td>
            <td style="width:33%; text-align:right;">Date : &nbsp;{{ $dateStr }}</td>
        </tr>
    </table>

    <table class="sga-emp-grid">
        <colgroup>
            <col style="width:35%;">
            <col style="width:35%;">
            <col style="width:30%;">
            <col style="width:{{ $type['photoColW'] }}px;">
        </colgroup>
        <tr>
            <td><div class="emp-field"><span class="lbl">Employee Ref. No :</span><span class="val">{{ $e?->employee_ref_no ?? 'N/A' }}</span></div></td>
            <td><div class="emp-field"><span class="lbl">Company / BP Name :</span><span class="val">{{ $companyBp }}</span></div></td>
            <td><div class="emp-field"><span class="lbl">ID Type :</span><span class="val">{{ $e?->id_type ?? 'N/A' }}</span></div></td>
            <td rowspan="6" class="sga-photo-cell" width="{{ $type['photoColW'] }}">
                @if($employeePhotoDataUri)
                    <img src="{{ $employeePhotoDataUri }}" alt="Photo" width="{{ $type['photoW'] }}" height="{{ $type['photoH'] }}">
                @else
                    <div class="sga-photo-ph">No Photo</div>
                @endif
            </td>
        </tr>
        <tr>
            <td><div class="emp-field"><span class="lbl">Employee Name :</span><span class="val">{{ $e?->name ?? 'N/A' }}</span></div></td>
            <td><div class="emp-field"><span class="lbl">Plant Area / Location :</span><span class="val">{{ $e?->plant_area_location ?? 'N/A' }}</span></div></td>
            <td><div class="emp-field"><span class="lbl">ID Proof No :</span><span class="val">{{ $e?->id_proof_no ?? 'N/A' }}</span></div></td>
        </tr>
        <tr>
            <td><div class="emp-field"><span class="lbl">Gate Pass No :</span><span class="val">{{ $e?->gate_pass_no ?? 'N/A' }}</span></div></td>
            <td><div class="emp-field"><span class="lbl">Department :</span><span class="val">{{ $e?->department ?? 'N/A' }}</span></div></td>
            <td><div class="emp-field"><span class="lbl">Phone Number :</span><span class="val">{{ $e?->phone_number ?? 'N/A' }}</span></div></td>
        </tr>
        <tr>
            <td><div class="emp-field"><span class="lbl">Gender :</span><span class="val">{{ $e?->gender ?? 'N/A' }}</span></div></td>
            <td><div class="emp-field"><span class="lbl">Designation :</span><span class="val">{{ $e?->designation ?? 'N/A' }}</span></div></td>
            <td rowspan="3" style="vertical-align:top;"><div class="emp-field"><span class="lbl">Address :</span><span class="val">{{ $e?->address ?? 'N/A' }}</span></div></td>
        </tr>
        <tr>
            <td><div class="emp-field"><span class="lbl">Basic Qualification :</span><span class="val">{{ $e?->basic_qualification ?? 'N/A' }}</span></div></td>
            <td><div class="emp-field"><span class="lbl">Trade :</span><span class="val">{{ $e?->trade ?? 'N/A' }}</span></div></td>
        </tr>
        <tr>
            <td><div class="emp-field"><span class="lbl">Grade :</span><span class="val">{{ $e?->grade ?? 'N/A' }}</span></div></td>
            <td><div class="emp-field"><span class="lbl">Job Title / Role :</span><span class="val">{{ $jobRoleName }}</span></div></td>
        </tr>
    </table>

    @if(!empty($groupedCriteria))
    <table class="sga-section-row">
        <tr><td>Comprehensive Skill Gap Analysis</td></tr>
    </table>

    <table class="sga-table">
        <colgroup>
            <col style="width:4%;">
            <col style="width:12%;">
            <col style="width:14%;">
            <col style="width:49%;">
            <col style="width:5%;">
            <col style="width:5%;">
            <col style="width:6%;">
            <col style="width:5%;">
        </colgroup>
        <thead>
            <tr>
                <th class="sl-col">SL.<br>NO</th>
                <th>Skill<br>Category</th>
                <th>Specific<br>Skill</th>
                <th>Assessment Criteria</th>
                <th class="num-col">Marks</th>
                <th class="num-col">Pass<br>Marks</th>
                <th class="num-col-secure">Marks<br>secure</th>
                <th class="num-col-gap">Skill<br>Gap</th>
            </tr>
        </thead>
        <tbody>
            @php $slIdx = 1; @endphp
            @foreach($groupedCriteria as $categoryName => $rows)
            @php $rowSpan = count($rows); @endphp
                @foreach($rows as $rIdx => $row)
                <tr>
                    @if($rIdx === 0)
                        <td class="sga-slno-cell sga-merged-cell" rowspan="{{ $rowSpan }}" style="vertical-align:middle;text-align:center;">{{ $slIdx }}</td>
                        <td class="sga-cat-cell sga-merged-cell" rowspan="{{ $rowSpan }}" style="vertical-align:middle;text-align:center;">{{ $categoryName }}</td>
                    @endif
                    <td class="sga-skill-cell" style="vertical-align:middle;">{{ $row['specific_skill'] }}</td>
                    <td class="sga-desc-cell" style="vertical-align:middle;">{{ $row['description'] }}</td>
                    <td class="sga-num-cell col-marks" style="vertical-align:middle;text-align:center;">{{ $row['max_marks'] }}</td>
                    <td class="sga-num-cell col-pass" style="vertical-align:middle;text-align:center;">{{ $row['pass_marks'] }}</td>
                    <td class="sga-num-cell col-secure" style="vertical-align:middle;text-align:center;">{{ $marksSecured[$row['row_index']] ?? '' }}</td>
                    <td class="sga-num-cell col-gap" style="vertical-align:middle;text-align:center;">{{ \App\Support\SkillGapAssessmentReportBuilder::skillGap($marksSecured[$row['row_index']] ?? '', $row['pass_marks']) }}</td>
                </tr>
                @endforeach
            @php $slIdx++; @endphp
            @endforeach
        </tbody>
    </table>

    <table class="sga-section-row">
        <tr><td>Final Competency, Performance Rating &amp; Training Recommended (Pre-Assessment)</td></tr>
    </table>

    <table class="sga-summary-wrap">
        <tr>
            <td>
                <table class="sga-sum-table">
                    <thead>
                        <tr>
                            <th style="width:8%;">SL.NO</th>
                            <th>Component</th>
                            <th style="width:18%;">Full Marks</th>
                            <th style="width:15%;">Obtained</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categorySummary as $i => $cat)
                        <tr>
                            <td class="sga-num-cell">{{ $i + 1 }}</td>
                            <td>{{ $cat['name'] }}</td>
                            <td class="sga-num-cell">{{ $cat['full'] }}</td>
                            <td class="sga-num-cell">{{ $cat['obtained'] }}</td>
                        </tr>
                        @endforeach
                        <tr class="total">
                            <td colspan="2" class="sga-num-cell">Total Marks</td>
                            <td class="sga-num-cell">{{ $totalFull }}</td>
                            <td class="sga-num-cell">{{ $totalObtained }}</td>
                        </tr>
                        <tr>
                            <td colspan="2">Competency Evaluation (Written Test)</td>
                            <td colspan="2" class="sga-num-cell">{{ $a->competency_evaluation ?? 'Competent' }}</td>
                        </tr>
                        <tr>
                            <td colspan="2" style="font-weight:bold;">Performance Level</td>
                            <td colspan="2" class="sga-num-cell" style="font-weight:bold; color:#1a3c8f;">{{ $performanceLevel }}</td>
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
                            <td>{{ $a->strength_observed ?? '' }}</td>
                        </tr>
                        <tr>
                            <td><label>2. Area of improvement :</label></td>
                            <td>{{ $a->area_of_improvement ?? '' }}</td>
                        </tr>
                        <tr>
                            <td><label>3. Overall competency :</label></td>
                            <td>{{ $a->overall_competency ?? '' }}</td>
                        </tr>
                        <tr>
                            <td><label>4. Recommended for training :</label></td>
                            <td>{{ $a->trainingRecommendedLabel() }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <table class="sga-training">
        <tr>
            <td class="tni-label">Training Recommended</td>
            <td class="tni-field" style="width:50%;">
                <label>1. Training Needs :</label><br>
                {!! nl2br(e($trainingNeeds)) !!}
            </td>
            <td class="tni-field" style="width:50%;">
                <label>2. Training Needs :</label><br>
                {!! nl2br(e($secondTrainingNeed)) !!}
            </td>
        </tr>
    </table>

    <table class="sga-remarks">
        <tr>
            <td class="lbl">Participant Assessment Remarks :</td>
            <td>{{ $a->participant_remarks ?? '' }}</td>
        </tr>
    </table>

    <table class="sga-perf-scale">
        <tr>
            <td># EXCELLENT (86-100), VERY GOOD (71-85), GOOD (56-70), AVERAGE (41-55), BELOW AVERAGE (&le;40)</td>
            <td style="text-align:right; font-weight:bold; font-size:{{ $t['table'] }}pt; width:28%;">Assessor's ID: {{ $assessorPunchCode ?: '—' }}</td>
        </tr>
    </table>
    @endif

    <table class="sga-footer">
        <tr>
            <td>
                <strong>Central Tool Room and Training Centre (CTTC), Bhubaneswar</strong><br>
                MSME Technology Centre, Bhubaneswar<br>
                (A Govt. of India Society Ministry of Micro, Small and Medium Enterprises)<br>
                B-36 Chandaka Industrial Area, Bhubaneswar-751024, Odisha<br>
                Phone: 91-674-2654700 to 2654712, Fax: 91-674-2654768<br>
                Website: www.cttc.gov.in, E-mail: cttc@cttc.gov.in
            </td>
            <td class="right">This is a system-generated report and does not require a signature</td>
        </tr>
    </table>
</div>
</body>
</html>
