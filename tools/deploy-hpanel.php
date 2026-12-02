<?php
/** Install outside public_html; forced SSH command only. No web entrypoint. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
umask(0077);
function run(array $args, ?string $cwd = null): string {
    $p = proc_open($args, [0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','w']], $pipes, $cwd);
    if (!is_resource($p)) throw new RuntimeException('Cannot start deployment command.');
    $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    if (proc_close($p) !== 0) throw new RuntimeException('Deployment command failed: '.$args[0]);
    return $out;
}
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
function tree(string $root, string $sha): array {
    $result=[];
    foreach(explode("\0",trim(run(['git','ls-tree','-rz',$sha],$root),"\0")) as $line) {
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
$backup=null; $touched=[]; $modes=[]; $oldSha=null; $root=null;
try {
    $branch=$argv[1]??''; $command=getenv('SSH_ORIGINAL_COMMAND')?:'';
    if(!in_array($branch,['main','staging'],true)||!preg_match('/\Adeploy (main|staging) ([a-f0-9]{40})\z/D',$command,$m)||$m[1]!==$branch)throw new RuntimeException('Only the assigned branch and exact commit are accepted.');
    $sha=$m[2];$base=dirname(__DIR__);$root=$base.'/public_html'.($branch==='staging'?'/staging':'');
    if(realpath($root)!==$root||!is_dir($root.'/.git'))throw new RuntimeException('Expected hosting checkout is missing.');
    $lock=fopen($base.'/ruethies-deploy/deploy.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Another deployment is active.');
    if(trim(run(['git','branch','--show-current'],$root))!==$branch)throw new RuntimeException('Hosting branch differs.');
    if(trim(run(['git','remote','get-url','origin'],$root))!=='https://github.com/FerdinandTJ/ruethiespatisserie.git')throw new RuntimeException('Unexpected hosting origin.');
    if(run(['git','diff','--cached','--name-only'],$root)!=='')throw new RuntimeException('Review staged hosting changes first.');
    foreach(explode("\n",trim(run(['git','diff','--name-only'],$root)))as$p)if($p!==''&&!owned($p)&&!in_array($p,['.htaccess','index.html','llms.txt'],true))throw new RuntimeException('Review changed hosting code: '.$p);
    run(['git','fetch','--no-tags','origin',$branch],$root);
    if(trim(run(['git','rev-parse','origin/'.$branch],$root))!==$sha)throw new RuntimeException('Branch moved; deploy its newer successful CI run.');
    $oldSha=trim(run(['git','rev-parse','HEAD'],$root));run(['git','merge-base','--is-ancestor',$oldSha,$sha],$root);
    $old=tree($root,$oldSha);$new=tree($root,$sha);$changes=[];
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
    $backup=$base.'/deploy-backups/cd-'.$branch.'-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
    if(!mkdir($backup,0700,true))throw new RuntimeException('Cannot create private backup.');
    run(['tar','-czf',$backup.'/public.tar.gz','--exclude=./.git','--exclude=./staging','--exclude=*.lock','-C',$root,'.']);
    $private=$base.'/ruethies-data'.($branch==='staging'?'-staging':'');
    if(is_dir($private))run(['tar','-czf',$backup.'/private.tar.gz','--exclude=*.lock','-C',$private,'.']);
    file_put_contents($backup.'/revision.json',json_encode(['branch'=>$branch,'before'=>$oldSha,'after'=>$sha,'paths'=>$changes],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
    mkdir($backup.'/code',0700);
    foreach($changes as$p){
        $dest=safePath($root,$p);$exists=is_file($dest);$before=$exists?file_get_contents($dest):null;
        if($exists){$save=$backup.'/code/'.$p;if(!is_dir(dirname($save)))mkdir(dirname($save),0700,true);if(file_put_contents($save,$before)!==strlen($before))throw new RuntimeException('Cannot back up code.');}
        $body=isset($new[$p])?run(['git','show',$sha.':'.$p],$root):null;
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
        if($body===null){if(file_exists($dest)&&!unlink($dest))throw new RuntimeException('Cannot remove old code.');}
        else {atomic($dest,$body);if($new[$p]['mode']==='100755')chmod($dest,0755);}
    }
    run(['git','reset','--mixed',$sha],$root);
    run([PHP_BINARY,'-l',$root.'/index.php']);
    $host=$branch==='main'?'ruethiespatisserie.com':'staging.ruethiespatisserie.com';
    foreach(['/','/menu/','/sitemap.xml']as$path){
        $result=run(['curl','--silent','--show-error','--max-time','20','--proto','=https','--write-out',"\n%{http_code}",'https://'.$host.$path]);
        $split=strrpos($result,"\n");$response=substr($result,0,$split);$status=substr($result,$split+1);
        if($status!=='200'||($path==='/sitemap.xml'?!str_contains($response,'<urlset'):!str_contains($response,'<html')))throw new RuntimeException('Public smoke test failed: '.$path);
    }
    echo json_encode(['deployed'=>$branch,'commit'=>$sha,'backup'=>$backup],JSON_UNESCAPED_SLASHES).PHP_EOL;
} catch(Throwable $e) {
    if($backup!==null&&$root!==null){
        try{foreach(array_reverse(array_keys($touched))as$p){$dest=safePath($root,$p);if($touched[$p]){atomic($dest,file_get_contents($backup.'/code/'.$p));chmod($dest,$modes[$p]);}elseif(is_file($dest))unlink($dest);}if($touched&&$oldSha!==null)run(['git','reset','--mixed',$oldSha],$root);}
        catch(Throwable){fwrite(STDERR,"Automatic code rollback failed. Restore code from private deployment backup; do not restore accounts or orders.\n");}
    }
    fwrite(STDERR,'STOP: '.$e->getMessage().PHP_EOL);exit(1);
}
