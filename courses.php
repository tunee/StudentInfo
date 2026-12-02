<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$user = requireAdmin($db);
require __DIR__ . '/course-schema.php';
$errors = []; $name = ''; $id = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf();
    $action = (string)($_POST['action'] ?? '');
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    if ($action === 'delete') {
        $stmt = $db->prepare('DELETE FROM courses WHERE id = ? AND NOT EXISTS (SELECT 1 FROM course_registrations WHERE course_id = courses.id)');
        $stmt->execute([$id]);
        if ($stmt->rowCount()) { $_SESSION['course_notice'] = 'Course deleted.'; header('Location: courses.php'); exit; }
        $errors[] = 'Course not found or has registrations. Students must withdraw before it can be deleted.';
        $id = 0;
    } elseif ($action === 'save') {
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '' || strlen($name) > 120) $errors[] = 'Enter a course name of up to 120 bytes.';
        if (!$errors) {
            try {
                if ($id > 0) {
                    $stmt = $db->prepare('UPDATE courses SET name = ? WHERE id = ?');
                    $stmt->execute([$name, $id]);
                    if (!$stmt->rowCount()) { $errors[] = 'Course not found.'; }
                } else {
                    $stmt = $db->prepare('INSERT INTO courses (name) VALUES (?)');
                    $stmt->execute([$name]);
                }
                if (!$errors) { $_SESSION['course_notice'] = $id ? 'Course updated.' : 'Course added.'; header('Location: courses.php'); exit; }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') $errors[] = 'That course name is already in use.'; else throw $e;
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT) ?: 0;
    $stmt = $db->prepare('SELECT name FROM courses WHERE id = ?'); $stmt->execute([$id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($course) $name = $course['name']; else { $id = 0; $errors[] = 'Course not found.'; }
}
$courses = $db->query('SELECT c.id, c.name, COUNT(r.user_id) AS registrations FROM courses c LEFT JOIN course_registrations r ON r.course_id = c.id GROUP BY c.id ORDER BY c.name COLLATE NOCASE')->fetchAll(PDO::FETCH_ASSOC);
$notice = $_SESSION['course_notice'] ?? ''; unset($_SESSION['course_notice']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Manage courses - StudentHub</title><link rel="stylesheet" href="style.css"></head><body>
<header class="topbar"><div class="brand"><span class="brand-icon">S</span><strong>StudentHub</strong></div><nav class="account-nav"><span><?= h($user['username']) ?></span><a href="admin.php">Admin dashboard</a><a href="index.php">Directory</a></nav></header>
<main class="container"><div class="intro"><div><h1>Manage courses</h1><p>Create and maintain the course catalogue.</p></div></div>
<?php if ($notice): ?><div class="notice" role="status"><?= h($notice) ?></div><?php endif; ?>
<?php if ($errors): ?><div class="errors" role="alert"><?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?></div><?php endif; ?>
<div class="layout"><section class="panel"><div class="panel-head"><h2>Courses</h2></div>
<?php if (!$courses): ?><div class="empty"><p>No courses yet.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>COURSE</th><th>REGISTRATIONS</th><th>ACTIONS</th></tr></thead><tbody>
<?php foreach ($courses as $course): ?><tr><td><?= h($course['name']) ?></td><td><?= (int)$course['registrations'] ?></td><td><div class="actions"><a href="?edit=<?= (int)$course['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this course?');"><input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$course['id'] ?>"><button class="delete" type="submit">Delete</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section><section class="panel"><div class="panel-head"><h2><?= $id ? 'Edit course' : 'Add course' ?></h2></div><form method="post" class="student-form"><input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$id ?>"><label for="name">Course name</label><input id="name" name="name" maxlength="120" required value="<?= h($name) ?>"><button class="button primary submit"><?= $id ? 'Save changes' : 'Add course' ?></button><?php if ($id): ?><a class="cancel" href="courses.php">Cancel editing</a><?php endif; ?></form></section></div></main></body></html>
