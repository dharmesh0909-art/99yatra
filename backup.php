<?php
// Backup of the database (SQL, gzip) and the uploaded files (zip).
//  Daily cron on the host:   php /path/to/htdocs/backup.php
//  Or a web cron:            https://your-site/backup.php?key=BACKUP_KEY   (set BACKUP_KEY in config.php first)
require __DIR__.'/config.php';
if(PHP_SAPI!=='cli'){header('Content-Type: text/plain; charset=utf-8');header('X-Robots-Tag: noindex');
 if(!defined('BACKUP_KEY')||BACKUP_KEY===''||!hash_equals((string)BACKUP_KEY,(string)($_GET['key']??'')))exit("Not allowed.\n");}
@set_time_limit(300);date_default_timezone_set('Asia/Kolkata');
$keep=defined('BACKUP_KEEP')?max(1,(int)BACKUP_KEEP):7;$dir=(defined('BACKUP_DIR')&&BACKUP_DIR!=='')?rtrim(BACKUP_DIR,'/'):__DIR__.'/backups';$stamp=date('Ymd-His').'-'.bin2hex(random_bytes(6)); // random part: the file cannot be guessed even if the folder is reachable
if(!is_dir($dir)&&!@mkdir($dir,0750,true))exit("Could not create the backup folder $dir\n");
file_put_contents($dir.'/.htaccess',"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");@file_put_contents($dir.'/index.html','');
$db=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$sqlf=$dir.'/db-'.$stamp.'.sql'.(function_exists('gzopen')?'.gz':'');$gz=substr($sqlf,-3)==='.gz';
$out=$gz?gzopen($sqlf,'wb6'):fopen($sqlf,'wb');$w=function($t)use($out,$gz){$gz?gzwrite($out,$t):fwrite($out,$t);};
$w("-- 99yatra backup $stamp\nSET NAMES utf8mb4;SET FOREIGN_KEY_CHECKS=0;\n");
$rowsN=0;$tables=$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach($tables as $t){$w("\nDROP TABLE IF EXISTS `$t`;\n".$db->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1].";\n");
 $st=$db->query("SELECT * FROM `$t`",PDO::FETCH_NUM);$buf=[];
 while($r=$st->fetch()){$buf[]='('.implode(',',array_map(function($v)use($db){return $v===null?'NULL':$db->quote((string)$v);},$r)).')';$rowsN++;
  if(count($buf)>=200){$w("INSERT INTO `$t` VALUES ".implode(',',$buf).";\n");$buf=[];}}
 if($buf)$w("INSERT INTO `$t` VALUES ".implode(',',$buf).";\n");}
$w("\nSET FOREIGN_KEY_CHECKS=1;\n-- end\n");$gz?gzclose($out):fclose($out);
echo "Database: ".basename($sqlf).' ('.count($tables)." tables, $rowsN rows, ".round(filesize($sqlf)/1024)." KB)\n";
$zipf=null;
if(class_exists('ZipArchive')){$zipf=$dir.'/files-'.$stamp.'.zip';$z=new ZipArchive();if($z->open($zipf,ZipArchive::CREATE)===true){$n=0;
 foreach(['uploads','private'] as $d){$p=__DIR__.'/'.$d;if(!is_dir($p))continue;foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p,FilesystemIterator::SKIP_DOTS)) as $f){if($f->isFile()&&$f->getFilename()!=='.htaccess'){$z->addFile($f->getPathname(),$d.'/'.substr($f->getPathname(),strlen($p)+1));$n++;}}}
 $z->close();echo "Files: ".basename($zipf)." ($n files, ".round(filesize($zipf)/1024)." KB)\n";}else{$zipf=null;echo "Files: could not create the zip\n";}}
else echo "Files: ZipArchive is not available on this host, only the database was saved\n";
foreach(['db-*','files-*'] as $g){$l=glob($dir.'/'.$g);rsort($l);foreach(array_slice($l,$keep) as $old)@unlink($old);}
if(defined('BACKUP_FTP_HOST')&&BACKUP_FTP_HOST!==''&&function_exists('ftp_connect')){
 $c=@ftp_connect(BACKUP_FTP_HOST,21,20);if($c&&@ftp_login($c,BACKUP_FTP_USER,BACKUP_FTP_PASS)){ftp_pasv($c,true);$base=rtrim(defined('BACKUP_FTP_DIR')?BACKUP_FTP_DIR:'/','/').'/';$ok=0;
  foreach(array_filter([$sqlf,$zipf]) as $f)if(@ftp_put($c,$base.basename($f),$f,FTP_BINARY))$ok++;
  echo "Off-server copy: $ok file(s) uploaded\n";ftp_close($c);}else echo "Off-server copy FAILED: could not connect or log in\n";}
else echo "Off-server copy: not set up (a backup kept only on this server will not survive losing the server)\n";
