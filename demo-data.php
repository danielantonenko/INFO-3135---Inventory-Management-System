<?php
declare(strict_types=1);

return [
    'equipment' => [
        101 => ['name' => 'Dell Latitude 5440', 'type' => 'Laptop', 'count' => 24],
        102 => ['name' => 'Logitech MX Master 3S', 'type' => 'Peripheral', 'count' => 3],
        103 => ['name' => 'Dell UltraSharp U2723QE', 'type' => 'Monitor', 'count' => 16],
        104 => ['name' => 'Anker 575 USB-C Dock', 'type' => 'Docking station', 'count' => 2],
        105 => ['name' => 'Lenovo ThinkPad T14', 'type' => 'Laptop', 'count' => 12],
        106 => ['name' => 'Jabra Evolve2 65', 'type' => 'Headset', 'count' => 4],
    ],
    'software' => [
        201 => ['name' => 'Microsoft 365 Business', 'type' => 'Productivity', 'count' => 40],
        202 => ['name' => 'Adobe Acrobat Pro', 'type' => 'Document management', 'count' => 6],
        203 => ['name' => 'Visio Plan 2', 'type' => 'Diagramming', 'count' => 2],
    ],
    'users' => [
        1 => ['first' => 'Avery', 'last' => 'Chen', 'email' => 'avery@example.test'],
        2 => ['first' => 'Sam', 'last' => 'Patel', 'email' => 'sam@example.test'],
        3 => ['first' => 'Maya', 'last' => 'Wilson', 'email' => 'maya@example.test'],
    ],
    'assignments' => [
        301 => ['item' => 101, 'user' => 1, 'itemName' => 'Dell Latitude 5440', 'userName' => 'Avery Chen', 'assigned' => date('Y-m-d', strtotime('-12 days')), 'due' => date('Y-m-d', strtotime('-1 day')), 'returned' => null],
        302 => ['item' => 103, 'user' => 2, 'itemName' => 'Dell UltraSharp U2723QE', 'userName' => 'Sam Patel', 'assigned' => date('Y-m-d', strtotime('-7 days')), 'due' => date('Y-m-d', strtotime('+3 days')), 'returned' => null],
        303 => ['item' => 105, 'user' => 1, 'itemName' => 'Lenovo ThinkPad T14', 'userName' => 'Avery Chen', 'assigned' => date('Y-m-d', strtotime('-15 days')), 'due' => date('Y-m-d', strtotime('-5 days')), 'returned' => date('Y-m-d', strtotime('-6 days'))],
    ],
    'audit' => [],
];
