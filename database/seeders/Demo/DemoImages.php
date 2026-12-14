<?php

namespace Database\Seeders\Demo;

use Imagick;
use ImagickDraw;
use ImagickPixel;

/**
 * Draws the pictures of the demo collection (release 4.1, ticket 01): cover images
 * showing a simple garment or object cut from a generated fabric, and SVG motifs for
 * plotting. Everything is made here, so no real product photo enters the repo.
 *
 * Shapes are given in a 100 × 100 grid that is stretched over the 3:4 cover.
 */
final class DemoImages
{
    public const WIDTH = 900;

    public const HEIGHT = 1200;

    /**
     * A cover as JPEG: a shape cut from a fabric, with a soft shadow, on a calm background.
     *
     * @param  list<string>  $palette  fabric colours, the first is the ground
     */
    public static function cover(string $shape, string $fabric, array $palette, string $background): string
    {
        $mask = self::silhouette($shape, '#ffffff');
        $cut = self::fabric($fabric, $palette);
        $cut->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);
        $cut->compositeImage($mask, Imagick::COMPOSITE_DSTIN, 0, 0);

        $cover = self::background($background);
        $shadow = self::silhouette($shape, 'rgba(46, 36, 24, 0.35)');
        // Blurred small and scaled up again: the same soft shadow at a fraction of the time.
        $shadow->scaleImage(intdiv(self::WIDTH, 6), intdiv(self::HEIGHT, 6));
        $shadow->blurImage(0, 4);
        $shadow->resizeImage(self::WIDTH, self::HEIGHT, Imagick::FILTER_TRIANGLE, 1);
        $cover->compositeImage($shadow, Imagick::COMPOSITE_OVER, 14, 22);

        $cover->compositeImage($cut, Imagick::COMPOSITE_OVER, 0, 0);
        self::decorate($cover, $shape);

        $cover->setImageFormat('jpeg');
        $cover->setImageCompressionQuality(85);

        return $cover->getImageBlob();
    }

    /** A plain photo-like image (e.g. a work-in-progress shot) without a cut-out shape. */
    public static function swatch(string $fabric, array $palette, int $width = 1200, int $height = 900): string
    {
        $image = self::fabric($fabric, $palette, $width, $height);
        $image->setImageFormat('jpeg');
        $image->setImageCompressionQuality(85);

        return $image->getImageBlob();
    }

    /**
     * An SVG plotter motif.
     */
    public static function motif(string $kind, string $colour): string
    {
        $body = match ($kind) {
            'leaf' => '<path d="M50 6 C78 22 86 52 50 94 C14 52 22 22 50 6 Z" fill="'.$colour.'"/>'
                .'<path d="M50 14 L50 90 M50 40 L66 28 M50 56 L70 42 M50 40 L34 28 M50 56 L30 42" stroke="#fff" stroke-width="2.5" fill="none" stroke-linecap="round"/>',
            'gear' => '<path fill-rule="evenodd" fill="'.$colour.'" d="'.self::gearPath(50, 50, 44, 34, 12).' '.self::circlePath(50, 50, 14).'"/>',
            'star' => '<polygon fill="'.$colour.'" points="'.self::starPoints(50, 52, 46, 19, 5).'"/>',
            'snowflake' => '<g stroke="'.$colour.'" stroke-width="5" stroke-linecap="round" fill="none">'.self::snowflakeLines().'</g>',
            'balloon' => '<ellipse cx="50" cy="38" rx="27" ry="33" fill="'.$colour.'"/>'
                .'<polygon points="46,70 54,70 50,76" fill="'.$colour.'"/>'
                .'<path d="M50 76 C42 84 58 88 50 98" stroke="'.$colour.'" stroke-width="2" fill="none"/>',
            'heart' => '<path fill="'.$colour.'" d="M50 90 C18 66 6 48 10 30 C14 12 38 8 50 26 C62 8 86 12 90 30 C94 48 82 66 50 90 Z"/>',
            'sun' => '<circle cx="50" cy="50" r="20" fill="'.$colour.'"/><g stroke="'.$colour.'" stroke-width="6" stroke-linecap="round">'.self::sunRays().'</g>',
            default => '<circle cx="50" cy="50" r="40" fill="'.$colour.'"/>',
        };

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100mm" height="100mm">'.$body.'</svg>'."\n";
    }

    /** The shape filled with one colour on a transparent canvas. */
    private static function silhouette(string $shape, string $colour): Imagick
    {
        $image = new Imagick;
        $image->newImage(self::WIDTH, self::HEIGHT, new ImagickPixel('transparent'));
        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel($colour));
        foreach (self::shape($shape) as $primitive) {
            self::drawPrimitive($draw, $primitive);
        }
        $image->drawImage($draw);

        return $image;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function shape(string $shape): array
    {
        return match ($shape) {
            'tshirt' => [['poly' => [[30, 18], [42, 15], [50, 19], [58, 15], [70, 18], [88, 32], [80, 42], [70, 36], [70, 85], [30, 85], [30, 36], [20, 42], [12, 32]]]],
            'blouse' => [['poly' => [[32, 16], [43, 13], [50, 20], [57, 13], [68, 16], [84, 34], [88, 62], [80, 64], [72, 40], [74, 84], [26, 84], [28, 40], [20, 64], [12, 62], [16, 34]]]],
            'dress' => [['poly' => [[38, 12], [44, 12], [50, 17], [56, 12], [62, 12], [64, 30], [60, 40], [80, 88], [20, 88], [40, 40], [36, 30]]]],
            'trousers' => [['poly' => [[31, 12], [69, 12], [76, 88], [58, 88], [50, 36], [42, 88], [24, 88]]]],
            'skirt' => [['poly' => [[33, 24], [67, 24], [67, 30], [84, 80], [16, 80], [33, 30]]]],
            'coat' => [['poly' => [[32, 12], [44, 10], [50, 16], [56, 10], [68, 12], [84, 30], [90, 74], [80, 76], [72, 40], [73, 90], [27, 90], [28, 40], [20, 76], [10, 74], [16, 30]]]],
            'sweater' => [['poly' => [[32, 16], [44, 13], [50, 18], [56, 13], [68, 16], [86, 32], [92, 78], [82, 80], [72, 44], [72, 80], [28, 80], [28, 44], [18, 80], [8, 78], [14, 32]]]],
            'kidsdress' => [['poly' => [[36, 20], [44, 20], [50, 24], [56, 20], [64, 20], [66, 34], [62, 42], [78, 80], [22, 80], [38, 42], [34, 34]]]],
            'bag' => [
                ['poly' => [[20, 42], [80, 42], [84, 86], [16, 86]]],
                ['poly' => [[34, 43], [34, 22], [66, 22], [66, 43], [60, 43], [60, 28], [40, 28], [40, 43]]],
            ],
            'cushion' => [['poly' => [[16, 28], [50, 32], [84, 28], [80, 50], [84, 74], [50, 70], [16, 74], [20, 50]]]],
            'beanie' => [
                ['poly' => [...self::arc(50, 60, 33, 34, 180, 360), [83, 60], [83, 72], [17, 72], [17, 60]]],
                ['circle' => [50, 22, 9]],
            ],
            'sock' => [['poly' => [[36, 10], [62, 10], [62, 58], [80, 70], [86, 80], [80, 90], [50, 90], [38, 82], [36, 70]]]],
            'shawl' => [['poly' => [[8, 28], [92, 28], [50, 84]]]],
            'scarf' => [['poly' => [[38, 8], [62, 8], [62, 92], [38, 92]]]],
            'square' => [['poly' => [[18, 24], [82, 24], [82, 76], [18, 76]]]],
            'hexagon' => [['poly' => self::arc(50, 50, 34, 26, 0, 360, 6)]],
            'creature' => [
                ['poly' => self::spikes(44, 64, 29, 19, 37, 29, 170, 330, 11)],
                ['ellipse' => [46, 62, 30, 20]],
                ['circle' => [72, 54, 13]],
                ['circle' => [66, 42, 5]],
            ],
            default => [['poly' => [[20, 20], [80, 20], [80, 80], [20, 80]]]],
        };
    }

    /** Eyes for the crocheted creature; other shapes stay as they are. */
    private static function decorate(Imagick $cover, string $shape): void
    {
        if ($shape !== 'creature') {
            return;
        }
        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel('#2b2118'));
        self::drawPrimitive($draw, ['circle' => [76, 52, 1.6]]);
        self::drawPrimitive($draw, ['circle' => [84.5, 56, 1.3]]);
        $cover->drawImage($draw);
    }

    /**
     * @param  array<string, mixed>  $primitive
     */
    private static function drawPrimitive(ImagickDraw $draw, array $primitive): void
    {
        $sx = self::WIDTH / 100;
        $sy = self::HEIGHT / 100;

        if (isset($primitive['poly'])) {
            $draw->polygon(array_map(fn (array $p) => ['x' => $p[0] * $sx, 'y' => $p[1] * $sy], $primitive['poly']));
        } elseif (isset($primitive['circle'])) {
            [$cx, $cy, $r] = $primitive['circle'];
            $draw->ellipse($cx * $sx, $cy * $sy, $r * $sx, $r * $sx, 0, 360);
        } elseif (isset($primitive['ellipse'])) {
            [$cx, $cy, $rx, $ry] = $primitive['ellipse'];
            $draw->ellipse($cx * $sx, $cy * $sy, $rx * $sx, $ry * $sy, 0, 360);
        }
    }

    /**
     * @return list<array{0: float, 1: float}>
     */
    private static function arc(float $cx, float $cy, float $rx, float $ry, float $from, float $to, int $steps = 24): array
    {
        $points = [];
        for ($i = 0; $i <= $steps; $i++) {
            $angle = deg2rad($from + ($to - $from) * $i / $steps);
            $points[] = [$cx + $rx * cos($angle), $cy + $ry * sin($angle)];
        }

        return $points;
    }

    /**
     * A zigzag around part of an ellipse, like the spikes of a hedgehog.
     *
     * @return list<array{0: float, 1: float}>
     */
    private static function spikes(float $cx, float $cy, float $rx, float $ry, float $outerX, float $outerY, float $from, float $to, int $count): array
    {
        $points = [[$cx, $cy]];
        for ($i = 0; $i <= $count * 2; $i++) {
            $angle = deg2rad($from + ($to - $from) * $i / ($count * 2));
            [$x, $y] = $i % 2 === 1 ? [$outerX, $outerY] : [$rx, $ry];
            $points[] = [$cx + $x * cos($angle), $cy + $y * sin($angle)];
        }

        return $points;
    }

    private static function background(string $colour): Imagick
    {
        $image = new Imagick;
        $image->newPseudoImage(self::WIDTH, self::HEIGHT, "gradient:{$colour}-".self::shade($colour, 0.9));

        return $image;
    }

    /**
     * @param  list<string>  $palette
     */
    private static function fabric(string $kind, array $palette, int $width = self::WIDTH, int $height = self::HEIGHT): Imagick
    {
        [$ground, $accent, $third] = [$palette[0], $palette[1] ?? $palette[0], $palette[2] ?? ($palette[1] ?? $palette[0])];
        $image = new Imagick;
        $image->newImage($width, $height, new ImagickPixel($ground));
        $draw = new ImagickDraw;
        mt_srand(crc32($kind.implode('', $palette)));

        switch ($kind) {
            case 'stripes':
                $draw->setFillColor(new ImagickPixel($accent));
                for ($y = 0; $y < $height; $y += 70) {
                    $draw->rectangle(0, $y, $width, $y + 26);
                }
                break;
            case 'dots':
                $draw->setFillColor(new ImagickPixel($accent));
                for ($y = 0, $row = 0; $y < $height + 60; $y += 56, $row++) {
                    for ($x = ($row % 2) * 28; $x < $width + 60; $x += 56) {
                        $draw->ellipse($x, $y, 9, 9, 0, 360);
                    }
                }
                break;
            case 'gingham':
                $draw->setFillColor(new ImagickPixel($accent));
                $draw->setFillOpacity(0.45);
                for ($i = 0; $i < max($width, $height); $i += 80) {
                    $draw->rectangle($i, 0, $i + 40, $height);
                    $draw->rectangle(0, $i, $width, $i + 40);
                }
                break;
            case 'chevron':
                $draw->setStrokeColor(new ImagickPixel($accent));
                $draw->setStrokeWidth(16);
                $draw->setFillOpacity(0);
                for ($y = -40; $y < $height + 40; $y += 72) {
                    $points = [];
                    for ($x = -60, $up = true; $x < $width + 120; $x += 60, $up = ! $up) {
                        $points[] = ['x' => $x, 'y' => $y + ($up ? 0 : 36)];
                    }
                    $draw->polyline($points);
                }
                break;
            case 'flowers':
                for ($i = 0; $i < ($width * $height) / 9000; $i++) {
                    $x = mt_rand(0, $width);
                    $y = mt_rand(0, $height);
                    $draw->setFillColor(new ImagickPixel(mt_rand(0, 1) ? $accent : $third));
                    for ($p = 0; $p < 5; $p++) {
                        $angle = deg2rad($p * 72);
                        $draw->ellipse($x + 13 * cos($angle), $y + 13 * sin($angle), 9, 9, 0, 360);
                    }
                    $draw->setFillColor(new ImagickPixel('#f4e3b0'));
                    $draw->ellipse($x, $y, 6, 6, 0, 360);
                }
                break;
            case 'knit':
                // Rows of little V stitches, each leg a slanted ellipse.
                $draw->setFillColor(new ImagickPixel(self::shade($ground, 0.82)));
                for ($y = 0; $y < $height + 30; $y += 30) {
                    for ($x = 0; $x < $width + 30; $x += 30) {
                        $draw->polygon([['x' => $x, 'y' => $y], ['x' => $x + 14, 'y' => $y + 26], ['x' => $x + 15, 'y' => $y + 20], ['x' => $x + 5, 'y' => $y]]);
                        $draw->polygon([['x' => $x + 30, 'y' => $y], ['x' => $x + 16, 'y' => $y + 26], ['x' => $x + 15, 'y' => $y + 20], ['x' => $x + 25, 'y' => $y]]);
                    }
                }
                if ($accent !== $ground) {
                    $draw->setFillColor(new ImagickPixel($accent));
                    $draw->setFillOpacity(0.75);
                    for ($y = 180; $y < $height; $y += 300) {
                        $draw->rectangle(0, $y, $width, $y + 60);
                    }
                }
                break;
            case 'granny':
                $colours = [$accent, $third, $ground, '#f6efe2'];
                $draw->setFillOpacity(1);
                for ($ring = 0; $ring < 8; $ring++) {
                    $inset = $ring * min($width, $height) / 16;
                    $draw->setFillColor(new ImagickPixel($colours[$ring % count($colours)]));
                    $draw->rectangle($inset, $inset * $height / $width, $width - $inset, $height - $inset * $height / $width);
                }
                break;
            case 'loops':
                // Crochet-like bobbles in staggered rows.
                $draw->setFillColor(new ImagickPixel(self::shade($ground, 0.85)));
                for ($y = 0, $row = 0; $y < $height + 40; $y += 34, $row++) {
                    for ($x = ($row % 2) * 20; $x < $width + 40; $x += 40) {
                        $draw->ellipse($x, $y, 15, 13, 0, 360);
                    }
                }
                $draw->setFillColor(new ImagickPixel(self::shade($ground, 1.08)));
                for ($y = 0, $row = 0; $y < $height + 40; $y += 34, $row++) {
                    for ($x = ($row % 2) * 20; $x < $width + 40; $x += 40) {
                        $draw->ellipse($x - 3, $y - 3, 8, 6, 0, 360);
                    }
                }
                break;
            default: // plain, with a faint weave
                $draw->setStrokeColor(new ImagickPixel(self::shade($ground, 0.94)));
                $draw->setStrokeWidth(2);
                for ($i = 0; $i < max($width, $height); $i += 8) {
                    $draw->line($i, 0, $i, $height);
                }
        }

        $image->drawImage($draw);

        return $image;
    }

    /** A colour made lighter (> 1) or darker (< 1), as #rrggbb. */
    private static function shade(string $hex, float $factor): string
    {
        $hex = ltrim($hex, '#');
        $channels = array_map(fn (string $c) => (int) min(255, round(hexdec($c) * $factor)), str_split($hex, 2));

        return sprintf('#%02x%02x%02x', ...$channels);
    }

    private static function gearPath(float $cx, float $cy, float $outer, float $inner, int $teeth): string
    {
        $points = [];
        $step = 360 / $teeth;
        for ($t = 0; $t < $teeth; $t++) {
            foreach ([[0, $inner], [$step * 0.15, $outer], [$step * 0.5, $outer], [$step * 0.65, $inner]] as [$offset, $radius]) {
                $angle = deg2rad($t * $step + $offset);
                $points[] = round($cx + $radius * cos($angle), 2).' '.round($cy + $radius * sin($angle), 2);
            }
        }

        return 'M'.implode(' L', $points).' Z';
    }

    private static function circlePath(float $cx, float $cy, float $r): string
    {
        return 'M'.($cx - $r)." {$cy} a{$r} {$r} 0 1 0 ".(2 * $r)." 0 a{$r} {$r} 0 1 0 ".(-2 * $r).' 0 Z';
    }

    private static function starPoints(float $cx, float $cy, float $outer, float $inner, int $spikes): string
    {
        $points = [];
        for ($i = 0; $i < $spikes * 2; $i++) {
            $radius = $i % 2 === 0 ? $outer : $inner;
            $angle = deg2rad(-90 + $i * 180 / $spikes);
            $points[] = round($cx + $radius * cos($angle), 2).','.round($cy + $radius * sin($angle), 2);
        }

        return implode(' ', $points);
    }

    private static function snowflakeLines(): string
    {
        $lines = '';
        for ($i = 0; $i < 6; $i++) {
            $angle = deg2rad($i * 60);
            $x = 50 + 42 * cos($angle);
            $y = 50 + 42 * sin($angle);
            $lines .= sprintf('<line x1="50" y1="50" x2="%.2f" y2="%.2f"/>', $x, $y);
            foreach ([-1, 1] as $side) {
                $branch = deg2rad($i * 60 + $side * 35);
                $bx = 50 + 26 * cos($angle);
                $by = 50 + 26 * sin($angle);
                $lines .= sprintf('<line x1="%.2f" y1="%.2f" x2="%.2f" y2="%.2f"/>', $bx, $by, $bx + 12 * cos($branch), $by + 12 * sin($branch));
            }
        }

        return $lines;
    }

    private static function sunRays(): string
    {
        $rays = '';
        for ($i = 0; $i < 12; $i++) {
            $angle = deg2rad($i * 30);
            $rays .= sprintf('<line x1="%.2f" y1="%.2f" x2="%.2f" y2="%.2f"/>', 50 + 28 * cos($angle), 50 + 28 * sin($angle), 50 + 42 * cos($angle), 50 + 42 * sin($angle));
        }

        return $rays;
    }
}
