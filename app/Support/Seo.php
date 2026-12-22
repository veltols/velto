<?php

namespace App\Support;

use App\Models\Product;

/**
 * Titles and descriptions for search results. Google shows about 60 characters of a title
 * and about 155 of a description, so these are cut at a clean point instead of mid-sentence.
 */
class Seo
{
    private const DESCRIPTION_MAX = 158;

    /** Product name without a long marketing tail ("... – Premium Formal Dress Shoes"). */
    public static function shortName(string $name, int $max = 48): string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        $short = trim(preg_split('/\s+[–—|-]\s+/u', $name)[0]);
        if ($short === '') {
            $short = $name;
        }
        if (mb_strlen($short) > $max) {
            $short = mb_substr($short, 0, $max);
            $short = mb_substr($short, 0, (int) mb_strrpos($short, ' ') ?: $max);
        }
        return rtrim($short, " ,;:-–");
    }

    public static function price(Product $product): string
    {
        return 'Rs. ' . number_format((float) ($product->sale_price ?? $product->base_price));
    }

    public static function productTitle(Product $product): string
    {
        return self::shortName($product->name) . ' – ' . self::price($product);
    }

    public static function productDescription(Product $product): string
    {
        $tail = ' ' . self::price($product) . '. Handmade in Lahore, COD, 7-day exchange.';
        return self::fit(self::clean($product->description ?: $product->name), $tail);
    }

    public static function categoryDescription(string $name, ?string $description, ?float $fromPrice): string
    {
        $tail = ($fromPrice ? ' From Rs. ' . number_format($fromPrice) . '.' : '') . ' COD across Pakistan, 7-day exchange.';
        return self::fit(self::clean($description ?: 'Shop ' . $name . ' by Velto, handmade in Lahore.'), $tail);
    }

    private static function clean(string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace('**', '', strip_tags($text))));
    }

    /** The text, cut at a sentence (or word) end so that text + tail fit in one description. */
    private static function fit(string $text, string $tail): string
    {
        $room = self::DESCRIPTION_MAX - mb_strlen($tail);
        if (mb_strlen($text) > $room) {
            $cut = mb_substr($text, 0, $room);
            $floor = (int) ($room * 0.45);
            $sentence = max((int) mb_strrpos($cut, '. '), (int) mb_strrpos($cut, '! '));
            $comma = (int) mb_strrpos($cut, ', ');
            if ($sentence >= $floor) {
                $cut = mb_substr($cut, 0, $sentence + 1);
            } elseif ($comma >= $floor) {
                $cut = mb_substr($cut, 0, $comma);
            } else {
                $cut = mb_substr($cut, 0, (int) mb_strrpos($cut, ' ') ?: $room);
                // never end on a dangling word like "for" or "and"
                $cut = preg_replace('/(\s+(for|and|or|with|to|in|of|the|a|an|on|at|by|from|that|which))+$/iu', '', $cut);
            }
            $text = rtrim($cut, " ,;:-–");
        }
        if (!preg_match('/[.!?]$/u', $text)) {
            $text .= '.';
        }
        return $text . $tail;
    }
}
