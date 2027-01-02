<div class="sga-wrapper{{ $canViewPdf ? '' : ' sga-no-pdf-access' }}{{ !empty($isFormLocked) ? ' sga-form-locked' : '' }}" x-data="sgaCameraComponent()">
<link href="{{ asset('css/tom-select.css') }}" rel="stylesheet">
<script src="{{ asset('js/tom-select.js') }}"></script>
<link href="{{ asset('css/cropper.min.css') }}" rel="stylesheet">
<script src="{{ asset('js/cropper.min.js') }}"></script>
<style>
/* ============================================================
   SGA FORM SCOPED STYLES — All rules are prefixed with
   .sga-wrapper so they never affect Filament admin CSS.
   ============================================================ */

.sga-wrapper *, .sga-wrapper *::before, .sga-wrapper *::after {
    box-sizing: border-box;
}

.sga-wrapper {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11px;
    line-height: 1.3;
}

.sga-wrapper .sga-doc {
    background: #fff;
    max-width: 900px;
    margin: 0 auto;
    border: 2px solid #1a3c8f;
    padding: 8px;
}

/* ---- TOP HEADER ---- */
.sga-wrapper .sga-header {
    display: grid;
    grid-template-columns: 180px 1fr 180px;
    align-items: center;
    border-bottom: 2px solid #1a3c8f;
    padding-bottom: 6px;
    margin-bottom: 4px;
}
.sga-wrapper .sga-header-center {
    text-align: center;
    justify-self: center;
    width: 100%;
    grid-column: 2;
}
.sga-wrapper .sga-header-center h1 {
    font-size: 24px;
    font-weight: bold;
    color: #1a3c8f;
    margin: 0;
    padding: 0;
    line-height: 1.4;
}
.sga-wrapper .sga-header-center h2 {
    font-size: 16px;
    color: #1a3c8f;
    margin: 0;
    padding: 0;
    font-weight: bold;
    line-height: 1.4;
}
.sga-wrapper .sga-header-center h3 {
    font-size: 20px;
    font-weight: bold;
    color: #1a3c8f;
    margin: 0;
    padding: 0;
    line-height: 1.4;
}
.sga-wrapper .sga-logo-placeholder {
    width: 100px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    color: #666;
    border: 1px dashed #ccc;
    flex-shrink: 0;
}

/* ---- SECTION TITLES ---- */
.sga-wrapper .sga-section-title {
    background: #1a3c8f;
    color: #fff;
    text-align: center;
    font-weight: bold;
    font-size: 12px;
    padding: 4px 8px;
    margin: 6px 0 0 0;
}

/* ---- EMPLOYEE SELECTOR BAR ---- */
.sga-wrapper .sga-emp-selector {
    background: #f0f4ff;
    border: 2px solid #1a3c8f;
    border-radius: 4px;
    padding: 10px 14px;
    margin-bottom: 10px;
    display: flex;
    gap: 16px;
    align-items: center;
    flex-wrap: wrap;
}
.sga-wrapper .sga-emp-selector-field {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}
.sga-wrapper .sga-emp-selector-field select,
.sga-wrapper .sga-emp-selector-field input[type="date"] {
    min-width: 180px;
}
.sga-wrapper .sga-emp-selector label {
    font-weight: bold;
    color: #1a3c8f;
    font-size: 12px;
    white-space: nowrap;
    margin: 0;
}
.sga-wrapper .sga-emp-selector select,
.sga-wrapper .sga-emp-selector input[type="date"] {
    border: 1px solid #1a3c8f;
    border-radius: 3px;
    padding: 5px 8px;
    font-size: 11px;
    color: #111;
    background: #fff;
    min-width: 200px;
    font-family: Arial, Helvetica, sans-serif;
}
.sga-wrapper .sga-tom-select-wrap {
    flex: 1 1 220px;
    min-width: 200px;
    max-width: 100%;
}
.sga-wrapper .sga-create-employee-btn {
    margin-top: 6px;
    border: none;
    background: transparent;
    color: #1a3c8f;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    padding: 0;
    text-align: left;
}
.sga-wrapper .sga-create-employee-btn:hover {
    text-decoration: underline;
}
.sga-create-emp-form {
    padding: 16px;
    display: grid;
    gap: 12px;
}
.sga-create-emp-field label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #333;
    margin-bottom: 4px;
}
.sga-create-emp-field .sga-required {
    color: #c00;
}
.sga-create-emp-field input,
.sga-create-emp-field select {
    width: 100%;
    border: 1px solid #1a3c8f;
    border-radius: 4px;
    padding: 8px 10px;
    font-size: 13px;
}
.sga-create-emp-field .sga-field-error {
    color: #c00;
    font-size: 11px;
    margin-top: 4px;
}
.sga-create-emp-hint {
    margin: 0;
    font-size: 12px;
    color: #555;
    line-height: 1.4;
}
.sga-wrapper .sga-tom-select-wrap .ts-wrapper {
    width: 100%;
}
.sga-wrapper .sga-tom-select-wrap .ts-control {
    min-height: 30px;
    font-size: 11px;
    border: 1px solid #1a3c8f;
    border-radius: 3px;
    padding: 4px 8px;
    background: #fff;
}
.sga-wrapper .sga-tom-select-wrap .ts-dropdown {
    font-size: 11px;
    z-index: 60;
}
.sga-wrapper .sga-emp-cell .sga-tom-select-wrap {
    width: 100%;
    max-width: 100%;
}
.sga-wrapper .sga-emp-cell .sga-tom-select-wrap .ts-control {
    border: 1px solid #ccc;
    font-weight: bold;
}

/* ---- EMPLOYEE DETAILS TABLE ---- */
.sga-wrapper .sga-emp-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fff3cd;
    border: 1px solid #1a3c8f;
    border-bottom: none;
    padding: 3px 8px;
}
.sga-wrapper .sga-emp-header .sga-sl-block {
    font-weight: bold;
    font-size: 11px;
}
.sga-wrapper .sga-emp-header .sga-emp-title {
    font-weight: bold;
    font-size: 13px;
    color: #1a3c8f;
}
.sga-wrapper .sga-emp-header .sga-date-block {
    font-weight: bold;
    font-size: 11px;
}
.sga-wrapper .sga-emp-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    border: 1px solid #1a3c8f;
}
.sga-wrapper .sga-emp-grid-with-photo {
    display: grid;
    grid-template-columns: 1.2fr 1.2fr 1fr 80px;
    border: 1px solid #1a3c8f;
}
.sga-wrapper .sga-emp-col {
    display: flex;
    flex-direction: column;
    border-right: 1px solid #1a3c8f;
}
.sga-wrapper .sga-emp-col:last-child, .sga-wrapper .sga-photo-cell {
    border-right: none;
}
.sga-wrapper .sga-emp-cell {
    border-bottom: 1px solid #1a3c8f;
    padding: 3px 6px;
    display: flex;
    align-items: flex-start;
    gap: 6px;
    min-height: 24px;
}
.sga-wrapper .sga-emp-cell:last-child { 
    border-bottom: none; 
}
.sga-wrapper .sga-emp-cell.sga-flex-1 {
    flex: 1;
}
.sga-wrapper .sga-emp-cell > .sga-no-print {
    flex: 1 1 auto;
    min-width: 0;
}
.sga-wrapper .sga-emp-cell label {
    color: #555;
    font-size: 10px;
    width: 115px;
    flex-shrink: 0;
    font-weight: 600;
    margin: 0;
    padding-top: 1px;
    line-height: 1.2;
}
.sga-wrapper .sga-emp-cell span {
    font-weight: bold;
    color: #111;
    font-size: 11px;
    line-height: 1.2;
    word-break: break-word;
}
.sga-wrapper .sga-emp-cell select.sga-bp-select {
    border: 1px solid #ccc;
    background: #fff;
    padding: 2px 4px;
    font-size: 11px;
    color: #111;
    font-weight: bold;
    border-radius: 3px;
    max-width: 150px;
}
.sga-wrapper .sga-emp-input {
    border: none;
    background: transparent;
    border-bottom: 1px dashed #ccc;
    font-size: 11px;
    font-weight: bold;
    color: #111;
    width: 100%;
    outline: none;
    padding: 1px 2px;
}
.sga-wrapper .sga-emp-input:focus {
    border-bottom: 1px solid #1a3c8f;
    background: #f8f8f8;
}
.sga-wrapper .sga-emp-input.sga-emp-readonly,
.sga-wrapper .sga-emp-input.sga-emp-readonly:focus {
    border-bottom: none;
    background: transparent;
    cursor: default;
    pointer-events: none;
}
.sga-wrapper .sga-only-print {
    display: none;
}
.sga-wrapper .sga-photo-cell {
    grid-row: span 6;
    border-bottom: 1px solid #1a3c8f;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f8f8;
}
.sga-wrapper .sga-photo-cell img {
    max-width: 70px;
    max-height: 80px;
    width: auto;
    height: auto;
    object-fit: cover;
    display: block;
}
.sga-wrapper .sga-photo-placeholder {
    max-width: 70px;
    max-height: 80px;
    width: 70px;
    height: 80px;
    background: #e0e0e0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 9px;
    color: #999;
    text-align: center;
}

/* ---- SKILL GAP TABLE ---- */
.sga-wrapper .sga-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 10px;
}
.sga-wrapper .sga-table th {
    background: #fff3cd;
    border: 1px solid #1a3c8f;
    padding: 4px 5px;
    text-align: center;
    font-weight: bold;
    font-size: 10px;
    color: #222;
}
.sga-wrapper .sga-table th.sga-op-comp-head {
    background: #dbeafe;
    color: #1a3c8f;
    font-size: 11px;
    letter-spacing: 0.02em;
}
.sga-wrapper .sga-table th.sga-domain-comp-head {
    background: #dcfce7;
    color: #166534;
    font-size: 11px;
    letter-spacing: 0.02em;
}
.sga-wrapper .sga-table td.sga-domain-merged {
    background: #f0fdf4;
    vertical-align: middle;
    font-weight: bold;
    position: relative;
}
.sga-wrapper .sga-domain-marks-input {
    width: 52px;
}
.sga-wrapper .sga-domain-config-cell {
    padding: 4px 3px !important;
}
.sga-wrapper .sga-domain-config-stack {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    min-height: 100%;
}
.sga-wrapper .sga-domain-config-value {
    font-size: 12px;
    font-weight: 700;
    color: #166534;
}
.sga-wrapper .sga-domain-config-input {
    width: 48px;
    border: 1px solid #86efac;
    border-radius: 3px;
    text-align: center;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 3px;
    background: #fff;
}
.sga-wrapper .sga-domain-config-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 3px;
}
.sga-wrapper .sga-domain-config-btn {
    border: 1px solid #16a34a;
    background: #16a34a;
    color: #fff;
    border-radius: 3px;
    font-size: 9px;
    font-weight: 700;
    line-height: 1.2;
    padding: 2px 5px;
    cursor: pointer;
    white-space: nowrap;
}
.sga-wrapper .sga-domain-config-btn.secondary {
    background: #fff;
    color: #166534;
}
.sga-wrapper .sga-domain-config-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.sga-wrapper .sga-table td {
    border: 1px solid #1a3c8f;
    padding: 3px 5px;
    vertical-align: middle;
    color: #111;
}
.sga-wrapper .sga-table .sga-cat-cell {
    background: #fff;
    text-align: center;
    font-weight: bold;
    color: #1a3c8f;
    font-size: 10px;
    vertical-align: middle;
}
.sga-wrapper .sga-table .sga-slno-cell {
    background: #fff3cd;
    text-align: center;
    font-weight: bold;
    vertical-align: middle;
}
.sga-wrapper .sga-table .sga-merged-cell {
    text-align: center;
    vertical-align: middle;
}
.sga-wrapper .sga-table .sga-num-cell {
    text-align: center;
}
.sga-wrapper .sga-marks-input {
    width: 44px;
    border: none;
    border-radius: 0;
    padding: 2px 4px;
    text-align: center;
    font-size: 11px;
    font-weight: bold;
    color: #222;
    font-family: Arial, Helvetica, sans-serif;
    background: transparent;
}
.sga-wrapper .sga-marks-input:focus {
    outline: none;
    background: #fff8e1;
}

/* ---- SUMMARY TABLE ---- */
.sga-wrapper .sga-summary {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border: 1px solid #1a3c8f;
    border-top: none;
}
.sga-wrapper .sga-sum-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 10px;
}
.sga-wrapper .sga-sum-table th {
    background: #fff3cd;
    border: 1px solid #1a3c8f;
    padding: 4px 5px;
    font-weight: bold;
    text-align: center;
}
.sga-wrapper .sga-sum-table td {
    border: 1px solid #1a3c8f;
    padding: 3px 6px;
    vertical-align: middle;
}
.sga-wrapper .sga-sum-table td .sga-obs-textarea {
    vertical-align: top;
}
.sga-wrapper .sga-sum-table .sga-total-row td {
    font-weight: bold;
    background: #f5f5f5;
}
.sga-wrapper .sga-sum-table .sga-total-row.sga-sum-op td {
    background: #dbeafe;
    color: #1a3c8f;
}
.sga-wrapper .sga-sum-table .sga-total-row.sga-sum-domain td {
    background: #dcfce7;
    color: #166534;
}

/* ---- OBSERVATIONS TABLE ---- */
.sga-wrapper .sga-obs-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 10px;
}
.sga-wrapper .sga-obs-table td {
    border: 1px solid #1a3c8f;
    padding: 3px 6px;
    vertical-align: top;
}
.sga-wrapper .sga-obs-table th {
    background: #fff3cd;
    border: 1px solid #1a3c8f;
    padding: 4px 5px;
    font-weight: bold;
    text-align: center;
    font-size: 10px;
}
.sga-wrapper .sga-obs-table label {
    font-weight: bold;
    color: #222;
    white-space: nowrap;
    margin: 0;
    display: inline-block;
    padding-top: 4px;
}
.sga-wrapper .sga-obs-textarea {
    width: 100%;
    min-width: 60px;
    min-height: 52px;
    border: 1px solid #ccc;
    border-radius: 2px;
    font-size: 10px;
    padding: 4px 6px;
    outline: none;
    background: #fff;
    color: #111;
    resize: vertical;
    line-height: 1.4;
    font-family: Arial, Helvetica, sans-serif;
}
.sga-wrapper .sga-obs-textarea:focus {
    border-color: #1a3c8f;
    background: #fff8e1;
}
.sga-wrapper .sga-overall-competency-wrap {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.sga-wrapper .sga-competency-suggestions {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}
.sga-wrapper .sga-competency-chip {
    font-size: 9px;
    padding: 3px 7px;
    border-radius: 12px;
    border: 1px solid #1a3c8f;
    background: #fff;
    color: #1a3c8f;
    cursor: pointer;
    font-weight: 600;
    line-height: 1.2;
    white-space: nowrap;
}
.sga-wrapper .sga-competency-chip:hover {
    background: #eef3ff;
}
.sga-wrapper .sga-competency-chip.is-calculated {
    border-color: #28a745;
    color: #1e7e34;
}
.sga-wrapper .sga-competency-chip.is-selected {
    background: #1a3c8f;
    color: #fff;
    border-color: #1a3c8f;
}
.sga-wrapper .sga-competency-chip.is-calculated.is-selected {
    background: #28a745;
    border-color: #28a745;
    color: #fff;
}
.sga-wrapper .sga-competency-hint {
    font-size: 9px;
    color: #666;
    line-height: 1.3;
}
.sga-wrapper .sga-label-with-info {
    display: inline-flex;
    align-items: flex-start;
    gap: 4px;
    max-width: 100%;
}
.sga-wrapper .sga-label-with-info > span,
.sga-wrapper .sga-label-with-info > label {
    flex: 1;
    min-width: 0;
}
.sga-wrapper .sga-kb-info-btn {
    flex-shrink: 0;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    border: 1px solid #1a3c8f;
    background: #1a3c8f;
    color: #fff;
    font-size: 10px;
    font-weight: bold;
    font-style: italic;
    font-family: Georgia, serif;
    line-height: 14px;
    text-align: center;
    padding: 0;
    cursor: pointer;
    margin-top: 2px;
}
.sga-wrapper .sga-kb-info-btn:hover {
    background: #0f2a6b;
    border-color: #0f2a6b;
}
.sga-wrapper .sga-bottom-row .sga-label-cell.sga-label-with-info {
    display: flex;
    gap: 6px;
    align-items: center;
}
.sga-kb-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.55);
    z-index: 10050;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.sga-kb-modal {
    background: #fff;
    border-radius: 8px;
    width: 100%;
    max-width: 640px;
    max-height: 85vh;
    display: flex;
    flex-direction: column;
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.25);
    border: 2px solid #1a3c8f;
}
.sga-kb-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    border-bottom: 1px solid #1a3c8f;
    background: #fff3cd;
}
.sga-wrapper .sga-comp-marks {
    display: flex;
    flex-direction: column;
    gap: 3px;
    margin-bottom: 6px;
    text-align: left;
}
.sga-wrapper .sga-comp-marks-label {
    font-size: 10px;
    font-weight: bold;
    color: #1a3c8f;
}
.sga-wrapper .sga-comp-marks-input {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #c7d2e8;
    border-radius: 4px;
    padding: 4px 6px;
    font-size: 12px;
    font-family: Arial, Helvetica, sans-serif;
}
.sga-wrapper .sga-comp-marks-hint {
    font-size: 9px;
    color: #888;
    font-style: italic;
    line-height: 1.25;
}
.sga-wrapper .sga-assessor-remarks {
    margin: 10px 0;
    border: 1px dashed #f0a500;
    background: #fffbf0;
    border-radius: 6px;
    padding: 10px 12px;
}
.sga-wrapper .sga-assessor-remarks-head {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 8px;
    margin-bottom: 6px;
}
.sga-wrapper .sga-assessor-remarks-title {
    font-weight: bold;
    font-size: 12px;
    color: #8a5a00;
}
.sga-wrapper .sga-assessor-remarks-note {
    font-size: 10px;
    color: #b07c1d;
    font-style: italic;
}
.sga-wrapper .sga-assessor-remarks-input {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #e0c98a;
    border-radius: 4px;
    padding: 6px 8px;
    font-size: 12px;
    font-family: Arial, Helvetica, sans-serif;
    resize: vertical;
    background: #fff;
}
.sga-review-body {
    padding: 16px;
    overflow-y: auto;
}
.sga-review-warning {
    background: #fff3cd;
    border: 1px solid #ffe08a;
    border-left: 4px solid #f0a500;
    border-radius: 6px;
    padding: 10px 14px;
    font-size: 13px;
    color: #6b4e00;
    margin-bottom: 14px;
}
.sga-review-blank-list {
    margin: 8px 0 0;
    padding-left: 18px;
}
.sga-review-blank-list li {
    margin: 2px 0;
}
.sga-review-ok {
    background: #e6f4ea;
    border: 1px solid #b7e1c1;
    border-left: 4px solid #28a745;
    border-radius: 6px;
    padding: 10px 14px;
    font-size: 13px;
    color: #1e6b32;
    margin-bottom: 14px;
}
.sga-review-summary h4 {
    margin: 0 0 8px;
    font-size: 13px;
    color: #1a3c8f;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.sga-review-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.sga-review-table td {
    border: 1px solid #e2e2e2;
    padding: 6px 10px;
    vertical-align: top;
}
.sga-review-key {
    width: 38%;
    font-weight: 600;
    color: #333;
    background: #f7f8fa;
}
.sga-review-val {
    color: #222;
    word-break: break-word;
}
.sga-review-empty {
    font-size: 13px;
    color: #777;
    margin: 0;
}
.sga-review-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 12px 16px;
    border-top: 1px solid #e2e2e2;
    background: #fafafa;
}
.sga-review-actions .sga-btn-save,
.sga-review-actions .sga-btn-draft {
    padding: 9px 22px;
    font-size: 13px;
    font-weight: bold;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    letter-spacing: 0.5px;
    font-family: Arial, Helvetica, sans-serif;
}
.sga-review-actions .sga-btn-save {
    background: #1a3c8f;
    color: #fff;
}
.sga-review-actions .sga-btn-save:hover {
    background: #0d2461;
}
.sga-review-actions .sga-btn-draft {
    background: #e2e6ee;
    color: #1a3c8f;
}
.sga-review-actions .sga-btn-draft:hover {
    background: #d2d8e6;
}
.sga-kb-modal-header h3 {
    margin: 0;
    font-size: 14px;
    color: #1a3c8f;
}
.sga-kb-modal-close {
    background: transparent;
    border: none;
    font-size: 22px;
    line-height: 1;
    cursor: pointer;
    color: #555;
    padding: 0 4px;
}
.sga-kb-modal-toolbar {
    padding: 12px 16px;
    border-bottom: 1px solid #e0e0e0;
    background: #f8f9fc;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.sga-kb-modal-search-row {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}
.sga-kb-modal-search-input {
    flex: 1;
    min-width: 160px;
    padding: 7px 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
    font-size: 12px;
    outline: none;
}
.sga-kb-modal-search-input:focus {
    border-color: #1a3c8f;
    box-shadow: 0 0 0 2px rgba(26, 60, 143, 0.12);
}
.sga-kb-modal-filter-row {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}
.sga-kb-modal-filter-row label {
    font-size: 10px;
    font-weight: bold;
    color: #555;
    margin: 0;
    white-space: nowrap;
}
.sga-kb-modal-select {
    padding: 5px 8px;
    border: 1px solid #ccc;
    border-radius: 4px;
    font-size: 11px;
    background: #fff;
    color: #222;
    min-width: 120px;
}
.sga-kb-modal-clear-btn {
    font-size: 10px;
    padding: 6px 10px;
    border: 1px solid #999;
    border-radius: 4px;
    background: #fff;
    color: #555;
    cursor: pointer;
    white-space: nowrap;
}
.sga-kb-modal-clear-btn:hover {
    background: #f0f0f0;
}
.sga-kb-modal-count {
    font-size: 10px;
    color: #666;
    margin-left: auto;
}
.sga-kb-modal-body {
    padding: 16px;
    overflow-y: auto;
    flex: 1;
}
.sga-kb-modal-loader {
    text-align: center;
    padding: 32px 16px;
    color: #1a3c8f;
    font-size: 13px;
}
.sga-kb-modal-empty {
    text-align: center;
    padding: 24px 16px;
    color: #777;
    font-size: 12px;
}
.sga-kb-entry {
    border: 1px solid #ccc;
    border-radius: 6px;
    padding: 10px 12px;
    margin-bottom: 10px;
    background: #fafafa;
}
.sga-kb-entry:last-child {
    margin-bottom: 0;
}
.sga-kb-entry-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 10px;
}
.sga-kb-entry-row:last-child {
    margin-bottom: 0;
}
.sga-kb-entry-row-both {
    justify-content: flex-end;
    padding-top: 4px;
    border-top: 1px dashed #ddd;
    margin-top: 4px;
}
.sga-kb-entry-col {
    flex: 1;
    min-width: 0;
}
.sga-kb-field-label {
    display: block;
    font-size: 9px;
    font-weight: bold;
    text-transform: uppercase;
    color: #666;
    letter-spacing: 0.03em;
    margin-bottom: 4px;
}
.sga-kb-entry-title {
    font-weight: bold;
    color: #1a3c8f;
    font-size: 12px;
    line-height: 1.4;
    word-break: break-word;
}
.sga-kb-entry-content {
    font-size: 11px;
    color: #222;
    white-space: pre-wrap;
    line-height: 1.45;
    word-break: break-word;
}
.sga-kb-btn-copy {
    flex-shrink: 0;
    font-size: 10px;
    padding: 5px 12px;
    border-radius: 4px;
    border: 1px solid #1a3c8f;
    cursor: pointer;
    font-weight: bold;
    background: #fff;
    color: #1a3c8f;
    margin-top: 16px;
    white-space: nowrap;
}
.sga-kb-entry-row-both .sga-kb-btn-copy {
    margin-top: 8px;
}
.sga-kb-btn-copy:hover {
    background: #eef3ff;
}
.sga-kb-btn-copy-both {
    background: #1a3c8f;
    color: #fff;
}
.sga-kb-btn-copy-both:hover {
    background: #0f2a6b;
}
.sga-kb-toast {
    position: fixed;
    bottom: 24px;
    right: 24px;
    background: #1a3c8f;
    color: #fff;
    padding: 8px 14px;
    border-radius: 6px;
    font-size: 12px;
    z-index: 10060;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}
.sga-wrapper .sga-obs-select {
    border: none;
    padding: 2px 4px;
    font-size: 11px;
    background: transparent;
    border-radius: 0;
    font-family: Arial, Helvetica, sans-serif;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    background-image: none;
}
.sga-wrapper .sga-obs-select::-ms-expand {
    display: none;
}
.sga-wrapper .sga-obs-select:focus {
    outline: none;
    background: #fff8e1;
}
.sga-wrapper .sga-obs-select-print {
    font-size: 11px;
    font-weight: bold;
    color: #111;
}

/* ---- BOTTOM SECTION ---- */
.sga-wrapper .sga-bottom-row {
    border: 1px solid #1a3c8f;
    border-top: none;
    display: grid;
    grid-template-columns: 130px 1fr;
}
.sga-wrapper .sga-bottom-row .sga-label-cell {
    background: #fff3cd;
    font-weight: bold;
    padding: 4px 6px;
    border-right: 1px solid #1a3c8f;
    display: flex;
    align-items: center;
    font-size: 10px;
}
.sga-wrapper .sga-bottom-row .sga-value-cell {
    padding: 3px 6px;
}
.sga-wrapper .sga-bottom-row textarea {
    width: 100%;
    border: none;
    font-size: 10px;
    resize: vertical;
    min-height: 36px;
    background: transparent;
    font-family: Arial, sans-serif;
    outline: none;
    padding: 2px 4px;
}
.sga-wrapper .sga-bottom-row textarea:focus {
    outline: 1px solid #1a3c8f;
    background: #fff8e1;
}

/* ---- TRAINING NEEDS ---- */
.sga-wrapper .sga-training-section {
    border: 1px solid #1a3c8f;
    border-top: none;
    border-bottom: none;
}
.sga-wrapper .sga-training-bar {
    border-bottom: 1px solid #1a3c8f;
    display: flex;
    align-items: stretch;
}
.sga-wrapper .sga-training-label {
    background: #fff3cd;
    font-weight: bold;
    padding: 4px 8px;
    width: 130px;
    border-right: 1px solid #1a3c8f;
    font-size: 10px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    line-height: 1.2;
}
.sga-wrapper .sga-training-fields {
    flex: 1;
    display: grid;
    grid-template-columns: 1fr 1fr;
    min-width: 0;
}
.sga-wrapper .sga-training-section.sga-training-single .sga-training-fields {
    grid-template-columns: 1fr;
}
.sga-wrapper .sga-training-section.sga-training-single .sga-training-row {
    border-right: none;
}
.sga-wrapper .sga-training-row {
    padding: 4px 8px;
    border-right: 1px solid #1a3c8f;
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 4px;
    font-size: 10px;
    min-width: 0;
}
.sga-wrapper .sga-training-row:last-child {
    border-right: none;
}
.sga-wrapper .sga-training-row label {
    font-weight: bold;
    white-space: nowrap;
    margin: 0;
    flex-shrink: 0;
    padding-top: 0;
}
.sga-wrapper .sga-training-input-wrap {
    flex: 1;
    min-width: 0;
}
.sga-wrapper .sga-training-textarea {
    width: 100%;
    min-width: 60px;
    min-height: 52px;
    border: 1px solid #ccc;
    border-radius: 2px;
    font-size: 10px;
    padding: 4px 6px;
    outline: none;
    background: #fff;
    color: #111;
    resize: vertical;
    line-height: 1.4;
    font-family: Arial, Helvetica, sans-serif;
}
.sga-wrapper .sga-training-textarea:focus {
    border-color: #1a3c8f;
    background: #fff8e1;
}
.sga-wrapper .sga-training-section.is-disabled .sga-training-textarea:disabled {
    background: #f0f0f0;
    color: #888;
    cursor: not-allowed;
    border-color: #ddd;
    resize: none;
}
.sga-wrapper .sga-training-section.is-disabled .sga-training-label {
    opacity: 0.65;
}

/* ---- PERFORMANCE SCALE BAR ---- */
.sga-wrapper .sga-perf-scale {
    border: 1px solid #1a3c8f;
    border-top: none;
    padding: 4px 8px;
    font-size: 9px;
    color: #444;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

/* ---- FOOTER ---- */
.sga-wrapper .sga-footer {
    margin-top: 10px;
    font-size: 9px;
    color: #444;
    display: flex;
    justify-content: space-between;
}
.sga-wrapper .sga-footer div {
    line-height: 1.5;
}

/* ---- SUBMIT BUTTON ---- */
.sga-wrapper .sga-submit-bar {
    margin-top: 12px;
    text-align: center;
    padding-bottom: 4px;
}
.sga-wrapper .sga-submit-bar .sga-btn-save {
    background: #1a3c8f;
    color: #fff;
    border: none;
    padding: 10px 40px;
    font-size: 13px;
    font-weight: bold;
    border-radius: 4px;
    cursor: pointer;
    letter-spacing: 1px;
    font-family: Arial, Helvetica, sans-serif;
}
.sga-wrapper .sga-submit-bar .sga-btn-save:hover {
    background: #0d2461;
}
.sga-wrapper .sga-submit-bar .sga-back-link {
    font-size: 12px;
    color: #666;
    text-decoration: none;
    margin-left: 12px;
}
.sga-wrapper .sga-submit-bar .sga-back-link:hover {
    color: #333;
}

/* ---- FLASH MESSAGE ---- */
.sga-wrapper .sga-flash-msg {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
    border-radius: 4px;
    padding: 10px 16px;
    margin-bottom: 10px;
    font-size: 12px;
}
.sga-wrapper .sga-flash-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.sga-wrapper .sga-role-warning {
    background: #fff3cd;
    border: 2px solid #ffc107;
    color: #856404;
    padding: 10px 14px;
    margin-bottom: 10px;
    border-radius: 4px;
    font-size: 12px;
    line-height: 1.5;
}
.sga-wrapper .sga-draft-banner {
    background: #e8f4fd;
    border: 1px solid #1a3c8f;
    color: #1a3c8f;
    padding: 10px 14px;
    margin-bottom: 10px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
}
.sga-wrapper .sga-submitted-banner {
    background: #d4edda;
    border: 1px solid #28a745;
    color: #155724;
    padding: 10px 14px;
    margin-bottom: 10px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
}
.sga-wrapper .sga-viewonly-banner {
    background: #e2e3e5;
    border: 2px solid #6c757d;
    color: #383d41;
    padding: 10px 14px;
    margin-bottom: 10px;
    border-radius: 4px;
    font-size: 12px;
    line-height: 1.5;
}
.sga-wrapper .sga-changes-log {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    padding: 12px 14px;
    margin: 16px 0;
    max-width: 900px;
    margin-left: auto;
    margin-right: auto;
}
.sga-wrapper .sga-changes-log h4 {
    margin: 0 0 10px 0;
    font-size: 13px;
    color: #1a3c8f;
    font-weight: bold;
}
.sga-wrapper .sga-changes-log-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 11px;
}
.sga-wrapper .sga-changes-log-table th,
.sga-wrapper .sga-changes-log-table td {
    border: 1px solid #dee2e6;
    padding: 6px 8px;
    text-align: left;
    vertical-align: top;
}
.sga-wrapper .sga-changes-log-table th {
    background: #e9ecef;
    font-weight: bold;
}
.sga-wrapper .sga-changes-log-table .sga-log-admin {
    color: #856404;
    font-weight: bold;
}
.sga-wrapper .sga-changes-log-changes {
    margin: 4px 0 0 0;
    padding-left: 16px;
    font-size: 10px;
    color: #555;
}
.sga-wrapper .sga-changes-log-pager {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 10px;
    flex-wrap: wrap;
}
.sga-wrapper .sga-changes-log-pager-meta {
    font-size: 11px;
    color: #555;
}
.sga-wrapper .sga-changes-log-pager-actions {
    display: flex;
    gap: 8px;
    align-items: center;
}
.sga-wrapper .sga-changes-log-pager button {
    border: 1px solid #1a3c8f;
    background: #fff;
    color: #1a3c8f;
    font-size: 11px;
    font-weight: bold;
    padding: 5px 12px;
    border-radius: 4px;
    cursor: pointer;
}
.sga-wrapper .sga-changes-log-pager button:hover:not(:disabled) {
    background: #1a3c8f;
    color: #fff;
}
.sga-wrapper .sga-changes-log-pager button:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}
.sga-wrapper.sga-form-locked .sga-form-container input:not([type="hidden"]),
.sga-wrapper.sga-form-locked .sga-form-container select,
.sga-wrapper.sga-form-locked .sga-form-container textarea,
.sga-wrapper.sga-form-locked .sga-form-container button:not(.sga-allow-when-locked),
.sga-wrapper.sga-form-locked .sga-emp-selector input,
.sga-wrapper.sga-form-locked .sga-emp-selector select,
.sga-wrapper.sga-form-locked .sga-emp-selector textarea,
.sga-wrapper.sga-form-locked .sga-emp-selector button {
    pointer-events: none !important;
    cursor: not-allowed !important;
    background: #f5f5f5 !important;
}
.sga-wrapper.sga-form-locked .sga-kb-info-btn,
.sga-wrapper.sga-form-locked .sga-photo-controls {
    display: none !important;
}
.sga-wrapper .sga-btn-draft {
    background: #6c757d;
    color: #fff;
    border: none;
    padding: 10px 24px;
    font-size: 13px;
    font-weight: bold;
    border-radius: 4px;
    cursor: pointer;
    margin-right: 10px;
}
.sga-wrapper .sga-btn-draft:hover {
    background: #5a6268;
}
.sga-wrapper .sga-role-warning strong {
    color: #664d03;
}
/* ---- VENDOR & CTTC LOGO BOXES ---- */
.sga-wrapper .sga-vendor-logo-box {
    width: 180px;
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: flex-start;
    justify-self: start;
    grid-column: 1;
}
.sga-wrapper .sga-vendor-logo-img {
    max-width: 180px;
    max-height: 80px;
    object-fit: contain;
}
.sga-wrapper .sga-cttc-logo-box {
    width: 180px;
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    justify-self: end;
    grid-column: 3;
}
.sga-wrapper .sga-cttc-logo-img {
    max-width: 90px;
    max-height: 80px;
    object-fit: contain;
}

/* ============================================================
   RESPONSIVE (SCREEN ONLY) — keep employee details readable
   ============================================================ */
/* Keep truncated readonly values legible with an ellipsis */
.sga-wrapper .sga-emp-input {
    text-overflow: ellipsis;
}

@media screen and (max-width: 1024px) {
    .sga-wrapper .sga-emp-grid-with-photo {
        grid-template-columns: 1fr 1fr;
    }
    .sga-wrapper .sga-photo-cell {
        grid-row: auto;
        grid-column: 1 / -1;
        min-height: 96px;
        border-right: none;
        border-top: 1px solid #1a3c8f;
    }
    .sga-wrapper .sga-emp-col {
        border-right: 1px solid #1a3c8f;
    }
    .sga-wrapper .sga-emp-col:nth-child(2n),
    .sga-wrapper .sga-emp-col:last-of-type {
        border-right: none;
    }
}

@media screen and (max-width: 640px) {
    .sga-wrapper .sga-emp-grid-with-photo {
        grid-template-columns: 1fr;
    }
    .sga-wrapper .sga-emp-col,
    .sga-wrapper .sga-emp-col:nth-child(2n) {
        border-right: none;
    }
    .sga-wrapper .sga-emp-cell {
        flex-direction: column;
        align-items: stretch !important;
        gap: 3px;
        padding: 6px 8px;
    }
    .sga-wrapper .sga-emp-cell label {
        width: auto;
        font-size: 11px;
    }
    .sga-wrapper .sga-emp-cell > .sga-no-print,
    .sga-wrapper .sga-emp-cell .sga-tom-select-wrap {
        width: 100%;
    }
    .sga-wrapper .sga-emp-input,
    .sga-wrapper .sga-emp-cell select.sga-bp-select {
        max-width: 100%;
        width: 100%;
    }
}

/* ============================================================
   PRINT STYLES — single A4 page, adaptive sizing (see JS)
   ============================================================ */
@media print {
    @page {
        size: A4 portrait;
        margin: 6mm 7mm;
    }

    html, body {
        width: 100% !important;
        height: auto !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
    }

    body * {
        visibility: hidden;
    }
    .sga-wrapper,
    .sga-wrapper * {
        visibility: visible;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color-adjust: exact !important;
    }
    .sga-wrapper {
        position: absolute;
        left: 0;
        top: 0;
        margin: 0;
        padding: 0;
        width: 100%;
        font-size: 9.5px !important;
        line-height: 1.2 !important;
    }
    .sga-wrapper.sga-print-scaled {
        transform-origin: top center !important;
    }
    .sga-submit-bar,
    .sga-flash-msg,
    .sga-emp-selector,
    .sga-role-warning,
    .sga-camera-modal,
    .sga-photo-controls,
    nav, aside, header,
    .fi-sidebar,
    .fi-topbar {
        display: none !important;
    }
    .fi-main-ctn,
    .fi-page,
    .fi-page-content,
    .fi-page-main {
        padding: 0 !important;
        margin: 0 !important;
        max-width: none !important;
    }
    .sga-doc {
        border: 2px solid #1a3c8f !important;
        box-shadow: none !important;
        margin: 0 auto !important;
        padding: 5px 7px !important;
        width: 100% !important;
        max-width: 100% !important;
        background: #fff !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        box-sizing: border-box !important;
    }
    .sga-doc.sga-print-fill-page {
        min-height: 255mm;
        display: flex;
        flex-direction: column;
    }
    .sga-print-fill-page .sga-print-body {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 5px;
    }
    .sga-print-fill-page .sga-footer {
        margin-top: auto !important;
        padding-top: 6px !important;
    }
    .sga-print-fill-page .sga-table tbody td {
        padding: 4px 3px !important;
    }
    .sga-print-fill-page .sga-emp-cell {
        min-height: 20px !important;
        padding: 3px 5px !important;
    }
    .sga-print-fill-page .sga-training-textarea,
    .sga-print-fill-page .sga-obs-textarea,
    .sga-print-fill-page .sga-bottom-row textarea {
        min-height: 32px !important;
    }
    .sga-no-print {
        display: none !important;
    }
    .sga-only-print {
        display: inline !important;
    }

    /* Preserve table & section colours in print */
    .sga-wrapper .sga-section-title {
        background: #1a3c8f !important;
        color: #fff !important;
    }
    .sga-wrapper .sga-header {
        border-bottom: 2px solid #1a3c8f !important;
    }
    .sga-wrapper .sga-header-center h1,
    .sga-wrapper .sga-header-center h2,
    .sga-wrapper .sga-header-center h3 {
        color: #1a3c8f !important;
    }
    .sga-wrapper .sga-emp-header {
        background: #fff3cd !important;
        border: 1px solid #1a3c8f !important;
    }
    .sga-wrapper .sga-emp-title {
        color: #1a3c8f !important;
    }
    .sga-wrapper .sga-emp-grid,
    .sga-wrapper .sga-emp-grid-with-photo,
    .sga-wrapper .sga-emp-col,
    .sga-wrapper .sga-emp-cell,
    .sga-wrapper .sga-photo-cell {
        border-color: #1a3c8f !important;
    }
    .sga-wrapper .sga-table th,
    .sga-wrapper .sga-slno-cell,
    .sga-wrapper .sga-sum-table th,
    .sga-wrapper .sga-obs-table th {
        background: #fff3cd !important;
        border: 1px solid #1a3c8f !important;
    }
    .sga-wrapper .sga-table td,
    .sga-wrapper .sga-sum-table td,
    .sga-wrapper .sga-obs-table td {
        border: 1px solid #1a3c8f !important;
    }
    .sga-wrapper .sga-cat-cell {
        color: #1a3c8f !important;
        font-weight: bold !important;
    }
    .sga-wrapper .sga-sum-table .sga-total-row td {
        background: #f5f5f5 !important;
    }
    .sga-wrapper .sga-sum-table .sga-total-row.sga-sum-op td {
        background: #dbeafe !important;
        color: #1a3c8f !important;
    }
    .sga-wrapper .sga-sum-table .sga-total-row.sga-sum-domain td {
        background: #dcfce7 !important;
        color: #166534 !important;
    }
    .sga-wrapper .sga-summary,
    .sga-wrapper .sga-bottom-row,
    .sga-wrapper .sga-perf-scale {
        border-color: #1a3c8f !important;
    }
    .sga-wrapper .sga-bottom-row .sga-label-cell,
    .sga-wrapper .sga-label-cell,
    .sga-wrapper .sga-training-label {
        background: #fff3cd !important;
        border-color: #1a3c8f !important;
    }
    .sga-wrapper .sga-training-section,
    .sga-wrapper .sga-training-bar,
    .sga-wrapper .sga-training-row {
        border-color: #1a3c8f !important;
    }
    .sga-wrapper .sga-training-textarea,
    .sga-wrapper .sga-obs-textarea,
    .sga-wrapper .sga-bottom-row textarea {
        display: block !important;
        visibility: visible !important;
        border: 1px solid #1a3c8f !important;
        background: #fff !important;
        color: #111 !important;
        resize: none !important;
        overflow: hidden !important;
        height: auto !important;
        white-space: pre-wrap !important;
        word-break: break-word !important;
        field-sizing: content;
    }
    .sga-wrapper .sga-marks-input,
    .sga-wrapper .sga-domain-config-input {
        border: none !important;
        background: transparent !important;
        font-size: 9px !important;
        width: 36px !important;
        padding: 0 !important;
    }

    /* Readable print typography (screen-like, not tiny) */
    .sga-wrapper .sga-header-center h1 {
        font-size: 17px !important;
        line-height: 1.15 !important;
    }
    .sga-wrapper .sga-header-center h2 {
        font-size: 11px !important;
        line-height: 1.15 !important;
    }
    .sga-wrapper .sga-header-center h3 {
        font-size: 13px !important;
        line-height: 1.2 !important;
    }
    .sga-wrapper .sga-vendor-logo-img {
        max-width: 160px !important;
        max-height: 70px !important;
    }
    .sga-wrapper .sga-cttc-logo-img {
        max-width: 80px !important;
        max-height: 70px !important;
    }
    .sga-wrapper .sga-section-title {
        font-size: 10px !important;
        padding: 3px 6px !important;
    }
    .sga-wrapper .sga-emp-cell label {
        font-size: 8.5px !important;
    }
    .sga-wrapper .sga-emp-cell span,
    .sga-wrapper .sga-only-print {
        font-size: 9px !important;
    }
    .sga-wrapper .sga-photo-cell img {
        max-width: 62px !important;
        max-height: 72px !important;
    }
    .sga-wrapper .sga-table {
        font-size: 8.5px !important;
        table-layout: fixed !important;
    }
    .sga-wrapper .sga-table th,
    .sga-wrapper .sga-table td {
        padding: 2px 3px !important;
        line-height: 1.15 !important;
        vertical-align: top !important;
    }
    .sga-wrapper .sga-table .sga-criteria-desc {
        word-break: break-word !important;
    }
    .sga-wrapper .sga-table tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .sga-wrapper .sga-sum-table,
    .sga-wrapper .sga-obs-table {
        font-size: 8.5px !important;
    }
    .sga-wrapper .sga-sum-table th,
    .sga-wrapper .sga-sum-table td,
    .sga-wrapper .sga-obs-table th,
    .sga-wrapper .sga-obs-table td {
        padding: 2px 4px !important;
    }
    .sga-wrapper .sga-training-textarea,
    .sga-wrapper .sga-obs-textarea,
    .sga-wrapper .sga-bottom-row textarea {
        font-size: 8.5px !important;
        line-height: 1.2 !important;
        min-height: 24px !important;
    }
    .sga-wrapper .sga-perf-scale {
        font-size: 7.5px !important;
        padding: 3px 6px !important;
    }
    .sga-wrapper     .sga-footer {
        font-size: 7.5px !important;
        margin-top: 6px !important;
        line-height: 1.25 !important;
    }

    .sga-no-pdf-access,
    .sga-no-pdf-access * {
        display: none !important;
        visibility: hidden !important;
    }
}
</style>

@if(session('error'))
    <div class="sga-flash-msg sga-flash-error">{{ session('error') }}</div>
@endif
@if(session('message'))
    <div class="sga-flash-msg">{{ session('message') }}</div>
@endif

<div class="sga-form-container">
<div class="sga-doc">

    {{-- ===== TOP HEADER (DYNAMIC) ===== --}}
    <div class="sga-header">
        {{-- Left: Vendor logo --}}
        <div class="sga-vendor-logo-box">
            @if($vendor && $vendor->logo_url)
                <img src="{{ $vendor->logo_url }}" alt="{{ $vendor->name }}" class="sga-vendor-logo-img">
            @else
                <div class="sga-logo-placeholder" style="width:120px; height:55px;">
                    {{ $vendor ? $vendor->name : 'Vendor Logo' }}
                </div>
            @endif
        </div>
        <div class="sga-header-center">
            <h1>Skill Gap Analysis Report</h1>
            <h2>Upskilling Programme</h2>
            <h2>AT</h2>
            <h3>{{ $vendor ? $vendor->name : 'Select a Vendor below' }}</h3>
        </div>
        {{-- Right: CTTC logo --}}
        <div class="sga-cttc-logo-box">
            <img src="{{ asset('images/cttc_logo.png') }}" alt="CTTC Logo" class="sga-cttc-logo-img">
        </div>
    </div>

    <div class="sga-print-body {{ !empty($isFormLocked) ? 'sga-form-locked' : '' }}">

    @if(!empty($isViewOnly))
        <div class="sga-viewonly-banner sga-no-print">
            <strong>View only.</strong>
            This assessment was completed by
            <strong>{{ $assessorName ?? 'another assessor' }}</strong>.
            You can review it but cannot edit or submit.
        </div>
    @elseif(!empty($isFormLocked))
        <div class="sga-submitted-banner sga-no-print">
            This assessment has been submitted and cannot be edited.
        </div>
    @elseif(!empty($isAdminEditingOthers))
        <div class="sga-role-warning sga-no-print">
            <strong>Super admin:</strong> You are editing an assessment assessed by
            <strong>{{ $assessorName ?? 'another user' }}</strong>.
            Changes are recorded in the activity log. The original assessor will not be changed.
        </div>
    @elseif($assessmentStatus === 'submitted' && !empty($canEditAsSuperAdmin))
        <div class="sga-role-warning sga-no-print">
            <strong>Super admin:</strong> This assessment is submitted. You can edit and save changes; assessors cannot modify it.
        </div>
    @elseif($assessmentStatus === 'draft')
        <div class="sga-draft-banner sga-no-print">
            Draft — your progress is saved. Use <strong>Save Draft</strong> anytime, then <strong>Final Submit</strong> when finished.
        </div>
    @endif

    {{-- ===== STEP 1: VENDOR + DATE SELECTOR ===== --}}
    <div class="sga-emp-selector">
        @if($assignmentLocked)
            <div class="sga-emp-selector-field">
                <label>Vendor:</label>
                <span style="font-weight:bold;">{{ $vendor?->name ?? '—' }}</span>
            </div>
            <div class="sga-emp-selector-field">
                <label>Employee:</label>
                <span style="font-weight:bold;">{{ $empName ?? '—' }}</span>
            </div>
        @else
            <div class="sga-emp-selector-field">
                <label>Select Vendor:</label>
                <div class="sga-tom-select-wrap" wire:ignore>
                    <select
                        class="sga-tom-select"
                        data-sga-lookup="vendors"
                        data-selected="{{ $vendorId ?? '' }}"
                        data-selected-label="{{ $vendor?->name ?? '' }}"
                        @if(!empty($isFormLocked)) disabled @endif
                    >
                        <option value="">-- Select Vendor --</option>
                        @if($vendorId && $vendor)
                            <option value="{{ $vendorId }}" selected>{{ $vendor->name }}</option>
                        @endif
                    </select>
                </div>
            </div>

            @if($vendorId)
            <div class="sga-emp-selector-field" wire:key="sga-employee-field-{{ $vendorId }}">
                <label>Select Employee:</label>
                <div class="sga-tom-select-wrap" wire:ignore>
                    <select
                        class="sga-tom-select"
                        data-sga-lookup="employees"
                        data-vendor-id="{{ $vendorId }}"
                        data-selected="{{ $vendorEmployeeId ?? '' }}"
                        data-selected-label="{{ $employee ? trim($employee->name . ($employee->employee_ref_no ? ' (' . $employee->employee_ref_no . ')' : '')) : '' }}"
                        data-can-create="{{ !empty($canCreateVendorEmployee) ? '1' : '0' }}"
                        @if(!empty($isFormLocked)) disabled @endif
                    >
                        <option value="">-- Select Employee --</option>
                        @if($vendorEmployeeId && $employee)
                            <option value="{{ $vendorEmployeeId }}" selected>
                                {{ $employee->name }}{{ $employee->employee_ref_no ? ' (' . $employee->employee_ref_no . ')' : '' }}
                            </option>
                        @endif
                    </select>
                </div>
                @if(!empty($canCreateVendorEmployee))
                    <button
                        type="button"
                        class="sga-create-employee-btn sga-no-print"
                        wire:click="openCreateVendorEmployeeModal"
                    >
                        + Create new employee
                    </button>
                @endif
            </div>
            @endif
        @endif

        @if($employee)
        <div class="sga-emp-selector-field">
            <label>Job Role:</label>
            <div class="sga-tom-select-wrap" wire:ignore>
                <select
                    class="sga-tom-select sga-job-role-select"
                    data-sga-lookup="job-roles"
                    data-initial-role="{{ $initialJobRoleId }}"
                    data-current-value="{{ $selectedJobRoleId }}"
                    data-selected="{{ $selectedJobRoleId ?? '' }}"
                    data-selected-label="{{ $selectedJobRoleName ?? '' }}"
                    @if(!empty($isFormLocked)) disabled @endif
                >
                    <option value="">-- Select Job Role --</option>
                    @if($selectedJobRoleId && $selectedJobRoleName)
                        <option value="{{ $selectedJobRoleId }}" selected>{{ $selectedJobRoleName }}</option>
                    @endif
                </select>
            </div>
        </div>
        @error('selectedJobRoleId')
            <span style="color:#c00; font-size:11px;">{{ $message }}</span>
        @enderror
        @endif

        <div class="sga-emp-selector-field">
            <label>Assessment Date:</label>
            <input type="date" wire:model="assessmentDate" />
        </div>
    </div>

    @if($jobRoleChanged)
    <div class="sga-role-warning sga-no-print">
        <strong>⚠️ Job role changed:</strong>
        The Comprehensive Skill Gap Analysis has been reloaded for the new role.
        All previously entered marks have been cleared. Please review the criteria and re-enter marks before saving.
    </div>
    @endif

    {{-- ===== EMPLOYEE DETAILS ===== --}}
    <div class="sga-emp-header">
        <div class="sga-sl-block">Document number : &nbsp; <span style="font-size:14px">{{ $this->documentNumber }}</span></div>
        <div class="sga-emp-title">Employee Details</div>
        <div class="sga-date-block">Date : &nbsp; {{ $assessmentDate ? \Carbon\Carbon::parse($assessmentDate)->format('d-m-Y') : '—' }}</div>
    </div>

    @if($employee)
    <div class="sga-emp-grid-with-photo">
        {{-- Col 1 --}}
        <div class="sga-emp-col">
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Employee Ref. No :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empRefNo" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empRefNo ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Employee Name :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empName" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empName ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Gate Pass No :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empGatePassNo" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empGatePassNo ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Gender :</label>
                <div class="sga-no-print" style="width:100%;">
                    <select wire:model="empGender" class="sga-emp-input sga-bp-select{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}" style="max-width:100%;"@if(!$canEditEmployeeDetails) disabled @endif>
                        <option value="">Select</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <span class="sga-only-print">{{ $empGender ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Basic Qualification :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empBasicQualification" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empBasicQualification ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Grade :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empGrade" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empGrade ?? 'N/A' }}</span>
            </div>
        </div>
        {{-- Col 2 --}}
        <div class="sga-emp-col">
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Company / BP Name :</label>
                @if($employee->vendor?->partner_names && count($employee->vendor->partner_names) > 0)
                    <div class="sga-no-print sga-tom-select-wrap" wire:ignore>
                        <select
                            class="sga-tom-select sga-bp-select"
                            data-sga-lookup="company-bp-names"
                            data-vendor-id="{{ $companyBpVendorId }}"
                            data-selected="{{ $companyBpName ?: ($employee->vendor?->name ?? '') }}"
                            @if(!empty($isFormLocked) || !$canEditEmployeeDetails) disabled @endif
                        >
                            <option value="">-- Select Company / BP --</option>
                            @php $bpDefault = $companyBpName ?: ($employee->vendor?->name ?? ''); @endphp
                            @if($bpDefault)
                                <option value="{{ $bpDefault }}" selected>{{ $bpDefault }}</option>
                            @endif
                        </select>
                    </div>
                    <span class="sga-only-print">{{ $companyBpName ?: ($employee->vendor?->name ?? 'N/A') }}</span>
                @else
                    <span>{{ $employee->vendor?->name ?? 'N/A' }}</span>
                @endif
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Plant Area / Location :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empPlantAreaLocation" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empPlantAreaLocation ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Department :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empDepartment" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empDepartment ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Designation :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empDesignation" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empDesignation ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Trade :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empTrade" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empTrade ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Job Title / Role :</label>
                <div class="sga-no-print sga-tom-select-wrap" style="width:100%;" wire:ignore>
                    <select
                        class="sga-tom-select sga-emp-input sga-bp-select sga-job-role-select"
                        style="max-width:100%;"
                        data-sga-lookup="job-roles"
                        data-initial-role="{{ $initialJobRoleId }}"
                        data-current-value="{{ $selectedJobRoleId }}"
                        data-selected="{{ $selectedJobRoleId ?? '' }}"
                        data-selected-label="{{ $selectedJobRoleName ?? '' }}"
                        @if(!empty($isFormLocked)) disabled @endif
                    >
                        <option value="">-- Select Job Role --</option>
                        @if($selectedJobRoleId && $selectedJobRoleName)
                            <option value="{{ $selectedJobRoleId }}" selected>{{ $selectedJobRoleName }}</option>
                        @endif
                    </select>
                </div>
                <span class="sga-only-print">{{ $selectedJobRoleName ?? 'N/A' }}</span>
            </div>
        </div>
        {{-- Col 3 --}}
        <div class="sga-emp-col">
            <div class="sga-emp-cell" style="align-items: center;">
                <label>ID Type :</label>
                <div class="sga-no-print" style="width:100%;">
                    <select wire:model.live="empIdTypeChoice" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) disabled @endif>
                        <option value="">-- Select ID Type --</option>
                        @foreach(\App\Livewire\SkillGapAssessmentForm::ID_TYPE_OPTIONS as $idTypeOption)
                            <option value="{{ $idTypeOption }}">{{ $idTypeOption }}</option>
                        @endforeach
                        <option value="Others">Others</option>
                    </select>
                    @if($empIdTypeChoice === 'Others')
                        <input type="text" wire:model.live="empIdTypeOther" placeholder="Enter ID type" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}" style="margin-top:4px;"@if(!$canEditEmployeeDetails) readonly @endif>
                    @endif
                </div>
                <span class="sga-only-print">{{ $empIdType ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>ID Proof No :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empIdProofNo" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empIdProofNo ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell" style="align-items: center;">
                <label>Phone Number :</label>
                <div class="sga-no-print" style="width:100%;"><input type="text" wire:model="empPhoneNumber" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}"@if(!$canEditEmployeeDetails) readonly @endif></div>
                <span class="sga-only-print">{{ $empPhoneNumber ?? 'N/A' }}</span>
            </div>
            <div class="sga-emp-cell sga-flex-1" style="align-items: flex-start;">
                <label>Address :</label>
                <div class="sga-no-print" style="width:100%;">
                    <textarea wire:model="empAddress" class="sga-emp-input{{ $canEditEmployeeDetails ? '' : ' sga-emp-readonly' }}" style="min-height:40px; resize:vertical;"@if(!$canEditEmployeeDetails) readonly @endif></textarea>
                </div>
                <span class="sga-only-print">{{ $empAddress ?? 'N/A' }}</span>
            </div>
        </div>
        {{-- Photo --}}
        <div class="sga-photo-cell" style="position: relative;">
            @if($newPhoto)
                <img src="{{ $newPhoto->temporaryUrl() }}" alt="Preview" class="sga-emp-photo">
            @elseif($employee->photo_url)
                <img src="{{ $employee->photo_url }}?t={{ time() }}" alt="Employee Photo" class="sga-emp-photo">
            @else
                <div class="sga-photo-placeholder">No<br>Photo</div>
            @endif

            @if($canEditEmployeePhoto)
            <div class="sga-photo-controls" style="position: absolute; bottom: 4px; left: 0; width: 100%; display: flex; justify-content: center; gap: 4px;">
                <label style="cursor: pointer; background: rgba(26,60,143,0.85); color: #fff; padding: 4px 6px; font-size: 9px; border-radius: 3px; white-space: nowrap; text-align: center;">
                    <span x-show="!isUploadingFile">📁 Upload</span>
                    <span x-show="isUploadingFile">...</span>
                    <input type="file" accept="image/*" style="display: none;" @change="handleFileUpload($event)">
                </label>

                <button type="button" @click="openCamera()" style="cursor: pointer; background: rgba(26,60,143,0.85); color: #fff; padding: 4px 6px; font-size: 9px; border: none; border-radius: 3px; white-space: nowrap; text-align: center;">
                    📷 Capture
                </button>
            </div>
            @endif
        </div>
    </div>
    
    <!-- Custom Camera Modal -->
    <div x-show="showCamera" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 9999; flex-direction: column; align-items: center; justify-content: center;">
        <div style="background: #fff; padding: 10px; border-radius: 8px; text-align: center; max-width: 90%;">
            <h3 style="margin-top: 0; color: #1a3c8f;">Take Photo</h3>
            <video x-ref="video" autoplay playsinline style="width: 100%; max-width: 400px; background: #000; border-radius: 4px;"></video>
            <canvas x-ref="canvas" style="display: none;"></canvas>
            
            <div style="margin-top: 10px; display: flex; gap: 10px; justify-content: center;">
                <button type="button" @click="takePhoto()" style="background: #1a3c8f; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold;">
                    📸 Snap
                </button>
                <button type="button" @click="closeCamera()" style="background: #ccc; color: #333; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold;">
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Cropper Modal -->
    <div x-show="showCropper" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 10000; flex-direction: column; align-items: center; justify-content: center; padding: 20px;">
        <div style="background: #fff; padding: 10px; border-radius: 8px; text-align: center; max-width: 100%; width: 500px; display: flex; flex-direction: column;">
            <h3 style="margin-top: 0; color: #1a3c8f;">Adjust Photo</h3>
            <div style="width: 100%; max-height: 60vh; overflow: hidden; background: #eee;">
                <img x-ref="cropperImage" src="" style="max-width: 100%; display: block;">
            </div>
            
            <div style="margin-top: 15px; display: flex; gap: 10px; justify-content: center;">
                <button type="button" @click="confirmCrop()" style="background: #28a745; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold;" x-bind:disabled="isUploading">
                    <span x-show="!isUploading">✅ Save Photo</span>
                    <span x-show="isUploading">Saving...</span>
                </button>
                <button type="button" @click="closeCropper()" style="background: #ccc; color: #333; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold;" x-bind:disabled="isUploading">
                    Cancel
                </button>
            </div>
        </div>
    </div>
    @else
    <div class="sga-emp-grid">
        <div class="sga-emp-col" style="height:120px; grid-column:span 3; color:#aaa; justify-content:center; text-align:center;">
            Please select an employee to view details.
        </div>
    </div>
    @endif

    {{-- ===== COMPREHENSIVE SKILL GAP TABLE ===== --}}
    <div class="sga-section-title">Comprehensive Skill Gap Analysis</div>

    @if(!empty($groupedCriteria))
    <table class="sga-table">
        <thead>
            <tr>
                <th rowspan="2" style="width:28px;vertical-align:middle">SL.NO</th>
                <th rowspan="2" style="width:110px;vertical-align:middle">Skill Category</th>
                <th rowspan="2" style="width:130px;vertical-align:middle">Specific Skill</th>
                <th rowspan="2" style="vertical-align:middle">Assessment Criteria</th>
                <th colspan="4" class="sga-op-comp-head">Operational Competency</th>
                <th colspan="4" class="sga-domain-comp-head">Domain Knowledge Proficiency</th>
            </tr>
            <tr>
                <th style="width:36px">Marks</th>
                <th style="width:36px">Pass<br>Marks</th>
                <th style="width:48px">Marks<br>secure</th>
                <th style="width:42px">Skill Gap</th>
                <th style="width:36px">Marks</th>
                <th style="width:36px">Pass<br>Marks</th>
                <th style="width:48px">Marks<br>secure</th>
                <th style="width:42px">Skill Gap</th>
            </tr>
        </thead>
        <tbody>
            @php $slIdx = 1; @endphp
            @foreach($groupedCriteria as $categoryName => $rows)
                @php
                    $catIndex = $loop->index;
                    $categoryRowSpan = count($rows);
                    $domainFullForCat = $this->getDomainFullMarksForCategory($categoryName);
                    $domainPassForCat = $this->getDomainPassMarksForCategory($categoryName);
                @endphp
                @foreach($rows as $rIdx => $row)
                <tr wire:key="sga-criteria-row-{{ $row['row_index'] }}">
                    @if($rIdx === 0)
                        <td class="sga-slno-cell sga-merged-cell" rowspan="{{ $categoryRowSpan }}">{{ $slIdx }}</td>
                        <td class="sga-cat-cell sga-merged-cell" rowspan="{{ $categoryRowSpan }}">{{ $categoryName }}</td>
                    @endif
                    <td class="sga-criteria-skill">{{ $row['specific_skill'] }}</td>
                    <td class="sga-criteria-desc">{{ $row['description'] }}</td>
                    <td class="sga-num-cell">{{ $row['max_marks'] }}</td>
                    <td class="sga-num-cell">{{ $row['pass_marks'] }}</td>
                    <td class="sga-num-cell">
                        <input
                            type="number"
                            class="sga-marks-input"
                            min="0"
                            max="{{ $row['max_marks'] }}"
                            step="1"
                            wire:key="sga-marks-input-{{ $row['row_index'] }}"
                            wire:model.live.debounce.300ms="marksSecured.{{ $row['row_index'] }}"
                            oninput="const max = Number({{ $row['max_marks'] }}); const pass = Number({{ $row['pass_marks'] }}); const gapEl = document.getElementById('sga-op-gap-{{ $row['row_index'] }}'); if (this.value !== '' && !isNaN(this.value)) { let num = Number(this.value); if (num > max) { num = max; this.value = max; } else if (num < 0) { num = 0; this.value = 0; } if (gapEl) gapEl.textContent = String(Math.max(0, Math.trunc(pass) - Math.trunc(num))); } else if (gapEl) { gapEl.textContent = '0'; }"
                            placeholder="0"
                            title="Enter 0 to {{ $row['max_marks'] }} marks"
                            @disabled(!empty($isFormLocked))
                        >
                    </td>
                    @php $opGapVal = $this->getSkillGap($row['row_index'], $row['pass_marks']); @endphp
                    <td class="sga-num-cell" id="sga-op-gap-{{ $row['row_index'] }}" wire:key="sga-skill-gap-{{ $row['row_index'] }}-{{ $opGapVal }}">{{ $opGapVal }}</td>

                    @if($rIdx === 0)
                        <td class="sga-num-cell sga-domain-merged sga-domain-config-cell" rowspan="{{ $categoryRowSpan }}">
                            <input
                                type="number"
                                id="sga-domain-full-input-{{ $catIndex }}"
                                class="sga-marks-input sga-domain-config-input"
                                min="0"
                                step="1"
                                wire:key="sga-domain-full-{{ $catIndex }}"
                                wire:model.live.debounce.400ms="domainFullInputs.{{ $catIndex }}"
                                oninput="if(this.value !== '' && !isNaN(this.value) && Number(this.value) < 0){ this.value = 0; }"
                                placeholder="0"
                                title="Domain Knowledge Full Marks for {{ $categoryName }}"
                                @disabled(!empty($isFormLocked))
                            >
                        </td>
                        <td class="sga-num-cell sga-domain-merged sga-domain-config-cell" rowspan="{{ $categoryRowSpan }}">
                            <input
                                type="number"
                                id="sga-domain-pass-input-{{ $catIndex }}"
                                class="sga-marks-input sga-domain-config-input"
                                min="0"
                                max="{{ $domainFullForCat }}"
                                step="1"
                                wire:key="sga-domain-pass-{{ $catIndex }}"
                                wire:model.live.debounce.400ms="domainPassInputs.{{ $catIndex }}"
                                oninput="if(this.value !== '' && !isNaN(this.value)){ const fullEl = document.getElementById('sga-domain-full-input-{{ $catIndex }}'); const max = fullEl && fullEl.value !== '' && !isNaN(fullEl.value) ? Number(fullEl.value) : Number({{ $domainFullForCat }}); let num = Number(this.value); if(num > max){ num = max; this.value = max; } else if(num < 0){ num = 0; this.value = 0; } const secEl = document.getElementById('sga-domain-sec-input-{{ $catIndex }}'); const gapEl = document.getElementById('sga-domain-gap-{{ $catIndex }}'); if(gapEl && secEl && secEl.value !== '' && !isNaN(secEl.value)){ gapEl.textContent = String(Math.max(0, Math.trunc(num) - Math.trunc(Number(secEl.value)))); } else if(gapEl){ gapEl.textContent = '0'; } }"
                                placeholder="0"
                                title="Domain Knowledge Pass Marks for {{ $categoryName }}"
                                @disabled(!empty($isFormLocked))
                            >
                        </td>
                        <td class="sga-num-cell sga-domain-merged" rowspan="{{ $categoryRowSpan }}">
                            <input
                                type="number"
                                id="sga-domain-sec-input-{{ $catIndex }}"
                                class="sga-marks-input sga-domain-marks-input"
                                min="0"
                                max="{{ $domainFullForCat }}"
                                step="any"
                                wire:key="sga-domain-marks-{{ $catIndex }}"
                                wire:model.live.debounce.400ms="domainMarks.{{ $catIndex }}"
                                oninput="const gapEl = document.getElementById('sga-domain-gap-{{ $catIndex }}'); if(this.value !== '' && !isNaN(this.value)){ const fullEl = document.getElementById('sga-domain-full-input-{{ $catIndex }}'); const passEl = document.getElementById('sga-domain-pass-input-{{ $catIndex }}'); const max = fullEl && fullEl.value !== '' && !isNaN(fullEl.value) ? Number(fullEl.value) : Number({{ $domainFullForCat }}); const pass = passEl && passEl.value !== '' && !isNaN(passEl.value) ? Number(passEl.value) : Number({{ $domainPassForCat }}); let num = Number(this.value); if(num > max){ num = max; this.value = max; } else if(num < 0){ num = 0; this.value = 0; } if(gapEl){ gapEl.textContent = String(Math.max(0, Math.trunc(pass) - Math.trunc(num))); } } else if(gapEl){ gapEl.textContent = '0'; }"
                                placeholder="0-{{ $domainFullForCat }}"
                                title="Domain Knowledge for {{ $categoryName }} (0–{{ $domainFullForCat }})"
                                @disabled(!empty($isFormLocked))
                            >
                        </td>
                        @php $domainGapVal = $this->getDomainSkillGapForCategory($categoryName); @endphp
                        <td class="sga-num-cell sga-domain-merged" id="sga-domain-gap-{{ $catIndex }}" rowspan="{{ $categoryRowSpan }}" wire:key="sga-domain-gap-{{ $catIndex }}-{{ $domainGapVal }}">
                            {{ $domainGapVal }}
                        </td>
                    @endif
                </tr>
                @endforeach
                @php $slIdx++; @endphp
            @endforeach
        </tbody>
    </table>

    {{-- ===== SUMMARY TABLE ===== --}}
    <div class="sga-section-title">Final Competency, Performance Rating &amp; Training Recommended (Pre-Assessment)</div>

    <div class="sga-summary">
        {{-- Left: Competency table --}}
        <div>
            <table class="sga-sum-table">
                <thead>
                    <tr>
                        <th></th>
                        <th style="width:70px">Full Marks</th>
                        <th style="width:60px">Obtained</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $totalFull = 0;
                        $totalObt = 0;
                        $domainFull = $this->getDomainTotalFullMarks();
                        $domainObt = $this->getDomainTotalObtained();
                        $domainObtDisplay = $this->hasAnyDomainMarksEntered()
                            || ($competencyMarks !== null && $competencyMarks !== '' && is_numeric($competencyMarks))
                            ? $domainObt
                            : null;
                    @endphp
                    @foreach($groupedCriteria as $categoryName => $rows)
                        @php
                            $totalFull += $this->getCategoryFullMarks($categoryName);
                            $totalObt += $this->getCategoryObtained($categoryName);
                        @endphp
                    @endforeach
                    @php
                        $overallFull = $totalFull + $domainFull;
                        $overallObt = $totalObt + (float) ($domainObtDisplay ?? 0);
                        $overallPct = $overallFull > 0 ? ($overallObt / $overallFull) * 100 : 0;
                        $overallLevel = $this->getPerformanceLevel();
                        $hasOverallScore = ! ($domainObtDisplay === null && $totalObt === 0);
                    @endphp
                    <tr class="sga-total-row sga-sum-op">
                        <td class="sga-num-cell">Operational Competency</td>
                        <td class="sga-num-cell">{{ $totalFull }}</td>
                        <td class="sga-num-cell">{{ $totalObt }}</td>
                    </tr>
                    <tr class="sga-total-row sga-sum-domain">
                        <td class="sga-num-cell">Domain Knowledge Proficiency</td>
                        <td class="sga-num-cell">{{ $domainFull }}</td>
                        <td class="sga-num-cell">
                            {{ $domainObtDisplay === null ? '—' : rtrim(rtrim(number_format($domainObtDisplay, 2, '.', ''), '0'), '.') }}
                        </td>
                    </tr>
                    <tr class="sga-total-row">
                        <td class="sga-num-cell">Overall Performance Level</td>
                        <td class="sga-num-cell" colspan="2" style="font-weight:bold; color:#1a3c8f; text-align:center;" wire:key="sga-overall-level-{{ md5((string) $overallPct.'-'.$overallLevel) }}">
                            <div>{{ $hasOverallScore ? rtrim(rtrim(number_format($overallPct, 2, '.', ''), '0'), '.').'%' : '—' }}</div>
                            <div style="margin-top:2px;">{{ $overallLevel }}</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Right: Assessor observations --}}
        <div>
            <table class="sga-obs-table">
                <thead>
                    <tr><th colspan="2">Assessor's Observation</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="width:160px">
                            <div class="sga-label-with-info">
                                <label>1. Strength observed :</label>
                                <button type="button" class="sga-kb-info-btn sga-no-print" wire:click="openKnowledgeBankModal" title="Skill Knowledge Bank">i</button>
                            </div>
                        </td>
                        <td>
                            <textarea wire:model="strengthObserved" class="sga-obs-textarea" rows="3" placeholder="Enter strength..."></textarea>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="sga-label-with-info">
                                <label>2. Area of improvement :</label>
                                <button type="button" class="sga-kb-info-btn sga-no-print" wire:click="openKnowledgeBankModal" title="Skill Knowledge Bank">i</button>
                            </div>
                        </td>
                        <td>
                            <textarea wire:model.blur="areaOfImprovement" class="sga-obs-textarea" rows="3" placeholder="Enter area..."></textarea>
                        </td>
                    </tr>
                    <tr>
                        <td><label>3. Recommended for training :</label></td>
                        <td>
                            <div class="sga-overall-competency-wrap">
                                <div class="sga-competency-suggestions sga-no-print">
                                    @foreach(\App\Livewire\SkillGapAssessmentForm::trainingRecommendedSuggestions() as $value => $label)
                                        <button
                                            type="button"
                                            class="sga-competency-chip{{ $trainingRecommended === $value ? ' is-selected' : '' }}"
                                            wire:click="applyTrainingRecommendedSuggestion(@js($value))"
                                        >{{ $label }}</button>
                                    @endforeach
                                </div>
                                <span class="sga-obs-select-print sga-only-print">{{ \App\Livewire\SkillGapAssessmentForm::trainingRecommendedLabel($trainingRecommended) }}</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Training needs --}}
    @php
        $trainingNeedsEnabled = empty($isFormLocked) && ($trainingRecommended === 'yes' || !empty($canEditTrainingNeeds));
        $showSecondTrainingNeed = $this->hasSecondTrainingNeed();
    @endphp
    <div class="sga-training-section{{ $trainingNeedsEnabled ? '' : ' is-disabled' }}{{ $showSecondTrainingNeed ? '' : ' sga-training-single' }}">
        <div class="sga-training-bar">
            <div class="sga-training-label">Training Recommended</div>
            <div class="sga-training-fields">
                <div class="sga-training-row">
                    <label class="sga-label-with-info">
                        <span>{{ $showSecondTrainingNeed ? '1. Training Needs :' : 'Training Needs :' }}</span>
                        @if ($trainingNeedsEnabled)
                            <button type="button" class="sga-kb-info-btn sga-no-print" wire:click="openKnowledgeBankModal" title="Skill Knowledge Bank">i</button>
                        @endif
                    </label>
                    <div class="sga-training-input-wrap">
                        <textarea
                            wire:model="trainingNeeds"
                            class="sga-training-textarea"
                            rows="3"
                            placeholder="{{ $trainingNeedsEnabled ? 'Enter training need...' : 'Select Yes under Recommended for training to enable' }}"
                            @disabled(! $trainingNeedsEnabled)
                        ></textarea>
                    </div>
                </div>
                @if ($showSecondTrainingNeed)
                    <div class="sga-training-row">
                        <label class="sga-label-with-info">
                            <span>2. Training Needs :</span>
                            @if ($trainingNeedsEnabled)
                                <button type="button" class="sga-kb-info-btn sga-no-print" wire:click="openKnowledgeBankModal" title="Skill Knowledge Bank">i</button>
                            @endif
                        </label>
                        <div class="sga-training-input-wrap">
                            <textarea
                                wire:model="secondTrainingNeed"
                                class="sga-training-textarea"
                                rows="3"
                                placeholder="{{ $trainingNeedsEnabled ? 'Enter training need...' : 'Select Yes under Recommended for training to enable' }}"
                                @disabled(! $trainingNeedsEnabled)
                            ></textarea>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Participant Remarks --}}
    <div class="sga-bottom-row">
        <div class="sga-label-cell sga-label-with-info">
            <span>Participant Assessment Remarks :</span>
            <button type="button" class="sga-kb-info-btn sga-no-print" wire:click="openKnowledgeBankModal" title="Skill Knowledge Bank">i</button>
        </div>
        <div class="sga-value-cell">
            <textarea wire:model="participantRemarks" rows="3" placeholder="Enter participant remarks here..."></textarea>
        </div>
    </div>

    {{-- Assessor's internal remarks (never printed; visible to admin & assessor) --}}
    <div class="sga-assessor-remarks sga-no-print">
        <div class="sga-assessor-remarks-head">
            <span class="sga-assessor-remarks-title">Assessor's Remarks (internal)</span>
            <span class="sga-assessor-remarks-note">Visible to admin &amp; assessor only — not included in print / PDF.</span>
        </div>
        <textarea wire:model="assessorRemarks" rows="3" class="sga-assessor-remarks-input" placeholder="Internal notes between assessor and admin..."></textarea>
    </div>

    {{-- Performance scale --}}
    <div class="sga-perf-scale">
        <span># Marks (Out of 200) — Highly Competent (172–200), Competent (142–171), Satisfactorily Competent (112–141), Developing Competency (82–111), Needs Significant Improvement (0–81)</span>
        <span style="font-weight:bold; font-size:10px;">Assessor's ID: {{ $assessorPunchCode ?: '—' }}</span>
    </div>

    @else
    <div style="padding: 30px; text-align: center; color: #aaa; border: 1px solid #ddd; font-size: 12px;">
        @if($employee && !$selectedJobRoleId)
            Please select a job role to load the Comprehensive Skill Gap Analysis.
        @elseif($employee)
            No assessment criteria found for this job role.
        @else
            Please select an employee to load the skill gap assessment template.
        @endif
    </div>
    @endif

    </div>{{-- sga-print-body --}}

    {{-- Footer --}}
    <div class="sga-footer">
        <div>
            <div style="font-weight:bold;">Central Tool Room and Training Centre (CTTC), Bhubaneswar</div>
            <div>MSME Technology Centre, Bhubaneswar</div>
            <div>(A Govt. of India Society Ministry of Micro, Small and Medium Enterprises)</div>
            <div>B-36 Chandaka Industrial Area, Bhubaneswar-751024, Odisha</div>
            <div>Phone: 91-674-2654700 to 2654712, Fax: 91-674-2654768</div>
            <div>Website: www.cttc.gov.in, E-mail: cttc@cttc.gov.in</div>
        </div>
        <div style="text-align:right; display:flex; align-items:flex-end;">
            This is a system-generated report and does not require a signature
        </div>
    </div>

    {{-- Action buttons (above activity log) --}}
    @if(!empty($groupedCriteria))
    <div class="sga-submit-bar">
        @if(empty($isFormLocked))
            @if($canSaveDraft)
            <button type="button" wire:click="openReview('draft')" class="sga-btn-draft" wire:loading.attr="disabled" wire:target="openReview">
                <span wire:loading.remove wire:target="openReview">Save Draft</span>
                <span wire:loading wire:target="openReview">Loading...</span>
            </button>
            @endif
            @if($canFinalSubmit)
            <button type="button" wire:click="openReview('submit')" class="sga-btn-save" wire:loading.attr="disabled" wire:target="openReview">
                <span wire:loading.remove wire:target="openReview">Final Submit</span>
                <span wire:loading wire:target="openReview">Loading...</span>
            </button>
            @endif
        @endif

        @if($recordId && $canViewPdf)
        <a href="{{ route('skill-gap-assessments.pdf', ['skillGapAssessment' => $recordId]) }}" target="_blank" class="sga-btn-save sga-allow-when-locked" style="background:#28a745; margin-left:10px; text-decoration:none; display:inline-block;">
            PRINT / PDF
        </a>
        @endif
        <a href="/admin/skill-gap-assessments" class="sga-back-link sga-allow-when-locked">← Back to list</a>
    </div>
    @endif

    @if($recordId && !empty($changesLog))
    @php
        $changesLogNewestFirst = array_values(array_reverse($changesLog));
        $changesLogTotal = count($changesLogNewestFirst);
        $changesLogPerPage = \App\Livewire\SkillGapAssessmentForm::CHANGES_LOG_PER_PAGE;
        $changesLogTotalPages = max(1, (int) ceil($changesLogTotal / $changesLogPerPage));
        $changesLogPageSafe = min(max(1, (int) $changesLogPage), $changesLogTotalPages);
        $changesLogSlice = array_slice(
            $changesLogNewestFirst,
            ($changesLogPageSafe - 1) * $changesLogPerPage,
            $changesLogPerPage
        );
        $changesLogFrom = $changesLogTotal === 0
            ? 0
            : (($changesLogPageSafe - 1) * $changesLogPerPage) + 1;
        $changesLogTo = min($changesLogTotal, $changesLogPageSafe * $changesLogPerPage);
    @endphp
    <div class="sga-changes-log sga-no-print">
        <h4>Activity Log</h4>
        <table class="sga-changes-log-table">
            <thead>
                <tr>
                    <th>Date &amp; time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                @foreach($changesLogSlice as $entry)
                <tr>
                    <td>{{ isset($entry['at']) ? \Carbon\Carbon::parse($entry['at'])->format('d-m-Y H:i') : '—' }}</td>
                    <td>{{ $entry['user_name'] ?? '—' }}</td>
                    <td>
                        <span @class(['sga-log-admin' => !empty($entry['admin_override'])])>
                            {{ \App\Support\SkillGapAssessmentChangeLogger::actionLabel($entry['action'] ?? '') }}
                        </span>
                    </td>
                    <td>
                        {{ $entry['note'] ?? '' }}
                        @if(!empty($entry['original_assessor_name']))
                            <br><small>Assessor: {{ $entry['original_assessor_name'] }}</small>
                        @endif
                        @if(!empty($entry['changes']))
                            <ul class="sga-changes-log-changes">
                                @foreach($entry['changes'] as $field => $change)
                                <li>
                                    <strong>{{ \App\Support\SkillGapAssessmentChangeLogger::fieldLabel($field) }}:</strong>
                                    {{ \Illuminate\Support\Str::limit(\App\Support\SkillGapAssessmentChangeLogger::formatValue($change['from'] ?? null), 120) }}
                                    →
                                    {{ \Illuminate\Support\Str::limit(\App\Support\SkillGapAssessmentChangeLogger::formatValue($change['to'] ?? null), 120) }}
                                </li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @if($changesLogTotalPages > 1)
        <div class="sga-changes-log-pager">
            <div class="sga-changes-log-pager-meta">
                Showing {{ $changesLogFrom }}–{{ $changesLogTo }} of {{ $changesLogTotal }}
                &nbsp;·&nbsp; Page {{ $changesLogPageSafe }} of {{ $changesLogTotalPages }}
            </div>
            <div class="sga-changes-log-pager-actions">
                <button
                    type="button"
                    wire:click="prevChangesLogPage"
                    wire:loading.attr="disabled"
                    @disabled($changesLogPageSafe <= 1)
                >Previous</button>
                <button
                    type="button"
                    wire:click="nextChangesLogPage"
                    wire:loading.attr="disabled"
                    @disabled($changesLogPageSafe >= $changesLogTotalPages)
                >Next</button>
            </div>
        </div>
        @endif
    </div>
    @endif

</div>{{-- sga-doc --}}
</div>
@if($showReviewModal)
<div class="sga-kb-modal-backdrop sga-no-print" wire:click.self="closeReviewModal">
    <div class="sga-kb-modal" role="dialog" aria-modal="true" aria-labelledby="sga-review-title">
        <div class="sga-kb-modal-header">
            <h3 id="sga-review-title">
                {{ $reviewMode === 'submit' ? 'Review before Final Submit' : 'Review before Saving Draft' }}
            </h3>
            <button type="button" class="sga-kb-modal-close" wire:click="closeReviewModal" aria-label="Close">&times;</button>
        </div>

        <div class="sga-review-body">
            @if(count($reviewBlanks) > 0)
            <div class="sga-review-warning">
                <strong>{{ count($reviewBlanks) }} field(s) are still blank.</strong>
                If possible, please fill them up. You can still
                {{ $reviewMode === 'submit' ? 'submit' : 'save the draft' }} without them.
                <ul class="sga-review-blank-list">
                    @foreach($reviewBlanks as $blank)
                    <li>{{ $blank }}</li>
                    @endforeach
                </ul>
            </div>
            @else
            <div class="sga-review-ok">All fields are filled. You are good to go.</div>
            @endif

            <div class="sga-review-summary">
                <h4>Summary</h4>
                @if(count($reviewSummary) > 0)
                <table class="sga-review-table">
                    @foreach($reviewSummary as $item)
                    <tr>
                        <td class="sga-review-key">{{ $item['label'] }}</td>
                        <td class="sga-review-val">{!! nl2br(e(\Illuminate\Support\Str::limit($item['value'], 300))) !!}</td>
                    </tr>
                    @endforeach
                </table>
                @else
                <p class="sga-review-empty">Nothing has been filled in yet.</p>
                @endif
            </div>
        </div>

        <div class="sga-review-actions">
            <button type="button" class="sga-btn-draft" wire:click="closeReviewModal">Go back &amp; edit</button>
            <button type="button" class="sga-btn-save" wire:click="confirmReview" wire:loading.attr="disabled" wire:target="confirmReview">
                <span wire:loading.remove wire:target="confirmReview">{{ $reviewMode === 'submit' ? 'Confirm & Submit' : 'Confirm & Save Draft' }}</span>
                <span wire:loading wire:target="confirmReview">{{ $reviewMode === 'submit' ? 'Submitting...' : 'Saving...' }}</span>
            </button>
        </div>
    </div>
</div>
@endif
@if($showCreateEmployeeModal)
<div class="sga-kb-modal-backdrop sga-no-print" wire:click.self="closeCreateVendorEmployeeModal">
    <div class="sga-kb-modal" role="dialog" aria-modal="true" aria-labelledby="sga-create-emp-title" style="max-width:520px;">
        <div class="sga-kb-modal-header">
            <h3 id="sga-create-emp-title">Create new employee</h3>
            <button type="button" class="sga-kb-modal-close" wire:click="closeCreateVendorEmployeeModal" aria-label="Close">&times;</button>
        </div>

        <div class="sga-create-emp-form">
            <p class="sga-create-emp-hint">
                No matching employee found for vendor
                <strong>{{ $vendor?->name ?? 'selected vendor' }}</strong>.
                Fill the required fields to create one and continue the assessment.
            </p>

            <div class="sga-create-emp-field">
                <label>Employee Name <span class="sga-required">*</span></label>
                <input type="text" wire:model="newEmployeeName" placeholder="Enter employee name" />
                @error('newEmployeeName') <div class="sga-field-error">{{ $message }}</div> @enderror
            </div>

            <div class="sga-create-emp-field">
                <label>Employee ID / Ref. No <span class="sga-required">*</span></label>
                <input type="text" wire:model="newEmployeeRefNo" placeholder="Enter unique employee ID" />
                @error('newEmployeeRefNo') <div class="sga-field-error">{{ $message }}</div> @enderror
            </div>

            <div class="sga-create-emp-field">
                <label>Job Role (optional)</label>
                <select wire:model="newEmployeeJobRoleId">
                    <option value="">-- Select Job Role --</option>
                    @foreach($createEmployeeJobRoles as $roleId => $roleName)
                        <option value="{{ $roleId }}">{{ $roleName }}</option>
                    @endforeach
                </select>
                @error('newEmployeeJobRoleId') <div class="sga-field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="sga-review-actions">
            <button type="button" class="sga-btn-draft" wire:click="closeCreateVendorEmployeeModal">Cancel</button>
            <button type="button" class="sga-btn-save" wire:click="createVendorEmployee" wire:loading.attr="disabled" wire:target="createVendorEmployee">
                <span wire:loading.remove wire:target="createVendorEmployee">Create &amp; select</span>
                <span wire:loading wire:target="createVendorEmployee">Creating...</span>
            </button>
        </div>
    </div>
</div>
@endif
@if($showKnowledgeBankModal)
<div class="sga-kb-modal-backdrop" wire:click.self="closeKnowledgeBankModal">
    <div class="sga-kb-modal" role="dialog" aria-modal="true" aria-labelledby="sga-kb-modal-title">
        <div class="sga-kb-modal-header">
            <h3 id="sga-kb-modal-title">Skill Knowledge Bank — {{ $knowledgeBankJobRoleLabel }}</h3>
            <button type="button" class="sga-kb-modal-close" wire:click="closeKnowledgeBankModal" aria-label="Close">&times;</button>
        </div>
        @if(!$knowledgeBankLoading && count($knowledgeBankEntries) > 0)
        <div class="sga-kb-modal-toolbar">
            <div class="sga-kb-modal-search-row">
                <input
                    type="search"
                    class="sga-kb-modal-search-input"
                    wire:model.live.debounce.300ms="knowledgeBankSearch"
                    placeholder="Search title or content..."
                    autocomplete="off"
                >
                @if($knowledgeBankSearch !== '' || $knowledgeBankSearchIn !== 'all' || $knowledgeBankContentFilter !== 'all')
                <button type="button" class="sga-kb-modal-clear-btn" wire:click="resetKnowledgeBankFilters">Clear</button>
                @endif
            </div>
            <div class="sga-kb-modal-filter-row">
                <label for="kb-search-in">Search in</label>
                <select id="kb-search-in" class="sga-kb-modal-select" wire:model.live="knowledgeBankSearchIn">
                    <option value="all">Title &amp; Content</option>
                    <option value="title">Title only</option>
                    <option value="content">Content only</option>
                </select>
                <label for="kb-content-filter">Filter</label>
                <select id="kb-content-filter" class="sga-kb-modal-select" wire:model.live="knowledgeBankContentFilter">
                    <option value="all">All entries</option>
                    <option value="with_content">With content</option>
                    <option value="without_content">Title only (no content)</option>
                </select>
                <span class="sga-kb-modal-count">
                    Showing {{ count($this->filteredKnowledgeBankEntries) }} of {{ count($knowledgeBankEntries) }}
                </span>
            </div>
        </div>
        @endif
        <div class="sga-kb-modal-body">
            <div wire:loading wire:target="openKnowledgeBankModal,loadKnowledgeBankEntries" class="sga-kb-modal-loader">
                Loading knowledge bank entries...
            </div>
            <div wire:loading.remove wire:target="openKnowledgeBankModal,loadKnowledgeBankEntries">
                @if($knowledgeBankLoading)
                    <div class="sga-kb-modal-loader">Loading knowledge bank entries...</div>
                @elseif(count($knowledgeBankEntries) === 0)
                    <div class="sga-kb-modal-empty">
                        No knowledge bank entries found for this job role.<br>
                        Ask an admin to add entries under <strong>Skill Knowledge Bank</strong>.
                    </div>
                @elseif(count($this->filteredKnowledgeBankEntries) === 0)
                    <div class="sga-kb-modal-empty">
                        No entries match your search or filters.<br>
                        <button type="button" class="sga-kb-modal-clear-btn" wire:click="resetKnowledgeBankFilters" style="margin-top:10px;">Clear search &amp; filters</button>
                    </div>
                @else
                    @foreach($this->filteredKnowledgeBankEntries as $entry)
                        @php
                            $kbTitle = $entry['title'] ?? '';
                            $kbContent = $entry['content'] ?? '';
                            $kbBoth = trim($kbTitle . (filled($kbContent) ? "\n\n" . $kbContent : ''));
                        @endphp
                        <div class="sga-kb-entry" wire:key="kb-entry-{{ $entry['id'] }}">
                            <div class="sga-kb-entry-row">
                                <div class="sga-kb-entry-col">
                                    <span class="sga-kb-field-label">Title</span>
                                    <div class="sga-kb-entry-title">{{ $kbTitle }}</div>
                                </div>
                                <button
                                    type="button"
                                    class="sga-kb-btn-copy"
                                    onclick="sgaCopyKnowledgeBank(@js($kbTitle), 'Title copied')"
                                    @if($kbTitle === '') disabled style="opacity:0.4;cursor:not-allowed;" @endif
                                >Copy</button>
                            </div>
                            <div class="sga-kb-entry-row">
                                <div class="sga-kb-entry-col">
                                    <span class="sga-kb-field-label">Knowledge Content</span>
                                    <div class="sga-kb-entry-content">{{ filled($kbContent) ? $kbContent : '—' }}</div>
                                </div>
                                <button
                                    type="button"
                                    class="sga-kb-btn-copy"
                                    onclick="sgaCopyKnowledgeBank(@js($kbContent), 'Content copied')"
                                    @if($kbContent === '') disabled style="opacity:0.4;cursor:not-allowed;" @endif
                                >Copy</button>
                            </div>
                            <div class="sga-kb-entry-row sga-kb-entry-row-both">
                                <button
                                    type="button"
                                    class="sga-kb-btn-copy sga-kb-btn-copy-both"
                                    onclick="sgaCopyKnowledgeBank(@js($kbBoth), 'Title and content copied')"
                                    @if($kbBoth === '') disabled style="opacity:0.4;cursor:not-allowed;" @endif
                                >Copy Both</button>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
</div>
@endif

<div id="sga-kb-toast" class="sga-kb-toast" style="display:none;"></div>

</div>{{-- sga-wrapper --}}

@php
    $sgaLookupRoutes = [
        'vendors' => route('skill-gap.lookup.vendors'),
        'employees' => route('skill-gap.lookup.employees'),
        'jobRoles' => route('skill-gap.lookup.job-roles'),
        'companyBpNames' => route('skill-gap.lookup.company-bp-names'),
    ];
@endphp
<script>
window.sgaLookupRoutes = @json($sgaLookupRoutes);

window.sgaDestroyTomSelect = function (selectEl) {
    if (selectEl?.tomselect) {
        selectEl.tomselect.destroy();
    }
};

window.sgaFetchLookup = function (url, params) {
    const endpoint = new URL(url, window.location.origin);
    Object.entries(params || {}).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') {
            endpoint.searchParams.set(key, value);
        }
    });

    return fetch(endpoint.toString(), {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
    }).then((response) => {
        if (!response.ok) {
            throw new Error('Lookup request failed');
        }

        return response.json();
    });
};

window.sgaInitTomSelect = function (selectEl) {
    if (!selectEl || selectEl.tomselect || selectEl.disabled || typeof TomSelect === 'undefined') {
        return;
    }

    const lookup = selectEl.dataset.sgaLookup;
    const selected = selectEl.dataset.selected || '';
    const selectedLabel = selectEl.dataset.selectedLabel || '';
    const isJobRole = selectEl.classList.contains('sga-job-role-select');
    const isCompanyBp = lookup === 'company-bp-names';

    const config = {
        create: false,
        maxOptions: 50,
        loadThrottle: 300,
        preload: 'focus',
        placeholder: selectEl.querySelector('option[value=""]')?.textContent || 'Type to search...',
        valueField: 'value',
        labelField: 'text',
        searchField: ['text'],
        sortField: { field: 'text', direction: 'asc' },
        onChange(value) {
            if (lookup === 'vendors') {
                @this.set('vendorId', value ? parseInt(value, 10) : null);
                return;
            }

            if (lookup === 'employees') {
                @this.set('vendorEmployeeId', value ? parseInt(value, 10) : null);
                return;
            }

            if (lookup === 'job-roles') {
                window.sgaHandleJobRoleChange(selectEl, value || '');
                return;
            }

            if (isCompanyBp) {
                @this.set('companyBpName', value || '');
            }
        },
    };

    if (lookup === 'vendors') {
        config.load = function (query, callback) {
            window.sgaFetchLookup(window.sgaLookupRoutes.vendors, {
                q: query,
                selected: selected,
            })
                .then((data) => callback(data.results || []))
                .catch(() => callback());
        };
    } else if (lookup === 'employees') {
        const vendorId = selectEl.dataset.vendorId;
        if (!vendorId) {
            return;
        }

        config.load = function (query, callback) {
            window.sgaFetchLookup(window.sgaLookupRoutes.employees, {
                vendor_id: vendorId,
                q: query,
                selected: selected,
            })
                .then((data) => callback(data.results || []))
                .catch(() => callback());
        };

        if (selectEl.dataset.canCreate === '1') {
            config.create = function (input, callback) {
                const name = (input || '').trim();
                if (!name) {
                    callback();
                    return;
                }

                @this.call('openCreateVendorEmployeeModal', name);
                callback();
            };
            config.render = Object.assign({}, config.render || {}, {
                option_create: function (data, escape) {
                    return '<div class="create">Create employee: <strong>' + escape(data.input) + '</strong></div>';
                },
            });
        }
    } else if (lookup === 'job-roles') {
        config.load = function (query, callback) {
            window.sgaFetchLookup(window.sgaLookupRoutes.jobRoles, {
                q: query,
                selected: selected,
            })
                .then((data) => callback(data.results || []))
                .catch(() => callback());
        };
    } else if (isCompanyBp) {
        const vendorId = selectEl.dataset.vendorId;
        if (!vendorId) {
            return;
        }

        config.load = function (query, callback) {
            window.sgaFetchLookup(window.sgaLookupRoutes.companyBpNames, {
                vendor_id: vendorId,
                q: query,
                selected: selected,
            })
                .then((data) => callback(data.results || []))
                .catch(() => callback());
        };
    } else {
        return;
    }

    const instance = new TomSelect(selectEl, config);

    if (selected) {
        if (!instance.options[selected] && selectedLabel) {
            instance.addOption({ value: selected, text: selectedLabel });
        }
        instance.setValue(selected, true);
    }

    if (isJobRole) {
        selectEl.dataset.currentValue = selected;
    }
};

window.sgaRefreshTomSelects = function () {
    document.querySelectorAll('.sga-wrapper .sga-tom-select').forEach((selectEl) => {
        if (!selectEl.isConnected || selectEl.tomselect) {
            return;
        }

        window.sgaInitTomSelect(selectEl);
    });
};

document.addEventListener('DOMContentLoaded', window.sgaRefreshTomSelects);
document.addEventListener('livewire:navigated', window.sgaRefreshTomSelects);

document.addEventListener('livewire:init', () => {
    Livewire.hook('morph.updated', ({ component }) => {
        if (component.name === 'skill-gap-assessment-form') {
            window.sgaRefreshTomSelects();
        }
    });

    Livewire.on('sga-employee-created', (payload) => {
        const data = Array.isArray(payload) ? payload[0] : payload;
        if (!data?.value) {
            return;
        }

        document.querySelectorAll('.sga-wrapper .sga-tom-select[data-sga-lookup="employees"]').forEach((selectEl) => {
            if (!selectEl.tomselect) {
                return;
            }

            if (data.vendorId && selectEl.dataset.vendorId && String(selectEl.dataset.vendorId) !== String(data.vendorId)) {
                return;
            }

            selectEl.tomselect.addOption({ value: String(data.value), text: data.text || String(data.value) });
            selectEl.tomselect.setValue(String(data.value), true);
        });
    });
});

window.sgaCopyKnowledgeBank = function (text, toastMessage) {
    if (!text) {
        return;
    }
    const showToast = (msg) => {
        const el = document.getElementById('sga-kb-toast');
        if (!el) {
            return;
        }
        el.textContent = msg || 'Copied to clipboard';
        el.style.display = 'block';
        clearTimeout(window.sgaKbToastTimer);
        window.sgaKbToastTimer = setTimeout(() => { el.style.display = 'none'; }, 2200);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => showToast(toastMessage || 'Copied to clipboard')).catch(() => {
            window.prompt('Copy text:', text);
        });
    } else {
        window.prompt('Copy text:', text);
    }
};

window.sgaHandleJobRoleChange = function (selectEl, forcedValue) {
    const newVal = forcedValue !== undefined ? forcedValue : selectEl.value;
    const initialRole = selectEl.dataset.initialRole;
    const previousVal = selectEl.dataset.currentValue ?? initialRole ?? '';

    if (initialRole && newVal !== initialRole) {
        const confirmed = confirm(
            '⚠️ Warning: Changing the job role will reload the Comprehensive Skill Gap Analysis and clear all entered marks.\n\nDo you want to continue?'
        );
        if (!confirmed) {
            const rollback = previousVal || '';
            if (selectEl.tomselect) {
                selectEl.tomselect.setValue(rollback, true);
            } else {
                selectEl.value = rollback;
            }
            return;
        }
    }

    selectEl.dataset.currentValue = newVal;
    document.querySelectorAll('.sga-job-role-select').forEach((el) => {
        if (el === selectEl) {
            return;
        }

        el.dataset.currentValue = newVal;

        if (el.tomselect) {
            el.tomselect.setValue(newVal, true);
        } else {
            el.value = newVal;
        }
    });

    @this.call('changeJobRole', newVal);
};

const SGA_A4_PRINTABLE_HEIGHT = 1040;

function sgaPreparePrintLayout() {
    const wrapper = document.querySelector('.sga-wrapper');
    const doc = document.querySelector('.sga-doc');
    if (!wrapper || !doc) {
        return;
    }

    wrapper.style.transform = '';
    wrapper.style.width = '';
    wrapper.classList.remove('sga-print-scaled');
    doc.classList.remove('sga-print-fill-page');

    document.querySelectorAll('.sga-training-textarea, .sga-obs-textarea, .sga-bottom-row textarea').forEach((el) => {
        el.style.height = 'auto';
        el.style.height = Math.max(el.scrollHeight, 24) + 'px';
    });

    const contentHeight = doc.scrollHeight;

    if (contentHeight > SGA_A4_PRINTABLE_HEIGHT) {
        const scale = Math.max(0.72, SGA_A4_PRINTABLE_HEIGHT / contentHeight);
        wrapper.classList.add('sga-print-scaled');
        wrapper.style.transform = 'scale(' + scale + ')';
        wrapper.style.transformOrigin = 'top center';
        wrapper.style.width = (100 / scale).toFixed(2) + '%';
    } else {
        doc.classList.add('sga-print-fill-page');
    }
}

function sgaResetPrintLayout() {
    const wrapper = document.querySelector('.sga-wrapper');
    const doc = document.querySelector('.sga-doc');
    if (wrapper) {
        wrapper.style.transform = '';
        wrapper.style.width = '';
        wrapper.classList.remove('sga-print-scaled');
    }
    if (doc) {
        doc.classList.remove('sga-print-fill-page');
    }
}

@if($canViewPdf)
window.addEventListener('beforeprint', sgaPreparePrintLayout);
window.addEventListener('afterprint', sgaResetPrintLayout);
@endif

function sgaCameraComponent() {
    return {
        showCamera: false,
        showCropper: false,
        stream: null,
        isUploading: false,
        isUploadingFile: false,
        cropperInstance: null,
        
        async openCamera() {
            this.showCamera = true;
            this.isUploading = false;

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Could not access camera: Camera API is not supported in this browser or over an insecure connection.');
                this.closeCamera();
                return;
            }

            try {
                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({ 
                        video: { facingMode: { ideal: 'environment' } } 
                    });
                } catch (constraintErr) {
                    // Fallback to generic video constraint if environment facingMode fails
                    this.stream = await navigator.mediaDevices.getUserMedia({ video: true });
                }
                this.$refs.video.srcObject = this.stream;
            } catch (err) {
                if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError' || (err.message && err.message.toLowerCase().includes('permission'))) {
                    alert('Could not access camera: Permission denied.\n\nPlease ensure camera access is allowed for this site in your browser (check the URL bar settings) and in your operating system privacy settings.');
                } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                    alert('Could not access camera: No camera device was found on this system.');
                } else {
                    alert('Could not access camera: ' + (err.message || err.name));
                }
                this.closeCamera();
            }
        },
        
        closeCamera() {
            this.showCamera = false;
            if (this.stream) {
                this.stream.getTracks().forEach(track => track.stop());
                this.stream = null;
            }
        },

        openCropper(dataUrl) {
            this.showCropper = true;
            this.$refs.cropperImage.src = dataUrl;
            
            // Initialize cropper inside nextTick or setTimeout so the image is rendered
            setTimeout(() => {
                if (this.cropperInstance) {
                    this.cropperInstance.destroy();
                }
                this.cropperInstance = new Cropper(this.$refs.cropperImage, {
                    aspectRatio: 7 / 8, // Force the 70x80 ratio perfectly!
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 0.9,
                    restore: false,
                    guides: true,
                    center: true,
                    highlight: false,
                    cropBoxMovable: true,
                    cropBoxResizable: true,
                    toggleDragModeOnDblclick: false,
                });
            }, 100);
        },

        closeCropper() {
            this.showCropper = false;
            if (this.cropperInstance) {
                this.cropperInstance.destroy();
                this.cropperInstance = null;
            }
        },
        
        takePhoto() {
            let video = this.$refs.video;
            let canvas = this.$refs.canvas;
            
            if (!video.videoWidth) {
                alert("Camera not ready.");
                return;
            }
            
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            let ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            let base64Image = canvas.toDataURL('image/jpeg', 1.0);
            
            this.closeCamera();
            this.openCropper(base64Image);
        },

        handleFileUpload(event) {
            let file = event.target.files[0];
            if (!file) return;

            this.isUploadingFile = true;
            let reader = new FileReader();
            reader.onload = (e) => {
                let base64Image = e.target.result;
                event.target.value = ''; // Reset input
                this.isUploadingFile = false;
                this.openCropper(base64Image);
            };
            reader.readAsDataURL(file);
        },

        confirmCrop() {
            if (!this.cropperInstance || this.isUploading) return;

            this.isUploading = true;

            // Extract the cropped canvas, locked to exactly 210x240 pixels.
            let croppedCanvas = this.cropperInstance.getCroppedCanvas({
                width: 210,
                height: 240,
                fillColor: '#fff',
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            });

            let base64Image = croppedCanvas.toDataURL('image/jpeg', 0.9);

            @this.call('uploadCapturedPhoto', base64Image).then(() => {
                this.isUploading = false;
                this.closeCropper();
            }).catch(() => {
                this.isUploading = false;
                alert('Upload failed.');
            });
        }
    }
}
</script>
