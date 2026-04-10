<?php

namespace Tests;

use App\Services\CheckinService;
use App\Repositories\CheckinRepository;
use App\Repositories\PlayerRepository;

/**
 * 签到模块测试
 */
class CheckinTest extends TestCase
{
    private CheckinService $service;
    private CheckinRepository $checkinRepo;
    private PlayerRepository $playerRepo;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new CheckinService();
        $this->checkinRepo = new CheckinRepository();
        $this->playerRepo = new PlayerRepository();
    }

    /**
     * 测试获取签到状态
     */
    public function testGetCheckinStatus(): void
    {
        // 创建一个测试玩家
        $playerId = $this->createTestPlayer();
        
        $status = $this->service->getCheckinStatus($playerId);
        
        $this->assertArrayHasKey('has_checked_in_today', $status);
        $this->assertArrayHasKey('consecutive_days', $status);
        $this->assertArrayHasKey('today_reward_preview', $status);
        $this->assertArrayHasKey('monthly_checkins', $status);
        
        // 新玩家应该没有签到记录
        $this->assertFalse($status['has_checked_in_today']);
        $this->assertEquals(0, $status['consecutive_days']);
        
        // 清理
        $this->cleanupTestPlayer($playerId);
    }

    /**
     * 测试执行签到
     */
    public function testDoCheckin(): void
    {
        $playerId = $this->createTestPlayer();
        
        // 首次签到
        $result = $this->service->doCheckin($playerId);
        
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('consecutive_days', $result);
        $this->assertArrayHasKey('rewards', $result);
        $this->assertEquals(1, $result['consecutive_days']);
        
        // 检查今天是否已签到
        $status = $this->service->getCheckinStatus($playerId);
        $this->assertTrue($status['has_checked_in_today']);
        
        // 再次签到应该失败
        $result2 = $this->service->doCheckin($playerId);
        $this->assertFalse($result2['success']);
        
        // 清理
        $this->cleanupTestPlayer($playerId);
    }

    /**
     * 测试连续签到天数计算
     */
    public function testConsecutiveDays(): void
    {
        $playerId = $this->createTestPlayer();
        
        // 第一次签到
        $result1 = $this->service->doCheckin($playerId);
        $this->assertEquals(1, $result1['consecutive_days']);
        
        // 模拟昨天签到的记录（手动插入）
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $this->checkinRepo->createCheckin($playerId, $yesterday, 1, [
            'gold' => 100,
            'exp' => 50,
            'items' => []
        ]);
        
        // 清理今天的签到记录，模拟昨天签过今天没签
        $today = date('Y-m-d');
        \App\Core\Database::query(
            "DELETE FROM player_checkin WHERE player_id = ? AND checkin_date = ?",
            [$playerId, $today]
        );
        
        // 重新签到，应该算第2天
        $result2 = $this->service->doCheckin($playerId);
        $this->assertEquals(2, $result2['consecutive_days']);
        
        // 清理
        $this->cleanupTestPlayer($playerId);
    }

    /**
     * 测试签到奖励
     */
    public function testCheckinRewards(): void
    {
        $playerId = $this->createTestPlayer();
        
        $result = $this->service->doCheckin($playerId);
        
        $this->assertTrue($result['success']);
        $this->assertNotEmpty($result['rewards']);
        $this->assertArrayHasKey('reward_detail', $result);
        
        // 检查奖励详情
        $rewardDetail = $result['reward_detail'];
        $this->assertArrayHasKey('gold', $rewardDetail);
        $this->assertArrayHasKey('exp', $rewardDetail);
        $this->assertArrayHasKey('items', $rewardDetail);
        
        // 第1天应该有基础奖励
        $this->assertGreaterThan(0, $rewardDetail['gold']);
        
        // 清理
        $this->cleanupTestPlayer($playerId);
    }

    /**
     * 创建测试玩家
     */
    private function createTestPlayer(): int
    {
        $username = 'test_checkin_' . uniqid();
        return $this->playerRepo->create([
            'username' => $username,
            'password' => password_hash('test123', PASSWORD_DEFAULT),
            'nickname' => '测试签到玩家',
            'level' => 1,
            'exp' => 0,
            'attributes_json' => json_encode(['hp' => 100, 'max_hp' => 100, 'gold' => 0]),
            'inventory_json' => json_encode([]),
            'current_map_id' => 1
        ]);
    }

    /**
     * 清理测试玩家
     */
    private function cleanupTestPlayer(int $playerId): void
    {
        // 删除签到记录
        \App\Core\Database::query(
            "DELETE FROM player_checkin WHERE player_id = ?",
            [$playerId]
        );
        
        // 删除玩家
        $this->playerRepo->delete($playerId);
    }
}
