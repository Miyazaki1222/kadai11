<?php
require_once('../db_config.php');

// game_idごとに「最新のステータス」と「保存日時」を取得
$sql = "SELECT game_id, 
               MAX(created_at) as saved_at, 
               COUNT(*) as p_count, 
               MAX(status) as status 
        FROM game_orders 
        GROUP BY game_id 
        ORDER BY saved_at DESC";
$stmt = $pdo->query($sql);
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>試合・オーダー管理</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .status-badge { width: 85px; text-align: center; font-size: 0.75rem; }
        .table-main { background: white; border-radius: 10px; overflow: hidden; }
    </style>
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-white rounded shadow-sm border-start border-primary border-4">
            <h5 class="mb-0 fw-bold">⚾ 試合・オーダー管理</h5>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-success btn-sm fw-bold" onclick="location.href='qr_reader.php'">
                    <i class="bi bi-qr-code-scan me-1"></i> QR読取(後攻参加)
                </button>
                <a href="order_kanban.php" class="btn btn-primary btn-sm fw-bold">
                    <i class="bi bi-plus-lg me-1"></i> 新規オーダー
                </a>
            </div>
        </div>
        
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th class="ps-4">試合ID (Game ID)</th>
                            <th>状況</th>
                            <th>選手数</th>
                            <th>保存日時</th>
                            <th class="text-end pe-4">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($list as $row): ?>
                        <tr>
                            <td class="ps-4 fw-bold text-primary"><?=htmlspecialchars($row['game_id'])?></td>
                            <td>
                                <?php if($row['status'] === 'playing'): ?>
                                    <span class="badge bg-danger status-badge">試合中</span>
                                <?php elseif($row['status'] === 'waiting'): ?>
                                    <span class="badge bg-warning text-dark status-badge">対戦待ち</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary status-badge">未発行</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?=$row['p_count']?> 名</span></td>
                            <td class="small text-muted"><?=$row['saved_at']?></td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <?php if($row['status'] === 'unstarted' || !$row['status']): ?>
                                        <a href="issue_game.php?game_id=<?=$row['game_id']?>" class="btn btn-sm btn-primary px-3 shadow-sm">
                                            ID発行
                                        </a>
                                    <?php else: ?>
                                        <a href="show_qr.php?game_id=<?=$row['game_id']?>" class="btn btn-sm btn-info text-white px-3 shadow-sm">
                                            <i class="bi bi-qr-code me-1"></i> QR表示
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="order_kanban.php?copy_from=<?=urlencode($row['game_id'])?>" class="btn btn-sm btn-outline-success">
                                        コピー
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if(empty($list)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">オーダー履歴がありません。</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>