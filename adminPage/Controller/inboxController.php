<?php
require_once __DIR__.'/../../car_management/auth.php';
header('Cache-Control: no-store');
if (!isset($_SESSION['admin_id'],$_SESSION['admin'])) {
    header('Location: ../../car_management/View/login.php');
    exit;
}
require_once __DIR__.'/../Model/db.php';
require_once __DIR__.'/../Model/Inbox.php';
$type = textInput($_GET,'type');
if (!in_array($type,['messages','feedback'],true)) {
    http_response_code(400);
    exit('Choose Contact Messages or Customer Feedback.');
}
$feedback = $type === 'feedback';
$title = $feedback ? 'Customer Feedback' : 'Contact Messages';
$inbox = new Inbox($pdo,$feedback);
$q = substr(textInput($_GET,'q'),0,1000);
$page = max(1,(int)($_GET['page'] ?? 1));
function inboxLink(int $page, int $confirm=0): string {
    global $type,$q;
    $query = ['type'=>$type,'q'=>$q,'page'=>$page];
    if ($confirm) $query['confirm']=$confirm;
    return 'inboxController.php?'.http_build_query($query);
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    postOnly();
    $id = filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
    $proof = textInput($_POST,'proof');
    if (!$id || $id<1 || !hash_equals(hash_hmac('sha256',"$type:$id",csrfToken()),$proof)) {
        http_response_code(403);
        exit('Invalid confirmation.');
    }
    $_SESSION['inbox_notice'] = $inbox->delete($id) ? 'Entry deleted.' : 'Entry already removed.';
    header('Location: '.inboxLink($page),true,303);
    exit;
}
$notice = $_SESSION['inbox_notice'] ?? '';
unset($_SESSION['inbox_notice']);
$result = $inbox->search($q,$page);
$page = $result['page'];
$confirm = (int)($_GET['confirm'] ?? 0);
require __DIR__.'/../View/inbox.php';
