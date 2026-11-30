<?php
declare(strict_types=1);

session_start();
$_SESSION['data'] ??= require __DIR__ . '/demo-data.php';
$_SESSION['token'] ??= bin2hex(random_bytes(32));
$data = &$_SESSION['data'];
$account = $_SESSION['account'] ?? null;
$admin = ($account['role'] ?? null) === 'admin';
$pages = [
    'dashboard' => 'Dashboard', 'equipment' => 'Equipment', 'software' => 'Software Licenses',
    'assignments' => 'Assignments', 'users' => 'Users', 'audit' => 'Audit Log',
    'search' => 'Search Results', 'login' => 'User Sign In',
    'admin-login' => 'Admin Sign In', 'register' => 'Registration',
];
$page = $_GET['page'] ?? 'dashboard';
if (!is_string($page) || !isset($pages[$page])) {
    $page = 'dashboard';
}
$authPage = in_array($page, ['login', 'admin-login', 'register'], true);
if ((!$account && !$authPage) || (!$admin && in_array($page, ['users', 'audit'], true))) {
    header('Location: ?page=' . ($account ? 'dashboard' : 'login'));
    exit;
}

function e(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function input(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}
function nameOf(array $user): string
{
    return $user['first'] . ' ' . $user['last'];
}
function hasCheckout(array $assignments, string $key, int $id): bool
{
    foreach ($assignments as $assignment) {
        if ($assignment[$key] === $id && $assignment['returned'] === null) {
            return true;
        }
    }
    return false;
}
function addUser(array &$users): int
{
    $first = input('first');
    $last = input('last');
    $email = strtolower(input('email'));
    if ($first === '' || $last === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Enter both names and a valid email address.');
    }
    if (in_array($email, array_column($users, 'email'), true)) {
        throw new DomainException('That email address is already in use.');
    }
    $id = nextId('users', $users, 1);
    $users[$id] = compact('first', 'last', 'email');
    return $id;
}
function nextId(string $collection, array $records, int $start): int
{
    $_SESSION['next'][$collection] ??= max(array_merge([$start - 1], array_keys($records))) + 1;
    return $_SESSION['next'][$collection]++;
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
            $userId = (int) input('user');
            if ($page === 'login' && !isset($data['users'][$userId])) {
                throw new DomainException('Choose a demo user.');
            }
            session_regenerate_id(true);
            $_SESSION['account'] = $page === 'admin-login'
                ? ['role' => 'admin', 'name' => 'Jordan Park']
                : ['role' => 'user', 'id' => $userId, 'name' => nameOf($data['users'][$userId])];
            go('dashboard');
        }
        if ($action === 'register' && $page === 'register') {
            $userId = addUser($data['users']);
            $_SESSION['account'] = ['role' => 'user', 'id' => $userId, 'name' => nameOf($data['users'][$userId])];
            session_regenerate_id(true);
            array_unshift($data['audit'], [
                'actor' => nameOf($data['users'][$userId]),
                'action' => 'Registered a user account',
                'time' => date('Y-m-d H:i'),
            ]);
            go('dashboard');
        }
        if (!$admin) {
            throw new DomainException('An admin demo session is required.');
        }
        $id = (int) input('id');
        $message = '';
        switch ($action) {
            case 'save-item':
            case 'remove-item':
                if (!in_array($page, ['equipment', 'software'], true) || ($id !== 0 && !isset($data[$page][$id]))) {
                    throw new DomainException('This inventory record is unavailable.');
                }
                if ($action === 'remove-item') {
                    if (!$id || ($page === 'equipment' && hasCheckout($data['assignments'], 'item', $id))) {
                        throw new DomainException('Return any checked-out units before removing this item.');
                    }
                    $message = 'Removed ' . $data[$page][$id]['name'];
                    unset($data[$page][$id]);
                    break;
                }
                $name = input('name');
                $type = input('type');
                $count = filter_var(input('count'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
                if ($name === '' || $type === '' || $count === false) {
                    throw new DomainException('Enter a name, a type, and a valid quantity.');
                }
                $message = ($id ? 'Updated ' : 'Added ') . $name;
                $id = $id ?: nextId($page, $data[$page], $page === 'equipment' ? 101 : 201);
                $data[$page][$id] = compact('name', 'type', 'count');
                break;
            case 'add-user':
                $id = addUser($data['users']);
                $message = 'Added user ' . nameOf($data['users'][$id]);
                break;
            case 'remove-user':
                if (!isset($data['users'][$id]) || hasCheckout($data['assignments'], 'user', $id)) {
                    throw new DomainException('Resolve the user’s active equipment assignments before removing the account.');
                }
                $message = 'Removed user ' . nameOf($data['users'][$id]);
                unset($data['users'][$id]);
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
                $data['assignments'][nextId('assignments', $data['assignments'], 301)] = [
                    'item' => $item, 'user' => $user, 'itemName' => $itemName, 'userName' => $userName,
                    'assigned' => date('Y-m-d'), 'due' => $due, 'returned' => null,
                ];
                $data['equipment'][$item]['count']--;
                $message = "Assigned $itemName to $userName";
                break;
            case 'return':
                $record = $data['assignments'][$id] ?? null;
                if (!$record || $record['returned'] !== null) {
                    throw new DomainException('This assignment is already closed or unavailable.');
                }
                $data['assignments'][$id]['returned'] = date('Y-m-d');
                $data['equipment'][$record['item']]['count']++;
                $message = 'Recorded return of ' . $record['itemName'];
                break;
            default:
                throw new DomainException('Choose a valid action.');
        }
        array_unshift($data['audit'], ['actor' => $account['name'], 'action' => $message, 'time' => date('Y-m-d H:i')]);
        $_SESSION['flash'] = $message . '.';
    } catch (DomainException $exception) {
        $_SESSION['flash'] = $exception->getMessage();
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
        $row['returned'] !== null => ['Returned', 'good'],
        $row['due'] < $today => ['Overdue', 'danger'],
        $row['due'] <= $window => ['Due soon', 'warn'],
        default => ['Checked out', 'neutral'],
    };
}
require __DIR__ . '/views/layout.php';
