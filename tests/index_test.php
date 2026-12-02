<?php

declare(strict_types=1);

// Run with: php tests/index_test.php. Each request uses a separate temporary database.
if (($argv[1] ?? '') === '--request') {
    $dir = $argv[2];
    $request = json_decode(base64_decode($argv[3]), true, 512, JSON_THROW_ON_ERROR);
    session_save_path($dir);
    session_id('testsession');
    session_start();
    $_SESSION = ['token' => 'test-token'];
    if (!empty($request['authenticated'])) $_SESSION['user_id'] = 1;
    session_write_close();
    $db = new PDO('sqlite:' . $dir . '/students.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, role TEXT)");
    $db->exec("INSERT INTO users VALUES (1, 'Test User', 'user')");
    $db->exec('CREATE TABLE students (id INTEGER PRIMARY KEY AUTOINCREMENT, student_number TEXT NOT NULL UNIQUE, name TEXT NOT NULL, email TEXT NOT NULL, course TEXT NOT NULL, year_level INTEGER NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
    foreach ($request['students'] ?? [] as $student) {
        $stmt = $db->prepare('INSERT INTO students (student_number, name, email, course, year_level) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute($student);
    }
    $db = null;
    $_SERVER['REQUEST_METHOD'] = $request['method'] ?? 'GET';
    $_GET = $request['get'] ?? [];
    $_POST = $request['post'] ?? [];
    require $dir . '/index.php';
    exit;
}

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function request(array $request): array
{
    $dir = sys_get_temp_dir() . '/studentinfo-test-' . bin2hex(random_bytes(8));
    if (!mkdir($dir)) throw new RuntimeException('Cannot create test directory');
    try {
        copy(__DIR__ . '/../index.php', $dir . '/index.php');
        copy(__DIR__ . '/../auth.php', $dir . '/auth.php');
        copy(__DIR__ . '/../weather.php', $dir . '/weather.php');
        $command = [PHP_BINARY, __FILE__, '--request', $dir, base64_encode(json_encode($request, JSON_THROW_ON_ERROR))];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Cannot start PHP');
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $status = proc_close($process);
        check($status === 0 && $error === '', 'Request failed: ' . $error);
        $db = new PDO('sqlite:' . $dir . '/students.sqlite');
        $students = $db->query('SELECT student_number, name, email, course, year_level FROM students ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $db = null;
        return [$output, $students];
    } finally {
        foreach (glob($dir . '/*') ?: [] as $file) unlink($file);
        rmdir($dir);
    }
}

$tests = [];
$tests['guest page and footer'] = function (): void {
    [$html] = request([]);
    check(str_contains($html, 'Welcome to StudentHub'), 'Guest welcome missing');
    check(str_contains($html, '&copy; ' . date('Y') . ' / ' . ((int) date('Y') + 1) . ' StudentHub'), 'Footer years missing');
};
$tests['authenticated empty directory'] = function (): void {
    [$html] = request(['authenticated' => true]);
    check(str_contains($html, 'No students yet'), 'Empty directory message missing');
    check(str_contains($html, '&copy; ' . date('Y') . ' / ' . ((int) date('Y') + 1) . ' StudentHub'), 'Signed-in footer years missing');
};
$tests['save valid student at upper year boundary'] = function (): void {
    [$html, $students] = request(['authenticated' => true, 'method' => 'POST', 'post' => ['token' => 'test-token', 'action' => 'save', 'student_number' => ' S1 ', 'name' => ' Alice ', 'email' => 'alice@example.com', 'course' => 'CS', 'year_level' => '6']]);
    check(count($students) === 1 && $students[0]['student_number'] === 'S1' && $students[0]['name'] === 'Alice' && (int) $students[0]['year_level'] === 6, 'Valid student was not saved correctly');
};
$tests['reject empty and invalid fields'] = function (): void {
    [$html, $students] = request(['authenticated' => true, 'method' => 'POST', 'post' => ['token' => 'test-token', 'action' => 'save', 'year_level' => '0']]);
    foreach (['Student ID, name and course are required.', 'Enter a valid email address.', 'Choose a valid year level.'] as $message) check(str_contains($html, $message), 'Missing validation: ' . $message);
    check($students === [], 'Invalid student was saved');
};
$tests['reject overlong input'] = function (): void {
    [$html, $students] = request(['authenticated' => true, 'method' => 'POST', 'post' => ['token' => 'test-token', 'action' => 'save', 'student_number' => str_repeat('x', 51), 'name' => 'Alice', 'email' => 'alice@example.com', 'course' => 'CS', 'year_level' => '1']]);
    check(str_contains($html, 'One or more fields are too long.') && $students === [], 'Overlong input was accepted');
};
$tests['reject invalid csrf token'] = function (): void {
    [$html, $students] = request(['authenticated' => true, 'method' => 'POST', 'post' => ['action' => 'delete', 'id' => 1], 'students' => [['S1', 'Alice', 'alice@example.com', 'CS', 1]]]);
    check(str_contains($html, 'Invalid request token.') && count($students) === 1, 'CSRF request was not rejected');
};
$tests['search escapes reflected input'] = function (): void {
    [$html] = request(['authenticated' => true, 'get' => ['q' => '<script>']]);
    check(str_contains($html, '&lt;script&gt;') && !str_contains($html, '<script>'), 'Search input was not escaped');
    check(str_contains($html, 'No students found'), 'Missing empty search message');
};
$tests['delete student'] = function (): void {
    [$html, $students] = request(['authenticated' => true, 'method' => 'POST', 'post' => ['token' => 'test-token', 'action' => 'delete', 'id' => '1'], 'students' => [['S1', 'Alice', 'alice@example.com', 'CS', 1]]]);
    check($students === [], 'Student was not deleted');
};

$tests['update existing student'] = function (): void {
    [$html, $students] = request(['authenticated' => true, 'method' => 'POST', 'post' => ['token' => 'test-token', 'action' => 'save', 'id' => '1', 'student_number' => 'S1', 'name' => 'Updated', 'email' => 'alice@example.com', 'course' => 'CS', 'year_level' => '1'], 'students' => [['S1', 'Alice', 'alice@example.com', 'CS', 1]]]);
    check(count($students) === 1 && $students[0]['name'] === 'Updated', 'Student was not updated');
};
$tests['reject duplicate student ID'] = function (): void {
    [$html, $students] = request(['authenticated' => true, 'method' => 'POST', 'post' => ['token' => 'test-token', 'action' => 'save', 'student_number' => 'S1', 'name' => 'Bob', 'email' => 'bob@example.com', 'course' => 'CS', 'year_level' => '1'], 'students' => [['S1', 'Alice', 'alice@example.com', 'CS', 1]]]);
    check(str_contains($html, 'That student ID is already in use.') && count($students) === 1, 'Duplicate ID was not rejected');
};
$failures = 0;
foreach ($tests as $name => $test) {
    try { $test(); echo "PASS $name\n"; }
    catch (Throwable $e) { $failures++; fwrite(STDERR, "FAIL $name: {$e->getMessage()}\n"); }
}
exit($failures ? 1 : 0);