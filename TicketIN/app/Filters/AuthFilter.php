<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session('user');
        if ($user) {
            $user = (new UserModel())->select('id, name, email, role, active')->find($user['id']);
        }
        if (! $user || ! $user['active']) {
            session()->remove('user');

            return redirect()->to('login')->with('error', 'Silakan masuk dengan akun aktif.');
        }
        session()->set('user', $user);
        if ($arguments && ! in_array($user['role'], $arguments, true)) {
            return service('response')->setStatusCode(403)->setBody('Akses ditolak untuk peran ini.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
