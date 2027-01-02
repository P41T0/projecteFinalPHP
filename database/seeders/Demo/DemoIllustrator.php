<?php

namespace Database\Seeders\Demo;

use GdImage;
use RuntimeException;

/**
 * Draws flat WebP illustrations so the demo catalog needs no third-party images.
 */
class DemoIllustrator
{
    public const int VIEWS = 5;

    private const int CANVAS = 800;

    private const int SMALL = 480;

    private const array ACCENTS = [
        [22, 101, 52], [30, 64, 175], [126, 34, 206], [190, 18, 60], [180, 83, 9], [15, 118, 110],
    ];

    private GdImage $image;

    private float $scale = 1;

    private float $originX = 400;

    private float $originY = 400;

    /** @var array<string, array{large: string, small: string}> */
    private array $cache = [];

    /**
     * @return array{large: string, small: string} WebP contents
     */
    public function render(string $kind, int $color, int $view): array
    {
        $color %= count(self::ACCENTS);
        $view %= self::VIEWS;

        return $this->cache["{$kind}-{$color}-{$view}"] ??= $this->draw($kind, self::ACCENTS[$color], $view);
    }

    /**
     * @param  array{int, int, int}  $accent
     * @return array{large: string, small: string}
     */
    private function draw(string $kind, array $accent, int $view): array
    {
        $this->image = imagecreatetruecolor(self::CANVAS, self::CANVAS);
        $this->background($accent, $view);
        $this->scale = 1;
        $this->originX = 400;
        $this->originY = 400;

        match ($view) {
            1 => $this->device($kind, $accent, back: true),
            2 => $this->zoomed($kind, $accent),
            3 => $this->boxed($kind, $accent),
            4 => $this->paired($kind, $accent),
            default => $this->device($kind, $accent),
        };

        $small = imagecreatetruecolor(self::SMALL, self::SMALL);
        imagecopyresampled($small, $this->image, 0, 0, 0, 0, self::SMALL, self::SMALL, self::CANVAS, self::CANVAS);

        return ['large' => $this->encode($this->image), 'small' => $this->encode($small)];
    }

    /** @param  array{int, int, int}  $accent */
    private function background(array $accent, int $view): void
    {
        $strength = 0.08 + $view * 0.025;
        for ($y = 0; $y < self::CANVAS; $y++) {
            $mix = $strength * $y / self::CANVAS + 0.03;
            $shade = $this->color($this->tint($accent, $mix));
            imageline($this->image, 0, $y, self::CANVAS, $y, $shade);
        }
        imagefilledellipse($this->image, 400, 680, 520, 60, $this->color($this->tint($accent, $strength + 0.12)));
    }

    /** @param  array{int, int, int}  $accent */
    private function zoomed(string $kind, array $accent): void
    {
        $this->scale = 1.6;
        $this->originX = 520;
        $this->originY = 480;
        $this->device($kind, $accent);
    }

    /** @param  array{int, int, int}  $accent */
    private function boxed(string $kind, array $accent): void
    {
        imagefilledpolygon($this->image, [180, 200, 620, 200, 680, 150, 240, 150], $this->color($this->tint($accent, 0.55)));
        imagefilledpolygon($this->image, [620, 200, 680, 150, 680, 620, 620, 670], $this->color($this->shade($accent, 0.65)));
        imagefilledrectangle($this->image, 180, 200, 620, 670, $this->color($accent));
        imagefilledrectangle($this->image, 220, 240, 580, 590, $this->color([248, 250, 252]));
        imagefilledrectangle($this->image, 220, 615, 380, 635, $this->color($this->tint($accent, 0.6)));
        $this->scale = 0.55;
        $this->originY = 415;
        $this->device($kind, $accent);
    }

    /** @param  array{int, int, int}  $accent */
    private function paired(string $kind, array $accent): void
    {
        $this->scale = 0.65;
        $this->originX = 520;
        $this->originY = 340;
        $this->device($kind, $accent, back: true);
        $this->originX = 300;
        $this->originY = 470;
        $this->device($kind, $accent);
    }

    /**
     * Coordinates are relative to the center of an 800 pixel canvas.
     *
     * @param  array{int, int, int}  $accent
     */
    private function device(string $kind, array $accent, bool $back = false): void
    {
        $dark = [30, 41, 59];
        $metal = [203, 213, 225];
        $screen = $back ? $this->shade($accent, 0.85) : $this->tint($accent, 0.75);
        $body = $back ? $accent : $dark;

        switch ($kind) {
            case 'phone':
                $this->box(-130, -260, 130, 260, $body, 40);
                $this->box(-115, -240, 115, 240, $screen, 28);
                if ($back) {
                    $this->box(-100, -225, 0, -125, $dark, 24);
                    $this->circle(-70, -195, 40, $metal);
                    $this->circle(-30, -155, 40, $metal);
                    $this->circle(0, 30, 70, $metal);
                } else {
                    $this->box(-40, -228, 40, -210, $dark, 9);
                    $this->circle(0, -50, 150, $accent);
                }
                break;
            case 'tablet':
                $this->box(-200, -260, 200, 260, $body, 36);
                $this->box(-180, -235, 180, 235, $screen, 18);
                $this->circle(0, $back ? 0 : -247, $back ? 90 : 12, $metal);
                break;
            case 'laptop':
                $this->box(-240, -210, 240, 110, $body, 20);
                $this->box(-222, -192, 222, 94, $screen, 6);
                $this->box(-300, 110, 300, 150, $metal, 18);
                $this->box(-60, 112, 60, 124, [148, 163, 184], 6);
                if ($back) {
                    $this->circle(0, -50, 80, $metal);
                }
                break;
            case 'television':
                $this->box(-310, -220, 310, 140, $dark, 12);
                $this->box(-298, -208, 298, 128, $screen, 4);
                $this->box(-20, 140, 20, 200, $metal, 4);
                $this->box(-140, 196, 140, 216, $dark, 8);
                break;
            case 'headphones':
                $this->circle(0, -30, 440, $body);
                $this->circle(0, -30, 370, $this->tint($accent, 0.06));
                $this->box(-230, -30, 230, 200, $this->tint($accent, 0.07), 0);
                $this->box(-250, -20, -140, 190, $accent, 48);
                $this->box(140, -20, 250, 190, $accent, 48);
                $this->box(-150, 10, -120, 160, $metal, 14);
                $this->box(120, 10, 150, 160, $metal, 14);
                break;
            case 'watch':
                $this->box(-80, -280, 80, 280, $accent, 36);
                $this->box(-150, -170, 150, 170, $metal, 90);
                $this->box(-128, -148, 128, 148, $back ? $dark : [15, 23, 42], 72);
                $this->circle(0, 0, $back ? 140 : 180, $screen);
                if (! $back) {
                    $this->box(-6, -70, 6, 6, $dark, 5);
                    $this->box(-6, -6, 55, 6, $dark, 5);
                }
                break;
            case 'console':
                $this->box(-260, -100, 260, 110, $body, 100);
                $this->circle(-220, 90, 150, $body);
                $this->circle(220, 90, 150, $body);
                $this->box(-165, -50, -145, 30, $metal, 4);
                $this->box(-195, -20, -115, 0, $metal, 4);
                foreach ([[155, -45], [190, -10], [120, -10], [155, 25]] as [$x, $y]) {
                    $this->circle($x, $y, 34, $screen);
                }
                $this->circle(-60, 55, 70, $metal);
                $this->circle(60, 55, 70, $metal);
                break;
            case 'camera':
                $this->box(-120, -180, 60, -120, $dark, 16);
                $this->box(-260, -140, 260, 170, $body, 36);
                $this->box(140, -175, 210, -135, $accent, 10);
                if ($back) {
                    $this->box(-200, -90, 90, 120, $screen, 12);
                    $this->circle(170, -20, 60, $metal);
                    $this->circle(170, 70, 60, $metal);
                } else {
                    $this->circle(0, 15, 260, $metal);
                    $this->circle(0, 15, 210, [15, 23, 42]);
                    $this->circle(0, 15, 120, $accent);
                    $this->circle(-25, -10, 34, [248, 250, 252]);
                }
                break;
            case 'chip':
                for ($offset = -150; $offset <= 150; $offset += 50) {
                    $this->box($offset - 10, -230, $offset + 10, 230, [202, 138, 4], 4);
                    $this->box(-230, $offset - 10, 230, $offset + 10, [202, 138, 4], 4);
                }
                $this->box(-190, -190, 190, 190, $dark, 20);
                $this->box(-110, -110, 110, 110, $back ? $metal : $accent, 14);
                $this->box(-70, -70, 70, 70, $screen, 8);
                break;
            case 'keyboard':
                $this->box(-300, -130, 300, 130, $body, 28);
                for ($row = 0; $row < 4; $row++) {
                    for ($column = 0; $column < 11; $column++) {
                        $x = -280 + $column * 51;
                        $y = -108 + $row * 56;
                        $this->box($x, $y, $x + 42, $y + 46, ($row + $column) % 7 === 0 ? $accent : $metal, 8);
                    }
                }
                break;
            case 'speaker':
                $this->box(-140, -220, 140, 220, $body, 130);
                for ($y = -110; $y <= 150; $y += 26) {
                    $this->box(-115, $y, 115, $y + 10, $this->tint($accent, 0.4), 5);
                }
                $this->circle(0, -170, 60, $screen);
                break;
            default:
                $this->box(-170, -230, -150, 20, $dark, 8);
                $this->box(150, -230, 170, 20, $dark, 8);
                $this->box(-260, 10, 260, 150, $body, 30);
                foreach ([-180, -110, -40, 30] as $x) {
                    $this->circle($x, 80, 24, $screen);
                }
                $this->box(90, 70, 210, 90, $metal, 8);
        }
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private function box(int $left, int $top, int $right, int $bottom, array $rgb, int $radius): void
    {
        $color = $this->color($rgb);
        $x1 = $this->x($left);
        $y1 = $this->y($top);
        $x2 = $this->x($right);
        $y2 = $this->y($bottom);
        $r = (int) min($radius * $this->scale, ($x2 - $x1) / 2, ($y2 - $y1) / 2);
        if ($r <= 0) {
            imagefilledrectangle($this->image, $x1, $y1, $x2, $y2, $color);

            return;
        }

        imagefilledrectangle($this->image, $x1 + $r, $y1, $x2 - $r, $y2, $color);
        imagefilledrectangle($this->image, $x1, $y1 + $r, $x2, $y2 - $r, $color);
        foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$x, $y]) {
            imagefilledellipse($this->image, $x, $y, $r * 2, $r * 2, $color);
        }
    }

    /** @param  array{int, int, int}  $rgb */
    private function circle(int $x, int $y, int $diameter, array $rgb): void
    {
        $size = max(1, (int) round($diameter * $this->scale));
        imagefilledellipse($this->image, $this->x($x), $this->y($y), $size, $size, $this->color($rgb));
    }

    private function x(int $value): int
    {
        return (int) round($this->originX + $value * $this->scale);
    }

    private function y(int $value): int
    {
        return (int) round($this->originY + $value * $this->scale);
    }

    /** @param  array{int, int, int}  $rgb */
    private function color(array $rgb): int
    {
        $color = imagecolorallocate($this->image, max(0, min(255, $rgb[0])), max(0, min(255, $rgb[1])), max(0, min(255, $rgb[2])));

        return $color === false ? 0 : $color;
    }

    /**
     * @param  array{int, int, int}  $rgb
     * @return array{int, int, int}
     */
    private function tint(array $rgb, float $amount): array
    {
        return [
            (int) round(255 - (255 - $rgb[0]) * $amount),
            (int) round(255 - (255 - $rgb[1]) * $amount),
            (int) round(255 - (255 - $rgb[2]) * $amount),
        ];
    }

    /**
     * @param  array{int, int, int}  $rgb
     * @return array{int, int, int}
     */
    private function shade(array $rgb, float $amount): array
    {
        return [(int) round($rgb[0] * $amount), (int) round($rgb[1] * $amount), (int) round($rgb[2] * $amount)];
    }

    private function encode(GdImage $image): string
    {
        ob_start();
        $saved = imagewebp($image, null, 80);
        $contents = ob_get_clean();
        if (! $saved || ! is_string($contents) || $contents === '') {
            throw new RuntimeException('The demo illustration could not be encoded.');
        }

        return $contents;
    }
}
