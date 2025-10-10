<?php
namespace Game;

final class Engine {
  public static function newGame(string $saveId, int $seed): array {
    $rng = new Rng($seed);
    // Mapa inicial bobo: retângulo com paredes
    $width = 80; $height = 25;
    $tiles = array_fill(0, $height, str_repeat('.', $width));
    $tiles[0] = str_repeat('#', $width);
    $tiles[$height-1] = str_repeat('#', $width);
    // colunas laterais
    for ($y=1;$y<$height-1;$y++){
      $row = str_split($tiles[$y]);
      $row[0] = '#'; $row[$width-1] = '#';
      $tiles[$y] = implode('', $row);
    }
    return [
      'seed' => $seed,
      'state_version' => 0,
      'player' => ['x'=>2, 'y'=>2, 'hp'=>10],
      'map' => ['width'=>$width,'height'=>$height,'tiles'=>implode("\n",$tiles)],
      'items' => [],
      'log' => ['New run started.']
    ];
  }

  public static function applyTurn(array $state, array $actions): array {
    $rng = new Rng($state['seed']);
    // avança RNG state_version vezes p/ manter determinismo simples
    for ($i=0; $i<$state['state_version']; $i++) { $rng->nextInt(); }

    $player = $state['player'];
    $map = $state['map'];
    $tiles = explode("\n", $map['tiles']);
    foreach ($actions as $a) {
      switch ($a['type'] ?? '') {
        case 'MOVE':
          $nx = $player['x'] + (int)($a['dx'] ?? 0);
          $ny = $player['y'] + (int)($a['dy'] ?? 0);
          if ($nx>=0 && $ny>=0 && $ny<$map['height'] && $nx<$map['width']) {
            if ($tiles[$ny][$nx] !== '#') {
              $player['x'] = $nx; $player['y'] = $ny;
            }
          }
          break;
        case 'WAIT':
          // chance boba de evento
          if ($rng->nextFloat() < 0.05) {
            $state['log'][] = 'You hear distant clangs.';
          }
          break;
      }
      $state['state_version']++;
    }
    $state['player'] = $player;
    return $state;
  }
}
