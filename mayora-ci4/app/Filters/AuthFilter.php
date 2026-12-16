<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('logged_in')) {
            return service('response')->setStatusCode(401)->setJSON([
                'error' => 'Silakan login terlebih dahulu.',
            ]);
        }

        if (is_array($arguments) && $arguments !== []) {
            $role = (string) session()->get('role');
            if ($role === 'super_admin') {
                return null;
            }

            if (! in_array($role, $arguments, true)) {
                return service('response')->setStatusCode(403)->setJSON([
                    'error' => 'Akses ditolak untuk role Anda.',
                ]);
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
