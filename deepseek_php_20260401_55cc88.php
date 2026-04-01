<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

// 数据文件路径
$dataFile = __DIR__ . '/cards.json';

// 初始化数据文件
if (!file_exists($dataFile)) {
    $initCards = [
        ['id' => '1', 'code' => 'WELCOME2024', 'used' => false, 'usedAt' => null, 'isAdmin' => false],
        ['id' => '2', 'code' => 'MAOMAO888', 'used' => false, 'usedAt' => null, 'isAdmin' => false],
        ['id' => '3', 'code' => 'ADMIN-MASTER', 'used' => false, 'usedAt' => null, 'isAdmin' => true]
    ];
    file_put_contents($dataFile, json_encode($initCards, JSON_PRETTY_PRINT));
}

function getCards() {
    global $dataFile;
    return json_decode(file_get_contents($dataFile), true);
}

function saveCards($cards) {
    global $dataFile;
    file_put_contents($dataFile, json_encode($cards, JSON_PRETTY_PRINT));
}

$action = $_POST['action'] ?? '';

// 验证卡密（不需要登录）
if ($action === 'verify') {
    $code = trim($_POST['code'] ?? '');
    $cards = getCards();
    $found = null;
    foreach ($cards as &$card) {
        if ($card['code'] === $code) {
            $found = &$card;
            break;
        }
    }
    if (!$found) {
        echo json_encode(['success' => false, 'msg' => '卡密无效']);
        exit;
    }
    if ($found['used']) {
        echo json_encode(['success' => false, 'msg' => '卡密已被使用']);
        exit;
    }
    $found['used'] = true;
    $found['usedAt'] = date('Y-m-d H:i:s');
    saveCards($cards);
    echo json_encode(['success' => true, 'msg' => '验证成功', 'redirect' => 'https://www.baidu.com']); // 可自定义跳转
    exit;
}

// 以下操作需要管理员登录
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    echo json_encode(['success' => false, 'msg' => '请先登录管理员后台']);
    exit;
}

// 获取所有卡密
if ($action === 'listCards') {
    $cards = getCards();
    echo json_encode(['success' => true, 'data' => $cards]);
    exit;
}

// 添加卡密
if ($action === 'addCard') {
    $code = trim($_POST['code'] ?? '');
    $isAdmin = !empty($_POST['isAdmin']);
    if (!$code) {
        echo json_encode(['success' => false, 'msg' => '卡密不能为空']);
        exit;
    }
    $cards = getCards();
    foreach ($cards as $c) {
        if ($c['code'] === $code) {
            echo json_encode(['success' => false, 'msg' => '卡密已存在']);
            exit;
        }
    }
    $newId = uniqid();
    $cards[] = [
        'id' => $newId,
        'code' => $code,
        'used' => false,
        'usedAt' => null,
        'isAdmin' => (bool)$isAdmin
    ];
    saveCards($cards);
    echo json_encode(['success' => true, 'msg' => '添加成功']);
    exit;
}

// 重置卡密
if ($action === 'resetCard') {
    $code = trim($_POST['code'] ?? '');
    $cards = getCards();
    $found = false;
    foreach ($cards as &$card) {
        if ($card['code'] === $code) {
            $card['used'] = false;
            $card['usedAt'] = null;
            $found = true;
            break;
        }
    }
    if (!$found) {
        echo json_encode(['success' => false, 'msg' => '卡密不存在']);
        exit;
    }
    saveCards($cards);
    echo json_encode(['success' => true, 'msg' => '重置成功']);
    exit;
}

// 删除卡密
if ($action === 'deleteCard') {
    $id = $_POST['id'] ?? '';
    $cards = getCards();
    $newCards = array_filter($cards, function($c) use ($id) {
        return $c['id'] != $id;
    });
    if (count($newCards) == count($cards)) {
        echo json_encode(['success' => false, 'msg' => '卡密不存在']);
        exit;
    }
    saveCards(array_values($newCards));
    echo json_encode(['success' => true, 'msg' => '删除成功']);
    exit;
}

echo json_encode(['success' => false, 'msg' => '无效请求']);