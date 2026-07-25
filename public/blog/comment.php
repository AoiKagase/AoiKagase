<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/bootstrap.php'; require dirname(__DIR__,2).'/app/BlogRepository.php'; require dirname(__DIR__,2).'/app/CommentService.php';
$slug=is_string($_POST['slug']??null)?$_POST['slug']:''; $post=(new BlogRepository(dirname(__DIR__,2).'/content/blog/posts'))->find($slug); if($post===null){http_response_code(404);exit('記事が見つかりません。');}
$service=comment_service(); $result=$service->submit($post['slug'],$_POST,$post['title'],(string)(getenv('AOKAGASE_PUBLIC_URL') ?: '/blog/'.$post['permalink']),$_SERVER['REMOTE_ADDR']??''); $service->flash('notice',$result['message']); if(!$result['ok']){$parentInput=$_POST['parent_id']??0;$service->flash('values',['name'=>is_string($_POST['name']??null)?$_POST['name']:'','body'=>is_string($_POST['body']??null)?$_POST['body']:'','parentId'=>is_scalar($parentInput)?max(0,(int)$parentInput):0]);} header('Location: /blog/'.$post['permalink'].'#comments',true,303);
