<?php
require __DIR__ . '/config.php';
session_start();
if (empty($_SESSION['login'])) { header('Location: login.php'); exit; } // 세션만 확인 (취약 구조 유지)
$user = $_SESSION['user'];

$id   = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$addr = find_address($id);
// 본인 배송지가 아니면 목록으로
if (!$addr || $addr['user'] !== $user) { header('Location: address.php'); exit; }

// 수정 저장
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    update_address($user, $id, [
        'name'       => trim($_POST['name'] ?? ''),
        'phone'      => trim($_POST['phone'] ?? ''),
        'zipcode'    => trim($_POST['zipcode'] ?? ''),
        'addr'       => trim($_POST['addr'] ?? ''),
        'detail'     => trim($_POST['detail'] ?? ''),
        'is_default' => !empty($_POST['is_default']),
    ]);
    header('Location: address.php?msg=updated'); exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>배송지 수정 · Daily Mall</title>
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
        label { display: block; font-size: 13px; color: #44505e; margin: 12px 0 6px; }
        input { width: 100%; box-sizing: border-box; padding: 11px 12px; border: 1px solid #d5dbe3; border-radius: 8px; font-size: 15px; }
        input:focus { outline: none; border-color: #2a5e9e; box-shadow: 0 0 0 3px rgba(42,94,158,.12); }
        .row { display: flex; gap: 12px; } .row > div { flex: 1; }
        .chk { display: flex; align-items: center; gap: 8px; margin-top: 16px; font-size: 14px; color: #44505e; }
        .chk input { width: auto; }
        .btns { margin-top: 20px; }
        button { padding: 11px 22px; background: #2a5e9e; color: #fff; border: 0; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; }
        .cancel { display: inline-block; margin-left: 8px; padding: 11px 22px; background: #eef2f7; color: #44505e; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none; }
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
            <h2>🚚 배송지 수정</h2>
            <p>배송지 정보를 수정하세요</p>
        </div>
    </div>

    <div class="wrap">
        <div class="box">
            <h1>배송지 수정</h1>
            <form method="post" action="address_edit.php">
                <input type="hidden" name="id" value="<?php echo (int)$addr['id']; ?>">
                <div class="row">
                    <div>
                        <label>받는 사람</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($addr['name']); ?>" required>
                    </div>
                    <div>
                        <label>연락처</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($addr['phone']); ?>" required>
                    </div>
                </div>
                <div class="row">
                    <div style="max-width:180px">
                        <label>우편번호</label>
                        <input type="text" name="zipcode" value="<?php echo htmlspecialchars($addr['zipcode']); ?>">
                    </div>
                    <div>
                        <label>주소</label>
                        <input type="text" name="addr" value="<?php echo htmlspecialchars($addr['addr']); ?>" required>
                    </div>
                </div>
                <label>상세주소</label>
                <input type="text" name="detail" value="<?php echo htmlspecialchars($addr['detail']); ?>">
                <label class="chk">
                    <input type="checkbox" name="is_default" value="1" <?php echo !empty($addr['is_default']) ? 'checked' : ''; ?>>
                    기본 배송지로 설정
                </label>
                <div class="btns">
                    <button type="submit">저장</button>
                    <a class="cancel" href="address.php">취소</a>
                </div>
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
