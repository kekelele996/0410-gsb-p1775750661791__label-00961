<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;

/**
 * 认证控制器
 */
class AuthController
{
    public function login(): void
    {
        $data = Request::validate([
            'username' => 'required|max:50',
            'password' => 'required|min:6',
        ]);

        $admin = Auth::attempt($data['username'], $data['password']);
        
        if (!$admin) {
            Logger::warning('Login failed', ['username' => $data['username']]);
            Response::error('用户名或密码错误', 401);
        }

        $token = Auth::generateToken($admin);
        
        Logger::info('Admin logged in', ['admin_id' => $admin['id']]);
        Logger::operation('auth', 'login', $admin['id'], '管理员登录');

        Response::success([
            'token' => $token,
            'admin' => $admin,
        ], '登录成功');
    }

    public function logout(): void
    {
        Auth::requireAuth();
        Logger::operation('auth', 'logout', Auth::getAdminId(), '管理员登出');
        Response::success(null, '登出成功');
    }

    public function info(): void
    {
        Auth::requireAuth();
        
        $admin = Auth::getAdmin();
        Response::success([
            'id' => $admin['sub'],
            'username' => $admin['username'],
        ]);
    }
}
