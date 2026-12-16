<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEmployeeDataToUsers extends Migration
{
    public function up()
    {
        $fields = [
            'employee_id' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'id'],
            'date_of_birth' => ['type' => 'DATE', 'null' => true, 'after' => 'full_name'],
            'department' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'role'],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'department'],
            'email' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'after' => 'phone'],
            'address' => ['type' => 'TEXT', 'null' => true, 'after' => 'email'],
        ];

        $this->forge->addColumn('users', $fields);
        $this->db->query(
            "UPDATE users SET employee_id = CONCAT('EMP-', LPAD(id, 4, '0')) WHERE employee_id IS NULL OR employee_id = ''"
        );
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'address');
        $this->forge->dropColumn('users', 'email');
        $this->forge->dropColumn('users', 'phone');
        $this->forge->dropColumn('users', 'department');
        $this->forge->dropColumn('users', 'date_of_birth');
        $this->forge->dropColumn('users', 'employee_id');
    }
}
