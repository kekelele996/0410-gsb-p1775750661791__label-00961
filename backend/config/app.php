<?php
/**
 * 应用配置
 */

return [
    'name' => 'WAP游戏开发平台',
    'version' => '1.0.0',
    'debug' => getenv('APP_DEBUG') ?: false,
    'timezone' => 'Asia/Shanghai',
    'jwt_secret' => getenv('JWT_SECRET') ?: 'game-platform-secret-key-2024',
    'jwt_expire' => 86400 * 7, // 7天
];
