<?php
namespace Engine;

class MapGenerator
{
    public static function generate(int $seed, int $width = 1000, int $height = 1000): string
    {
        mt_srand($seed);

        $map = array_map(function ($y) use ($width, $height) {
            $row = '';
            for ($x = 0; $x < $width; $x++) {
                $isBorder = $x === 0 || $y === 0 || $x === $width - 1 || $y === $height - 1;
                $tile = $isBorder ? '#' : (mt_rand(0, 99) < 15 ? '#' : '.');
                $row .= $tile;
            }
            return $row;
        }, range(0, $height - 1));

        return implode("\n", $map);
    }

    public static function extractView(string $map, int $px, int $py, int $w, int $h): string
    {
        $rows = explode("\n", $map);
        $halfW = intdiv($w, 2);
        $halfH = intdiv($h, 2);

        $view = [];
        for ($y = $py - $halfH; $y <= $py + $halfH; $y++) {
            $view[] = self::sliceRow($rows, $y, $px, $halfW);
        }

        return implode("\n", $view);
    }

    public static function renderVisibleMap(array $state): string
    {
        $mapRows = explode("\n", $state["map"]);
        $px = $state["player"]["x"];
        $py = $state["player"]["y"];

        $viewW = 15;
        $viewH = 15;
        $halfW = intdiv($viewW, 2);
        $halfH = intdiv($viewH, 2);

        $view = [];
        for ($y = $py - $halfH; $y <= $py + $halfH; $y++) {
            $view[] = self::sliceRow($mapRows, $y, $px, $halfW);
        }

        self::overlayEntities($view, $state["enemies"], 'R', $px, $py, $viewW, $viewH);
        self::overlayEntities($view, $state["powerups"], 'G', $px, $py, $viewW, $viewH);

        return implode("\n", $view);
    }

    public static function spawnEntities(array $state): array
    {
        $state = self::trySpawn($state, 3, 'enemies', '👾 Um inimigo surgiu!');
        $state = self::trySpawn($state, 2, 'powerups', '💎 Um brilho dourado aparece...');
        return $state;
    }

    /** ========== helpers privados ========== */

    private static function sliceRow(array $rows, int $y, int $px, int $halfW): string
    {
        $row = $rows[$y] ?? '';
        $slice = '';
        for ($x = $px - $halfW; $x <= $px + $halfW; $x++) {
            $slice .= $row[$x] ?? '#';
        }
        return $slice;
    }

    private static function overlayEntities(array &$view, array $entities, string $symbol, int $px, int $py, int $vw, int $vh): void
    {
        $halfW = intdiv($vw, 2);
        $halfH = intdiv($vh, 2);

        foreach ($entities as $e) {
            $vy = $e["y"] - ($py - $halfH);
            $vx = $e["x"] - ($px - $halfW);
            if ($vy >= 0 && $vy < $vh && $vx >= 0 && $vx < $vw) {
                $view[$vy][$vx] = $symbol;
            }
        }
    }

    private static function trySpawn(array $state, int $chancePercent, string $type, string $message): array
    {
        if (!Utils::roll($chancePercent)) return $state;

        $px = $state["player"]["x"];
        $py = $state["player"]["y"];
        $mapRows = explode("\n", $state["map"]);

        for ($i = 0; $i < 20; $i++) {
            $x = $px + mt_rand(-7, 7);
            $y = $py + mt_rand(-7, 7);
            if (($mapRows[$y][$x] ?? "#") === ".") {
                $state[$type][] = ["x" => $x, "y" => $y];
                $state["log"][] = $message;
                break;
            }
        }

        return $state;
    }
}
