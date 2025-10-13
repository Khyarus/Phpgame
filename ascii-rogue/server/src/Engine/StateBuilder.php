<?php
namespace Engine;

class StateBuilder
{
    private array $state = [];

    public static function from(array $base = []): self
    {
        $s = new self();
        $s->state = $base;
        return $s;
    }

    public function player(int $x, int $y, int $hp): self
    {
        $this->state['player'] = compact('x', 'y', 'hp');
        return $this;
    }

    public function map(string $map): self
    {
        $this->state['map'] = $map;
        return $this;
    }

    public function version(int $version): self
    {
        $this->state['state_version'] = $version;
        return $this;
    }

    public function log(array|string $log): self
    {
        $this->state['log'] = is_array($log) ? $log : [$log];
        return $this;
    }

    public function meta(array $extra): self
    {
        $this->state = array_merge($this->state, $extra);
        return $this;
    }

    public function build(): array
    {
        return $this->state;
    }
}
