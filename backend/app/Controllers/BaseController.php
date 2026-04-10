<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;

/**
 * 基础控制器
 */
abstract class BaseController
{
    public function __construct()
    {
        // 默认需要认证，子类可覆盖
        $this->checkAuth();
    }

    protected function checkAuth(): void
    {
        Auth::requireAuth();
    }
}
