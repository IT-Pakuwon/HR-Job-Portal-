<?php

namespace App\Http\Controllers\Concerns;

/** Rich text (Quill) of the report rows of the Daily reports. */
trait DailyRichText
{
    /**
     * Safe HTML of a row description, '' when there is no text. Only the toolbar's formats survive and every attribute
     * is dropped except the list type and a web / mail link. Text typed before the editor existed becomes paragraphs.
     */
    protected static function richText(?string $value): string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return '';
        }
        if (! preg_match('/<\/?(p|br|strong|b|em|i|u|s|ol|ul|li|a)\b[^>]*>/i', $v)) {
            return collect(preg_split('/\r\n|\r|\n/', $v))->map(fn ($l) => self::keepSpaces('<p>'.(trim($l) === '' ? '<br>' : e($l)).'</p>'))->implode('');
        }
        $v = strip_tags($v, '<p><br><strong><b><em><i><u><s><ol><ul><li><a>');
        $v = preg_replace_callback('/<(\/?)([a-z0-9]+)([^>]*)>/i', function ($m) {
            $tag = strtolower($m[2]);
            $attrs = '';
            if ($m[1] === '' && $tag === 'a' && preg_match('/href\s*=\s*"((?:https?:|mailto:)[^"]*)"/i', $m[3], $h)) {
                $attrs = ' href="'.e(html_entity_decode($h[1])).'" target="_blank" rel="noopener noreferrer"';
            }
            if ($m[1] === '' && $tag === 'li' && preg_match('/data-list\s*=\s*"(bullet|ordered)"/i', $m[3], $d)) {
                $attrs = ' data-list="'.strtolower($d[1]).'"';
            }

            return '<'.$m[1].$tag.$attrs.'>';
        }, $v);
        $text = str_replace("\xC2\xA0", ' ', html_entity_decode(strip_tags($v), ENT_QUOTES | ENT_HTML5));

        return trim($text) === '' ? '' : self::keepSpaces(self::splitLists($v));
    }

    /** Runs of spaces, tabs and indents stay as typed: HTML (and the editor, when it reloads) would collapse them. */
    protected static function keepSpaces(string $html): string
    {
        $parts = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $lineStart = true;
        foreach ($parts as $i => $part) {
            if ($i % 2) {
                if (preg_match('/^<(\/?(p|li|h2|h3|blockquote)|br)\b/i', $part)) {
                    $lineStart = true;
                }

                continue;
            }
            if ($part === '') {
                continue;
            }
            $part = str_replace("\t", '    ', $part);
            if ($lineStart) {
                $part = preg_replace_callback('/^ +/', fn ($m) => str_repeat('&nbsp;', strlen($m[0])), $part);
            }
            $parts[$i] = preg_replace_callback('/ {2,}/', fn ($m) => str_repeat('&nbsp;', strlen($m[0]) - 1).' ', $part);
            $lineStart = false;
        }

        return implode('', $parts);
    }

    /** The editor writes bullets and numbers as <ol><li data-list>; turn them into real <ul> / <ol> for views and PDF. */
    protected static function splitLists(string $html): string
    {
        return preg_replace_callback('/<(ol|ul)>(.*?)<\/\1>/is', function ($list) {
            preg_match_all('/<li(?: data-list="(bullet|ordered)")?>(.*?)<\/li>/is', $list[2], $items, PREG_SET_ORDER);
            $out = '';
            $open = null;
            foreach ($items as $li) {
                $tag = ($li[1] ?: (strtolower($list[1]) === 'ul' ? 'bullet' : 'ordered')) === 'bullet' ? 'ul' : 'ol';
                if ($tag !== $open) {
                    $out .= ($open ? "</$open>" : '')."<$tag>";
                    $open = $tag;
                }
                $out .= '<li>'.$li[2].'</li>';
            }

            return $open ? $out."</$open>" : $list[0];
        }, $html);
    }
}
