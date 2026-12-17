<?php
/** One couple-seat record represents two people, not two separately usable tickets. */
final class SeatType
{
    public static function isCouple(?string $type): bool
    {
        return preg_match('/couple|double|loveseat|love seat|sweetbox|sweet box|pair|ghế\s*đôi|ghe\s*doi|^đôi$|^doi$/ui', trim((string)$type)) === 1;
    }
    public static function capacity(?string $type): int
    {
        return self::isCouple($type) ? 2 : 1;
    }
}
