<?php
declare(strict_types=1);

session_start();

require __DIR__ . '/config.php';
require __DIR__ . '/data.php';
$_SESSION['token'] ??=bin2hex(random_bytes(32));

$data = load($mysqli);

$account = $_SESSION['account'] ?? null;
$admin = ($account['role'] ?? null) === 'admin';

$pages = ['dashboard' => 'Dashboard', 'equipment' => 'Equipment', 'software' => 'Software Licenses', 'assignments' => 'Assignments', 'users' => 'Users', 'audit' => 'Audit Log', 'search' => 'Search Results', 'login' => 'User Sign In', 'admin-login' => 'Admin Sign In', 'register' => 'Registration'];

$page = $_GET['page'] ?? 'dashboard';
if (!is_string($page) || !isset($pages[$page])){
    $page = 'dashboard';
}

$authPage = in_array($page, ['login', 'admin-login', 'register'], true);
if ((!$account && !$authPage) || (!$admin && in_array($page, ['users', 'audit'], true))){
    header ('Location: ?page=' . ($account ? 'dashboard' : 'login'));
    exit;
}

function e(string|int $value): string{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(string $key): string{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function rawInput(string $key): string{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

function nameOf(array $user): string{
    return $user['first'] . ' ' . $user['last'];
}

function hasCheckout(array $assignments, string $key, int $id): bool{
    foreach($assignments as $assignment){
        if ($assignment[$key] === $id && $assignment['returned'] === null){
            return true;
        }
    }
return false;
}

function runQuery(mysqli $mysqli, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = $mysqli->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}
function audit(mysqli $mysqli, string $actor, string $action): void
{
    try {
        runQuery($mysqli, 'INSERT INTO audit_log (action, actor) VALUES (?, ?)', 'ss',
            [mb_substr($action, 0, 400), mb_substr($actor, 0, 200)]);
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
    }
}
function addUser(mysqli $mysqli, string $password): int
{
    $first = input('first');
    $last = input('last');
    $email = strtolower(input('email'));
    if ($first === '' || $last === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Enter both names and a valid email address.');
    }
    if (mb_strlen($first) > 80 || mb_strlen($last) > 80 || mb_strlen($email) > 254) {
        throw new DomainException('A name or email address is too long.');
    }
    if (strlen($password) < 8) {
        throw new DomainException('Use a password of at least 8 characters.');
    }
    try {
        runQuery($mysqli,
            "INSERT INTO users (first_name, last_name, email, password_hash, role) VALUES (?, ?, ?, ?, 'user')",
            'ssss', [$first, $last, $email, password_hash($password, PASSWORD_DEFAULT)]);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {   
            throw new DomainException('That email address is already in use.');
        }
        throw $e;
    }
    return (int) $mysqli->insert_id;
}
function go(string $page): never
{
    header('Location: ?page=' . $page, true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input('action');
    try {
        if (!hash_equals($_SESSION['token'], input('token'))) {
            throw new DomainException('The form expired. Try again.');
        }
        if ($action === 'logout' && $account) {
            unset($_SESSION['account']);
            go('login');
        }
        if ($action === 'sign-in' && in_array($page, ['login', 'admin-login'], true)) {
            $u = runQuery($mysqli,
                'SELECT user_id, first_name, last_name, password_hash, role FROM users WHERE email = ?',
                's', [strtolower(input('email'))])->get_result()->fetch_assoc();
            if (!$u || !password_verify(rawInput('password'), $u['password_hash'])
                || ($page === 'admin-login' && $u['role'] !== 'admin')) {
                throw new DomainException('Incorrect email or password.');
            }
            session_regenerate_id(true);
            $_SESSION['account'] = [
                'role' => $u['role'], 'id' => (int) $u['user_id'], 'name' => $u['first_name'] . ' ' . $u['last_name'],
            ];
            go('dashboard');
        }
        if ($action === 'register' && $page === 'register') {
            $password = rawInput('password');
            if (isset($_POST['confirm']) && $password !== rawInput('confirm')) {
                throw new DomainException('The passwords do not match.');
            }
            $userId = addUser($mysqli, $password);
            $name = input('first') . ' ' . input('last');
            audit($mysqli, $name, 'Registered a user account');
            session_regenerate_id(true);
            $_SESSION['account'] = ['role' => 'user', 'id' => $userId, 'name' => $name];
            go('dashboard');
        }
        if (!$admin) {
            throw new DomainException('An admin session is required.');
        }
        $id = (int) input('id');
        $message = '';
        switch ($action) {
            case 'save-item':
            case 'remove-item':
                if (!in_array($page, ['equipment', 'software'], true) || ($id !== 0 && !isset($data[$page][$id]))) {
                    throw new DomainException('This inventory record is unavailable.');
                }
               
                $idCol = $page === 'equipment' ? 'equipment_id' : 'software_id';
                if ($action === 'remove-item') {
                    if (!$id || ($page === 'equipment' && hasCheckout($data['assignments'], 'item', $id))) {
                        throw new DomainException('Return any checked-out units before removing this item.');
                    }
                    $message = 'Removed ' . $data[$page][$id]['name'];
                    runQuery($mysqli, "DELETE FROM `$page` WHERE $idCol = ?", 'i', [$id]);  
                    break;
                }
                $name = input('name');
                $type = input('type');
                $count = filter_var(input('count'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
                if ($name === '' || $type === '' || $count === false) {
                    throw new DomainException('Enter a name, a type, and a valid quantity.');
                }
                if (mb_strlen($name) > 120 || mb_strlen($type) > 80) {
                    throw new DomainException('The name or type is too long.');
                }
                $message = ($id ? 'Updated ' : 'Added ') . $name;
                if ($id) {  
                    runQuery($mysqli, "UPDATE `$page` SET name = ?, type = ?, quantity = ? WHERE $idCol = ?", 'ssii', [$name, $type, $count, $id]);
                } else {
                    runQuery($mysqli, "INSERT INTO `$page` (name, type, quantity) VALUES (?, ?, ?)", 'ssi', [$name, $type, $count]);
                }
                break;
            case 'add-user':
                addUser($mysqli, rawInput('password'));  
                $message = 'Added user ' . input('first') . ' ' . input('last');
                break;
            case 'remove-user':
                if (!isset($data['users'][$id]) || hasCheckout($data['assignments'], 'user', $id)) {
                    throw new DomainException('Resolve the user’s active equipment assignments before removing the account.');
                }
                if ($data['users'][$id]['role'] === 'admin' || $id === ($account['id'] ?? null)) {
                    throw new DomainException('Admin accounts cannot be removed here.');
                }
                $message = 'Removed user ' . nameOf($data['users'][$id]);
                runQuery($mysqli, 'DELETE FROM users WHERE user_id = ?', 'i', [$id]);   
                break;
            case 'assign':
                $item = (int) input('item');
                $user = (int) input('user');
                $due = input('due');
                $date = DateTimeImmutable::createFromFormat('!Y-m-d', $due);
                if (empty($data['equipment'][$item]['count']) || !isset($data['users'][$user]) || !$date || $date->format('Y-m-d') !== $due || $due < date('Y-m-d')) {
                    throw new DomainException('Choose available equipment, a user, and a valid return date.');
                }
                $itemName = $data['equipment'][$item]['name'];
                $userName = nameOf($data['users'][$user]);
                $stmt = runQuery($mysqli, 'UPDATE equipment SET quantity = quantity - 1 WHERE equipment_id = ? AND quantity > 0', 'i', [$item]);
                if ($stmt->affected_rows !== 1) {
                    throw new DomainException('That equipment is no longer available.');
                }
                try {
                    runQuery($mysqli,
                        'INSERT INTO assignments (equipment_id, user_id, item_name, user_name, assigned_date, due_date) VALUES (?, ?, ?, ?, ?, ?)', 'iissss', [$item, $user, $itemName, $userName, date('Y-m-d'), $due]);
                } catch (mysqli_sql_exception $e) {
                    runQuery($mysqli, 'UPDATE equipment SET quantity = quantity + 1 WHERE equipment_id = ?', 'i', [$item]);
                    throw $e;
                }
                $message = "Assigned $itemName to $userName";
                break;
            case 'return':
                $record = $data['assignments'][$id] ?? null;
                if (!$record || $record['returned'] !== null) {
                    throw new DomainException('This assignment is already closed or unavailable.');
                }
                $stmt = runQuery($mysqli, 'UPDATE assignments SET returned_date = ? WHERE assignment_id = ? AND returned_date IS NULL', 'si', [date('Y-m-d'), $id]);
                if ($stmt->affected_rows !== 1) {
                    throw new DomainException('This assignment is already closed or unavailable.');
                }
                if ($record['item'] !== null) { 
                    try {
                        runQuery($mysqli, 'UPDATE equipment SET quantity = quantity + 1 WHERE equipment_id = ?', 'i', [$record['item']]);
                    } catch (mysqli_sql_exception $e) {
                        runQuery($mysqli, 'UPDATE assignments SET returned_date = NULL WHERE assignment_id = ?', 'i', [$id]);
                        throw $e;
                    }
                }
                $message = 'Recorded return of ' . $record['itemName'];
                break;
            default:
                throw new DomainException('Choose a valid action.');
        }
        audit($mysqli, $account['name'], $message);  
        $_SESSION['flash'] = $message . '.';
    } catch (DomainException $exception) {
        $_SESSION['flash'] = $exception->getMessage();
        $_SESSION['flashError'] = true;
    } catch (mysqli_sql_exception $exception) { 
        error_log($exception->getMessage());
        $_SESSION['flash'] = 'Something went wrong saving that change. Try again.';
        $_SESSION['flashError'] = true;
    }
    go($page);
}

$flash = $_SESSION['flash'] ?? null;
$flashError = $_SESSION['flashError'] ?? false;
unset($_SESSION['flash'], $_SESSION['flashError']);
$today = date('Y-m-d');
$window = date('Y-m-d', strtotime('+7 days'));
$visibleAssignments = array_filter($data['assignments'], fn ($row) => $admin || $row['user'] === ($account['id'] ?? null));
$returns = array_filter($visibleAssignments, fn ($row) => $row['returned'] === null && $row['due'] <= $window);
uasort($returns, fn ($a, $b) => $a['due'] <=> $b['due']);
$low = [];
foreach (['equipment', 'software'] as $collection) {
    foreach ($data[$collection] as $row) {
        if ($row['count'] < 5) {
            $low[] = $row + ['collection' => $collection];
        }
    }
}
$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$historyUser = $admin && is_string($_GET['user'] ?? null) ? (int) $_GET['user'] : 0;
if ($page === 'assignments' && $historyUser > 0) {
    $visibleAssignments = array_filter($visibleAssignments, fn ($row) => $row['user'] === $historyUser);
}
$preselected = is_string($_GET['item'] ?? null) ? (int) $_GET['item'] : 0;

function formFields(string $action, int $id = 0): void
{
    echo '<input type="hidden" name="token" value="' . e($_SESSION['token']) . '">';
    echo '<input type="hidden" name="action" value="' . e($action) . '">';
    echo '<input type="hidden" name="id" value="' . e($id) . '">';
}
function displayDate(string $date): string
{
    return date('M j, Y', strtotime($date));
}
function status(array $row): array
{
    global $today, $window;
    return match (true) {
        $row['returned'] !== null => ['Returned', 'good'], $row['due'] < $today => ['Overdue', 'danger'], $row['due'] <= $window => ['Due soon', 'warn'], default => ['Checked out', 'neutral']
    };
}
require __DIR__ . '/views/layout.php';