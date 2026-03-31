<?php

return [
    // 默认磁盘
    'default' => 'local',
    // 磁盘列表
    'disks'   => [
        'local' => [
            'type' => 'local',
            'root' => dirname(__DIR__) . '/runtime/storage',
        ],
    ],
];
