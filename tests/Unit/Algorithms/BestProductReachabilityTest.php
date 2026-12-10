<?php

use Rushing\Graphine\Algorithms\BestProductReachability;

it('scores each reachable node by the product of the weights along the way', function () {
    $scores = BestProductReachability::compute(['a' => 1.0], ['a' => ['b' => 0.9], 'b' => ['c' => 0.5]], 3);

    expect($scores)->toEqualWithDelta(['a' => 1.0, 'b' => 0.9, 'c' => 0.45], 1e-12);
});

it('keeps the best of several routes, not the first or the shortest', function () {
    $scores = BestProductReachability::compute(
        ['a' => 1.0],
        ['a' => ['c' => 0.3, 'b' => 0.9], 'b' => ['c' => 0.9]],
        3,
    );

    expect($scores['c'])->toEqualWithDelta(0.81, 1e-12);
});

it('stops at the hop limit', function () {
    $scores = BestProductReachability::compute(['a' => 1.0], ['a' => ['b' => 1.0], 'b' => ['c' => 1.0]], 1);

    expect($scores)->toBe(['a' => 1.0, 'b' => 1.0]);
});

it('takes the best route within the hop limit when a better one is longer', function () {
    $scores = BestProductReachability::compute(
        ['a' => 1.0],
        ['a' => ['c' => 0.2, 'b' => 1.0], 'b' => ['c' => 1.0]],
        1,
    );

    expect($scores['c'])->toEqualWithDelta(0.2, 1e-12);
});

it('starts each seed from its own score and keeps the better one where they meet', function () {
    $scores = BestProductReachability::compute(
        ['a' => 0.5, 'b' => 0.8],
        ['a' => ['c' => 1.0], 'b' => ['c' => 0.5]],
        2,
    );

    expect($scores)->toEqualWithDelta(['a' => 0.5, 'b' => 0.8, 'c' => 0.5], 1e-12);
});

it('terminates on cycles and never inflates a score by going round one', function () {
    $scores = BestProductReachability::compute(['a' => 1.0], ['a' => ['b' => 0.9], 'b' => ['a' => 0.9]], 10);

    expect($scores)->toEqualWithDelta(['a' => 1.0, 'b' => 0.9], 1e-12);
});

it('returns only the seeds for a zero hop limit and nothing for no seeds', function () {
    expect(BestProductReachability::compute(['a' => 1.0], ['a' => ['b' => 1.0]], 0))->toBe(['a' => 1.0])
        ->and(BestProductReachability::compute([], ['a' => ['b' => 1.0]], 3))->toBe([]);
});

it('rejects weights outside the unit interval', function () {
    BestProductReachability::compute(['a' => 1.0], ['a' => ['b' => 1.5]], 1);
})->throws(InvalidArgumentException::class);

it('rejects negative seed scores', function () {
    BestProductReachability::compute(['a' => -1.0], ['a' => ['b' => 0.5]], 3);
})->throws(InvalidArgumentException::class);
