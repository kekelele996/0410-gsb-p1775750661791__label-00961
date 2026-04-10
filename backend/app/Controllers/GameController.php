<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\GameRuntimeService;

/**
 * 游戏运行端控制器
 * 提供玩家游戏过程中的所有API接口
 */
class GameController extends BaseController
{
    private GameRuntimeService $gameService;

    public function __construct()
    {
        $this->gameService = new GameRuntimeService();
    }

    /**
     * 获取游戏基本信息（公开）
     */
    public function info(): void
    {
        $info = $this->gameService->getGameInfo();
        Response::json([
            'name' => $info['name'],
            'description' => $info['description']
        ]);
    }

    /**
     * 玩家注册
     */
    public function register(): void
    {
        $data = Request::json();
        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';
        $nickname = trim($data['nickname'] ?? '');
        
        if (empty($username)) {
            Response::error('用户名不能为空', 400);
            return;
        }
        
        if (strlen($username) < 3 || strlen($username) > 20) {
            Response::error('用户名长度需要3-20个字符', 400);
            return;
        }
        
        if (empty($password)) {
            Response::error('密码不能为空', 400);
            return;
        }
        
        if (strlen($password) < 6) {
            Response::error('密码长度至少6个字符', 400);
            return;
        }

        $playerRepo = new \App\Repositories\PlayerRepository();
        
        // 检查用户名是否已存在
        $existing = $playerRepo->findByUsername($username);
        if ($existing) {
            Response::error('用户名已被使用', 400);
            return;
        }
        
        // 创建新玩家
        $playerId = $playerRepo->create([
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'nickname' => $nickname ?: $username,
            'level' => 1,
            'exp' => 0
        ]);
        
        // 初始化玩家
        $state = $this->gameService->initializePlayer($playerId);
        
        Response::json([
            'message' => '注册成功，欢迎新玩家！',
            'player' => $state
        ]);
    }

    /**
     * 玩家登录
     */
    public function login(): void
    {
        $data = Request::json();
        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';
        
        if (empty($username)) {
            Response::error('用户名不能为空', 400);
            return;
        }
        
        if (empty($password)) {
            Response::error('密码不能为空', 400);
            return;
        }

        $playerRepo = new \App\Repositories\PlayerRepository();
        $player = $playerRepo->findByUsername($username);
        
        if (!$player) {
            Response::error('用户名或密码错误', 401);
            return;
        }
        
        // 验证密码
        if (!password_verify($password, $player['password'])) {
            Response::error('用户名或密码错误', 401);
            return;
        }
        
        Response::json([
            'message' => '欢迎回来！',
            'player' => $this->gameService->getPlayerState($player['id'])
        ]);
    }

    /**
     * 获取玩家状态
     */
    public function playerState(int $playerId): void
    {
        try {
            $state = $this->gameService->getPlayerState($playerId);
            Response::json($state);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 404);
        }
    }

    /**
     * 获取当前地图状态和可用操作
     */
    public function mapState(int $playerId): void
    {
        try {
            $state = $this->gameService->getCurrentMapState($playerId);
            Response::json($state);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 404);
        }
    }

    /**
     * 移动到地图
     */
    public function move(int $playerId): void
    {
        $data = Request::json();
        $mapId = (int) ($data['map_id'] ?? 0);
        
        if (!$mapId) {
            Response::error('请指定目标地图', 400);
            return;
        }
        
        $result = $this->gameService->moveToMap($playerId, $mapId);
        
        if ($result['success']) {
            Response::json($result);
        } else {
            Response::error($result['message'], 400);
        }
    }

    /**
     * 与NPC交谈
     */
    public function talk(int $playerId): void
    {
        $data = Request::json();
        $npcId = (int) ($data['npc_id'] ?? 0);
        
        if (!$npcId) {
            Response::error('请指定NPC', 400);
            return;
        }
        
        $result = $this->gameService->talkToNpc($playerId, $npcId);
        
        if ($result['success']) {
            Response::json($result);
        } else {
            Response::error($result['message'], 400);
        }
    }

    /**
     * 使用物品
     */
    public function useItem(int $playerId): void
    {
        $data = Request::json();
        $itemCode = $data['item_code'] ?? '';
        
        if (empty($itemCode)) {
            Response::error('请指定物品', 400);
            return;
        }
        
        $result = $this->gameService->useItem($playerId, $itemCode);
        
        if ($result['success']) {
            Response::json($result);
        } else {
            Response::error($result['message'], 400);
        }
    }

    /**
     * 开始战斗
     */
    public function startBattle(int $playerId): void
    {
        $data = Request::json();
        $npcId = (int) ($data['npc_id'] ?? 0);
        
        if (!$npcId) {
            Response::error('请指定战斗目标', 400);
            return;
        }
        
        $result = $this->gameService->startBattle($playerId, $npcId);
        
        if ($result['success']) {
            Response::json($result);
        } else {
            Response::error($result['message'], 400);
        }
    }

    /**
     * 战斗回合
     */
    public function battleTurn(int $playerId): void
    {
        $data = Request::json();
        $skillCode = $data['skill_code'] ?? '';
        $enemyState = $data['enemy_state'] ?? [];
        
        if (empty($skillCode)) {
            Response::error('请选择技能', 400);
            return;
        }
        
        if (empty($enemyState)) {
            Response::error('缺少敌人状态', 400);
            return;
        }
        
        $result = $this->gameService->battleTurn($playerId, $skillCode, $enemyState);
        
        if ($result['success']) {
            Response::json($result);
        } else {
            Response::error($result['message'], 400);
        }
    }

    /**
     * 渲染游戏页面
     */
    public function renderPage(int $playerId): void
    {
        $pageType = Request::get('type', 'main');
        
        try {
            $content = $this->gameService->renderPage($playerId, $pageType);
            Response::json([
                'type' => $pageType,
                'content' => $content
            ]);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 500);
        }
    }

    /**
     * 获取背包
     */
    public function inventory(int $playerId): void
    {
        try {
            $player = $this->gameService->getPlayerState($playerId);
            $inventory = $player['inventory'] ?? [];
            
            // 获取物品详情
            $itemRepo = new \App\Repositories\ItemRepository();
            $items = [];
            foreach ($inventory as $inv) {
                $item = $itemRepo->find($inv['item_id']);
                if ($item) {
                    $items[] = [
                        'item' => $item,
                        'quantity' => $inv['quantity']
                    ];
                }
            }
            
            Response::json([
                'items' => $items,
                'gold' => $player['attributes']['gold'] ?? 0
            ]);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 500);
        }
    }

    /**
     * 获取可用技能
     */
    public function skills(int $playerId): void
    {
        $skillRepo = new \App\Repositories\SkillRepository();
        $skills = $skillRepo->all();
        
        // 过滤主动技能
        $activeSkills = array_filter($skills, fn($s) => $s['type'] === 'active');
        
        Response::json([
            'skills' => array_values($activeSkills)
        ]);
    }

    /**
     * 获取商店物品
     */
    public function getShopItems(int $playerId): void
    {
        $data = Request::json();
        $npcId = (int) ($data['npc_id'] ?? 0);
        
        if (!$npcId) {
            Response::error('请指定商店NPC', 400);
            return;
        }
        
        $result = $this->gameService->getShopItems($playerId, $npcId);
        
        if ($result['success']) {
            Response::json($result);
        } else {
            Response::error($result['message'], 400);
        }
    }

    /**
     * 购买物品
     */
    public function buyItem(int $playerId): void
    {
        $data = Request::json();
        $npcId = (int) ($data['npc_id'] ?? 0);
        $itemCode = $data['item_code'] ?? '';
        $quantity = (int) ($data['quantity'] ?? 1);
        
        if (!$npcId || empty($itemCode)) {
            Response::error('参数不完整', 400);
            return;
        }
        
        $result = $this->gameService->buyItem($playerId, $npcId, $itemCode, $quantity);
        
        if ($result['success']) {
            Response::json($result);
        } else {
            Response::error($result['message'], 400);
        }
    }

    /**
     * 出售物品
     */
    public function sellItem(int $playerId): void
    {
        $data = Request::json();
        $itemCode = $data['item_code'] ?? '';
        $quantity = (int) ($data['quantity'] ?? 1);
        
        if (empty($itemCode)) {
            Response::error('请指定物品', 400);
            return;
        }
        
        $result = $this->gameService->sellItem($playerId, $itemCode, $quantity);
        
        if ($result['success']) {
            Response::json($result);
        } else {
            Response::error($result['message'], 400);
        }
    }

    /**
     * 获取任务列表
     */
    public function getQuests(int $playerId): void
    {
        try {
            $result = $this->gameService->getQuests($playerId);
            Response::json($result);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 500);
        }
    }

    /**
     * 接受任务
     */
    public function acceptQuest(int $playerId): void
    {
        $data = Request::json();
        $questId = (int) ($data['quest_id'] ?? 0);
        
        if (!$questId) {
            Response::error('请指定任务', 400);
            return;
        }
        
        $result = $this->gameService->acceptQuest($playerId, $questId);
        
        if ($result['success']) {
            Response::json($result);
        } else {
            Response::error($result['message'], 400);
        }
    }

    /**
     * 完成任务
     */
    public function completeQuest(int $playerId): void
    {
        $data = Request::json();
        $questId = (int) ($data['quest_id'] ?? 0);
        
        if (!$questId) {
            Response::error('请指定任务', 400);
            return;
        }
        
        $result = $this->gameService->completeQuest($playerId, $questId);
        
        if ($result['success']) {
            Response::json($result);
        } else {
            Response::error($result['message'], 400);
        }
    }
}
