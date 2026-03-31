<?php

return [
    // 全局请求中间件
    'alias' => [],
    // 全局中间件
    'global' => [
        // Session 初始化（Session 闪存提示、登录态等）
        \think\middleware\SessionInit::class,
    ],
];
