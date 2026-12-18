<?php

namespace App\Services;

// F11: two hashes per inspection photo.
// sha256 proves the stored file was never swapped later.
// aHash (8x8 average hash, 64 bits) is close for similar-looking photos,
// so the Hamming distance between the pre and post photo shows how much the item changed.
class PhotoHasher
{
    public static function sha256(string $path): string
    {
        return hash_file('sha256', $path);
    }

    public static function averageHash(string $path): ?string
    {
        if (!extension_loaded('gd')) {
            return null; // the browser sends its own aHash in that case (see inspection form)
        }
        $img = @imagecreatefromstring(file_get_contents($path));
        if (!$img) {
            return null;
        }
        $small = imagecreatetruecolor(8, 8);
        imagecopyresampled($small, $img, 0, 0, 0, 0, 8, 8, imagesx($img), imagesy($img));
        $grays = [];
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $rgb = imagecolorat($small, $x, $y);
                $grays[] = (int) ((($rgb >> 16) & 255) * 0.299 + (($rgb >> 8) & 255) * 0.587 + ($rgb & 255) * 0.114);
            }
        }
        return self::bitsToHex($grays);
    }

    // 64 gray values -> 16 hex chars (bit = 1 when brighter than the mean)
    public static function bitsToHex(array $grays): string
    {
        $mean = array_sum($grays) / count($grays);
        $hex = '';
        foreach (array_chunk($grays, 4) as $nibble) {
            $v = 0;
            foreach ($nibble as $g) {
                $v = ($v << 1) | ($g >= $mean ? 1 : 0);
            }
            $hex .= dechex($v);
        }
        return $hex;
    }

    public static function distance(?string $a, ?string $b): ?int
    {
        if (!$a || !$b || strlen($a) !== strlen($b)) {
            return null;
        }
        $d = 0;
        for ($i = 0; $i < strlen($a); $i++) {
            $d += substr_count(decbin(hexdec($a[$i]) ^ hexdec($b[$i])), '1');
        }
        return $d;
    }

    public static function verdict(?int $distance): string
    {
        return match (true) {
            $distance === null => 'No comparable photos',
            $distance <= 5 => 'Same condition',
            $distance <= 12 => 'Minor visible change',
            default => 'Major visible change, check for damage',
        };
    }
}
