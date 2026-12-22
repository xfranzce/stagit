<?php

namespace App\Support;

/**
 * Removes the WordPress page-builder codes ("[vc_row]...") that came over inside copied blog posts.
 * Accordion and tab titles are kept as sub-headings.
 */
class Shortcodes
{
    private const NAMES = '(?:vc_[a-z_]+|contact-form-7|caldera_form|table_nd|title_nd|focus_image_nd|team_horizontal_nd|post-content)';

    public static function strip(?string $html): string
    {
        $html = (string) $html;
        if (! preg_match('~\[/?'.self::NAMES.'~', $html)) {
            return $html;
        }
        $quote = '(?:"|&quot;|&#8220;|&#8221;|&#8243;|“|”|″)';
        $html = preg_replace('~\[(?:vc_toggle|vc_tta_section)\b[^\]]*?\btitle='.$quote.'(.*?)'.$quote.'[^\]]*\]~u', '<h3>$1</h3>', $html);
        $html = preg_replace('~\[/?'.self::NAMES.'\b[^\]]*\]~u', '', $html);
        // an excerpt can be cut off in the middle of a code
        $html = preg_replace('~\[/?'.self::NAMES.'[^\]]*$~u', '', $html);

        return trim(preg_replace('~<(p|strong|em)>(?:\s|&nbsp;|<br\s*/?>)*</\1>~u', '', $html));
    }
}
