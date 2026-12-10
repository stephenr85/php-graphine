<?php

namespace Rushing\Graphine\Algorithms;

use InvalidArgumentException;

/**
 * Best-product reachability: how strongly each node is reached from a set of weighted seeds, within a hop
 * limit. A route's strength is its seed's score times every edge weight along it; a node keeps its
 * strongest route. This is "what's related to X, and how strongly" when relatedness decays multiplicatively
 * per step (a taxonomy level, a group membership, a pairing's direction).
 *
 * Input:
 *   - `array<string, float> $seeds` — the starting nodes and their scores.
 *   - `array<string, array<string, float>> $adjacency` — WEIGHTED DIRECTED SUCCESSORS:
 *     `$adjacency[$u][$v]` is the weight of the edge `u → v`, in [0, 1]. A missing key means no out-edges.
 *     This is the weighted form of the shared Algorithms convention (successor lists).
 *   - `int $maxHops` — the longest route considered, in edges; 0 returns the seeds alone.
 *
 * Output: `array<string, float>` — every node reached (seeds included) with its best score, seeds first in
 * input order, then in the order they were first reached.
 *
 * Weights are capped at 1 so a route can never gain by growing: a cycle never inflates a score, and the
 * relaxation can stop as soon as a round improves nothing. The hop limit is honoured exactly — a stronger
 * route longer than the limit never displaces a weaker one within it — by relaxing one hop per round from
 * the previous round's scores (Bellman-Ford, bounded).
 */
class BestProductReachability
{
    /**
     * @param  array<string, float>  $seeds  non-negative starting scores
     * @param  array<string, array<string, float>>  $adjacency
     * @return array<string, float>
     */
    public static function compute(array $seeds, array $adjacency, int $maxHops): array
    {
        foreach ($adjacency as $u => $successors) {
            foreach ($successors as $v => $weight) {
                if ($weight < 0 || $weight > 1) {
                    throw new InvalidArgumentException(sprintf('Edge %s → %s has weight %s; weights must be in [0, 1].', $u, $v, $weight));
                }
            }
        }

        foreach ($seeds as $node => $score) {
            if ($score < 0) {
                throw new InvalidArgumentException(sprintf('Seed %s has score %s; seed scores must be non-negative.', $node, $score));
            }
        }

        $best = array_map('floatval', $seeds);
        $frontier = $best;

        for ($hop = 0; $hop < $maxHops && $frontier !== []; $hop++) {
            $next = [];
            foreach ($frontier as $u => $score) {
                foreach ($adjacency[$u] ?? [] as $v => $weight) {
                    $candidate = $score * $weight;
                    if ($candidate > ($best[$v] ?? -1.0) && $candidate > ($next[$v] ?? -1.0)) {
                        $next[$v] = $candidate;
                    }
                }
            }

            // Only nodes this hop actually improved carry on; the rest already spread their best score.
            $frontier = [];
            foreach ($next as $v => $score) {
                if ($score > ($best[$v] ?? -1.0)) {
                    $best[$v] = $score;
                    $frontier[$v] = $score;
                }
            }
        }

        return $best;
    }
}
