<?php

namespace App\Services;

/**
 * Fuzzy rule-based ranking (zero-order Sugeno).
 *
 * Inputs : distance ratio (distance / radius, 0..1) and days left until the event.
 * Steps  : 1) fuzzify each input into Near/Medium/Far and Soon/Upcoming/Later,
 *          2) fire the 9 rules (AND = min),
 *          3) defuzzify with a weighted average of the rule outputs.
 * Output : suitability score 0..100 (higher = better match).
 */
class FuzzyRanker
{
    // Crisp output level of each rule consequent.
    public const OUTPUT = ['high' => 90, 'good' => 75, 'medium' => 60, 'low' => 30];

    // Rule base: [distance set][time set] => output level.
    public const RULES = [
        'near' => ['soon' => 'high', 'upcoming' => 'high', 'later' => 'medium'],
        'medium' => ['soon' => 'good', 'upcoming' => 'medium', 'later' => 'low'],
        'far' => ['soon' => 'medium', 'upcoming' => 'low', 'later' => 'low'],
    ];

    public function score(float $distanceKm, int $radiusKm, float $daysLeft): int
    {
        $ratio = min(1, max(0, $distanceKm / max(1, $radiusKm)));

        $distance = $this->fuzzifyDistance($ratio);
        $time = $this->fuzzifyTime($daysLeft);

        $weightedSum = 0;
        $totalWeight = 0;

        foreach (self::RULES as $distanceSet => $row) {
            foreach ($row as $timeSet => $level) {
                $strength = min($distance[$distanceSet], $time[$timeSet]); // AND
                $weightedSum += $strength * self::OUTPUT[$level];
                $totalWeight += $strength;
            }
        }

        return $totalWeight > 0 ? (int) round($weightedSum / $totalWeight) : 0;
    }

    // Plain-words reason for the score: the strongest distance set and time set.
    // e.g. ['distance' => 'near', 'time' => 'soon']. Used by the "Why this match" line on the card.
    public function explain(float $distanceKm, int $radiusKm, float $daysLeft): array
    {
        $ratio = min(1, max(0, $distanceKm / max(1, $radiusKm)));
        $distance = $this->fuzzifyDistance($ratio);
        $time = $this->fuzzifyTime($daysLeft);

        return [
            'distance' => array_search(max($distance), $distance), // set with the highest membership
            'time' => array_search(max($time), $time),
        ];
    }

    // Distance ratio 0..1 -> membership in Near / Medium / Far.
    public function fuzzifyDistance(float $ratio): array
    {
        return [
            'near' => $this->falling($ratio, 0.0, 0.5),
            'medium' => $this->triangle($ratio, 0.0, 0.5, 1.0),
            'far' => $this->rising($ratio, 0.5, 1.0),
        ];
    }

    // Days left -> membership in Soon (<=3) / Upcoming (~14) / Later (>=30).
    public function fuzzifyTime(float $days): array
    {
        return [
            'soon' => $this->falling($days, 3, 14),
            'upcoming' => $this->triangle($days, 3, 14, 30),
            'later' => $this->rising($days, 14, 30),
        ];
    }

    // 1 up to $a, falls to 0 at $b.
    private function falling(float $x, float $a, float $b): float
    {
        return $x <= $a ? 1 : ($x >= $b ? 0 : ($b - $x) / ($b - $a));
    }

    // 0 up to $a, rises to 1 at $b.
    private function rising(float $x, float $a, float $b): float
    {
        return 1 - $this->falling($x, $a, $b);
    }

    // 0 at $a, peak 1 at $b, back to 0 at $c.
    private function triangle(float $x, float $a, float $b, float $c): float
    {
        if ($x <= $a || $x >= $c) {
            return 0;
        }

        return $x <= $b ? ($x - $a) / ($b - $a) : ($c - $x) / ($c - $b);
    }
}
