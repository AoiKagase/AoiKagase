<?php
declare(strict_types=1);

final class BlogUploadService
{
    private const MAX_BYTES = 20 * 1024 * 1024;
    /** @var array<string, array{extension: string, image: bool}> */
    private const TYPES = [
        'image/jpeg' => ['extension' => 'jpg', 'image' => true], 'image/png' => ['extension' => 'png', 'image' => true],
        'image/gif' => ['extension' => 'gif', 'image' => true], 'image/webp' => ['extension' => 'webp', 'image' => true],
        'application/pdf' => ['extension' => 'pdf', 'image' => false], 'application/zip' => ['extension' => 'zip', 'image' => false],
        'application/x-7z-compressed' => ['extension' => '7z', 'image' => false], 'audio/mpeg' => ['extension' => 'mp3', 'image' => false],
        'audio/ogg' => ['extension' => 'ogg', 'image' => false], 'audio/wav' => ['extension' => 'wav', 'image' => false], 'text/plain' => ['extension' => 'txt', 'image' => false],
    ];
    public function __construct(private readonly string $root) {}
    /** @param array<string,mixed> $file @return array{url:string,markdown:string,name:string} */
    public function store(array $file, string $alt=''): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) throw new InvalidArgumentException('ファイルを受け取れませんでした。');
        if (($file['size'] ?? 0) < 1 || $file['size'] > self::MAX_BYTES) throw new InvalidArgumentException('ファイルは20 MB以下にしてください。');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']); if (!is_string($mime) || !isset(self::TYPES[$mime])) throw new InvalidArgumentException('対応していない形式です。画像、PDF、ZIP、7z、音声、TXTを使用してください。');
        $type=self::TYPES[$mime]; $alt=$this->safeAlt($alt);
        if ($type['image'] && $alt==='') throw new InvalidArgumentException('画像の説明を入力してください。スクリーンリーダー利用者にも画像の内容を伝えるために使用します。');
        $directory=date('Y/m'); $targetDirectory=$this->root.'/public/uploads/blog/'.$directory;
        if (!is_dir($targetDirectory) && !mkdir($targetDirectory,0775,true) && !is_dir($targetDirectory)) throw new RuntimeException('アップロード先を作成できませんでした。');
        $stored=bin2hex(random_bytes(12)).'.'.$type['extension']; if (!move_uploaded_file($file['tmp_name'],$targetDirectory.'/'.$stored)) throw new RuntimeException('ファイルの保存に失敗しました。');
        $name=$this->safeName((string)($file['name'] ?? 'file')); $url='/uploads/blog/'.$directory.'/'.$stored;
        return ['url'=>$url,'name'=>$name,'markdown'=>$type['image']?'!['.$alt.']('.$url.')':'['.$name.']('.$url.')'];
    }
    private function safeName(string $name): string { $name=preg_replace('/[\\\\\/\x00-\x1F\x7F]+/u','-',basename($name)) ?? 'file'; return mb_strimwidth(trim($name),0,120,'','UTF-8') ?: 'file'; }
    private function safeAlt(string $alt): string { $alt=preg_replace('/[\[\]\r\n]+/u',' ',$alt) ?? ''; $alt=preg_replace('/\s+/u',' ',trim($alt)) ?? ''; return mb_strimwidth($alt,0,240,'','UTF-8'); }
}
