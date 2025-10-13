<?php
namespace Engine;

class GameResponse
{
    private array $data = ['ok' => true, 'full_state' => []];

    public static function ok(): self
    {
        return new self();
    }

    public static function error(string $message): self
    {
        $r = new self();
        $r->data = ['ok' => false, 'error' => $message];
        return $r;
    }

    public function saveId(string $id): self
    {
        $this->data['save_id'] = $id;
        return $this;
    }

    public function fullState(array $state): self
    {
        $this->data['full_state'] = $state;
        return $this;
    }

    public function toArray(): array
    {
        return $this->data;
    }
}
