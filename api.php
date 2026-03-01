<?php
session_start();

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$gameId = $_GET['game_id'] ?? $_POST['game_id'] ?? '';

if ($action === 'image') {
    header('Content-Type: image/png');
} else {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
}

if ($action === 'check') {
    echo json_encode([
        'php_version' => PHP_VERSION,
        'gd' => extension_loaded('gd'),
        'session' => session_status() !== PHP_SESSION_DISABLED
    ]);
    exit;
}

if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
    echo json_encode(['gameStatus' => 'error_gd']);
    exit;
}

class CatchTheCatAPI {
    private $width = 11;
    private $height = 11;
    private $catPos;
    private $walls = [];
    private $gameStatus = 'playing';

    public function __construct($gameId = null) {
        if ($gameId && isset($_SESSION['games'][$gameId])) {
            $g = $_SESSION['games'][$gameId];
            $this->width = $g['width'] ?? 11;
            $this->height = $g['height'] ?? 11;
            $this->catPos = $g['catPos'];
            $this->walls = $g['walls'];
            $this->gameStatus = $g['gameStatus'];
        } else {
            $this->catPos = ['x' => 5, 'y' => 5];
        }
    }

    private function getNeighbors($x, $y) {
        if ($y % 2 === 0) {
            $offsets = [[-1, -1], [0, -1], [-1, 0], [1, 0], [-1, 1], [0, 1]];
        } else {
            $offsets = [[0, -1], [1, -1], [-1, 0], [1, 0], [0, 1], [1, 1]];
        }
        $neighbors = [];
        foreach ($offsets as [$dx, $dy]) {
            $nx = $x + $dx;
            $ny = $y + $dy;
            if ($nx >= 0 && $nx < $this->width && $ny >= 0 && $ny < $this->height) {
                $neighbors[] = ['x' => $nx, 'y' => $ny];
            }
        }
        return $neighbors;
    }

    private function isWall($x, $y) {
        foreach ($this->walls as $w) {
            if ($w['x'] === $x && $w['y'] === $y) return true;
        }
        return false;
    }

    private function isOnEdge($x, $y) {
        return $x === 0 || $x === $this->width - 1 || $y === 0 || $y === $this->height - 1;
    }

    private function bfsFindPath() {
        $queue = [[$this->catPos]];
        $visited = [$this->catPos['y'] . ',' . $this->catPos['x'] => true];
        while ($queue) {
            $path = array_shift($queue);
            $current = end($path);
            if ($this->isOnEdge($current['x'], $current['y'])) return $path;
            foreach ($this->getNeighbors($current['x'], $current['y']) as $n) {
                $key = $n['y'] . ',' . $n['x'];
                if (!isset($visited[$key]) && !$this->isWall($n['x'], $n['y'])) {
                    $visited[$key] = true;
                    $newPath = $path;
                    $newPath[] = $n;
                    $queue[] = $newPath;
                }
            }
        }
        return null;
    }

    private function moveCat() {
        $path = $this->bfsFindPath();
        if ($path && count($path) > 1) {
            $this->catPos = $path[1];
            if ($this->isOnEdge($this->catPos['x'], $this->catPos['y'])) {
                $this->gameStatus = 'lose';
            }
        } else {
            $this->gameStatus = 'win';
        }
    }

    public function init($width = 11, $height = 11, $wallsCount = 6) {
        $this->width = max(5, min(20, $width));
        $this->height = max(5, min(20, $height));
        $cx = intdiv($this->width, 2);
        $cy = intdiv($this->height, 2);
        $this->catPos = ['x' => rand(max(1, $cx - 2), min($this->width - 2, $cx + 2)), 'y' => rand(max(1, $cy - 2), min($this->height - 2, $cy + 2))];
        $this->walls = [];
        $this->gameStatus = 'playing';
        $placed = 0;
        while ($placed < $wallsCount) {
            $x = rand(0, $this->width - 1);
            $y = rand(0, $this->height - 1);
            if (!($x === $this->catPos['x'] && $y === $this->catPos['y']) && !$this->isWall($x, $y)) {
                $this->walls[] = ['x' => $x, 'y' => $y];
                $placed++;
            }
        }
        return $this->getState();
    }

    public function click($x, $y) {
        if ($this->gameStatus !== 'playing') {
            $this->gameStatus = 'error_gameover';
            return $this->getState();
        }
        if ($x < 0 || $x >= $this->width || $y < 0 || $y >= $this->height) {
            $this->gameStatus = 'error_invalid';
            return $this->getState();
        }
        if ($x === $this->catPos['x'] && $y === $this->catPos['y']) {
            $this->gameStatus = 'error_cat';
            return $this->getState();
        }
        if ($this->isWall($x, $y)) {
            $this->gameStatus = 'error_wall';
            return $this->getState();
        }
        
        $this->walls[] = ['x' => $x, 'y' => $y];
        $this->moveCat();
        return $this->getState();
    }

    public function getState() {
        $grid = [];
        for ($y = 0; $y < $this->height; $y++) {
            for ($x = 0; $x < $this->width; $x++) {
                $idx = $y * $this->width + $x;
                $type = 'empty';
                if ($x === $this->catPos['x'] && $y === $this->catPos['y']) $type = 'cat';
                elseif ($this->isWall($x, $y)) $type = 'wall';
                $grid[] = ['index' => $idx, 'x' => $x, 'y' => $y, 'type' => $type];
            }
        }
        $catIdx = $this->catPos['y'] * $this->width + $this->catPos['x'];
        return [
            'gameStatus' => $this->gameStatus,
            'width' => $this->width,
            'height' => $this->height,
            'cat' => ['index' => $catIdx, 'x' => $this->catPos['x'], 'y' => $this->catPos['y']],
            'walls' => array_map(fn($w) => ['index' => $w['y'] * $this->width + $w['x'], 'x' => $w['x'], 'y' => $w['y']], $this->walls),
            'grid' => $grid
        ];
    }

    public function getWidth() {
        return $this->width;
    }

    public function getHeight() {
        return $this->height;
    }

    public function saveGame($gameId) {
        $_SESSION['games'][$gameId] = [
            'width' => $this->width,
            'height' => $this->height,
            'catPos' => $this->catPos,
            'walls' => $this->walls,
            'gameStatus' => $this->gameStatus
        ];
    }

    public function outputImage() {
        $r = 30;
        $hexW = $r * sqrt(3);
        $hexH = $r * 2;
        $imgW = (int)($this->width * $hexW + $hexW / 2 + 60);
        $imgH = (int)($this->height * $hexH * 0.75 + $hexH / 4 + 40);
        
        $img = imagecreatetruecolor($imgW, $imgH);
        $bg = imagecolorallocate($img, 240, 240, 240);
        $empty = imagecolorallocate($img, 255, 255, 255);
        $wall = imagecolorallocate($img, 100, 100, 100);
        $cat = imagecolorallocate($img, 255, 165, 0);
        $border = imagecolorallocate($img, 180, 180, 180);
        $text = imagecolorallocate($img, 80, 80, 80);
        
        imagefill($img, 0, 0, $bg);
        
        $fontW = imagefontwidth(2);
        $fontH = imagefontheight(2);
        
        for ($y = 0; $y < $this->height; $y++) {
            for ($x = 0; $x < $this->width; $x++) {
                $ox = ($y % 2 === 1) ? $hexW / 2 : 0;
                $cx = $x * $hexW + $hexW / 2 + $ox + 30;
                $cy = $y * $hexH * 0.75 + $r + 20;
                
                $isCat = ($x === $this->catPos['x'] && $y === $this->catPos['y']);
                $isWall = $this->isWall($x, $y);
                $fill = $isCat ? $cat : ($isWall ? $wall : $empty);
                
                $pts = [];
                for ($i = 0; $i < 6; $i++) {
                    $a = deg2rad(60 * $i - 30);
                    $pts[] = $cx + ($r - 2) * cos($a);
                    $pts[] = $cy + ($r - 2) * sin($a);
                }
                imagefilledpolygon($img, $pts, 6, $fill);
                imagepolygon($img, $pts, 6, $border);
                
                $idx = $y * $this->width + $x;
                $idxStr = (string)$idx;
                $txtW = $fontW * strlen($idxStr);
                $txtX = $cx - $txtW / 2;
                $txtY = $cy - $fontH / 2;
                
                if ($isCat) {
                    $this->drawCat($img, $cx, $cy, 12);
                    imagestring($img, 1, $cx - imagefontwidth(1) * strlen($idxStr) / 2, $cy + 14, $idxStr, $text);
                } else {
                    imagestring($img, 2, $txtX, $txtY, $idxStr, $text);
                }
            }
        }
        
        imagepng($img);
        imagedestroy($img);
    }

    private function drawCat($img, $cx, $cy, $s) {
        $black = imagecolorallocate($img, 50, 50, 50);
        $white = imagecolorallocate($img, 255, 255, 255);
        $pink = imagecolorallocate($img, 255, 182, 193);
        
        imagefilledpolygon($img, [$cx - $s * 0.7, $cy - $s * 0.3, $cx - $s * 0.4, $cy - $s * 0.9, $cx - $s * 0.1, $cy - $s * 0.3], 3, $black);
        imagefilledpolygon($img, [$cx + $s * 0.1, $cy - $s * 0.3, $cx + $s * 0.4, $cy - $s * 0.9, $cx + $s * 0.7, $cy - $s * 0.3], 3, $black);
        imagefilledellipse($img, $cx, $cy, $s * 1.4, $s * 1.2, $black);
        imagefilledellipse($img, $cx - $s * 0.25, $cy - $s * 0.1, $s * 0.35, $s * 0.4, $white);
        imagefilledellipse($img, $cx + $s * 0.25, $cy - $s * 0.1, $s * 0.35, $s * 0.4, $white);
        imagefilledellipse($img, $cx - $s * 0.25, $cy - $s * 0.05, $s * 0.15, $s * 0.25, $black);
        imagefilledellipse($img, $cx + $s * 0.25, $cy - $s * 0.05, $s * 0.15, $s * 0.25, $black);
        imagefilledellipse($img, $cx, $cy + $s * 0.15, $s * 0.2, $s * 0.15, $pink);
        imageline($img, $cx - $s * 0.5, $cy, $cx - $s * 0.9, $cy - $s * 0.2, $black);
        imageline($img, $cx - $s * 0.5, $cy + $s * 0.1, $cx - $s * 0.9, $cy + $s * 0.1, $black);
        imageline($img, $cx + $s * 0.5, $cy, $cx + $s * 0.9, $cy - $s * 0.2, $black);
        imageline($img, $cx + $s * 0.5, $cy + $s * 0.1, $cx + $s * 0.9, $cy + $s * 0.1, $black);
    }
}

function generateGameId() {
    return bin2hex(random_bytes(8));
}

if (!isset($_SESSION['games'])) {
    $_SESSION['games'] = [];
}

switch ($action) {
    case 'init':
        $id = $gameId ?: generateGameId();
        $api = new CatchTheCatAPI();
        $width = intval($_GET['width'] ?? $_POST['width'] ?? 11);
        $height = intval($_GET['height'] ?? $_POST['height'] ?? 11);
        $walls = intval($_GET['walls'] ?? $_POST['walls'] ?? 6);
        $result = $api->init($width, $height, $walls);
        $api->saveGame($id);
        $result['game_id'] = $id;
        echo json_encode($result);
        break;
    case 'click':
        if (!$gameId || !isset($_SESSION['games'][$gameId])) {
            echo json_encode(['gameStatus' => 'error_nogame']);
            break;
        }
        $api = new CatchTheCatAPI($gameId);
        $idx = intval($_GET['index'] ?? $_POST['index'] ?? -1);
        $maxIdx = $api->getWidth() * $api->getHeight();
        if ($idx >= 0 && $idx < $maxIdx) {
            $x = $idx % $api->getWidth();
            $y = intdiv($idx, $api->getWidth());
        } else {
            $x = intval($_GET['x'] ?? $_POST['x'] ?? -1);
            $y = intval($_GET['y'] ?? $_POST['y'] ?? -1);
        }
        $result = $api->click($x, $y);
        $api->saveGame($gameId);
        $result['game_id'] = $gameId;
        echo json_encode($result);
        break;
    case 'state':
        if (!$gameId || !isset($_SESSION['games'][$gameId])) {
            echo json_encode(['gameStatus' => 'error_nogame']);
            break;
        }
        $api = new CatchTheCatAPI($gameId);
        $result = $api->getState();
        $result['game_id'] = $gameId;
        echo json_encode($result);
        break;
    case 'reset':
        if ($gameId && isset($_SESSION['games'][$gameId])) {
            unset($_SESSION['games'][$gameId]);
        }
        $id = $gameId ?: generateGameId();
        $api = new CatchTheCatAPI();
        $width = intval($_GET['width'] ?? $_POST['width'] ?? 11);
        $height = intval($_GET['height'] ?? $_POST['height'] ?? 11);
        $walls = intval($_GET['walls'] ?? $_POST['walls'] ?? 6);
        $result = $api->init($width, $height, $walls);
        $api->saveGame($id);
        $result['game_id'] = $id;
        echo json_encode($result);
        break;
    case 'image':
        if (!$gameId || !isset($_SESSION['games'][$gameId])) {
            $img = imagecreatetruecolor(200, 50);
            $bg = imagecolorallocate($img, 255, 255, 255);
            $text = imagecolorallocate($img, 0, 0, 0);
            imagefill($img, 0, 0, $bg);
            imagestring($img, 3, 10, 18, 'game_id not found', $text);
            imagepng($img);
            imagedestroy($img);
            break;
        }
        $api = new CatchTheCatAPI($gameId);
        $api->outputImage();
        break;
    default:
        echo json_encode([
            'gameStatus' => 'help',
            'actions' => ['init', 'click', 'state', 'reset', 'image', 'check'],
            'usage' => [
                'init' => '?action=init&width=11&height=11&walls=6',
                'click' => '?action=click&game_id=xxx&index=0-N',
                'state' => '?action=state&game_id=xxx',
                'reset' => '?action=reset&width=11&height=11&walls=6&game_id=xxx',
                'image' => '?action=image&game_id=xxx'
            ],
            'constraints' => ['width: 5-20', 'height: 5-20'],
            'gameStatus_values' => [
                'playing' => 'Game in progress',
                'win' => 'Player wins - cat trapped',
                'lose' => 'Cat escaped',
                'error_nogame' => 'game_id required',
                'error_invalid' => 'Invalid coordinates',
                'error_cat' => 'Cannot click on cat',
                'error_wall' => 'Wall already exists',
                'error_gameover' => 'Game already ended'
            ]
        ]);
}
