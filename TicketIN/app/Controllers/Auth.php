<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\RedirectResponse;

class Auth extends BaseController
{
    public function form(string $mode): string|RedirectResponse
    {
        if (session('user')) {
            return redirect()->to($this->destination(session('user')['role']));
        }

        return view('auth', ['title' => $mode === 'login' ? 'Masuk' : 'Daftar akun', 'mode' => $mode]);
    }

    public function login(): RedirectResponse
    {
        if (! $this->throttle('login')) {
            return redirect()->to('login')->with('error', 'Terlalu banyak percobaan. Coba lagi sebentar.');
        }
        $email = strtolower($this->text('email'));
        $password = $this->text('password', trim: false);
        $user = (new UserModel())->where('email', $email)->first();
        if (! $user || ! $user['active'] || strlen($password) > 72 || ! password_verify($password, $user['password_hash'])) {
            return redirect()->to('login')->with('error', 'Email atau kata sandi salah, atau akun nonaktif.')->with('email', $email);
        }

        session()->regenerate(true);
        unset($user['password_hash']);
        session()->set('user', $user);

        return redirect()->to($this->destination($user['role']));
    }

    public function register(): RedirectResponse
    {
        $name = $this->text('name');
        $email = strtolower($this->text('email'));
        $password = $this->text('password', trim: false);
        $form = ['name' => $name, 'email' => $email];
        if (! $this->throttle('register')) {
            return redirect()->to('register')->with('error', 'Terlalu banyak percobaan.')->with('form', $form);
        }
        if (! $this->validateData($form, ['name' => 'required|min_length[3]|max_length[100]', 'email' => 'required|valid_email|max_length[160]'])
            || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")
            || $password !== $this->text('confirmation', trim: false)
        ) {
            return redirect()->to('register')->with('form', $form)
                ->with('error', 'Periksa nama, email, serta konfirmasi kata sandi (8–72 byte).');
        }

        try {
            (new UserModel())->insert($form + ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'customer']);
        } catch (DatabaseException $e) {
            if ((int) $e->getCode() !== 1062) {
                throw $e;
            }

            return redirect()->to('register')->with('form', $form)->with('error', 'Email sudah terdaftar.');
        }

        return redirect()->to('login')->with('success', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function logout(): RedirectResponse
    {
        session()->destroy();

        return redirect()->to('/');
    }

    private function throttle(string $key): bool
    {
        return service('throttler')->check('ticketin_' . $key . '_' . hash('sha256', $this->request->getIPAddress()), 15, 60);
    }

    private function destination(string $role): string
    {
        return match ($role) {
            'admin', 'organizer' => 'admin/dashboard',
            'officer' => 'check-in',
            default => 'customer/dashboard',
        };
    }
}
