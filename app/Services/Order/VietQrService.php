<?php
namespace App\Services\Order;

/**
 * Sinh chuỗi dữ liệu của mã VietQR (chuẩn EMVCo do NAPAS quy định) cho một lần chuyển khoản:
 * app ngân hàng quét mã sẽ điền sẵn tài khoản nhận, số tiền và nội dung.
 * Chỉ tạo chuỗi; việc vẽ thành hình QR do trình duyệt làm.
 */
class VietQrService
{
    private const NAPAS_AID        = 'A000000727';
    private const SERVICE_TRANSFER = 'QRIBFTTA';     // chuyển nhanh 24/7 đến số tài khoản
    private const CURRENCY_VND     = '704';

    /**
     * @param string $bankBin   mã BIN 6 số của ngân hàng nhận
     * @param string $accountNo số tài khoản nhận
     * @param int    $amount    số tiền (VND)
     * @param string $content   nội dung chuyển khoản
     */
    public function payload(string $bankBin, string $accountNo, int $amount, string $content): string
    {
        if (!preg_match('/^\d{6}$/', $bankBin)) {
            throw new \InvalidArgumentException('Mã BIN ngân hàng phải gồm đúng 6 chữ số.');
        }
        if (!preg_match('/^[A-Za-z0-9]{1,19}$/', $accountNo)) {
            throw new \InvalidArgumentException('Số tài khoản nhận không hợp lệ.');
        }
        if ($amount < 1) {
            throw new \InvalidArgumentException('Số tiền phải lớn hơn 0.');
        }

        $beneficiary = $this->field('00', $bankBin) . $this->field('01', $accountNo);
        $merchant    = $this->field('00', self::NAPAS_AID)
                     . $this->field('01', $beneficiary)
                     . $this->field('02', self::SERVICE_TRANSFER);

        $data = $this->field('00', '01')                    // phiên bản
              . $this->field('01', '12')                    // mã động: dùng cho một lần thanh toán
              . $this->field('38', $merchant)
              . $this->field('53', self::CURRENCY_VND)
              . $this->field('54', (string) $amount)
              . $this->field('58', 'VN')
              . $this->field('62', $this->field('08', $content))
              . '6304';                                     // mã kiểm tra tính trên cả chuỗi, gồm cả "6304"

        return $data . $this->crc16($data);
    }

    /** Một trường TLV: mã trường (2 ký tự) + độ dài (2 chữ số) + giá trị. */
    private function field(string $id, string $value): string
    {
        $length = strlen($value);
        if ($length < 1 || $length > 99) {
            throw new \InvalidArgumentException("Trường $id của mã QR có độ dài không hợp lệ.");
        }
        return $id . str_pad((string) $length, 2, '0', STR_PAD_LEFT) . $value;
    }

    /** CRC-16/CCITT-FALSE (đa thức 0x1021, khởi tạo 0xFFFF), trả về 4 chữ số hex viết hoa. */
    public function crc16(string $data): string
    {
        $crc = 0xFFFF;
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $crc ^= ord($data[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }
        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
