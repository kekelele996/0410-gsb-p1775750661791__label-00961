<?php

namespace App\Core;

/**
 * 应用主类
 */
class Application
{
    private Router $router;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config/app.php';
        date_default_timezone_set($config['timezone']);
        
        $this->router = new Router();
        $this->registerRoutes();
    }

    private function registerRoutes(): void
    {
        // 认证路由
        $this->router->post('/api/auth/login', ['AuthController', 'login']);
        $this->router->post('/api/auth/logout', ['AuthController', 'logout']);
        $this->router->get('/api/auth/info', ['AuthController', 'info']);

        // 游戏基本信息
        $this->router->get('/api/game-info', ['GameInfoController', 'show']);
        $this->router->put('/api/game-info', ['GameInfoController', 'update']);

        // 玩家管理
        $this->router->get('/api/players', ['PlayerController', 'index']);
        $this->router->get('/api/players/{id}', ['PlayerController', 'show']);
        $this->router->put('/api/players/{id}', ['PlayerController', 'update']);
        $this->router->post('/api/players/{id}/gift', ['PlayerController', 'gift']);
        $this->router->delete('/api/players/{id}', ['PlayerController', 'destroy']);

        // 属性定义
        $this->router->get('/api/attributes', ['AttributeController', 'index']);
        $this->router->post('/api/attributes', ['AttributeController', 'store']);
        $this->router->put('/api/attributes/{id}', ['AttributeController', 'update']);
        $this->router->delete('/api/attributes/{id}', ['AttributeController', 'destroy']);

        // 装备类别
        $this->router->get('/api/equipment-categories', ['EquipmentCategoryController', 'index']);
        $this->router->post('/api/equipment-categories', ['EquipmentCategoryController', 'store']);
        $this->router->put('/api/equipment-categories/{id}', ['EquipmentCategoryController', 'update']);
        $this->router->delete('/api/equipment-categories/{id}', ['EquipmentCategoryController', 'destroy']);

        // 技能
        $this->router->get('/api/skill-defaults', ['SkillController', 'getDefaults']);
        $this->router->put('/api/skill-defaults', ['SkillController', 'updateDefaults']);
        $this->router->get('/api/skills', ['SkillController', 'index']);
        $this->router->post('/api/skills', ['SkillController', 'store']);
        $this->router->put('/api/skills/{id}', ['SkillController', 'update']);
        $this->router->delete('/api/skills/{id}', ['SkillController', 'destroy']);

        // 任务
        $this->router->get('/api/quests', ['QuestController', 'index']);
        $this->router->post('/api/quests', ['QuestController', 'store']);
        $this->router->put('/api/quests/{id}', ['QuestController', 'update']);
        $this->router->delete('/api/quests/{id}', ['QuestController', 'destroy']);

        // 地图
        $this->router->get('/api/maps', ['MapController', 'index']);
        $this->router->get('/api/maps/tree', ['MapController', 'tree']);
        $this->router->post('/api/maps', ['MapController', 'store']);
        $this->router->put('/api/maps/{id}', ['MapController', 'update']);
        $this->router->delete('/api/maps/{id}', ['MapController', 'destroy']);

        // 页面模板
        $this->router->get('/api/page-templates', ['PageTemplateController', 'index']);
        $this->router->post('/api/page-templates', ['PageTemplateController', 'store']);
        $this->router->put('/api/page-templates/{id}', ['PageTemplateController', 'update']);
        $this->router->delete('/api/page-templates/{id}', ['PageTemplateController', 'destroy']);

        // 物品分类
        $this->router->get('/api/item-categories', ['ItemCategoryController', 'index']);
        $this->router->post('/api/item-categories', ['ItemCategoryController', 'store']);
        $this->router->put('/api/item-categories/{id}', ['ItemCategoryController', 'update']);
        $this->router->delete('/api/item-categories/{id}', ['ItemCategoryController', 'destroy']);

        // 物品
        $this->router->get('/api/items', ['ItemController', 'index']);
        $this->router->post('/api/items', ['ItemController', 'store']);
        $this->router->put('/api/items/{id}', ['ItemController', 'update']);
        $this->router->delete('/api/items/{id}', ['ItemController', 'destroy']);

        // NPC
        $this->router->get('/api/npcs', ['NpcController', 'index']);
        $this->router->post('/api/npcs', ['NpcController', 'store']);
        $this->router->put('/api/npcs/{id}', ['NpcController', 'update']);
        $this->router->delete('/api/npcs/{id}', ['NpcController', 'destroy']);

        // 公共事件
        $this->router->get('/api/events', ['EventController', 'index']);
        $this->router->post('/api/events', ['EventController', 'store']);
        $this->router->put('/api/events/{id}', ['EventController', 'update']);
        $this->router->delete('/api/events/{id}', ['EventController', 'destroy']);

        // 日志监控
        $this->router->get('/api/logs/files', ['LogController', 'files']);
        $this->router->get('/api/logs/read', ['LogController', 'read']);
        $this->router->get('/api/logs/operations', ['LogController', 'operations']);
        $this->router->get('/api/logs/stats', ['LogController', 'stats']);
        $this->router->get('/api/logs/log-stats', ['LogController', 'logStats']);
        $this->router->get('/api/logs/modules', ['LogController', 'modules']);
        $this->router->get('/api/logs/actions', ['LogController', 'actions']);
        $this->router->post('/api/logs/cleanup', ['LogController', 'cleanup']);

        // 健康检查
        $this->router->get('/api/health', ['HealthController', 'check']);

        // ========== 游戏运行端 API ==========
        // 游戏信息（公开）
        $this->router->get('/api/game/info', ['GameController', 'info']);
        // 玩家注册
        $this->router->post('/api/game/register', ['GameController', 'register']);
        // 玩家登录
        $this->router->post('/api/game/login', ['GameController', 'login']);
        // 玩家状态
        $this->router->get('/api/game/player/{playerId}/state', ['GameController', 'playerState']);
        // 当前地图状态
        $this->router->get('/api/game/player/{playerId}/map', ['GameController', 'mapState']);
        // 移动
        $this->router->post('/api/game/player/{playerId}/move', ['GameController', 'move']);
        // 与NPC交谈
        $this->router->post('/api/game/player/{playerId}/talk', ['GameController', 'talk']);
        // 使用物品
        $this->router->post('/api/game/player/{playerId}/use-item', ['GameController', 'useItem']);
        // 背包
        $this->router->get('/api/game/player/{playerId}/inventory', ['GameController', 'inventory']);
        // 技能列表
        $this->router->get('/api/game/player/{playerId}/skills', ['GameController', 'skills']);
        // 开始战斗
        $this->router->post('/api/game/player/{playerId}/battle/start', ['GameController', 'startBattle']);
        // 战斗回合
        $this->router->post('/api/game/player/{playerId}/battle/turn', ['GameController', 'battleTurn']);
        // 渲染页面
        $this->router->get('/api/game/player/{playerId}/page', ['GameController', 'renderPage']);
        // 商店 - 获取商品列表
        $this->router->post('/api/game/player/{playerId}/shop', ['GameController', 'getShopItems']);
        // 商店 - 购买物品
        $this->router->post('/api/game/player/{playerId}/shop/buy', ['GameController', 'buyItem']);
        // 商店 - 出售物品
        $this->router->post('/api/game/player/{playerId}/shop/sell', ['GameController', 'sellItem']);
        // 任务 - 获取任务列表
        $this->router->get('/api/game/player/{playerId}/quests', ['GameController', 'getQuests']);
        // 任务 - 接受任务
        $this->router->post('/api/game/player/{playerId}/quests/accept', ['GameController', 'acceptQuest']);
        // 任务 - 完成任务
        $this->router->post('/api/game/player/{playerId}/quests/complete', ['GameController', 'completeQuest']);

        // 签到功能
        $this->router->get('/api/game/player/{playerId}/check-in/status', ['CheckInController', 'status']);
        $this->router->get('/api/game/player/{playerId}/check-in/calendar', ['CheckInController', 'calendar']);
        $this->router->post('/api/game/player/{playerId}/check-in/do', ['CheckInController', 'doCheckIn']);
    }

    public function run(): void
    {
        $this->router->dispatch();
    }
}
