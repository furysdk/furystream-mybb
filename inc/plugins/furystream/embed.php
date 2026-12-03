<?php
/**
 * FuryStream embed helper. Pure PHP, no MyBB dependency.
 */

if (!class_exists('FuryStreamEmbed')) {

    class FuryStreamEmbed
    {
        const API_BASE = 'https://api.furystream.com/api/v1';
        const EMBED_BASE = 'https://furystream.com';
        const ID_PATTERN = '/^[A-Za-z0-9]{12}\z/';
        const BBCODE_PATTERN = '~\[(fs|fury)\]\s*([A-Za-z0-9]{12})\s*\[/\1\]~i';

        /** True when $id is a syntactically valid file id. */
        public static function isValidId($id)
        {
            return is_string($id) && preg_match(self::ID_PATTERN, $id) === 1;
        }

        /** HTML-escape for text and attribute contexts. */
        public static function esc($value)
        {
            return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        /** Official iframe embed, or an empty string for an invalid id. */
        public static function iframeHtml($id)
        {
            if (!self::isValidId($id)) {
                return '';
            }
            $src = self::EMBED_BASE . '/embed/player?file=' . rawurlencode($id);
            return '<iframe src="' . self::esc($src) . '" allow="autoplay; fullscreen; picture-in-picture; encrypted-media"'
                . ' allowfullscreen loading="lazy" referrerpolicy="origin"'
                . ' style="border:0;width:100%;aspect-ratio:16/9"></iframe>';
        }

        /** Official script + custom element embed, or an empty string for an invalid id. */
        public static function playerTagHtml($id)
        {
            if (!self::isValidId($id)) {
                return '';
            }
            return '<script src="' . self::esc(self::EMBED_BASE . '/player/embed.js') . '" async></script>'
                . '<fury-player file="' . self::esc($id) . '"></fury-player>';
        }

        /** The BBCode a member types for a file id, or an empty string. */
        public static function bbcode($id)
        {
            return self::isValidId($id) ? '[fs]' . $id . '[/fs]' : '';
        }

        /**
         * Replace [fs]ID[/fs] and [fury]ID[/fury] in already parsed post HTML.
         * Text inside <code>...</code> is left alone. Invalid ids stay as text.
         * $max limits embeds per message (0 = unlimited); extra tags stay as text.
         */
        public static function renderBbcode($message, $max = 0)
        {
            $message = (string) $message;
            if (stripos($message, '[fs]') === false && stripos($message, '[fury]') === false) {
                return $message;
            }
            $max = (int) $max;
            $count = 0;
            $parts = preg_split('~(<code\b[^>]*>.*?</code>)~is', $message, -1, PREG_SPLIT_DELIM_CAPTURE);
            if ($parts === false) {
                return $message;
            }
            foreach ($parts as $i => $part) {
                if ($i % 2 === 1) {
                    continue; // inside a code block
                }
                $parts[$i] = preg_replace_callback(
                    self::BBCODE_PATTERN,
                    function ($m) use (&$count, $max) {
                        if ($max > 0 && $count >= $max) {
                            return $m[0];
                        }
                        $html = FuryStreamEmbed::iframeHtml($m[2]);
                        if ($html === '') {
                            return $m[0];
                        }
                        $count++;
                        return $html;
                    },
                    $part
                );
            }
            return implode('', $parts);
        }
    }
}
