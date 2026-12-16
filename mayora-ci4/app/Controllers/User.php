<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class User extends BaseController
{
    private const WORKER_ROLES = [
        'admin',
        'production_manager',
        'production_operator',
        'qc',
    ];

    public function index(): ResponseInterface
    {
        $users = db_connect()->table('users')
            ->select('id, employee_id, username, full_name, date_of_birth, password_plain, role, department, phone, email, address, is_active, last_login_at')
            ->orderBy('id')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'users' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'employee_id' => $row['employee_id'],
                'username' => $row['username'],
                'full_name' => $row['full_name'],
                'date_of_birth' => $row['date_of_birth'],
                'password_plain' => $row['password_plain'],
                'role' => $row['role'],
                'department' => $row['department'],
                'phone' => $row['phone'],
                'email' => $row['email'],
                'address' => $row['address'],
                'is_active' => (bool) $row['is_active'],
                'last_login_at' => $row['last_login_at'],
            ], $users),
        ]);
    }

    public function create(): ResponseInterface
    {
        $data = $this->request->getJSON(true);
        $employeeId = strtoupper(trim((string) ($data['employee_id'] ?? '')));
        $username = strtolower(trim((string) ($data['username'] ?? '')));
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $dateOfBirth = trim((string) ($data['date_of_birth'] ?? ''));
        $role = trim((string) ($data['role'] ?? ''));
        $department = trim((string) ($data['department'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));

        if ($employeeId === '' || $username === '' || $fullName === '' || $dateOfBirth === '') {
            return $this->error('ID pengguna, username, nama lengkap, dan tanggal lahir wajib diisi.', 422);
        }
        if (! preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            return $this->error('Username harus 3-50 karakter dan hanya boleh huruf, angka, titik, garis bawah, atau strip.', 422);
        }
        if (! $this->validDate($dateOfBirth)) {
            return $this->error('Tanggal lahir tidak valid.', 422);
        }
        if (! in_array($role, self::WORKER_ROLES, true)) {
            return $this->error('Role pengguna tidak valid.', 422);
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->error('Format email tidak valid.', 422);
        }

        $db = db_connect();
        if ($db->table('users')->where('employee_id', $employeeId)->countAllResults() > 0) {
            return $this->error('ID pengguna sudah digunakan.', 409);
        }
        if ($db->table('users')->where('username', $username)->countAllResults() > 0) {
            return $this->error('Username sudah digunakan.', 409);
        }

        $now = date('Y-m-d H:i:s');
        $db->table('users')->insert([
            'employee_id' => $employeeId,
            'username' => $username,
            'full_name' => $fullName,
            'date_of_birth' => $dateOfBirth,
            'password_hash' => password_hash($dateOfBirth, PASSWORD_DEFAULT),
            'password_plain' => $dateOfBirth,
            'role' => $role,
            'department' => $department,
            'phone' => $phone,
            'email' => $email,
            'address' => $address,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->response->setStatusCode(201)->setJSON([
            'message' => 'Pengguna berhasil ditambahkan.',
        ]);
    }

    public function update(int $id): ResponseInterface
    {
        $db = db_connect();
        $user = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $user) {
            return $this->error('Pengguna tidak ditemukan.', 404);
        }

        $data = $this->request->getJSON(true);
        $employeeId = strtoupper(trim((string) ($data['employee_id'] ?? '')));
        $username = strtolower(trim((string) ($data['username'] ?? '')));
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $dateOfBirth = trim((string) ($data['date_of_birth'] ?? ''));
        $role = trim((string) ($data['role'] ?? ''));
        $department = trim((string) ($data['department'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));

        if ($employeeId === '' || $username === '' || $fullName === '' || $dateOfBirth === '') {
            return $this->error('ID pengguna, username, nama lengkap, dan tanggal lahir wajib diisi.', 422);
        }
        if (! preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            return $this->error('Username harus 3-50 karakter dan hanya boleh huruf, angka, titik, garis bawah, atau strip.', 422);
        }
        if (! $this->validDate($dateOfBirth)) {
            return $this->error('Tanggal lahir tidak valid.', 422);
        }
        if (! in_array($role, self::WORKER_ROLES, true)) {
            return $this->error('Role pengguna tidak valid.', 422);
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->error('Format email tidak valid.', 422);
        }

        if ($db->table('users')->where('employee_id', $employeeId)->where('id !=', $id)->countAllResults() > 0) {
            return $this->error('ID pengguna sudah digunakan.', 409);
        }
        if ($db->table('users')->where('username', $username)->where('id !=', $id)->countAllResults() > 0) {
            return $this->error('Username sudah digunakan.', 409);
        }
        if ($user['role'] === 'super_admin' && $role !== 'super_admin') {
            return $this->error('Role akun Super Admin tidak boleh diubah.', 403);
        }

        $updates = [
            'employee_id' => $employeeId,
            'username' => $username,
            'full_name' => $fullName,
            'date_of_birth' => $dateOfBirth,
            'role' => $role,
            'department' => $department,
            'phone' => $phone,
            'email' => $email,
            'address' => $address,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $db->table('users')->where('id', $id)->update($updates);

        return $this->response->setJSON(['message' => 'Data pengguna berhasil diperbarui.']);
    }

    public function updatePassword(int $id): ResponseInterface
    {
        $db = db_connect();
        $user = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $user) {
            return $this->error('Pengguna tidak ditemukan.', 404);
        }

        $data = $this->request->getJSON(true);
        $password = (string) ($data['password'] ?? '');
        if (strlen($password) < 6 || strlen($password) > 255) {
            return $this->error('Password harus terdiri dari 6-255 karakter.', 422);
        }

        $now = date('Y-m-d H:i:s');
        $db->table('users')->where('id', $id)->update([
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'password_plain' => $password,
            'updated_at' => $now,
        ]);

        return $this->response->setJSON([
            'message' => 'Password pengguna berhasil diubah.',
            'password_plain' => $password,
        ]);
    }

    public function delete(int $id): ResponseInterface
    {
        $db = db_connect();
        $user = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $user) {
            return $this->error('Pengguna tidak ditemukan.', 404);
        }
        if ($user['role'] === 'super_admin') {
            return $this->error('Akun Super Admin tidak boleh dihapus.', 403);
        }
        if ($id === (int) session()->get('user_id')) {
            return $this->error('Anda tidak dapat menghapus akun yang sedang dipakai.', 403);
        }

        $db->table('users')->where('id', $id)->delete();

        return $this->response->setJSON(['message' => 'Pengguna berhasil dihapus.']);
    }

    private function validDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function error(string $message, int $status): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON(['error' => $message]);
    }
}
