<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserPasswordPlain extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'password_plain' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'after' => 'password_hash',
            ],
        ]);

        $this->db->query(
            "UPDATE users SET password_plain = date_of_birth WHERE password_plain IS NULL AND date_of_birth IS NOT NULL"
        );
        $this->db->table('users')->where('username', 'superadmin')->update(['password_plain' => 'SuperAdmin123!']);
        $this->db->table('users')->where('username', 'admin')->update(['password_plain' => 'Admin123!']);
        $this->db->table('users')->where('username', 'manager')->update(['password_plain' => 'Manager123!']);
        $this->db->table('users')->where('username', 'operator')->update(['password_plain' => 'Operator123!']);
        $this->db->table('users')->where('username', 'qc')->update(['password_plain' => 'Qc123456!']);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'password_plain');
    }
}
