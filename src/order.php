<?php
require __DIR__ . '/config.php';
session_start();

if (empty($_SESSION['login'])) { header('Location: login.php'); exit; }
$user = $_SESSION['user'];

$items     = cart_items();
$total     = cart_total();
$addresses = addresses_of($user);
$cards     = cards_of($user);

$done  = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay') {
    if (empty($items)) { header('Location: products.php'); exit; }

    $addrId = (int)($_POST['address_id'] ?? 0);
    $cardId = (int)($_POST['card_id'] ?? 0);
    $payPw  = $_POST['pay_pw'] ?? '';

    $addr = null;
    foreach ($addresses as $a) { if ((int)$a['id'] === $addrId) $addr = $a; }
    $card = null;
    foreach ($cards as $c) { if ((int)$c['id'] === $cardId) $card = $c; }

    if (!$addr || !$card) {
        $error = '배송지와 결제 카드를 모두 선택해 주세요.';
    } elseif ($payPw !== PAY_PW) {
        $error = '결제 비밀번호가 올바르지 않습니다.';
    } else {
        // 결제 승인 → 주문 저장 후 장바구니 비움
        $orderNo = add_order($user, $items, $total);
        cart_clear();
        $done = ['no' => $orderNo, 'total' => $total, 'addr' => $addr, 'card' => $card];
    }
} else {
    // 결제 화면 진입 시 장바구니가 비어 있으면 상품으로
    if (empty($items)) { header('Location: products.php'); exit; }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $done ? '주문 완료' : '결제'; ?> · Daily Mall</title>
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
        .err { background: #fdecec; color: #c0392b; padding: 10px 14px; border-radius: 8px; font-size: 14px; margin-bottom: 18px; }
        .line { display: flex; justify-content: space-between; padding: 10px 0; border-top: 1px solid #eceff3; font-size: 14px; color: #44505e; }
        .line:first-of-type { border-top: 0; }
        .total { display: flex; justify-content: space-between; align-items: center; margin-top: 14px; padding-top: 16px; border-top: 2px solid #1d2b3a; font-size: 18px; font-weight: 700; color: #1d2b3a; }
        label { display: block; font-size: 13px; color: #44505e; margin: 14px 0 6px; }
        select, input { width: 100%; box-sizing: border-box; padding: 11px 12px; border: 1px solid #d5dbe3; border-radius: 8px; font-size: 15px; background: #fff; }
        select:focus, input:focus { outline: none; border-color: #2a5e9e; box-shadow: 0 0 0 3px rgba(42,94,158,.12); }
        .hint { font-size: 12px; color: #9aa4af; margin-top: 6px; }
        .pay { display: block; width: 100%; margin-top: 22px; padding: 13px; background: #2a5e9e; color: #fff; border: 0; border-radius: 8px; font-size: 15px; font-weight: 700; cursor: pointer; }
        .notice { color: #6a7482; font-size: 14px; line-height: 1.7; }
        .notice a { color: #2a5e9e; font-weight: 600; text-decoration: none; }
        /* 완료 화면 */
        .center { max-width: 560px; margin: 40px auto; padding: 0 20px; text-align: center; }
        .cbox { background: #fff; border-radius: 14px; box-shadow: 0 8px 30px rgba(0,0,0,.06); padding: 40px 32px; }
        .check { width: 64px; height: 64px; border-radius: 50%; background: #e4f3ea; color: #1e824c; font-size: 34px; line-height: 64px; margin: 0 auto 18px; }
        .cbox h1 { font-size: 22px; }
        .cbox p { color: #6a7482; font-size: 14px; margin: 4px 0; }
        .no { font-weight: 700; color: #2a5e9e; }
        .amt { font-size: 18px; font-weight: 700; color: #1d2b3a; margin-top: 10px; }
        .recv { text-align: left; background: #f6f8fb; border-radius: 10px; padding: 16px 18px; margin-top: 20px; font-size: 13px; color: #44505e; line-height: 1.6; }
        .recv .lab { color: #8a94a0; }
        .btns { margin-top: 24px; }
        .btns a { display: inline-block; margin: 0 6px; padding: 11px 20px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; }
        .primary { background: #2a5e9e; color: #fff; }
        .ghost { background: #eef2f7; color: #44505e; }
        .footer { background: #1d2b3a; color: #9aa6b2; margin-top: 50px; padding: 24px 28px; font-size: 12px; line-height: 1.7; }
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
            <h2><?php echo $done ? '주문 완료' : '💳 결제'; ?></h2>
            <p><?php echo $done ? '이용해 주셔서 감사합니다 🎉' : '배송지와 결제 수단을 확인하고 결제하세요'; ?></p>
        </div>
    </div>

    <?php if ($done) { ?>
        <div class="center">
            <div class="cbox">
                <div class="check">&#10003;</div>
                <h1>결제가 완료되었습니다</h1>
                <p>주문번호 <span class="no">#<?php echo (int)$done['no']; ?></span></p>
                <p>주문자 <?php echo htmlspecialchars($user); ?> 님</p>
                <p class="amt">결제 금액 <?php echo number_format($done['total']); ?>원</p>
                <div class="recv">
                    <span class="lab">배송지</span> <?php echo htmlspecialchars($done['addr']['name']); ?>
                    (<?php echo htmlspecialchars($done['addr']['phone']); ?>)<br>
                    [<?php echo htmlspecialchars($done['addr']['zipcode']); ?>]
                    <?php echo htmlspecialchars($done['addr']['addr']); ?>
                    <?php echo htmlspecialchars($done['addr']['detail']); ?><br>
                    <span class="lab">결제카드</span>
                    <?php echo htmlspecialchars($done['card']['brand']); ?>
                    <?php echo htmlspecialchars(mask_card($done['card']['number'])); ?>
                </div>
                <div class="btns">
                    <a class="primary" href="mypage.php">주문 내역 보기</a>
                    <a class="ghost" href="products.php">쇼핑 계속하기</a>
                </div>
            </div>
        </div>
    <?php } else { ?>
        <div class="wrap">
            <?php if ($error) { ?><div class="err"><?php echo htmlspecialchars($error); ?></div><?php } ?>

            <div class="box">
                <h1>주문 상품</h1>
                <?php foreach ($items as $it) { ?>
                    <div class="line">
                        <span><?php echo htmlspecialchars($it['name']); ?> × <?php echo (int)$it['qty']; ?></span>
                        <span><?php echo number_format($it['subtotal']); ?>원</span>
                    </div>
                <?php } ?>
                <div class="total">
                    <span>총 결제금액</span>
                    <span><?php echo number_format($total); ?>원</span>
                </div>
            </div>

            <div class="box">
                <h1>결제 정보</h1>
                <?php if (empty($addresses) || empty($cards)) { ?>
                    <p class="notice">
                        결제하려면 배송지와 결제 카드가 각각 1개 이상 필요합니다.<br>
                        <?php if (empty($addresses)) { ?>· <a href="address.php">배송지 등록하기</a><br><?php } ?>
                        <?php if (empty($cards)) { ?>· <a href="card.php">결제카드 등록하기</a><?php } ?>
                    </p>
                <?php } else { ?>
                    <form method="post" action="order.php">
                        <input type="hidden" name="action" value="pay">

                        <label>배송지 선택</label>
                        <select name="address_id">
                            <?php foreach ($addresses as $a) { ?>
                                <option value="<?php echo (int)$a['id']; ?>" <?php echo !empty($a['is_default']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($a['name']); ?> —
                                    <?php echo htmlspecialchars($a['addr']); ?> <?php echo htmlspecialchars($a['detail']); ?>
                                </option>
                            <?php } ?>
                        </select>

                        <label>결제 카드 선택</label>
                        <select name="card_id">
                            <?php foreach ($cards as $c) { ?>
                                <option value="<?php echo (int)$c['id']; ?>">
                                    <?php echo htmlspecialchars($c['brand']); ?>
                                    <?php echo htmlspecialchars(mask_card($c['number'])); ?>
                                </option>
                            <?php } ?>
                        </select>

                        <label>결제 비밀번호</label>
                        <input type="password" name="pay_pw" placeholder="숫자 4자리" autocomplete="off">

                        <button type="submit" class="pay"><?php echo number_format($total); ?>원 결제하기</button>
                    </form>
                <?php } ?>
            </div>
        </div>
    <?php } ?>

    <div class="footer">
        <div class="inner">
            <b>Daily Mall</b><br>
            고객센터 1234-5678 · 평일 10:00~18:00 (주말·공휴일 휴무)<br>
            서울특별시 어딘가 123 · 사업자등록번호 000-00-00000<br>
        </div>
    </div>
</body>
</html>
