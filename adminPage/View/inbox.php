<?php if (!isset($inbox)) {http_response_code(404);exit;} ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> | CarSphere</title>
<link rel="stylesheet" href="../View/admin.css">
<style>
.inbox{max-width:1100px;margin:0 auto;padding:28px 20px}
.tools,.paging,.actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.tools{margin:20px 0}.tools input{flex:1;min-width:190px}
.entry{background:#fff;padding:21px;margin:14px 0;border:1px solid #e1e3ed;border-radius:10px;overflow-wrap:anywhere}
.entry h3{font-size:17px;margin:0 0 6px}.entry p{white-space:pre-wrap;line-height:1.65;font-size:15px}
.entry time,.sub{color:#575f73;font-size:13px}.actions{justify-content:space-between}
.stars{color:#995800;letter-spacing:1px}.danger{color:#ae1d33;font-weight:bold;text-decoration:none}
button.danger{border:none;background:#a81c31;color:white;border-radius:5px;padding:10px}
button{cursor:pointer}.inbox a:not(.danger,.outline-button){color:navy}.paging{margin:24px 0}
.notice{background:#e3f7ec;color:#125138;padding:14px} .entry:target{border-color:#a81c31;scroll-margin-top:100px}
</style></head>
<body>
<header class="topbar"><div class="brand"><div><h1>CarSphere</h1><p>ADMINISTRATION</p></div></div>
<a class="logout-link" href="../View/admin.html">Back to dashboard</a></header>
<main class="inbox">
<div class="actions"><div><p class="eyebrow">CUSTOMER CARE</p><h2><?= e($title) ?> (<?= $result['total'] ?>)</h2></div>
<a class="outline-button" href="?type=<?= $feedback?'messages':'feedback' ?>"><?= $feedback?'Contact Messages':'Customer Feedback' ?> →</a></div>
<form class="tools" method="get">
<input type="hidden" name="type" value="<?= $type ?>">
<input class="table-search" name="q" type="search" maxlength="200" aria-label="Search entries" placeholder="Search by name, email or message" value="<?= e($q) ?>">
<button class="primary-button">Search</button><a href="?type=<?= $type ?>"><?= $q===''?'Refresh':'Clear' ?></a></form>
<?php if ($notice): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif; ?>
<?php if (!$result['total']): ?><div class="entry"><?= $q!==''?'No matching entries.':'No entries yet.' ?></div><?php endif; ?>
<?php foreach ($result['rows'] as $row): $id=(int)$row['id']; ?>
<article class="entry" id="item<?= $id ?>">
<div class="actions"><div><h3><?= e($row['name']) ?></h3><span class="sub"><?= e($row['email']) ?></span></div>
<time><?= e($row['created_at']) ?></time></div>
<?php if ($feedback): $rating=max(0,min(5,(int)$row['rating'])); ?>
<p class="stars"><?= str_repeat('★',$rating).str_repeat('☆',5-$rating) ?> · <?= $rating ?>/5</p>
<?php endif; ?>
<p><?= e($row['message']) ?></p>
<?php if ($confirm===$id): ?>
<form class="actions" method="post" action="<?= e(inboxLink($page)) ?>">
<input type="hidden" name="id" value="<?= $id ?>">
<input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="proof" value="<?= hash_hmac('sha256',"$type:$id",csrfToken()) ?>">
<strong>Delete this entry permanently?</strong>
<a href="<?= e(inboxLink($page)) ?>#item<?= $id ?>">Cancel</a>
<button class="danger">Confirm Delete</button></form>
<?php else: ?>
<a class="danger" href="<?= e(inboxLink($page,$id)) ?>#item<?= $id ?>">Delete</a>
<?php endif; ?></article>
<?php endforeach; ?>
<?php if ($result['pages']>1): ?><div class="paging">
<?php if($page>1): ?><a href="<?= e(inboxLink($page-1)) ?>">← Previous</a><?php endif; ?>
Page <?= $page ?> of <?= $result['pages'] ?>
<?php if($page<$result['pages']): ?><a href="<?= e(inboxLink($page+1)) ?>">Next →</a><?php endif; ?>
</div><?php endif; ?>
</main></body></html>
