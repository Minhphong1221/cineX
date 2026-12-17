<?php
/** Danh sách định dạng cho bộ lọc và quản lý suất chiếu. */
final class MovieFormats
{
    public const SUPPORTED = ['2D', '3D', 'IMAX', 'IMAX 3D', '4DX'];
    // Preserve old compound values when editing or filtering existing showtimes.
    public const SCHEDULE = ['2D', '3D', 'IMAX', 'IMAX 3D', '4DX', '2D/IMAX'];

    public static function normaliseFilter(string $value): string
    {
        $key = strtoupper(str_replace(' ', '', trim($value)));
        foreach (self::SUPPORTED as $format) {
            if (str_replace(' ', '', $format) === $key) return $format;
        }
        return '';
    }
}
