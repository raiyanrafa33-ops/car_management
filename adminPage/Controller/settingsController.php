<?php
require __DIR__.'/auth.php';
require __DIR__.'/../Model/db.php';
require __DIR__.'/../Model/Admin.php';
header('Cache-Control: no-store');
function rejectChange($error){sendJson(['error'=>$error],400);}
$model=new Admin($pdo);
$id=(int)($_SESSION['admin_id']??0);
$row=$model->account($id);
if(!$row) sendJson(['error'=>'Sign in again.'],401);
if(!array_key_exists('email',$row)||!array_key_exists('display_name',$row)) rejectChange('Import Admin_Update.sql in phpMyAdmin first.');
$_SESSION['settings_key']=$_SESSION['settings_key']??bin2hex(random_bytes(32));
if($_SERVER['REQUEST_METHOD']==='GET'){
    sendJson(['name'=>$row['display_name']?:$row['username'],'username'=>$row['username'],'email'=>$row['email']??'','token'=>$_SESSION['settings_key']]);
}
if($_SERVER['REQUEST_METHOD']!=='POST')sendJson(['error'=>'POST required.'],405);
foreach(['token','name','username','email','current','new','confirm'] as $k){
    if(!is_string($_POST[$k]??null)||strpos($_POST[$k],chr(0))!==false)rejectChange('Check the form fields.');
}
if(!hash_equals($_SESSION['settings_key'],$_POST['token']))rejectChange('Refresh the page.');
if(!password_verify($_POST['current'],$row['password_hash']))rejectChange('Current password is incorrect.');
$name=trim($_POST['name']);
$user=trim($_POST['username']);
$email=trim($_POST['email']);
$new=$_POST['new'];
if(!preg_match('/^[^<>\\p{Cc}]{1,100}$/u',$name))rejectChange('Enter a valid display name.');
if(!preg_match('/^[\\p{L}\\p{M}0-9_. -]{1,50}$/u',$user))rejectChange('Use letters, numbers, spaces, dots, underscores or hyphens for the username.');
if($email!=='' && (strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)))rejectChange('Enter a valid email.');
if($model->taken($id,$user)||($email!==''&&$model->taken($id,$email)))rejectChange('That username or email is already in use.');
if($new!==$_POST['confirm'])rejectChange('The passwords do not match.');
$hash=$row['password_hash'];
if($new!==''){
    if(!preg_match('/^.{8,}$/usD',$new)||strlen($new)>72||trim($new)==='')rejectChange('Use 8 or more characters, up to 72 bytes.');
    if(password_verify($new,$hash))rejectChange('Choose a different password.');
    $hash=password_hash($new,PASSWORD_DEFAULT);
}
if(!$model->save($id,$name,$user,$email?:null,$hash,$row['password_hash']))rejectChange('No changes saved. Refresh and check the fields.');
$_SESSION=[];
session_destroy();
sendJson(['ok'=>true]);
