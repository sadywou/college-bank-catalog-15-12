<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$allowedTypes = ['help', 'skill', 'request'];
$allowedSort = [
    'created_at' => 'o.created_at',
    'title' => 'o.title',
];

$q = trim((string)($_GET['q'] ?? ''));
$type = trim((string)($_GET['type'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$sort = (string)($_GET['sort'] ?? 'created_at');
$dir = strtolower((string)($_GET['dir'] ?? 'desc'));

if (mb_strlen($q) > 100) {
    $q = mb_substr($q, 0, 100);
}
if (!in_array($type, $allowedTypes, true)) {
    $type = '';
}
$sort = isset($allowedSort[$sort]) ? $sort : 'created_at';
$dir = $dir === 'asc' ? 'ASC' : 'DESC';

$categories = $pdo->query(
    "SELECT DISTINCT category FROM offers WHERE status = 'active' ORDER BY category"
)->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($category, $categories, true)) {
    $category = '';
}

$where = ["o.status = ?"];
$params = ['active'];

if ($q !== '') {
    $where[] = "(o.title LIKE ? ESCAPE '\\' OR o.description LIKE ? ESCAPE '\\')";
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
    $params[] = '%' . $escaped . '%';
    $params[] = '%' . $escaped . '%';
}
if ($type !== '') {
    $where[] = 'o.type = ?';
    $params[] = $type;
}
if ($category !== '') {
    $where[] = 'o.category = ?';
    $params[] = $category;
}

$sql = 'SELECT o.id, o.title, o.description, o.type, o.category, o.created_at, u.name AS author
        FROM offers o
        JOIN users u ON u.id = o.user_id
        WHERE ' . implode(' AND ', $where) .
        ' ORDER BY ' . $allowedSort[$sort] . ' ' . $dir . ', o.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$offers = $stmt->fetchAll();

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$typeLabels = [
    'help' => 'Помощь',
    'skill' => 'Навык',
    'request' => 'Запрос',
];
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Колледж.Банк — каталог публикаций</title>
<style>
:root{font-family:Arial,sans-serif;color:#202938;background:#f3f6fb}
*{box-sizing:border-box}body{margin:0}.wrap{max-width:1100px;margin:0 auto;padding:28px 18px}
header{background:#173b68;color:white;padding:28px 0}header .wrap{padding-top:0;padding-bottom:0}
h1{margin:0 0 8px}.sub{color:#d8e6f7;margin:0}
.panel{background:white;border:1px solid #dce4ef;border-radius:12px;padding:18px;margin:22px 0}
form{display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr auto auto;gap:10px;align-items:end}
label{display:block;font-size:13px;font-weight:bold;margin-bottom:6px}
input,select,button,.reset{width:100%;padding:11px;border:1px solid #c7d2e1;border-radius:7px;background:white;font-size:14px}
button{background:#1d5b9e;color:white;border:0;font-weight:bold;cursor:pointer}.reset{text-decoration:none;text-align:center;color:#244b75}
.results{display:flex;justify-content:space-between;align-items:center;margin:20px 0 12px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:15px}
.card{background:white;border:1px solid #dce4ef;border-radius:12px;padding:18px;box-shadow:0 2px 8px #172b4d0b}
.card h2{font-size:19px;margin:10px 0}.meta{font-size:13px;color:#66758a;display:flex;gap:10px;flex-wrap:wrap}
.tag{display:inline-block;background:#e8f1fb;color:#174b7d;padding:5px 9px;border-radius:20px;font-size:12px}
.desc{line-height:1.5;color:#39475a;white-space:pre-wrap}
.empty{background:white;border:1px dashed #b7c5d8;border-radius:12px;padding:30px;text-align:center;color:#66758a}
@media(max-width:850px){form{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:480px){form{grid-template-columns:1fr}.results{display:block}}
</style>
</head>
<body>
<header><div class="wrap"><h1>Колледж.Банк</h1><p class="sub">Каталог публикаций: помощь, навыки и запросы</p></div></header>
<main class="wrap">
<section class="panel" aria-label="Поиск и фильтры">
<form method="get" action="">
<div><label for="q">Поиск по названию и описанию</label><input id="q" name="q" type="search" maxlength="100" value="<?= h($q) ?>" placeholder="Например, математика"></div>
<div><label for="type">Тип</label><select id="type" name="type"><option value="">Все типы</option><?php foreach ($allowedTypes as $item): ?><option value="<?= h($item) ?>" <?= $type === $item ? 'selected' : '' ?>><?= h($typeLabels[$item]) ?></option><?php endforeach; ?></select></div>
<div><label for="category">Категория</label><select id="category" name="category"><option value="">Все категории</option><?php foreach ($categories as $item): ?><option value="<?= h((string)$item) ?>" <?= $category === $item ? 'selected' : '' ?>><?= h((string)$item) ?></option><?php endforeach; ?></select></div>
<div><label for="sort">Сортировать</label><select id="sort" name="sort"><option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>По дате</option><option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>По названию</option></select></div>
<div><label for="dir">Направление</label><select id="dir" name="dir"><option value="desc" <?= $dir === 'DESC' ? 'selected' : '' ?>>По убыванию</option><option value="asc" <?= $dir === 'ASC' ? 'selected' : '' ?>>По возрастанию</option></select></div>
<div><button type="submit">Найти</button></div><div><a class="reset" href="index.php">Сбросить</a></div>
</form>
</section>
<div class="results"><strong>Найдено публикаций: <?= count($offers) ?></strong><span class="meta">Показаны только активные публикации</span></div>
<?php if (!$offers): ?>
<div class="empty">По заданным условиям публикации не найдены. Измените запрос или сбросьте фильтры.</div>
<?php else: ?>
<section class="cards">
<?php foreach ($offers as $offer): ?>
<article class="card">
<span class="tag"><?= h($typeLabels[$offer['type']] ?? $offer['type']) ?></span>
<h2><?= h($offer['title']) ?></h2>
<p class="meta"><span>Автор: <?= h($offer['author']) ?></span><span>Категория: <?= h($offer['category']) ?></span></p>
<p class="desc"><?= h($offer['description']) ?></p>
<p class="meta">Дата: <?= h(date('d.m.Y', strtotime($offer['created_at']))) ?></p>
</article>
<?php endforeach; ?>
</section>
<?php endif; ?>
</main>
</body>
</html>
