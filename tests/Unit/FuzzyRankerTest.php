<?php

use App\Services\FuzzyRanker;

test('near and soon scores high, far and later scores low', function () {
    $ranker = new FuzzyRanker;

    expect($ranker->score(1, 25, 2))->toBe(90)   // near + soon
        ->and($ranker->score(25, 25, 45))->toBe(30); // far + later
});

test('closer is never worse than farther for the same date', function () {
    $ranker = new FuzzyRanker;

    expect($ranker->score(5, 25, 10))->toBeGreaterThanOrEqual($ranker->score(20, 25, 10));
});

test('memberships of each input add up to 1', function () {
    $ranker = new FuzzyRanker;

    foreach ([0, 0.3, 0.5, 0.65, 1] as $ratio) {
        expect(array_sum($ranker->fuzzifyDistance($ratio)))->toEqualWithDelta(1, 0.0001);
    }
    foreach ([0, 5, 14, 20, 60] as $days) {
        expect(array_sum($ranker->fuzzifyTime($days)))->toEqualWithDelta(1, 0.0001);
    }
});
