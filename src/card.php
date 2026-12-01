<?php
require __DIR__ . '/config.php';
session_start();
if (empty($_SESSION['login'])) { header('Location: login.php'); exit; } // 세션만 확인 (취약 구조 유지)
$user = $_SESSION['user'];

// 카드 등록
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    add_card($user, [
        'brand'  => trim($_POST['brand'] ?? ''),
        'number' => trim($_POST['number'] ?? ''),
        'holder' => trim($_POST['holder'] ?? ''),
        'expiry' => trim($_POST['expiry'] ?? ''),
    ]);
    header('Location: card.php?msg=added'); exit;
}

// 카드 삭제
if (($_GET['action'] ?? '') === 'delete' && isset($_GET['id'])) {
    delete_card($user, (int)$_GET['id']);
    header('Location: card.php?msg=deleted'); exit;
}

$cards  = cards_of($user);
$msgMap = ['added' => '카드가 등록되었습니다.', 'deleted' => '카드가 삭제되었습니다.'];
$flash  = $msgMap[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>결제카드 관리 · Daily Mall</title>
    <style>
        body { font-family: sans-serif; background: #eef2f7; margin: 0; }
        .bar { background: #2a5e9e; color: #fff; padding: 16px 28px; display: flex; justify-content: space-between; align-items: center; }
        .bar .nav a { color: #cfe0f1; font-size: 14px; text-decoration: none; margin-left: 18px; }
        .hero { background: linear-gradient(120deg, #2a5e9e, #3d7bc4); color: #fff; padding: 26px 28px; }
        .hero .inner { max-width: 720px; margin: 0 auto; }
        .hero h2 { margin: 0 0 4px; font-size: 20px; }
        .hero p { margin: 0; font-size: 14px; color: #d4e3f4; }
        .wrap { max-width: 720px; margin: 28px auto; padding: 0 20px; }
        .box { background: #fff; padding: 28px; border-radius: 14px; box-shadow: 0 8px 30px rgba(0,0,0,.06); margin-bottom: 20px; }
        h1 { margin: 0 0 16px; font-size: 20px; color: #1d2b3a; }
        .ok { background: #e4f3ea; color: #1e824c; padding: 10px 14px; border-radius: 8px; font-size: 14px; margin-bottom: 18px; }
        label { display: block; font-size: 13px; color: #44505e; margin: 12px 0 6px; }
        input { width: 100%; box-sizing: border-box; padding: 11px 12px; border: 1px solid #d5dbe3; border-radius: 8px; font-size: 15px; }
        input:focus { outline: none; border-color: #2a5e9e; box-shadow: 0 0 0 3px rgba(42,94,158,.12); }
        .row { display: flex; gap: 12px; } .row > div { flex: 1; }
        button { margin-top: 18px; padding: 11px 22px; background: #2a5e9e; color: #fff; border: 0; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; }
        /* 카드 모양 */
        .cardlist { display: flex; flex-direction: column; gap: 14px; }
        .cc { position: relative; border-radius: 14px; padding: 20px 22px; color: #fff;
              background: linear-gradient(135deg, #3a4a63, #1f2a3d); box-shadow: 0 6px 20px rgba(0,0,0,.15); }
        .cc .brand { font-size: 15px; font-weight: 700; letter-spacing: .5px; }
        .cc .num { font-size: 19px; font-family: monospace; letter-spacing: 2px; margin: 18px 0 14px; }
        .cc .meta { display: flex; justify-content: space-between; font-size: 13px; color: #d4deeb; }
        .cc .meta .lab { font-size: 10px; color: #9fb0c6; display: block; letter-spacing: .5px; }
        .cc .del { position: absolute; top: 16px; right: 16px; background: rgba(255,255,255,.18);
                   color: #fff; padding: 5px 11px; border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; }
        .empty { color: #9aa4af; font-size: 14px; text-align: center; padding: 20px 0; }
        .empty .ic { font-size: 40px; display: block; margin-bottom: 10px; }
        .footer { background: #1d2b3a; color: #9aa6b2; margin-top: 40px; padding: 24px 28px; font-size: 12px; line-height: 1.7; }
        .footer .inner { max-width: 720px; margin: 0 auto; }
        .footer b { color: #cfe0f1; font-size: 14px; }
    </style>
</head>
<body>
    <div class="bar">
        <span>Daily Mall</span>
        <span class="nav">
            <a href="products.php">상품</a>
            <a href="cart.php">장바구니(<?php echo cart_count(); ?>)</a>
            <a href="mypage.php">마이페이지</a>
            <a href="board.php">게시판</a>
            <a href="logout.php">로그아웃</a>
        </span>
    </div>

    <div class="hero">
        <div class="inner">
            <h2>💳 결제카드 관리</h2>
            <p>결제에 사용할 카드를 등록하고 조회하세요</p>
        </div>
    </div>

    <div class="wrap">
        <?php if ($flash) { ?><div class="ok"><?php echo htmlspecialchars($flash); ?></div><?php } ?>

        <div class="box">
            <h1>등록된 카드</h1>
            <?php if (empty($cards)) { ?>
                <p class="empty"><span class="ic">💳</span>등록된 카드가 없습니다.</p>
            <?php } else { ?>
                <div class="cardlist">
                    <?php foreach ($cards as $c) { ?>
                        <div class="cc">
                            <a class="del" href="card.php?action=delete&id=<?php echo (int)$c['id']; ?>"
                               onclick="return confirm('이 카드를 삭제하시겠습니까?')">삭제</a>
                            <div class="brand"><?php echo htmlspecialchars($c['brand']); ?></div>
                            <div class="num"><?php echo htmlspecialchars($c['number']); ?></div>
                            <div class="meta">
                                <span><span class="lab">소유자</span><?php echo htmlspecialchars($c['holder']); ?></span>
                                <span><span class="lab">유효기간</span><?php echo htmlspecialchars($c['expiry']); ?></span>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>

        <div class="box">
            <h1>새 카드 등록</h1>
            <form method="post" action="card.php">
                <input type="hidden" name="action" value="add">
                <div class="row">
                    <div style="max-width:180px">
                        <label>카드사</label>
                        <input type="text" name="brand" placeholder="VISA" autocomplete="off" required>
                    </div>
                    <div>
                        <label>카드번호</label>
                        <input type="text" name="number" placeholder="0000-0000-0000-0000" autocomplete="off" required>
                    </div>
                </div>
                <div class="row">
                    <div>
                        <label>소유자</label>
                        <input type="text" name="holder" autocomplete="off" required>
                    </div>
                    <div style="max-width:180px">
                        <label>유효기간</label>
                        <input type="text" name="expiry" placeholder="MM/YY" autocomplete="off" required>
                    </div>
                </div>
                <button type="submit">등록</button>
            </form>
        </div>
    </div>

    <div class="footer">
        <div class="inner">
            <b>Daily Mall</b><br>
            고객센터 1234-5678 · 평일 10:00~18:00 (주말·공휴일 휴무)<br>
            서울특별시 어딘가 123 · 사업자등록번호 000-00-00000<br>
        </div>
    </div>
</body>
</html>
