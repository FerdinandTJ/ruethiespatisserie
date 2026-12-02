<?php
/** Isolated deployment fixture: no hosting, network, real keys or payment calls. */
if(PHP_SAPI!=='cli')exit(1);
$fixture=sys_get_temp_dir().'/ruethies-deploy-test-'.bin2hex(random_bytes(5));mkdir($fixture,0700,true);
function cmd(array $args,?string $cwd=null,array $env=[]):array{
 $p=proc_open($args,[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$cwd,$env?array_merge(getenv(),$env):null);
 $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return [proc_close($p),$out,$err];
}
function ok(bool $test,string $name):void{if(!$test)throw new RuntimeException($name);echo "PASS $name\n";}
function git(array $args,string $cwd):string{[$c,$o,$e]=cmd(array_merge(['git'],$args),$cwd);if($c)throw new RuntimeException($e);return trim($o);}
try{
 $origin=$fixture.'/origin';$base=$fixture.'/host';$root=$base.'/public_html';mkdir($origin);mkdir($root,0755,true);mkdir($base.'/ruethies-deploy',0700);mkdir($fixture.'/bin');
 git(['init','-b','main'],$origin);git(['config','user.name','Fixture'],$origin);git(['config','user.email','fixture@example.test'],$origin);
 foreach(['index.php'=>'<?php echo "ok";','index.html'=>'<!-- FAQ:HTML:START -->repo<!-- FAQ:HTML:END -->','menu.json'=>'[]','.htaccess'=>"# repo\n",'images/menu/old.webp'=>'original']as$p=>$body){if(!is_dir(dirname($origin.'/'.$p)))mkdir(dirname($origin.'/'.$p),0755,true);file_put_contents($origin.'/'.$p,$body);}
 git(['add','.'],$origin);git(['commit','-m','base'],$origin);$old=git(['rev-parse','HEAD'],$origin);
 git(['clone',$origin,$root],$fixture);git(['remote','set-url','origin','https://github.com/FerdinandTJ/ruethiespatisserie.git'],$root);
 copy(dirname(__DIR__).'/tools/deploy-hpanel.sh',$base.'/ruethies-deploy/deploy.sh');
 copy(dirname(__DIR__).'/tools/deploy-hpanel-files.php',$base.'/ruethies-deploy/deploy-files.php');
 $phpWrapper=$fixture.'/bin/php-hosting';file_put_contents($phpWrapper,"#!/bin/sh\nexec ".escapeshellarg(PHP_BINARY)." -d disable_functions=proc_open,exec,shell_exec,system,passthru,popen \"\$@\"\n");chmod($phpWrapper,0755);
 if(trim(cmd(['which','flock'])[1])===''){file_put_contents($fixture.'/bin/flock',"#!/usr/bin/env python3\nimport fcntl,sys\ntry: fcntl.flock(int(sys.argv[-1]),fcntl.LOCK_EX|fcntl.LOCK_NB)\nexcept BlockingIOError: sys.exit(1)\n");chmod($fixture.'/bin/flock',0755);}
 $realGit=trim(cmd(['which','git'])[1]);
 file_put_contents($fixture.'/bin/git',"#!/bin/sh\nif [ \"\$1 \$2\" = 'fetch --no-tags' ]; then exec ".escapeshellarg($realGit)." fetch ".escapeshellarg($origin)." main:refs/remotes/origin/main; fi\nexec ".escapeshellarg($realGit)." \"\$@\"\n");chmod($fixture.'/bin/git',0755);
 file_put_contents($fixture.'/bin/curl',"#!/bin/sh\nwhile [ \"\$#\" -gt 0 ]; do if [ \"\$1\" = --output ]; then out=\$2; shift 2; else shift; fi; done\nif [ -f ".escapeshellarg($fixture.'/fail')." ]; then printf bad > \"\$out\"; printf 503; else printf '<html><urlset>fixture' > \"\$out\"; printf 200; fi\n");chmod($fixture.'/bin/curl',0755);
 $env=['PATH'=>$fixture.'/bin:'.getenv('PATH'),'HPANEL_PHP_CLI'=>$phpWrapper];
 file_put_contents($root.'/menu.json','[{"hosting":true}]');unlink($root.'/images/menu/old.webp');
 file_put_contents($root.'/index.html','<!-- FAQ:HTML:START -->hosting FAQ<!-- FAQ:HTML:END -->');
 file_put_contents($root.'/.htaccess',"# repo\n# DO NOT REMOVE THIS LINE AND THE LINES BELOW PWPROTECTID:test\nAuthType Basic\nRequire valid-user\n# DO NOT REMOVE THIS LINE AND THE LINES ABOVE test:PWPROTECTID\n");
 mkdir($base.'/ruethies-data',0700);file_put_contents($base.'/ruethies-data/accounts.json','KEEP AUTH');
 file_put_contents($origin.'/index.php','<?php echo "new";');file_put_contents($origin.'/index.html','new template <!-- FAQ:HTML:START -->repo<!-- FAQ:HTML:END -->');file_put_contents($origin.'/.htaccess',"# new rules\n");file_put_contents($origin.'/menu.json','[{"repo":true}]');file_put_contents($origin.'/images/menu/old.webp','changed');file_put_contents($origin.'/images/menu/new.webp','new asset');
 mkdir($origin.'/assets/new',0755,true);file_put_contents($origin.'/assets/new/site.css','body{}');
 git(['add','.'],$origin);git(['commit','-m','upgrade'],$origin);$sha=git(['rev-parse','HEAD'],$origin);
 $deploy=fn(string $branch,string $command)=>cmd(['bash',$base.'/ruethies-deploy/deploy.sh',$branch],null,$env+['SSH_ORIGINAL_COMMAND'=>$command]);
 [$code,$out,$err]=$deploy('main','deploy main '.$sha);ok($code===0,'successful deploy with PHP process functions disabled '.$err);
 ok((fileperms($root.'/assets')&0777)===0755&&(fileperms($root.'/assets/new')&0777)===0755,'new public directories remain readable');
 ok(file_get_contents($root.'/menu.json')==='[{"hosting":true}]','CMS JSON preserved');ok(!file_exists($root.'/images/menu/old.webp'),'deleted CMS image not revived');ok(file_exists($root.'/images/menu/new.webp'),'new repository asset installed');
 ok(str_contains(file_get_contents($root.'/index.html'),'hosting FAQ'),'generated FAQ preserved');ok(str_contains(file_get_contents($root.'/.htaccess'),'Require valid-user'),'hPanel auth preserved');ok(file_get_contents($base.'/ruethies-data/accounts.json')==='KEEP AUTH','private accounts preserved');ok(git(['rev-parse','HEAD'],$root)===$sha,'Git revision advanced');
 ok(count(glob($base.'/deploy-backups/cd-*/public.tar.gz'))===1,'backup created outside webroot');
 ok($deploy('main','deploy staging '.$sha)[0]!==0,'cross branch command rejected');ok($deploy('main','deploy main '.$sha.'; id')[0]!==0,'command injection rejected');ok($deploy('main','deploy main '.$old)[0]!==0,'stale revision rejected');
 file_put_contents($origin.'/index.php','<?php echo "next";');git(['add','.'],$origin);git(['commit','-m','next'],$origin);$next=git(['rev-parse','HEAD'],$origin);
 file_put_contents($fixture.'/fail','yes');ok($deploy('main','deploy main '.$next)[0]!==0,'failed smoke test rejects deploy');ok(git(['rev-parse','HEAD'],$root)===$sha,'failed deploy restores Git revision');ok(file_get_contents($root.'/index.php')==='<?php echo "new";','failed deploy restores code');ok(file_get_contents($root.'/menu.json')==='[{"hosting":true}]','rollback preserves CMS');unlink($fixture.'/fail');
 file_put_contents($root.'/index.php','hosting custom code');ok($deploy('main','deploy main '.$next)[0]!==0,'dirty application code stops deploy');
}finally{cmd(['rm','-rf',$fixture]);}
