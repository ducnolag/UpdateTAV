<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Core\View;
use App\Services\Support\PostService;

/** Trang tin tức: danh sách, chi tiết bài viết và bình luận của khách đã đăng nhập. */
class NewsController extends Controller
{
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
        $this->view('news/show', [
            'title'      => $post->title . ' - Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'post'       => $post,
            'related'    => $this->posts->related($post, 3),
            'comments'   => $this->posts->comments($post),
            'categories' => $this->posts->categories(),
            'latest'     => $this->posts->latest(3),
            'loggedIn'   => Auth::check(),
        ]);
    }

    /** POST /tin-tuc/{slug}/binh-luan (đã đăng nhập). */
    public function comment(string $slug): void
    {
        try {
            $post = $this->posts->addComment($slug, (int) Auth::id(), $_POST['content'] ?? null);
        } catch (ValidationException $e) {
            flash('comment_error', $e->getMessage());
            flash('_old', ['content' => is_string($_POST['content'] ?? null) ? mb_substr($_POST['content'], 0, 1000) : '']);
            redirect('/tin-tuc/' . rawurlencode($slug) . '#binh-luan');
        }
        flash('comment_success', 'Đã gửi bình luận. Cảm ơn bạn!');
        redirect($post->url() . '#binh-luan');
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

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['title' => 'Không tìm thấy bài viết']);
    }
}
