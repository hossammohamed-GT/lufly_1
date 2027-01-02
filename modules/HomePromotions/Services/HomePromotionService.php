<?php declare(strict_types=1);

namespace Modules\HomePromotions\Services;

use App\Services\ImageOptimizer;
use App\Services\MediaService;
use App\Services\SettingsService;
use Core\Database\DatabaseManager;
use Core\Localization\Translator;
use InvalidArgumentException;
use Throwable;

class HomePromotionService
{
    public const HOME_PLACEMENT = 'home_promotion';
    public const POPUP_PLACEMENT = 'home_popup';

    private const HOME_IMAGE_DEFAULTS = [
        'reference_width' => 832,
        'reference_height' => 1248,
        'orientation' => 'portrait',
    ];

    private const POPUP_IMAGE_DEFAULTS = [
        'example_width' => 1280,
        'example_height' => 720,
        'orientation' => 'landscape',
    ];

    public function __construct(
        private readonly DatabaseManager $db,
        private readonly SettingsService $settings,
        private readonly MediaService $media,
        private readonly Translator $translator,
        private readonly ?ImageOptimizer $imageOptimizer = null,
    ) {
    }

    public function homeEnabled(): bool
    {
        // Backward-compatible alias: the section switch is now the only
        // visibility control for the home promotional cards.
        return $this->sectionVisible();
    }

    public function sectionVisible(): bool
    {
        return $this->flag('home_promotions.section_visible', (bool) config('home-promotions.home.section_visible', true));
    }

    public function popupEnabled(): bool
    {
        return $this->flag('home_popup.enabled', (bool) config('home-promotions.popup.enabled', false));
    }

    public function flags(): array
    {
        return [
            'section_visible' => $this->sectionVisible(),
            'popup_enabled' => $this->popupEnabled(),
        ];
    }

    public function setFlagValue(string $key, bool $value, int|string|null $userId = null): void
    {
        $allowed = [
            'home_promotions.section_visible',
            'home_popup.enabled',
        ];
        if (!in_array($key, $allowed, true)) {
            throw new InvalidArgumentException('Unknown Home promotion setting.');
        }
        $this->settings->set($key, $value, $userId);
    }

    /**
     * Public cards. Reference samples are used only when no admin rows exist.
     * Once an admin row exists, only that row's newly uploaded image is used.
     */
    public function cards(string $locale): array
    {
        if (!$this->sectionVisible()) {
            return [];
        }

        $hasAdminRows = false;
        try {
            $allRows = $this->rows(self::HOME_PLACEMENT, false);
            // Soft-deleted admin rows still count as previous admin usage. They
            // must not make the reference samples reappear after the last delete.
            $hasAdminRows = $this->hasAnyRows(self::HOME_PLACEMENT);
        } catch (Throwable) {
            $allRows = [];
        }

        $translations = $this->translationsFor($allRows);
        $cards = [];
        foreach ($allRows as $row) {
            if (!$this->isLive($row) || trim((string) ($row['image_path'] ?? '')) === '') {
                continue;
            }
            $imagePath = (string) $row['image_path'];
            if (!asset_file_exists($imagePath)) {
                continue;
            }
            $card = $this->present($row, $translations, $locale);
            $card['image'] = asset($imagePath);
            $card['sample'] = false;
            $cards[] = $card;
        }

        if ($cards === [] && !$hasAdminRows && (bool) config('home-promotions.use_samples', true)) {
            return $this->sampleCards();
        }

        return $cards;
    }

    /**
     * Choose one random live popup image on each page load. Every row has its
     * own image and destination, so the selected image and link stay paired.
     */
    public function popup(string $locale): ?array
    {
        if (!$this->popupEnabled()) {
            return null;
        }

        try {
            $rows = $this->rows(self::POPUP_PLACEMENT, true);
        } catch (Throwable) {
            return null;
        }

        $translations = $this->translationsFor($rows);
        $available = [];
        foreach ($rows as $row) {
            if (!$this->isLive($row)) {
                continue;
            }
            $imagePath = trim((string) ($row['image_path'] ?? ''));
            if ($imagePath === '' || !asset_file_exists($imagePath)) {
                continue;
            }
            $item = $this->present($row, $translations, $locale);
            $url = trim((string) ($item['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            $item['image'] = asset($imagePath);
            $item['url'] = $url;
            $item['sample'] = false;
            $item['delay_ms'] = $this->normalizeDelay((int) ($row['delay_ms'] ?? 0));
            $item['duration_ms'] = $this->normalizeDuration((int) ($row['duration_ms'] ?? 0));
            $item['pause_on_hover'] = true;
            $available[] = $item;
        }

        if ($available === []) {
            return null;
        }

        return $available[array_rand($available)];
    }

    /** All non-deleted card rows for the dedicated admin screen. */
    public function adminCards(): array
    {
        try {
            $rows = $this->rows(self::HOME_PLACEMENT, false);
        } catch (Throwable) {
            return [];
        }
        $translations = $this->translationsFor($rows);
        $locale = $this->translator->getLocale();
        return array_map(fn (array $row): array => $this->present($row, $translations, $locale), $rows);
    }

    /** All non-deleted popup image rows for the dedicated admin screen. */
    public function adminPopups(): array
    {
        try {
            $rows = $this->rows(self::POPUP_PLACEMENT, false);
        } catch (Throwable) {
            return [];
        }
        $translations = $this->translationsFor($rows);
        $locale = $this->translator->getLocale();
        return array_map(function (array $row) use ($translations, $locale): array {
            $item = $this->present($row, $translations, $locale);
            $item['delay_ms'] = $this->normalizeDelay((int) ($row['delay_ms'] ?? 0));
            $item['duration_ms'] = $this->normalizeDuration((int) ($row['duration_ms'] ?? 0));
            return $item;
        }, $rows);
    }
    /** Backwards-compatible first-row accessor for older integrations. */
    public function adminPopup(): ?array
    {
        return $this->adminPopups()[0] ?? null;
    }

    /** Active products for the admin target selector; no product images are used. */
    public function productOptions(): array
    {
        try {
            $rows = $this->db->connection()->select(
                "SELECT p.id, p.slug, pt.locale, pt.name
                 FROM products p
                 LEFT JOIN product_translations pt ON pt.product_id = p.id
                 WHERE p.deleted_at IS NULL AND p.status = 'active'
                 ORDER BY p.id ASC, pt.locale ASC",
            );
        } catch (Throwable) {
            return [];
        }

        $locale = $this->translator->getLocale();
        $fallback = (string) config('localization.fallback', 'en');
        $options = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            if (!isset($options[$id])) {
                $options[$id] = [
                    'id' => $id,
                    'slug' => (string) $row['slug'],
                    'names' => [],
                ];
            }
            if (!empty($row['locale'])) {
                $options[$id]['names'][(string) $row['locale']] = (string) $row['name'];
            }
        }

        foreach ($options as &$option) {
            $names = $option['names'];
            $name = $names[$locale] ?? $names[$fallback] ?? null;
            if ($name === null && $names !== []) {
                $name = reset($names);
            }
            $option['name'] = (string) ($name ?? $option['slug']);
            unset($option['names']);
        }
        unset($option);

        return array_values($options);
    }

    /**
     * Validate and store one Home card. The image is validated before UploadService
     * moves it, so an invalid orientation cannot be left in the uploads directory.
     */
    public function saveCard(?int $id, array $data, ?array $file, int|string|null $ownerId = null): int
    {
        $existing = $id === null ? null : $this->findRow($id, self::HOME_PLACEMENT);
        if ($id !== null && $existing === null) {
            throw new InvalidArgumentException('The requested promotional card was not found.');
        }

        $target = $this->validatedTarget($data);
        $translations = $this->translationsFromData($data);
        $now = date('Y-m-d H:i:s');
        $sortOrder = isset($data['sort_order']) && $data['sort_order'] !== ''
            ? (int) $data['sort_order']
            : ($existing['sort_order'] ?? $this->nextSortOrder());
        // Finish all scalar validation before UploadService can move a file or
        // create a media row, so rejected requests leave no orphan upload.
        $image = $this->resolveImage($file, $existing, 'home', $ownerId);

        $values = [
            'placement' => self::HOME_PLACEMENT,
            'style' => 'promo',
            'link_url' => $target['link_url'],
            'image_path' => $image['path'],
            'image_width' => $image['width'],
            'image_height' => $image['height'],
            'target_type' => $target['target_type'],
            'target_id' => $target['target_id'],
            'delay_ms' => null,
            'duration_ms' => null,
            'is_active' => (int) ($data['is_active'] ?? 1) === 1 ? 1 : 0,
            'starts_at' => null,
            'ends_at' => null,
            'sort_order' => $sortOrder,
            'updated_at' => $now,
        ];

        $connection = $this->db->connection();
        $mediaId = $image['media_id'];
        try {
            $connection->transaction(function () use ($connection, $existing, $values, $translations, $now, &$id): void {
                if ($existing !== null) {
                    $id = (int) $existing['id'];
                    $connection->table('announcements')->where('id', $id)->update($values);
                } else {
                    $values['created_at'] = $now;
                    $id = (int) $connection->insert('announcements', $values);
                }
                $this->syncTranslations($id, $translations);
            });
        } catch (Throwable $exception) {
            $this->cleanupNewMedia($mediaId);
            throw $exception;
        }

        return (int) $id;
    }

    /** Create or update one independent popup image row. */
    public function savePopup(?int $id, array $data, ?array $file, int|string|null $ownerId = null): int
    {
        $existing = $id === null ? null : $this->findRow($id, self::POPUP_PLACEMENT);
        if ($id !== null && $existing === null) {
            throw new InvalidArgumentException('The requested popup image was not found.');
        }

        $target = $this->validatedTarget($data);
        $delay = $this->delayFromData($data);
        $duration = $this->durationFromData($data);
        // Validate all scalar fields before moving an uploaded image.
        $image = $this->resolveImage($file, $existing, 'popup', $ownerId);

        $now = date('Y-m-d H:i:s');
        $sortOrder = isset($data['sort_order']) && $data['sort_order'] !== ''
            ? (int) $data['sort_order']
            : ($existing['sort_order'] ?? $this->nextSortOrder(self::POPUP_PLACEMENT));
        $values = [
            'placement' => self::POPUP_PLACEMENT,
            'style' => 'promo',
            'link_url' => $target['link_url'],
            'image_path' => $image['path'],
            'image_width' => $image['width'],
            'image_height' => $image['height'],
            'target_type' => $target['target_type'],
            'target_id' => $target['target_id'],
            'delay_ms' => $delay,
            'duration_ms' => $duration,
            'is_active' => (int) ($data['is_active'] ?? 1) === 1 ? 1 : 0,
            'starts_at' => null,
            'ends_at' => null,
            'sort_order' => $sortOrder,
            'updated_at' => $now,
        ];

        $connection = $this->db->connection();
        $mediaId = $image['media_id'];
        $id = (int) ($existing['id'] ?? 0);
        try {
            $connection->transaction(function () use ($connection, $existing, $values, $now, &$id): void {
                if ($existing !== null) {
                    $id = (int) $existing['id'];
                    $connection->table('announcements')->where('id', $id)->update($values);
                } else {
                    $values['created_at'] = $now;
                    $id = (int) $connection->insert('announcements', $values);
                }
            });
        } catch (Throwable $exception) {
            $this->cleanupNewMedia($mediaId);
            throw $exception;
        }

        return $id;
    }

    public function toggleCard(int $id): void
    {
        $row = $this->findRow($id, self::HOME_PLACEMENT);
        if ($row === null) {
            throw new InvalidArgumentException('The requested promotional card was not found.');
        }
        $next = (int) ($row['is_active'] ?? 0) === 1 ? 0 : 1;
        $this->db->connection()->table('announcements')->where('id', $id)->update([
            'is_active' => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function togglePopup(int $id): void
    {
        $this->toggleRow($id, self::POPUP_PLACEMENT);
    }

    public function deleteCard(int $id): void
    {
        $row = $this->findRow($id, self::HOME_PLACEMENT);
        if ($row === null) {
            throw new InvalidArgumentException('The requested promotional card was not found.');
        }
        // Soft delete only; media and database history are preserved.
        $this->db->connection()->table('announcements')->where('id', $id)->update([
            'is_active' => 0,
            'deleted_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function deletePopup(int $id): void
    {
        $this->deleteRow($id, self::POPUP_PLACEMENT);
    }

    private function toggleRow(int $id, string $placement): void
    {
        $row = $this->findRow($id, $placement);
        if ($row === null) {
            throw new InvalidArgumentException('The requested promotional image was not found.');
        }
        $next = (int) ($row['is_active'] ?? 0) === 1 ? 0 : 1;
        $this->db->connection()->table('announcements')->where('id', $id)->update([
            'is_active' => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function deleteRow(int $id, string $placement): void
    {
        $row = $this->findRow($id, $placement);
        if ($row === null) {
            throw new InvalidArgumentException('The requested promotional image was not found.');
        }
        // Soft delete only; media and database history are preserved.
        $this->db->connection()->table('announcements')->where('id', $id)->update([
            'is_active' => 0,
            'deleted_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Actual image inspection shared by both admin forms and upload handling. */
    public function validateImage(array $file, string $feature): array
    {
        $rules = $this->imageRules($feature);
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Please choose an image file to upload.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp) || !is_readable($tmp)) {
            throw new InvalidArgumentException('The uploaded image could not be read.');
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $allowed = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
        ];
        if (!isset($allowed[$extension])) {
            throw new InvalidArgumentException('Use a JPG, JPEG, PNG, or WebP image.');
        }

        $info = @getimagesize($tmp);
        if ($info === false || empty($info[0]) || empty($info[1])) {
            throw new InvalidArgumentException('The selected file is not a valid image.');
        }
        $width = (int) $info[0];
        $height = (int) $info[1];
        $mime = (string) ($info['mime'] ?? '');
        if (!in_array($mime, $allowed[$extension], true)) {
            throw new InvalidArgumentException('The image extension and actual image type do not match.');
        }

        $orientation = (string) $rules['orientation'];
        if (($orientation === 'portrait' && $width >= $height) || ($orientation === 'landscape' && $width <= $height)) {
            $requirement = $orientation === 'portrait'
                ? 'portrait (height greater than width)'
                : 'landscape (width greater than height)';
            throw new InvalidArgumentException(sprintf(
                'The image must be %s. Received %d × %d px.',
                $requirement,
                $width,
                $height,
            ));
        }
        // Any resolution is accepted as long as the image has the required
        // orientation. Reference/example pixel sizes are guidance only.

        return [
            'width' => $width,
            'height' => $height,
            'mime' => $mime,
            'extension' => $extension,
            'orientation' => $orientation,
        ];
    }

    public function imageRules(string $feature): array
    {
        if ($feature === 'home') {
            return array_merge(self::HOME_IMAGE_DEFAULTS, (array) config('home-promotions.home.image', []));
        }
        if ($feature === 'popup') {
            return array_merge(self::POPUP_IMAGE_DEFAULTS, (array) config('home-promotions.popup.image', []));
        }
        throw new InvalidArgumentException('Unknown image feature.');
    }

    private function hasAnyRows(string $placement): bool
    {
        return $this->db->connection()->selectOne(
            'SELECT id FROM announcements WHERE placement = ? LIMIT 1',
            [$placement],
        ) !== null;
    }

    private function rows(string $placement, bool $activeOnly): array
    {
        $sql = 'SELECT * FROM announcements WHERE placement = ? AND deleted_at IS NULL';
        $bindings = [$placement];
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= ' ORDER BY sort_order ASC, id ASC';
        return $this->db->connection()->select($sql, $bindings);
    }

    private function findRow(int $id, string $placement): ?array
    {
        return $this->db->connection()->selectOne(
            'SELECT * FROM announcements WHERE id = ? AND placement = ? AND deleted_at IS NULL LIMIT 1',
            [$id, $placement],
        );
    }

    private function translationsFor(array $rows): array
    {
        $ids = array_values(array_unique(array_map(
            static fn (array $row): int => (int) ($row['id'] ?? 0),
            $rows,
        )));
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->connection()->select(
            "SELECT * FROM announcement_translations WHERE announcement_id IN ({$placeholders})",
            $ids,
        );
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['announcement_id']][(string) $row['locale']] = $row;
        }
        return $out;
    }

    private function present(array $row, array $translations, string $locale): array
    {
        $id = (int) ($row['id'] ?? 0);
        $map = $translations[$id] ?? [];
        $fallback = (string) config('localization.fallback', 'en');
        $chosen = $map[$locale] ?? $map[$fallback] ?? null;
        if ($chosen === null && $map !== []) {
            $chosen = reset($map);
        }
        $chosen = is_array($chosen) ? $chosen : [];
        $title = (string) ($chosen['message'] ?? '');
        $ctaLabel = trim((string) ($chosen['cta_label'] ?? ''));

        return array_merge($row, [
            'id' => $id,
            'title' => $title,
            'message' => $title,
            'eyebrow' => (string) ($chosen['eyebrow'] ?? ''),
            'description' => (string) ($chosen['description'] ?? ''),
            // Keep an empty CTA null so the views can use their localized default.
            'cta_label' => $ctaLabel !== '' ? $ctaLabel : null,
            'alt_text' => (string) ($chosen['alt_text'] ?? $title),
            'translations' => $map,
            'url' => $this->resolveTargetUrl($row),
        ]);
    }

    private function isLive(array $row): bool
    {
        if ((int) ($row['is_active'] ?? 0) !== 1) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        if (!empty($row['starts_at']) && (string) $row['starts_at'] > $now) {
            return false;
        }
        if (!empty($row['ends_at']) && (string) $row['ends_at'] < $now) {
            return false;
        }
        return true;
    }

    private function resolveTargetUrl(array $row): string
    {
        try {
            $type = (string) ($row['target_type'] ?? 'url');
            if ($type === 'product') {
                $productId = (int) ($row['target_id'] ?? 0);
                if ($productId < 1) {
                    return '';
                }
                $product = $this->db->connection()->selectOne(
                    "SELECT slug FROM products WHERE id = ? AND deleted_at IS NULL AND status = 'active' LIMIT 1",
                    [$productId],
                );
                $slug = (string) ($product['slug'] ?? '');
                return $slug !== '' ? route('products.show', ['slug' => $slug]) : '';
            }
            $link = trim((string) ($row['link_url'] ?? ''));
            return $link !== '' ? $link : '';
        } catch (Throwable) {
            return '';
        }
    }

    private function validatedTarget(array $data): array
    {
        $type = (string) ($data['target_type'] ?? 'url');
        if (!in_array($type, ['url', 'product'], true)) {
            throw new InvalidArgumentException('Choose either a custom link or a product.');
        }

        if ($type === 'product') {
            $productId = (int) ($data['product_id'] ?? 0);
            if ($productId < 1) {
                throw new InvalidArgumentException('Choose a product for this card.');
            }
            $product = $this->db->connection()->selectOne(
                "SELECT id FROM products WHERE id = ? AND deleted_at IS NULL AND status = 'active' LIMIT 1",
                [$productId],
            );
            if ($product === null) {
                throw new InvalidArgumentException('The selected product is not active.');
            }
            return ['target_type' => 'product', 'target_id' => $productId, 'link_url' => null];
        }

        $link = trim((string) ($data['link_url'] ?? ''));
        if ($link === '') {
            throw new InvalidArgumentException('Enter a custom link or choose a product.');
        }
        if (preg_match('/^(?:javascript|data|vbscript):/i', $link) === 1) {
            throw new InvalidArgumentException('This link type is not allowed.');
        }
        $parts = parse_url($link);
        if ($parts === false) {
            throw new InvalidArgumentException('Enter a valid link.');
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== '' && !in_array($scheme, ['http', 'https', 'mailto'], true)) {
            throw new InvalidArgumentException('Use an HTTP, HTTPS, mailto, or relative link.');
        }
        if ($scheme === '' && isset($parts['host'])) {
            throw new InvalidArgumentException('Enter a valid link.');
        }

        return ['target_type' => 'url', 'target_id' => null, 'link_url' => $link];
    }

    private function resolveImage(?array $file, ?array $existing, string $feature, int|string|null $ownerId): array
    {
        $hasFile = $file !== null && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if (!$hasFile) {
            $path = trim((string) ($existing['image_path'] ?? ''));
            if ($path === '') {
                $label = $feature === 'home' ? 'Home card' : 'Popup';
                throw new InvalidArgumentException($label . ' image is required.');
            }
            if (!asset_file_exists($path)) {
                throw new InvalidArgumentException('The existing image could not be found. Please upload a new image.');
            }
            return [
                'path' => $path,
                'width' => (int) ($existing['image_width'] ?? 0),
                'height' => (int) ($existing['image_height'] ?? 0),
                'media_id' => null,
            ];
        }

        $originalTmp = (string) $file['tmp_name'];
        $temporaryPath = null;
        try {
            // Validate the original before any file is moved. Popup images are
            // then optimized before UploadService applies its size limit.
            $dimensions = $this->validateImage($file, $feature);
            if ($feature === 'popup') {
                $optimizer = $this->imageOptimizer ?? new ImageOptimizer();
                $file = $optimizer->optimize($file);
                if ((string) $file['tmp_name'] !== $originalTmp) {
                    $temporaryPath = (string) $file['tmp_name'];
                }
                // Verify the processed file as well, including its new
                // dimensions, MIME type, extension, and orientation.
                $dimensions = $this->validateImage($file, $feature);
            }

            $collection = $feature === 'home' ? 'home-promotions' : 'home-popup';
            $media = $this->media->storeFromUpload($file, $collection, $ownerId === null ? null : (int) $ownerId);
            $mediaId = (int) $media->id;
            try {
                $this->db->connection()->table('media')->where('id', $mediaId)->update([
                    'width' => $dimensions['width'],
                    'height' => $dimensions['height'],
                    'meta' => json_encode([
                        'feature' => $feature,
                        'orientation' => $dimensions['orientation'],
                    ], JSON_UNESCAPED_UNICODE),
                ]);
            } catch (Throwable $exception) {
                $this->cleanupNewMedia($mediaId);
                throw $exception;
            }

            return [
                'path' => (string) $media->path,
                'width' => $dimensions['width'],
                'height' => $dimensions['height'],
                'media_id' => $mediaId,
            ];
        } finally {
            // UploadService may rename or copy the temporary optimized file.
            // Remove it only when it still exists after that operation.
            if ($temporaryPath !== null && is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
        }
    }

    private function cleanupNewMedia(?int $mediaId): void
    {
        if ($mediaId === null || $mediaId < 1) {
            return;
        }
        try {
            $this->media->delete($mediaId);
        } catch (Throwable) {
            // Preserve the original validation/database exception.
        }
    }

    private function translationsFromData(array $data): array
    {
        $fallback = (string) config('localization.fallback', 'en');
        $fallbackTitle = trim((string) ($data['message_' . $fallback] ?? $data['message_en'] ?? ''));
        if ($fallbackTitle === '') {
            throw new InvalidArgumentException('Enter a title in the fallback language.');
        }

        $out = [];
        foreach ($this->translator->locales() as $locale) {
            $title = trim((string) ($data['message_' . $locale] ?? ''));
            $eyebrow = trim((string) ($data['eyebrow_' . $locale] ?? ''));
            $description = trim((string) ($data['description_' . $locale] ?? ''));
            $cta = trim((string) ($data['cta_' . $locale] ?? ''));
            $alt = trim((string) ($data['alt_text_' . $locale] ?? ''));
            $out[$locale] = [
                'message' => $title !== '' ? $title : $fallbackTitle,
                'eyebrow' => $eyebrow !== '' ? $eyebrow : null,
                'description' => $description !== '' ? $description : null,
                'cta_label' => $cta !== '' ? $cta : null,
                'alt_text' => $alt !== '' ? $alt : ($title !== '' ? $title : $fallbackTitle),
            ];
        }
        return $out;
    }

    private function syncTranslations(int $announcementId, array $translations): void
    {
        $connection = $this->db->connection();
        foreach ($translations as $locale => $translation) {
            $values = [
                'message' => (string) $translation['message'],
                'cta_label' => $translation['cta_label'],
                'eyebrow' => $translation['eyebrow'],
                'description' => $translation['description'],
                'alt_text' => $translation['alt_text'],
            ];
            $existing = $connection->selectOne(
                'SELECT id FROM announcement_translations WHERE announcement_id = ? AND locale = ? LIMIT 1',
                [$announcementId, $locale],
            );
            if ($existing !== null) {
                $connection->table('announcement_translations')->where('id', (int) $existing['id'])->update($values);
                continue;
            }
            $connection->insert('announcement_translations', array_merge([
                'announcement_id' => $announcementId,
                'locale' => $locale,
            ], $values));
        }
    }

    private function durationFromData(array $data): int
    {
        $seconds = (float) ($data['duration_seconds'] ?? 7);
        $duration = (int) round($seconds * 1000);
        $min = (int) config('home-promotions.popup.min_duration_ms', 1000);
        $max = (int) config('home-promotions.popup.max_duration_ms', 60000);
        if ($duration < $min || $duration > $max) {
            throw new InvalidArgumentException(sprintf(
                'The popup duration must be between %.1f and %.1f seconds.',
                $min / 1000,
                $max / 1000,
            ));
        }
        return $duration;
    }

    private function normalizeDuration(int $duration): int
    {
        $min = (int) config('home-promotions.popup.min_duration_ms', 1000);
        $max = (int) config('home-promotions.popup.max_duration_ms', 60000);
        if ($duration < $min || $duration > $max) {
            return (int) config('home-promotions.popup.duration_ms', 7000);
        }
        return $duration;
    }

    private function delayFromData(array $data): int
    {
        $seconds = (float) ($data['delay_seconds'] ?? 2.5);
        $delay = (int) round($seconds * 1000);
        if ($delay < 2000 || $delay > 60000) {
            throw new InvalidArgumentException('The popup delay must be between 2 and 60 seconds.');
        }
        return $delay;
    }

    private function normalizeDelay(int $delay): int
    {
        if ($delay < 2000 || $delay > 60000) {
            return (int) config('home-promotions.popup.delay_ms', 2500);
        }
        return $delay;
    }

    private function nextSortOrder(string $placement = self::HOME_PLACEMENT): int
    {
        $row = $this->db->connection()->selectOne(
            'SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_order FROM announcements WHERE placement = ? AND deleted_at IS NULL',
            [$placement],
        );
        return (int) ($row['next_order'] ?? 1);
    }

    private function flag(string $key, bool $default): bool
    {
        try {
            $value = $this->settings->get($key, $default);
        } catch (Throwable) {
            return $default;
        }
        if (is_bool($value)) {
            return $value;
        }
        if ($value === null) {
            return $default;
        }
        if (is_numeric($value)) {
            return (int) $value === 1;
        }
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    private function sampleCards(): array
    {
        $samples = [
            ['Patented Technology', 'Nano-Battery Sensor Mixer', 'Wire-free touchless infrared sensor mixer engineered for precise, effortless control.'],
            ['Minimalist Touchless', 'No Wires. Just Pure Flow.', 'Concealed wall-mounted sensing crafted for architectural hospitality suites.'],
            ['Architectural Surfaces', 'Nine Signature PVD Finishes', 'Molecular-bonded PVD surfaces in a curated palette of lasting luxury finishes.'],
            ['Nano-Battery Series', 'Touchless. Effortless.', 'Compact cylindrical sensor mixer with integrated side temperature control.'],
            ['Smart Building System', 'Central Vacuum System', 'Concealed suction infrastructure for whisper-quiet rooms and zero dust recirculation.'],
            ['Spatial Sanctuary', 'Architectural Spa Suites', 'Coordinated bathroom suites with rainfall showers and sculptural forms.'],
        ];
        $url = '#';
        try {
            $url = route('products.index');
        } catch (Throwable) {
            // The samples remain usable in an isolated view test.
        }

        $cards = [];
        foreach ($samples as $index => [$eyebrow, $title, $description]) {
            $number = $index + 1;
            $cards[] = [
                'id' => 'sample-' . $number,
                'title' => $title,
                'message' => $title,
                'eyebrow' => $eyebrow,
                'description' => $description,
                'cta_label' => 'Explore',
                'alt_text' => $title,
                'url' => $url,
                'image' => asset('frontend/home/promotions/samples/card-' . $number . '.jpg'),
                'image_width' => 832,
                'image_height' => 1248,
                'sample' => true,
            ];
        }
        return $cards;
    }
}
