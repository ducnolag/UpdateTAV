<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\ValidationException;
use App\Core\View;
use App\Services\Support\CommentService;
use App\Services\Support\PostService;

/**
 * Trang tin tức: danh sách, chi tiết bài viết và bình luận của khách đã đăng nhập (UC-4.5).
 *
 * Bình luận vướng từ cấm chưa lưu ngay: nội dung nằm trong phiên, trang bài tô sáng từ bị vướng và cho chọn
 * "Sửa lại" / "Vẫn gửi" (máy chủ dẫn từng bước, không cần JavaScript).
 */
class NewsController extends Controller
{
    /** Khoá phiên giữ bình luận đang chờ khách chọn "Sửa lại" / "Vẫn gửi": slug, comment_id (0 = bình luận mới), content, banned. */
    public const DRAFT_KEY = 'qt4_comment_draft';

    private PostService $posts;

    public function __construct()
    {
        $this->posts = new PostService();
    }

    public function index(): void
    {
        $result = $this->posts->page($this->query('danh-muc'), (int) $this->query('trang'));
        $this->view('news/index', $result + [
            'title'  => ($result['category'] ?? 'Tin tức') . ' - Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'latest' => $this->posts->latest(3),
        ]);
    }

    public function show(string $slug): void
    {
        $post = $this->posts->findPublished($slug);
        if ($post === null) {
            $this->notFound();
            return;
        }
        $userId   = Auth::id();
        $comments = new CommentService();
        $thread   = $comments->thread($post, $userId);

        // Bản nháp đang chờ chọn "Sửa lại" / "Vẫn gửi" của đúng bài này
        $draft = Session::get(self::DRAFT_KEY);
        $draft = is_array($draft) && ($draft['slug'] ?? '') === $post->slug && $userId !== null ? $draft : null;

        // Khách bấm "Sửa" ở bình luận của mình (?sua-binh-luan=<id>)
        $editId  = ctype_digit($this->query('sua-binh-luan')) ? (int) $this->query('sua-binh-luan') : 0;
        $editing = null;
        if ($draft !== null && (int) $draft['comment_id'] > 0) {
            $editId = (int) $draft['comment_id'];
        }
        if ($editId > 0 && $userId !== null && !empty($thread['rights'][$editId]['canEdit'])) {
            $editing = $comments->ownForEdit($editId, $userId);
        }

        $this->view('news/show', [
            'title'        => $post->title . ' - Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'post'         => $post,
            'related'      => $this->posts->related($post, 3),
            'comments'     => $thread['comments'],
            'commentCount' => $thread['visibleCount'],
            'rights'       => $thread['rights'],
            'commentLocked' => $thread['locked'],
            'commentDraft' => $draft,
            'editing'      => $editing,
            'viewerId'     => $userId,
            'categories'   => $this->posts->categories(),
            'latest'       => $this->posts->latest(3),
            'loggedIn'     => Auth::check(),
            // Số giây còn phải đợi trước khi gửi bình luận tiếp: view khoá nút Gửi và đếm ngược
            'waitSeconds'  => $comments->waitSeconds($userId),
            'shopName'     => shop_info()['name'] !== '' ? shop_info()['name'] : 'Tiệm',
        ]);
    }

    /**
     * POST /tin-tuc/{slug}/binh-luan (đã đăng nhập).
     * step: '' gửi bình luận | force "Vẫn gửi" (dùng nội dung trong phiên) | back "Sửa lại" (giữ nội dung, chưa gửi).
     */
    public function comment(string $slug): void
    {
        $to    = '/tin-tuc/' . rawurlencode($slug) . '#binh-luan';
        $step  = $this->input('step');
        $draft = Session::get(self::DRAFT_KEY);
        $draft = is_array($draft) && ($draft['slug'] ?? '') === $slug && (int) ($draft['comment_id'] ?? 0) === 0 ? $draft : null;

        if ($step === 'back') {
            Session::forget(self::DRAFT_KEY);
            flash('_old', ['content' => $draft['content'] ?? '']);
            redirect($to);
        }
        $content = $step === 'force' && $draft !== null ? $draft['content'] : ($_POST['content'] ?? null);
        try {
            $result = (new CommentService())->add($slug, (int) Auth::id(), $content, $step === 'force' && $draft !== null);
        } catch (ValidationException $e) {
            Session::forget(self::DRAFT_KEY);
            flash('comment_error', $e->getMessage());
            flash('_old', ['content' => is_string($content) ? mb_substr($content, 0, 1000) : '']);
            redirect($to);
        }
        if (!$result['saved']) {
            Session::set(self::DRAFT_KEY, ['slug' => $result['post']->slug, 'comment_id' => 0, 'content' => $result['content'], 'banned' => $result['banned']]);
            redirect($result['post']->url() . '#binh-luan');
        }
        Session::forget(self::DRAFT_KEY);
        flash($result['banned'] ? 'comment_info' : 'comment_success', $result['message']);
        redirect($result['post']->url() . '#binh-luan');
    }

    /** POST /tin-tuc/binh-luan/{id}/sua: khách sửa bình luận của mình; step như comment(). */
    public function updateComment(string $id): void
    {
        $commentId = ctype_digit($id) && strlen($id) <= 10 ? (int) $id : 0;
        $userId    = (int) Auth::id();
        $service   = new CommentService();
        $own       = $service->ownForEdit($commentId, $userId);
        if ($own === null) {
            // Không phải trang bài bị gỡ: báo đúng lỗi bình luận rồi quay lại trang trước (hoặc danh sách tin)
            flash('comment_error', 'Bình luận không tồn tại, đã bị xoá hoặc không phải của bạn.');
            redirect($this->backToNews());
        }
        $slug  = (string) $own->postSlug;
        $to    = '/tin-tuc/' . rawurlencode($slug);
        $step  = $this->input('step');
        $draft = Session::get(self::DRAFT_KEY);
        $draft = is_array($draft) && (int) ($draft['comment_id'] ?? 0) === $commentId ? $draft : null;

        if ($step === 'back') {
            Session::forget(self::DRAFT_KEY);
            flash('_old', ['edit_content' => $draft['content'] ?? '']);
            redirect($to . '?sua-binh-luan=' . $commentId . '#binh-luan-' . $commentId);
        }
        $content = $step === 'force' && $draft !== null ? $draft['content'] : ($_POST['content'] ?? null);
        try {
            $result = $service->edit($commentId, $userId, $content, $step === 'force' && $draft !== null);
        } catch (ValidationException $e) {
            Session::forget(self::DRAFT_KEY);
            flash('comment_error', $e->getMessage());
            flash('_old', ['edit_content' => is_string($content) ? mb_substr($content, 0, 1000) : '']);
            redirect($to . '?sua-binh-luan=' . $commentId . '#binh-luan-' . $commentId);
        }
        if (!$result['saved']) {
            Session::set(self::DRAFT_KEY, ['slug' => $slug, 'comment_id' => $commentId, 'content' => $result['content'], 'banned' => $result['banned']]);
            redirect($to . '#binh-luan');
        }
        Session::forget(self::DRAFT_KEY);
        flash($result['banned'] ? 'comment_info' : 'comment_success', $result['message']);
        redirect($to . '#binh-luan');
    }

    /** POST /tin-tuc/binh-luan/{id}/xoa: khách xoá bình luận của mình (đã hỏi xác nhận ở trang bài). */
    public function deleteComment(string $id): void
    {
        $commentId = ctype_digit($id) && strlen($id) <= 10 ? (int) $id : 0;
        try {
            $slug = (new CommentService())->delete($commentId, (int) Auth::id());
        } catch (ValidationException $e) {
            flash('comment_error', $e->getMessage());
            redirect($this->backToNews());
        }
        Session::forget(self::DRAFT_KEY);
        flash('comment_success', 'Đã xoá bình luận.');
        redirect('/tin-tuc/' . rawurlencode($slug) . '#binh-luan');
    }

    /**
     * GET /tin-tuc/{slug}/binh-luan: nút "Đăng nhập để bình luận" trỏ tới đây. Khách chưa đăng nhập bị
     * AuthMiddleware đưa tới trang đăng nhập rồi quay lại đây, sau đó được chuyển về đúng ô bình luận của bài.
     */
    public function commentForm(string $slug): void
    {
        redirect('/tin-tuc/' . rawurlencode($slug) . '#binh-luan');
    }

    private function query(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    private function input(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    /** Bài không tồn tại, chưa đăng hoặc đã bị gỡ (UC-4.5, UC-4.11). */
    private function notFound(): void
    {
        http_response_code(404);
        View::render('news/not_found', ['title' => 'Không tìm thấy bài viết']);
    }

    /** Quay lại trang bài khách vừa đứng (cùng website) thay vì đưa về danh sách tin. */
    private function backToNews(): string
    {
        $ref  = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $path = (string) parse_url($ref, PHP_URL_PATH);
        $host = (string) parse_url($ref, PHP_URL_HOST);
        $same = $host === '' || $host === ($_SERVER['HTTP_HOST'] ?? '') || $host === strtok((string) ($_SERVER['HTTP_HOST'] ?? ''), ':');
        return $same && preg_match('~^/tin-tuc/[^/?#]+$~', $path) ? $path . '#binh-luan' : '/tin-tuc';
    }
}
