<?php

namespace App\Services;

// Admin Settings pages. They are not in the menu table; the sidebar search/rail and My APP read this list.
class SettingsMenu
{
    // group => [route name => label]
    public const ADMIN = [
        'Global Settings' => [
            'access_control_studio' => 'Access Control Studio',
        ],
        'Dashboard Setup' => [
            'dashboard-setup' => 'Dashboard Layout',
            'dashboard-menu' => 'Dashboard Menu',
            'summary-setup.home' => 'Summary Setup',
        ],
        'Organization Setup' => [
            'users' => 'Users',
            'user-data-sync' => 'Update Data User',
            'autonbrs' => 'Autonbrs',
            'companies' => 'Companies',
            'locations' => 'Locations',
            'categories' => 'Categories',
            'department' => 'Department',
            'sys-calendar' => 'Calendar Exception',
        ],
        'Workflow' => [
            'approvals' => 'Approvals',
            'manage-approvals' => 'Manage Approval',
            'attachments-master' => 'Attachments Master',
            'send-email' => 'Send Email',
        ],
        'HRGA Setup' => [
            'grading' => 'Grading',
            'kendaraan' => 'Kendaraan',
            'group_acc_specific' => 'Group Access Specific',
            'performance-management' => 'Performance Management',
            'reschedule_email_queue' => 'Reschedule Email Queue',
        ],
        'Purchasing Setup' => [
            'tops' => 'TOPS',
            'tenants' => 'Tenants',
            'vendors' => 'Vendors',
            'groupbiayanonpurch' => 'Group Biaya Non Purch',
        ],
        'Integration Setup' => [
            'integration.ifcaintegration' => 'IFCA Integration',
            'integration.acumvms.index' => 'ACUM VMS Integration',
        ],
        'Project Setup' => [
            'project-archive' => 'Project Archive',
            'task-archive' => 'Task Archive',
            'project-status.index' => 'Status Master',
        ],
        'VMS Setup' => [
            'vms-setup.document' => 'Document',
            'vms-setup.vendor-category' => 'Vendor Category',
            'vms-setup.company-department' => 'Company & Department',
            'vms-setup.bank' => 'Bank',
            'vms-setup.users' => 'Users',
        ],
        'Tenancy Setup' => [
            'tenancy.user.index' => 'User',
            'tenancy.organization.index' => 'Master Data TR',
            'tenancy.settings.index' => 'Settings',
            'tenancy.approval.index' => 'Approval',
        ],
    ];
}
