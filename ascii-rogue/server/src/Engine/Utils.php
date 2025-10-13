<?php
namespace Engine;

final class Utils
{
    public static function luck(): int
    {
        return mt_rand(1, 10);
    }

    public static function critChance(int $luck): int
    {
        return min(100, $luck * 5);
    }

    public static function missChance(int $luck): int
    {
        return min(100, (11 - $luck) * 3);
    }

    public static function roll(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    public static function rollDamage(int $min, int $max, bool $isCrit = false): int
    {
        $base = mt_rand($min, $max);
        return $isCrit ? $base * 2 : $base;
    }

    public static function performAttack(string $actor, int $luck, int $min, int $max): array
    {
        $damage = 0;
        $log = [];

        if (self::roll(self::missChance($luck))) {
            $log[] = "😬 {$actor} errou o ataque!";
        } elseif (self::roll(self::critChance($luck))) {
            $damage = self::rollDamage($min, $max, true);
            $log[] = "💥 {$actor} acertou um golpe crítico!";
        } else {
            $damage = self::rollDamage($min, $max);
            $log[] = "⚔️ {$actor} acertou o ataque.";
        }

        return [$damage, $log];
    }

    public static function applyDamage(int $hp, int $damage): int
    {
        return max(0, $hp - $damage);
    }

    public static function log(string $msg): string
    {
        return sprintf("[%s] %s", date('H:i:s'), $msg);
    }

    public static function canFlee(int $luck): bool
    {
        return self::roll(min(100, $luck * 10));
    }
}
