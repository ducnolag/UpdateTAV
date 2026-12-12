<?php
// Kiểm thử đổi điểm bằng repository giả, không dùng tài khoản hoặc CSDL thật.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) { require $file; }
    }
});

use App\Core\ValidationException;
use App\Models\Coupon;
use App\Repositories\Support\LoyaltyRepository;
use App\Services\Support\LoyaltyService;

class LoyaltyTestRepository extends LoyaltyRepository
{
    public Coupon $coupon;
    public int $points = 100;
    public int $redeemed = 0;
    public int $ledger = 0;
    public bool $locked = false;

    public function transaction(callable $work) { return $work(); }
    public function lockUser(int $userId): void { $this->locked = true; }
    public int $walletCopies = 0;
    public bool $hasOrder = false;

    public function findCoupon(int $id): ?Coupon { return $id === 1 ? $this->coupon : null; }
    public function lockCoupon(int $id): ?Coupon { return $id === 1 ? $this->coupon : null; }
    public function unusedWalletCopies(int $couponId): int { return $this->walletCopies; }
    public function hasActiveOrder(int $userId): bool { return $this->hasOrder; }
    public function pointsOf(int $userId): int { return $this->points; }
    public function walletCount(int $userId, int $couponId): int { return $this->redeemed; }
    public function deductPoints(int $userId, int $points): bool { $this->points -= $points; return true; }
    public function addPointTransaction(int $userId, int $points, string $reason, string $now, ?int $orderId = null): void { $this->ledger += $points; }
    public function addToWallet(int $userId, int $couponId, string $now, string $source = 'redeem', ?int $giftId = null, bool $isPersonal = false, ?string $note = null): int
    { $this->redeemed++; return $this->redeemed; }
}

$repo = new LoyaltyTestRepository();
$repo->coupon = Coupon::fromRow([
    'id' => 1, 'code' => 'MA50', 'type' => 'fixed', 'value' => 10000, 'min_order' => 0,
    'per_user_limit' => 1, 'used_count' => 0, 'new_customer_only' => 0, 'points_cost' => 50,
    'starts_at' => '2020-01-01 00:00:00', 'ends_at' => '2099-01-01 00:00:00', 'is_active' => 1,
]);
$service = new LoyaltyService($repo);
$check = static function (bool $ok, string $message): void { if (!$ok) { throw new RuntimeException($message); } };
$service->redeem(7, 1);
$check($repo->locked && $repo->points === 50 && $repo->redeemed === 1 && $repo->ledger === -50, 'Đổi thành công phải trừ điểm, ghi sổ và thêm ví.');

try {
    $service->redeem(7, 1);
    throw new RuntimeException('Không được đổi vượt số lần.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'đủ 1 lần') !== false && $repo->points === 50, 'Vượt lượt phải báo rõ và không trừ điểm.');
}

$repo->redeemed = 0;
$repo->points = 49;
try {
    $service->redeem(7, 1);
    throw new RuntimeException('Không được đổi khi thiếu điểm.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'chưa đủ điểm') !== false && $repo->points === 49, 'Thiếu điểm phải báo rõ và giữ số dư.');
}

// Mã chỉ khách mới: khách đã có đơn chưa huỷ thì không đổi được, điểm giữ nguyên
$repo->points = 100;
$repo->redeemed = 0;
$repo->coupon->newCustomerOnly = true;
$repo->hasOrder = true;
try {
    $service->redeem(7, 1);
    throw new RuntimeException('Không được đổi mã khách mới khi đã có đơn.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'chưa có đơn hàng') !== false && $repo->points === 100, 'Mã khách mới phải báo rõ và giữ điểm.');
}
$repo->hasOrder = false;
$service->redeem(7, 1);
$check($repo->points === 50, 'Khách chưa có đơn đổi mã khách mới được.');
$repo->coupon->newCustomerOnly = false;

// Tổng lượt: lượt đã dùng cộng các bản chưa dùng trong ví đã chạm giới hạn thì không phát thêm
$repo->points = 100;
$repo->redeemed = 0;
$repo->coupon->usageLimit = 5;
$repo->coupon->usedCount = 3;
$repo->walletCopies = 2;
try {
    $service->redeem(7, 1);
    throw new RuntimeException('Không được đổi khi lượt đã phát hết vào ví.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'không còn mở đổi điểm') !== false && strpos($e->getMessage(), 'hết lượt') !== false
        && $repo->points === 100, 'Hết lượt (tính cả ví) phải báo rõ và giữ điểm.');
}
$check(LoyaltyService::remainingUses($repo->coupon, 1) === 1, 'Còn 1 lượt khi 3 đã dùng, 1 trong ví, giới hạn 5.');
$repo->walletCopies = 1;
$service->redeem(7, 1);
$check($repo->points === 50, 'Còn lượt thì đổi được.');
$repo->coupon->usageLimit = null;
$check(LoyaltyService::remainingUses($repo->coupon, 99) === null, 'Mã không giới hạn trả null.');

$repo->redeemed = 0;
$repo->coupon->isActive = false;
try {
    $service->redeem(7, 1);
    throw new RuntimeException('Không được đổi mã đã tắt.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'không còn mở đổi điểm') !== false, 'Mã đã tắt phải báo rõ.');
}
echo "Kiểm thử đổi điểm thành công.\n";
