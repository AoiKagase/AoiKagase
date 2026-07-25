<?php
declare(strict_types=1);

final class CommentService
{
    public function __construct(private readonly string $databasePath, private readonly string $secret, private readonly string $webhookUrl = '') {}

    public function available(): bool { return extension_loaded('pdo_sqlite'); }
    public function webhookConfigured(): bool { return $this->webhookUrl !== ''; }
    public function startSession(): void { if (session_status() === PHP_SESSION_NONE) { session_name('blog_system_comments'); session_set_cookie_params(['httponly'=>true,'secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'samesite'=>'Lax']); session_start(); } }
    public function csrf(): string { $this->startSession(); return $_SESSION['comment_csrf'] ??= bin2hex(random_bytes(32)); }
    public function flash(string $key, mixed $value = null): mixed { $this->startSession(); if (func_num_args() === 2) { $_SESSION['comment_flash'][$key] = $value; return null; } $value = $_SESSION['comment_flash'][$key] ?? null; unset($_SESSION['comment_flash'][$key]); return $value; }

    /** @return list<array{id:int,parentId:?int,parentName:?string,depth:int,name:string,body:string,createdAt:string}> */
    public function approved(string $slug): array
    {
        if (!$this->available()) return [];
        $pdo = $this->pdo();
        $query = $pdo->prepare("SELECT id,parent_id,name,body,created_at FROM comments WHERE post_slug=:slug AND status='approved' ORDER BY id ASC");
        $query->execute([':slug' => $slug]);
        $items = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int) $row['id'];
            $items[$id] = [
                'id' => $id,
                'parentId' => $row['parent_id'] === null ? null : (int) $row['parent_id'],
                'parentName' => null,
                'depth' => 0,
                'name' => $row['name'],
                'body' => $row['body'],
                'createdAt' => $row['created_at'],
            ];
        }

        $children = [];
        foreach ($items as $item) {
            $parentId = $item['parentId'];
            $children[$parentId !== null && isset($items[$parentId]) ? $parentId : 0][] = $item['id'];
        }

        $ordered = [];
        $visited = [];
        $append = function (int $id, int $depth) use (&$append, &$items, &$children, &$ordered, &$visited): void {
            if (isset($visited[$id])) return;
            $visited[$id] = true;
            $item = $items[$id];
            $parentId = $item['parentId'];
            $item['parentName'] = $parentId !== null && isset($items[$parentId]) ? $items[$parentId]['name'] : null;
            $item['depth'] = min($depth, 3);
            $ordered[] = $item;
            foreach ($children[$id] ?? [] as $childId) $append($childId, $depth + 1);
        };
        foreach ($children[0] ?? [] as $id) $append($id, 0);
        foreach (array_keys($items) as $id) $append($id, 0);
        return $ordered;
    }

    /** @return array{ok:bool,message:string} */
    public function submit(string $slug, array $input, string $postTitle, string $postUrl, string $ip): array
    {
        $this->startSession();
        if (!$this->available()) return ['ok'=>false,'message'=>'コメント機能は現在利用できません。'];
        $csrf = is_string($input['csrf'] ?? null) ? $input['csrf'] : '';
        if (!hash_equals((string)($_SESSION['comment_csrf'] ?? ''),$csrf)) return ['ok'=>false,'message'=>'送信を確認できませんでした。ページを再読み込みして再試行してください。'];
        $website = is_string($input['website'] ?? null) ? $input['website'] : '';
        if (trim($website) !== '') return ['ok'=>true,'message'=>'コメントを受け付けました。承認後に公開されます。'];
        $name=$this->text(is_string($input['name'] ?? null) ? $input['name'] : ''); $body=$this->text(is_string($input['body'] ?? null) ? $input['body'] : ''); $parentInput=$input['parent_id'] ?? 0; $parentId=is_scalar($parentInput) ? max(0,(int)$parentInput) : 0;
        if ($name==='' || mb_strlen($name,'UTF-8')>40) return ['ok'=>false,'message'=>'表示名は1〜40文字で入力してください。'];
        if (mb_strlen($body,'UTF-8')<3 || mb_strlen($body,'UTF-8')>1000) return ['ok'=>false,'message'=>'コメントは3〜1000文字で入力してください。'];
        $pdo=$this->pdo(); if($parentId>0){$parent=$pdo->prepare("SELECT 1 FROM comments WHERE id=:id AND post_slug=:slug AND status='approved'");$parent->execute([':id'=>$parentId,':slug'=>$slug]);if(!$parent->fetchColumn()) return ['ok'=>false,'message'=>'返信先のコメントを確認できません。'];} $fingerprint=hash_hmac('sha256',$ip,$this->secretValue()); $pdo->prepare("DELETE FROM comment_attempts WHERE created_at < datetime('now','-1 day')")->execute(); $rate=$pdo->prepare("SELECT COUNT(*) FROM comment_attempts WHERE fingerprint=:fingerprint AND created_at >= datetime('now','-10 minutes')"); $rate->execute([':fingerprint'=>$fingerprint]);
        if ((int)$rate->fetchColumn() >= 3) return ['ok'=>false,'message'=>'短時間に投稿が集中しています。10分ほど待ってから再試行してください。'];
        $now=(new DateTimeImmutable('now',new DateTimeZone('Asia/Tokyo')))->format(DATE_ATOM); $pdo->beginTransaction();
        try { $insert=$pdo->prepare("INSERT INTO comments (post_slug,parent_id,name,body,status,created_at) VALUES (:slug,:parent,:name,:body,'pending',:created)"); $insert->execute([':slug'=>$slug,':parent'=>$parentId ?: null,':name'=>$name,':body'=>$body,':created'=>$now]); $pdo->prepare('INSERT INTO comment_attempts (fingerprint,created_at) VALUES (:fingerprint,:created)')->execute([':fingerprint'=>$fingerprint,':created'=>$now]); $pdo->commit(); } catch (Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $error; }
        $this->notify($postTitle,$name,$postUrl); return ['ok'=>true,'message'=>'コメントを受け付けました。承認後に公開されます。'];
    }

    /** @return list<array{id:int,parentId:?int,parentName:?string,postSlug:string,name:string,body:string,createdAt:string,status:string}> */
    public function pending(): array { if (!$this->available()) return []; $rows=$this->pdo()->query("SELECT comments.id,comments.parent_id,comments.post_slug,comments.name,comments.body,comments.created_at,comments.status,parent.name AS parent_name FROM comments LEFT JOIN comments AS parent ON parent.id=comments.parent_id WHERE comments.status='pending' ORDER BY comments.id ASC")->fetchAll(PDO::FETCH_ASSOC); return array_map(static fn(array $r):array=>['id'=>(int)$r['id'],'parentId'=>$r['parent_id'] === null ? null : (int)$r['parent_id'],'parentName'=>$r['parent_name'] ?? null,'postSlug'=>$r['post_slug'],'name'=>$r['name'],'body'=>$r['body'],'createdAt'=>$r['created_at'],'status'=>$r['status']],$rows); }
    public function pendingCount(): int { if (!$this->available()) return 0; return (int)$this->pdo()->query("SELECT COUNT(*) FROM comments WHERE status='pending'")->fetchColumn(); }
    public function moderate(int $id, string $status): void { if (!in_array($status,['approved','rejected','deleted'],true)) throw new InvalidArgumentException('Invalid comment action.'); $pdo=$this->pdo(); $now=(new DateTimeImmutable())->format(DATE_ATOM); $pdo->beginTransaction(); try { $pdo->prepare('UPDATE comments SET status=:status, moderated_at=:now WHERE id=:id')->execute([':status'=>$status,':now'=>$now,':id'=>$id]); if($status!=='approved') $pdo->prepare("WITH RECURSIVE descendants(id) AS (SELECT id FROM comments WHERE parent_id=:id UNION ALL SELECT comments.id FROM comments JOIN descendants ON comments.parent_id=descendants.id) UPDATE comments SET status=:status, moderated_at=:now WHERE id IN (SELECT id FROM descendants) AND status IN ('pending','approved')")->execute([':status'=>$status,':now'=>$now,':id'=>$id]); $pdo->commit(); } catch(Throwable $error) { if($pdo->inTransaction()) $pdo->rollBack(); throw $error; } }

    private function pdo(): PDO { if (!$this->available()) throw new RuntimeException('SQLite is unavailable.'); $dir=dirname($this->databasePath); if(!is_dir($dir)&&!mkdir($dir,0770,true)&&!is_dir($dir)) throw new RuntimeException('Comment storage is not writable.'); $pdo=new PDO('sqlite:'.$this->databasePath,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); $pdo->exec("CREATE TABLE IF NOT EXISTS comments (id INTEGER PRIMARY KEY, post_slug TEXT NOT NULL, parent_id INTEGER, name TEXT NOT NULL, body TEXT NOT NULL, status TEXT NOT NULL CHECK(status IN ('pending','approved','rejected','deleted')), created_at TEXT NOT NULL, moderated_at TEXT)"); $columns=$pdo->query('PRAGMA table_info(comments)')->fetchAll(PDO::FETCH_COLUMN,1); if(!in_array('parent_id',$columns,true)) $pdo->exec('ALTER TABLE comments ADD COLUMN parent_id INTEGER'); $pdo->exec('CREATE INDEX IF NOT EXISTS comments_post_status ON comments(post_slug,status,id)'); $pdo->exec('CREATE TABLE IF NOT EXISTS comment_attempts (fingerprint TEXT NOT NULL, created_at TEXT NOT NULL)'); return $pdo; }
    private function text(string $value): string { return trim((string)preg_replace('/\s+/u',' ',str_replace(["\r","\n"],' ',strip_tags($value)))); }
    private function secretValue(): string { if ($this->secret!=='') return $this->secret; $path=dirname($this->databasePath).'/comment-secret.key'; $existing=@file_get_contents($path); if(is_string($existing)&&trim($existing)!=='') return trim($existing); $secret=bin2hex(random_bytes(32)); if(@file_put_contents($path,$secret."\n",LOCK_EX)===false) throw new RuntimeException('Comment secret cannot be stored.'); @chmod($path,0600); return $secret; }
    private function notify(string $title,string $name,string $url): void { if($this->webhookUrl==='') return; $payload=json_encode(['content'=>"新しいコメント（承認待ち）\n記事: {$title}\n投稿者: {$name}\n{$url}"],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); if($payload===false) return; @file_get_contents($this->webhookUrl,false,stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\n",'content'=>$payload,'timeout'=>3,'ignore_errors'=>true]])); }
}
