<?php
namespace Game;

final class Rng {
  private int $state;
  public function __construct(int $seed) {
    $this->state = $seed & 0xFFFFFFFF;
    if ($this->state === 0) $this->state = 0x92D68CA2;
  }
  public function nextInt(): int {
    $x = $this->state;
    $x ^= (($x << 13) & 0xFFFFFFFF);
    $x ^= (($x >> 17) & 0xFFFFFFFF);
    $x ^= (($x << 5) & 0xFFFFFFFF);
    $this->state = $x & 0xFFFFFFFF;
    return $this->state;
  }
  public function nextFloat(): float {
    return ($this->nextInt() & 0xFFFFFFFF) / 0xFFFFFFFF;
  }
  public function getState(): int { return $this->state; }
}
