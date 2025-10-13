<?php
namespace Engine;

final class Utils
{
    public static function luck(): int
    {
        // 1–10: define o "vento" do turno
        return mt_rand(1, 10);
    }

    /** Chance de crítico: sobe rápido com sorte */
    public static function critChance(int $luck): int
    {
        return min(90, 10 + $luck * 8);
    }

    /** Chance de errar: cai com sorte alta */
    public static function missChance(int $luck): int
    {
        return max(5, (11 - $luck) * 7);
    }

    public static function roll(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    public static function rollDamage(int $min, int $max, bool $isCrit = false): int
    {
        $base = mt_rand($min, $max);
        return $isCrit ? $base * 2 + 1 : $base;
    }

    public static function performAttack(string $actor, int $luck, int $min, int $max): array
    {
        $damage = 0;
        $log = [];

        // Quanto maior a sorte, menor a chance de errar
        if (self::roll(self::missChance($luck))) {
            $log[] = "😬 {$actor} errou o ataque!";
        } else {
            // Chance de crítico aumenta fortemente com sorte
            $crit = self::roll(self::critChance($luck));
            $damage = self::rollDamage($min, $max, $crit);
            $log[] = $crit
                ? "💥 {$actor} atacou no momento certo e causou um golpe devastador!"
                : "⚔️ {$actor} acertou o ataque.";
        }

        return [$damage, $log];
    }

    public static function applyDamage(int $hp, int $damage): int
    {
        return max(0, $hp - $damage);
    }

    /** Fuga mais estratégica: depende mais de sorte */
    public static function canFlee(int $luck): bool
    {
        return self::roll(min(95, 25 + $luck * 6));
    }
}
