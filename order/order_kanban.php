<?php
require_once('../db_config.php');

// 1. 全メンバー取得
$stmt = $pdo->prepare("SELECT * FROM members ORDER BY back_number ASC");
$stmt->execute();
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. コピー流用データの取得（URLに copy_from がある場合）
$copy_data = [];
$current_game_id = ""; 

if (isset($_GET['copy_from'])) {
    $current_game_id = $_GET['copy_from'];
    $stmt = $pdo->prepare("SELECT * FROM game_orders WHERE game_id = :gid");
    $stmt->bindValue(':gid', $current_game_id, PDO::PARAM_STR);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($rows as $r) {
        $copy_data[$r['player_id']] = [
            'pos' => $r['position_num'],
            'bat' => $r['batting_order']
        ];
    }
}

$pos_options = ['投', '捕', '一', '二', '三', '遊', '左', '中', '右', '指'];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>オーダー編成ボード</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../style.css">
    <style>
        .player-list { min-height: 50px; background: #f8f9fa; border: 2px dashed #dee2e6; border-radius: 8px; }
        .player-item { cursor: grab; padding: 8px; margin: 4px; background: white; border: 1px solid #ddd; border-radius: 4px; display: flex; align-items: center; }
        .player-item:active { cursor: grabbing; }
        .order-slot { min-height: 45px; border: 1px solid #eee; background: #fff; }
        .bench-area { max-height: 70vh; overflow-y: auto; }
    </style>
</head>
<body class="bg-light">

    <div class="container-fluid py-3">
        <div class="d-flex justify-content-between align-items-center mb-3 bg-white p-3 rounded shadow-sm border-start border-primary border-4">
            <div class="d-flex align-items-center gap-3">
                <h5 class="mb-0 fw-bold">⚾ オーダー編成</h5>
                <button id="saveBtn" class="btn btn-success fw-bold shadow-sm">
                    <i class="bi bi-check-circle-fill me-1"></i> オーダーを保存確定
                </button>
            </div>
            <div class="d-flex gap-2">
                <a href="order_history.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-clock-history me-1"></i> 過去のオーダー一覧
                </a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-3">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-secondary text-white py-2 fw-bold">選手名簿 (ベンチ)</div>
                    <div class="player-list bench-area p-2" id="bench">
                        <?php foreach($members as $m): ?>
                            <?php if (!isset($copy_data[$m['id']])): ?>
                                <div class="player-item shadow-sm" data-id="<?=$m['id']?>">
                                    <span class="badge bg-dark">#<?=$m['back_number']?></span>
                                    <span class="ms-2 fw-bold"><?=$m['player_name']?></span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white py-2 text-center fw-bold">スターティングラインナップ</div>
                    <div class="card-body p-0">
                        <table class="table table-bordered mb-0 align-middle">
                            <thead class="table-light text-center small">
                                <tr>
                                    <th style="width: 15%;">打順</th>
                                    <th style="width: 55%;">選手名</th>
                                    <th style="width: 30%;">守備</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for($i=1; $i<=9; $i++): ?>
                                <tr>
                                    <td class="text-center fw-bold bg-light text-primary"><?=$i?></td>
                                    <td class="p-1">
                                        <div class="player-list order-slot p-1" id="order-<?=$i?>" data-order="<?=$i?>">
                                            <?php 
                                            foreach($members as $m) {
                                                if (isset($copy_data[$m['id']]) && $copy_data[$m['id']]['bat'] == $i) {
                                                    echo '<div class="player-item shadow-sm" data-id="'.$m['id'].'">
                                                            <span class="badge bg-dark">#'.$m['back_number'].'</span>
                                                            <span class="ms-2 fw-bold">'.$m['player_name'].'</span>
                                                          </div>';
                                                    $selected_pos = $copy_data[$m['id']]['pos'];
                                                }
                                            }
                                            ?>
                                        </div>
                                    </td>
                                    <td>
                                        <select class="form-select form-select-sm pos-select fw-bold border-0 bg-light">
                                            <?php foreach($pos_options as $p): ?>
                                                <option value="<?=$p?>" <?=(isset($selected_pos) && $selected_pos == $p)?'selected':''?>><?=$p?></option>
                                            <?php endforeach; unset($selected_pos); ?>
                                        </select>
                                    </td>
                                </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm bg-dark text-white p-3 text-center h-100">
                    <h6 class="fw-bold"><i class="bi bi-fullscreen me-1"></i> 守備配置プレビュー</h6>
                    <div class="field-preview mt-3">
                        <p class="small text-muted mt-5">オーダーを設定すると反映されます</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" id="game_id_hidden" value="<?=$current_game_id?>">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>
    <script>
        document.getElementById('saveBtn').addEventListener('click', async () => {
            const orders = [];
            for (let i = 1; i <= 9; i++) {
                const slot = document.getElementById(`order-${i}`);
                const playerItem = slot.querySelector('.player-item');
                if (playerItem) {
                    const row = slot.closest('tr');
                    orders.push({
                        player_id: playerItem.dataset.id,
                        batting_order: i,
                        position: row.querySelector('.pos-select').value
                    });
                }
            }

            if (orders.length < 9) {
                if (!confirm('9名揃っていませんが保存しますか？')) return;
            }

            // --- 修正箇所：コピーか新規かを判定 ---
            const urlParams = new URLSearchParams(window.location.search);
            const isCopy = urlParams.has('copy_from'); // URLにcopy_fromがあるか
            const hiddenId = document.getElementById('game_id_hidden').value;

            // コピー時は新規保存したいので ID を空にする。
            // 逆に、IDを直接指定して「編集（上書き）」する機能を今後作るなら hiddenId をそのまま使う。
            const sendGameId = isCopy ? "" : hiddenId;

            const response = await fetch('save_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    game_id: sendGameId, 
                    orders: orders
                })
            });

            const result = await response.json();
            if (result.status === 'success') {
                alert('オーダーを保存しました！履歴画面へ移動します。');
                location.href = 'order_history.php';
            } else {
                alert('エラー: ' + result.message);
            }
        });
    </script>
    <script src="../script.js"></script>
</body>
</html>