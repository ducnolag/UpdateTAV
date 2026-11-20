<?php
namespace App\Models;

/** Bài viết tin tức (bảng posts). Nội dung lưu dạng chữ thuần, không lưu HTML. */
class Post
{
    public int $id;
    public string $category;
    public string $title;
    public string $slug;
    public ?string $thumbnailUrl;
    public string $excerpt;
    public string $content;
    public ?int $authorId;
    public bool $isPublished;
    public string $publishedAt;
    /** Tên người viết - chỉ có khi câu truy vấn JOIN bảng users. */
    public ?string $authorName = null;
    /** Số bình luận - chỉ có ở danh sách trang quản trị. */
    public int $commentCount = 0;

    public static function fromRow(array $row): self
    {
        $p = new self();
        $p->id           = (int) $row['id'];
        $p->category     = $row['category'];
        $p->title        = $row['title'];
        $p->slug         = $row['slug'];
        $p->thumbnailUrl = isset($row['thumbnail_url']) && $row['thumbnail_url'] !== '' ? $row['thumbnail_url'] : null;
        $p->excerpt      = (string) ($row['excerpt'] ?? '');
        $p->content      = (string) ($row['content'] ?? '');
        $p->authorId     = isset($row['author_id']) ? (int) $row['author_id'] : null;
        $p->isPublished  = (bool) $row['is_published'];
        $p->publishedAt  = $row['published_at'];
        $p->authorName   = $row['author_name'] ?? null;
        $p->commentCount = (int) ($row['comment_count'] ?? 0);
        return $p;
    }

    public function url(): string
    {
        return '/tin-tuc/' . rawurlencode($this->slug);
    }

    /** Chuyên mục dạng không dấu để lọc trên URL: "Sự kiện" -> "su-kien". */
    public function categorySlug(): string
    {
        return slugify($this->category);
    }

    public function dateLabel(): string
    {
        return date('d/m/Y', strtotime($this->publishedAt));
    }

    /** Tên người viết hiển thị cho khách (bài nạp từ trang cũ không gắn tài khoản nào thì ghi "Admin" như trước). */
    public function authorLabel(): string
    {
        return $this->authorName !== null && $this->authorName !== '' ? $this->authorName : 'Admin';
    }

    /**
     * Nội dung bài viết thành HTML an toàn. Mọi ký tự được escape TRƯỚC, sau đó mới dựng thẻ, nên dữ liệu
     * trong CSDL không thể chèn HTML/JS. Quy ước soạn bài (chữ thuần):
     *  - các đoạn cách nhau bằng một dòng trống; xuống dòng trong đoạn giữ nguyên;
     *  - đoạn mà mọi dòng bắt đầu bằng "- " thành danh sách gạch đầu dòng;
     *  - đoạn mà mọi dòng bắt đầu bằng "> " thành trích dẫn (dòng cuối bắt đầu bằng "— " là người nói).
     */
    public static function renderText(string $text, bool $leadFirst = false): string
    {
        $text   = str_replace(["\r\n", "\r"], "\n", trim($text));
        $blocks = $text === '' ? [] : preg_split('/\n\s*\n/', $text);
        $html   = '';
        foreach ($blocks as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", trim($block))), 'strlen'));
            if (!$lines) {
                continue;
            }
            if (self::allStartWith($lines, '- ')) {
                $items = array_map(function (string $line): string {
                    return '<li>' . e(ltrim(substr($line, 2))) . '</li>';
                }, $lines);
                $html .= '<ul>' . implode('', $items) . '</ul>';
                continue;
            }
            if (self::allStartWith($lines, '> ')) {
                $lines  = array_map(function (string $line): string { return ltrim(substr($line, 2)); }, $lines);
                $footer = '';
                $last   = end($lines);
                if (count($lines) > 1 && strncmp($last, '— ', strlen('— ')) === 0) {
                    array_pop($lines);
                    $footer = '<footer class="blockquote-footer">' . e($last) . '</footer>';
                }
                $html .= '<blockquote class="blockquote-custom"><i class="fas fa-quote-left"></i><p>'
                    . implode('<br>', array_map('e', $lines)) . '</p>' . $footer . '</blockquote>';
                continue;
            }
            // Đoạn mở đầu bài viết được in to hơn (class "lead" của giao diện tin tức)
            $class = $leadFirst && $html === '' ? ' class="lead"' : '';
            $html .= '<p' . $class . '>' . implode('<br>', array_map('e', $lines)) . '</p>';
        }
        return $html;
    }

    public function contentHtml(): string
    {
        return self::renderText($this->content, true);
    }

    private static function allStartWith(array $lines, string $prefix): bool
    {
        foreach ($lines as $line) {
            if (strncmp($line, $prefix, strlen($prefix)) !== 0) {
                return false;
            }
        }
        return true;
    }
}
