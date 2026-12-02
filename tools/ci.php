<?php
// CI-only test runner. No deployment, secrets, hosting changes or provider calls.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=dirname(__DIR__);chdir($root);
$group=$argv[1]??'all';
$allowed=['all','lint','php','javascript','routing','po'];
if(!in_array($group,$allowed,true)){fwrite(STDERR,"Usage: php tools/ci.php [all|lint|php|javascript|routing|po]\n");exit(2);}
$logRoot=getenv('CI_LOG_DIR')?:sys_get_temp_dir().'/ruethies-ci-'.bin2hex(random_bytes(5));
if(!is_dir($logRoot)&&!mkdir($logRoot,0700,true)){fwrite(STDERR,"Cannot create CI log directory.\n");exit(1);}
$failures=[];$passed=0;$skipped=[];
function ci_run(array $command,string $label): void {
 global $logRoot,$failures,$passed;
 $file=$logRoot.'/'.preg_replace('/[^a-zA-Z0-9._-]+/','-',$label).'.log';
 echo "\n>>> $label\n";
 if(getenv('GITHUB_ACTIONS')==='true')echo "::group::$label\n";
 $start=microtime(true);
 $process=proc_open($command,[0=>['file','/dev/null','r'],1=>['file',$file,'w'],2=>['redirect',1]],$pipes);
 if(!is_resource($process))$code=1;else $code=proc_close($process);
 if(is_file($file))readfile($file);
 printf("%s: %s (%.2fs)\n",$code===0?'PASS':'FAIL',$label,microtime(true)-$start);
 if(getenv('GITHUB_ACTIONS')==='true')echo "::endgroup::\n";
 if($code!==0)$failures[]=$label;else $passed++;
}
function ci_skip(string $label):void{global $skipped;$skipped[]=$label;echo "SKIP (not available on this branch): $label\n";}
try {
 if($group==='all'||$group==='lint'){
  $p=proc_open(['git','ls-files','-z'],[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
  if(!is_resource($p))throw new RuntimeException('Cannot enumerate tracked files.');
  $raw=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
  if(proc_close($p)!==0)throw new RuntimeException('git ls-files failed.');
  $files=array_filter(explode("\0",$raw));$files[]='tools/ci.php';
  foreach(array_unique($files)as$file){
   $extension=pathinfo($file,PATHINFO_EXTENSION);
   if(!in_array($extension,['php','js','cjs','json','sh'],true))continue;
   if(!is_file($file))throw new RuntimeException('Tracked source file is missing: '.$file);
   if($extension==='php')ci_run([PHP_BINARY,'-l',$file],'syntax-'.$file);
   elseif($extension==='sh')ci_run(['bash','-n',$file],'syntax-'.$file);
   elseif($extension==='js'||$extension==='cjs')ci_run(['node','--check',$file],'syntax-'.$file);
   else{json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);echo "PASS: JSON syntax $file\n";}
  }
 }
 if($group==='all'||$group==='php'){
  foreach(['curl','dom','fileinfo','gd','mbstring','openssl','pcntl','posix','simplexml']as$extension)if(!extension_loaded($extension))throw new RuntimeException('Missing PHP extension: '.$extension);
  $tests=['catalog','whatsapp','seo-check','seo-public','security-auth','security-resources','security-upgrade','categories','categories-http','menu-copy-upgrade','menu-photo-delete','admin-ui','articles','article-images','article-visual','deploy-hpanel'];
  foreach($tests as$name){$file='tests/'.$name.'.php';if(!is_file($file))throw new RuntimeException('Required test is missing: '.$file);ci_run([PHP_BINARY,$file],$name);}
  // Newer shared SEO tests are not yet present on the older staging code line.
  foreach(['seo-metadata','seo-audit','seo-local-content']as$name){$file='tests/'.$name.'.php';if(is_file($file))ci_run([PHP_BINARY,$file],$name);else ci_skip($file);}
 }
 if($group==='all'||$group==='javascript'){
  $tests=glob('tests/*.cjs')?:[];if(!$tests)throw new RuntimeException('JavaScript test suite is missing.');sort($tests);
  foreach($tests as$file)ci_run(['node',$file],basename($file,'.cjs'));
 }
 if($group==='routing'){
  // Existing Apache fixtures need Apache modules + PHP CGI; see docs/CI-CD.
  foreach(['security-routing','seo-routing']as$name)ci_run([PHP_BINARY,'tests/'.$name.'.php'],$name);
  if(is_file('tests/po-apache-routing.php'))ci_run([PHP_BINARY,'tests/po-apache-routing.php'],'po-apache-routing');
 }
 if($group==='po'){
  $dsn=getenv('PO_TEST_DSN')?:'';
  if(!preg_match('~\Amysql:(?:host=(?:127\.0\.0\.1|localhost);|unix_socket=/[^;]+;)~D',$dsn))throw new RuntimeException('PO_TEST_DSN must point to an isolated local test database.');
  if(!extension_loaded('pdo_mysql'))throw new RuntimeException('Missing PHP extension: pdo_mysql');
  if(!is_file('tests/po-midtrans.php'))throw new RuntimeException('Staging Midtrans fixture is missing.');
  ci_run([PHP_BINARY,'tests/po-midtrans.php'],'po-midtrans');
 }
} catch(Throwable $e){$failures[]=$e->getMessage();fwrite(STDERR,"ERROR: ".$e->getMessage()."\n");}
$summary="\n## CI: $group\n\nPassed commands: $passed. Failures: ".count($failures).". Optional tests unavailable: ".count($skipped).".\n";
foreach($failures as$f)$summary.="- FAIL: ".str_replace(["\n","\r"],[' ',' '],$f)."\n";
foreach($skipped as$f)$summary.="- Optional test absent: $f\n";
echo $summary."Logs: $logRoot\n";
if(($file=getenv('GITHUB_STEP_SUMMARY'))!==false&&$file!=='')file_put_contents($file,$summary,FILE_APPEND|LOCK_EX);
exit($failures?1:0);
