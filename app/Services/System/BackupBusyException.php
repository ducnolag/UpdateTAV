<?php
namespace App\Services\System;

/** Đang có lệnh sao lưu / khôi phục khác chạy: không chạy chồng (UC-7.7, D-69). */
class BackupBusyException extends \RuntimeException
{
}
