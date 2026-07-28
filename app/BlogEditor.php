<?php
declare(strict_types=1);

final class BlogEditor
{
    public function __construct(private readonly string $root) {}
    /** @return list<array<string,string>> */
    public function list(): array
    {
        $items=[]; foreach (['posts'=>'公開','drafts'=>'下書き'] as $dir=>$status) foreach (glob($this->root."/content/blog/$dir/*.md") ?: [] as $path) { $p=$this->read($path); if ($p) { $p['status']=$status; $items[]=$p; } }
        usort($items, static fn($a,$b)=>strcmp($b['date'],$a['date'])); return $items;
    }
    /** @return array<string,string> */
    public function blank(string $status='下書き'): array { return ['title'=>'','slug'=>'','date'=>date('Y-m-d'),'categories'=>'','summary'=>'','body'=>'','status'=>$status,'origin'=>'']; }
    /** @return array<string,string>|null */
    public function get(string $slug, string $status): ?array { return $this->read($this->path($slug, $status)); }
    /** @param array<string,string> $input */
    public function save(array $input): void
    {
        $title=$this->one($input['title']??''); $slug=strtolower($this->one($input['slug']??'')); $date=$this->one($input['date']??''); $status=($input['status']??'')==='公開'?'公開':'下書き';
        if ($title==='' || !preg_match('/\A[a-z0-9-]+\z/',$slug) || !DateTimeImmutable::createFromFormat('!Y-m-d',$date)) throw new InvalidArgumentException('タイトル、slug、日付を確認してください。');
        $summary=$this->one($input['summary']??''); if ($summary==='') $summary=mb_strimwidth(preg_replace('/\s+/u',' ',strip_tags($input['body']??''))?:'',0,150,'...','UTF-8');
        $meta="---\ntitle: $title\ndate: $date\nslug: $slug\ncategories: ".$this->one($input['categories']??'')."\nsummary: $summary\n".($status==='下書き'?"draft: true\n":'')."---\n\n".str_replace("\r\n","\n",$input['body']??'')."\n";
        $new=$this->path($slug,$status); $origin=$this->one($input['origin']??''); $old=$origin!==''?$this->path($origin,$input['originStatus']??'下書き'):null;
        if ($old!==null && $old!==$new && is_file($new)) throw new InvalidArgumentException('同じslugの記事があります。');
        $directory = dirname($new);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('下書きの保存先を作成できませんでした。');
        }
        $temp = tempnam($directory, 'post-');
        if ($temp === false) {
            throw new RuntimeException('下書きの一時ファイルを作成できませんでした。');
        }
        try {
            if (file_put_contents($temp, $meta, LOCK_EX) === false || !rename($temp, $new)) {
                throw new RuntimeException('下書きを保存できませんでした。保存先の書き込み権限を確認してください。');
            }
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }
        }
        if ($old!==null && $old!==$new && is_file($old) && !unlink($old)) {
            throw new RuntimeException('以前の保存ファイルを整理できませんでした。');
        }
    }
    private function path(string $slug,string $status): string { if(!preg_match('/\A[a-z0-9-]+\z/',$slug)) throw new InvalidArgumentException('Invalid slug.'); return $this->root.'/content/blog/'.($status==='公開'?'posts':'drafts')."/$slug.md"; }
    /** @return array<string,string>|null */
    private function read(string $path): ?array { $source=is_file($path)?file_get_contents($path):false; if($source===false) return null; $source=str_replace('draft: true\\n---',"draft: true\n---",$source); if(!preg_match('/\A---\R([\s\S]*?)\R---\R?([\s\S]*)\z/',$source, $m)) return null; $p=['body'=>rtrim($m[2]),'origin'=>pathinfo($path,PATHINFO_FILENAME)]; foreach(preg_split('/\R/u',$m[1])?:[] as $line) if(preg_match('/\A([a-z]+):\h*(.*?)\h*\z/u',$line,$x)) $p[$x[1]]=$x[2]; $p['status']=str_contains($path.'/','/posts/')?'公開':'下書き'; return $p+['title'=>'','slug'=>'','date'=>'','categories'=>'','summary'=>'']; }
    private function one(string $value): string { return trim(str_replace(["\r","\n"],' ',$value)); }
}
