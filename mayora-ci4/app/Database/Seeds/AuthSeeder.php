<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AuthSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');
        $users = [
            ['superadmin', 'Super Administrator', 'SuperAdmin123!', 'super_admin'],
            ['admin', 'Administrator Mayora', 'Admin123!', 'admin'],
            ['manager', 'Production Manager', 'Manager123!', 'production_manager'],
            ['operator', 'Production Operator', 'Operator123!', 'production_operator'],
            ['qc', 'Quality Control', 'Qc123456!', 'qc'],
        ];

        foreach ($users as [$username, $fullName, $password, $role]) {
            $exists = $this->db->table('users')->where('username', $username)->countAllResults();
            if ($exists === 0) {
                $this->db->table('users')->insert([
                    'username' => $username,
                    'full_name' => $fullName,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => $role,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
