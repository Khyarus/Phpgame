<?php
namespace Storage;

class FileStorage {
    private string $path;
    public function __construct(string $path) { $this->path = $path; }

    public function save(array $data): void {
        file_put_contents($this->path, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function load(): ?array {
        if (!file_exists($this->path)) return null;
        return json_decode(file_get_contents($this->path), true);
    }
}
