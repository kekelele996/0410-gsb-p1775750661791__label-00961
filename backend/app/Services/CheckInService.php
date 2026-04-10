<?php

namespace App\Services;

use App\Repositories\CheckInConfigRepository;
use App\Repositories\PlayerCheckInRepository;
use App\Repositories\PlayerRepository;

class CheckInService
{
    private CheckInConfigRepository $configRepo;
    private PlayerCheckInRepository $playerCheckInRepo;
    private PlayerRepository $playerRepo;

    public function __construct()
    {
        $this->configRepo = new CheckInConfigRepository();
        $this->playerCheckInRepo = new PlayerCheckInRepository();
        $this->playerRepo = new PlayerRepository();
    }

    public function getCheckInStatus(int $playerId): array
    {
        $today = date('Y-m-d');
        $todayCheckedIn = $this->playerCheckInRepo->findByPlayerAndDate($playerId, $today);
        $continuousDays = $this->playerCheckInRepo->countContinuousDays($playerId);

        return [
            'today_checked_in' => !empty($todayCheckedIn),
            'continuous_days' => $continuousDays,
            'today_reward' => $this->getTodayReward($continuousDays + 1),
            'next_reward' => $this->getTodayReward($continuousDays + 2)
        ];
    }

    public function getMonthCalendar(int $playerId, string $yearMonth = null): array
    {
        if (!$yearMonth) {
            $yearMonth = date('Y-m');
        }

        $year = date('Y', strtotime($yearMonth));
        $month = date('m', strtotime($yearMonth));
        $daysInMonth = (int)date('t', strtotime("$year-$month-01"));

        $checkInRecords = $this->playerCheckInRepo->getMonthCheckInRecords($playerId, $yearMonth);
        $checkedInDates = array_column($checkInRecords, 'check_in_date');

        $allConfig = $this->configRepo->findAll();

        $calendar = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = sprintf('%s-%02d', $yearMonth, $day);
            $configDay = (($day - 1) % count($allConfig)) + 1;
            $dayConfig = $this->configRepo->findByDay($configDay);

            $calendar[] = [
                'day' => $day,
                'date' => $date,
                'checked_in' => in_array($date, $checkedInDates),
                'reward' => $dayConfig
            ];
        }

        return $calendar;
    }

    public function doCheckIn(int $playerId): array
    {
        $today = date('Y-m-d');

        $existing = $this->playerCheckInRepo->findByPlayerAndDate($playerId, $today);
        if ($existing) {
            return [
                'success' => false,
                'message' => '今日已经签到过了',
                'data' => null
            ];
        }

        $continuousDays = $this->playerCheckInRepo->countContinuousDays($playerId);
        $newContinuousDays = $continuousDays + 1;

        $reward = $this->getTodayReward($newContinuousDays);
        if (!$reward) {
            return [
                'success' => false,
                'message' => '未找到今日奖励配置',
                'data' => null
            ];
        }

        $this->grantReward($playerId, $reward);

        $this->playerCheckInRepo->createRecord($playerId, $today, $newContinuousDays, $reward);

        return [
            'success' => true,
            'message' => '签到成功',
            'data' => [
                'continuous_days' => $newContinuousDays,
                'reward' => $reward
            ]
        ];
    }

    private function getTodayReward(int $continuousDay): ?array
    {
        $allConfig = $this->configRepo->findAll();
        if (empty($allConfig)) {
            return null;
        }

        $configDay = (($continuousDay - 1) % count($allConfig)) + 1;
        return $this->configRepo->findByDay($configDay);
    }

    private function grantReward(int $playerId, array $reward): void
    {
        $player = $this->playerRepo->find($playerId);
        if (!$player) {
            return;
        }

        switch ($reward['reward_type']) {
            case 'gold':
                $attributes = json_decode($player['attributes_json'] ?? '{}', true);
                $attributes['gold'] = ($attributes['gold'] ?? 0) + $reward['reward_amount'];
                $this->playerRepo->update($playerId, [
                    'attributes_json' => json_encode($attributes, JSON_UNESCAPED_UNICODE)
                ]);
                break;

            case 'exp':
                $newExp = $player['exp'] + $reward['reward_amount'];
                $this->playerRepo->update($playerId, [
                    'exp' => $newExp
                ]);
                break;

            case 'item':
                if (!empty($reward['reward_id'])) {
                    $playerService = new PlayerService();
                    $playerService->giftItem($playerId, (int) $reward['reward_id'], (int) $reward['reward_amount']);
                }
                break;
        }
    }
}
