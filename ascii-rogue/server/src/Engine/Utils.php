<?php
namespace Engine;

final class Utils
{
    /** 
     * Retorna um valor de sorte de 1 a 10.
     * Define o "vento" do turno.
     */
    public static function luck(): int
    {
        return mt_rand(1, 10);
    }

    /** 
     * Chance de crítico: sobe rápido com sorte.
     */
    public static function critChance(int $luck): int
    {
        return min(90, 10 + $luck * 8);
    }

    /** 
     * Chance de errar: cai com sorte alta.
     */
    public static function missChance(int $luck): int
    {
        return max(5, (11 - $luck) * 7);
    }

    /** 
     * Rola um teste percentual.
     * @param int $percent Percentual de sucesso (1–100)
     */
    public static function roll(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    /** 
     * Rola um dano base (min–max), duplicando em caso de crítico.
     */
    public static function rollDamage(int $min, int $max, bool $isCrit = false): int
    {
        $base = mt_rand($min, $max);
        return $isCrit ? ($base * 2 + 1) : $base;
    }

    /**
     * Executa um ataque com base na sorte e retorna [dano, log].
     */
    public static function performAttack(string $actor, int $luck, int $min, int $max): array
    {
        if (self::missed($luck)) {
            return [0, [self::msgMiss($actor)]];
        }

        $crit = self::rolledCrit($luck);
        $damage = self::rollDamage($min, $max, $crit);
        return [$damage, [self::msgHit($actor, $crit)]];
    }

    /** 
     * Aplica dano e garante que o HP nunca seja negativo.
     */
    public static function applyDamage(int $hp, int $damage): int
    {
        return max(0, $hp - $damage);
    }

    /** 
     * Determina se a fuga é bem-sucedida.
     * A chance aumenta com a sorte.
     */
    public static function canFlee(int $luck): bool
    {
        return self::roll(min(95, 25 + $luck * 6));
    }

    /* ===================================================
       🔹 Sub-funções privadas: para deixar o código maior limpo
       =================================================== */

    /** Verifica se o ataque errou (com base na sorte). */
    private static function missed(int $luck): bool
    {
        return self::roll(self::missChance($luck));
    }

    /** Verifica se ocorreu um crítico (com base na sorte). */
    private static function rolledCrit(int $luck): bool
    {
        return self::roll(self::critChance($luck));
    }

    /** Mensagem para ataque que errou. */
    private static function msgMiss(string $actor): string
    {
        return "😬 {$actor} errou o ataque!";
    }

    /** Mensagem para ataque que acertou ou crítico. */
    private static function msgHit(string $actor, bool $crit): string
    {
        return $crit
            ? "💥 {$actor} atacou no momento certo e causou um golpe devastador!"
            : "⚔️ {$actor} acertou o ataque.";
    }
}
