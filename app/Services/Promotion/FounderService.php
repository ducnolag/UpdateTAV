<?php
namespace App\Services\Promotion;

use App\Core\ValidationException;
use App\Repositories\Promotion\FounderRepository;
use App\Services\Shared\AdminInput;
use App\Services\Shared\ImageStorage;
use App\Services\System\ActivityLog;

class FounderService
{
    private FounderRepository $repo;
    private ImageStorage $images;
    public function __construct() { $this->repo = new FounderRepository(); $this->images = new ImageStorage(); }
    public function all(): array { return $this->repo->all(); }
    public function save(?int $id, array $input, $file): void
    {
        $old = $id !== null ? $this->repo->find($id) : null;
        if ($id !== null && $old === null) { throw new ValidationException('Người lập tiệm không tồn tại.'); }
        $name = AdminInput::text($input['name'] ?? null, 'tên', 1, 50);
        $order = AdminInput::int($input['sort_order'] ?? '0', 'thứ tự', 0, 9999);
        $image = ImageStorage::hasUpload($file) ? $this->images->store($file, 'theme', ThemeRegistry::imageRules('home.founders.1.photo')) : null;
        try {
            if ($id === null) {
                $this->repo->create($name, $image['url'] ?? null, $image['public_id'] ?? null, $order);
            } else {
                $this->repo->update($id, $name, $image['url'] ?? $old['image_url'], $image['public_id'] ?? ($image ? null : $old['image_public_id']), $image ? 1 : (int) $old['image_owned'], $order);
            }
        } catch (\Throwable $e) {
            if ($image) { $this->images->delete($image['url'], $image['public_id']); }
            throw $e;
        }
        if ($image && $old && $old['image_owned']) { $this->images->delete($old['image_url'], $old['image_public_id']); }
        ActivityLog::record($id === null ? 'founder.create' : 'founder.update', 'founder', $id, $name);
    }
    public function delete(int $id): void
    {
        $old = $this->repo->find($id);
        if (!$old) { throw new ValidationException('Người lập tiệm không tồn tại.'); }
        $this->repo->delete($id);
        if ($old['image_owned']) { $this->images->delete($old['image_url'], $old['image_public_id']); }
        ActivityLog::record('founder.delete', 'founder', $id, $old['name']);
    }
}
