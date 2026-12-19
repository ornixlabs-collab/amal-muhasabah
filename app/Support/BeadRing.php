<?php

namespace App\Support;

/**
 * Geometry for the tasbih-style progress ring: beads placed evenly on a
 * circle (first bead at twelve o'clock, going clockwise) that fill with
 * gold as the day's amal are done. Canvas has no arcs, so a ring of beads
 * stands in for a progress arc.
 */
final readonly class BeadRing
{
    public function __construct(
        public int $beads = 33,
        public float $diameter = 140,
        public float $beadSize = 8,
    ) {}

    /**
     * Top-left offset of each bead inside a diameter × diameter box.
     *
     * @return list<array{left: float, top: float}>
     */
    public function positions(): array
    {
        $centre = $this->diameter / 2;
        $radius = ($this->diameter - $this->beadSize) / 2;
        $half = $this->beadSize / 2;

        return array_map(function (int $index) use ($centre, $radius, $half): array {
            $angle = deg2rad(-90 + $index * 360 / $this->beads);

            return [
                'left' => round($centre + $radius * cos($angle) - $half, 1) + 0.0,
                'top' => round($centre + $radius * sin($angle) - $half, 1) + 0.0,
            ];
        }, range(0, $this->beads - 1));
    }

    /**
     * How many beads are gold for a 0..1 progress ratio. Any progress shows
     * at least one bead; the last bead only fills when the day is complete.
     */
    public function filledCount(float $ratio): int
    {
        if ($ratio <= 0) {
            return 0;
        }

        if ($ratio >= 1) {
            return $this->beads;
        }

        return max(1, min($this->beads - 1, (int) floor($ratio * $this->beads)));
    }
}
