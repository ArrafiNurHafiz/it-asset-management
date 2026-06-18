<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'Information Technology'],
            ['name' => 'Human Resources'],
            ['name' => 'Finance'],
            ['name' => 'Marketing'],
            ['name' => 'Operations'],
        ];

        foreach ($departments as $dept) {
            Department::firstOrCreate(['name' => $dept['name']]);
        }

        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'employee_id' => 'EMP-001',
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'department_id' => 1,
                'position' => 'System Administrator',
                'phone' => '081234567890',
                'status' => 'active',
            ]
        );
        $superAdmin->assignRole('super-admin');

        $users = [
            [
                'employee_id' => 'EMP-002',
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'department_id' => 1,
                'position' => 'IT Staff',
                'role' => 'admin',
            ],
            [
                'employee_id' => 'EMP-003',
                'name' => 'Manager User',
                'email' => 'manager@example.com',
                'department_id' => 1,
                'position' => 'IT Manager',
                'role' => 'manager',
            ],
            [
                'employee_id' => 'EMP-004',
                'name' => 'Employee User',
                'email' => 'employee@example.com',
                'department_id' => 2,
                'position' => 'HR Staff',
                'role' => 'employee',
            ],
            [
                'employee_id' => 'EMP-005',
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'department_id' => 3,
                'position' => 'Finance Staff',
                'role' => 'employee',
            ],
            [
                'employee_id' => 'EMP-006',
                'name' => 'Jane Smith',
                'email' => 'jane@example.com',
                'department_id' => 4,
                'position' => 'Marketing Staff',
                'role' => 'employee',
            ],
            [
                'employee_id' => 'EMP-007',
                'name' => 'Bob Wilson',
                'email' => 'bob@example.com',
                'department_id' => 5,
                'position' => 'Operations Staff',
                'role' => 'employee',
            ],
            [
                'employee_id' => 'EMP-008',
                'name' => 'Alice Brown',
                'email' => 'alice@example.com',
                'department_id' => 1,
                'position' => 'IT Support',
                'role' => 'employee',
            ],
        ];

        foreach ($users as $userData) {
            $role = $userData['role'];
            unset($userData['role']);

            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => Hash::make('password'),
                    'phone' => '08123456789' . random_int(0, 9),
                    'status' => 'active',
                ])
            );
            $user->assignRole($role);
        }

        Department::where('id', 1)->update(['manager_id' => 3]);
    }
}
