<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class HostelRoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $guard = 'web';

        // 1. Define standard resource permissions (mutable resources)
        $mutableModels = [
            'HostelBuilding',
            'HostelFloor',
            'HostelRoom',
            'HostelBed',
            'BedAllocation',
            'HostelAttendance',
            'HostelGatePass',
            'HostelFeeCategory',
            'HostelFeeStructure',
            'HostelConcession',
            'HostelInvoice',
            'HostelPayment',
            'HostelNoDuesCertificate',
            'FaceProfile',
            'MovementException',
            'ApprovedLocation',
            'AttendanceDevice',
            'StudentPermission',
        ];

        $actions = ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'];

        foreach ($mutableModels as $model) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$action}:{$model}",
                    'guard_name' => $guard,
                ]);
            }
        }

        // 1b. Append-only / immutable models (NO Delete / DeleteAny / arbitrary Update)
        $appendOnlyModels = [
            'AttendanceTransaction' => ['ViewAny', 'View', 'Create'],
            'AuthenticationLog' => ['ViewAny', 'View'],
            'AuditLog' => ['ViewAny', 'View'],
            'WardenApproval' => ['ViewAny', 'View', 'Create'],
        ];

        foreach ($appendOnlyModels as $model => $modelActions) {
            foreach ($modelActions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$action}:{$model}",
                    'guard_name' => $guard,
                ]);
            }
        }

        // 2. Define custom action permissions
        $customPermissions = [
            // Gate Pass Workflow Actions
            'Approve:HostelGatePass',
            'Reject:HostelGatePass',
            'RecordExit:HostelGatePass',
            'RecordEntry:HostelGatePass',
            'ScanQr:HostelGatePass',

            // Bed Allocation Operations
            'Vacate:BedAllocation',
            'Transfer:BedAllocation',

            // Attendance Operations
            'BulkMark:HostelAttendance',
            'Export:HostelAttendance',

            // Financial & Clearance Actions
            'CollectPayment:HostelPayment',
            'WaiveFee:HostelInvoice',
            'ApproveConcession:HostelConcession',
            'InspectRoom:HostelNoDuesCertificate',
            'ClearMessDues:HostelNoDuesCertificate',
            'IssueClearance:HostelNoDuesCertificate',
            'DownloadPdf:HostelInvoice',
            'DownloadPdf:HostelPayment',

            // Smart Attendance & Face Authentication Actions
            'Enroll:FaceProfile',
            'Approve:FaceProfile',
            'Revoke:FaceProfile',
            'Override:AttendanceTransaction',
            'Export:AttendanceTransaction',
            'Resolve:MovementException',
            'Approve:AttendanceDevice',
            'Revoke:AttendanceDevice',
            'Approve:StudentPermission',
            'Reject:StudentPermission',
            'VerifyChain:AuditLog',
            'Export:AuditLog',
            'ManageConsent:Dpdp',
            'ExecuteErasure:Dpdp',
            'Access:WardenDeskKiosk',
            'Access:FaceEnrollmentStation',
        ];

        foreach ($customPermissions as $perm) {
            Permission::firstOrCreate([
                'name' => $perm,
                'guard_name' => $guard,
            ]);
        }

        // 3. Create or find all Roles (7 core Smart Attendance roles + director & parent)
        $superAdmin          = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => $guard]);
        $director            = Role::firstOrCreate(['name' => 'director', 'guard_name' => $guard]);
        $warden              = Role::firstOrCreate(['name' => 'hostel_warden', 'guard_name' => $guard]);
        $assistantWarden     = Role::firstOrCreate(['name' => 'assistant_warden', 'guard_name' => $guard]);
        $guardRole           = Role::firstOrCreate(['name' => 'security_guard', 'guard_name' => $guard]);
        $student             = Role::firstOrCreate(['name' => 'student', 'guard_name' => $guard]);
        $attendanceAdmin     = Role::firstOrCreate(['name' => 'attendance_admin', 'guard_name' => $guard]);
        $managementPrincipal = Role::firstOrCreate(['name' => 'management_principal', 'guard_name' => $guard]);
        $parent              = Role::firstOrCreate(['name' => 'parent', 'guard_name' => $guard]);

        // 4. Assign permissions to Director (all hostel & smart attendance permissions)
        $director->syncPermissions(Permission::where('guard_name', $guard)->get());

        // 5. Assign permissions to Hostel Warden
        $wardenPermissions = [
            'ViewAny:HostelBuilding', 'View:HostelBuilding', 'Update:HostelBuilding',
            'ViewAny:HostelFloor', 'View:HostelFloor', 'Update:HostelFloor',
            'ViewAny:HostelRoom', 'View:HostelRoom', 'Create:HostelRoom', 'Update:HostelRoom',
            'ViewAny:HostelBed', 'View:HostelBed', 'Create:HostelBed', 'Update:HostelBed',
            'ViewAny:BedAllocation', 'View:BedAllocation', 'Create:BedAllocation', 'Update:BedAllocation',
            'Vacate:BedAllocation', 'Transfer:BedAllocation',
            'ViewAny:HostelAttendance', 'View:HostelAttendance', 'Create:HostelAttendance', 'Update:HostelAttendance',
            'BulkMark:HostelAttendance', 'Export:HostelAttendance',
            'ViewAny:HostelGatePass', 'View:HostelGatePass',
            'Approve:HostelGatePass', 'Reject:HostelGatePass',
            'ViewAny:HostelInvoice', 'View:HostelInvoice', 'DownloadPdf:HostelInvoice',
            'ViewAny:HostelPayment', 'View:HostelPayment', 'DownloadPdf:HostelPayment',
            'ViewAny:HostelNoDuesCertificate', 'View:HostelNoDuesCertificate',
            'InspectRoom:HostelNoDuesCertificate', 'IssueClearance:HostelNoDuesCertificate',
            // Smart Attendance (Building-scoped in Policies)
            'ViewAny:FaceProfile', 'View:FaceProfile', 'Create:FaceProfile', 'Enroll:FaceProfile', 'Approve:FaceProfile',
            'ViewAny:AttendanceTransaction', 'View:AttendanceTransaction', 'Create:AttendanceTransaction',
            'Override:AttendanceTransaction', 'Export:AttendanceTransaction',
            'ViewAny:MovementException', 'View:MovementException', 'Create:MovementException', 'Update:MovementException',
            'Resolve:MovementException',
            'ViewAny:ApprovedLocation', 'View:ApprovedLocation',
            'ViewAny:AttendanceDevice', 'View:AttendanceDevice',
            'ViewAny:AuthenticationLog', 'View:AuthenticationLog',
            'ViewAny:AuditLog', 'View:AuditLog',
            'ViewAny:StudentPermission', 'View:StudentPermission', 'Create:StudentPermission', 'Update:StudentPermission',
            'Approve:StudentPermission', 'Reject:StudentPermission',
            'ViewAny:WardenApproval', 'View:WardenApproval', 'Create:WardenApproval',
            'Access:WardenDeskKiosk', 'Access:FaceEnrollmentStation',
        ];
        $warden->syncPermissions($wardenPermissions);

        // 6. Assign permissions to Assistant Warden (Floor-scoped operations)
        $assistantWardenPermissions = [
            'ViewAny:HostelBuilding', 'View:HostelBuilding',
            'ViewAny:HostelFloor', 'View:HostelFloor',
            'ViewAny:HostelRoom', 'View:HostelRoom',
            'ViewAny:HostelBed', 'View:HostelBed',
            'ViewAny:BedAllocation', 'View:BedAllocation',
            'ViewAny:HostelAttendance', 'View:HostelAttendance', 'Create:HostelAttendance', 'Update:HostelAttendance',
            'BulkMark:HostelAttendance',
            'ViewAny:HostelGatePass', 'View:HostelGatePass', 'Approve:HostelGatePass', 'Reject:HostelGatePass',
            'ViewAny:FaceProfile', 'View:FaceProfile', 'Create:FaceProfile', 'Enroll:FaceProfile',
            'ViewAny:AttendanceTransaction', 'View:AttendanceTransaction', 'Create:AttendanceTransaction',
            'ViewAny:MovementException', 'View:MovementException', 'Create:MovementException',
            'ViewAny:ApprovedLocation', 'View:ApprovedLocation',
            'ViewAny:AttendanceDevice', 'View:AttendanceDevice',
            'ViewAny:AuthenticationLog', 'View:AuthenticationLog',
            'ViewAny:StudentPermission', 'View:StudentPermission', 'Approve:StudentPermission',
            'ViewAny:WardenApproval', 'View:WardenApproval',
            'Access:WardenDeskKiosk', 'Access:FaceEnrollmentStation',
        ];
        $assistantWarden->syncPermissions($assistantWardenPermissions);

        // 7. Assign permissions to Security Guard (Gate operations only)
        $guardPermissions = [
            'ViewAny:HostelBuilding', 'View:HostelBuilding',
            'ViewAny:BedAllocation', 'View:BedAllocation',
            'ViewAny:HostelGatePass', 'View:HostelGatePass',
            'RecordExit:HostelGatePass', 'RecordEntry:HostelGatePass', 'ScanQr:HostelGatePass',
            'ViewAny:HostelNoDuesCertificate', 'View:HostelNoDuesCertificate',
            'ViewAny:AttendanceTransaction', 'View:AttendanceTransaction',
            'ViewAny:AuthenticationLog', 'View:AuthenticationLog',
            'ViewAny:StudentPermission', 'View:StudentPermission',
        ];
        $guardRole->syncPermissions($guardPermissions);

        // 8. Assign permissions to Attendance Administrator
        $attendanceAdminPermissions = [
            'ViewAny:HostelBuilding', 'View:HostelBuilding',
            'ViewAny:HostelFloor', 'View:HostelFloor',
            'ViewAny:HostelRoom', 'View:HostelRoom',
            'ViewAny:HostelBed', 'View:HostelBed',
            'ViewAny:BedAllocation', 'View:BedAllocation', 'Create:BedAllocation', 'Update:BedAllocation',
            'ViewAny:HostelAttendance', 'View:HostelAttendance', 'Export:HostelAttendance',
            'ViewAny:HostelGatePass', 'View:HostelGatePass',
            'ViewAny:FaceProfile', 'View:FaceProfile', 'Create:FaceProfile', 'Update:FaceProfile',
            'Enroll:FaceProfile', 'Approve:FaceProfile', 'Revoke:FaceProfile',
            'ViewAny:AttendanceTransaction', 'View:AttendanceTransaction', 'Create:AttendanceTransaction',
            'Override:AttendanceTransaction', 'Export:AttendanceTransaction',
            'ViewAny:MovementException', 'View:MovementException', 'Create:MovementException', 'Update:MovementException',
            'Resolve:MovementException',
            'ViewAny:ApprovedLocation', 'View:ApprovedLocation', 'Create:ApprovedLocation', 'Update:ApprovedLocation', 'Delete:ApprovedLocation',
            'ViewAny:AttendanceDevice', 'View:AttendanceDevice', 'Create:AttendanceDevice', 'Update:AttendanceDevice', 'Delete:AttendanceDevice',
            'Approve:AttendanceDevice', 'Revoke:AttendanceDevice',
            'ViewAny:AuthenticationLog', 'View:AuthenticationLog',
            'ViewAny:AuditLog', 'View:AuditLog', 'VerifyChain:AuditLog', 'Export:AuditLog',
            'ViewAny:StudentPermission', 'View:StudentPermission', 'Create:StudentPermission', 'Update:StudentPermission',
            'Approve:StudentPermission', 'Reject:StudentPermission',
            'ViewAny:WardenApproval', 'View:WardenApproval', 'Create:WardenApproval',
            'ManageConsent:Dpdp', 'ExecuteErasure:Dpdp',
            'Access:WardenDeskKiosk', 'Access:FaceEnrollmentStation',
        ];
        $attendanceAdmin->syncPermissions($attendanceAdminPermissions);

        // 9. Assign permissions to Management / Principal (Executive read-only)
        $principalPermissions = [
            'ViewAny:HostelBuilding', 'View:HostelBuilding',
            'ViewAny:HostelFloor', 'View:HostelFloor',
            'ViewAny:HostelRoom', 'View:HostelRoom',
            'ViewAny:HostelBed', 'View:HostelBed',
            'ViewAny:BedAllocation', 'View:BedAllocation',
            'ViewAny:HostelAttendance', 'View:HostelAttendance', 'Export:HostelAttendance',
            'ViewAny:HostelGatePass', 'View:HostelGatePass',
            'ViewAny:HostelInvoice', 'View:HostelInvoice',
            'ViewAny:HostelPayment', 'View:HostelPayment',
            'ViewAny:HostelNoDuesCertificate', 'View:HostelNoDuesCertificate',
            'ViewAny:FaceProfile', 'View:FaceProfile',
            'ViewAny:AttendanceTransaction', 'View:AttendanceTransaction', 'Export:AttendanceTransaction',
            'ViewAny:MovementException', 'View:MovementException',
            'ViewAny:ApprovedLocation', 'View:ApprovedLocation',
            'ViewAny:AttendanceDevice', 'View:AttendanceDevice',
            'ViewAny:AuthenticationLog', 'View:AuthenticationLog',
            'ViewAny:AuditLog', 'View:AuditLog', 'Export:AuditLog',
            'ViewAny:StudentPermission', 'View:StudentPermission',
            'ViewAny:WardenApproval', 'View:WardenApproval',
        ];
        $managementPrincipal->syncPermissions($principalPermissions);

        // 10. Assign permissions to Student (Self-service only)
        $studentPermissions = [
            'ViewAny:BedAllocation', 'View:BedAllocation',
            'ViewAny:HostelAttendance', 'View:HostelAttendance',
            'ViewAny:HostelGatePass', 'View:HostelGatePass', 'Create:HostelGatePass', 'Update:HostelGatePass',
            'ViewAny:HostelInvoice', 'View:HostelInvoice', 'DownloadPdf:HostelInvoice',
            'ViewAny:HostelPayment', 'View:HostelPayment', 'DownloadPdf:HostelPayment',
            'ViewAny:HostelNoDuesCertificate', 'View:HostelNoDuesCertificate', 'Create:HostelNoDuesCertificate',
            'ViewAny:FaceProfile', 'View:FaceProfile',
            'ViewAny:AttendanceTransaction', 'View:AttendanceTransaction', 'Create:AttendanceTransaction',
            'ViewAny:MovementException', 'View:MovementException', 'Create:MovementException',
            'ViewAny:AttendanceDevice', 'View:AttendanceDevice',
            'ViewAny:StudentPermission', 'View:StudentPermission',
            'ManageConsent:Dpdp',
        ];
        $student->syncPermissions($studentPermissions);

        // 11. Assign permissions to Parent / Guardian (Verified ward read-only + minor consent)
        $parentPermissions = [
            'ViewAny:BedAllocation', 'View:BedAllocation',
            'ViewAny:HostelAttendance', 'View:HostelAttendance',
            'ViewAny:HostelGatePass', 'View:HostelGatePass',
            'ViewAny:HostelInvoice', 'View:HostelInvoice', 'DownloadPdf:HostelInvoice',
            'ViewAny:HostelPayment', 'View:HostelPayment', 'DownloadPdf:HostelPayment',
            'ViewAny:HostelNoDuesCertificate', 'View:HostelNoDuesCertificate',
            'ViewAny:FaceProfile', 'View:FaceProfile',
            'ViewAny:AttendanceTransaction', 'View:AttendanceTransaction',
            'ViewAny:MovementException', 'View:MovementException',
            'ViewAny:StudentPermission', 'View:StudentPermission',
            'ManageConsent:Dpdp',
        ];
        $parent->syncPermissions($parentPermissions);
    }
}
