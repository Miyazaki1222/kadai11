<?php
require_once('../db_config.php');

$game_id = $_GET['game_id'] ?? '';

if ($game_id) {
    try {
        // ステータスを更新
        $stmt = $pdo->prepare("UPDATE game_orders SET status = 'playing' WHERE game_id = ?");
        $stmt->execute([$game_id]);

        // 履歴画面に戻る
        header("Location: order_history.php?msg=issued");
        exit;
    } catch (Exception $e) {
        die("エラー: " . $e->getMessage());
    }
}