<?php
$game_id = $_GET['game_id'] ?? '';
// 審判画面のURL（サーバーの環境に合わせてドメインを修正してください）
$base_url = (empty($_SERVER['HTTPS']) ? 'http://' : 'https://') . $_SERVER['HTTP_HOST'];
$umpire_url = $base_url . "/kadai10_sakura/umpire/umpire_ctrl.php?game_id=" . $game_id;

// Google Chart APIを使用してQRを生成
$qr_src = "https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=" . urlencode($umpire_url);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>試合共有用QR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-white text-center">
    <div class="container py-5">
        <h2 class="mb-4">試合共有 (Game ID: <?= htmlspecialchars($game_id) ?>)</h2>
        <div class="card bg-white p-4 d-inline-block shadow-lg">
            <img src="<?= $qr_src ?>" alt="QR Code">
            <p class="text-dark mt-3 mb-0 small">審判・相手チームはこのQRを読み取ってください</p>
        </div>
        <div class="mt-4">
            <a href="order_history.php" class="btn btn-outline-light">一覧に戻る</a>
        </div>
    </div>
</body>
</html>