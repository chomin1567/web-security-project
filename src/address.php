<?php
require __DIR__ . '/config.php';
session_start();
if (empty($_SESSION['login'])) { header('Location: login.php'); exit; } // 세션만 확인 (취약 구조 유지)
$user = $_SESSION['user'];

// 배송지 등록
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    add_address($user, [
        'name'       => trim($_POST['name'] ?? ''),
        'phone'      => trim($_POST['phone'] ?? ''),
        'zipcode'    => trim($_POST['zipcode'] ?? ''),
        'addr'       => trim($_POST['addr'] ?? ''),
        'detail'     => trim($_POST['detail'] ?? ''),
        'is_default' => !empty($_POST['is_default']),
    ]);
    header('Location: address.php?msg=added'); exit;
}

// 배송지 삭제
if (($_GET['action'] ?? '') === 'delete' && isset($_GET['id'])) {
    delete_address($user, (int)$_GET['id']);
    header('Location: address.php?msg=deleted'); exit;
}

$addresses = addresses_of($user);
$msgMap = ['added' => '배송지가 등록되었습니다.', 'updated' => '배송지가 수정되었습니다.', 'deleted' => '배송지가 삭제되었습니다.'];
$flash  = $msgMap[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>배송지 관리 · Daily Mall</title>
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
        .addr { border-top: 1px solid #eceff3; padding: 16px 0; display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; }
        .addr:first-of-type { border-top: 0; }
        .aname { font-weight: 700; color: #1d2b3a; }
        .tag { display: inline-block; background: #e1ecf8; color: #2a5e9e; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; margin-left: 6px; vertical-align: middle; }
        .ainfo { font-size: 14px; color: #44505e; line-height: 1.6; margin-top: 4px; }
        .acts { white-space: nowrap; }
        .acts a { display: inline-block; margin-left: 6px; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600; text-decoration: none; }
        .edit { background: #eef2f7; color: #2a5e9e; }
        .del { background: #fdecec; color: #c0392b; }
        .empty { color: #9aa4af; font-size: 14px; text-align: center; padding: 20px 0; }
        .empty .ic { font-size: 40px; display: block; margin-bottom: 10px; }
        .chk { display: flex; align-items: center; gap: 8px; margin-top: 16px; font-size: 14px; color: #44505e; }
        .chk input { width: auto; }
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
            <h2>🚚 배송지 관리</h2>
            <p>상품을 받을 배송지를 등록하고 관리하세요</p>
        </div>
    </div>

    <div class="wrap">
        <?php if ($flash) { ?><div class="ok"><?php echo htmlspecialchars($flash); ?></div><?php } ?>

        <div class="box">
            <h1>등록된 배송지</h1>
            <?php if (empty($addresses)) { ?>
                <p class="empty"><span class="ic">🚚</span>등록된 배송지가 없습니다.</p>
            <?php } else { ?>
                <?php foreach ($addresses as $a) { ?>
                    <div class="addr">
                        <div>
                            <span class="aname"><?php echo htmlspecialchars($a['name']); ?></span>
                            <?php if (!empty($a['is_default'])) { ?><span class="tag">기본 배송지</span><?php } ?>
                            <div class="ainfo">
                                <?php echo htmlspecialchars($a['phone']); ?><br>
                                [<?php echo htmlspecialchars($a['zipcode']); ?>]
                                <?php echo htmlspecialchars($a['addr']); ?>
                                <?php echo htmlspecialchars($a['detail']); ?>
                            </div>
                        </div>
                        <div class="acts">
                            <a class="edit" href="address_edit.php?id=<?php echo (int)$a['id']; ?>">수정</a>
                            <a class="del" href="address.php?action=delete&id=<?php echo (int)$a['id']; ?>"
                               onclick="return confirm('이 배송지를 삭제하시겠습니까?')">삭제</a>
                        </div>
                    </div>
                <?php } ?>
            <?php } ?>
        </div>

        <div class="box">
            <h1>새 배송지 등록</h1>
            <form method="post" action="address.php">
                <input type="hidden" name="action" value="add">
                <div class="row">
                    <div>
                        <label>받는 사람</label>
                        <input type="text" name="name" autocomplete="off" required>
                    </div>
                    <div>
                        <label>연락처</label>
                        <input type="text" name="phone" placeholder="010-0000-0000" autocomplete="off" required>
                    </div>
                </div>
                <div class="row">
                    <div style="max-width:180px">
                        <label>우편번호</label>
                        <input type="text" name="zipcode" autocomplete="off">
                    </div>
                    <div>
                        <label>주소</label>
                        <input type="text" name="addr" autocomplete="off" required>
                    </div>
                </div>
                <label>상세주소</label>
                <input type="text" name="detail" autocomplete="off">
                <label class="chk">
                    <input type="checkbox" name="is_default" value="1">
                    기본 배송지로 설정
                </label>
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
