<?php

namespace App\Services;

use League\CommonMark\CommonMarkConverter;

class ArticleRenderer
{
    private CommonMarkConverter $converter;

    public function __construct()
    {
        $this->converter = new CommonMarkConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'max_delimiters_per_line' => 500,
            'renderer' => ['soft_break' => '<br>'],
        ]);
    }

    public function render(string $text): string
    {
        return (string) $this->converter->convert($text);
    }

    public function plainText(string $text): string
    {
        return trim(html_entity_decode(strip_tags(str_replace('<br>', ' ', $this->render($text))), ENT_QUOTES | ENT_HTML5));
    }
}
