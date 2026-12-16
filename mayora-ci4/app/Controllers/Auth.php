<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class Auth extends BaseController
{
    public function login(): ResponseInterface
    {
        $data = $this->request->getJSON(true);
        $username = strtolower(trim((string) ($data['username'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        if ($username === '' || $password === '') {
            return $this->error('Username dan password wajib diisi.', 422);
        }

        $user = db_connect()->table('users')
            ->where('username', $username)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return $this->error('Username atau password salah.', 401);
        }

        db_connect()->table('users')->where('id', $user['id'])->update([
            'last_login_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $session = session();
        $session->regenerate();
        $session->set([
            'user_id' => (int) $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'logged_in' => true,
        ]);

        return $this->response->setJSON([
            'message' => 'Login berhasil.',
            'user' => $this->publicUser(),
        ]);
    }

    public function me(): ResponseInterface
    {
        if (! session()->get('logged_in')) {
            return $this->error('Silakan login terlebih dahulu.', 401);
        }

        return $this->response->setJSON(['user' => $this->publicUser()]);
    }

    public function logout(): ResponseInterface
    {
        session()->destroy();

        return $this->response->setJSON(['message' => 'Logout berhasil.']);
    }

    private function publicUser(): array
    {
        return [
            'id' => (int) session()->get('user_id'),
            'username' => session()->get('username'),
            'full_name' => session()->get('full_name'),
            'role' => session()->get('role'),
        ];
    }

    private function error(string $message, int $status): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON(['error' => $message]);
    }
}
