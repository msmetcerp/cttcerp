<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">

    <title>Vendor Employee Register</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 10mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #222;
            line-height: 1.4;
        }

        .header {
            text-align: center;
            margin-bottom: 14px;
            padding: 10px 0;
            border-top: 4px solid #1f3a5f;
            border-bottom: 1px solid #1f3a5f;
        }

        .header h2 {
            font-size: 17px;
            letter-spacing: 1.5px;
            color: #1f3a5f;
            margin: 0 0 6px;
        }

        .header p {
            margin: 2px 0;
            font-size: 10px;
            color: #444;
        }

        .header strong {
            color: #1f3a5f;
        }

        .employee-card {
            width: 100%;
            border: 1px solid #b5bcc7;
            border-collapse: collapse;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        .employee-card td {
            padding: 6px;
            vertical-align: top;
        }

        .employee-heading {
            background: #1f3a5f;
            color: #fff;
            font-weight: bold;
            font-size: 10px;
            letter-spacing: .3px;
            border-bottom: 1px solid #1f3a5f;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
        }

        .details-table td {
            padding: 3px 4px;
            border-bottom: 1px solid #e6e9ee;
        }

        .field-label {
            font-weight: bold;
            width: 42%;
            color: #555;
            background: #f5f7fa;
        }

        .photo-cell {
            text-align: center;
            vertical-align: middle !important;
            border-left: 1px solid #d5dae1;
            background: #fafbfc;
        }

        .employee-photo {
            width: 75px;
            height: 90px;
            object-fit: cover;
            border: 1px solid #9aa3b0;
            padding: 2px;
            background: #fff;
        }

        .photo-placeholder {
            width: 75px;
            height: 90px;
            border: 1px dashed #9aa3b0;
            text-align: center;
            line-height: 90px;
            color: #888;
            font-size: 9px;
            background: #fff;
        }

        .footer {
            text-align: center;
            font-size: 8px;
            color: #777;
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px solid #ccc;
        }
    </style>
</head>

<body>

    <div class="header">
        <h2>VENDOR EMPLOYEE REGISTER</h2>

        <p>
            <strong>Selected Vendor:</strong>
            {{ $vendor?->name ?? 'All Vendors' }}
        </p>

        <p>
            <strong>Total Employees:</strong>
            {{ $employees->count() }}
        </p>
    </div>

    @foreach ($employees as $index => $employee)

        <table class="employee-card details-table">
            <tr>
                <td colspan="5" class="employee-heading" style="padding: 6px;">
                    {{ $index + 1 }}. {{ $employee->name ?? 'N/A' }}
                </td>
            </tr>
            <tr>
                <td class="field-label" style="width: 15%;">Employee ID</td>
                <td style="width: 21%;">{{ $employee->employee_ref_no ?: '—' }}</td>
                <td class="field-label" style="width: 17%;">Grade</td>
                <td style="width: 27%;">{{ $employee->grade ?: '—' }}</td>
                <td rowspan="8" style="width: 20%;" class="photo-cell">
                    @if ($employee->pdf_photo)
                        <img src="{{ $employee->pdf_photo }}" class="employee-photo">
                    @else
                        <div class="photo-placeholder">
                            No Photo
                        </div>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="field-label">Gate Pass No</td>
                <td>{{ $employee->gate_pass_no ?: '—' }}</td>
                <td class="field-label">Department</td>
                <td>{{ $employee->department ?: '—' }}</td>
            </tr>
            <tr>
                <td class="field-label">Gender</td>
                <td>{{ $employee->gender ?: '—' }}</td>
                <td class="field-label">Designation</td>
                <td>{{ $employee->designation ?: '—' }}</td>
            </tr>
            <tr>
                <td class="field-label">Job Role</td>
                <td>{{ $employee->pdf_job_role ?? $employee->jobRole?->name ?? '—' }}</td>
                <td class="field-label">Trade</td>
                <td>{{ $employee->trade ?: '—' }}</td>
            </tr>
            <tr>
                <td class="field-label">Qualification</td>
                <td>{{ $employee->basic_qualification ?: '—' }}</td>
                <td class="field-label">Phone</td>
                <td>{{ $employee->phone_number ?: '—' }}</td>
            </tr>
            <tr>
                <td class="field-label"></td>
                <td></td>
                <td class="field-label">ID Type</td>
                <td>{{ $employee->id_type ?: '—' }}</td>
            </tr>
            <tr>
                <td class="field-label"></td>
                <td></td>
                <td class="field-label">ID Proof No</td>
                <td>{{ $employee->id_proof_no ?: '—' }}</td>
            </tr>
            <tr>
                <td class="field-label"></td>
                <td></td>
                <td class="field-label">Plant / Area</td>
                <td>{{ $employee->plant_area_location ?: '—' }}</td>
            </tr>
        </table>

    @endforeach

    <div class="footer">
        Vendor Employee Register
    </div>

</body>

</html>