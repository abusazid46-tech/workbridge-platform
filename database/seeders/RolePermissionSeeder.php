<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            Role::SUPER_ADMIN => ['Super Admin', 'Complete platform administration access'],
            Role::JOB_SEEKER => ['Job Seeker', 'Search jobs, manage resume/profile, and submit applications'],
            Role::EMPLOYER => ['Employer / Recruiter', 'Manage company profile, publish vacancies, and hire candidates'],
            Role::WORKER => ['Worker / Technician', 'Offer skilled services, manage availability, and complete bookings'],
            Role::CUSTOMER => ['Customer', 'Book verified workers for half-day or full-day services'],
        ];

        $roleModels = [];
        foreach ($roles as $name => [$display, $description]) {
            $roleModels[$name] = Role::updateOrCreate(
                ['name' => $name],
                ['display_name' => $display, 'description' => $description]
            );
        }

        $permissionsByModule = [
            'admin' => [
                'admin.dashboard.view' => 'View Super Admin Dashboard',
                'admin.users.manage' => 'Manage Users & Roles',
                'admin.verifications.manage' => 'Approve/Reject Employer & Worker Verifications',
                'admin.categories.manage' => 'Manage Service Categories',
                'admin.bookings.assign' => 'Assign & Manage Bookings',
                'admin.payments.manage' => 'Manage Payments, Receipts & Refunds',
                'admin.settings.manage' => 'Configure System Settings',
                'admin.reports.view' => 'View Financial & Operational Reports',
                'admin.reviews.moderate' => 'Moderate Customer Reviews',
            ],
            'recruitment' => [
                'jobs.create' => 'Post Job Vacancies',
                'jobs.manage' => 'Edit, Pause & Close Own Vacancies',
                'applications.apply' => 'Apply for Job Vacancies',
                'applications.review' => 'Shortlist, Reject & Schedule Interviews',
            ],
            'marketplace' => [
                'bookings.create' => 'Create Service Bookings',
                'bookings.respond' => 'Accept, Reject & Update Assigned Bookings',
                'reviews.create' => 'Submit Service Reviews',
            ],
        ];

        $permissionModels = [];
        foreach ($permissionsByModule as $module => $perms) {
            foreach ($perms as $name => $display) {
                $permissionModels[$name] = Permission::updateOrCreate(
                    ['name' => $name],
                    ['module' => $module, 'display_name' => $display]
                );
            }
        }

        $roleModels[Role::SUPER_ADMIN]->permissions()->sync(
            collect($permissionModels)->pluck('id')->all()
        );

        $roleModels[Role::EMPLOYER]->permissions()->sync([
            $permissionModels['jobs.create']->id,
            $permissionModels['jobs.manage']->id,
            $permissionModels['applications.review']->id,
        ]);

        $roleModels[Role::JOB_SEEKER]->permissions()->sync([
            $permissionModels['applications.apply']->id,
        ]);

        $roleModels[Role::WORKER]->permissions()->sync([
            $permissionModels['bookings.respond']->id,
        ]);

        $roleModels[Role::CUSTOMER]->permissions()->sync([
            $permissionModels['bookings.create']->id,
            $permissionModels['reviews.create']->id,
        ]);
    }
}
