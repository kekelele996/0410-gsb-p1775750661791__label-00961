<?php

namespace App\Services;

use App\Repositories\CheckInRepository;
use App\Repositories\PlayerRepository;
use App\Repositories\ItemRepository;

class CheckInService
{
    private CheckInRepository $repo;
    private PlayerRepository $playerRepo;

    public function __construct()
    {
        $this->repo = new CheckInRepository();
        $this->playerRepo = new PlayerRepository();
    }

    public function getTodayStatus(int $playerId): array
    {
        $today = date('Y-m-d');
        $todayCheckIn = $this->repo->findByPlayerAndDate($playerId, $today);

        $lastCheckIn = $this->repo->getLastCheckIn($playerId);
        $consecutiveDays = $lastCheckIn ? $this->calculateConsecutiveDays($lastCheckIn) : 0;

        $dayOfMonth = (int)date('j');
        $todayReward = $this->getRewardForDay($dayOfMonth);

        return [
            'checked_in_today' => !empty($todayCheckIn),
            'consecutive_days' => $consecutiveDays,
            'today_reward' => $todayReward,
            'check_in_data' => $todayCheckIn
        ];
    }

    public function doCheckIn(int $playerId): array
    {
        $today = date('Y-m-d');
        $existing = $this->repo->findByPlayerAndDate($playerId, $today);

        if ($existing) {
            return [
                'success' => false,
                'message' => '今日已经签到过了',
                'rewards' => json_decode($existing['rewards_json'] ?? '{}', true)
            ];
        }

        $lastCheckIn = $this->repo->getLastCheckIn($playerId);
        $consecutiveDays = $this->calculateConsecutiveDays($lastCheckIn) + 1;

        $dayOfMonth = (int)date('j');
        $rewards = $this->calculateRewards($dayOfMonth, $consecutiveDays);

        $player = $this->playerRepo->find($playerId);
        $this->applyRewards($player, $rewards);

        $this->repo->create([
            'player_id' => $playerId,
            'check_in_date' => $today,
            'consecutive_days' => $consecutiveDays,
            'rewards_json' => json_encode($rewards, JSON_UNESCAPED_UNICODE)
        ]);

        return [
            'success' => true,
            'message' => '签到成功',
            'consecutive_days' => $consecutiveDays,
            'rewards' => $rewards
        ];
    }

    public function getMonthCalendar(int $playerId, ?int $year = null, ?int $month = null): array
    {
        if (!$year) {
            $year = (int)date('Y');
        }
        if (!$month) {
            $month = (int)date('m');
        }

        $checkIns = $this->repo->getMonthCheckIns($playerId, $year, $month);
        $checkInMap = [];
        
        foreach ($checkIns as $checkIn) {
            $day = (int)substr($checkIn['check_in_date'], 8, 2);
            $checkInMap[$day] = $checkIn;
        }

        $daysInMonth = (int)date('t', strtotime(sprintf('%d-%02d-01', $year, $month)));
        $calendar = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $calendar[$day] = [
                'day' => $day,
                'checked_in' => isset($checkInMap[$day]),
                'reward' => $this->getRewardForDay($day),
                'check_in_data' => $checkInMap[$day] ?? null
            ];
        }

        return [
            'year' => $year,
            'month' => $month,
            'days_in_month' => $daysInMonth,
            'calendar' => $calendar
        ];
    }

    private function calculateConsecutiveDays(array $lastCheckIn): int
    {
        $lastDate = $lastCheckIn['check_in_date'];
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        if ($lastDate === $yesterday || $lastDate === date('Y-m-d')) {
            return (int)$lastCheckIn['consecutive_days'];
        }

        return 0;
    }

    private function getRewardForDay(int $day): array
    {
        $config = $this->repo->getRewardConfig('daily', $day);
        if (!$config) {
            return ['gold' => 100, 'exp' => 50];
        }
        return json_decode($config['rewards_json'] ?? '{}', true);
    }

    private function calculateRewards(int $dayOfMonth, int $consecutiveDays): array
    {
        $dailyReward = $this->getRewardForDay($dayOfMonth);
        $rewards = $dailyReward;

        $extraReward = $this->repo->getRewardConfig('consecutive', $consecutiveDays);
        if ($extraReward) {
            $extra = json_decode($extraReward['rewards_json'], true);
            foreach ($extra as $key => $value) {
                if ($key === 'items') {
                    if (!isset($rewards['items'])) {
                        $rewards['items'] = [];
                    }
                    $rewards['items'] = array_merge($rewards['items'], $value);
                } else {
                    $rewards[$key] = ($rewards[$key] ?? 0) + $value;
                }
            }
        }

        return $rewards;
    }

    private function applyRewards(array $player, array $rewards): void
    {
        $playerId = $player['id'];
        $attributes = json_decode($player['attributes_json'] ?? '{}', true);

        if (isset($rewards['gold'])) {
            $attributes['gold'] = ($attributes['gold'] ?? 0) + $rewards['gold'];
        }
        if (isset($rewards['exp'])) {
            $newExp = $player['exp'] + $rewards['exp'];
            $this->playerRepo->update($playerId, ['exp' => $newExp]);
        }

        if (isset($rewards['hp'])) {
            $attributes['hp'] = min(
                ($attributes['hp'] ?? 0) + $rewards['hp'],
                $attributes['max_hp'] ?? 100
            );
        }
        if (isset($rewards['mp'])) {
            $attributes['mp'] = min(
                ($attributes['mp'] ?? 0) + $rewards['mp'],
                $attributes['max_mp'] ?? 50
            );
        }

        $this->playerRepo->update($playerId, [
            'attributes_json' => json_encode($attributes, JSON_UNESCAPED_UNICODE)
        ]);

        if (!empty($rewards['items']) && is_array($rewards['items'])) {
            $itemRepo = new ItemRepository();
            $inventory = json_decode($player['inventory_json'] ?? '[]', true);

            foreach ($rewards['items'] as $rewardItem) {
                $itemCode = $rewardItem['code'];
                $count = $rewardItem['count'] ?? 1;

                $item = $itemRepo->findByCode($itemCode);
                if ($item) {
                    $found = false;
                    foreach ($inventory as &$invItem) {
                        if ($invItem['code'] === $itemCode) {
                            $invItem['quantity'] += $count;
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $inventory[] = [
                            'item_id' => $item['id'],
                            'code' => $item['code'],
                            'name' => $item['name'],
                            'quantity' => $count
                        ];
                    }
                }
            }

            $this->playerRepo->update($playerId, [
                'inventory_json' => json_encode($inventory, JSON_UNESCAPED_UNICODE)
            ]);
        }
    }
}
