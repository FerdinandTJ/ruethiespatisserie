<?php
/** Pure filesystem operations for the Bash deployer; no process execution. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
umask(0077);
function atomic(string $path, string $body): void {
    if (!is_dir(dirname($path))) {
        $mask=umask(0022);
        try { if(!mkdir(dirname($path),0755,true))throw new RuntimeException('Cannot create code directory.'); }
        finally { umask($mask); }
    }
    $tmp = tempnam(dirname($path),'.deploy-');
    if ($tmp === false || file_put_contents($tmp,$body) !== strlen($body) || !chmod($tmp,0644) || !rename($tmp,$path)) throw new RuntimeException('Cannot replace code file.');
}
function safePath(string $root, string $path): string {
    if (!preg_match('~\A[a-zA-Z0-9_.-]+(?:/[a-zA-Z0-9_.-]+)*\z~D',$path)) throw new RuntimeException('Unsupported source path.');
    $parts=explode('/',$path); $p=$root;
    foreach($parts as $part) { if($part==='.'||$part==='..'||$part==='.git'||$part==='staging') throw new RuntimeException('Protected source path.'); $p.='/'.$part; if(is_link($p))throw new RuntimeException('Symlink in deployment path.'); }
    return $p;
}
function owned(string $path): bool {
    return in_array($path,['menu.json','faq.json','atmosphere.json','categories.json','.htpasswd','.catalog.lock'],true)
        || str_starts_with($path,'admin/data/') || str_starts_with($path,'images/');
}
function tree(string $root, string $file): array {
    $result=[];
    foreach(explode("\0",trim(file_get_contents($file),"\0")) as $line) {
        if($line==='')continue;
        [$meta,$path]=explode("\t",$line,2); [$mode,$type,$hash]=explode(' ',$meta);
        if($mode!=='100644'&&$mode!=='100755')throw new RuntimeException('Only regular source files can be deployed.');
        safePath($root,$path); $result[$path]=['hash'=>$hash,'mode'=>$mode];
    }
    return $result;
}
function block(string $new, string $old, string $start, string $end): string {
    $a=strpos($old,$start); $b=strpos($old,$end);
    if($a===false||$b===false)return $new;
    $x=strpos($new,$start);$y=strpos($new,$end);
    if($x===false||$y===false)throw new RuntimeException('CMS template markers disappeared.');
    return substr($new,0,$x).substr($old,$a,$b+strlen($end)-$a).substr($new,$y+strlen($end));
}

try {
 $operation=$argv[1]??'';$root=$argv[2]??'';$backup=$argv[3]??'';
 if(!in_array($operation,['plan','apply','rollback'],true)||realpath($root)!==$root||realpath($backup)!==$backup)throw new RuntimeException('Invalid deployment filesystem request.');
 if($operation==='plan'){
  $branch=$argv[4]??'';$oldSha=$argv[5]??'';$sha=$argv[6]??'';
  foreach(explode("\0",trim(file_get_contents($backup.'/dirty.paths'),"\0"))as$p)if($p!==''&&!owned($p)&&!in_array($p,['.htaccess','index.html','llms.txt'],true))throw new RuntimeException('Review changed hosting code: '.$p);
    $old=tree($root,$backup.'/before.tree');$new=tree($root,$backup.'/after.tree');$changes=[];
    foreach(array_unique(array_merge(array_keys($old),array_keys($new)))as$p){
        if(($old[$p]??null)===($new[$p]??null))continue;
        if(owned($p)) {
            // New repository image assets may be installed; never overwrite/revive CMS images.
            if(!str_starts_with($p,'images/')||isset($old[$p])||file_exists($root.'/'.$p))continue;
        }
        if(!isset($old[$p])&&file_exists($root.'/'.$p))throw new RuntimeException('Untracked file conflicts with new code: '.$p);
        $changes[]=$p;
    }
    foreach(['menu.json','faq.json','atmosphere.json','categories.json']as$p)if(is_file($root.'/'.$p))json_decode(file_get_contents($root.'/'.$p),true,512,JSON_THROW_ON_ERROR);

  atomic($backup.'/revision.json',json_encode(['branch'=>$branch,'before'=>$oldSha,'after'=>$sha,'paths'=>$changes,'new'=>$new],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
 }elseif($operation==='apply'){
  $revision=json_decode(file_get_contents($backup.'/revision.json'),true,512,JSON_THROW_ON_ERROR);$changes=$revision['paths'];$new=$revision['new'];$touched=[];$modes=[];
  if(!mkdir($backup.'/code',0700))throw new RuntimeException('Cannot create code backup.');
    foreach($changes as$p){
        $dest=safePath($root,$p);$exists=is_file($dest);$before=$exists?file_get_contents($dest):null;
        if($exists){$save=$backup.'/code/'.$p;if(!is_dir(dirname($save)))mkdir(dirname($save),0700,true);if(file_put_contents($save,$before)!==strlen($before))throw new RuntimeException('Cannot back up code.');}
        $body=isset($new[$p])?file_get_contents(safePath($backup.'/candidate',$p)):null;
        if($p==='.htaccess'&&$before!==null){
            preg_match_all('/^# DO NOT REMOVE THIS LINE AND THE LINES BELOW PWPROTECTID:([^\r\n]+)\R.*?^# DO NOT REMOVE THIS LINE AND THE LINES ABOVE \1:PWPROTECTID[^\r\n]*/ms',$before,$auth);
            $rest=str_replace($auth[0]??[],'',$before);
            if(preg_match('/^\s*(?:AuthType|AuthName|AuthUserFile|Require\s+valid-user)\b/im',$rest))throw new RuntimeException('Unmarked hosting authentication requires review.');
            if($body===null)throw new RuntimeException('Cannot remove server rules.');
            $body.="\n".implode("\n",$auth[0]??[])."\n";
        }
        if($p==='index.html'&&$before!==null&&$body!==null)foreach(['SCHEMA','HTML']as$type)$body=block($body,$before,"<!-- FAQ:$type:START -->","<!-- FAQ:$type:END -->");
        if($p==='llms.txt'&&$before!==null&&$body!==null)$body=block($body,$before,'<!-- FAQ:START -->','<!-- FAQ:END -->');
        $modes[$p]=$exists?(fileperms($dest)&0777):null;
        $touched[$p]=$exists;
        atomic($backup.'/journal.json',json_encode(['touched'=>$touched,'modes'=>$modes],JSON_THROW_ON_ERROR));
        if($body===null){if(file_exists($dest)&&!unlink($dest))throw new RuntimeException('Cannot remove old code.');}
        else {atomic($dest,$body);if($new[$p]['mode']==='100755')chmod($dest,0755);}
    }

 }else{
  if(is_file($backup.'/journal.json')){
   $journal=json_decode(file_get_contents($backup.'/journal.json'),true,512,JSON_THROW_ON_ERROR);
   foreach(array_reverse(array_keys($journal['touched']))as$p){
    $dest=safePath($root,$p);
    if($journal['touched'][$p]){atomic($dest,file_get_contents($backup.'/code/'.$p));chmod($dest,$journal['modes'][$p]);}
    elseif(is_file($dest)&&!unlink($dest))throw new RuntimeException('Cannot roll back new code.');
   }
  }
 }
}catch(Throwable $e){fwrite(STDERR,'STOP: '.$e->getMessage().PHP_EOL);exit(1);}
