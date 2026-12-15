<?php
declare(strict_types=1);

$dbFile = __DIR__ . '/database.sqlite';
$pdo = new PDO('sqlite:' . $dbFile, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS offers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    type TEXT NOT NULL CHECK(type IN ('help','skill','request')),
    category TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active','closed')),
    created_at TEXT NOT NULL,
    FOREIGN KEY(user_id) REFERENCES users(id)
)");

$count = (int)$pdo->query('SELECT COUNT(*) FROM offers')->fetchColumn();
if ($count === 0) {
    $pdo->beginTransaction();
    try {
        $pdo->exec("INSERT INTO users (name) VALUES
            ('Анна Петрова'), ('Иван Смирнов'), ('Мария Кузнецова'), ('Дмитрий Иванов')");
        $insert = $pdo->prepare('INSERT INTO offers
            (user_id,title,description,type,category,status,created_at)
            VALUES (?,?,?,?,?,?,?)');
        $samples = [
            [1,'Помощь с математикой','Объясню производные, интегралы и помогу подготовиться к контрольной.','help','Математика','active','2026-03-10 12:00:00'],
            [2,'Основы Python','Могу провести вводное занятие по Python и разобрать простые задачи.','skill','Программирование','active','2026-03-12 09:30:00'],
            [3,'Нужна помощь с английским','Ищу напарника для разговорной практики и повторения грамматики.','request','Иностранные языки','active','2026-03-15 15:20:00'],
            [4,'Создание сайтов на HTML и CSS','Поделюсь навыками вёрстки адаптивных страниц и основами CSS.','skill','Программирование','active','2026-03-18 10:00:00'],
            [1,'Подготовка к экзамену по физике','Помогу повторить механику и решить задачи по электричеству.','help','Физика','active','2026-03-20 14:45:00'],
            [2,'Ищу команду для проекта','Нужны участники для учебного проекта по разработке веб-приложения.','request','Проектная работа','closed','2026-03-21 08:15:00'],
            [3,'Графический дизайн','Покажу основы композиции и работы с макетами.','skill','Дизайн','active','2026-03-22 11:10:00'],
        ];
        foreach ($samples as $row) {
            $insert->execute($row);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
