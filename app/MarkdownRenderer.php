<?php
declare(strict_types=1);

use League\CommonMark\CommonMarkConverter;

final class MarkdownRenderer
{
    private CommonMarkConverter $converter;

    public function __construct()
    {
        $this->converter = new CommonMarkConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function render(string $markdown): string
    {
        $cards=[];
        $markdown=preg_replace_callback('/^\\[\\[card:(https?:\\/\\/[^|\\]\\s]+)(?:\\|([^\\]]+))?\\]\\]\\s*$/mu',static function(array $m) use (&$cards): string { $host=parse_url($m[1],PHP_URL_HOST); if(!is_string($host)||$host==='') return $m[0]; $token='AOKAGASELINKCARD'.count($cards).'END'; $cards[$token]=['url'=>$m[1],'label'=>trim($m[2]??'')?:$host,'host'=>$host]; return $token; },$markdown) ?? $markdown;
        $html=$this->enhanceImages($this->converter->convert($markdown)->getContent());
        foreach($cards as $token=>$card) { $replacement='<aside class="link-card"><span class="link-card__host">'.htmlspecialchars($card['host'],ENT_QUOTES,'UTF-8').'</span><a href="'.htmlspecialchars($card['url'],ENT_QUOTES,'UTF-8').'" target="_blank" rel="noopener noreferrer">'.htmlspecialchars($card['label'],ENT_QUOTES,'UTF-8').' <b aria-hidden="true">↗</b></a></aside>'; $html=str_replace('<p>'.$token.'</p>',$replacement,$html); }
        return $html;
    }

    private function enhanceImages(string $html): string
    {
        return preg_replace_callback('/<img\\b([^>]*?)\\s*\\/?>/i', static function(array $match): string {
            $attributes=$match[1];
            if (!preg_match('/\\bloading=/i',$attributes)) $attributes.=' loading="lazy"';
            if (!preg_match('/\\bdecoding=/i',$attributes)) $attributes.=' decoding="async"';
            if (!preg_match('/\\b(?:width|height)=/i',$attributes) && preg_match('/\\bsrc="([^"]+)"/i',$attributes,$source)) {
                $dimensions=self::imageDimensions($source[1]);
                if ($dimensions!==null) $attributes.=' width="'.$dimensions[0].'" height="'.$dimensions[1].'"';
            }
            return '<img'.$attributes.'>';
        }, $html) ?? $html;
    }

    /** @return array{int,int}|null */
    private static function imageDimensions(string $source): ?array
    {
        if (!str_starts_with($source,'/uploads/blog/')) return null;
        $base=realpath(dirname(__DIR__).'/public/uploads/blog');
        $path=realpath(dirname(__DIR__).'/public'.rawurldecode($source));
        if ($base===false || $path===false || !str_starts_with($path,$base.DIRECTORY_SEPARATOR)) return null;
        $size=@getimagesize($path);
        return is_array($size) ? [(int)$size[0],(int)$size[1]] : null;
    }
}
