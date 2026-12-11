<?php
final class MediaController {
 public function image(): void {
  $source=trim((string)($_GET['src']??''));
  if(!$this->allowed($source)){http_response_code(404);exit;}
  $directory=ROOT.'/assets/images/remote-cache';
  if(!is_dir($directory))@mkdir($directory,0755,true);
  $key=hash('sha256',$source);
  $cached=is_dir($directory)?(glob($directory.'/'.$key.'.*')[0]??null):null;
  if(!$cached||!is_file($cached)){
   $image=$this->download($source);
   if($image===null){http_response_code(404);exit;}
   $info=@getimagesizefromstring($image);
   $extensions=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_GIF=>'gif',IMAGETYPE_WEBP=>'webp'];
   $extension=$info['type']??0;
   if(!isset($extensions[$extension])||strlen($image)>15*1024*1024||($info[0]??0)>10000||($info[1]??0)>10000){http_response_code(415);exit;}
   $cached=$directory.'/'.$key.'.'.$extensions[$extension];
   if(!is_dir($directory)||@file_put_contents($cached,$image,LOCK_EX)===false){
    header('Content-Type: '.$info['mime']);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    header('Content-Length: '.strlen($image));
    echo $image;
    return;
   }
  }
  $cachedInfo=@getimagesize($cached);
  $mime=$cachedInfo['mime']??'application/octet-stream';
  header('Content-Type: '.$mime);
  header('X-Content-Type-Options: nosniff');
  header('Cache-Control: public, max-age=86400');
  header('Content-Length: '.filesize($cached));
  readfile($cached);
 }

 private function allowed(string $source): bool {
  $url=parse_url($source);
  if(!$url||strtolower($url['scheme']??'')!=='https'||empty($url['host'])||isset($url['port'])&&$url['port']!==443)return false;
  $host=strtolower(rtrim($url['host'],'.'));
  foreach(['ford.com.vn','gpas-cache.ford.com','toyota.com.vn','unsplash.com'] as $domain){
   if($host===$domain||str_ends_with($host,'.'.$domain))return true;
  }
  return false;
 }

 private function download(string $source): ?string {
  $url=$source;
  for($attempt=0;$attempt<4;$attempt++){
   if(!$this->allowed($url))return null;
   $context=stream_context_create(['http'=>[
    'method'=>'GET','timeout'=>12,'ignore_errors'=>true,'follow_location'=>0,'max_redirects'=>0,
    'header'=>"User-Agent: ShowroomCarImageCache/1.0\r\nAccept: image/avif,image/webp,image/png,image/jpeg,*/*;q=0.5\r\n"
   ],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
   $stream=@fopen($url,'rb',false,$context);
   if($stream===false)return null;
   $headers=$http_response_header??[];
   $status=0;
   foreach($headers as $header){if(preg_match('~^HTTP/\S+\s+(\d{3})~i',$header,$match))$status=(int)$match[1];}
   if($status>=300&&$status<400){
    $location=null;
    foreach($headers as $header){if(stripos($header,'Location:')===0){$location=trim(substr($header,9));break;}}
    fclose($stream);
    if(!$location)return null;
    if(str_starts_with($location,'/')){$parts=parse_url($url);$location='https://'.$parts['host'].(isset($parts['port'])?':'.$parts['port']:'').$location;}
    elseif(!preg_match('~^https://~i',$location))return null;
    $url=$location;
    continue;
   }
   if($status<200||$status>=300){fclose($stream);return null;}
   $data='';
   while(!feof($stream)&&strlen($data)<=15*1024*1024){$chunk=fread($stream,65536);if($chunk===false||$chunk==='')break;$data.=$chunk;}
   fclose($stream);
   return strlen($data)<=15*1024*1024?$data:null;
  }
  return null;
 }
}
