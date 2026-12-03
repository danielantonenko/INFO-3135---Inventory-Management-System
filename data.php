<?php
declare(strict_types=1);

function load(mysqli $mysqli): array{
    $data = ['equipment' => [], 'software' => [], 'users' => [], 
    'assignments' => [], 'audit' => []];


foreach (['equipment' => 'equipment_id', 'software' => 'software_id'] as $table => $idCol){
    $result = $mysqli-> query("SELECT $idCol AS id, name, type, quantity FROM $table ORDER BY $idCol");

    while ($r = $result -> fetch_assoc()){
        $data[$table][(int) $r['id']] = ['name' => $r['name'], 'type' => $r['type'], 'count' => (int) $r['quantity']];
    
    }
    $result->Free();
}

$result = $mysqli->query('SELECT user_id, first_name, last_name, email, role FROM users ORDER BY user_id');
while ($r = $result->fetch_assoc()){
    $data['users'][(int) $r['user_id']] = ['first' => $r['first_name'], 'last' => $r['last_name'], 'email' => $r['email'], 'role' => $r['role']];
    
}

$result -> free();

$result = $mysqli->query('SELECT * FROM assignments ORDER BY assignment_id');
while ($r = $result->fetch_assoc()){
    $data['assignments'][(int) $r['assignment_id']] = 
    ['item' => $r['equipment_id'] === null ? null : (int) $r['equipment_id'], 'user' => $r['user_id'] === null ? null : (int) $r['user_id'],
    'itemName' => $r['item_name'], 'userName' => $r['user_name'], 'assigned' => $r['assigned_date'], 'due' => $r['due_date'], 'returned' => $r['returned_date']];
}

$result->free();

$result = $mysqli->query(
    "SELECT action, actor, DATE_FORMAT(created_date, '%Y-%m-%d %H:%i') AS 'time' FROM audit_log ORDER BY audit_id DESC LIMIT 200");

$data['audit'] = $result->fetch_all(MYSQLI_ASSOC);

$result->free();

return $data;
}