<?php
// エラー表示設定（デバッグ用）
ini_set('display_errors', "On");
error_reporting(E_ALL);

require_once('../db_config.php');

// JSON形式のポストデータを受け取る
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'データが正しく送信されませんでした']);
    exit;
}

// データの抽出
// game_idが空（新規作成）なら新しいIDを発行、あればそれを使う（上書き）
$game_id = !empty($data['game_id']) ? $data['game_id'] : 'G' . date('ymd-His');
$orders = $data['orders'];

// バリデーション
if (empty($orders)) {
    echo json_encode(['status' => 'error', 'message' => 'オーダーが空です']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. 既存の同じ試合IDのオーダーを一旦削除（上書き更新のため）
    $stmt = $pdo->prepare("DELETE FROM game_orders WHERE game_id = :game_id");
    $stmt->bindValue(':game_id', $game_id, PDO::PARAM_STR);
    $stmt->execute();

    // 2. 新しいオーダーを挿入
    // statusカラムを 'unstarted'（未発行）として初期化
    $stmt = $pdo->prepare("INSERT INTO game_orders (game_id, player_id, position_num, batting_order, status, created_at) 
                           VALUES (:game_id, :player_id, :pos, :bat, 'unstarted', NOW())");

    foreach ($orders as $row) {
        $stmt->bindValue(':game_id', $game_id, PDO::PARAM_STR);
        $stmt->bindValue(':player_id', $row['player_id'], PDO::PARAM_INT);
        $stmt->bindValue(':pos', $row['position'], PDO::PARAM_STR);
        $stmt->bindValue(':bat', $row['batting_order'], PDO::PARAM_INT);
        $stmt->execute();
    }

    $pdo->commit();

    // 成功時：発行された（あるいは維持された）game_idを返す
    echo json_encode([
        'status' => 'success',
        'game_id' => $game_id,
        'message' => 'オーダーを保存しました'
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode([
        'status' => 'error', 
        'message' => '保存に失敗しました: ' . $e->getMessage()
    ]);
}
?>