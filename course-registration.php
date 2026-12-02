<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$user = requireUser($db);
require __DIR__ . '/course-schema.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf();
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'register') {
        $stmt = $db->prepare('INSERT OR IGNORE INTO course_registrations (course_id, user_id) SELECT id, ? FROM courses WHERE id = ?');
        $stmt->execute([$user['id'], $id]);
        if ($stmt->rowCount()) $_SESSION['registration_notice'] = 'Course registration complete.';
        else $errors[] = 'Course not found or already registered.';
    } elseif ($action === 'withdraw') {
        $stmt = $db->prepare('DELETE FROM course_registrations WHERE course_id = ? AND user_id = ?');
        $stmt->execute([$id, $user['id']]);
        if ($stmt->rowCount()) $_SESSION['registration_notice'] = 'You withdrew from the course.';
        else $errors[] = 'Registration not found.';
    } else $errors[] = 'Invalid action.';
    if (!$errors) { header('Location: course-registration.php'); exit; }
}
$stmt = $db->prepare('SELECT c.id, c.name, r.user_id IS NOT NULL AS registered FROM courses c LEFT JOIN course_registrations r ON r.course_id = c.id AND r.user_id = ? ORDER BY c.name COLLATE NOCASE');
$stmt->execute([$user['id']]); $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
$notice = $_SESSION['registration_notice'] ?? ''; unset($_SESSION['registration_notice']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Course registration - StudentHub</title><link rel="stylesheet" href="style.css"></head><body>
<header class="topbar"><div class="brand"><span class="brand-icon">S</span><strong>StudentHub</strong></div><nav class="account-nav"><span><?= h($user['username']) ?></span><a href="index.php">Directory</a><?php if ($user['role'] === 'admin'): ?><a href="courses.php">Manage courses</a><?php endif; ?></nav></header>
<main class="container"><div class="intro"><div><h1>Course registration</h1><p>Browse courses and manage your registrations.</p></div></div>
<?php if ($notice): ?><div class="notice" role="status"><?= h($notice) ?></div><?php endif; ?>
<?php if ($errors): ?><div class="errors" role="alert"><?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?></div><?php endif; ?>
<section class="panel"><div class="panel-head"><h2>Available courses</h2></div>
<?php if (!$courses): ?><div class="empty"><p>No courses available yet.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>COURSE</th><th>STATUS</th><th>ACTION</th></tr></thead><tbody>
<?php foreach ($courses as $course): ?><tr><td><?= h($course['name']) ?></td><td><?= $course['registered'] ? 'Registered' : 'Available' ?></td><td><div class="actions"><form method="post"><input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>"><input type="hidden" name="id" value="<?= (int)$course['id'] ?>"><input type="hidden" name="action" value="<?= $course['registered'] ? 'withdraw' : 'register' ?>"><button type="submit"><?= $course['registered'] ? 'Withdraw' : 'Register' ?></button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section></main></body></html>
