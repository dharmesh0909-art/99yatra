<?php
/* Open an encrypted 99yatra backup (.y99bak) made from CRM → Dashboard → Backup.
   Usage (on the server or any PC with PHP):  php restore_backup.php 99yatra-db-....y99bak > backup.sql
   It asks for the backup password. Then load it:  sudo mysql yatra < backup.sql */
if (PHP_SAPI !== 'cli') exit("Run from the command line.\n");
$f = $argv[1] ?? ''; if (!is_file($f)) { fwrite(STDERR, "Usage: php restore_backup.php FILE.y99bak > backup.sql\n"); exit(1); }
$b = file_get_contents($f); if (substr($b, 0, 7) !== 'Y99BAK1') { fwrite(STDERR, "Not a 99yatra backup file.\n"); exit(1); }
fwrite(STDERR, 'Backup password: '); $p = trim((string)fgets(STDIN));
$salt = substr($b, 7, 16); $iv = substr($b, 23, 12); $tag = substr($b, 35, 16);
$z = openssl_decrypt(substr($b, 51), 'aes-256-gcm', hash_pbkdf2('sha256', $p, $salt, 200000, 32, true), OPENSSL_RAW_DATA, $iv, $tag);
if ($z === false) { fwrite(STDERR, "Wrong password or damaged file.\n"); exit(1); }
echo gzdecode($z);
