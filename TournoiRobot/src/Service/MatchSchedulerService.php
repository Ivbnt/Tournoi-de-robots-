<?php

namespace App\Service;

class MatchSchedulerService
{

    public function randomSwap($pair) {
        if (rand(0, 1) === 1) {
            return [$pair[1], $pair[0]];
        }
        return $pair;
    }

    public function generateMaxPairs(array $elements): array
    {
        $pairs = [];
        for ($i = 0; $i < count($elements); $i++) {
            for ($j = $i + 1; $j < count($elements); $j++) {
                $pairs[] = [$elements[$i], $elements[$j]];
            }
        }

        for ($k = 0; $k < count($pairs); $k++){
            $pairs[$k] = $this->randomSwap($pairs[$k]);
        }

        return $pairs;


    }

    public function generateMatchSchedule(array $pairs, string $startDate, string $startTime, int $dayEnd = 17): array
    {
        $schedule = [];
        $currentDate = $startDate;
        $currentTime = $startTime;

        foreach ($pairs as $pair) {
            [$hour, $minute] = explode(':', $currentTime);
            $hour = (int)$hour;

            if ($hour >= 12 && $hour < 14) {
                $schedule[$currentDate][] = ['pause' => true];
                $hour = 14;
                $currentTime = sprintf('%02d:%02d', $hour, $minute);
            }

            if ($hour + 1 > $dayEnd) {
                $currentDate = date('Y-m-d', strtotime($currentDate . ' +1 day'));
                $currentTime = '09:00';
                $hour = 9;
            }

            $endHour = $hour + 1;
            $endTime = sprintf('%02d:%02d', $endHour, $minute);

            $schedule[$currentDate][] = [
                'match' => $pair,
                'start_time' => $currentTime,
                'end_time' => $endTime,
            ];

            $currentTime = $endTime;
        }

        return $schedule;
    }
}