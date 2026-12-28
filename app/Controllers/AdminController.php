<?php

namespace App\Controllers;

use App\Models\BarangModel;
use App\Models\GambarBarangModel;
use App\Models\GambarBarang3000Model;
use App\Models\ArtikelModel;
use App\Models\GambarArtikelModel;
use App\Models\KabupatenModel;
use App\Models\KecamatanModel;
use App\Models\KelurahanModel;
use App\Models\PembeliModel;
use App\Models\PemesananModel;
use App\Models\PemesananGudangModel;
use App\Models\ProvinsiModel;
use App\Models\UserModel;
use App\Models\KoleksiModel;
use App\Models\JenisModel;
use App\Models\AjukanPrintModel;
use App\Models\KartuStokModel;
use App\Models\GambarHeaderModel;
use App\Models\PemesananOfflineModel;
use App\Models\PemesananOfflineItemModel;
use App\Models\VoucherModel;
use App\Models\VoucherUsageModel;
use App\Models\ProjectInteriorModel;
use App\Models\ProjectInteriorPaymentModel;
use App\Models\SuratJalanModel;
use App\Models\SuratJalanItemModel;
use App\Models\ProjectInteriorItemModel;
use App\Models\PartnerModel;
use App\Services\AuditLogService;
use App\Services\FreeShippingService;
use App\Services\ApmShippingRateService;
use App\Services\MetaCapiSettingsService;
use App\Services\AdminRbacService;
use App\Services\SpamAccountCleanupService;
use App\Services\R2ProductImageService;
use App\Services\HomeAssetManager;

// Import Traits for modular organization
use App\Controllers\Admin\Traits\ProductTrait;
use App\Controllers\Admin\Traits\ArticleTrait;
use App\Controllers\Admin\Traits\VoucherTrait;
use App\Controllers\Admin\Traits\MutasiTrait;
use App\Controllers\Admin\Traits\OrderOnlineTrait;
use App\Controllers\Admin\Traits\OrderOfflineTrait;
use App\Controllers\Admin\Traits\SuratJalanTrait;
use App\Controllers\Admin\Traits\HelperTrait;
use App\Controllers\Admin\Traits\ProjectInteriorTrait;

class AdminController extends BaseController
{
    private function invalidatePublicCatalogCaches(): void
    {
        (new \App\Services\CoordinatedPublicCache())->invalidate('ilena_public_navbar_data_v4', 'navbar');
        (new \App\Services\CoordinatedPublicCache())->invalidate('ilena_smart_catalog_search_index_v2', 'catalog_search');
        $this->invalidatePublicSitemapCache();
    }

    private function invalidatePublicSitemapCache(): void
    {
        (new \App\Services\CoordinatedPublicCache())->invalidate('ilena_public_sitemap_v3', 'sitemap');
    }

    private const PRODUCT_IMAGE_MAX_BYTES = 4 * 1024 * 1024;
    private const PRODUCT_IMAGE_MAX_MB = 4;
    private const PRODUCT_IMAGE_MAX_FILES = 25;
    private const PRODUCT_IMAGE_MAX_DIMENSION = 6000;
    private const PRODUCT_IMAGE_MAX_PIXELS = 25000000;
    private const PRODUCT_IMAGE_ALLOWED_MIMES = ['image/webp'];

    // Use Traits for code organization
    use ProductTrait;
    use ArticleTrait;
    use VoucherTrait;
    use MutasiTrait;
    use OrderOnlineTrait;
    use OrderOfflineTrait;
    use SuratJalanTrait;
    use HelperTrait;
    use ProjectInteriorTrait;


    protected $barangModel;
    protected $gambarBarangModel;
    protected $gambarHeaderModel;
    protected $gambarBarang3000Model;
    protected $artikelModel;
    protected $gambarArtikelModel;
    protected $userModel;
    protected $pembeliModel;
    protected $pemesananModel;
    protected $pemesananGudangModel;
    protected $koleksiModel;
    protected $jenisModel;
    protected $ajukanPrintModel;
    protected $kartuStokModel;
    protected $session;
    protected $apikey_img_ilena;
    protected $pemesananOfflineModel;
    protected $pemesananOfflineItemModel;
    protected $provinsiModel;
    protected $kabupatenModel;
    protected $kecamatanModel;
    protected $kelurahanModel;
    protected $voucherModel;
    protected $voucherUsageModel;
    protected $projectInteriorModel;
    protected $projectInteriorPaymentModel;
    protected $suratJalanModel;
    protected $suratJalanItemModel;
    protected $projectInteriorItemModel;
    protected $partnerModel;
    protected R2ProductImageService $r2ProductImages;
    protected HomeAssetManager $homeAssetManager;
    private bool $sliderUploadStorageUnavailable = false;





    public function __construct()
    {
        $this->barangModel = new BarangModel();
        $this->gambarBarangModel = new GambarBarangModel();
        $this->gambarHeaderModel = new GambarHeaderModel();
        $this->gambarBarang3000Model = new GambarBarang3000Model();
        $this->gambarArtikelModel = new GambarArtikelModel();
        $this->artikelModel = new ArtikelModel();
        $this->userModel = new UserModel();
        $this->pembeliModel = new PembeliModel();
        $this->pemesananModel = new PemesananModel();
        $this->pemesananGudangModel = new PemesananGudangModel();
        $this->koleksiModel = new KoleksiModel();
        $this->jenisModel = new JenisModel();
        $this->ajukanPrintModel = new AjukanPrintModel();
        $this->kartuStokModel = new KartuStokModel();
        $this->pemesananOfflineModel = new PemesananOfflineModel();
        $this->pemesananOfflineItemModel = new PemesananOfflineItemModel();
        $this->session = \Config\Services::session();
        $this->apikey_img_ilena = env('APIKEY_IMG_ILENA', 'DefaultValue');
        $this->provinsiModel = new ProvinsiModel();
        $this->kabupatenModel = new KabupatenModel();
        $this->kecamatanModel = new KecamatanModel();
        $this->kelurahanModel = new KelurahanModel();
        $this->voucherModel = new VoucherModel();
        $this->voucherUsageModel = new VoucherUsageModel();
        $this->projectInteriorModel = new ProjectInteriorModel();
        $this->projectInteriorPaymentModel = new ProjectInteriorPaymentModel();
        $this->suratJalanModel = new SuratJalanModel();
        $this->suratJalanItemModel = new SuratJalanItemModel();
        $this->projectInteriorItemModel = new ProjectInteriorItemModel();
        $this->partnerModel = new PartnerModel();
        $this->r2ProductImages = new R2ProductImageService();
        $this->homeAssetManager = new HomeAssetManager($this->r2ProductImages);
        
    }

    public function dashboard()
    {
        $testEmails = ['galihsuks123@gmail.com','ilenafurniture@gmail.com','galih8.4.2001@gmail.com','adityaanugrah494@gmail.com','tipaun0605@gmail.com','uuua5021@gmail.com'];
        $websiteOrderBase = static function () use ($testEmails) {
            return (new PemesananModel())
                ->like('id_midtrans', 'IL', 'after')
                ->whereNotIn('email', $testEmails);
        };

        // Dashboard only needs compact inventory fields; loading complete product
        // descriptions and image metadata on every admin landing page was wasteful.
        $allProducts = $this->barangModel->select('id, nama, varian, active')->findAll();
        $lowStockProducts = [];
        foreach ($allProducts as $product) {
            $variants = json_decode($product['varian'] ?? '[]', true) ?: [];
            $totalStock = 0;
            foreach ($variants as $variant) {
                $totalStock += (int)($variant['stok'] ?? 0);
            }
            if ($totalStock <= 3) {
                $lowStockProducts[] = [
                    'id' => $product['id'] ?? '',
                    'nama' => $product['nama'] ?? '-',
                    'stok' => $totalStock,
                ];
            }
        }

        $recentOrders = $websiteOrderBase()
            ->orderBy('id', 'desc')
            ->findAll(6);

        $paidOrders = $websiteOrderBase()
            ->select('data_mid')
            ->whereIn('status', ['Proses', 'Dikirim', 'Selesai'])
            ->findAll();
        $revenue = 0;
        foreach ($paidOrders as $order) {
            $mid = json_decode($order['data_mid'] ?? '{}', true) ?: [];
            $revenue += (int) round((float)($mid['gross_amount'] ?? 0));
        }

        $orderAttention = \App\Services\WebsiteOrderAttention::counts(db_connect(), $testEmails);
        $supportChatWaitingCount = 0;
        $canSeeSupportChat = (new AdminRbacService())->hasPermission((string) session()->get('email'), 'support_chat');
        if ($canSeeSupportChat) {
            $supportChatWaitingCount = \App\Services\AdminOperationalNotifications::waitingHumanChats(db_connect());
        }
        $stats = [
            'totalProducts' => $this->barangModel->countAllResults(),
            'activeProducts' => $this->barangModel->where('active', '1')->countAllResults(),
            'lowStock' => count($lowStockProducts),
            'websiteOrdersTodo' => $orderAttention['total'],
            'manualPaymentConfirmation' => $orderAttention['manual_payment_confirmation'],
            'processingOrders' => $orderAttention['processing'],
            'legacyShipmentDates' => $orderAttention['legacy_shipment_date'],
            'waitingHumanChats' => $supportChatWaitingCount,
            'paidOrders' => $websiteOrderBase()->whereIn('status', ['Proses', 'Dikirim', 'Selesai'])->countAllResults(),
            'revenue' => $revenue,
            'articles' => $this->artikelModel->countAllResults(),
            'activeVouchers' => (new VoucherModel())->where('aktif', 1)->countAllResults(),
        ];

        return view('admin/dashboard', [
            'title' => 'Dashboard Admin',
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'lowStockProducts' => array_slice($lowStockProducts, 0, 6),
            'websiteOrderTodoCount' => $orderAttention['total'],
            'supportChatWaitingCount' => $supportChatWaitingCount,
            'canSeeSupportChat' => $canSeeSupportChat,
        ]);
    }

    private function ensurePartnerTable(): void
    {
        $db = \Config\Database::connect();
        if ($db->tableExists('partners')) {
            return;
        }

        $forge = \Config\Database::forge();
        $forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 160],
            'city' => ['type' => 'VARCHAR', 'constraint' => 120],
            'address' => ['type' => 'TEXT'],
            'maps_url' => ['type' => 'TEXT', 'null' => true],
            'image_url' => ['type' => 'TEXT', 'null' => true],
            'lat' => ['type' => 'DECIMAL', 'constraint' => '12,8', 'null' => true],
            'lng' => ['type' => 'DECIMAL', 'constraint' => '12,8', 'null' => true],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $forge->addKey('id', true);
        $forge->createTable('partners', true);
    }

    public function partners()
    {
        $this->ensurePartnerTable();
        if ($this->partnerModel->countAllResults() === 0) {
            $this->seedPartnersFromLegacyView();
        }

        return view('admin/partners', [
            'title' => 'Partner Ilena',
            'partners' => $this->partnerModel
                ->orderBy('sort_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->findAll(),
            'editPartner' => ($id = $this->request->getGet('edit')) ? $this->partnerModel->find($id) : null,
        ]);
    }

    private function seedPartnersFromLegacyView(): void
    {
        $viewPath = APPPATH . 'Views/pages/mitra.php';
        if (!is_file($viewPath)) {
            return;
        }
        $source = file_get_contents($viewPath);
        if (!preg_match('/const\s+LEGACY_MITRA\s*=\s*\[(.*?)\];\s*const\s+MITRA/s', $source, $match)) {
            return;
        }

        preg_match_all('/\{\s*(.*?)\n\s*\}/s', $match[1], $objects);
        $now = date('Y-m-d H:i:s');
        $rows = [];
        $readString = static function (string $object, string $field): string {
            return preg_match('/\b' . preg_quote($field, '/') . '\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/s', $object, $m)
                ? stripcslashes($m[1])
                : '';
        };

        foreach ($objects[1] as $index => $object) {
            $name = trim($readString($object, 'name'));
            $city = trim($readString($object, 'city'));
            $address = trim($readString($object, 'address'));
            if ($name === '' || $city === '' || $address === '') {
                continue;
            }

            $img = trim($readString($object, 'img'));
            $img = str_replace('<?= $apikey_img_ilena ?>', $this->apikey_img_ilena, $img);
            $lat = null;
            $lng = null;
            if (preg_match('/coords\s*:\s*\[\s*([-0-9.]+)\s*,\s*([-0-9.]+)\s*\]/', $object, $coord)) {
                $lat = (float) $coord[1];
                $lng = (float) $coord[2];
            }

            $rows[] = [
                'name' => $name,
                'city' => $city,
                'address' => $address,
                'maps_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address),
                'image_url' => $img,
                'lat' => $lat,
                'lng' => $lng,
                'active' => 1,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($rows)) {
            $this->partnerModel->insertBatch($rows);
        }
    }

    public function actionPartner($id = null)
    {
        $this->ensurePartnerTable();
        $data = $this->request->getPost();
        $now = date('Y-m-d H:i:s');
        $payload = [
            'name' => trim((string) ($data['name'] ?? '')),
            'city' => trim((string) ($data['city'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'maps_url' => trim((string) ($data['maps_url'] ?? '')),
            'image_url' => trim((string) ($data['image_url'] ?? '')),
            'lat' => $data['lat'] !== '' ? (float) $data['lat'] : null,
            'lng' => $data['lng'] !== '' ? (float) $data['lng'] : null,
            'active' => !empty($data['active']) ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'updated_at' => $now,
        ];

        if ($payload['name'] === '' || $payload['city'] === '' || $payload['address'] === '') {
            return redirect()->back()->with('error', 'Nama, kota, dan alamat wajib diisi.')->withInput();
        }
        if ($payload['maps_url'] === '') {
            $payload['maps_url'] = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($payload['address']);
        }
        if (!preg_match('#^https?://#i', $payload['maps_url'])) {
            $payload['maps_url'] = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($payload['address']);
        }
        if ($payload['image_url'] !== '' && !preg_match('#^https?://#i', $payload['image_url'])) {
            $payload['image_url'] = '';
        }

        if ($id) {
            $this->partnerModel->update($id, $payload);
            return redirect()->to('/admin/partners')->with('success', 'Partner berhasil diperbarui.');
        }

        $payload['created_at'] = $now;
        $this->partnerModel->insert($payload);
        return redirect()->to('/admin/partners')->with('success', 'Partner berhasil ditambahkan.');
    }

    public function deletePartner($id)
    {
        $this->ensurePartnerTable();
        $this->partnerModel->delete($id);
        return redirect()->to('/admin/partners')->with('success', 'Partner berhasil dihapus.');
    }

    public function portfolio()
    {
        $db = db_connect();
        if (!$db->tableExists('portfolio_projects')) {
            return redirect()->to('/admin')->with('error', 'Data portofolio belum siap. Jalankan migrasi terbaru terlebih dahulu.');
        }

        $model = new \App\Models\PortfolioProjectModel();
        $editId = max(0, (int) $this->request->getGet('edit'));
        return view('admin/portfolio', [
            'title' => 'Portofolio Ilena',
            'projects' => $model->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->paginate(20, 'portfolio'),
            'pager' => $model->pager,
            'editProject' => $editId > 0 ? $model->find($editId) : null,
            'portfolioPageEnabled' => !empty((new \App\Services\PortfolioService())->pageData()['enabled']),
        ]);
    }

    public function qrGenerator()
    {
        return view('admin/qr_generator', [
            'title' => 'QR Custom & Find Us',
            'qrLandingConfig' => (new \App\Services\QrLandingPageService())->get(),
        ]);
    }

    public function saveQrLandingPage()
    {
        $service = new \App\Services\QrLandingPageService();
        $input = (array) $this->request->getPost();
        $current = $service->get();

        try {
            foreach (['background_upload' => 'background', 'logo_upload' => 'logo'] as $field => $kind) {
                if (($input['reset_' . $kind] ?? '') === '1') {
                    $input[$kind . '_image'] = $kind === 'logo'
                        ? 'img/logo/ilenabckitam.avif'
                        : 'img/find-us/find-us-background.jpg';
                    continue;
                }
                $file = $this->request->getFile($field);
                if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                    $input[$kind . '_image'] = $this->storeQrLandingImage($file, $kind);
                } else {
                    $input[$kind . '_image'] = (string) ($current[$kind . '_image'] ?? '');
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'QR Find Us image upload rejected: {type}', ['type' => get_class($e)]);
            return redirect()->to('/admin/qr-generator')->with('error', 'Gambar tidak tersimpan. Gunakan JPG, PNG, atau WebP yang valid, maksimal 5 MB dan 6000 � 6000 piksel.');
        }

        $saved = $service->save($input);
        if (!$saved) {
            return redirect()->to('/admin/qr-generator')->with('error', 'Perubahan halaman Find Us belum tersimpan. Periksa kembali isi dan tautannya.');
        }
        return redirect()->to('/admin/qr-generator')->with('success', 'Halaman Find Us berhasil diperbarui. QR yang mengarah ke /find-us akan menampilkan perubahan ini.');
    }

    private function storeQrLandingImage($file, string $kind): string
    {
        if (!$file->isValid() || $file->hasMoved() || $file->getSize() > 5 * 1024 * 1024) {
            throw new \RuntimeException('Invalid upload.');
        }

        $mimeToExtension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = strtolower((string) $file->getMimeType());
        if (!isset($mimeToExtension[$mime])) throw new \RuntimeException('Unsupported image.');

        $imageInfo = @getimagesize($file->getTempName());
        if (!$imageInfo || $imageInfo[0] < 1 || $imageInfo[1] < 1
            || $imageInfo[0] > 6000 || $imageInfo[1] > 6000
            || ($imageInfo[0] * $imageInfo[1]) > 25000000) {
            throw new \RuntimeException('Invalid image dimensions.');
        }

        $directory = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'find-us';
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Upload directory unavailable.');
        }
        if (!is_writable($directory)) @chmod($directory, 0775);
        if (!is_writable($directory)) throw new \RuntimeException('Upload directory is not writable.');

        $filename = $kind . '-' . bin2hex(random_bytes(12)) . '.' . $mimeToExtension[$mime];
        $file->move($directory, $filename, false);
        return 'img/find-us/' . $filename;
    }

    public function togglePortfolioVisibility()
    {
        $enabled = $this->request->getPost('page_enabled') === '1';
        if (!(new \App\Services\PortfolioService())->setPageEnabled($enabled)) {
            return redirect()->to('/admin/portfolio')->with('error', 'Status halaman belum tersimpan. Pastikan migrasi portofolio sudah dijalankan.');
        }
        return redirect()->to('/admin/portfolio')->with('success', $enabled
            ? 'Halaman Portofolio aktif dan dapat dilihat pengunjung.'
            : 'Halaman Portofolio disembunyikan; pengunjung akan melihat tampilan segera hadir.');
    }

    public function savePortfolioProject()
    {
        $model = new \App\Models\PortfolioProjectModel();
        if (!db_connect()->tableExists('portfolio_projects')) {
            return redirect()->to('/admin/portfolio')->with('error', 'Tabel portofolio belum tersedia. Jalankan migrasi terbaru.');
        }

        $data = $this->request->getPost();
        $id = max(0, (int) ($data['id'] ?? 0));
        $plain = static fn ($value, int $limit): string => mb_substr(trim(strip_tags((string) $value)), 0, $limit);
        $titleId = $plain($data['title_id'] ?? '', 180);
        if ($titleId === '') return redirect()->back()->withInput()->with('error', 'Judul Bahasa Indonesia wajib diisi.');

        $slugSource = trim((string) ($data['slug'] ?? '')) ?: $titleId;
        $asciiSlugSource = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $slugSource) : false;
        $slug = strtolower((string) ($asciiSlugSource ?: $slugSource));
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
        if ($slug === '') return redirect()->back()->withInput()->with('error', 'Slug portofolio tidak valid.');
        $baseSlug = mb_substr($slug, 0, 160);
        $slug = $baseSlug;
        $suffix = 2;
        while ($model->where('slug', $slug)->where('id !=', $id ?: 0)->first()) {
            $slug = mb_substr($baseSlug, 0, 168) . '-' . $suffix++;
        }

        $safeMedia = static function ($value, bool $video = false): string {
            $url = trim((string) $value);
            if ($url === '') return '';
            if (str_starts_with($url, '/uploads/portfolio/')) {
                $path = parse_url($url, PHP_URL_PATH) ?: '';
                return preg_match($video ? '/\.(mp4|webm)$/i' : '/\.(webp|avif|jpe?g|png)$/i', $path) ? $url : '';
            }
            if (!filter_var($url, FILTER_VALIDATE_URL)) return '';
            $parts = parse_url($url);
            if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host'])) return '';
            $path = (string) ($parts['path'] ?? '');
            return preg_match($video ? '/\.(mp4|webm)$/i' : '/\.(webp|avif|jpe?g|png)$/i', $path) ? $url : '';
        };

        $gallery = preg_split('/\R/u', (string) ($data['gallery_urls'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $gallery = array_values(array_unique(array_filter(array_map(static fn ($url) => $safeMedia($url), array_slice($gallery, 0, 12)))));
        $cover = $safeMedia($data['cover_image'] ?? '');
        $video = $safeMedia($data['video_url'] ?? '', true);
        if (trim((string) ($data['cover_image'] ?? '')) !== '' && $cover === '') {
            return redirect()->back()->withInput()->with('error', 'URL foto utama harus HTTPS dan berformat WebP, AVIF, JPG, JPEG, atau PNG.');
        }
        if (trim((string) ($data['video_url'] ?? '')) !== '' && $video === '') {
            return redirect()->back()->withInput()->with('error', 'Video harus berupa URL HTTPS MP4/WebM atau file lokal di uploads/portfolio.');
        }

        $year = (int) ($data['completed_year'] ?? 0);
        $year = $year >= 1900 && $year <= ((int) date('Y') + 5) ? $year : null;
        $now = date('Y-m-d H:i:s');
        $payload = [
            'slug' => $slug,
            'title_id' => $titleId,
            'title_en' => $plain($data['title_en'] ?? '', 180),
            'category_id' => $plain($data['category_id'] ?? '', 100),
            'category_en' => $plain($data['category_en'] ?? '', 100),
            'summary_id' => $plain($data['summary_id'] ?? '', 500),
            'summary_en' => $plain($data['summary_en'] ?? '', 500),
            'description_id' => $plain($data['description_id'] ?? '', 10000),
            'description_en' => $plain($data['description_en'] ?? '', 10000),
            'location' => $plain($data['location'] ?? '', 180),
            'completed_year' => $year,
            'cover_image' => $cover,
            'gallery_json' => json_encode($gallery, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'video_url' => $video,
            'featured' => !empty($data['featured']) ? 1 : 0,
            'active' => !empty($data['active']) ? 1 : 0,
            'sort_order' => max(0, (int) ($data['sort_order'] ?? 0)),
            'updated_at' => $now,
        ];

        try {
            if ($id > 0) {
                if (!$model->find($id)) return redirect()->to('/admin/portfolio')->with('error', 'Proyek tidak ditemukan.');
                $model->update($id, $payload);
            } else {
                $payload['created_at'] = $now;
                $model->insert($payload);
            }
        } catch (\Throwable $error) {
            log_message('error', 'Portfolio project save failed: {type}', ['type' => get_class($error)]);
            return redirect()->back()->withInput()->with('error', 'Perubahan portofolio belum tersimpan. Periksa data lalu coba lagi.');
        }

        (new \App\Services\PortfolioService())->invalidate();
        return redirect()->to('/admin/portfolio')->with('success', $id > 0 ? 'Proyek portofolio diperbarui.' : 'Proyek portofolio ditambahkan.');
    }

    public function deletePortfolioProject($id)
    {
        if (!db_connect()->tableExists('portfolio_projects')) return redirect()->to('/admin/portfolio')->with('error', 'Tabel portofolio belum tersedia.');
        $model = new \App\Models\PortfolioProjectModel();
        $project = $model->find((int) $id);
        if (!$project) return redirect()->to('/admin/portfolio')->with('error', 'Proyek tidak ditemukan.');
        $model->delete((int) $id);
        (new \App\Services\PortfolioService())->invalidate();
        return redirect()->to('/admin/portfolio')->with('success', 'Proyek portofolio dihapus.');
    }
    
    public function listProduct()
    {
        $db = db_connect();
        $collection = trim((string) $this->request->getGet('koleksi'));
        $collectionName = str_replace('-', ' ', $collection);
        $query = trim((string) $this->request->getGet('q'));
        $promoFilter = trim((string) $this->request->getGet('promo')) === 'flash-sale' ? 'flash-sale' : '';
        $jakartaNow = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        $page = max(1, (int) $this->request->getGet('pag'));
        $pageSize = 10;

        $applyFilters = static function ($builder) use ($collectionName, $query, $promoFilter, $jakartaNow): void {
            if ($collectionName !== '') {
                $builder->where('kategori', $collectionName);
            }
            if ($query !== '') {
                $builder->groupStart()
                    ->like('nama', $query)
                    ->orLike('kategori', $query)
                    ->orLike('subkategori', $query)
                    ->orLike('id', $query)
                    ->groupEnd();
            }
            if ($promoFilter === 'flash-sale') {
                $builder->where('pakai_jadwal_diskon', 1)
                    ->where('diskon >', 0)
                    ->where('diskon_mulai <=', $jakartaNow)
                    ->where('diskon_selesai >=', $jakartaNow);
            }
        };

        $filteredBuilder = $db->table('barang');
        $applyFilters($filteredBuilder);
        $filteredCount = $filteredBuilder->countAllResults();
        $pageCount = (int) ceil($filteredCount / $pageSize);
        $page = $pageCount > 0 ? min($page, $pageCount) : 1;

        $productBuilder = $db->table('barang')
            ->select('id, nama, kategori, subkategori, harga, diskon, pakai_jadwal_diskon, diskon_mulai, diskon_selesai, varian, deskripsi, active, tgl_update');
        $applyFilters($productBuilder);
        $product = $productBuilder
            ->orderBy('nama', 'ASC')
            ->orderBy('id', 'ASC')
            ->limit($pageSize, ($page - 1) * $pageSize)
            ->get()
            ->getResultArray();

        $koleksi = $this->koleksiModel->findAll();
        $activeProductCount = $this->barangModel->where('active', '1')->countAllResults();
        $totalProductCount = $this->barangModel->countAllResults();
        foreach ($product as $index_p => $p) {
            $decodedVarian = json_decode($p['varian'] ?? '[]', true);
            $product[$index_p]['varian'] = is_array($decodedVarian) ? $decodedVarian : [];
            $decodedDescription = json_decode($p['deskripsi'] ?? '{}', true);
            $product[$index_p]['deskripsi'] = is_array($decodedDescription) ? $decodedDescription : [];
            $product[$index_p]['allstok'] = '';
            $product[$index_p]['stok_total'] = 0;
            $product[$index_p]['jumlah_varian'] = count($product[$index_p]['varian']);
            $product[$index_p]['promo_status'] = \App\Services\CatalogPricing::scheduleStatus($p);
            foreach ($product[$index_p]['varian'] as $ind_v => $v) {
                if (!is_array($v)) continue;
                $namaVarian = $v['nama'] ?? 'Varian';
                $stokVarian = max(0, (int)($v['stok'] ?? 0));
                $product[$index_p]['stok_total'] += $stokVarian;
                if ($product[$index_p]['allstok'] === '') $product[$index_p]['allstok'] .= $namaVarian . ' : ' . $stokVarian;
                else $product[$index_p]['allstok'] .= "\n" . $namaVarian . ' : ' . $stokVarian;
            }
            if ($product[$index_p]['allstok'] === '') {
                $product[$index_p]['allstok'] = '-';
            }
            $product[$index_p]['status_tayang'] = (string)($p['active'] ?? '0') === '1';
        }
        $data = [
            'title' => 'Produk Kami',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'produk' => $product,
            'koleksi' => $koleksi,
            'jumlah_produk' => $totalProductCount,
            'jumlah_tayang' => $activeProductCount,
            'jumlah_draft' => $totalProductCount - $activeProductCount,
            'serverPaged' => true,
            'totalProdukFiltered' => $filteredCount,
            'currentPage' => $page,
            'totalPages' => $pageCount,
            'paginationFilters' => array_filter([
                'koleksi' => $collection,
                'q' => $query,
                'promo' => $promoFilter,
            ], static fn ($value) => $value !== ''),
        ];
        return view('admin/all', $data);
    }

    public function menuPreviews()
    {
        if (!(new \App\Services\AdminRbacService())->hasPermission(session()->get('email'), 'products')) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }
        if (!db_connect()->tableExists('menu_collection_previews')) {
            return redirect()->to('/admin/product')->with('error', 'Jalankan migration database menu preview terlebih dahulu.');
        }

        $products = $this->barangModel->where('active', '1')->orderBy('kategori')->orderBy('subkategori')->orderBy('id')->findAll();
        $grouped = [];
        foreach ($products as $product) {
            $category = trim((string) ($product['kategori'] ?? ''));
            $subcategory = trim((string) ($product['subkategori'] ?? ''));
            if ($category === '' || $subcategory === '') continue;
            $key = $category . "\0" . $subcategory;
            if (!isset($grouped[$key])) {
                $grouped[$key] = ['category' => $category, 'subcategory' => $subcategory, 'products' => []];
            }
            $grouped[$key]['products'][] = $product;
        }

        $selectedRows = db_connect()->table('menu_collection_previews')->get()->getResultArray();
        $selectedByPair = [];
        foreach ($selectedRows as $row) {
            $selectedByPair[(string) $row['category_name'] . "\0" . (string) $row['subcategory_name']] = (string) $row['product_id'];
        }
        $previews = [];
        foreach ($grouped as $key => $pair) {
            $pair['selected_product_id'] = $selectedByPair[$key] ?? '';
            $previews[] = $pair;
        }

        return view('admin/menuPreviews', [
            'title' => 'Menu Preview Koleksi',
            'previews' => $previews,
        ]);
    }

    public function saveMenuPreviews()
    {
        if (!(new \App\Services\AdminRbacService())->hasPermission(session()->get('email'), 'products')) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }
        $db = db_connect();
        if (!$db->tableExists('menu_collection_previews')) {
            return redirect()->to('/admin/product')->with('error', 'Jalankan migration database menu preview terlebih dahulu.');
        }

        $submitted = $this->request->getPost('previews');
        if (!is_array($submitted)) {
            return redirect()->back()->with('error', 'Data preview menu tidak valid.');
        }
        $activeProducts = $this->barangModel->where('active', '1')->findAll();
        $allowed = [];
        foreach ($activeProducts as $product) {
            $pairKey = trim((string) ($product['kategori'] ?? '')) . "\0" . trim((string) ($product['subkategori'] ?? ''));
            $allowed[$pairKey][(string) $product['id']] = true;
        }

        $changes = [];
        foreach ($submitted as $row) {
            if (!is_array($row)) continue;
            $category = trim((string) ($row['category'] ?? ''));
            $subcategory = trim((string) ($row['subcategory'] ?? ''));
            $productId = trim((string) ($row['product_id'] ?? ''));
            if ($category === '' || $subcategory === '') {
                return redirect()->back()->with('error', 'Nama koleksi atau jenis produk tidak valid.');
            }
            $pairKey = $category . "\0" . $subcategory;
            if (!isset($allowed[$pairKey])) {
                return redirect()->back()->with('error', 'Koleksi dan jenis produk tidak lagi tersedia. Muat ulang halaman.');
            }
            if ($productId !== '' && !isset($allowed[$pairKey][$productId])) {
                return redirect()->back()->with('error', 'Produk preview harus aktif dan berasal dari koleksi serta jenis yang sama.');
            }
            $changes[] = compact('category', 'subcategory', 'productId');
        }

        $db->transBegin();
        try {
            foreach ($changes as $change) {
                $where = ['category_name' => $change['category'], 'subcategory_name' => $change['subcategory']];
                $builder = $db->table('menu_collection_previews');
                if ($change['productId'] === '') {
                    $builder->where($where)->delete();
                    continue;
                }
                $existing = $db->table('menu_collection_previews')->where($where)->get()->getRowArray();
                $payload = $where + [
                    'pair_key' => hash('sha256', $change['category'] . "\0" . $change['subcategory']),
                    'product_id' => $change['productId'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($existing) {
                    $db->table('menu_collection_previews')->where($where)->update($payload);
                } else {
                    $db->table('menu_collection_previews')->insert($payload);
                }
            }
            if ($db->transStatus() === false) throw new \RuntimeException('Database menolak perubahan preview menu.');
            if (!$db->transCommit()) throw new \RuntimeException('Transaksi penghapusan lokal gagal dikomit.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Simpan menu preview gagal: {message}', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Perubahan preview menu gagal disimpan.');
        }

        (new \App\Services\CoordinatedPublicCache())->invalidate('ilena_public_navbar_data_v4', 'navbar');
        return redirect()->to('/admin/menu-previews')->with('success', 'Preview menu koleksi berhasil diperbarui.');
    }

    public function menuDescriptions()
    {
        if (!(new AdminRbacService())->hasPermission(session()->get('email'), 'menu_descriptions')) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }

        $rows = db_connect()->query(
            "SELECT kategori AS collection_name, subkategori AS type_name
             FROM barang WHERE active = '1'
             AND kategori IS NOT NULL AND kategori <> ''
             AND subkategori IS NOT NULL AND subkategori <> ''
             GROUP BY kategori, subkategori
             ORDER BY subkategori, kategori"
        )->getResultArray();
        $descriptions = (new \App\Services\MenuDescriptionService())->entries();
        $groups = [];
        foreach ($rows as $row) {
            $type = trim((string) $row['type_name']);
            $collection = trim((string) $row['collection_name']);
            $typeKey = \App\Services\MenuDescriptionService::key($type);
            $collectionKey = \App\Services\MenuDescriptionService::key($collection);
            if ($typeKey === '' || $collectionKey === '') continue;
            $groupKey = $typeKey . '|' . $collectionKey;
            $groups[$type][] = [
                'type' => $type,
                'collection' => $collection,
                'key' => $groupKey,
                'id' => (string) ($descriptions[$groupKey]['id'] ?? ''),
                'en' => (string) ($descriptions[$groupKey]['en'] ?? ''),
            ];
        }

        return view('admin/menuDescriptions', [
            'title' => 'Deskripsi Menu',
            'groups' => $groups,
            'descriptionCount' => count($descriptions),
        ]);
    }

    public function saveMenuDescriptions()
    {
        if (!(new AdminRbacService())->hasPermission(session()->get('email'), 'menu_descriptions')) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }

        $submitted = $this->request->getPost('descriptions');
        if (!is_array($submitted) || count($submitted) > 500) {
            return redirect()->back()->with('error', 'Daftar deskripsi menu tidak valid.');
        }

        $allowed = [];
        $pairs = db_connect()->query(
            "SELECT kategori AS collection_name, subkategori AS type_name
             FROM barang WHERE active = '1'
             AND kategori IS NOT NULL AND kategori <> ''
             AND subkategori IS NOT NULL AND subkategori <> ''
             GROUP BY kategori, subkategori"
        )->getResultArray();
        foreach ($pairs as $pair) {
            $rawPair = trim((string) $pair['type_name']) . "\0" . trim((string) $pair['collection_name']);
            $allowed[$rawPair] = true;
        }

        $service = new \App\Services\MenuDescriptionService();
        $entries = $service->entries();
        $seen = [];
        foreach ($submitted as $row) {
            if (!is_array($row) || !is_string($row['type'] ?? null) || !is_string($row['collection'] ?? null)) {
                return redirect()->back()->with('error', 'Ada baris deskripsi yang formatnya tidak valid.');
            }
            $type = trim($row['type']);
            $collection = trim($row['collection']);
            if (!isset($allowed[$type . "\0" . $collection])) {
                return redirect()->back()->with('error', 'Jenis produk atau koleksi sudah tidak aktif. Muat ulang halaman.');
            }
            $key = \App\Services\MenuDescriptionService::key($type) . '|' . \App\Services\MenuDescriptionService::key($collection);
            if (isset($seen[$key])) return redirect()->back()->with('error', 'Ada pasangan menu yang memiliki kunci sama.');
            $seen[$key] = true;

            foreach (['id', 'en'] as $locale) {
                $value = $row[$locale] ?? '';
                if (!is_string($value) || (function_exists('mb_strlen') ? mb_strlen(strip_tags($value), 'UTF-8') : strlen(strip_tags($value))) > 2000) {
                    return redirect()->back()->with('error', 'Deskripsi harus berupa teks dan maksimal 2.000 karakter sebelum dirapikan.');
                }
                $value = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                $entries[$key][$locale] = function_exists('mb_substr') ? mb_substr($value, 0, 320, 'UTF-8') : substr($value, 0, 320);
            }
            if (($entries[$key]['id'] ?? '') === '' && ($entries[$key]['en'] ?? '') === '') unset($entries[$key]);
        }

        $db = db_connect();
        $db->transBegin();
        try {
            if (!$service->save($entries) || $db->transStatus() === false) {
                throw new \RuntimeException('Penyimpanan pengaturan deskripsi menu gagal.');
            }
            if (!$db->transCommit()) throw new \RuntimeException('Perubahan tidak dapat disimpan.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Simpan deskripsi menu gagal: {type}', ['type' => get_class($e)]);
            return redirect()->back()->with('error', 'Deskripsi menu gagal disimpan. Silakan coba lagi.');
        }

        (new \App\Services\CoordinatedPublicCache())->invalidate('ilena_public_navbar_data_v4', 'navbar');
        return redirect()->to('/admin/menu-descriptions')->with('success', 'Deskripsi menu berhasil diperbarui.');
    }

    private function normalizeBulkProductIds($rawIds): array
    {
        if (is_string($rawIds)) {
            $rawIds = explode(',', $rawIds);
        }
        if (!is_array($rawIds)) {
            return [];
        }

        $ids = [];
        foreach ($rawIds as $id) {
            $id = trim((string) $id);
            if ($id !== '' && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return array_slice($ids, 0, 20);
    }

    public function bulkEditProduct()
    {
        $ids = $this->normalizeBulkProductIds($this->request->getGet('ids'));
        if (empty($ids)) {
            return redirect()->to('/admin/product')->with('error', 'Pilih produk dulu sebelum edit massal.');
        }

        $products = $this->barangModel->whereIn('id', $ids)->findAll();
        $byId = [];
        foreach ($products as $product) {
            $byId[$product['id']] = $product;
        }
        $orderedProducts = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $orderedProducts[] = $byId[$id];
            }
        }

        if (empty($orderedProducts)) {
            return redirect()->to('/admin/product')->with('error', 'Produk yang dipilih tidak ditemukan.');
        }

        return view('admin/bulkEdit', [
            'title' => 'Edit Massal Produk',
            'products' => $orderedProducts,
            'ids' => array_column($orderedProducts, 'id'),
            'koleksi' => $this->koleksiModel->getKoleksi(),
            'jenis' => $this->jenisModel->getJenis(),
        ]);
    }

    public function actionBulkEditProduct()
    {
        $ids = $this->normalizeBulkProductIds($this->request->getPost('ids'));
        if (empty($ids)) {
            return redirect()->to('/admin/product')->with('error', 'Pilih produk dulu sebelum edit massal.');
        }

        $payload = [];
        $post = $this->request->getPost();

        if (!empty($post['update_harga'])) {
            $payload['harga'] = max(0, (int) preg_replace('/\D+/', '', (string) ($post['harga'] ?? '0')));
        }
        if (!empty($post['update_diskon'])) {
            $payload['diskon'] = min(100, max(0, (int) ($post['diskon'] ?? 0)));
        }
        if (!empty($post['update_active'])) {
            $payload['active'] = ($post['active'] ?? '0') === '1' ? '1' : '0';
        }
        if (!empty($post['update_kategori'])) {
            $row = $this->koleksiModel->where('id', $post['kategori'] ?? '')->first();
            if (!$row) {
                return redirect()->back()->with('error', 'Koleksi yang dipilih tidak valid.')->withInput();
            }
            $payload['kategori'] = $row['nama'];
        }
        if (!empty($post['update_subkategori'])) {
            $row = $this->jenisModel->where('id', $post['subkategori'] ?? '')->first();
            if (!$row) {
                return redirect()->back()->with('error', 'Jenis produk yang dipilih tidak valid.')->withInput();
            }
            $payload['subkategori'] = $row['nama'];
        }
        if (!empty($post['update_ruangan'])) {
            $payload['ruang_tamu'] = !empty($post['ruang_tamu']) ? '1' : '0';
            $payload['ruang_keluarga'] = !empty($post['ruang_keluarga']) ? '1' : '0';
            $payload['ruang_tidur'] = !empty($post['ruang_tidur']) ? '1' : '0';
        }

        if (empty($payload)) {
            return redirect()->back()->with('error', 'Centang minimal satu field yang mau diubah.')->withInput();
        }

        $payload['tgl_update'] = date('Y-m-d H:i:s');
        try {
            $atomic = new \App\Services\AtomicOperation(db_connect(), 'ilena-bulk-product-edit');
            $products = $this->barangModel->whereIn('id', $ids)->findAll();
            if (count($products) !== count($ids)) {
                throw new \RuntimeException('Sebagian produk yang dipilih sudah tidak tersedia; tidak ada perubahan yang disimpan.');
            }
            foreach ($products as $product) {
                if (!$this->barangModel->update($product['id'], $payload)) {
                    throw new \RuntimeException('Pembaruan produk ' . $product['id'] . ' gagal; seluruh perubahan dibatalkan.');
                }
            }
            $atomic->commit();
        } catch (\Throwable $e) {
            log_message('error', 'Bulk product update failed: {error}', ['error' => $e->getMessage()]);
            return redirect()->to('/admin/product')->with('error', $e->getMessage());
        }

        $this->invalidatePublicCatalogCaches();
        return redirect()->to('/admin/product')->with('success', count($products) . ' produk berhasil diperbarui.');
    }
    public function listProductTable()
    {
        $product = $this->barangModel->orderBy('nama', 'asc')->findAll();
        foreach ($product as $index_p => $p) {
            $deskripsiArr = json_decode($p['deskripsi'] ?? '', true);
            $deskripsiArr = is_array($deskripsiArr) ? $deskripsiArr : [];
            $deskripsi = strip_tags((string) ($deskripsiArr['deskripsi'] ?? ''));
            $dimensiAsli = $deskripsiArr['dimensi']['asli'] ?? [];
            $dimensi = 'Dimensi : P(' . ($dimensiAsli['panjang'] ?? '-') . 'mm) x L(' . ($dimensiAsli['lebar'] ?? '-') . 'mm) x T(' . ($dimensiAsli['tinggi'] ?? '-') . 'mm) dengan berat ' . ($dimensiAsli['berat'] ?? '-') . 'kg';
            $product[$index_p]['deskripsi_nonhtml'] = $deskripsi . ' ' . $dimensi;
            $product[$index_p]['gambar'] = 'https://ilenafurniture.com/viewpichover/' . $p['id'];
            $decodedVariants = json_decode($p['varian'] ?? '[]', true);
            $product[$index_p]['varian'] = is_array($decodedVariants) ? $decodedVariants : [];
            $product[$index_p]['stok_total'] = 0;
            $product[$index_p]['warna'] = '';
            foreach ($product[$index_p]['varian'] as $ind_v => $v) {
                if (!is_array($v)) continue;
                $product[$index_p]['stok_total'] += (int) ($v['stok'] ?? 0);
                $product[$index_p]['warna'] .= ($product[$index_p]['warna'] === '' ? '' : '/') . ucwords(strtolower((string) ($v['nama'] ?? 'Varian')));
            }
        }
        $data = [
            'title' => 'Produk Kami ',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'produk' => $product,
        ];
        return view('admin/allTable', $data);
    }
    // === FORM TAMBAH PRODUK ===
    public function addProduct()
    {
        $koleksi = $this->koleksiModel->getKoleksi();
        $jenis = $this->jenisModel->getJenis();
        $data = [
            'title' => 'Tambah Produk',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'koleksi' => $koleksi,
            'koleksiJson' => json_encode($koleksi),
            'jenis' => $jenis,
            'jenisJson' => json_encode($jenis),
            'produk' => false,
            'val' => [
                'msg' => session()->getFlashdata('val-id'),
            ]
        ];
        return view('admin/add', $data);
    }

    // === ACTION TAMBAH PRODUK ===
    private function validateProductImageUploads(array $files)
    {
        $productImageCount = 0;
        $hoverImageCount = 0;
        foreach ($files as $field => $file) {
            if (!$file || !str_starts_with((string)$field, 'gambar_')) {
                continue;
            }

            if (method_exists($file, 'getError') && $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($field !== 'gambar_hover' && !preg_match('/^gambar_[0-9]{1,4}$/', (string) $field)) {
                return 'Urutan file gambar produk tidak valid.';
            }

            if ($field === 'gambar_hover') {
                $hoverImageCount++;
            } else {
                $productImageCount++;
            }

            if ($productImageCount > self::PRODUCT_IMAGE_MAX_FILES || $hoverImageCount > 1) {
                return 'Maksimal ' . self::PRODUCT_IMAGE_MAX_FILES . ' foto produk + 1 foto hover dalam sekali simpan.';
            }

            if (!$file->isValid()) {
                $error = method_exists($file, 'getErrorString') ? $file->getErrorString() : 'file tidak valid';
                return 'Upload gambar gagal pada ' . $field . ': ' . $error;
            }

            if ($file->getSize() > self::PRODUCT_IMAGE_MAX_BYTES) {
                return 'Ukuran gambar ' . $field . ' terlalu besar. Maksimal ' . self::PRODUCT_IMAGE_MAX_MB . 'MB per foto.';
            }

            $mime = $file->getMimeType();
            if (!in_array($mime, self::PRODUCT_IMAGE_ALLOWED_MIMES, true)) {
                return 'Gambar harus sudah dinormalisasi ke WebP. Pilih WebP atau gunakan browser yang mendukung konversi AVIF.';
            }

            $dimensions = @getimagesize($file->getTempName());
            if (!is_array($dimensions) || empty($dimensions[0]) || empty($dimensions[1])) {
                return 'File foto tidak dapat dibaca sebagai gambar WebP yang valid.';
            }
            $width = (int) $dimensions[0];
            $height = (int) $dimensions[1];
            if ($width > self::PRODUCT_IMAGE_MAX_DIMENSION
                || $height > self::PRODUCT_IMAGE_MAX_DIMENSION
                || ($width * $height) > self::PRODUCT_IMAGE_MAX_PIXELS
            ) {
                return 'Dimensi foto maksimal 6000 × 6000 piksel dan 25 megapiksel.';
            }
        }

        return null;
    }

    public function actionAddProduct()
    {
        if (!$this->validate([
            'id' => [
                'rules'  => 'required|is_unique[barang.id]',
                'errors' => [
                    'required'  => 'Id harus diisi',
                    'is_unique' => 'Id sudah terdaftar',
                ]
            ]
        ])) {
            $validation = \Config\Services::validation();
            session()->setFlashdata('val-id', $validation->getError('id'));
            return redirect()->to('/admin/addproduct')->withInput();
        }

        // This endpoint is POST-only; ignore query-string input for mutations.
        $data               = $this->request->getPost();
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', (string) ($data['id'] ?? ''))) {
            return $this->response->setStatusCode(422)->setJSON(['pesan' => 'ID produk hanya boleh berisi huruf, angka, garis bawah, atau tanda hubung (maksimal 64 karakter).']);
        }
        $data_gambar_mentah = $this->request->getFiles();

        if ($error = \App\Services\ProductInputPolicy::validate($data)) {
            return $this->response->setStatusCode(422)->setJSON(['pesan' => $error]);
        }

        $saleSchedule = $this->validatedSaleSchedule(
            !empty($data['pakai_jadwal_diskon']),
            (string) ($data['diskon_mulai'] ?? ''),
            (string) ($data['diskon_selesai'] ?? '')
        );
        if ($saleSchedule === null) {
            return $this->response->setStatusCode(422)->setJSON(['pesan' => 'Jadwal Flash Sale harus berisi waktu mulai dan selesai yang valid; waktu selesai harus setelah waktu mulai.']);
        }

        $koleksi = $this->koleksiModel->getKoleksi();
        $jenis   = $this->jenisModel->getJenis();
        $categoryRow = $this->koleksiModel->where('id', $data['kategori'] ?? '')->first();
        $subcategoryRow = $this->jenisModel->where('id', $data['subkategori'] ?? '')->first();
        if (!$categoryRow || !$subcategoryRow) {
            return $this->response->setStatusCode(422)->setJSON(['pesan' => 'Koleksi dan jenis produk wajib dipilih dari daftar yang tersedia.']);
        }

        if ($uploadError = $this->validateProductImageUploads($data_gambar_mentah)) {
            return $this->response->setStatusCode(413)->setJSON(['pesan' => $uploadError]);
        }

        $this->ensureProductStorageReady();
        $variants = json_decode($data['varian'] ?? '[]', true);
        if (!is_array($variants)) {
            return $this->response->setStatusCode(400)->setJSON([
                'pesan' => 'Data varian tidak valid'
            ]);
        }
        $toPublicPath = static function (string $relativePath): string {
            return rtrim(FCPATH, DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR
                . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);
        };

        if (isset($data_gambar_mentah['gambar_hover']) && $data_gambar_mentah['gambar_hover']->isValid()) {
            $fp = 'imgdum/barang/hover';
            $data_gambar_mentah['gambar_hover']->move($fp, $data['id'] . '.webp');
            $hoverDest = $toPublicPath('uploads/product-images/hover/' . $data['id'] . '.webp');
            if (file_exists($hoverDest)) {
                unlink($hoverDest);
            }
            \Config\Services::image()
                ->withFile($fp . '/' . $data['id'] . '.webp')
                ->resize(300, 300, true, 'height')
                ->save($hoverDest);
            $this->uploadProductImageToR2($hoverDest, 'uploads/product-images/hover/' . $data['id'] . '.webp');
            @unlink($fp . '/' . $data['id'] . '.webp');
        }
        unset($data_gambar_mentah['gambar_hover']);

        $koleksiSelected = $categoryRow['nama'];
        $jenisSelected = $subcategoryRow['nama'];

        foreach ($data_gambar_mentah as $ind_g => $dG) {
            if ($ind_g === 'gambar_hover') continue;
            if (!str_starts_with((string)$ind_g, 'gambar_')) continue;
            if (!$dG || !$dG->isValid()) continue;

            $parts = explode('_', (string)$ind_g);
            $urutan = (int)($parts[1] ?? 0);
            // Never use the browser-supplied filename as a filesystem path.
            // Keep the validated WebP in private staging with a server-generated name.
            $stagingDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'cache';
            if (!is_dir($stagingDir) && !@mkdir($stagingDir, 0775, true) && !is_dir($stagingDir)) {
                throw new \RuntimeException('Folder staging gambar tidak dapat dibuat.');
            }
            $stagingName = 'product-' . bin2hex(random_bytes(16)) . '.webp';
            $dG->move($stagingDir, $stagingName, true);
            $stagingFile = $stagingDir . DIRECTORY_SEPARATOR . $stagingName;

            try {
            $dest1000 = $toPublicPath('uploads/product-images/1000/' . $data['id'] . '-' . ($urutan + 1) . '.webp');
            $slot = $urutan + 1;
            $dest300 = $toPublicPath('uploads/product-images/300/' . $data['id'] . '-' . $slot . '.webp');

            if (file_exists($dest1000)) {
                unlink($dest1000);
            }
            \Config\Services::image()
                ->withFile($stagingFile)
                ->resize(1000, 1000, true, 'height')
                ->save($dest1000);
            $this->uploadProductImageToR2($dest1000, 'uploads/product-images/1000/' . $data['id'] . '-' . ($urutan + 1) . '.webp');

            if (file_exists($dest300)) {
                unlink($dest300);
            }
            \Config\Services::image()
                ->withFile($stagingFile)
                ->resize(300, 300, true, 'height')
                ->save($dest300);
            $this->uploadProductImageToR2($dest300, 'uploads/product-images/300/' . $data['id'] . '-' . $slot . '.webp');
            } finally {
                @unlink($stagingFile);
            }
        }

        // ===== Jadwal diskon (baru, minimal patch) =====
        $insertDataBarang = [
            'id'            => $data['id'],
            'nama'          => $data['nama'],
            'harga'         => $data['harga'],
            'pencarian'     => '',
            'rate'          => '0',
            'deskripsi'     => $data['deskripsi'],
            'kategori'      => $koleksiSelected,
            'subkategori'   => $jenisSelected,
            'diskon'        => $data['diskon'],
            'varian'        => $data['varian'],
            'shopee'        => $data['shopee'],
            'tokped'        => $data['tokped'],
            'tiktok'        => $data['tiktok'],
            'active'        => '1',
            'tgl_update'    => date('Y-m-d H:i:s', strtotime('+7 hours')),
            'ruang_tamu'    => $data['ruang_tamu'],
            'ruang_keluarga'=> $data['ruang_keluarga'],
            'ruang_tidur'   => $data['ruang_tidur'],

            // simpan jadwal
            'pakai_jadwal_diskon' => $saleSchedule['enabled'],
            'diskon_mulai'        => $saleSchedule['start'],
            'diskon_selesai'      => $saleSchedule['end'],
        ];

        try {
            $stockTransaction = new \App\Services\AtomicOperation(
                db_connect(),
                'ilena-product-' . sha1((string) $data['id'])
            );
            if (!$this->barangModel->insert($insertDataBarang)) {
                throw new \RuntimeException('Data produk gagal disimpan.');
            }
            foreach ($variants as $variant) {
                $timestamp = date('Y-m-d H:i:s', strtotime('+7 hours'));
                $ledger = [
                    'id_barang' => $data['id'],
                    'tanggal' => $timestamp,
                    'keterangan' => date('YmdHis', strtotime($timestamp)) . '-' . $data['id'] . '-' . strtoupper($variant['nama']) . '-ADDPRODUCT',
                    'debit' => (int) $variant['stok'],
                    'kredit' => 0,
                    'saldo' => (int) $variant['stok'],
                    'pending' => false,
                    'id_pesanan' => 'ADDPRODUCT',
                    'varian' => strtoupper($variant['nama']),
                ];
                if (!$this->kartuStokModel->insert($ledger)) {
                    throw new \RuntimeException('Saldo awal varian gagal dicatat.');
                }
            }
            $stockTransaction->commit();
        } catch (\Throwable $e) {
            log_message('error', 'ADD PRODUCT TRANSACTION ERROR: {msg}', ['msg' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['pesan' => 'Produk dan saldo awal gagal disimpan; perubahan data dibatalkan.']);
        }

        $this->invalidatePublicCatalogCaches();
        session()->setFlashdata('success', 'Berhasil menambahkan produk ' . $data['nama']);
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'dataYgDiInsertKeBarang' => $insertDataBarang,
                'pesan' => 'Berhasil menambahkan produk ' . $data['nama']
            ]);
    }


    private function ensureProductStorageReady(): void
    {
        foreach ([
            'imgdum',
            'imgdum/barang',
            'imgdum/barang/hover',
            'uploads/product-images',
            'uploads/product-images/300',
            'uploads/product-images/1000',
            'uploads/product-images/3000',
            'uploads/product-images/hover',
            'img/barang',
            'img/barang/300',
            'img/barang/1000',
            'img/barang/3000',
            'img/barang/hover',
        ] as $dir) {
            $paths = [$dir];
            if (str_starts_with($dir, 'uploads/') || str_starts_with($dir, 'img/')) {
                $paths[] = rtrim(FCPATH, DIRECTORY_SEPARATOR)
                    . DIRECTORY_SEPARATOR
                    . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dir), DIRECTORY_SEPARATOR);
            }
            foreach (array_unique($paths) as $path) {
                if (!is_dir($path)) {
                    @mkdir($path, 0775, true);
                }
                if (is_dir($path) && !is_writable($path)) {
                    @chmod($path, 0775);
                }
            }
        }
    }

    private function uploadProductImageToR2(string $localPath, string $relativePath): void
    {
        if (!$this->r2ProductImages->productWritesEnabled() || !is_file($localPath)) {
            return;
        }

        $key = preg_replace('#^uploads/product-images/#', 'products/', ltrim(str_replace('\\', '/', $relativePath), '/'));
        $ok = $this->r2ProductImages->uploadFile($localPath, $key, 'image/webp');
        if (!$ok) {
            log_message('error', 'Upload gambar produk ke R2 gagal: {key}', ['key' => $key]);
        }
    }

    private function deleteLocalProductImages(string $productId): void
    {
        $safeId = preg_replace('/[^A-Za-z0-9_-]/', '', $productId);
        if ($safeId === '') {
            return;
        }

        $paths = [
            "uploads/product-images/300/{$safeId}.webp",
            "uploads/product-images/hover/{$safeId}.webp",
            "img/barang/300/{$safeId}.webp",
            "img/barang/hover/{$safeId}.webp",
        ];

        foreach ([
            'uploads/product-images/300', 'uploads/product-images/1000', 'uploads/product-images/3000',
            'img/barang/300', 'img/barang/1000', 'img/barang/3000',
        ] as $imageDir) {
            $absoluteDir = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imageDir);
            foreach (glob($absoluteDir . DIRECTORY_SEPARATOR . $safeId . '-*.webp') ?: [] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }

        foreach ($paths as $relativePath) {
            $fullPath = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    /** Validate admin datetime-local values as Jakarta wall-clock timestamps. */
    private function validatedSaleSchedule(bool $enabled, string $startRaw, string $endRaw): ?array
    {
        if (!$enabled) return ['enabled' => 0, 'start' => null, 'end' => null];
        $timezone = new \DateTimeZone('Asia/Jakarta');
        $parse = static function (string $value) use ($timezone): ?\DateTimeImmutable {
            if (!preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/', $value)) return null;
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $timezone);
            $errors = \DateTimeImmutable::getLastErrors();
            if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) return null;
            return $date->format('Y-m-d\TH:i') === $value ? $date : null;
        };

        $start = $parse(trim($startRaw));
        $end = $parse(trim($endRaw));
        if (!$start || !$end || $end <= $start) return null;

        return [
            'enabled' => 1,
            'start' => $start->format('Y-m-d H:i:s'),
            'end' => $end->format('Y-m-d H:i:s'),
        ];
    }


    // === FORM EDIT PRODUK ===
    public function editProduct($id_product)
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', (string) $id_product)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Produk tidak ditemukan');
        }
        $product = $this->barangModel->getBarangAdmin($id_product);
        if (!$product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Produk tidak ditemukan');
        }

        $product['deskripsi'] = json_decode($product['deskripsi'] ?? '[]', true);
        $product['varian']    = json_decode($product['varian'] ?? '[]', true);

        // Give each admin preview a slot-specific cache key. Updating one photo
        // must not invalidate the browser cache for every other product photo.
        $productImageVersions = [];
        $productImagePreviewUrls = [];
        $fallbackImageVersion = (string) (!empty($product['tgl_update']) ? strtotime((string) $product['tgl_update']) : time());
        foreach (is_array($product['varian']) ? $product['varian'] : [] as $variant) {
            foreach (explode(',', (string) ($variant['urutan_gambar'] ?? '')) as $slot) {
                $slot = trim($slot);
                if ($slot === '' || !ctype_digit($slot)) {
                    continue;
                }

                $safeSlot = (string) ((int) $slot);
                if (isset($productImageVersions[$safeSlot])) {
                    continue;
                }

                $mtimes = [];
                foreach ([
                    "uploads/product-images/300/{$id_product}-{$safeSlot}.webp",
                    "img/barang/300/{$id_product}-{$safeSlot}.webp",
                    "uploads/product-images/1000/{$id_product}-{$safeSlot}.webp",
                    "uploads/product-images/3000/{$id_product}-{$safeSlot}.webp",
                    "img/barang/1000/{$id_product}-{$safeSlot}.webp",
                    "img/barang/3000/{$id_product}-{$safeSlot}.webp",
                ] as $relativePath) {
                    $absolutePath = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
                        . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
                    if (is_file($absolutePath)) {
                        $mtimes[] = (int) filemtime($absolutePath);
                    }
                }

                $productImageVersions[$safeSlot] = $mtimes === []
                    ? $fallbackImageVersion
                    : (string) max($mtimes);

                foreach ([
                    "uploads/product-images/300/{$id_product}-{$safeSlot}.webp",
                    "img/barang/300/{$id_product}-{$safeSlot}.webp",
                    "uploads/product-images/1000/{$id_product}-{$safeSlot}.webp",
                    "img/barang/1000/{$id_product}-{$safeSlot}.webp",
                ] as $relativePath) {
                    $absolutePath = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
                        . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
                    if (is_file($absolutePath)) {
                        $productImagePreviewUrls[$safeSlot] = base_url($relativePath) . '?v=' . rawurlencode($productImageVersions[$safeSlot]);
                        break;
                    }
                }
                if (!isset($productImagePreviewUrls[$safeSlot])) {
                    $publicUrl = $this->r2ProductImages->publicUrl("products/300/{$id_product}-{$safeSlot}.webp");
                    if ($publicUrl !== null) {
                        $productImagePreviewUrls[$safeSlot] = $publicUrl . '?v=' . rawurlencode($productImageVersions[$safeSlot]);
                    }
                }
            }
        }

        $koleksi = $this->koleksiModel->getKoleksi();
        $jenis   = $this->jenisModel->getJenis();

        // Keep tgl_update in the form payload: the editor uses it as a stable cache key for previews.
        unset($product['gambar'], $product['active']);

        $product['ruang_tamu']     = ($product['ruang_tamu'] ?? '0') == '1';
        $product['ruang_keluarga'] = ($product['ruang_keluarga'] ?? '0') == '1';
        $product['ruang_tidur']    = ($product['ruang_tidur'] ?? '0') == '1';

        $katRow = $this->koleksiModel->where('nama', $product['kategori'] ?? '')->first();
        $jenRow = $this->jenisModel->where('nama', $product['subkategori'] ?? '')->first();
        $product['kategori']    = $katRow['id'] ?? '';
        $product['subkategori'] = $jenRow['id'] ?? '';

        // field jadwal (pastikan ada kolomnya di DB)
        $product['pakai_jadwal_diskon'] = (int)($product['pakai_jadwal_diskon'] ?? 0);
        $product['diskon_mulai']        = $product['diskon_mulai']   ?? null; // 'YYYY-MM-DD HH:MM:SS'
        $product['diskon_selesai']      = $product['diskon_selesai'] ?? null;

        $data = [
            'title'            => 'Edit Produk',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'jenisJson'        => \App\Services\ScriptJson::encode($jenis),
            'koleksiJson'      => \App\Services\ScriptJson::encode($koleksi),
            'koleksi'          => $koleksi,
            'jenis'            => $jenis,
            'produk'           => $product,
            'produkJson'       => \App\Services\ScriptJson::encode($product),
            'productImageVersionsJson' => \App\Services\ScriptJson::encode($productImageVersions),
            'productImagePreviewUrlsJson' => \App\Services\ScriptJson::encode($productImagePreviewUrls),
            'idProduct'        => $id_product,
            'val'              => ['msg' => session()->getFlashdata('val-id')],
        ];

        return view('admin/add', $data);
    }


    // === ACTION EDIT PRODUK ===
    public function actionEditProduct($id_product)
    {
        $editImageBackups = [];
        $stockTransaction = null;
        try {
            if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', (string) $id_product)) {
                return $this->response->setStatusCode(422)->setJSON(['pesan' => 'ID produk tidak valid.']);
            }
            $barang = $this->barangModel->getBarangAdmin($id_product);
            if (!$barang) {
                return $this->response->setStatusCode(404)->setJSON(['pesan' => 'Produk tidak ditemukan']);
            }

            // Only accept product edits from the POST body, never query parameters.
            $data  = $this->request->getPost();
            $files = $this->request->getFiles();

            if ($error = \App\Services\ProductInputPolicy::validate($data)) {
                return $this->response->setStatusCode(422)->setJSON(['pesan' => $error]);
            }
            $saleSchedule = null;
            if (array_key_exists('pakai_jadwal_diskon', $data)) {
                $saleSchedule = $this->validatedSaleSchedule(
                    !empty($data['pakai_jadwal_diskon']),
                    (string) ($data['diskon_mulai'] ?? ''),
                    (string) ($data['diskon_selesai'] ?? '')
                );
                if ($saleSchedule === null) {
                    return $this->response->setStatusCode(422)->setJSON(['pesan' => 'Jadwal Flash Sale harus berisi waktu mulai dan selesai yang valid; waktu selesai harus setelah waktu mulai.']);
                }
            }
            if (isset($data['id']) && (string) $data['id'] !== (string) $id_product) {
                return $this->response->setStatusCode(422)->setJSON(['pesan' => 'ID produk tidak boleh diubah dari formulir edit.']);
            }
            $koleksiRow = $this->koleksiModel->where('id', $data['kategori'] ?? '')->first();
            $jenisRow = $this->jenisModel->where('id', $data['subkategori'] ?? '')->first();
            if (!$koleksiRow || !$jenisRow) {
                return $this->response->setStatusCode(422)->setJSON(['pesan' => 'Koleksi dan jenis produk wajib dipilih dari daftar yang tersedia.']);
            }

            if ($uploadError = $this->validateProductImageUploads($files)) {
                return $this->response->setStatusCode(413)->setJSON(['pesan' => $uploadError]);
            }
            $replacedImageSlots = [];

            // Serialize edits for this product, but keep image decoding/resizing
            // outside the database transaction so stock and checkout rows stay unlocked.
            $db = db_connect();
            $stockTransaction = new \App\Services\AtomicOperation(
                $db,
                'ilena-product-' . sha1((string) $id_product),
                false
            );
            $barang = $this->barangModel->getBarangAdmin($id_product);
            if (!$barang) {
                return $this->response->setStatusCode(404)->setJSON(['pesan' => 'Produk sudah tidak tersedia.']);
            }

            $publicPath = function (string $path): string {
                return rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
            };
            $ensureDir = function (string $dir) use ($publicPath) {
                $path = $publicPath($dir);
                if (!is_dir($path)) { @mkdir($path, 0775, true); }
                if (!is_writable($path)) { @chmod($path, 0775); }
                if ((!is_dir($path) || !is_writable($path)) && !$this->r2ProductImages->productWritesEnabled()) {
                    throw new \RuntimeException('Folder gambar belum writable: ' . $dir);
                }
            };
            $processUploadedImage = function ($file, array $outputs) use ($publicPath): void {
                $tmpDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'cache';
                if (!is_dir($tmpDir)) { @mkdir($tmpDir, 0775, true); }
                $tmpName = uniqid('product-upload-', true) . '.' . ($file->guessExtension() ?: $file->getExtension() ?: 'img');
                $file->move($tmpDir, $tmpName, true);
                $tmpFile = $tmpDir . DIRECTORY_SEPARATOR . $tmpName;
                $resizeSource = $tmpFile;

                try {
                foreach ($outputs as $output) {
                    [$destination, $width, $height] = $output;
                    $destFile = $publicPath($destination);
                    $destDir = dirname($destFile);
                    if (!is_dir($destDir)) { @mkdir($destDir, 0775, true); }
                    if (!is_writable($destDir)) { @chmod($destDir, 0775); }
                    if (!is_writable($destDir) && !$this->r2ProductImages->productWritesEnabled()) {
                        throw new \RuntimeException('Folder tujuan gambar belum writable: ' . $destination);
                    }

                    $backup = [
                        'destination' => $destination,
                        'localPath' => $destFile,
                        'localExisted' => is_file($destFile),
                        'localBackup' => null,
                        'r2Key' => preg_replace('#^uploads/product-images/#', 'products/', ltrim(str_replace('\\', '/', $destination), '/')),
                        'r2Existed' => false,
                        'r2Backup' => null,
                    ];
                    if ($backup['localExisted']) {
                        $backup['localBackup'] = $tmpDir . DIRECTORY_SEPARATOR . 'backup-' . uniqid('', true) . '.webp';
                        if (!@copy($destFile, $backup['localBackup'])) {
                            throw new \RuntimeException('Backup gambar lama gagal dibuat: ' . $destination);
                        }
                    }
                    if ($this->r2ProductImages->productWritesEnabled()) {
                        if ($backup['localExisted'] && !empty($backup['localBackup'])) {
                            // Admin uploads keep a local mirror. Reuse its exact
                            // rollback copy instead of making a remote HEAD+GET
                            // pair for every derivative during a normal edit.
                            $backup['r2Existed'] = true;
                            $backup['r2Backup'] = $backup['localBackup'];
                        } else {
                            $r2Snapshot = $this->r2ProductImages->snapshotObject($backup['r2Key']);
                            $backup['r2Existed'] = $r2Snapshot['exists'];
                            if ($backup['r2Existed']) {
                                $backup['r2Backup'] = $tmpDir . DIRECTORY_SEPARATOR . 'backup-r2-' . uniqid('', true) . '.webp';
                                if (file_put_contents($backup['r2Backup'], $r2Snapshot['body']) === false) {
                                    throw new \RuntimeException('Backup gambar R2 lama gagal disimpan: ' . $destination);
                                }
                            }
                        }
                    }
                    $editImageBackups[] = $backup;

                    $stagingFile = $tmpDir . DIRECTORY_SEPARATOR . 'resize-' . uniqid('', true) . '.webp';
                    \Config\Services::image()
                        ->withFile($resizeSource)
                        ->resize($width, $height, true, 'height')
                        ->save($stagingFile);

                    if (!is_file($stagingFile) || filesize($stagingFile) <= 0) {
                        @unlink($stagingFile);
                        throw new \RuntimeException('File hasil resize kosong: ' . $destination);
                    }

                    if (is_writable($destDir)) {
                        @unlink($destFile);
                        if (!@copy($stagingFile, $destFile)) {
                            if (!$this->r2ProductImages->productWritesEnabled()) {
                                @unlink($stagingFile);
                                throw new \RuntimeException('File hasil resize tidak tersimpan: ' . $destination);
                            }
                        } else {
                            @touch($destFile);
                        }
                    }
                    if ($this->r2ProductImages->productWritesEnabled()) {
                        $r2Key = $backup['r2Key'];
                        if (!$this->r2ProductImages->uploadFile(is_file($destFile) ? $destFile : $stagingFile, $r2Key, 'image/webp')) {
                            throw new \RuntimeException('Upload gambar ke storage gagal: ' . $destination);
                        }
                    }
                    // Smaller renditions (for example 300px) are derived from
                    // the already bounded 1000px output, not decoded again from
                    // the potentially large original upload.
                    $resizeSource = is_file($destFile) ? $destFile : $tmpFile;
                    @unlink($stagingFile);
                }
                } finally {
                    @unlink($tmpFile);
                    if (isset($stagingFile)) @unlink($stagingFile);
                }
            };
            // Upload admin disimpan di uploads/product-images supaya tidak ketimpa Git/deploy.
            $ensureDir('uploads/product-images/1000');
            $ensureDir('uploads/product-images/300');
            $ensureDir('uploads/product-images/hover');

            if (isset($files['gambar_hover']) && $files['gambar_hover'] && $files['gambar_hover']->isValid()) {
                $processUploadedImage($files['gambar_hover'], [
                    ["uploads/product-images/hover/{$id_product}.webp", 300, 300],
                ]);
            }

            if (!empty($files)) {
                foreach ($files as $field => $file) {
                    if ($field === 'gambar_hover') continue;
                    if (strpos($field, 'gambar_') !== 0) continue;
                    if (!$file || !$file->isValid()) continue;

                    $parts  = explode('_', $field);
                    $urutan = isset($parts[1]) ? (int)$parts[1] : 0;
                    $slot = $urutan + 1;
                    $processUploadedImage($file, [
                        ["uploads/product-images/1000/{$id_product}-{$slot}.webp", 1000, 1000],
                        ["uploads/product-images/300/{$id_product}-{$slot}.webp", 300, 300],
                    ]);
                    $replacedImageSlots[$slot] = $slot;
                }
            }

            $kategoriNama = $koleksiRow['nama'];
            $subkategoriNama = $jenisRow['nama'];

            $deskripsi = $data['deskripsi'] ?? $barang['deskripsi'];
            if (is_array($deskripsi)) $deskripsi = json_encode($deskripsi);
            $varian = $data['varian'] ?? $barang['varian'];
            if (is_array($varian)) $varian = json_encode($varian);

            // Cover/thumbnail katalog mengikuti foto pertama varian pertama. Lewati
            // resize saat edit teks saja dan gunakan turunan 300px yang sudah tersedia.
            try {
                $varianArrForThumb = json_decode((string)$varian, true) ?: [];
                $firstImageSlot = null;
                if (!empty($varianArrForThumb[0]['urutan_gambar'])) {
                    $slots = array_values(array_filter(array_map('trim', explode(',', (string)$varianArrForThumb[0]['urutan_gambar']))));
                    $firstImageSlot = isset($slots[0]) ? (int)$slots[0] : null;
                }
                if ($firstImageSlot) {
                    $oldVariantsForThumb = json_decode((string)($barang['varian'] ?? '[]'), true) ?: [];
                    $oldFirstSlot = null;
                    if (!empty($oldVariantsForThumb[0]['urutan_gambar'])) {
                        $oldSlots = array_values(array_filter(array_map('trim', explode(',', (string)$oldVariantsForThumb[0]['urutan_gambar']))));
                        $oldFirstSlot = isset($oldSlots[0]) ? (int)$oldSlots[0] : null;
                    }
                    $toPublicPath = function (string $relativePath): string {
                        return rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);
                    };
                    $thumbSource1000 = $toPublicPath("uploads/product-images/1000/{$id_product}-{$firstImageSlot}.webp");
                    $thumbSource3000 = $toPublicPath("uploads/product-images/3000/{$id_product}-{$firstImageSlot}.webp");
                    $thumbSource300 = $toPublicPath("uploads/product-images/300/{$id_product}-{$firstImageSlot}.webp");
                    $legacyThumbSource1000 = $toPublicPath("img/barang/1000/{$id_product}-{$firstImageSlot}.webp");
                    $legacyThumbSource3000 = $toPublicPath("img/barang/3000/{$id_product}-{$firstImageSlot}.webp");
                    $legacyThumbSource300 = $toPublicPath("img/barang/300/{$id_product}-{$firstImageSlot}.webp");
                    $thumbDest = $toPublicPath("uploads/product-images/300/{$id_product}.webp");
                    $thumbDir = dirname($thumbDest);
                    if (!is_dir($thumbDir)) { @mkdir($thumbDir, 0775, true); }
                    if (!is_writable($thumbDir)) { @chmod($thumbDir, 0775); }
                    $thumbSource300File = is_file($thumbSource300) ? $thumbSource300 : (is_file($legacyThumbSource300) ? $legacyThumbSource300 : null);
                    $thumbSource = is_file($thumbSource1000) ? $thumbSource1000 : (is_file($thumbSource3000) ? $thumbSource3000 : (is_file($legacyThumbSource1000) ? $legacyThumbSource1000 : (is_file($legacyThumbSource3000) ? $legacyThumbSource3000 : null)));
                    $coverNeedsRefresh = $oldFirstSlot !== $firstImageSlot
                        || isset($replacedImageSlots[$firstImageSlot])
                        || !is_file($thumbDest);
                    if ($coverNeedsRefresh && ($thumbSource300File || $thumbSource) && (is_writable($thumbDir) || $this->r2ProductImages->productWritesEnabled())) {
                        $tmpDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'cache';
                        if (!is_dir($tmpDir)) { @mkdir($tmpDir, 0775, true); }
                        $thumbRelative = "uploads/product-images/300/{$id_product}.webp";
                        $thumbKey = "products/300/{$id_product}.webp";
                        $thumbBackup = [
                            'destination' => $thumbRelative,
                            'localPath' => $thumbDest,
                            'localExisted' => is_file($thumbDest),
                            'localBackup' => null,
                            'r2Key' => $thumbKey,
                            'r2Existed' => false,
                            'r2Backup' => null,
                        ];
                        if ($thumbBackup['localExisted']) {
                            $thumbBackup['localBackup'] = $tmpDir . DIRECTORY_SEPARATOR . 'backup-thumb-' . uniqid('', true) . '.webp';
                            if (!@copy($thumbDest, $thumbBackup['localBackup'])) {
                                throw new \RuntimeException('Backup thumbnail lama gagal dibuat.');
                            }
                        }
                        if ($this->r2ProductImages->productWritesEnabled()) {
                            if ($thumbBackup['localExisted'] && !empty($thumbBackup['localBackup'])) {
                                $thumbBackup['r2Existed'] = true;
                                $thumbBackup['r2Backup'] = $thumbBackup['localBackup'];
                            } else {
                                $r2ThumbSnapshot = $this->r2ProductImages->snapshotObject($thumbKey);
                                $thumbBackup['r2Existed'] = $r2ThumbSnapshot['exists'];
                                if ($thumbBackup['r2Existed']) {
                                    $thumbBackup['r2Backup'] = $tmpDir . DIRECTORY_SEPARATOR . 'backup-r2-thumb-' . uniqid('', true) . '.webp';
                                    if (file_put_contents($thumbBackup['r2Backup'], $r2ThumbSnapshot['body']) === false) {
                                        throw new \RuntimeException('Backup thumbnail R2 lama gagal disimpan.');
                                    }
                                }
                            }
                        }
                        $editImageBackups[] = $thumbBackup;
                        $thumbTmp = $tmpDir . DIRECTORY_SEPARATOR . 'thumb-' . $id_product . '-' . uniqid('', true) . '.webp';
                        if ($thumbSource300File) {
                            if (!@copy($thumbSource300File, $thumbTmp)) {
                                throw new \RuntimeException('Thumbnail cover gagal disalin dari foto 300px.');
                            }
                        } else {
                            \Config\Services::image()
                                ->withFile($thumbSource)
                                ->resize(300, 300, true, 'height')
                                ->save($thumbTmp);
                        }
                        if (is_file($thumbTmp) && filesize($thumbTmp) > 0) {
                            if (is_writable($thumbDir)) {
                                @unlink($thumbDest);
                                if (!@copy($thumbTmp, $thumbDest) && !$this->r2ProductImages->productWritesEnabled()) {
                                    throw new \RuntimeException('Thumbnail cover tidak tersalin ke ' . $thumbDest);
                                }
                                if (is_file($thumbDest)) {
                                    @touch($thumbDest);
                                }
                            }
                            if ($this->r2ProductImages->productWritesEnabled() && !$this->r2ProductImages->uploadFile(is_file($thumbDest) ? $thumbDest : $thumbTmp, $thumbKey, 'image/webp')) {
                                throw new \RuntimeException('Upload thumbnail ke storage gagal.');
                            }
                            @unlink($thumbTmp);
                        } else {
                            @unlink($thumbTmp);
                        }
                    }
                }
            } catch (\Throwable $e) {
                if (!empty($thumbBackup['localExisted']) && !empty($thumbBackup['localBackup']) && is_file($thumbBackup['localBackup'])) {
                    @copy($thumbBackup['localBackup'], $thumbBackup['localPath']);
                } elseif (isset($thumbBackup) && empty($thumbBackup['localExisted']) && is_file($thumbBackup['localPath'] ?? '')) {
                    @unlink($thumbBackup['localPath']);
                }
                if (isset($thumbBackup) && $this->r2ProductImages->productWritesEnabled()) {
                    if (!empty($thumbBackup['r2Existed']) && !empty($thumbBackup['r2Backup']) && is_file($thumbBackup['r2Backup'])) {
                        $this->r2ProductImages->uploadFile($thumbBackup['r2Backup'], $thumbBackup['r2Key'], 'image/webp');
                    } elseif (empty($thumbBackup['r2Existed'])) {
                        $this->r2ProductImages->deleteObject($thumbBackup['r2Key']);
                    }
                }
                log_message('error', 'EDIT thumbnail cover gagal: {msg}', ['msg' => $e->getMessage()]);
            }

            // Acquire row locks only after synchronous image processing is done.
            // The named lock above still serializes concurrent edits to this item.
            $stockTransaction->beginTransaction();
            $current = $db->query('SELECT varian FROM barang WHERE id = ? FOR UPDATE', [$id_product])->getRowArray();
            if (!$current) {
                throw new \RuntimeException('Produk sudah tidak tersedia.');
            }
            $submittedVariants = $data['varian'] ?? $barang['varian'];
            if (is_string($submittedVariants)) {
                $submittedVariants = json_decode($submittedVariants, true);
            }
            $currentVariants = json_decode((string)($current['varian'] ?? '[]'), true);
            if (!is_array($currentVariants) || json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException('Data varian tersimpan tidak valid. Perbaiki data produk sebelum menyimpan perubahan.');
            }
            try {
                $rebasedVariants = \App\Services\ProductStockPolicy::rebase(
                    $currentVariants,
                    is_array($submittedVariants) ? $submittedVariants : []
                );
            } catch (\RuntimeException $e) {
                throw $e;
            }
            $submittedVariantKeys = array_fill_keys(array_map(
                static fn(array $variant): string => mb_strtolower(trim((string)($variant['nama'] ?? '')), 'UTF-8'),
                $rebasedVariants
            ), true);
            foreach ($currentVariants as $oldVariant) {
                $oldName = trim((string)($oldVariant['nama'] ?? ''));
                $oldKey = mb_strtolower($oldName, 'UTF-8');
                if ($oldKey !== '' && !isset($submittedVariantKeys[$oldKey]) && $db->tableExists('checkout_stock_reservations')) {
                    $reservation = $db->query(
                        "SELECT 1 FROM checkout_stock_reservations WHERE product_id = ? AND LOWER(variant_name) = LOWER(?) AND status = 'reserved' AND expires_at > UTC_TIMESTAMP() LIMIT 1",
                        [$id_product, $oldName]
                    )->getRowArray();
                    if ($reservation) {
                        throw new \RuntimeException('Varian sedang digunakan checkout berjalan dan belum dapat dihapus. Tunggu checkout selesai atau kedaluwarsa, lalu simpan perubahan kembali.');
                    }
                }
            }

            $boolTo01 = fn($v) => (is_bool($v) ? ($v ? '1' : '0') : (string)$v);

            $payload = [
                'nama'           => $data['nama']        ?? $barang['nama'],
                'harga'          => $data['harga']       ?? $barang['harga'],
                'pencarian'      => $barang['pencarian'] ?? '',
                'deskripsi'      => $deskripsi,
                'kategori'       => $kategoriNama,
                'subkategori'    => $subkategoriNama,
                'diskon'         => $data['diskon']      ?? $barang['diskon'],
                'varian'         => json_encode($rebasedVariants),
                'shopee'         => $data['shopee']      ?? ($barang['shopee'] ?? ''),
                'tokped'         => $data['tokped']      ?? ($barang['tokped'] ?? ''),
                'tiktok'         => $data['tiktok']      ?? ($barang['tiktok'] ?? ''),
                'ruang_tamu'     => $boolTo01($data['ruang_tamu']     ?? ($barang['ruang_tamu'] ?? '0')),
                'ruang_keluarga' => $boolTo01($data['ruang_keluarga'] ?? ($barang['ruang_keluarga'] ?? '0')),
                'ruang_tidur'    => $boolTo01($data['ruang_tidur']    ?? ($barang['ruang_tidur'] ?? '0')),
                'tgl_update'     => date('Y-m-d H:i:s', strtotime('+7 hours')),
            ];

            // ===== PATCH PENTING: simpan jadwal diskon =====
            if ($saleSchedule !== null) {
                $payload['pakai_jadwal_diskon'] = $saleSchedule['enabled'];
                $payload['diskon_mulai'] = $saleSchedule['start'];
                $payload['diskon_selesai'] = $saleSchedule['end'];
            }
            // ===== END PATCH =====

            if (!$this->barangModel->update($id_product, $payload)) throw new \RuntimeException('Data produk gagal disimpan.');
            $stockTransaction->commit();

            $collectSlots = static function (array $variants): array {
                $slots = [];
                foreach ($variants as $variant) {
                    foreach (explode(',', (string)($variant['urutan_gambar'] ?? '')) as $slot) {
                        $slot = (int)trim($slot);
                        if ($slot >= 1 && $slot <= 9999) $slots[$slot] = $slot;
                    }
                }
                return $slots;
            };
            $removedSlots = array_values(array_diff(
                $collectSlots($currentVariants),
                $collectSlots($rebasedVariants)
            ));
            if ($removedSlots !== []) {
                try {
                    foreach (['uploads/product-images/1000', 'uploads/product-images/300', 'uploads/product-images/3000', 'img/barang/1000', 'img/barang/300', 'img/barang/3000'] as $imageDir) {
                        foreach ($removedSlots as $slot) {
                            $oldImage = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
                                . str_replace('/', DIRECTORY_SEPARATOR, "{$imageDir}/{$id_product}-{$slot}.webp");
                            if (is_file($oldImage)) @unlink($oldImage);
                        }
                    }
                    $this->r2ProductImages->deleteProductImageSlots((string)$id_product, $removedSlots);
                } catch (\Throwable $cleanupError) {
                    log_message('error', 'Product image cleanup deferred for {id}: {error}', [
                        'id' => $id_product,
                        'error' => $cleanupError->getMessage(),
                    ]);
                }
            }

            // A replaced image has a new 1000px delivery file; discard its old
            // 3000px zoom derivative only after the product transaction commits.
            if ($replacedImageSlots !== []) {
                foreach (['uploads/product-images/3000', 'img/barang/3000'] as $zoomDir) {
                    foreach ($replacedImageSlots as $slot) {
                        $oldZoom = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
                            . str_replace('/', DIRECTORY_SEPARATOR, "{$zoomDir}/{$id_product}-{$slot}.webp");
                        if (is_file($oldZoom)) @unlink($oldZoom);
                    }
                }
                try {
                    $this->r2ProductImages->deleteProductZoomVariants((string) $id_product, array_values($replacedImageSlots));
                } catch (\Throwable $cleanupError) {
                    log_message('error', 'Product zoom cleanup deferred for {id}: {error}', [
                        'id' => $id_product,
                        'error' => $cleanupError->getMessage(),
                    ]);
                }
            }

            foreach ($editImageBackups as $backup) {
                if (!empty($backup['localBackup'])) @unlink($backup['localBackup']);
                if (!empty($backup['r2Backup'])) @unlink($backup['r2Backup']);
            }

            $this->invalidatePublicCatalogCaches();
            session()->setFlashdata('success', 'Produk berhasil diperbarui.');
            return $this->response->setStatusCode(200)->setJSON([
                'pesan'   => 'Berhasil mengubah produk. Saldo stok mengikuti transaksi terbaru; perubahan stok melalui Mutasi.',
                'payload' => $payload,
            ]);
        } catch (\Throwable $e) {
            if ($stockTransaction instanceof \App\Services\AtomicOperation) {
                try {
                    // Keep the product lock until file compensation is complete.
                    $stockTransaction->rollback(false);
                } catch (\Throwable $rollbackError) {
                    log_message('error', 'Product edit DB rollback failed: {error}', ['error' => $rollbackError->getMessage()]);
                }
            }
            // Compensate image writes if any later image/database operation fails.
            foreach (array_reverse($editImageBackups) as $backup) {
                if (!empty($backup['localExisted']) && !empty($backup['localBackup']) && is_file($backup['localBackup'])) {
                    @copy($backup['localBackup'], $backup['localPath']);
                } elseif (empty($backup['localExisted']) && is_file($backup['localPath'])) {
                    @unlink($backup['localPath']);
                }
                if ($this->r2ProductImages->productWritesEnabled()) {
                    if (!empty($backup['r2Existed']) && !empty($backup['r2Backup']) && is_file($backup['r2Backup'])) {
                        $this->r2ProductImages->uploadFile($backup['r2Backup'], $backup['r2Key'], 'image/webp');
                    } elseif (empty($backup['r2Existed'])) {
                        $this->r2ProductImages->deleteObject($backup['r2Key']);
                    }
                }
                if (!empty($backup['localBackup'])) @unlink($backup['localBackup']);
                if (!empty($backup['r2Backup'])) @unlink($backup['r2Backup']);
            }
            if ($stockTransaction instanceof \App\Services\AtomicOperation) {
                $stockTransaction->releaseLock();
            }
            log_message('error', 'EDIT PRODUCT ERROR: {msg} at {file}:{line}', [
                'msg'  => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $clientMessage = 'Gagal mengubah produk. Coba lagi; jika berulang, kirim waktu kejadian ke tim teknis.';
            $errorStatus = 500;
            $errorMessage = $e->getMessage();
            if (str_contains($errorMessage, 'Produk sudah tidak tersedia')) {
                $clientMessage = 'Produk sudah tidak tersedia.';
                $errorStatus = 404;
            } elseif (str_contains($errorMessage, 'Data varian tersimpan')
                || str_contains($errorMessage, 'Saldo varian tersimpan')
                || str_contains($errorMessage, 'Varian tidak valid')
                || str_contains($errorMessage, 'Nama varian harus unik')
                || str_contains($errorMessage, 'Varian dengan saldo stok')
                || str_contains($errorMessage, 'Varian sedang digunakan checkout berjalan')
                || str_contains($errorMessage, 'Perubahan stok')
            ) {
                $clientMessage = $errorMessage;
                $errorStatus = 422;
            } elseif (str_contains($errorMessage, 'Upload gambar ke storage gagal')) {
                $clientMessage = 'Foto gagal tersimpan di penyimpanan gambar. Periksa koneksi storage lalu coba lagi.';
            } elseif (str_contains($errorMessage, 'Upload thumbnail ke storage gagal')) {
                $clientMessage = 'Foto utama gagal diperbarui di penyimpanan. Coba simpan ulang.';
            } elseif (str_contains($errorMessage, 'Could not verify existing R2 image')
                || str_contains($errorMessage, 'Could not snapshot existing R2 image')
            ) {
                $clientMessage = 'Penyimpanan gambar sedang tidak dapat diverifikasi. Foto lama dipertahankan; coba lagi sebentar.';
            } elseif (str_contains($errorMessage, 'File hasil resize kosong')) {
                $clientMessage = 'Foto gagal diproses. Unggah ulang dalam format WebP.';
            }

            return $this->response->setStatusCode($errorStatus)->setJSON([
                'pesan' => $clientMessage,
            ]);
        }
    }

    public function mutasi($data = false)
    {
        $product = $this->barangModel->getBarang();
        if (!$data) {
            $id_barang = $product[0]['id'];
            $varian = json_decode($product[0]['varian'], true)[0]['nama'];
        } else {
            $id_barang = explode('-', $data)[0];
            $varian = explode('-', $data, 2)[1];
        }
        foreach ($product as $ind_p => $p) {
            $product[$ind_p]['varian'] = json_decode($p['varian'], true);
            $product[$ind_p]['deskripsi'] = json_decode($p['deskripsi'], true);
        }
        $mutasi = $this->kartuStokModel->where(['id_barang' => $id_barang, 'varian' => $varian])
            ->orderBy('id', 'desc')->paginate(50, 'mutasi');
        // $pemesananBelumPrint = $this->pemesananModel->where('status_print !=', 'sudah print')->findAll();

        // $mutasiDanPemesanan = $mutasi;
        // foreach ($pemesananBelumPrint as $p) {
        //     foreach (json_decode($pemesananBelumPrint['items'], true) as $i) {
        //         if($i['id'] == $id_barang) {
        //             $itemMP = [
        //                 'id_barang' => $id_barang,
        //                 'tanggal' => json_decode($pemesananBelumPrint['data_mid'], true)['transaction_time'],
        //                 'keterangan' => 'Masih menunggu surat jalan di print',
        //                 'debit' => 0,
        //                 'kredit' => $i['quantity'],
        //                 'saldo' => 'Menyesuaikan'
        //             ];
        //             array_push($mutasiDanPemesanan, )
        //         }
        //     }
        // }
        $msg = session()->getFlashdata('msg');
        $data = [
            'title' => 'Mutasi',
            'mutasi' => $mutasi,
            'pager' => $this->kartuStokModel->pager,
            'product' => $product,
            'idBarang' => $id_barang,
            'data' => $data,
            'msg' => $msg ? $msg : false
        ];
        return view('admin/mutasi', $data);
    }
    public function actionAddMutasi()
    {
        try {
            $db=db_connect(); $atomic=new \App\Services\AtomicOperation($db,'ilena-stock-mutation');
            $parts=explode('-',(string)$this->request->getPost('barang'));
            $id=array_shift($parts); $index=array_pop($parts); $name=implode('-',$parts);
            $kind=(string)$this->request->getPost('jenis'); $qty=filter_var($this->request->getPost('nominal'),FILTER_VALIDATE_INT);
            if (!ctype_digit((string)$index)||!in_array($kind,['debit','kredit'],true)||$qty===false||$qty<=0) throw new \RuntimeException('Jenis/jumlah/varian mutasi tidak valid.');
            $product=$this->barangModel->getBarangForUpdate($id); $variants=json_decode($product['varian']??'[]',true); $index=(int)$index;
            if (!$product||!isset($variants[$index])||strcasecmp((string)$variants[$index]['nama'],$name)!==0) throw new \RuntimeException('Produk/varian tidak ditemukan.');
            $balance=(int)$variants[$index]['stok']+($kind==='debit'?$qty:-$qty);
            \App\Services\InventoryAvailability::assertRemaining($db,(string)$id,$name,$balance);
            $date=(string)$this->request->getPost('tanggal');
            if (strtotime($date)===false) throw new \RuntimeException('Tanggal tidak valid.');
            $date=date('Y-m-d H:i:s',strtotime($date)); $variants[$index]['stok']=$balance;
            if (!$this->barangModel->where('id',$id)->set(['varian'=>json_encode($variants)])->update()) throw new \RuntimeException('Stok gagal disimpan.');
            if (!$this->kartuStokModel->insert(['id_barang'=>$id,'tanggal'=>$date,'keterangan'=>date('YmdHis',strtotime($date)).'-'.$id.'-'.strtoupper($name).'-MANUALLY',
                'debit'=>$kind==='debit'?$qty:0,'kredit'=>$kind==='kredit'?$qty:0,'saldo'=>$balance,'pending'=>false,'id_pesanan'=>'MANUALLY',
                'alasan'=>mb_substr((string)$this->request->getPost('alasan'),0,255),'varian'=>$name])) throw new \RuntimeException('Kartu stok gagal disimpan.');
            $atomic->commit(); return redirect()->to('/admin/mutasi/'.$id.'-'.rawurlencode($name));
        } catch (\Throwable $e) { log_message('error','Stock mutation failed: {error}',['error'=>$e->getMessage()]); return redirect()->back()->with('msg','Mutasi dibatalkan: '.$e->getMessage()); }
    }

    public function mutasiConfirm()
    {
        $mutasi = $this->kartuStokModel->where('alasan !=', '')->where('pending', 1)
            ->orderBy('id', 'desc')->paginate(50, 'mutasi');
        foreach ($mutasi as $ind_m => $m) {
            $produk  = $this->barangModel->where(['id' => $m['id_barang']])->first();
            $mutasi[$ind_m]['detail'] = $produk;
            if ($produk) {
                foreach (json_decode($produk['varian'], true) as $v) {
                    if (strtoupper($v['nama']) == strtoupper($m['varian'])) {
                        $mutasi[$ind_m]['stok'] = $v['stok'];
                    }
                }
            } else {
                $mutasi[$ind_m]['stok'] = 0;
            }
        }
        $data = [
            'title' => 'Konfirm Mutasi',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'mutasi' => $mutasi,
            'pager' => $this->kartuStokModel->pager,
            'msg' => session()->getFlashdata('msg')
        ];
        return view('admin/mutasiConfirm', $data);
    }
    public function accMutasi($id)
    {
        $db = \Config\Database::connect();
        $db->transBegin();

        $getMutasi = $this->kartuStokModel->where(['id' => $id])->first();
        if (!$getMutasi || !filter_var($getMutasi['pending'] ?? false, FILTER_VALIDATE_BOOLEAN) || trim((string)($getMutasi['alasan']??''))==='') {
            $db->transRollback();
            return redirect()->to('/admin/mutasiconfirm')->with('msg', 'Mutasi sudah diproses atau tidak ditemukan.');
        }

        // Claim the pending ledger row atomically. A repeated/double request
        // cannot apply the same stock delta a second time.
        $this->kartuStokModel->where(['id' => $id, 'pending' => true])->set(['pending' => false])->update();
        if ($db->affectedRows() !== 1) {
            $db->transRollback();
            return redirect()->to('/admin/mutasiconfirm')->with('msg', 'Mutasi sudah diproses atau sedang diproses.');
        }

        // Serialize approvals for the same product so concurrent, different
        // ledger rows cannot overwrite each other's JSON stock update.
        $produk = $db->query(
            'SELECT * FROM barang WHERE id = ? FOR UPDATE',
            [$getMutasi['id_barang']]
        )->getRowArray();
        $varianCurr = json_decode($produk['varian'] ?? '[]', true);
        if (!$produk || !is_array($varianCurr)) {
            $db->transRollback();
            return redirect()->to('/admin/mutasiconfirm')->with('msg', 'Produk atau data varian tidak valid.');
        }

        $varianDitemukan = false;
        $saldoFix = 0;
        foreach ($varianCurr as $ind_v => $v) {
            if (strcasecmp((string)($v['nama'] ?? ''), (string)$getMutasi['varian']) === 0) {
                $saldoFix = (int)($v['stok'] ?? 0) + ((int)($getMutasi['debit'] ?? 0) - (int)($getMutasi['kredit'] ?? 0));
                $varianCurr[$ind_v]['stok'] = $saldoFix;
                $varianDitemukan = true;
                break;
            }
        }
        if (!$varianDitemukan || $saldoFix < 0) {
            $db->transRollback();
            return redirect()->to('/admin/mutasiconfirm')->with('msg', $varianDitemukan ? 'Saldo melebihi batas minimal.' : 'Varian produk tidak ditemukan.');
        }
        try { \App\Services\InventoryAvailability::assertRemaining($db,(string)$getMutasi['id_barang'],(string)$getMutasi['varian'],$saldoFix); }
        catch (\RuntimeException $e) { $db->transRollback(); return redirect()->back()->with('msg',$e->getMessage()); }

        $this->kartuStokModel->where(['id' => $id])->set([
            'saldo' => $saldoFix,
            'alasan' => '',
        ])->update();
        $this->barangModel->where(['id' => $getMutasi['id_barang']])->set(['varian' => json_encode($varianCurr)])->update();

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('/admin/mutasiconfirm')->with('msg', 'Mutasi gagal disimpan; stok tidak berubah.');
        }
        $db->transCommit();
        return redirect()->to('admin/mutasiconfirm');
    }
    public function denyMutasi($id)
    {
        $this->kartuStokModel->where(['id' => $id, 'pending' => true])->where('alasan !=','')->delete();
        return redirect()->to('admin/mutasiconfirm');
    }

    public function gantiUkuran($koleksi, $jenis)
    {
        // $barangLama = $this->barangModel->findAll(10, 0);
        $barangLama = $this->barangModel->where(['kategori' => $koleksi, 'subkategori' => $jenis])->findAll();
        if (count($barangLama) <= 0) {
            return $this->response->setJSON(['message' => 'barang nggk nemu'], false);
        }
        function file_get_contents_curl($url)
        {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_HEADER, 0);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_URL, $url);
            $data = curl_exec($ch);
            curl_close($ch);
            return $data;
        }

        foreach ($barangLama as $b) {
            $varian = json_decode($b['varian'], true);
            $insertGambarBarang = [];
            $insertGambarBarang3000 = [];
            $insertGambarBarang300 = '';
            foreach ($varian as $v) {
                $urutanGambar = explode(",", $v['urutan_gambar']);
                foreach ($urutanGambar as $u) {
                    $dataGambar = file_get_contents_curl(
                        'https://ilenafurniture.com/viewvar3000/' . $b['id'] . '/' . $u
                    );
                    $fp = 'imgdum/' . $b['id'] . '-' . $u . '.webp';
                    file_put_contents($fp, $dataGambar);

                    \Config\Services::image()
                        ->withFile($fp)
                        ->resize(3000, 3000, true, 'height')->save('imgdum/1' . $b['id'] . '-' . $u . '.webp');
                    $insertGambarBarang3000['gambar' . $u] = file_get_contents('imgdum/1' . $b['id'] . '-' . $u . '.webp');
                    unlink('imgdum/1' . $b['id'] . '-' . $u . '.webp');

                    \Config\Services::image()
                        ->withFile($fp)
                        ->resize(1000, 1000, true, 'height')->save('imgdum/1' . $b['id'] . '-' . $u . '.webp');
                    $insertGambarBarang['gambar' . $u] = file_get_contents('imgdum/1' . $b['id'] . '-' . $u . '.webp');
                    unlink('imgdum/1' . $b['id'] . '-' . $u . '.webp');

                    unlink($fp);
                }
            }

            $dataGambar = file_get_contents_curl(
                'https://ilenafurniture.com/viewpic/' . $b['id']
            );
            $fp = 'imgdum/' . $b['id'] . '.webp';
            file_put_contents($fp, $dataGambar);

            \Config\Services::image()
                ->withFile($fp)
                ->resize(300, 300, true, 'height')->save('imgdum/1' . $b['id']  . '.webp');
            $insertGambarBarang300 = file_get_contents('imgdum/1' . $b['id']  . '.webp');

            unlink($fp);
            unlink('imgdum/1' . $b['id']  . '.webp');

            $this->barangModel->where(['id' => $b['id']])->set(['gambar' => $insertGambarBarang300])->update();
            $this->gambarBarangModel->where(['id' => $b['id']])->set($insertGambarBarang)->update();
            $this->gambarBarang3000Model->where(['id' => $b['id']])->set($insertGambarBarang3000)->update();
        }
        return $this->response->setJSON([
            'success' => true
        ], false);
    }
    public function activeProduct($id_product)
    {
        $product = $this->barangModel->getBarangAdmin($id_product);
        if (!$product) {
            return $this->response->setStatusCode(404)->setJSON(['pesan' => 'Produk tidak ditemukan'], false);
        }

        $requestedStatus = $this->request->getPost('active');
        if (!in_array((string) $requestedStatus, ['0', '1'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['pesan' => 'Status produk tidak valid.']);
        }

        $newStatus = (string) $requestedStatus;
        if (!$this->barangModel->where(['id' => $id_product])->set([
            'active' => $newStatus,
            'tgl_update' => date('Y-m-d H:i:s'),
        ])->update()) {
            return $this->response->setStatusCode(500)->setJSON(['pesan' => 'Status produk gagal disimpan.']);
        }

        $this->invalidatePublicCatalogCaches();
        return $this->response->setJSON([
            'pesan' => 'Ok',
            'active' => $newStatus,
        ], false);
    }
    public function deleteProduct($id_product)
    {
        $product = $this->barangModel->getBarangAdmin($id_product);
        if (!$product) {
            return redirect()->to('/admin/product')->with('error', 'Produk tidak ditemukan.');
        }

        $variantData = json_decode($product['varian'] ?? '[]', true);
        $imageSlots = [];
        foreach (is_array($variantData) ? $variantData : [] as $variant) {
            foreach (explode(',', (string) ($variant['urutan_gambar'] ?? '')) as $slot) {
                $slot = (int) trim($slot);
                if ($slot > 0 && $slot <= 9999) $imageSlots[] = $slot;
            }
        }

        try {
            $deleteTransaction = new \App\Services\AtomicOperation(db_connect(), 'ilena-product-delete-' . sha1((string) $id_product));
            if (!$this->barangModel->where('id', $id_product)->delete()) {
                throw new \RuntimeException('Data produk tidak berhasil dihapus.');
            }
            if (!$this->gambarBarangModel->where('id', $id_product)->delete()
                || !$this->gambarBarang3000Model->where('id', $id_product)->delete()) {
                throw new \RuntimeException('Data indeks gambar gagal dihapus; penghapusan dibatalkan.');
            }
            $deleteTransaction->commit();
        } catch (\Throwable $e) {
            log_message('error', 'Product delete failed: {error}', ['error' => $e->getMessage()]);
            return redirect()->to('/admin/product')->with('error', 'Produk belum dihapus. ' . $e->getMessage());
        }
        $this->r2ProductImages->deleteProductImagesForSlots((string) $id_product, $imageSlots);
        $this->deleteLocalProductImages((string) $id_product);
        $this->invalidatePublicCatalogCaches();
        return redirect()->to('/admin/product')->with('success', 'Produk berhasil dihapus.');
    }
    public function order()
    {
        // Keep this operational view bounded: loading every historical order also
        // serialized every customer's address and contact details into one response.
        $excludedEmails = \App\Services\TestOrderAccess::emails();
        $request = service('request');
        $query = mb_substr(trim((string) $request->getGet('q')), 0, 100, 'UTF-8');
        $status = trim((string) $request->getGet('status'));
        $requestedYear = trim((string) $request->getGet('year'));
        $year = preg_match('/^\d{4}$/D', $requestedYear) === 1
            && (int) $requestedYear >= 2000
            && (int) $requestedYear <= (int) date('Y')
                ? $requestedYear
                : '';
        $missingShipmentDate = (string) $request->getGet('shipment_date') === 'missing';
        $isDev = (string) session()->get('role') === '1';
        // AdminFilter already restricts this page to accounts with order access.
        $includeTestOrders = (string) $request->getGet('include_test') === '1';
        $requestedOrderSort = (string) $request->getGet('sort');
        $orderSort = in_array($requestedOrderSort, ['oldest', 'newest'], true)
            ? $requestedOrderSort
            : 'newest';
        $orderSortDirection = $orderSort === 'oldest' ? 'asc' : 'desc';
        $displayOrderSearchNumber = null;
        if ($query !== '' && preg_match('/^IL0*(\d{1,8})$/iD', $query, $displayNumberMatch) === 1) {
            $displayOrderSearchNumber = (int) $displayNumberMatch[1];
        }
        $allowedStatuses = ['Menunggu Pembayaran', 'Proses', 'Dikirim', 'Selesai', 'Dibatalkan', 'Gagal'];
        if (!in_array($status, $allowedStatuses, true)) $status = '';
        if ($missingShipmentDate) $status = 'Dikirim';
        $perPage = 30;
        $page = max(1, (int) $request->getGet('page'));
        $db = db_connect();
        $applyEmailVisibility = static function ($builder) use ($excludedEmails, $includeTestOrders) {
            if (! $includeTestOrders) {
                $builder->whereNotIn('email', $excludedEmails);
            }
            return $builder;
        };
        $buildQuery = static function () use ($db, $applyEmailVisibility, $query, $displayOrderSearchNumber, $status, $year, $missingShipmentDate) {
            $builder = $applyEmailVisibility($db->table('pemesanan'));
            if ($query !== '') {
                $builder->groupStart()
                    ->like('id_midtrans', $query)
                    ->orLike('nama', $query)
                    ->orLike('email', $query)
                    ->orLike('nohp', $query);
                if ($displayOrderSearchNumber !== null) {
                    $builder->orGroupStart()
                        ->where('id', $displayOrderSearchNumber)
                        ->where("id_midtrans LIKE 'IL%' AND id_midtrans NOT LIKE '%MP'", null, false)
                        ->groupEnd();
                }
                $builder->groupEnd();
            }
            if ($status !== '') $builder->where('status', $status);
            if ($year !== '') {
                $builder->where(
                    "CASE WHEN JSON_VALID(data_mid) = 1 THEN JSON_UNQUOTE(JSON_EXTRACT(data_mid, '$.transaction_time')) ELSE '' END LIKE " . $db->escape($year . '-%'),
                    null,
                    false
                );
            }
            if ($missingShipmentDate) {
                $builder->where(\App\Services\WebsiteOrderAttention::missingShipmentTimestampSql(), null, false);
            }
            return $builder;
        };
        $totalCount = (int) $applyEmailVisibility($db->table('pemesanan'))->countAllResults();
        $statusCounts = array_fill_keys($allowedStatuses, 0);
        $groupedStatusCounts = $applyEmailVisibility($db->table('pemesanan'))
            ->select('status, COUNT(*) AS total', false)
            ->groupBy('status')
            ->get()->getResultArray();
        foreach ($groupedStatusCounts as $statusCount) {
            $statusKey = (string) ($statusCount['status'] ?? '');
            if (array_key_exists($statusKey, $statusCounts)) $statusCounts[$statusKey] = (int) $statusCount['total'];
        }
        $legacyShipmentDateCount = (int) $applyEmailVisibility($db->table('pemesanan'))
            ->where('status', 'Dikirim')
            ->where(\App\Services\WebsiteOrderAttention::missingShipmentTimestampSql(), null, false)
            ->countAllResults();
        $hasFilters = $query !== '' || $status !== '' || $year !== '' || $missingShipmentDate;
        $filteredCount = $hasFilters ? (int) $buildQuery()->countAllResults() : $totalCount;
        $totalPages = max(1, (int) ceil($filteredCount / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;
        $transactionTimeSort = "CASE WHEN JSON_VALID(data_mid) = 1 THEN JSON_UNQUOTE(JSON_EXTRACT(data_mid, '$.transaction_time')) ELSE '' END";
        $pesanan = $buildQuery()
            ->orderBy($transactionTimeSort, $orderSortDirection, false)
            ->orderBy('id', $orderSortDirection)
            ->get($perPage, $offset)
            ->getResultArray();
        foreach ($pesanan as $ind_p => $p) {
            $pesanan[$ind_p]['is_test_order'] = \App\Services\TestOrderAccess::isTestOrder($p);
            $rawOrderId = (string) ($p['id_midtrans'] ?? '');
            $displayOrderId = $rawOrderId;
            if (str_starts_with($rawOrderId, 'IL')
                && ! str_ends_with($rawOrderId, 'MP')
                && (int) ($p['id'] ?? 0) > 0
            ) {
                $displayOrderId = \App\Services\OrderInvoiceNumber::fromPrimaryKey($p['id']);
            }
            $pesanan[$ind_p]['display_order_number'] = $displayOrderId;
            $decodedMid = json_decode((string) ($p['data_mid'] ?? ''), true);
            $midIsValid = json_last_error() === JSON_ERROR_NONE && is_array($decodedMid);
            $pesanan[$ind_p]['data_mid'] = $midIsValid ? $decodedMid : [];
            $shippedAt = $pesanan[$ind_p]['data_mid']['_app_shipped_at'] ?? null;
            $pesanan[$ind_p]['legacyShipmentDateMissing'] = (string) ($p['status'] ?? '') === 'Dikirim'
                && $midIsValid && (! is_numeric($shippedAt) || (int) $shippedAt < 1);
            $pesanan[$ind_p]['legacyShipmentDataInvalid'] = (string) ($p['status'] ?? '') === 'Dikirim' && ! $midIsValid;
            if (isset($pesanan[$ind_p]['data_mid']['custom_field1']))
                $pesanan[$ind_p]['data_mid']['custom_field1'] = base64_encode($pesanan[$ind_p]['data_mid']['custom_field1']);
            if (isset($pesanan[$ind_p]['data_mid']['custom_field2']))
                $pesanan[$ind_p]['data_mid']['custom_field2'] = base64_encode($pesanan[$ind_p]['data_mid']['custom_field2']);
            if (isset($pesanan[$ind_p]['data_mid']['custom_field3']))
                $pesanan[$ind_p]['data_mid']['custom_field3'] = base64_encode($pesanan[$ind_p]['data_mid']['custom_field3']);
            $pesanan[$ind_p]['items'] = json_decode($p['items'], true);
            $pesanan[$ind_p]['kurir'] = json_decode($p['kurir'], true);
        }
        $invoiceNumberGaps = [];
        if ($db->tableExists('order_number_reconciliation')) {
            $invoiceNumberGaps = $db->table('order_number_reconciliation gap')
                ->select('gap.invoice_number, gap.status, gap.note')
                ->orderBy('gap.invoice_number', 'ASC')
                ->get()
                ->getResultArray();
            $gapNumbers = array_column($invoiceNumberGaps, 'invoice_number');
            if ($gapNumbers !== []) {
                $matchingOrderNumbers = $db->table('pemesanan')
                    ->select('id_midtrans')
                    ->whereIn('id_midtrans', $gapNumbers)
                    ->get()
                    ->getResultArray();
                $matchingNumberSet = array_fill_keys(array_column($matchingOrderNumbers, 'id_midtrans'), true);
                foreach ($invoiceNumberGaps as &$invoiceGap) {
                    $invoiceGap['matching_order_found'] = isset($matchingNumberSet[$invoiceGap['invoice_number']]);
                }
                unset($invoiceGap);
            }
        }
        $data = [
            'title' => 'Pesanan',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'pesanan' => $pesanan,
            'invoiceNumberGaps' => $invoiceNumberGaps,
            'pesananJson' => json_encode($pesanan),
            'orderQuery' => $query,
            'orderStatusFilter' => $status,
            'orderYearFilter' => $year,
            'includeTestOrders' => $includeTestOrders,
            'orderSort' => $orderSort,
            'missingShipmentDateFilter' => $missingShipmentDate,
            'legacyShipmentDateCount' => $legacyShipmentDateCount,
            'totalOrders' => $totalCount,
            'filteredOrders' => $filteredCount,
            'statusCounts' => $statusCounts,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'firstOrderNumber' => $filteredCount === 0 ? 0 : $offset + 1,
            'lastOrderNumber' => min($offset + count($pesanan), $filteredCount),
        ];
        return view('admin/order', $data);
    }

    public function orderNumberGapDetail(string $invoiceNumber)
    {
        $gap = $this->getOrderNumberGap($invoiceNumber);
        if ($gap === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('admin/orderNumberGapDetail', [
            'title' => 'Detail rekonsiliasi nomor',
            'gap' => $gap,
        ]);
    }

    public function orderNumberGapPdf(string $invoiceNumber)
    {
        $gap = $this->getOrderNumberGap($invoiceNumber);
        if ($gap === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $html = view('admin/orderNumberGapPdf', ['gap' => $gap]);
        $pdf = new \Dompdf\Dompdf(['chroot' => FCPATH, 'isRemoteEnabled' => false]);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="rekonsiliasi-' . $gap['invoice_number'] . '.pdf"')
            ->setBody($pdf->output());
    }

    public function updateOrderNumberGap(string $invoiceNumber)
    {
        if ((string) session()->get('role') !== '1') {
            return redirect()->to('/admin/order/online')->with('order_gap_error', 'Perubahan register rekonsiliasi hanya dapat dilakukan oleh Dev.');
        }

        $gap = $this->getOrderNumberGap($invoiceNumber);
        if ($gap === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $status = trim((string) $this->request->getPost('status'));
        $note = trim(strip_tags((string) $this->request->getPost('note')));
        $evidenceType = trim((string) $this->request->getPost('evidence_type'));
        $evidenceReference = trim(strip_tags((string) $this->request->getPost('evidence_reference')));
        $reportedDetails = [
            'source_label' => 'Data yang disampaikan pengguna; perlu dicocokkan dengan arsip sumber.',
            'recipient_name' => trim(strip_tags((string) $this->request->getPost('reported_recipient_name'))),
            'recipient_address' => trim(strip_tags((string) $this->request->getPost('reported_recipient_address'))),
            'email' => trim(strip_tags((string) $this->request->getPost('reported_email'))),
            'product_name' => trim(strip_tags((string) $this->request->getPost('reported_product_name'))),
            'variant' => trim(strip_tags((string) $this->request->getPost('reported_variant'))),
            'quantity' => filter_var($this->request->getPost('reported_quantity'), FILTER_VALIDATE_INT),
            'unit_price' => filter_var($this->request->getPost('reported_unit_price'), FILTER_VALIDATE_INT),
            'line_total' => filter_var($this->request->getPost('reported_line_total'), FILTER_VALIDATE_INT),
            'reported_order_status' => trim(strip_tags((string) $this->request->getPost('reported_order_status'))),
        ];
        $allowedStatuses = ['unverified_gap', 'evidence_found', 'not_issued'];
        $allowedEvidenceTypes = ['backup', 'payment_gateway', 'invoice_archive', 'accounting_record', 'other'];
        $reportedDetailsValid = $reportedDetails['recipient_name'] !== ''
            && mb_strlen($reportedDetails['recipient_name'], 'UTF-8') <= 150
            && $reportedDetails['recipient_address'] !== ''
            && mb_strlen($reportedDetails['recipient_address'], 'UTF-8') <= 500
            && mb_strlen($reportedDetails['email'], 'UTF-8') <= 190
            && $reportedDetails['product_name'] !== ''
            && mb_strlen($reportedDetails['product_name'], 'UTF-8') <= 180
            && mb_strlen($reportedDetails['variant'], 'UTF-8') <= 120
            && is_int($reportedDetails['quantity']) && $reportedDetails['quantity'] > 0 && $reportedDetails['quantity'] <= 999
            && is_int($reportedDetails['unit_price']) && $reportedDetails['unit_price'] >= 0 && $reportedDetails['unit_price'] <= 1000000000000
            && is_int($reportedDetails['line_total']) && $reportedDetails['line_total'] >= 0 && $reportedDetails['line_total'] <= 1000000000000
            && $reportedDetails['reported_order_status'] !== ''
            && mb_strlen($reportedDetails['reported_order_status'], 'UTF-8') <= 40;

        if (! in_array($status, $allowedStatuses, true)
            || ! in_array($evidenceType, $allowedEvidenceTypes, true)
            || ! $reportedDetailsValid
            || mb_strlen($note, 'UTF-8') > 255
            || mb_strlen($evidenceReference, 'UTF-8') > 200
            || ($status !== 'unverified_gap' && $evidenceReference === '')
        ) {
            return redirect()->to('/admin/order/number-gap/' . rawurlencode($gap['invoice_number']))
                ->with('order_gap_error', 'Lengkapi status, catatan, dan referensi bukti dengan format yang valid.');
        }

        $now = date('Y-m-d H:i:s');
        $updated = db_connect()->table('order_number_reconciliation')
            ->where('invoice_number', $gap['invoice_number'])
            ->update([
                'status' => $status,
                'note' => $note,
                'evidence_type' => $evidenceReference === '' ? null : $evidenceType,
                'evidence_reference' => $evidenceReference === '' ? null : $evidenceReference,
                'reported_details_json' => json_encode($reportedDetails, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'reviewed_by' => (string) session()->get('email'),
                'reviewed_at' => $now,
                'updated_at' => $now,
            ]);

        if (! $updated) {
            return redirect()->to('/admin/order/number-gap/' . rawurlencode($gap['invoice_number']))
                ->with('order_gap_error', 'Register belum berhasil disimpan. Silakan coba kembali.');
        }

        (new AuditLogService())->record([
            'actor_name' => (string) session()->get('nama'),
            'actor_email' => (string) session()->get('email'),
            'role_label' => 'Developer',
            'activity' => 'Memperbarui register rekonsiliasi nomor pesanan',
            'description' => 'Memperbarui catatan dan rincian sumber untuk nomor ' . $gap['invoice_number'] . '. Tidak ada data pesanan atau transaksi yang diubah.',
            'method' => 'POST',
            'url' => (string) current_url(),
            'ip_address' => (string) $this->request->getIPAddress(),
            'user_agent' => (string) $this->request->getUserAgent(),
            'request_data' => ['invoice_number' => $gap['invoice_number'], 'status' => $status, 'evidence_type' => $evidenceType],
        ]);

        return redirect()->to('/admin/order/number-gap/' . rawurlencode($gap['invoice_number']))
            ->with('order_gap_success', 'Catatan rekonsiliasi berhasil diperbarui. Data pesanan tetap tidak berubah.');
    }

    private function getOrderNumberGap(string $invoiceNumber): ?array
    {
        $invoiceNumber = strtoupper(trim($invoiceNumber));
        if (preg_match('/^IL[0-9]{8}$/D', $invoiceNumber) !== 1
            || ! db_connect()->tableExists('order_number_reconciliation')
        ) {
            return null;
        }

        $db = db_connect();
        $gap = $db->table('order_number_reconciliation')
            ->where('invoice_number', $invoiceNumber)
            ->get(1)
            ->getRowArray();
        if ($gap === null) {
            return null;
        }

        $gap['matching_order_found'] = $db->table('pemesanan')
            ->where('id_midtrans', $invoiceNumber)
            ->countAllResults() > 0;
        $reportedDetails = json_decode((string) ($gap['reported_details_json'] ?? ''), true);
        $gap['reported_details'] = json_last_error() === JSON_ERROR_NONE && is_array($reportedDetails) ? $reportedDetails : [];
        return $gap;
    }

    public function setLegacyShipmentDate()
    {
        $idMid = trim((string) $this->request->getPost('idMid'));
        $date = trim((string) $this->request->getPost('shipped_date'));
        $shippedAt = \App\Services\OrderDelivery::legacyShipmentTimestamp($date, time());
        if ($idMid === '' || strlen($idMid) > 100 || $shippedAt === null) {
            return redirect()->to('/admin/order/online?shipment_date=missing')->with('shipment_date_error', 'Tanggal kirim tidak valid. Pilih tanggal hari ini atau sebelumnya sesuai bukti pengiriman.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $order = $db->query('SELECT id, id_midtrans, email, status, data_mid FROM pemesanan WHERE id_midtrans = ? FOR UPDATE', [$idMid])->getRowArray();
            if (! $order || (string) ($order['status'] ?? '') !== 'Dikirim') {
                throw new \RuntimeException('Pesanan tidak ditemukan atau statusnya bukan Dikirim.');
            }
            if (\App\Services\TestOrderAccess::isReadOnlyForRole($order, (string) session()->get('role'))) {
                throw new \RuntimeException('Pesanan akun uji hanya dapat dilihat oleh admin.');
            }
            $mid = json_decode((string) ($order['data_mid'] ?? ''), true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($mid)) {
                throw new \RuntimeException('Data pesanan tidak dapat dibaca. Tanggal kirim belum disimpan agar data transaksi tidak tertimpa.');
            }
            $existing = $mid['_app_shipped_at'] ?? null;
            if (is_numeric($existing) && (int) $existing > 0) {
                throw new \RuntimeException('Tanggal kirim sudah tercatat dan tidak dapat ditimpa lewat alur pesanan lama.');
            }

            $mid['_app_shipped_at'] = $shippedAt;
            $mid['_app_shipment_date_source'] = 'admin_legacy_backfill';
            $mid['_app_shipment_date_recorded_at'] = gmdate('Y-m-d H:i:s');
            $mid['_app_shipment_date_recorded_by'] = mb_substr((string) session()->get('email'), 0, 190);
            $updated = $db->table('pemesanan')->where('id', (int) $order['id'])->where('status', 'Dikirim')->update([
                'data_mid' => json_encode($mid, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ]);
            if (! $updated || ! $db->transStatus()) {
                throw new \RuntimeException('Tanggal kirim gagal disimpan.');
            }
            $db->transCommit();
        } catch (\Throwable $error) {
            $db->transRollback();
            log_message('warning', 'Legacy shipment date update rejected for order {order}: {reason}', [
                'order' => $idMid,
                'reason' => $error->getMessage(),
            ]);
            return redirect()->to('/admin/order/online?shipment_date=missing')->with('shipment_date_error', $error->getMessage());
        }

        log_message('info', 'Admin {actor} recorded verified shipment date for legacy order {order}.', [
            'actor' => (string) session()->get('email'),
            'order' => $idMid,
        ]);
        return redirect()->to('/admin/order/online?shipment_date=missing')->with('msg', 'Tanggal kirim tersimpan berdasarkan input admin. Jika sudah lewat 6 hari, pesanan dapat diselesaikan oleh proses otomatis berikutnya, kecuali ada laporan kendala yang masih ditangani.');
    }
    /** Permanently remove one terminal online order and its local website dependents. */
    public function deleteOnlineOrder(string $orderId)
    {
        return $this->performLocalOrderDeletion([$orderId]);
    }

    /** Delete a selected batch atomically; one invalid order prevents the whole batch. */
    public function deleteSelectedOnlineOrders()
    {
        return $this->performLocalOrderDeletion((array) $this->request->getPost('order_ids'));
    }

    private function performLocalOrderDeletion(array $orderIds)
    {
        if ((string) session()->get('role') !== '1') {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $email = strtolower(trim((string) session()->get('email')));
        $rbac = new AdminRbacService();
        if (!$rbac->sessionAccountMatchesDatabase($email, '1')) {
            session()->destroy();
            return redirect()->to('/login')->with('msg', 'Sesi Dev tidak valid. Silakan masuk kembali.');
        }

        $password = (string) $this->request->getPost('current_password');
        $typedConfirmation = (string) $this->request->getPost('delete_confirmation');
        $acknowledged = (string) $this->request->getPost('local_only_ack') === '1';
        $orderIds = array_values(array_unique(array_filter(array_map(static fn($id) => trim((string) $id), $orderIds))));
        if ($typedConfirmation !== 'DELETE' || !$acknowledged || $orderIds === [] || count($orderIds) > 50
            || array_filter($orderIds, static fn($id) => mb_strlen($id) > 191) !== []) {
            return redirect()->to('/admin/order/online')->with('order_delete_error', 'Konfirmasi tidak cocok atau jumlah pilihan tidak valid (maksimal 50 pesanan).');
        }
        sort($orderIds, SORT_STRING);

        $attempts = session()->get('order_delete_failures');
        if (!is_array($attempts) || (int) ($attempts['since'] ?? 0) < time() - 900) $attempts = ['count' => 0, 'since' => time()];
        if ((int) ($attempts['count'] ?? 0) >= 5) {
            return redirect()->to('/admin/order/online')->with('order_delete_error', 'Terlalu banyak sandi yang salah. Coba lagi setelah 15 menit.');
        }

        $user = $this->userModel->where('email', $email)->first();
        if (!$user || empty($user['sandi']) || !password_verify($password, (string) $user['sandi'])) {
            $attempts['count'] = (int) ($attempts['count'] ?? 0) + 1;
            session()->set('order_delete_failures', $attempts);
            return redirect()->to('/admin/order/online')->with('order_delete_error', 'Sandi Dev tidak sesuai. Pesanan tetap tersimpan.');
        }
        session()->remove('order_delete_failures');

        $db = \Config\Database::connect();
        try {
            $db->transBegin();
            $lockedOrders = [];
            foreach ($orderIds as $orderId) {
                $order = $db->query('SELECT id, id_midtrans, status FROM pemesanan WHERE id_midtrans = ? FOR UPDATE', [$orderId])->getRowArray();
                if (!$order) throw new \RuntimeException('Pesanan ' . $orderId . ' tidak ditemukan; tidak ada pesanan yang dihapus.');
                if (!in_array((string) ($order['status'] ?? ''), ['Selesai', 'Dibatalkan', 'Gagal', 'Kadaluarsa', 'Ditolak'], true)) {
                    throw new \RuntimeException('Pesanan ' . $orderId . ' belum berstatus terminal; seluruh penghapusan dibatalkan.');
                }
                $lockedOrders[] = $order;
            }

            foreach ($lockedOrders as $order) {
                $orderId = (string) $order['id_midtrans'];
                $shipmentIds = array_map('intval', array_column(
                    $db->table('surat_jalan')->select('id')->where('id_pesanan', $orderId)->get()->getResultArray(),
                    'id'
                ));
                if ($shipmentIds !== []) $db->table('surat_jalan_item')->whereIn('surat_jalan_id', $shipmentIds)->delete();
                $db->table('surat_jalan')->where('id_pesanan', $orderId)->delete();
                $db->table('pemesanan_gudang')->where('id_pesanan', $orderId)->delete();
                $db->table('kartu_stok')->where('id_pesanan', $orderId)->delete();
                // Current product variant balances are not recalculated or changed here.
                if (!$db->table('pemesanan')->where('id', (int) $order['id'])->delete() || $db->transStatus() === false) {
                    throw new \RuntimeException('Penghapusan lokal gagal; seluruh batch dibatalkan.');
                }
            }
            $db->transCommit();
            log_message('critical', 'Dev {email} permanently deleted local website orders {orderIds}; no Sistem Ilena request was sent.', [
                'email' => $email,
                'orderIds' => implode(',', $orderIds),
            ]);
            return redirect()->to('/admin/order/online')->with('msg', count($orderIds) . ' pesanan dan data operasional Ilena terkait berhasil dihapus. Saldo stok produk tidak diubah.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Local order deletion failed: {error}', ['error' => $e->getMessage()]);
            return redirect()->to('/admin/order/online')->with('order_delete_error', $e->getMessage());
        }
    }

    public function actionEditResi()
    {
        $nama = trim((string) $this->request->getPost('nama'));
        $deskripsi = trim((string) $this->request->getPost('deskripsi'));
        $resi = trim((string) $this->request->getPost('resi'));
        $nomorSuratJalan = trim((string) $this->request->getPost('nomor_surat_jalan'));
        $idMid = trim((string) $this->request->getPost('idMid'));
        if ($nama === '' || mb_strlen($nama) > 80 || $deskripsi === '' || mb_strlen($deskripsi) > 80 || $resi === '' || mb_strlen($resi) > 100 || mb_strlen($nomorSuratJalan) > 100 || $idMid === '') {
            return redirect()->to('/admin/order/online')->with('msg', 'Pilih ekspedisi dan layanan, lalu isi nomor resi dengan benar.');
        }
        $db=db_connect(); $db->transBegin();
        $order=$db->query('SELECT email, status, data_mid, kurir, resi FROM pemesanan WHERE id_midtrans = ? FOR UPDATE',[$idMid])->getRowArray();
        if (!$order) {
            $db->transRollback();
            return redirect()->to('/admin/order/online')->with('msg','Pesanan tidak ditemukan.');
        }
        if (\App\Services\TestOrderAccess::isReadOnlyForRole($order, (string) session()->get('role'))) {
            $db->transRollback();
            return redirect()->to('/admin/order/online')->with('msg','Pesanan akun uji hanya dapat dilihat oleh admin.');
        }
        $mid=json_decode((string)($order['data_mid'] ?? '{}'),true)?:[];
        if (!in_array($order['status'],['Proses','Dikirim'],true) || ($mid['_app_payment_effects_applied']??null)===false || trim((string)$resi)==='') {
            $db->transRollback();
            return redirect()->to('/admin/order/online')->with('msg','Resi hanya dapat diisi setelah pembayaran dan alokasi stok terkonfirmasi.');
        }
        $previousCourier = json_decode((string)($order['kurir'] ?? '{}'), true);
        $previousCourier = is_array($previousCourier) ? $previousCourier : [];
        $courierSnapshot = \App\Services\OrderDelivery::courierSnapshot(
            $previousCourier,
            $nama,
            $deskripsi
        );
        if ($nomorSuratJalan === '') {
            unset($courierSnapshot['nomor_surat_jalan']);
        } else {
            $courierSnapshot['nomor_surat_jalan'] = $nomorSuratJalan;
        }
        $sameShipment = (string) ($order['status'] ?? '') === 'Dikirim'
            && hash_equals(trim((string) ($order['resi'] ?? '')), $resi)
            && strcasecmp(trim((string) ($previousCourier['nama'] ?? '')), $nama) === 0
            && strcasecmp(trim((string) ($previousCourier['deskripsi'] ?? '')), $deskripsi) === 0;
        if (! $sameShipment || ! is_numeric($mid['_app_shipped_at'] ?? null) || (int) $mid['_app_shipped_at'] < 1) {
            $mid['_app_shipped_at'] = time();
        }
        $this->pemesananModel->where(['id_midtrans' => $idMid])->set([
            'kurir' => json_encode($courierSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'resi' => $resi,
            'status' => 'Dikirim',
            'data_mid' => json_encode($mid, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ])->update();
        if (!$db->transStatus()) { $db->transRollback(); return redirect()->back()->with('msg','Resi gagal disimpan.'); }
        $db->transCommit();
        return redirect()->to('/admin/order/online');
    }

    public function reprint()
    {
        $ajukanPrint = $this->ajukanPrintModel->findAll();
        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
        foreach ($ajukanPrint as $ind_a => $a) {
            $d = strtotime($a['tanggal']);
            $ajukanPrint[$ind_a]['tanggal'] = date("d", $d) . " " . $bulan[(int)date("m", $d) - 1] . " " . date("Y", $d);
        }
        $data = [
            'title' => 'Pengajuan Print Ulang',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'ajukan' => $ajukanPrint
        ];
        return view('admin/reprint', $data);
    }
    public function accReprint($id_midtrans)
    {
        $this->pemesananModel->where(['id_midtrans' => $id_midtrans])->set(['status_print' => 'siap'])->update();
        $this->ajukanPrintModel->where(['id_midtrans' => $id_midtrans])->delete();
        $this->kartuStokModel->where(['id_pesanan' => $id_midtrans])->set(['pending' => true])->update();
        return redirect()->to('/admin/reprint');
    }

    public function denyReprint($id_midtrans)
    {
        $this->ajukanPrintModel->where(['id_midtrans' => $id_midtrans])->delete();
        return redirect()->to('/admin/reprint');
    }

    public function marketplace()
    {
        $pemesanan = $this->pemesananModel->getPemesananMarket();
        $pemesananBelumKonfirmasi = [];
        foreach ($pemesanan as $p) {
            $pemesananGudang = $this->pemesananGudangModel->where([
                'id_pesanan' => $p['id_midtrans'],
            ])->first();
            if (!$pemesananGudang) {
                $items = json_decode($p['items'], true);
                $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
                $data_mid = json_decode($p['data_mid'], true);
                $data_mid['transaction_time'] = date('d', strtotime($data_mid['transaction_time'])) . ' ' . $bulan[date('m', strtotime($data_mid['transaction_time'])) - 1] . ' ' . date('Y', strtotime($data_mid['transaction_time']));
                $kurir = json_decode($p['kurir'], true);

                $pemesanan_curr = $p;
                $pemesanan_curr['items'] = $items;
                $pemesanan_curr['data_mid'] = $data_mid;
                $pemesanan_curr['kurir'] = $kurir;

                array_push($pemesananBelumKonfirmasi, $pemesanan_curr);
            }
        }

        $data = [
            'title' => 'Konfirmasi Marketplace',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'val' => [
                'msg' => session()->getFlashdata('msg')
            ],
            'pemesanan' => $pemesananBelumKonfirmasi,
            'pemesananJson' => json_encode($pemesananBelumKonfirmasi),
        ];
        return view('admin/marketplace', $data);
    }

    public function editMarketplace($id)
    {
        return redirect()
            ->to('/admin/marketplace')
            ->with('msg', 'Form edit marketplace belum tersedia. Gunakan detail order atau konfirmasi marketplace.');
    }

    public function confirmMarketplace($id)
    {
        $db = \Config\Database::connect();
        $atomic=new \App\Services\AtomicOperation($db,'ilena-confirm-'.sha1((string)$id));
        $db->transBegin();
        $pemesanan = $db->query('SELECT * FROM pemesanan WHERE id = ? FOR UPDATE', [$id])->getRowArray();
        if (!$pemesanan) {
            $db->transRollback();
            return redirect()->to('/admin/marketplace')->with('msg', 'Pesanan tidak ditemukan.');
        }

        if (\App\Services\TestOrderAccess::isReadOnlyForRole($pemesanan, (string) session()->get('role'))) {
            $db->transRollback();
            return redirect()->to('/admin/marketplace')->with('msg', 'Pesanan akun uji hanya dapat dilihat oleh admin.');
        }

        $existingQueueRows = $this->pemesananGudangModel
            ->where('id_pesanan', $pemesanan['id_midtrans'])
            ->countAllResults();
        if ($existingQueueRows > 0) {
            $db->transRollback();
            return redirect()->to('/admin/marketplace')->with('msg', 'Pesanan sudah masuk antrean gudang.');
        }

        $items_curr = json_decode($pemesanan['items'] ?? '[]', true);
        $dataMidtrans = json_decode($pemesanan['data_mid'] ?? '[]', true);
        if (!is_array($items_curr) || !is_array($dataMidtrans) || empty($dataMidtrans['transaction_time'])) {
            $db->transRollback();
            return redirect()->to('/admin/marketplace')->with('msg', 'Data item atau waktu transaksi tidak valid.');
        }

        if (!in_array($dataMidtrans['payment_type'] ?? '', ['market','admin'], true)
            || !in_array($pemesanan['status'], ['Proses','Menunggu Pembayaran'], true)) {
            $db->transRollback();
            return redirect()->back()->with('msg','Pesanan ini bukan konfirmasi manual/marketplace.');
        }
        try {
            if (empty($dataMidtrans['_app_inventory_effects_applied'])) {
                (new \App\Services\InventoryLedgerService($db))->apply($pemesanan);
                $dataMidtrans['_app_inventory_effects_applied']=true;
                $this->pemesananModel->where('id',$pemesanan['id'])->set(['status'=>'Proses','data_mid'=>json_encode($dataMidtrans)])->update();
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error','Manual order stock confirmation failed: {error}',['error'=>$e->getMessage()]);
            return redirect()->back()->with('msg','Konfirmasi gagal: '.$e->getMessage());
        }

        foreach ($items_curr as $item) {
            if (($item['name'] ?? '') === 'Voucher' || ($item['name'] ?? '') === 'Biaya Admin') {
                continue;
            }
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 1 || empty($item['id']) || empty($item['name'])) {
                $db->transRollback();
                return redirect()->to('/admin/marketplace')->with('msg', 'Rincian produk pesanan tidak valid.');
            }
            for ($x = 0; $x < $quantity; $x++) {
                $this->pemesananGudangModel->insert([
                    'id_pesanan' => $pemesanan['id_midtrans'],
                    'tanggal' => $dataMidtrans['transaction_time'],
                    'nama' => $item['name'],
                    'id_barang' => $item['id'],
                    'packed' => false,
                ]);
            }
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('/admin/marketplace')->with('msg', 'Antrean gudang gagal disimpan.');
        }
        $db->transCommit();
        $atomic->commit();
        return redirect()->to('/admin/marketplace');
    }

    public function orderToko($ind_add)
    {
        $sessionToken = (string)session()->get('shop_order_token');
        $requestToken = (string)$this->request->getPost('shop_order_token');
        if ($sessionToken === '' || $requestToken === '' || !hash_equals($sessionToken, $requestToken)) {
            return redirect()->to('/cart')->with('msg', 'Permintaan pemesanan sudah digunakan atau kedaluwarsa. Silakan ulangi dari pembayaran.');
        }

        $cart = session()->get('keranjang');
        $address = session()->get('alamatTerpilih');
        if (!is_array($cart) || $cart === [] || !is_array($address) || empty($address['alamat_lengkap'])) {
            return redirect()->to('/cart')->with('msg', 'Keranjang atau alamat pemesanan tidak valid.');
        }

        $db = \Config\Database::connect();
        try {
            $db->transBegin();
            $productIds = array_values(array_unique(array_map(static fn($row) => (int)($row['id_barang'] ?? 0), $cart)));
            sort($productIds, SORT_NUMERIC);
            $lockedProducts = [];
            foreach ($productIds as $productId) {
                if ($productId <= 0) throw new \RuntimeException('Produk pada keranjang tidak valid.');
                $product = $db->query('SELECT * FROM barang WHERE id = ? FOR UPDATE', [$productId])->getRowArray();
                if (!$product || (string)($product['active'] ?? '0') !== '1') {
                    throw new \RuntimeException('Ada produk yang sudah tidak tersedia.');
                }
                $variants = json_decode((string)($product['varian'] ?? ''), true);
                if (!is_array($variants)) throw new \RuntimeException('Data varian produk tidak valid.');
                $lockedProducts[$productId] = ['row' => $product, 'variants' => $variants];
            }

            $items = [];
            $stockUpdates = [];
            $total = 0;
            foreach ($cart as $cartRow) {
                $productId = (int)($cartRow['id_barang'] ?? 0);
                $quantity = filter_var($cartRow['jumlah'] ?? null, FILTER_VALIDATE_INT);
                $variantName = trim((string)($cartRow['varian'] ?? ''));
                if ($quantity === false || $quantity < 1 || $quantity > 99 || $variantName === '' || !isset($lockedProducts[$productId])) {
                    throw new \RuntimeException('Rincian produk atau jumlah pesanan tidak valid.');
                }

                $product = $lockedProducts[$productId]['row'];
                $variantIndex = null;
                foreach ($lockedProducts[$productId]['variants'] as $index => $variant) {
                    if (strcasecmp((string)($variant['nama'] ?? ''), $variantName) === 0) {
                        $variantIndex = $index;
                        break;
                    }
                }
                if ($variantIndex === null) throw new \RuntimeException('Varian produk sudah tidak tersedia.');

                $stock = (int)($lockedProducts[$productId]['variants'][$variantIndex]['stok'] ?? 0);
                if ($stock < $quantity) throw new \RuntimeException('Stok tidak cukup untuk ' . ($product['nama'] ?? 'produk') . ' (' . $variantName . ').');
                \App\Services\InventoryAvailability::assertRemaining($db,(string)$productId,(string)$variantName,$stock-$quantity);
                $lockedProducts[$productId]['variants'][$variantIndex]['stok'] = $stock - $quantity;

                $basePrice = max(0, (int)($product['harga'] ?? 0));
                $discount = max(0, min(100, (int)($product['diskon'] ?? 0)));
                $unitPrice = \App\Services\CatalogPricing::unitPrice($product);
                $description = json_decode((string)($product['deskripsi'] ?? ''), true);
                $length = $description['dimensi']['asli']['panjang'] ?? '';
                $itemName = trim((string)$product['nama'] . ' ' . $length . ' (' . $variantName . ')');
                $items[] = ['id' => $productId, 'price' => $unitPrice, 'quantity' => $quantity, 'name' => $itemName];
                $total += $unitPrice * $quantity;
            }

            foreach ($lockedProducts as $productId => $productState) {
                $this->barangModel->where('id', $productId)->set([
                    'varian' => json_encode($productState['variants'], JSON_UNESCAPED_UNICODE),
                ])->update();
            }

            $orderId = \App\Services\OrderIdentifiers::shop();
            $timestamp = date('Y-m-d H:i:s', strtotime('+7 hours'));
            $order = [
                'data_mid' => json_encode([
                    'transaction_time' => $timestamp,
                    'order_id' => $orderId,
                    'gross_amount' => $total,
                    'payment_type' => 'toko',
                ], JSON_UNESCAPED_UNICODE),
                'id_midtrans' => $orderId,
                'email' => (string)($address['email_pemesan'] ?? session()->get('email')),
                'kurir' => json_encode([]),
                'resi' => 'Menunggu pengiriman',
                'status_print' => 'siap',
                'keterangan_suratjalan' => '',
                'nama' => (string)($address['nama_penerima'] ?? session()->get('nama')),
                'nohp' => (string)($address['nohp_penerima'] ?? session()->get('nohp')),
                'alamat' => (string)$address['alamat_lengkap'],
                'status' => 'Proses',
                'id_marketplace' => '',
                'items' => json_encode($items, JSON_UNESCAPED_UNICODE),
            ];
            if (!$this->pemesananModel->insert($order)) throw new \RuntimeException('Pesanan gagal disimpan.');

            foreach ($items as $item) {
                for ($unit = 0; $unit < (int)$item['quantity']; $unit++) {
                    if (!$this->pemesananGudangModel->insert([
                        'id_pesanan' => $orderId,
                        'tanggal' => $timestamp,
                        'nama' => $item['name'],
                        'id_barang' => $item['id'],
                        'packed' => false,
                    ])) throw new \RuntimeException('Antrean pesanan gagal disimpan.');
                }
            }

            if ($db->transStatus() === false) throw new \RuntimeException('Transaksi pemesanan gagal.');
            $db->transCommit();
            session()->remove('shop_order_token');
            return redirect()->to('/order')->with('msg', 'Pesanan toko berhasil dibuat.');
        } catch (\Throwable $e) {
            if ($db->transStatus()) $db->transRollback();
            log_message('error', 'Order toko gagal: {message}', ['message' => $e->getMessage()]);
            $message = $e instanceof \RuntimeException
                ? $e->getMessage()
                : 'Pemesanan gagal diproses. Silakan coba kembali.';
            return redirect()->back()->with('msg', $message);
        }
    }

    public function labelBarang($id)
    {
        $pemesanan = $this->pemesananModel->where(['id_midtrans' => $id])->first();
        $pemesanan['items'] = json_decode($pemesanan['items'], true);
        $data = [
            'title' => 'Label Barang',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'pemesanan' => $pemesanan
        ];
        return view('admin/labelBarang', $data);
    }

    // ARTIKEL
    private function articleInput(string $id = ''): array
    {
        $title = trim((string) $this->request->getPost('judul'));
        $titleEn = trim((string) $this->request->getPost('judul_en'));
        $author = trim((string) $this->request->getPost('penulis'));
        $category = strtolower(trim((string) $this->request->getPost('kategori')));
        $when = trim((string) $this->request->getPost('waktu'));
        $header = trim((string) $this->request->getPost('header'));
        $allowedCategories = ['edukasi', 'tips & trik', 'fun fact', 'rekomendasi'];
        $date = \DateTime::createFromFormat('Y-m-d\TH:i', $when) ?: \DateTime::createFromFormat('Y-m-d H:i:s', $when);
        $headerOk = $header !== '' && !preg_match('/[\x00-\x20]/', $header)
            && (str_starts_with($header, '/') && !str_starts_with($header, '//')
                || in_array(strtolower((string) parse_url($header, PHP_URL_SCHEME)), ['https'], true));
        if ($title === '' || mb_strlen($title) > 180 || $author === '' || mb_strlen($author) > 120
            || !in_array($category, $allowedCategories, true) || !$date || !$headerOk
            || trim((string) $this->request->getPost('keywords')) === ''
            || mb_strlen((string) $this->request->getPost('keywords')) > 500
            || trim((string) $this->request->getPost('deskripsi')) === ''
            || mb_strlen((string) $this->request->getPost('deskripsi')) > 1000) {
            throw new \InvalidArgumentException('Periksa judul, penulis, kategori, tanggal, gambar header, keywords, dan deskripsi.');
        }
        $slugBase = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title) ?: $title;
        $slug = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $slugBase) ?? ''), '-');
        if ($slug === '') throw new \InvalidArgumentException('Judul tidak dapat dijadikan alamat artikel.');
        $candidate = $slug;
        $suffix = 2;
        while ($this->artikelModel->where('path', $candidate)->where('id !=', $id)->countAllResults() > 0) {
            $candidate = $slug . '-' . $suffix++;
        }
        return [
            'judul' => $title, 'path' => $candidate, 'penulis' => $author,
            'judul_en' => $titleEn !== '' ? mb_substr($titleEn, 0, 180) : null,
            'keywords_en' => mb_substr(trim((string) $this->request->getPost('keywords_en')), 0, 500),
            'deskripsi_en' => mb_substr(trim((string) $this->request->getPost('deskripsi_en')), 0, 1000),
            'isi_en' => (new \App\Services\ArticleContentSanitizer())->sanitize((string) $this->request->getPost('isi_en')),
            'keywords' => trim((string) $this->request->getPost('keywords')),
            'kategori' => $category, 'deskripsi' => trim((string) $this->request->getPost('deskripsi')),
            'waktu' => $date->format('Y-m-d H:i:s'), 'isi' => (new \App\Services\ArticleContentSanitizer())->sanitize((string) $this->request->getPost('isi')),
            'header' => $header,
        ];
    }

    public function article()
    {
        $artikel = $this->artikelModel->orderBy('waktu', 'desc')->paginate(50, 'admin_articles');
        $data = [
            'title' => 'Artikel',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'artikel' => $artikel,
            'pager' => $this->artikelModel->pager,
            'msg' => session()->getFlashdata('msg')
        ];
        return view('admin/artikel', $data);
    }
    public function articleCategory($kategori)
    {
        $artikel = $this->artikelModel->getArtikelKategori(ilena_article_category_from_slug((string) $kategori));
        $bulan = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
        if (!$artikel) return redirect()->to('article');
        foreach ($artikel as $ind_a => $a) {
            $artikel[$ind_a]['header'] = '/imgart/' . $a['id'];
            $artikel[$ind_a]['isi'] = json_decode($a['isi'], true);
            $artikel[$ind_a]['kategori'] = explode(",", $a['kategori']);
            $artikel[$ind_a]['waktu'] = date("d", strtotime($a['waktu'])) . " " . $bulan[date("m", strtotime($a['waktu'])) - 1] . " " . date("Y", strtotime($a['waktu']));
        }
        $data = [
            'title' => 'Artikel',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'artikel' => $artikel
        ];
        return view('pages/artikelAll', $data);
    }
    // END ARTIKEL

    // LANJUTAN ARTIKEL
    public function addArticle()
    {
        $galeri = $this->gambarArtikelModel->findAll();
        $tinymce_key = env('TINYMCE_KEY', 'DefaultValue');
        $data = [
            'title' => 'Tambah Artikel',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'galeri' => $galeri,
            'tinyMCE' => $tinymce_key
        ];
        return view('admin/addArtikel', $data);
    }
    public function actionAddGaleriArticle()
    {
        $gambar = $this->request->getFile('file');
        if (!$gambar || !$gambar->isValid() || $gambar->hasMoved()) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'pesan' => 'File gambar tidak valid.']);
        }

        $allowedMimes = ['image/webp', 'image/jpeg', 'image/png'];
        if ($gambar->getSize() > 10 * 1024 * 1024 || !in_array($gambar->getMimeType(), $allowedMimes, true)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'pesan' => 'Gunakan JPG, PNG, atau WebP maksimal 10 MB.']);
        }
        $dimensions = @getimagesize($gambar->getTempName());
        if (!$dimensions || $dimensions[0] < 1 || $dimensions[1] < 1 || $dimensions[0] > 10000 || $dimensions[1] > 10000 || ($dimensions[0] * $dimensions[1]) > 40000000) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'pesan' => 'Dimensi gambar tidak valid atau terlalu besar.']);
        }

        $id = gmdate('YmdHis') . bin2hex(random_bytes(4));
        $relativePath = 'img/artikel/' . $id . '.webp';
        $outputPath = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $outputDir = dirname($outputPath);
        if (!is_dir($outputDir) && !@mkdir($outputDir, 0775, true) && !is_dir($outputDir)) {
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'pesan' => 'Folder gambar artikel tidak tersedia.']);
        }

        try {
            \Config\Services::image()
                ->withFile($gambar->getTempName())
                ->resize(2400, 2400, true, 'height')
                ->save($outputPath, 82);
            if (!is_file($outputPath) || filesize($outputPath) <= 0) {
                throw new \RuntimeException('Output WebP kosong.');
            }
            $this->gambarArtikelModel->insert(['id' => $id, 'url' => $relativePath]);
        } catch (\Throwable $e) {
            @unlink($outputPath);
            log_message('error', 'Article image upload failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'pesan' => 'Gambar gagal diproses.']);
        }

        return $this->response->setStatusCode(200)->setJSON([
            'success' => true,
            'url' => $relativePath
        ], false);
    }
    public function actionAddArticle()
    {
        try {
            $data = $this->articleInput();
            $data += [
                'id' => 'A' . date('YmdHis') . bin2hex(random_bytes(3)),
                'suka' => 0, 'bagikan' => 0, 'komen' => json_encode([]),
            ];
            if (!$this->artikelModel->insert($data)) throw new \RuntimeException('Artikel gagal disimpan.');
            $this->invalidatePublicSitemapCache();
            session()->setFlashdata('msg', 'Artikel berhasil ditambahkan');
        } catch (\Throwable $e) {
            log_message('error', 'Article create rejected: {message}', ['message' => $e->getMessage()]);
            session()->setFlashdata('msg', $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Artikel gagal disimpan. Periksa data dan coba lagi.');
        }
        return redirect()->to('/admin/article');
    }

    public function deleteArticle($id)
    {
        $this->artikelModel->where(['id' => $id])->delete();
        $this->invalidatePublicSitemapCache();
        session()->setFlashdata('msg', 'Artikel berhasil dihapus');
        return redirect()->to('/admin/article');
    }
    public function editArticle($id)
    {
        $artikel = $this->artikelModel->where(['id' => $id])->first();
        if (!$artikel) return redirect()->to('/admin/article')->with('msg', 'Artikel tidak ditemukan.');
        $galeri = $this->gambarArtikelModel->findAll();
        $tinymce_key = env('TINYMCE_KEY', 'DefaultValue');
        $data = [
            'title' => 'Edit Artikel',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'artikel' => $artikel,
            'galeri' => $galeri,
            'tinyMCE' => $tinymce_key
        ];
        return view('admin/editArtikel', $data);
    }
    public function actionEditArticle($id)
    {
        if (!$this->artikelModel->where('id', $id)->first()) return redirect()->to('/admin/article')->with('msg', 'Artikel tidak ditemukan.');
        try {
            if (!$this->artikelModel->where('id', $id)->set($this->articleInput((string) $id))->update()) throw new \RuntimeException('Update artikel gagal.');
            $this->invalidatePublicSitemapCache();
            session()->setFlashdata('msg', 'Artikel berhasil diedit');
        } catch (\Throwable $e) {
            log_message('error', 'Article update rejected: {message}', ['message' => $e->getMessage()]);
            session()->setFlashdata('msg', $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Artikel gagal diperbarui. Periksa data dan coba lagi.');
        }
        return redirect()->to('/admin/article');
    }

    public function homeLayout()
    {
        $gambarHeader = [
            'url1' => $this->gambarHeaderModel->where(['id' => 1])->first()['url'],
            'url2' => $this->gambarHeaderModel->where(['id' => 2])->first()['url'],
            'url3' => $this->gambarHeaderModel->where(['id' => 3])->first()['url'],
            'url4' => $this->gambarHeaderModel->where(['id' => 4])->first()['url'],
        ];
        $data = [
            'title' => 'Home Layout',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'msg' => session()->getFlashdata('msg'),
            'gambarHeader' => $gambarHeader,
            'homeAssetCatalog' => $this->homeAssetManager->catalog(),
            'homeAssetUrls' => $this->homeAssetManager->publicUrls(),
            'homeAssetRecords' => $this->homeAssetManager->records(),
        ];
        return view('admin/homeLayout', $data);
    }

    private function simpanFileHeaderSlider($image, int $id, string $device): ?string
    {
        if (!$image || !$image->isValid()) {
            return null;
        }

        if ($image->getSize() < 1 || $image->getSize() > 8_388_608) {
            log_message('warning', 'Slider upload rejected by source size limit for slot {slot}.', ['slot' => $id]);
            return null;
        }

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
        ];
        $mime = $image->getMimeType();
        $dimensions = @getimagesize($image->getTempName());
        if (!isset($allowedMimes[$mime]) || !is_array($dimensions)
            || !isset($allowedMimes[$dimensions['mime'] ?? ''])) {
            return null;
        }
        $width = (int) $dimensions[0];
        $height = (int) $dimensions[1];
        if ($width < 1 || $height < 1 || $width > 6000 || $height > 6000 || ($width * $height) > 25_000_000) {
            log_message('warning', 'Slider upload rejected by dimension limit for slot {slot}.', ['slot' => $id]);
            return null;
        }

        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'slider';
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            $this->sliderUploadStorageUnavailable = true;
            log_message('error', 'Home slider upload directory could not be created.');
            return null;
        }
        if (!is_writable($uploadDir)) {
            $this->sliderUploadStorageUnavailable = true;
            log_message('error', 'Home slider upload directory is not writable by the PHP worker.');
            return null;
        }

        $fileStem = 'header-' . $id . '-' . $device . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
        $optimizedFilename = $fileStem . '.webp';
        $optimizedPath = $uploadDir . DIRECTORY_SEPARATOR . $optimizedFilename;
        $maxWidth = $device === 'mobile' ? 1200 : 1920;
        $sourceBytes = @file_get_contents($image->getTempName());
        if (is_string($sourceBytes) && $sourceBytes !== '') {
            $optimizer = new \App\Services\ResponsiveImageOptimizer();
            foreach ([82, 76, 70, 64] as $quality) {
                $optimizedBytes = $optimizer->toWebp($sourceBytes, $maxWidth, $quality);
                if (is_string($optimizedBytes) && strlen($optimizedBytes) <= 900_000
                    && @file_put_contents($optimizedPath, $optimizedBytes, LOCK_EX) !== false) {
                    return 'uploads/slider/' . $optimizedFilename;
                }
            }
        }

        log_message('warning', 'Slider upload rejected because WebP optimization failed for slot {slot}.', ['slot' => $id]);

        return null;
    }

    public function actionHomeLayout()
    {
        $this->sliderUploadStorageUnavailable = false;

        $image1 = $this->request->getFile('image1');
        $image1hp = $this->request->getFile('image1-hp');
        $url1 = $this->request->getPost('url1');

        $image2 = $this->request->getFile('image2');
        $image2hp = $this->request->getFile('image2-hp');
        $url2 = $this->request->getPost('url2');

        $image3 = $this->request->getFile('image3');
        $image3hp = $this->request->getFile('image3-hp');
        $url3 = $this->request->getPost('url3');

        $image4 = $this->request->getFile('image4');
        $image4hp = $this->request->getFile('image4-hp');
        $url4 = $this->request->getPost('url4');

        $dataUpdate = [];
        if ($path = $this->simpanFileHeaderSlider($image1, 1, 'desktop')) $dataUpdate['foto'] = $path;
        if ($path = $this->simpanFileHeaderSlider($image1hp, 1, 'mobile')) $dataUpdate['foto_hp'] = $path;
        $dataUpdate['url'] = $url1 ? $url1 : null;
        $this->gambarHeaderModel->where(['id' => 1])->set($dataUpdate)->update();

        $dataUpdate = [];
        if ($path = $this->simpanFileHeaderSlider($image2, 2, 'desktop')) $dataUpdate['foto'] = $path;
        if ($path = $this->simpanFileHeaderSlider($image2hp, 2, 'mobile')) $dataUpdate['foto_hp'] = $path;
        $dataUpdate['url'] = $url2 ? $url2 : null;
        $this->gambarHeaderModel->where(['id' => 2])->set($dataUpdate)->update();

        $dataUpdate = [];
        if ($path = $this->simpanFileHeaderSlider($image3, 3, 'desktop')) $dataUpdate['foto'] = $path;
        if ($path = $this->simpanFileHeaderSlider($image3hp, 3, 'mobile')) $dataUpdate['foto_hp'] = $path;
        $dataUpdate['url'] = $url3 ? $url3 : null;
        $this->gambarHeaderModel->where(['id' => 3])->set($dataUpdate)->update();

        $dataUpdate = [];
        if ($path = $this->simpanFileHeaderSlider($image4, 4, 'desktop')) $dataUpdate['foto'] = $path;
        if ($path = $this->simpanFileHeaderSlider($image4hp, 4, 'mobile')) $dataUpdate['foto_hp'] = $path;
        $dataUpdate['url'] = $url4 ? $url4 : null;
        $this->gambarHeaderModel->where(['id' => 4])->set($dataUpdate)->update();

        $assetMessages = [];
        foreach ($this->homeAssetManager->catalog() as $filename => $label) {
            $field = 'home_asset_' . pathinfo($filename, PATHINFO_FILENAME);
            $file = $this->request->getFile($field);
            if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            try {
                $this->homeAssetManager->upload($filename, $file);
                $assetMessages[] = $label . ' tersimpan sebagai WebP.';
            } catch (\Throwable $error) {
                $assetMessages[] = $label . ' gagal: ' . $error->getMessage();
            }
        }

        (new \App\Services\CoordinatedPublicCache())->invalidate('ilena_home_slider_metadata_v1', 'home_slider');
        if ($this->sliderUploadStorageUnavailable) {
            array_unshift($assetMessages, 'Foto slider tidak tersimpan karena folder upload belum dapat ditulis. Foto lama tetap aktif.');
        }
        session()->setFlashdata('msg', $assetMessages
            ? 'Home layout diperbarui. ' . implode(' ', $assetMessages)
            : 'Home layout telah diperbarui.');
        return redirect()->to('/admin/homelayout');
    }

    public function suratJalan($id_midtrans)
    {
        $pemesanan = $this->pemesananModel->getPemesanan($id_midtrans);
        if (!$pemesanan) return redirect()->to('/admin/order/online')->with('msg', 'Pesanan tidak ditemukan.');
        $items = [];

        $pemesanan['items'] = json_decode($pemesanan['items'], true);
        $pemesanan['kurir'] = json_decode($pemesanan['kurir'], true);
        $pemesanan['data_mid'] = json_decode($pemesanan['data_mid'], true);
        foreach ($pemesanan['items'] as $ind_i => $item) {
            if ($item['name'] != 'Voucher' && $item['name'] != 'Biaya Admin' && $item['name'] != 'Biaya Ongkir' && $item['name'] != 'Flash Sale') {
                $varianItem = (string)($item['variant'] ?? '');
                if ($varianItem === '' && preg_match('/\(([^()]*)\)\s*$/',(string)$item['name'],$variantMatch)) $varianItem = $variantMatch[1];
                $produkCurr = $this->barangModel->getBarang($item['id']);
                $dimensi = json_decode($produkCurr['deskripsi'], true)['dimensi']['asli'];
                $pemesanan['items'][$ind_i]['name'] = $produkCurr['nama'] . ", " . $dimensi['panjang'] . "x" . $dimensi['lebar'] . "x" . $dimensi['tinggi'] . "<br>" . $varianItem;
                array_push($items, $item);
            }
        }
        $bulan = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
        $tsPemesanan = strtotime($pemesanan['data_mid']['transaction_time']);
        $data = [
            'title' => 'Surat Jalan',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'pemesanan'           => $pemesanan,
            'orderId' => $id_midtrans,
            'tanggal' => date("d", $tsPemesanan) . " " . $bulan[(int)date("m", $tsPemesanan) - 1] . " " . date("Y", $tsPemesanan),
            'items' => $items
        ];
        return view('gudang/suratJalan', $data);
    }

    public function markSuratJalanPrinted($id_midtrans)
    {
        $db = \Config\Database::connect();
        $db->transBegin();
        $order = $db->query('SELECT id, status, data_mid, status_print FROM pemesanan WHERE id_midtrans = ? FOR UPDATE', [$id_midtrans])->getRowArray();
        if (!$order) {
            $db->transRollback();
            return redirect()->to('/admin/order/online')->with('msg', 'Pesanan tidak ditemukan.');
        }
        $mid=json_decode($order['data_mid']??'{}',true)?:[];
        if (!in_array($order['status'],['Proses','Dikirim','Selesai'],true) || ($mid['_app_payment_effects_applied']??null)===false || $this->pemesananGudangModel->where('id_pesanan',$id_midtrans)->countAllResults()===0) {
            $db->transRollback(); return redirect()->back()->with('msg','Pesanan belum terbayar/teralokasi; status cetak tidak diubah.');
        }
        if (($order['status_print'] ?? '') === 'sudah print') {
            $db->transCommit();
            return redirect()->to('/admin/order/online')->with('msg', 'Surat jalan sudah ditandai tercetak.');
        }

        $this->pemesananModel->where('id', $order['id'])->set(['status_print' => 'sudah print'])->update();
        $this->kartuStokModel->where(['id_pesanan' => $id_midtrans, 'pending' => true])->set(['pending' => false])->update();
        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('/admin/order/online')->with('msg', 'Status cetak gagal diperbarui.');
        }
        $db->transCommit();
        return redirect()->to('/admin/order/online')->with('msg', 'Surat jalan ditandai sudah dicetak.');
    }

    public function suratInvoice($id_pesanan)
    {
        $pemesanan = $this->pemesananOfflineModel->getPemesanan($id_pesanan);

        // kalau belum ada tanggal invoice, balik ke list
        if (empty($pemesanan['tanggal_inv'])) {
            $seg = ($pemesanan['jenis'] === 'nf') ? 'nf' : 'sale';
            return redirect()->to('/admin/order/offline/' . $seg);
        }

        // ambil semua item (per pcs)
        $items = $this->pemesananOfflineItemModel
            ->select('pemesanan_offline_item.*')
            ->select('barang.nama')
            ->select('barang.deskripsi')
            ->select('barang.varian as barang_varian')
            ->join('barang', 'barang.id = pemesanan_offline_item.id_barang')
            ->where(['id_pesanan' => $id_pesanan])
            ->findAll();

        /**
         * =====================================================
         * GROUP ITEM:
         * - qty dihitung dari jumlah baris
         * - special_price = MAX (kalau ada 1 aja → SPECIAL PRICE)
         * =====================================================
         */
        $groupMap = [];

        foreach ($items as $i) {
            $key = $i['id_barang'] . '-' . $i['varian'];

            if (!isset($groupMap[$key])) {
                $dimensi = ['panjang'=>'-','lebar'=>'-','tinggi'=>'-'];
                $desc = json_decode($i['deskripsi'] ?? '', true);
                if (isset($desc['dimensi']['asli'])) {
                    $dimensi = $desc['dimensi']['asli'];
                }

                $groupMap[$key] = [
                    'id_barang'     => $i['id_barang'],
                    'varian'        => $i['varian'],
                    'nama'          => $i['nama'],
                    'barang_varian' => $i['barang_varian'],
                    'harga'         => (int)$i['harga'],
                    'dimensi'       => $dimensi,
                    'jumlah'        => 0,
                    'special_price' => (int)($i['special_price'] ?? 0),
                ];
            }

            // qty = jumlah baris
            $groupMap[$key]['jumlah']++;

            // ambil special_price TERBESAR
            $sp = (int)($i['special_price'] ?? 0);
            if ($sp > $groupMap[$key]['special_price']) {
                $groupMap[$key]['special_price'] = $sp;
            }
        }

        $itemsFiltered = array_values($groupMap);

        // generate id_baru (kode barang + id varian)
        foreach ($itemsFiltered as $idx => $i) {
            $varian = json_decode($i['barang_varian'] ?? '[]', true);
            $found  = array_values(array_filter($varian, function ($v) use ($i) {
                return ($v['nama'] ?? '') === $i['varian'];
            }));

            $idVar = $found[0]['id'] ?? '';
            $itemsFiltered[$idx]['id_baru'] = $i['id_barang'] . $idVar;
        }

        return view('admin/suratInvoice', [
            'title'              => 'Surat Invoice',
            'apikey_img_ilena'   => $this->apikey_img_ilena,
            'pemesanan'          => $pemesanan,
            'items'              => $itemsFiltered,
        ]);
    }

    public function suratInvoiceDP($id_pesanan)
    {
        $pemesanan = $this->pemesananOfflineModel->getPemesanan($id_pesanan);

        $items = $this->pemesananOfflineItemModel
            ->select('pemesanan_offline_item.*')
            ->select('barang.nama')
            ->select('barang.deskripsi')
            ->select('barang.varian as barang_varian')
            ->join('barang', 'barang.id = pemesanan_offline_item.id_barang')
            ->where(['id_pesanan' => $id_pesanan])
            ->findAll();

        // === GROUP ITEM (SAMA PERSIS DENGAN suratInvoice) ===
        $groupMap = [];

        foreach ($items as $i) {
            $key = $i['id_barang'] . '-' . $i['varian'];

            if (!isset($groupMap[$key])) {
                $dimensi = ['panjang'=>'-','lebar'=>'-','tinggi'=>'-'];
                $desc = json_decode($i['deskripsi'] ?? '', true);
                if (isset($desc['dimensi']['asli'])) {
                    $dimensi = $desc['dimensi']['asli'];
                }

                $groupMap[$key] = [
                    'id_barang'     => $i['id_barang'],
                    'varian'        => $i['varian'],
                    'nama'          => $i['nama'],
                    'barang_varian' => $i['barang_varian'],
                    'harga'         => (int)$i['harga'],
                    'dimensi'       => $dimensi,
                    'jumlah'        => 0,
                    'special_price' => (int)($i['special_price'] ?? 0),
                ];
            }

            $groupMap[$key]['jumlah']++;

            $sp = (int)($i['special_price'] ?? 0);
            if ($sp > $groupMap[$key]['special_price']) {
                $groupMap[$key]['special_price'] = $sp;
            }
        }

        $itemsFiltered = array_values($groupMap);

        foreach ($itemsFiltered as $idx => $i) {
            $varian = json_decode($i['barang_varian'] ?? '[]', true);
            $found  = array_values(array_filter($varian, function ($v) use ($i) {
                return ($v['nama'] ?? '') === $i['varian'];
            }));

            $idVar = $found[0]['id'] ?? '';
            $itemsFiltered[$idx]['id_baru'] = $i['id_barang'] . $idVar;
        }

        return view('admin/suratInvoice', [
            'title'              => 'Surat Invoice DP',
            'apikey_img_ilena'   => $this->apikey_img_ilena,
            'pemesanan'          => $pemesanan,
            'items'              => $itemsFiltered,
        ]);
    }


    public function suratOffline($sjOffline)
    {
        $pemesanan = $this->pemesananOfflineModel->getPemesanan($sjOffline);
        $items = $this->pemesananOfflineItemModel
            ->select('pemesanan_offline_item.*')
            ->select('barang.nama')
            ->select('barang.deskripsi')
            ->select('barang.varian as barang_varian') // <-- TAMBAH INI
            ->join('barang', 'barang.id = pemesanan_offline_item.id_barang')
            ->where(['id_pesanan' => $sjOffline])
            ->findAll();
        $filter = [];
        $itemsFiltered = [];
        $counterJumlah = [];
        foreach ($items as $i) {
            if (!in_array($i['id_barang'] . '-' . $i['varian'], $filter)) {
                array_push($filter, $i['id_barang'] . '-' . $i['varian']);
                array_push($counterJumlah, 1);
            } else {
                $counterJumlah[count($counterJumlah) - 1] += 1;
            }
        }
        $filter = [];
        foreach ($items as $i) {
            if (!in_array($i['id_barang'] . '-' . $i['varian'], $filter)) {
                array_push($itemsFiltered, array_merge($i, [
                    'dimensi' => json_decode($i['deskripsi'], true)['dimensi']['asli'],
                    'jumlah'  => $counterJumlah[count($itemsFiltered)]
                ]));
                array_push($filter, $i['id_barang'] . '-' . $i['varian']);
            }
        }
        foreach ($itemsFiltered as $ind_i => $i) {
            $listVar = json_decode($i['barang_varian'] ?? '[]', true);
            $match   = null;
            foreach ($listVar as $v) {
                if (($v['nama'] ?? '') === ($i['varian'] ?? '')) { $match = $v; break; }
            }
            $itemsFiltered[$ind_i]['id_baru'] = isset($match['id'])
                ? ($i['id_barang'] . $match['id'])
                : $i['id_barang']; // fallback kalau struktur varian tak punya 'id'
            // optional rapikan:
            // unset($itemsFiltered[$ind_i]['barang_varian']);
        }
        // ===== Ambil SJ terakhir untuk pesanan ini (agar nomor tidak DRAFT) =====
        $sj = $this->suratJalanModel
            ->where('id_pesanan', $sjOffline)
            ->orderBy('id', 'DESC')
            ->first();

        // Kalau belum ada SJ sama sekali, buatkan 1 SJ otomatis
        if (!$sj) {
            $nowDb = date('Y-m-d H:i:s', strtotime('+7 hours'));
            $jenisDb = $this->normalizeJenis($pemesanan['jenis'] ?? 'sp');
            
            // Detect SP from id_pesanan prefix (e.g., 'SP00000002')
            $isSP = ($jenisDb === 'sp') || (stripos($sjOffline, 'SP') === 0);

            // Use appropriate number generator based on order type
            if ($jenisDb === 'nf') {
                $noSj = $this->generateSjNumberGlobalNF($nowDb);
            } elseif ($isSP) {
                $noSj = $this->generateSpNumberGlobal($nowDb);
            } else {
                $noSj = $this->generateSjNumberGlobal($nowDb);
            }

            $this->suratJalanModel->insert([
                'id_pesanan'   => $sjOffline,
                'no_sj'        => $noSj,
                'tanggal'      => $nowDb,
                'status'       => 'final',
                'finalized_at' => $nowDb,
            ]);

            $sj = $this->suratJalanModel
                ->where('id_pesanan', $sjOffline)
                ->orderBy('id', 'DESC')
                ->first();
        }


        $data = [
            'title' => 'Surat Jalan Offline',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'pemesanan' => $pemesanan,
            'items' => $itemsFiltered,
            'sj' => $sj,
        ];
        return view('admin/suratOffline', $data);
    }

    public function suratKoreksi($id_Koreksi)
    {
        $pemesanan = $this->pemesananOfflineModel->getPemesanan($id_Koreksi);
        $items = $this->pemesananOfflineItemModel
            ->select('pemesanan_offline_item.*')
            ->select('barang.nama')
            ->select('barang.deskripsi')
            ->join('barang', 'barang.id = pemesanan_offline_item.id_barang')
            ->where(['id_pesanan' => $id_Koreksi])
            ->findAll();

        $grouped = [];
        foreach ($items as $item) {
            $key = $item['id_barang'] . '|' . $item['varian'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'id_pesanan' => $item['id_pesanan'], // ambil yang pertama ditemukan
                    'id_barang' => $item['id_barang'],
                    'harga' => $item['harga'],
                    'id_return' => $item['id_return'],
                    'nama' => $item['nama'],
                    'dimensi' => json_decode($item['deskripsi'], true)['dimensi']['asli'],
                    'varian' => $item['varian'],
                    'jumlah' => 0,
                ];
            }

            $grouped[$key]['jumlah']++;
        }

        $itemsFilter = array_values($grouped);

        $data = [
            'title' => 'Surat Koreksi',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'pemesanan' => $pemesanan,
            'items' => $itemsFilter,
            'id_koreksi' => $id_Koreksi,
        ];
        return view('admin/suratKoreksi', $data);
    }


    public function changePic()
    {
        $barangLama = $this->barangModel
            ->select('id')
            ->select('nama')
            ->select('deskripsi')
            ->findAll();
        foreach ($barangLama as $ind_b => $b) {
            $deskripsi = json_decode($b['deskripsi'] ?? '[]', true) ?: [];
            $barangLama[$ind_b]['dimensi'] = $deskripsi['dimensi']['asli'] ?? ['panjang' => '-'];
            $barangLama[$ind_b]['deskripsi'] = '';
        }
        $data = [
            'title' => 'Ganti Gambar',
            'apikey_img_ilena' => $this->apikey_img_ilena,
            'barang' => $barangLama,
            'barangJson' => json_encode($barangLama)
        ];
        return view('admin/gantiGambar', $data);
    }
    public function seoCheck($id)
    {
        $artikel = $this->artikelModel->getArtikel($id);

        if (!$artikel) {
            return 'Artikel tidak ditemukan';
        }

        $seoTitleMeta = checkTitleMeta($artikel['judul'], $artikel['deskripsi']);
        $seoKeywordDensity = checkKeywordDensity($artikel['isi'], $artikel['keywords']);
        $seoImages = checkImageAltTags($artikel['isi']);
        $seoLinks = checkInternalExternalLinks($artikel['isi'], base_url());
        $seoHeadings = checkHeadingStructure($artikel['isi']);
        $seoReadability = readabilityScore($artikel['isi']);

        return view('seo_check', [
            'artikel' => $artikel,
            'seoTitleMeta' => $seoTitleMeta,
            'seoKeywordDensity' => $seoKeywordDensity,
            'seoImages' => $seoImages,
            'seoLinks' => $seoLinks,
            'seoHeadings' => $seoHeadings,
            'seoReadability' => $seoReadability,
        ]);
    }

    // ========== VOUCHER ==========
    public function bundles()
    {
        if (!(new \App\Services\AdminRbacService())->hasPermission(session()->get('email'), 'products')) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }
        $db = db_connect();
        if (!$db->tableExists('product_bundles') || !$db->tableExists('product_bundle_items')) {
            return redirect()->to('/admin/product')->with('error', 'Jalankan migrasi paket furniture terlebih dahulu.');
        }

        $bundles = $db->table('product_bundles')->orderBy('id', 'DESC')->get()->getResultArray();
        $itemsByBundle = [];
        if ($bundles !== []) {
            foreach ($db->table('product_bundle_items')->whereIn('bundle_id', array_column($bundles, 'id'))->orderBy('id')->get()->getResultArray() as $item) {
                $itemsByBundle[(int) $item['bundle_id']][] = $item;
            }
        }
        $products = $this->barangModel->where('active', '1')->orderBy('nama', 'ASC')->findAll();
        foreach ($products as &$product) {
            $variants = json_decode((string) ($product['varian'] ?? '[]'), true);
            $product['varian'] = is_array($variants) ? $variants : [];
        }
        unset($product);

        return view('admin/bundles', [
            'title' => 'Paket Furniture',
            'bundles' => $bundles,
            'itemsByBundle' => $itemsByBundle,
            'products' => $products,
        ]);
    }

    public function saveBundle($bundleId = null)
    {
        if (!(new \App\Services\AdminRbacService())->hasPermission(session()->get('email'), 'products')) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }
        $db = db_connect();
        if (!$db->tableExists('product_bundles') || !$db->tableExists('product_bundle_items')) {
            return redirect()->to('/admin/bundles')->with('error', 'Jalankan migrasi paket furniture terlebih dahulu.');
        }

        $post = $this->request->getPost();
        $name = trim((string) ($post['name'] ?? ''));
        $slug = strtolower(trim((string) ($post['slug'] ?? '')));
        if ($slug === '') $slug = url_title($name, '-', true);
        $nameEn = trim((string) ($post['name_en'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $descriptionEn = trim((string) ($post['description_en'] ?? ''));
        $discountRaw = $post['discount_percent'] ?? null;
        $discountText = is_scalar($discountRaw) ? trim((string) $discountRaw) : '';
        $discountValid = preg_match('/\A\d{1,2}(?:\.\d{1,2})?\z/', $discountText) === 1
            && is_numeric($discountText) && (float) $discountText < 100;
        $itemsInput = $post['items'] ?? [];
        $window = $this->validateBundleWindow((string) ($post['starts_at'] ?? ''), (string) ($post['ends_at'] ?? ''));

        if ($name === '' || mb_strlen($name) > 180 || mb_strlen($nameEn) > 180
            || !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug) || strlen($slug) > 100
            || !$discountValid || !is_finite((float) $discountText) || (float) $discountText < 0
            || !is_array($itemsInput) || count($itemsInput) < 2 || count($itemsInput) > 20 || $window === null
        ) {
            return redirect()->to('/admin/bundles')->withInput()->with('error', 'Periksa nama, slug, diskon di bawah 100%, jadwal, dan isi paket (2–20 komponen).');
        }

        $normalized = [];
        foreach ($itemsInput as $raw) {
            if (!is_array($raw)) continue;
            $pair = explode('|', (string) ($raw['product_variant'] ?? ''), 2);
            $productId = trim((string) ($pair[0] ?? ''));
            $variantName = trim((string) ($pair[1] ?? ''));
            $quantity = filter_var($raw['quantity'] ?? null, FILTER_VALIDATE_INT);
            if (!preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $productId) || $variantName === '' || mb_strlen($variantName) > 100
                || $quantity === false || $quantity < 1 || $quantity > 100
            ) {
                return redirect()->to('/admin/bundles')->withInput()->with('error', 'Satu atau lebih komponen paket tidak valid.');
            }
            $key = $productId . "\0" . mb_strtolower($variantName);
            if (isset($normalized[$key])) return redirect()->to('/admin/bundles')->withInput()->with('error', 'Produk dan varian yang sama tidak boleh dimasukkan dua kali.');
            $normalized[$key] = ['product_id' => $productId, 'variant_name' => $variantName, 'quantity' => (int) $quantity];
        }
        $normalized = array_values($normalized);
        if (count($normalized) < 2) return redirect()->to('/admin/bundles')->withInput()->with('error', 'Paket harus berisi minimal dua komponen berbeda.');

        $products = $this->barangModel->getActiveProductsByIds(array_column($normalized, 'product_id'));
        foreach ($normalized as $component) {
            $product = $products[$component['product_id']] ?? null;
            if (!$product) return redirect()->to('/admin/bundles')->withInput()->with('error', 'Semua komponen harus merupakan produk aktif.');
            $variants = json_decode((string) ($product['varian'] ?? '[]'), true) ?: [];
            $found = false;
            foreach ($variants as $variant) {
                if (is_array($variant) && strcasecmp(trim((string) ($variant['nama'] ?? '')), $component['variant_name']) === 0) {
                    $found = (int) ($variant['stok'] ?? 0) > 0;
                    break;
                }
            }
            if (!$found) return redirect()->to('/admin/bundles')->withInput()->with('error', 'Varian paket tidak ditemukan atau stok awalnya nol.');
        }

        $id = $bundleId === null ? 0 : (int) $bundleId;
        $existing = $id > 0 ? $db->table('product_bundles')->where('id', $id)->get()->getRowArray() : null;
        if ($id > 0 && !$existing) return redirect()->to('/admin/bundles')->with('error', 'Paket tidak ditemukan.');
        $duplicateSlug = $db->table('product_bundles')->where('slug', $slug)->where('id !=', $id)->countAllResults();
        if ($duplicateSlug > 0) return redirect()->to('/admin/bundles')->withInput()->with('error', 'Slug paket sudah digunakan.');

        $now = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        $payload = [
            'slug' => $slug, 'name' => $name, 'name_en' => $nameEn ?: null,
            'description' => $description ?: null, 'description_en' => $descriptionEn ?: null,
            'discount_percent' => (float) $discountText, 'active' => !empty($post['active']) ? 1 : 0,
            'starts_at' => $window['start'], 'ends_at' => $window['end'], 'updated_at' => $now,
        ];

        $db->transBegin();
        try {
            if ($existing) {
                $db->table('product_bundles')->where('id', $id)->update($payload);
            } else {
                $payload['created_at'] = $now;
                $db->table('product_bundles')->insert($payload);
                $id = (int) $db->insertID();
            }
            $db->table('product_bundle_items')->where('bundle_id', $id)->delete();
            foreach ($normalized as $component) {
                $component['bundle_id'] = $id;
                $db->table('product_bundle_items')->insert($component);
            }
            if (!$db->transStatus()) throw new \RuntimeException('Bundle transaction failed.');
            $db->transCommit();
        } catch (\Throwable $error) {
            $db->transRollback();
            log_message('error', 'Bundle save failed: {type}', ['type' => get_class($error)]);
            return redirect()->to('/admin/bundles')->withInput()->with('error', 'Paket tidak tersimpan. Perubahan dibatalkan.');
        }

        return redirect()->to('/admin/bundles')->with('success', 'Paket furniture berhasil disimpan.');
    }

    private function validateBundleWindow(string $startRaw, string $endRaw): ?array
    {
        $parse = static function (string $value): \DateTimeImmutable|false|null {
            if (trim($value) === '') return null;
            $value = trim($value);
            if (!preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/', $value)) return false;
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new \DateTimeZone('Asia/Jakarta'));
            $errors = \DateTimeImmutable::getLastErrors();
            if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) return false;
            return $date->format('Y-m-d\TH:i') === $value ? $date : false;
        };
        $start = $parse($startRaw);
        $end = $parse($endRaw);
        if ($startRaw !== '' && !$start || $endRaw !== '' && !$end) return null;
        if ($start && $end && $end <= $start) return null;
        return [
            'start' => $start?->format('Y-m-d H:i:s'),
            'end' => $end?->format('Y-m-d H:i:s'),
        ];
    }

    public function voucher()
    {
        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $builder = $this->voucherModel->orderBy('id','DESC');
        if ($q) {
            $builder->groupStart()
                ->like('kode', $q)
                ->orLike('nama', $q)
                ->groupEnd();
        }
        $data = [
            'title'   => 'Kelola Voucher',
            'voucher' => $builder->findAll(),
        ];
        return view('admin/voucher', $data);
    }

    public function actionAddVoucher()
    {
        try {
            $data = $this->voucherPayloadFromRequest();
            $this->voucherModel->insert($data);
        } catch (\InvalidArgumentException $e) {
            return redirect()->to('/admin/voucher')->with('msg', 'Gagal: ' . $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Voucher create failed: {error}', ['error' => $e->getMessage()]);
            return redirect()->to('/admin/voucher')->with('msg', 'Gagal menyimpan voucher. Periksa kode dan data yang diisi.');
        }
        return redirect()->to('/admin/voucher')->with('msg', 'Voucher berhasil ditambahkan!');
    }

    /** Build a validated payload shared by voucher create and edit. */
    private function voucherPayloadFromRequest(?array $existing = null): array
    {
        $code = strtoupper(trim((string) $this->request->getPost('kode')));
        if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{2,39}$/', $code)) {
            throw new \InvalidArgumentException('Kode harus 3–40 karakter: huruf, angka, tanda hubung, atau garis bawah.');
        }
        $duplicate = $this->voucherModel->where('kode', $code)->first();
        if ($duplicate && (int) ($duplicate['id'] ?? 0) !== (int) ($existing['id'] ?? 0)) {
            throw new \InvalidArgumentException('Kode voucher sudah digunakan.');
        }

        $name = trim((string) $this->request->getPost('nama'));
        if ($name === '') throw new \InvalidArgumentException('Nama voucher wajib diisi.');

        $type = (string) $this->request->getPost('tipe');
        if (!in_array($type, ['persen', 'nominal'], true)) throw new \InvalidArgumentException('Jenis potongan tidak valid.');
        $scope = trim((string) $this->request->getPost('cakupan'));
        if ($scope === '') $scope = 'produk';
        if (!in_array($scope, ['produk', 'pengiriman'], true)) throw new \InvalidArgumentException('Berlaku untuk harus produk atau ongkir.');
        $valueRaw = $this->request->getPost('nilai');
        if ($valueRaw === null || !is_numeric($valueRaw)) throw new \InvalidArgumentException('Nilai voucher harus berupa angka.');
        $value = (int) $valueRaw;
        if ($value < 1 || ($type === 'persen' && $value > 100)) {
            throw new \InvalidArgumentException($type === 'persen' ? 'Persentase harus antara 1–100%.' : 'Nominal potongan harus lebih dari 0.');
        }

        $minimum = filter_var($this->request->getPost('minimal_belanja') ?: 0, FILTER_VALIDATE_INT);
        $maximum = filter_var($this->request->getPost('max_pakai') ?: 0, FILTER_VALIDATE_INT);
        if ($minimum === false || $minimum < 0) throw new \InvalidArgumentException('Minimal belanja tidak boleh negatif.');
        if ($maximum === false || $maximum < 0) throw new \InvalidArgumentException('Batas pemakaian tidak boleh negatif.');

        $target = (string) $this->request->getPost('target');
        if (!in_array($target, ['semua', 'baru', 'lama', 'spesifik'], true)) throw new \InvalidArgumentException('Target pengguna tidak valid.');
        $start = trim((string) $this->request->getPost('mulai'));
        $end = trim((string) $this->request->getPost('berakhir'));
        foreach (['mulai' => $start, 'berakhir' => $end] as $label => $date) {
            if ($date !== '') {
                $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                $dateErrors = \DateTimeImmutable::getLastErrors();
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                    || !$parsed
                    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                    || $parsed->format('Y-m-d') !== $date) {
                    throw new \InvalidArgumentException('Tanggal ' . $label . ' tidak valid.');
                }
            }
        }
        if ($start !== '' && $end !== '' && $end < $start) {
            throw new \InvalidArgumentException('Tanggal berakhir harus sama dengan atau sesudah tanggal mulai.');
        }

        $listEmail = (string) ($existing['list_email'] ?? '[]');
        if ($target === 'spesifik') {
            $emails = preg_split('/[,;\s]+/', strtolower(trim((string) $this->request->getPost('list_email'))), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($emails as $email) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Daftar email spesifik berisi alamat yang tidak valid: ' . $email);
            }
            $historical = json_decode($listEmail, true);
            if (is_array($historical)) $emails = array_merge($emails, array_map('strtolower', $historical));
            foreach ($emails as $email) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Daftar email tersimpan mengandung alamat tidak valid.');
            }
            $emails = array_values(array_unique($emails));
            if ($emails === []) throw new \InvalidArgumentException('Masukkan minimal satu email untuk target spesifik.');
            $listEmail = json_encode($emails, JSON_UNESCAPED_SLASHES);
        }

        return [
            'kode' => $code,
            'nama' => $name,
            'deskripsi' => trim((string) $this->request->getPost('deskripsi')),
            'cakupan' => $scope,
            'tipe' => $type,
            'nilai' => $value,
            'satuan' => $type === 'persen' ? 'persen' : 'rupiah',
            'nominal' => $value,
            'minimal_belanja' => $minimum,
            'max_pakai' => $maximum,
            'mulai' => $start !== '' ? $start : null,
            'berakhir' => $end !== '' ? $end : null,
            'target' => $target,
            'auto_apply' => $this->request->getPost('auto_apply') ? 1 : 0,
            'sekali_pakai_per_user' => $this->request->getPost('sekali_pakai_per_user') ? 1 : 0,
            'aktif' => $this->request->getPost('aktif') ? 1 : 0,
            'list_email' => $listEmail,
        ];
    }

    public function deleteVoucher($id)
    {
        $id = (int) $id;
        $voucher = $id > 0 ? $this->voucherModel->find($id) : null;
        if (!$voucher) {
            return redirect()->to('/admin/voucher')->with('msg', 'Gagal: voucher tidak ditemukan atau sudah dihapus.');
        }

        $db = \Config\Database::connect();
        try {
            // Keep order/payment reservations intact while checkout is in flight.
            if ($db->tableExists('ilena_voucher_reservations')) {
                $activeReservations = $db->table('ilena_voucher_reservations')
                    ->where('voucher_id', $id)
                    ->where('status', 'reserved')
                    ->where('expires_at >', date('Y-m-d H:i:s'))
                    ->countAllResults();
                if ($activeReservations > 0) {
                    return redirect()->to('/admin/voucher')->with('msg', 'Gagal: voucher sedang dipakai pada checkout yang belum selesai. Nonaktifkan dahulu, lalu hapus setelah reservasi berakhir.');
                }
            }

            $db->transBegin();
            $this->voucherModel->delete($id);
            if ($this->voucherModel->find($id) !== null || !$db->transStatus()) {
                throw new \RuntimeException('Baris voucher masih tersimpan setelah perintah hapus.');
            }
            $db->transCommit();
            return redirect()->to('/admin/voucher')->with('msg', 'Voucher berhasil dihapus. Riwayat pemakaian sebelumnya tetap disimpan.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Voucher delete failed for {id}: {error}', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->to('/admin/voucher')->with('msg', 'Gagal menghapus voucher. Data pemakaian atau transaksi terkait tetap dipertahankan; periksa log server untuk detailnya.');
        }
    }

    // Edit dari modal (POST /admin/voucher/edit/{id})
    public function editVoucher($id)
    {
        if (!$this->request->is('post')) {
            return redirect()->to('/admin/voucher')->with('msg', 'Buka voucher lewat tombol Edit di daftar.');
        }
        $row = $this->voucherModel->find((int)$id);
        if (!$row) {
            return redirect()->to('/admin/voucher')->with('msg', 'Voucher tidak ditemukan.');
        }
        try {
            $this->voucherModel->update((int) $id, $this->voucherPayloadFromRequest($row));
        } catch (\InvalidArgumentException $e) {
            return redirect()->to('/admin/voucher')->with('msg', 'Gagal: ' . $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Voucher edit failed for {id}: {error}', ['id' => (int) $id, 'error' => $e->getMessage()]);
            return redirect()->to('/admin/voucher')->with('msg', 'Gagal memperbarui voucher. Periksa kode dan data yang diisi.');
        }
        return redirect()->to('/admin/voucher')->with('msg', 'Voucher berhasil diperbarui!');
    }

    // Toggle via AJAX (POST /admin/voucher/toggle/{id})
    public function toggleVoucher($id)
    {
        if (!$this->request->is('post')) {
            return $this->response->setStatusCode(405)->setJSON(['success'=>false,'message'=>'Method not allowed']);
        }

        $row = $this->voucherModel->find((int)$id);
        if (!$row) {
            return $this->response->setStatusCode(404)->setJSON(['success'=>false,'message'=>'Voucher tidak ditemukan']);
        }

        $aktifReq = $this->request->getPost('aktif');
        $new = ($aktifReq === null) ? (int)!((int)($row['aktif'] ?? 0))
                                    : ((int)$aktifReq ? 1 : 0);

        if ((int)$row['aktif'] === $new) {
            return $this->response->setJSON(['success'=>true,'message'=>'Tidak ada perubahan','data'=>['aktif'=>$new], 'csrfHash'=>csrf_hash()]);
        }

        $ok = $this->voucherModel->update((int)$id, ['aktif' => $new]);
        return $this->response->setJSON([
            'success' => (bool)$ok,
            'message' => $ok ? 'Berhasil mengubah status.' : 'Gagal mengubah status.',
            'data'    => ['aktif' => $new],
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function voucherUsage()
    {
        $db = \Config\Database::connect();

        $builder = $db->table('voucher_usage vu')
            ->select('vu.id, vu.kode_voucher, vu.email, vu.used_at, v.nama as nama_voucher')
            ->join('voucher v', 'v.kode = vu.kode_voucher', 'left')
            ->orderBy('vu.id', 'DESC');

        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        if ($q) {
            $builder->groupStart()
                ->like('vu.kode_voucher', $q)
                ->orLike('vu.email', $q)
                ->orLike('v.nama', $q)
                ->groupEnd();
        }

        $total = (int) $builder->countAllResults(false);
        $perPage = 50;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, (int) $this->request->getGet('page')));
        $rows = $builder->get($perPage, ($page - 1) * $perPage)->getResultArray();

        return view('admin/voucher_usage', [
            'title' => 'Pemakaian Voucher',
            'rows'  => $rows,
            'q'     => $q,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }

    public function deleteVoucherUsage($id)
    {
        $this->voucherUsageModel->delete((int)$id);
        return redirect()->to('/admin/voucher/usage')->with('msg','Log penggunaan dihapus.');
    }


    


    // NOTE: orderOffline method is now defined in OrderOfflineTrait
    // NOTE: Duplicate methods removed (orderOfflineUpdate, getItemsOffline)

    // NOTE: Duplicate methods removed (orderOfflineAdd, generateAlamat)

    // NOTE: Duplicate method removed (actionAddOrderOffline)

    // NOTE: Duplicate methods removed (actionBuatDP, actionKoreksiSP)

    // NOTE: Duplicate methods removed (actionBuatInvoice, benerinSurat, actionAccOrderOffline, orderOfflineFinalize)

    // =========================================================
    // ======================== INTERIOR ========================
    // (sama seperti code kamu terakhir)
    // =========================================================

    // NOTE: Duplicate methods removed (projectInteriorAdd, actionProjectInteriorAdd, projectInteriorDetail, projectInteriorSjDraft)



    public function projectInteriorPaymentInvoice(string $kodeProject, int $paymentId)
    {
        $project = $this->projectInteriorModel
            ->where('kode_project', $kodeProject)
            ->first();

        if (!$project) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                "Project interior dengan kode {$kodeProject} tidak ditemukan."
            );
        }

        $payment = $this->projectInteriorPaymentModel
            ->where('project_id', $project['id'])
            ->where('id', $paymentId)
            ->first();

        if (!$payment) {
            return redirect()
                ->to(site_url('admin/project-interior/' . $kodeProject))
                ->with('msg', 'Pembayaran tidak ditemukan untuk project ini.');
        }

        $historyBefore = $this->projectInteriorPaymentModel
            ->where('project_id', $project['id'])
            ->where('id <', $payment['id'])
            ->orderBy('tanggal', 'ASC')
            ->findAll();

        $db = \Config\Database::connect();
        $offline = $db->table('pemesanan_offline')
            ->where('id_pesanan', $project['kode_sj'])
            ->whereIn('jenis', ['sale', 'nf'])
            ->get()->getRowArray();

if (!$offline) {
            return redirect()
                ->to(site_url('admin/project-interior/' . $kodeProject))
                ->with('msg', 'Data pemesanan offline untuk dokumen utama tidak ditemukan.');
        }

        // hitung nomor display
        $rawId      = (string)($offline['id_pesanan'] ?? $project['kode_sj']);
        $jenisLower = strtolower(trim($offline['jenis'] ?? ''));
        $nomorDisplayBase = '';

        if (preg_match('/^NF(\d+)$/i', $rawId, $m)) {
            $digits = $m[1];
            $last5  = substr($digits, -5);
            $nomorDisplayBase = 'NF' . str_pad($last5, 5, '0', STR_PAD_LEFT);
        } else {
            $nomorBase = substr($rawId, 5);

            if ($jenisLower === 'nf') {
                if (preg_match('/(\d+)/', $nomorBase, $m2)) {
                    $digits2 = $m2[1];
                    $last5   = substr($digits2, -5);
                    $nomorDisplayBase = 'NF' . str_pad($last5, 5, '0', STR_PAD_LEFT);
                } else {
                    $nomorDisplayBase = 'NF' . $nomorBase;
                }
            } else {
                $nomorDisplayBase = $nomorBase;
            }
        }

        $totalPaidUntilThis = 0;
        foreach ($historyBefore as $h) $totalPaidUntilThis += (int)($h['nominal'] ?? 0);
        $totalPaidUntilThis += (int)($payment['nominal'] ?? 0);

        $nilaiKontrakTotal = (int)($project['nilai_kontrak'] ?? 0);
        $nominalPembayaran = (int)($payment['nominal'] ?? 0);

        $pemesanan = [
            'id_pesanan'        => $project['kode_sj'],
            'jenis'             => $offline['jenis'] ?? 'sale',
            'status'            => 'payment',
            'down_payment'      => 0,
            'total_akhir'       => $nilaiKontrakTotal,
            'tanggal'           => $payment['tanggal'] ?? date('Y-m-d'),
            'tanggal_inv'       => $payment['tanggal'] ?? date('Y-m-d'),
            'nama_npwp'         => $offline['nama_npwp'] ?: ($offline['nama'] ?? ($project['nama_project'] ?? '-')),
            'nohp'              => $offline['nohp'] ?? '',
            'alamat_tagihan'    => $offline['alamat_tagihan'] ?: ($offline['alamat_pengiriman'] ?? ''),
            'alamat_pengiriman' => $offline['alamat_pengiriman'] ?? '',
            'npwp'              => $offline['npwp'] ?? null,
            'po'                => $offline['po'] ?? null,
            'keterangan'        => trim((($offline['keterangan'] ?? '') ? $offline['keterangan'] . ' | ' : '') .
                'Pembayaran: ' . strtoupper($payment['jenis']) . ' ' . number_format($nominalPembayaran, 0, ',', '.')),
        ];

        $items = [];
        $payment['no_invoice'] = $nomorDisplayBase;

        return view('admin/suratInvoice', [
            'title'               => 'Invoice Pembayaran Project Interior',
            'pemesanan'           => $pemesanan,
            'items'               => $items,
            'project'             => $project,
            'is_payment_invoice'  => true,
            'payment'             => $payment,
            'history_before'      => $historyBefore,
            'total_paid_until'    => $totalPaidUntilThis,
        ]);
    }

    // NOTE: Duplicate method removed (actionProjectInteriorAddPayment)
public function projectInteriorCreateInvoice(string $kodeProject)
    {
        $project = $this->projectInteriorModel
            ->where('kode_project', $kodeProject)
            ->first();

        if (!$project) {
            throw PageNotFoundException::forPageNotFound(
                "Project interior dengan kode {$kodeProject} tidak ditemukan."
            );
        }

        if (($project['status'] ?? '') !== 'lunas') {
            return redirect()
                ->to(site_url('admin/project-interior/' . $kodeProject))
                ->with('msg', 'Project belum LUNAS, invoice belum bisa dibuat.');
        }

        // data offline reserved (untuk alamat/npwp/dll)
        $db = \Config\Database::connect();
        $offline = $db->table('pemesanan_offline')
            ->where('id_pesanan', $project['kode_sj'])
            ->whereIn('jenis', ['sale', 'nf'])
            ->get()->getRowArray();

if (!$offline) {
            return redirect()
                ->to(site_url('admin/project-interior/' . $kodeProject))
                ->with('msg', 'Data pemesanan offline (reserved) untuk dokumen utama tidak ditemukan.');
        }

        $projectId = (int)($project['id'] ?? 0);

        // ambil item multi
        $piItems = $this->projectInteriorItemModel
            ->where('project_id', $projectId)
            ->orderBy('id', 'ASC')
            ->findAll();

        // nilai kontrak = grand_total (incl PPN)
        $nilaiKontrakTotal = (int)($project['nilai_kontrak'] ?? 0);
        if ($nilaiKontrakTotal <= 0) {
            $nilaiKontrakTotal = (int)($project['grand_total'] ?? 0);
        }

        $subtotalDpp = (int)($project['subtotal_dpp'] ?? 0);
        $totalPpn    = (int)($project['total_ppn'] ?? 0);

        // fallback hitung kalau field kosong
        if ($subtotalDpp <= 0 && is_array($piItems)) {
            $subtotalDpp = 0;
            foreach ($piItems as $it) $subtotalDpp += (int)($it['subtotal'] ?? ((int)($it['harga_satuan'] ?? 0) * (int)($it['qty'] ?? 0)));
        }
        if ($totalPpn < 0) $totalPpn = 0;

        // tanggal invoice harus mengikuti tanggal SJ TERAKHIR yang sudah PRINTED/FINAL
        $tanggalSjLast = null;
        $sjLast = $this->suratJalanModel
            ->where('id_pesanan', (string)$project['kode_sj'])
            ->whereIn('status', ['final', 'printed'])
            ->orderBy('tanggal', 'DESC')
            ->first();

        if ($sjLast && !empty($sjLast['tanggal'])) {
            $tanggalSjLast = $sjLast['tanggal'];
        }

        $tanggalSj  = $tanggalSjLast ?? ($offline['tanggal'] ?? date('Y-m-d'));
        $tanggalInv = $tanggalSjLast ?? ($offline['tanggal_inv'] ?? $tanggalSj);

        // build items untuk suratInvoice view
        $items = [];
        foreach (($piItems ?? []) as $it) {
            $qty = (int)($it['qty'] ?? 0);
            if ($qty <= 0) continue;

            $items[] = [
                'id_baru'       => strtoupper((string)($it['kode_barang'] ?? $project['kode_project'])),
                'nama'          => (string)($it['nama_barang'] ?? 'PEKERJAAN INTERIOR'),
                'varian'        => $project['nama_project'] ?? '',
                'dimensi'       => ['panjang'=>'-','lebar'=>'-','tinggi'=>'-'],
                'jumlah'        => $qty,
                'harga'         => (int)($it['harga_satuan'] ?? 0), // DPP per unit
                'special_price' => 0,
            ];
        }

        // payment breakdown
        $payments = $this->projectInteriorPaymentModel
            ->where('project_id', $projectId)
            ->orderBy('tanggal', 'ASC')
            ->findAll();

        $sumDp = 0; $sumTermin = 0; $sumPelunasan = 0;
        foreach ($payments as $p) {
            $nominal = (int) ($p['nominal'] ?? 0);
            switch ($p['jenis']) {
                case 'dp': $sumDp += $nominal; break;
                case 'termin': $sumTermin += $nominal; break;
                case 'pelunasan': $sumPelunasan += $nominal; break;
            }
        }
        $totalBayar  = $sumDp + $sumTermin + $sumPelunasan;
        $sisaTagihan = max(0, $nilaiKontrakTotal - $totalBayar);

        $pemesanan = [
            'id_pesanan'        => $project['kode_sj'],
            'jenis'             => $offline['jenis'] ?? 'sale',
            'status'            => 'success',
            'down_payment'      => 0,
            'total_akhir'       => $nilaiKontrakTotal,
            'tanggal'           => $tanggalSj,
            'tanggal_inv'       => $tanggalInv,
            'nama_npwp'         => $offline['nama_npwp'] ?: ($offline['nama'] ?? ($project['nama_project'] ?? '-')),
            'nohp'              => $offline['nohp'] ?? '',
            'alamat_tagihan'    => $offline['alamat_tagihan'] ?: ($offline['alamat_pengiriman'] ?? ''),
            'alamat_pengiriman' => $offline['alamat_pengiriman'] ?? '',
            'npwp'              => $offline['npwp'] ?? null,
            'po'                => $offline['po'] ?? null,
            'keterangan'        => $offline['keterangan'] ?? null,
        ];

        
        // ===== SUMMARY INVOICE (INTERIOR): gabungkan semua nomor SJ dalam project ini =====
        $summary_sj_numbers = '';
        try {
            $sjKey = (string)($project['kode_sj'] ?? '');
            if ($sjKey !== '') {
                $sjRows = $this->suratJalanModel
                    ->select('no_sj')
                    ->where('id_pesanan', $sjKey)
                    ->where('status', 'final')
                    ->where('no_sj IS NOT NULL', null, false)
                    ->orderBy('id', 'ASC')
                    ->findAll();

                $nums = [];
                foreach ($sjRows as $r) {
                    $no = (string)($r['no_sj'] ?? '');
                    if ($no === '') continue;
                    // contoh: NF0003/SJ/CBM/1/2026 atau 00003/SJ/CBM/1/2026
                    if (preg_match('/^(?:NF)?([^\/]+)/i', $no, $mm)) {
                        $base = trim((string)($mm[1] ?? ''));
                        // pastikan hanya angka (tanpa NF)
                        if (preg_match('/(\d+)/', $base, $m2)) {
                            $nums[] = $m2[1];
                        }
                    }
                }
                if (!empty($nums)) {
                    // urutkan secara numerik tanpa mengubah padding asli secara brutal
                    // (kita simpan string apa adanya, tapi sort by integer value)
                    usort($nums, function($a, $b) {
                        return ((int)$a) <=> ((int)$b);
                    });
                    // pertahankan padding: kembalikan ke string asli (kalau ada leading zero sudah ikut di $a)
                    $summary_sj_numbers = implode(',', $nums);
                }
            }
        } catch (\Throwable $e) {
            // diamkan, biar invoice tetap bisa dicetak
            $summary_sj_numbers = '';
        }

        return view('admin/suratInvoice', [
            'title'               => 'Invoice Project Interior',
            'pemesanan'           => $pemesanan,
            'items'               => $items,
            'is_project_interior' => true,
            'nilai_kontrak'       => $nilaiKontrakTotal,
            'dpp'                 => $subtotalDpp,
            'ppn_11'              => $totalPpn,
            'dp_total'            => $sumDp,
            'termin_total'        => $sumTermin,
            'pelunasan_total'     => $sumPelunasan,
            'total_bayar'         => $totalBayar,
            'sisa_tagihan'        => $sisaTagihan,
            'payments'            => $payments,
            'summary_sj_numbers'  => $summary_sj_numbers,
        ]);
    }



    // NOTE: Duplicate methods removed (projectInteriorSuratJalan)

    // NOTE: Duplicate methods removed (projectInteriorList)

    // =========================================================
    // ============ SURAT JALAN OFFLINE (shared) =================
    // =========================================================
    public function projectInteriorCreateSuratJalan(string $kodeProject)
    {
        try {
            $keys=$this->request->getPost('item_keys');
            if (!is_array($keys)) throw new \RuntimeException('Pilih minimal satu item.');
            $id=(new \App\Services\ShipmentService(db_connect()))->createInterior($kodeProject,$keys);
            return redirect()->to('/admin/surat-jalan/offline/'.$id.'/edit')->with('msg','SJ draft dibuat. Isi qty lalu finalisasi.');
        } catch (\Throwable $e) { log_message('error','Interior SJ: {error}',['error'=>$e->getMessage()]); return redirect()->back()->with('msg','SJ gagal dibuat: '.$e->getMessage()); }
    }





    public function createSuratJalanOffline(string $idPesanan)
    {
        try {
            $id=(new \App\Services\ShipmentService(db_connect()))->createOffline($idPesanan);
            return redirect()->to('/admin/surat-jalan/offline/'.$id.'/edit')->with('msg','SJ draft dibuat. Periksa qty sebelum finalisasi.');
        } catch (\Throwable $e) { log_message('error','SJ create: {error}',['error'=>$e->getMessage()]); return redirect()->back()->with('msg','SJ gagal dibuat: '.$e->getMessage()); }
    }

    public function suratJalanOffline(int $suratJalanId)
    {
        $sj = $this->suratJalanModel->where('id', $suratJalanId)->first();
        if (!$sj) return redirect()->back()->with('msg', 'Surat jalan tidak ditemukan.');

        $pemesanan = $this->pemesananOfflineModel
            ->where('id_pesanan', $sj['id_pesanan'])
            ->first();
        if (!$pemesanan) return redirect()->back()->with('msg', 'Pesanan sumber SJ tidak ditemukan.');

        $rows = $this->suratJalanItemModel
            ->select('surat_jalan_item.*')
            ->select('barang.nama as barang_nama, barang.deskripsi as barang_deskripsi')
            ->join('barang', 'barang.id = surat_jalan_item.id_barang', 'left')
            ->where('surat_jalan_item.surat_jalan_id', $suratJalanId)
            ->orderBy('surat_jalan_item.id', 'ASC')
            ->findAll();

        $items = [];
        foreach ($rows as $r) {
            $dim = ['panjang'=>'-','lebar'=>'-','tinggi'=>'-'];

            if (!empty($r['dimensi_json'])) {
                $dj = json_decode($r['dimensi_json'], true);
                if (is_array($dj)) $dim = array_merge($dim, $dj);
            } else {
                $d = json_decode($r['barang_deskripsi'] ?? '', true);
                if (is_array($d) && isset($d['dimensi']['asli'])) {
                    $dim = $d['dimensi']['asli'];
                }
            }

            $kode = !empty($r['kode_barang']) ? $r['kode_barang'] : (string)($r['id_barang'] ?? '');
            $nama = !empty($r['nama_barang']) ? $r['nama_barang'] : (string)($r['barang_nama'] ?? '-');

            $items[] = [
                'id_baru' => (string)$kode,
                'nama'    => (string)$nama,
                'varian'  => (string)($r['varian'] ?? ''),
                'dimensi' => $dim,
                'jumlah'  => (int)($r['qty'] ?? 0),
            ];
        }

        return view('admin/suratOffline', [
            'title'     => 'Surat Jalan',
            'pemesanan' => $pemesanan,
            'items'     => $items,
            'sj'        => $sj,
        ]);
    }

    public function suratJalanOfflineEdit(int $suratJalanId)
    {
        $sj = $this->suratJalanModel->where('id', $suratJalanId)->first();
        if (!$sj) return redirect()->back()->with('msg', 'Surat jalan tidak ditemukan.');

        $pemesanan = $this->pemesananOfflineModel->where('id_pesanan', $sj['id_pesanan'])->first();
        if (!$pemesanan) return redirect()->back()->with('msg', 'Pesanan sumber tidak ditemukan.');

        $rows = $this->suratJalanItemModel
            ->select('surat_jalan_item.*')
            ->select('barang.nama as barang_nama, barang.deskripsi as barang_deskripsi')
            ->join('barang', 'barang.id = surat_jalan_item.id_barang', 'left')
            ->where('surat_jalan_item.surat_jalan_id', $suratJalanId)
            ->orderBy('surat_jalan_item.id', 'ASC')
            ->findAll();

        $isInteriorSj = false;
        foreach ($rows as $r) {
            if (empty($r['id_barang'])) { $isInteriorSj = true; break; }
        }

        // OFFLINE: data ordered untuk dropdown/cek sisa
        $ordered = [];
        if (!$isInteriorSj) {
            $ordered = $this->groupOrderItems($sj['id_pesanan']);
        }

        // shipped qty untuk validasi edit:
        // - OFFLINE: by id_barang||varian
        // - INTERIOR: by I||kode_barang (khusus item interior)
        $shippedMap = $this->shippedQtyMapExceptSj($sj['id_pesanan'], $suratJalanId);

        return view('admin/suratJalanEdit', [
            'title'        => 'Edit Surat Jalan',
            'sj'           => $sj,
            'pemesanan'    => $pemesanan,
            'rows'         => $rows,
            'ordered'      => $ordered,
            'shippedMap'   => $shippedMap,
            'isInteriorSj' => $isInteriorSj,
            'msg'          => session()->getFlashdata('msg'),
        ]);
    }


    public function suratJalanOfflineEditSave(int $suratJalanId)
    {
        try {
            $ids=$this->request->getPost('item_id'); $qty=$this->request->getPost('qty');
            if (!is_array($ids)||!is_array($qty)) throw new \RuntimeException('Payload item tidak valid.');
            (new \App\Services\ShipmentService(db_connect()))->save($suratJalanId,$ids,$qty,$this->request->getPost('tanggal'));
            return redirect()->to('/admin/surat-jalan/offline/'.$suratJalanId.'/edit')->with('msg','SJ berhasil disimpan.');
        } catch (\Throwable $e) { log_message('error','SJ save: {error}',['error'=>$e->getMessage()]); return redirect()->back()->with('msg','SJ gagal disimpan: '.$e->getMessage()); }
    }




    public function suratJalanOfflineItemAdd(int $suratJalanId)
    {
        $sj = $this->suratJalanModel->where('id', $suratJalanId)->first();
        if (!$sj) return redirect()->back()->with('msg', 'Surat jalan tidak ditemukan.');

        if (($sj['status'] ?? '') === 'final') {
            return redirect()->back()->with('msg', 'SJ sudah final, tidak bisa ditambah item.');
        }

        $req = $this->request;

        $mode = $req->getPost('mode'); // offline|interior
        $qty  = (int)$req->getPost('qty');
        if ($qty <= 0) $qty = 1;

        if ($mode === 'interior') {
            $kodeBarang = trim((string)$req->getPost('kode_barang'));
            $namaBarang = trim((string)$req->getPost('nama_barang'));
            $varian     = trim((string)$req->getPost('varian'));

            if ($kodeBarang === '' || $namaBarang === '') {
                return redirect()->back()->with('msg', 'Kode barang & nama barang wajib diisi.');
            }

            $this->suratJalanItemModel->insert([
                'surat_jalan_id' => $suratJalanId,
                'id_barang'      => null,
                'kode_barang'    => $kodeBarang,
                'nama_barang'    => $namaBarang,
                'varian'         => $varian,
                'qty'            => $qty,
                'dimensi_json'   => json_encode(['panjang'=>'-','lebar'=>'-','tinggi'=>'-']),
            ]);

            return redirect()->to('/admin/surat-jalan/offline/'.$suratJalanId.'/edit')
                ->with('msg', 'Item interior ditambahkan.');
        }

        $idBarang = (int)$req->getPost('id_barang');
        $varian   = trim((string)$req->getPost('varian'));

        if ($idBarang <= 0 || $varian === '') {
            return redirect()->back()->with('msg', 'Barang & varian wajib dipilih.');
        }

        $this->suratJalanItemModel->insert([
            'surat_jalan_id' => $suratJalanId,
            'id_barang'      => $idBarang,
            'kode_barang'    => null,
            'nama_barang'    => null,
            'varian'         => $varian,
            'qty'            => $qty,
            'dimensi_json'   => null,
        ]);

        return redirect()->to('/admin/surat-jalan/offline/'.$suratJalanId.'/edit')
            ->with('msg', 'Item offline ditambahkan.');
    }

    public function suratJalanOfflineItemDelete(int $suratJalanId)
    {
        $sj = $this->suratJalanModel->where('id', $suratJalanId)->first();
        if (!$sj) return redirect()->back()->with('msg', 'Surat jalan tidak ditemukan.');

        if (($sj['status'] ?? '') === 'final') {
            return redirect()->back()->with('msg', 'SJ sudah final, tidak bisa hapus item.');
        }

        $itemId = (int)$this->request->getPost('item_id');
        if ($itemId <= 0) return redirect()->back()->with('msg', 'Item tidak valid.');

        $this->suratJalanItemModel->where('id', $itemId)->where('surat_jalan_id', $suratJalanId)->delete();

        return redirect()->to('/admin/surat-jalan/offline/'.$suratJalanId.'/edit')
            ->with('msg', 'Item dihapus.');
    }

    public function suratJalanOfflineFinalize(int $suratJalanId)
    {
        try {
            (new \App\Services\ShipmentService(db_connect()))->finalize($suratJalanId);
            return redirect()->to('/admin/surat-jalan/offline/'.$suratJalanId)->with('msg','SJ final dan siap dicetak.');
        } catch (\Throwable $e) { log_message('error','SJ finalize: {error}',['error'=>$e->getMessage()]); return redirect()->back()->with('msg','Finalisasi gagal: '.$e->getMessage()); }
    }

    // =========================================================
    // ========================= HELPERS ========================
    // =========================================================

    private function generateSjNumberGlobal(string $tanggalDb): string
    {
        $ts   = strtotime($tanggalDb ?: 'now');
        $mm   = (int)date('m', $ts);
        $yyyy = date('Y', $ts);

        $last = $this->suratJalanModel
            ->select('no_sj')
            ->where('no_sj IS NOT NULL', null, false)
            ->like('no_sj', '/SJ/CBM/' . $mm . '/' . $yyyy, 'both')
            ->orderBy('id', 'DESC')
            ->first();

        $next = 1;
        if ($last && !empty($last['no_sj'])) {
            $parts = explode('/', $last['no_sj']); // [00001, SJ, CBM, 12, 2025]
            $num   = (int)($parts[0] ?? 0);
            $next  = $num + 1;
        }

        $urut = str_pad((string)$next, 5, '0', STR_PAD_LEFT);
        return $urut . '/SJ/CBM/' . $mm . '/' . $yyyy;
    }


    /**
     * Nomor SJ global khusus NON FAKTUR (NF)
     * Format: NF0001/SJ/CBM/mm/yyyy
     */
    private function generateSjNumberGlobalNF(string $tanggalDb): string
    {
        $ts   = strtotime($tanggalDb ?: 'now');
        $mm   = (int)date('m', $ts);
        $yyyy = date('Y', $ts);

        $last = $this->suratJalanModel
            ->select('no_sj')
            ->where('no_sj IS NOT NULL', null, false)
            ->like('no_sj', 'NF%/SJ/CBM/' . $mm . '/' . $yyyy, 'after')
            ->orderBy('id', 'DESC')
            ->first();

        $next = 1;
        if ($last && !empty($last['no_sj'])) {
            // contoh: NF0007/SJ/CBM/01/2026
            if (preg_match('/NF(\d+)\//', $last['no_sj'], $mmatch)) {
                $next = ((int)$mmatch[1]) + 1;
            }
        }

        $urut = str_pad((string)$next, 4, '0', STR_PAD_LEFT);
        return 'NF' . $urut . '/SJ/CBM/' . $mm . '/' . $yyyy;
    }

    /**
     * Nomor SJ global sederhana untuk INTERIOR: SJ000001, SJ000002, ...
     * Disimpan di kolom surat_jalan.no_sj.
     * Tidak mengganggu format SJ offline lama (00001/SJ/CBM/...).
     */
    private function generateSjCodeSimple(): string
    {
        $db = \Config\Database::connect();
        $row = $db->table('surat_jalan')
            ->select('no_sj')
            ->like('no_sj', 'SJ', 'after')
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();

        $last = (string)($row['no_sj'] ?? '');
        $n = 0;
        if (preg_match('/^SJ(\d{1,})$/', $last, $m)) {
            $n = (int)$m[1];
        } else {
            // fallback cari angka terakhir dari no_sj yang cocok
            if (preg_match('/SJ(\d+)/', $last, $m2)) $n = (int)$m2[1];
        }
        $next = $n + 1;
        return 'SJ' . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
    }


    private function groupOrderItems(string $idPesanan): array
    {
        $rows = $this->pemesananOfflineItemModel
            ->select('id_barang, varian, COUNT(*) as qty')
            ->where('id_pesanan', $idPesanan)
            ->groupBy('id_barang, varian')
            ->findAll();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id_barang' => (int)$r['id_barang'],
                'varian'    => (string)$r['varian'],
                'qty'       => (int)$r['qty'],
            ];
        }
        return $out;
    }

    private function shippedQtyMap(string $idPesanan): array
    {
        $rows = $this->suratJalanItemModel
            ->select('surat_jalan_item.id_barang, surat_jalan_item.varian, SUM(surat_jalan_item.qty) as shipped_qty, surat_jalan_item.kode_barang')
            ->join('surat_jalan', 'surat_jalan.id = surat_jalan_item.surat_jalan_id')
            ->where('surat_jalan.id_pesanan', $idPesanan)
            ->groupBy('surat_jalan_item.id_barang, surat_jalan_item.varian, surat_jalan_item.kode_barang')
            ->findAll();

        $map = [];
        foreach ($rows as $r) {
            $isInterior = empty($r['id_barang']);
            $key = $isInterior ? '__INTERIOR__' : ((int)$r['id_barang'] . '||' . (string)$r['varian']);
            $map[$key] = (int)($r['shipped_qty'] ?? 0);
        }
        return $map;
    }

    private function generateNextOfflineCode(string $prefix): string
    {
        $prefix = strtoupper(trim($prefix));
        if ($prefix === '') return '';

        $last = $this->pemesananOfflineModel
            ->like('id_pesanan', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->first();

        $nextNum = 1;
        if ($last && !empty($last['id_pesanan'])) {
            $digits = preg_replace('/\D+/', '', substr($last['id_pesanan'], strlen($prefix)));
            if ($digits !== '') $nextNum = ((int)$digits) + 1;
        }

        return $prefix . sprintf('%08d', $nextNum);
    }
private function interiorShippedQtyMap(string $idPesanan): array
    {
        if ($idPesanan === '') return [];

        // hanya hitung dari SJ yang sudah PRINTED (anggap FINAL)
        $rows = $this->suratJalanItemModel
            ->select('surat_jalan_item.kode_barang, surat_jalan_item.qty')
            ->join('surat_jalan sj', 'sj.id = surat_jalan_item.surat_jalan_id')
            ->where('sj.id_pesanan', $idPesanan)
            ->whereIn('sj.status', ['final', 'printed'])
            ->findAll();

        $map = [];
        foreach ($rows as $r) {
            $kode = trim((string)($r['kode_barang'] ?? ''));
            if ($kode === '') continue;
            $key = 'I||' . $kode;
            $map[$key] = (int)($map[$key] ?? 0) + (int)($r['qty'] ?? 0);
        }
        return $map;
    }



    private function shippedQtyMapExceptSj(string $idPesanan, int $excludeSjId): array
    {
        $rows = $this->suratJalanItemModel
            ->select('surat_jalan_item.id_barang, surat_jalan_item.varian, surat_jalan_item.qty, surat_jalan_item.kode_barang')
            ->join('surat_jalan sj', 'sj.id = surat_jalan_item.surat_jalan_id')
            ->where('sj.id_pesanan', $idPesanan)
            ->where('sj.id !=', $excludeSjId)
            ->whereIn('sj.status', ['final', 'printed'])
            ->findAll();

        $map = [];
        foreach ($rows as $r) {
            $isInterior = empty($r['id_barang']);

            if ($isInterior) {
                $kode = trim((string)($r['kode_barang'] ?? ''));
                if ($kode === '') continue;
                $key = 'I||' . $kode; // PER ITEM INTERIOR
            } else {
                $key = ((int)$r['id_barang']).'||'.((string)$r['varian']);
            }

            $map[$key] = (int)($map[$key] ?? 0) + (int)($r['qty'] ?? 0);
        }
        return $map;
    }



    // ==== Helper untuk tipe offline (SJ / DISPLAY / NF) ====
    protected function normalizeJenis($jenis): string
    {
        $j = strtolower(trim((string)$jenis));
        // faktur
        if ($j === 'sj' || $j === 'sale' || $j === 'faktur') return 'sale';
        // non faktur
        if ($j === 'nf' || $j === 'nonfaktur' || $j === 'non-faktur') return 'nf';
        // display (dulunya dipakai 'sp' di sistem lama)
        if ($j === 'display' || $j === 'sp') return 'display';
        return 'display';
    }

    /**
     * Prefix untuk id_pesanan offline.
     * - FAKTUR  : SJ........
     * - NONFAKTUR: NF........
     * - DISPLAY : SP........ (tetap SP agar kompatibel dengan data lama)
     */
    protected function prefixByJenis($jenis): string
    {
        switch ($this->normalizeJenis($jenis)) {
            case 'sale':    return 'SJ';
            case 'nf'  :    return 'NF';
            case 'display': return 'SP';
            default    :    return 'SP';
        }
    }

    protected function defaultStatusByJenis($jenis, int $downPayment): string
    {
        $nj = $this->normalizeJenis($jenis);
        if ($nj === 'sale') return $downPayment > 0 ? 'DP' : 'pending';
        if ($nj === 'nf')   return $downPayment > 0 ? 'DP' : 'pending';
        if ($nj === 'display') return 'success';
        return 'success';
    }

    protected function shouldDeductStockNow($jenis, int $downPayment): bool
    {
        $nj = $this->normalizeJenis($jenis);
        if ($nj === 'sale') return $downPayment == 0;
        if ($nj === 'nf')   return $downPayment == 0;
        // DISPLAY tidak potong stok saat create
        return false;
    }

    private function displayNoNf(string $idPesanan): string
    {
        // NF00000033 -> NF0033 (4 digit)
        if (preg_match('/^NF(\d+)$/i', $idPesanan, $m)) {
            $digits = $m[1];
            $last4  = substr($digits, -3);
            return 'NF' . str_pad($last4, 4, '0', STR_PAD_LEFT);
        }
        return $idPesanan;
    }
    private function ppnRateFromMode(string $mode): int
    {
        switch ($mode) {
            case 'ppn11':
                return 11;
            case 'ppn10':
                return 10;
            case 'non':
            default:
                return 0;
        }
    }

    public function freeShipping()
    {
        $service = new FreeShippingService();

        try {
            $provinsi = $this->provinsiModel->orderBy('label', 'asc')->findAll();
            $kabupaten = $this->kabupatenModel->orderBy('label', 'asc')->findAll();
        } catch (\Throwable $th) {
            $provinsi = [];
            $kabupaten = [];
            log_message('error', 'Gagal memuat wilayah gratis ongkir: {error}', ['error' => $th->getMessage()]);
        }

        return view('admin/freeShipping', [
            'title' => 'Gratis Ongkir',
            'config' => $service->getConfig(),
            'provinsi' => $provinsi,
            'kabupaten' => $kabupaten,
            'msg' => session()->getFlashdata('msg'),
            'error' => session()->getFlashdata('error'),
        ]);
    }

    public function shippingRates()
    {
        return view('admin/shippingRates', [
            'title' => 'Tarif Pengiriman APM',
            'summary' => (new ApmShippingRateService())->summary(),
            'msg' => session()->getFlashdata('msg'),
            'error' => session()->getFlashdata('error'),
        ]);
    }

    public function shippingRatesTemplate()
    {
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="template-tarif-apm.csv"')
            ->setBody((new ApmShippingRateService())->csvTemplate());
    }

    public function shippingRatesExport()
    {
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="tarif-apm-aktif.csv"')
            ->setBody((new ApmShippingRateService())->csvExport());
    }

    public function importShippingRates()
    {
        $file = $this->request->getFile('rates_file');
        if (!$file || !$file->isValid() || $file->hasMoved() || $file->getSize() > 1_000_000
            || strtolower($file->getExtension()) !== 'csv'
        ) {
            return redirect()->back()->with('error', 'Pilih file CSV valid maksimal 1 MB. Tarif yang sedang digunakan tetap tidak berubah.');
        }

        $result = (new ApmShippingRateService())->importCsv($file->getTempName());
        if (empty($result['ok'])) {
            return redirect()->back()->with('error', (string) ($result['message'] ?? 'Impor gagal. Tarif lama tetap digunakan.'));
        }

        return redirect()->to('/admin/shipping-rates')->with('msg', 'Tarif APM berhasil diperbarui (' . (int) $result['rows'] . ' tujuan). Tarif Gratis Ongkir tetap mengikuti pengaturan admin yang sudah ada.');
    }

    public function restorePreviousShippingRates()
    {
        if (!(new ApmShippingRateService())->restorePrevious()) {
            return redirect()->to('/admin/shipping-rates')->with('error', 'Versi tarif sebelumnya tidak tersedia atau tidak valid. Tarif aktif tidak berubah.');
        }
        return redirect()->to('/admin/shipping-rates')->with('msg', 'Versi tarif sebelumnya berhasil dipulihkan.');
    }

    public function actionFreeShipping()
    {
        $returnWithError = static fn(string $message) => redirect()->back()->withInput()->with('error', $message);
        $rawLabel = $this->request->getPost('label');
        $label = is_scalar($rawLabel) ? trim((string)$rawLabel) : '';
        if ($label === '' || mb_strlen($label, 'UTF-8') > 120) {
            return $returnWithError('Label promo wajib diisi dan maksimal 120 karakter.');
        }

        $rawIds = $this->request->getPost('province_ids');
        if ($rawIds !== null && !is_array($rawIds)) {
            return $returnWithError('Daftar provinsi tidak valid. Muat ulang halaman lalu pilih kembali.');
        }
        $provinceIds = [];
        foreach ((array)$rawIds as $id) {
            if (!is_scalar($id) || trim((string)$id) === '' || strlen((string)$id) > 32) {
                return $returnWithError('Ada ID provinsi yang tidak valid.');
            }
            $provinceIds[] = trim((string)$id);
        }
        $provinceIds = array_values(array_unique($provinceIds));

        $rawKabupatenIds = $this->request->getPost('kabupaten_ids');
        if ($rawKabupatenIds !== null && !is_array($rawKabupatenIds)) {
            return $returnWithError('Daftar kabupaten/kota tidak valid. Muat ulang halaman lalu pilih kembali.');
        }
        $kabupatenIds = [];
        foreach ((array)$rawKabupatenIds as $id) {
            if (!is_scalar($id) || trim((string)$id) === '' || strlen((string)$id) > 32) {
                return $returnWithError('Ada ID kabupaten/kota yang tidak valid.');
            }
            $kabupatenIds[] = trim((string)$id);
        }
        $kabupatenIds = array_values(array_unique($kabupatenIds));

        try {
            $knownProvinceIds = array_map(static fn(array $row): string => (string)($row['id'] ?? ''), $this->provinsiModel->findAll());
        } catch (\Throwable $th) {
            log_message('error', 'Gagal memvalidasi wilayah gratis ongkir: {error}', ['error' => $th->getMessage()]);
            return $returnWithError('Daftar provinsi belum dapat diverifikasi. Coba lagi setelah data wilayah tersedia.');
        }
        if (array_diff($provinceIds, $knownProvinceIds) !== []) {
            return $returnWithError('Pilihan provinsi sudah berubah atau tidak dikenal. Muat ulang halaman lalu pilih kembali.');
        }

        try {
            $knownKabupaten = $this->kabupatenModel->findAll();
        } catch (\Throwable $th) {
            log_message('error', 'Gagal memvalidasi kabupaten/kota gratis ongkir: {error}', ['error' => $th->getMessage()]);
            return $returnWithError('Daftar kabupaten/kota belum dapat diverifikasi. Coba lagi setelah data wilayah tersedia.');
        }
        $knownKabupatenIds = array_map(static fn(array $row): string => (string)($row['id'] ?? ''), $knownKabupaten);
        if (array_diff($kabupatenIds, $knownKabupatenIds) !== []) {
            return $returnWithError('Pilihan kabupaten/kota sudah berubah atau tidak dikenal. Muat ulang halaman lalu pilih kembali.');
        }

        $rawNames = $this->request->getPost('province_names');
        if ($rawNames !== null && !is_scalar($rawNames)) {
            return $returnWithError('Nama wilayah cadangan tidak valid.');
        }
        $names = preg_split('/[\r\n,]+/', (string)$rawNames) ?: [];
        $names = array_values(array_unique(array_filter(array_map('trim', $names), static fn(string $name): bool => $name !== '')));
        if (count($names) > 50 || array_filter($names, static fn(string $name): bool => mb_strlen($name, 'UTF-8') > 100) !== []) {
            return $returnWithError('Nama wilayah cadangan maksimal 50 entri dan 100 karakter per nama.');
        }
        if (array_filter($names, static function (string $name): bool {
            $normalized = preg_replace('/[^a-z0-9]+/i', '', strtolower($name)) ?? '';
            return $normalized === '';
        }) !== []) {
            return $returnWithError('Setiap nama wilayah harus berisi huruf atau angka.');
        }
        if ($provinceIds !== [] || $kabupatenIds !== []) {
            // The fallback is a separate mode, not an OR condition that can
            // silently re-enable regions removed from the ID checklist.
            $names = [];
        }

        $parseAmount = static function ($value): ?int {
            if (!is_scalar($value)) return null;
            $value = trim((string)$value);
            if ($value === '') return 0;
            if (!preg_match('/^\d{1,10}$/', $value)) return null;
            return (int)$value;
        };
        $minimumOrderAmount = $parseAmount($this->request->getPost('minimum_order_amount'));
        $maximumShippingRate = $parseAmount($this->request->getPost('maximum_shipping_rate'));
        if ($minimumOrderAmount === null || $maximumShippingRate === null) {
            return $returnWithError('Batas nilai harus berupa angka bulat positif atau nol.');
        }

        $rawActive = $this->request->getPost('active');
        if ($rawActive !== null && $rawActive !== '1') {
            return $returnWithError('Status promo tidak valid. Muat ulang halaman lalu coba lagi.');
        }
        $active = $rawActive === '1';
        if ($active && $provinceIds === [] && $kabupatenIds === [] && $names === []) {
            return $returnWithError('Pilih minimal satu provinsi/kabupaten/kota atau isi wilayah cadangan sebelum mengaktifkan promo.');
        }

        $service = new FreeShippingService();
        if (!$service->save([
            'active' => $active,
            'label' => $label,
            'province_ids' => $provinceIds,
            'kabupaten_ids' => $kabupatenIds,
            'province_names' => $names,
            'minimum_order_amount' => $minimumOrderAmount,
            'maximum_shipping_rate' => $maximumShippingRate,
        ])) {
            return $returnWithError('Pengaturan belum tersimpan. Data lama tetap digunakan; coba simpan lagi.');
        }

        session()->setFlashdata('msg', 'Pengaturan gratis ongkir berhasil disimpan.');
        return redirect()->to('/admin/free-shipping');
    }

    public function metaCapi()
    {
        $service = new MetaCapiSettingsService();
        $config = $service->getConfig();

        return view('admin/metaCapi', [
            'title' => 'Meta CAPI',
            'config' => $config,
            'maskedToken' => $service->maskedToken((string)($config['access_token'] ?? '')),
            'msg' => session()->getFlashdata('msg'),
            'err' => session()->getFlashdata('err'),
        ]);
    }

    public function actionMetaCapi()
    {
        $service = new MetaCapiSettingsService();
        $current = $service->getConfig();

        $newToken = trim((string)$this->request->getPost('access_token'));
        $config = [
            'enabled' => (bool)$this->request->getPost('enabled'),
            'pixel_id' => $this->request->getPost('pixel_id'),
            'access_token' => $newToken !== '' ? $newToken : ($current['access_token'] ?? ''),
            'graph_version' => $this->request->getPost('graph_version'),
            'test_event_code' => $this->request->getPost('test_event_code'),
        ];

        $saved = $service->save($config);
        session()->setFlashdata(
            $saved ? 'msg' : 'err',
            $saved ? 'Pengaturan Meta CAPI berhasil disimpan.' : 'Pengaturan Meta CAPI gagal disimpan.'
        );

        return redirect()->to('/admin/meta-capi');
    }

    public function rbac()
    {
        $service = new AdminRbacService();

        return view('admin/rbac', [
            'title' => 'Role & Akses Admin',
            'permissions' => $service->permissions(),
            'roles' => $service->roles(),
            'assignments' => $service->assignments(),
            'decodePermissions' => fn($value) => $service->decodePermissions($value),
            'msg' => session()->getFlashdata('msg'),
            'err' => session()->getFlashdata('err'),
        ]);
    }

    public function actionRbacRole($id = null)
    {
        $service = new AdminRbacService();
        $name = trim((string)$this->request->getPost('role_name'));
        $permissions = (array)$this->request->getPost('permissions');

        if ($name === '') {
            session()->setFlashdata('err', 'Nama role harus diisi.');
            return redirect()->to('/admin/rbac');
        }

        $validPermissions = array_intersect(array_keys($service->permissions()), $permissions);
        if (!in_array(strtolower($name), ['admin', 'admin operasional'], true) && $validPermissions === []) {
            session()->setFlashdata('err', 'Pilih minimal satu izin untuk role ini. Role tanpa izin tidak bisa membuka halaman admin.');
            return redirect()->to('/admin/rbac');
        }

        $saved = $service->saveRole($id ? (int)$id : null, $name, $permissions);
        session()->setFlashdata($saved ? 'msg' : 'err', $saved ? 'Role berhasil disimpan.' : 'Role gagal disimpan.');
        return redirect()->to('/admin/rbac');
    }

    public function deleteRbacRole($id)
    {
        $deleted = (new AdminRbacService())->deleteRole((int)$id);
        session()->setFlashdata($deleted ? 'msg' : 'err', $deleted ? 'Role berhasil dihapus.' : 'Role gagal dihapus.');
        return redirect()->to('/admin/rbac');
    }

    public function assignRbacRole()
    {
        $emailRaw = trim((string)$this->request->getPost('email'));
        $roleId = (int)$this->request->getPost('role_id');

        if ($emailRaw === '' || $roleId <= 0) {
            session()->setFlashdata('err', 'Email dan role harus diisi.');
            return redirect()->to('/admin/rbac');
        }

        $emails = preg_split('/[\r\n,;]+/', $emailRaw);
        $emails = array_values(array_unique(array_filter(array_map(
            static fn($email) => strtolower(trim((string) $email)),
            $emails ?: []
        ))));
        $service = new AdminRbacService();
        $counts = ['active' => 0, 'pending' => 0, 'inactive' => 0, 'restricted' => 0, 'dev_account' => 0, 'warehouse_account' => 0, 'unsupported_account' => 0, 'failed' => 0, 'invalid' => 0];
        foreach ($emails as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $counts['invalid']++;
                continue;
            }
            $status = $service->assignRoleWithStatus($email, $roleId);
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }

        if (array_sum($counts) === 0) {
            session()->setFlashdata('err', 'Masukkan minimal satu alamat email.');
        } elseif ($counts['active'] + $counts['pending'] + $counts['inactive'] + $counts['restricted'] > 0) {
            $parts = [];
            if ($counts['active']) $parts[] = $counts['active'] . ' akun aktif diberi akses sekarang';
            if ($counts['pending']) $parts[] = $counts['pending'] . ' email belum terdaftar (akses menunggu pendaftaran)';
            if ($counts['inactive']) $parts[] = $counts['inactive'] . ' akun nonaktif tersimpan, akses belum aktif';
            if ($counts['restricted']) $parts[] = $counts['restricted'] . ' akun tersimpan tetapi role akunnya tidak dapat dinaikkan';
            if ($counts['dev_account']) $parts[] = $counts['dev_account'] . ' akun Dev dilewati karena sudah memiliki akses Dev';
            if ($counts['warehouse_account']) $parts[] = $counts['warehouse_account'] . ' akun Gudang dilewati karena akses admin website dinonaktifkan';
            if ($counts['unsupported_account']) $parts[] = $counts['unsupported_account'] . ' akun memiliki kode role yang belum didukung';
            if ($counts['failed']) $parts[] = $counts['failed'] . ' gagal disimpan';
            if ($counts['invalid']) $parts[] = $counts['invalid'] . ' email tidak valid dilewati';
            session()->setFlashdata('msg', implode('. ', $parts) . '.');
        } else {
            $details = [];
            if ($counts['failed']) $details[] = $counts['failed'] . ' gagal disimpan';
            if ($counts['invalid']) $details[] = $counts['invalid'] . ' email tidak valid';
            if ($counts['dev_account']) $details[] = $counts['dev_account'] . ' akun Dev sudah memiliki akses Dev';
            if ($counts['warehouse_account']) $details[] = $counts['warehouse_account'] . ' akun Gudang tidak diizinkan masuk admin website';
            if ($counts['unsupported_account']) $details[] = $counts['unsupported_account'] . ' kode role belum didukung';
            session()->setFlashdata('err', 'Tidak ada akses yang tersimpan' . ($details ? ': ' . implode(', ', $details) . '.' : '.'));
        }
        return redirect()->to('/admin/rbac');
    }

    public function deleteRbacAssignment()
    {
        $email = trim((string)$this->request->getPost('email'));
        $deleted = (new AdminRbacService())->removeAssignment($email);
        session()->setFlashdata($deleted ? 'msg' : 'err', $deleted ? 'Akses user berhasil dihapus.' : 'Akses user gagal dihapus.');
        return redirect()->to('/admin/rbac');
    }

    public function syncRbacUserRoles()
    {
        $result = (new AdminRbacService())->syncAssignedUserRolesDetailed();
        session()->setFlashdata(
            'msg',
            $result['synced'] . ' akun aktif dengan izin valid disinkronkan. '
                . $result['skipped'] . ' assignment dilewati karena akun belum aktif, role tidak sesuai, atau izinnya kosong.'
        );
        return redirect()->to('/admin/rbac');
    }

    public function spamCleanup()
    {
        $service = new SpamAccountCleanupService();
        $inactiveDays = (int) ($this->request->getGet('inactive_days') ?? 7);
        if (!in_array($inactiveDays, [7, 30, 90], true)) $inactiveDays = 7;

        return view('admin/spamCleanup', [
            'title' => 'Cleanup Spam Akun',
            'candidates' => $service->candidates(1000, $inactiveDays),
            'inactiveDays' => $inactiveDays,
            'msg' => session()->getFlashdata('msg'),
            'err' => session()->getFlashdata('err'),
        ]);
    }

    public function actionSpamCleanup()
    {
        $emails = (array)$this->request->getPost('emails');
        $deleted = (new SpamAccountCleanupService())->deleteEmails($emails);

        session()->setFlashdata(
            $deleted > 0 ? 'msg' : 'err',
            $deleted > 0 ? $deleted . ' akun spam berhasil dihapus.' : 'Belum ada akun spam yang dipilih/dihapus.'
        );

        return redirect()->to('/admin/spam-cleanup');
    }

    public function customers()
    {
        $page = max(1, (int)$this->request->getGet('page'));
        $search = trim((string)$this->request->getGet('q'));
        $db = db_connect();
        $userColumns = array_map('strtolower', $db->getFieldNames('user'));
        $hasCreatedAt = in_array('created_at', $userColumns, true);
        $hasUserId = in_array('id', $userColumns, true);
        $recentColumn = $hasCreatedAt ? 'created_at' : ($hasUserId ? 'id' : null);
        $recentSortAvailable = $recentColumn !== null;
        $hasRegistrationMethod = in_array('registration_method', $userColumns, true);
        $hasGoogleIdentityTable = $db->tableExists('user_google_identities');
        $hasSuspensionColumn = in_array('suspended_until', $userColumns, true);
        $sortOptions = [
            'name_asc' => 'Nama A–Z',
            'name_desc' => 'Nama Z–A',
            'email_asc' => 'Email A–Z',
            'email_desc' => 'Email Z–A',
        ];
        if ($recentSortAvailable) {
            $sortOptions = ['recent' => 'Pendaftaran terbaru', 'oldest' => 'Pendaftaran terlama'] + $sortOptions;
        }
        $sort = strtolower(trim((string)$this->request->getGet('sort')));
        if (!isset($sortOptions[$sort])) $sort = $recentSortAvailable ? 'recent' : 'name_asc';
        $statusOptions = ['all' => 'Semua status', 'active' => 'Sudah verifikasi', 'unverified' => 'Belum verifikasi'];
        if ($hasSuspensionColumn) $statusOptions['suspended'] = 'Ditangguhkan';
        $status = strtolower(trim((string)$this->request->getGet('status')));
        if (!isset($statusOptions[$status])) $status = 'all';
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $nowSql = $now->format('Y-m-d H:i:s');

        $select = 'u.email, u.role, u.active, u.suspended_until, u.suspension_reason, p.nama';
        if (in_array('created_at', $userColumns, true)) $select .= ', u.created_at AS registered_at';
        if ($hasRegistrationMethod) $select .= ', u.registration_method';
        if ($hasGoogleIdentityTable) $select .= ', g.id AS google_identity_id';
        $builder = $db->table('user u')
            ->select($select)
            ->join('pembeli p', 'p.email = u.email', 'left')
            ->whereIn('u.role', ['0', '4']);
        if ($hasGoogleIdentityTable) {
            $builder->join('user_google_identities g', "g.user_email = u.email AND g.provider = 'google'", 'left');
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('u.email', $search)
                ->orLike('p.nama', $search)
                ->groupEnd();
        }
        if ($status === 'active') {
            $builder->where('u.active', '1');
            if ($hasSuspensionColumn) {
                $builder->groupStart()
                    ->where('u.suspended_until IS NULL', null, false)
                    ->orWhere('u.suspended_until <=', $nowSql)
                    ->groupEnd();
            }
        } elseif ($status === 'unverified') {
            $builder->groupStart()
                ->where('u.active !=', '1')
                ->orWhere('u.active', null)
                ->groupEnd();
        } elseif ($status === 'suspended' && $hasSuspensionColumn) {
            $builder->where('u.suspended_until >', $nowSql);
        }
        $total = (clone $builder)->countAllResults();
        $pages = max(1, (int) ceil($total / 50));
        $page = min($page, $pages);
        if ($sort === 'recent' && $recentColumn !== null) {
            if ($hasCreatedAt) {
                $builder->orderBy('CASE WHEN u.created_at IS NULL THEN 1 ELSE 0 END', 'ASC', false)
                    ->orderBy('u.created_at', 'DESC');
                if ($hasUserId) $builder->orderBy('u.id', 'DESC');
                $builder->orderBy('u.email', 'ASC');
            } else {
                $builder->orderBy('u.' . $recentColumn, 'DESC')->orderBy('u.email', 'ASC');
            }
        } elseif ($sort === 'oldest' && $recentColumn !== null) {
            if ($hasCreatedAt) {
                $builder->orderBy('CASE WHEN u.created_at IS NULL THEN 1 ELSE 0 END', 'ASC', false)
                    ->orderBy('u.created_at', 'ASC');
                if ($hasUserId) $builder->orderBy('u.id', 'ASC');
                $builder->orderBy('u.email', 'ASC');
            } else {
                $builder->orderBy('u.' . $recentColumn, 'ASC')->orderBy('u.email', 'ASC');
            }
        } elseif ($sort === 'name_desc') {
            $builder->orderBy('p.nama', 'DESC')->orderBy('u.email', 'ASC');
        } elseif ($sort === 'email_asc') {
            $builder->orderBy('u.email', 'ASC');
        } elseif ($sort === 'email_desc') {
            $builder->orderBy('u.email', 'DESC');
        } else {
            $builder->orderBy('p.nama', 'ASC')->orderBy('u.email', 'ASC');
        }
        $rows = $builder->get(50, ($page - 1) * 50)->getResultArray();
        foreach ($rows as &$row) {
            $registeredVia = strtolower(trim((string) ($row['registration_method'] ?? '')));
            $isGoogleLinked = !empty($row['google_identity_id']);
            if (in_array($registeredVia, ['email', 'google'], true)) {
                $row['registration_method_label'] = $registeredVia === 'google' ? 'Google' : 'Email';
            } elseif ($isGoogleLinked) {
                $row['registration_method_label'] = 'Google tertaut';
            } else {
                $row['registration_method_label'] = 'Belum tercatat';
            }
            $row['registered_at_label'] = 'Belum tercatat';
            if (!empty($row['registered_at'])) {
                try {
                    $registeredAt = new \DateTimeImmutable((string) $row['registered_at'], new \DateTimeZone('UTC'));
                    $row['registered_at_label'] = $registeredAt->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('d M Y · H:i WIB');
                } catch (\Throwable) {
                    $row['registered_at_label'] = 'Waktu tidak valid';
                }
            }
            $row['suspension'] = null;
            if (!empty($row['suspended_until'])) {
                try {
                    $until = new \DateTimeImmutable((string) $row['suspended_until'], new \DateTimeZone('UTC'));
                    if ($until > $now) {
                        $row['suspension'] = [
                            'until' => $until->format('Y-m-d H:i:s'),
                            'reason' => (string) ($row['suspension_reason'] ?? ''),
                        ];
                    }
                } catch (\Throwable) {
                    // An invalid legacy timestamp is shown as not suspended; it is not rewritten here.
                }
            }
        }
        unset($row);

        return view('admin/customers', [
            'title' => 'Akun Pelanggan',
            'customers' => $rows,
            'search' => $search,
            'sort' => $sort,
            'sortOptions' => $sortOptions,
            'status' => $status,
            'statusOptions' => $statusOptions,
            'recentSortAvailable' => $recentSortAvailable,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'msg' => session()->getFlashdata('msg'),
            'err' => session()->getFlashdata('err'),
        ]);
    }

    public function customerDeletionRequests()
    {
        if ((string) session()->get('role') !== '1') return redirect()->to('/admin');
        $db = db_connect();
        if (! $db->tableExists('customer_account_deletion_requests')) {
            return view('admin/accountDeletionRequests', [
                'title' => 'Permintaan Penghapusan Akun', 'requests' => [], 'unavailable' => true,
            ]);
        }
        return view('admin/accountDeletionRequests', [
            'title' => 'Permintaan Penghapusan Akun',
            'requests' => $db->table('customer_account_deletion_requests')->orderBy('requested_at', 'DESC')->limit(100)->get()->getResultArray(),
            'unavailable' => false,
            'msg' => session()->getFlashdata('msg'),
            'err' => session()->getFlashdata('err'),
        ]);
    }

    public function actionResolveCustomerDeletionRequest(int $id)
    {
        if ((string) session()->get('role') !== '1' || $id < 1) return redirect()->to('/admin');
        $status = (string) $this->request->getPost('status');
        $confirmation = (string) $this->request->getPost('confirmation');
        $password = (string) $this->request->getPost('current_password');
        $note = trim((string) $this->request->getPost('resolution_note'));
        $expected = ['reviewed' => 'REVIEWED', 'completed' => 'DONE', 'retained' => 'RETAINED'][$status] ?? '';
        $admin = $this->userModel->findByEmailIdentity((string) session()->get('email'));
        if ($expected === '' || ! hash_equals($expected, $confirmation) || mb_strlen($note) < 5 || mb_strlen($note) > 500
            || empty($admin['sandi']) || ! password_verify($password, (string) $admin['sandi'])) {
            session()->setFlashdata('err', 'Status, konfirmasi, catatan, atau kata sandi admin tidak valid.');
            return redirect()->to('/admin/account-deletion-requests');
        }

        $db = db_connect();
        if (! $db->tableExists('customer_account_deletion_requests')) {
            session()->setFlashdata('err', 'Tabel permintaan belum tersedia. Jalankan migrasi terlebih dahulu.');
            return redirect()->to('/admin/account-deletion-requests');
        }
        $db->transBegin();
        $row = $db->query('SELECT id, status FROM customer_account_deletion_requests WHERE id = ? FOR UPDATE', [$id])->getRowArray();
        if (! $row || ! in_array((string) $row['status'], ['pending', 'reviewed'], true)) {
            $db->transRollback();
            session()->setFlashdata('err', 'Permintaan tidak ditemukan atau sudah ditutup.');
            return redirect()->to('/admin/account-deletion-requests');
        }
        $now = date('Y-m-d H:i:s');
        $data = [
            'status' => $status,
            'reviewed_at' => $now,
            'reviewed_by' => (string) session()->get('email'),
            'resolution_note' => $note,
        ];
        if (in_array($status, ['completed', 'retained'], true)) {
            $data['handled_at'] = $now;
            $data['handled_by'] = (string) session()->get('email');
        }
        $db->table('customer_account_deletion_requests')->where('id', $id)->update($data);
        if (! $db->transStatus()) {
            $db->transRollback();
            session()->setFlashdata('err', 'Perubahan status belum berhasil disimpan.');
            return redirect()->to('/admin/account-deletion-requests');
        }
        $db->transCommit();
        (new AuditLogService())->record([
            'actor_name' => (string) session()->get('nama'), 'actor_email' => (string) session()->get('email'),
            'role_label' => 'Developer', 'activity' => 'Meninjau permintaan penghapusan akun',
            'description' => 'Request #' . $id . ' ditandai ' . $status . '. Catatan: ' . $note,
            'method' => 'POST', 'url' => '/admin/account-deletion-requests/' . $id,
            'ip_address' => (string) $this->request->getIPAddress(), 'user_agent' => (string) $this->request->getUserAgent(),
        ]);
        session()->setFlashdata('msg', 'Status permintaan berhasil diperbarui. Penghapusan data tidak dijalankan otomatis oleh halaman ini.');
        return redirect()->to('/admin/account-deletion-requests');
    }

    public function actionSuspendCustomer()
    {
        $email = strtolower(trim((string)$this->request->getPost('email')));
        $days = (int)$this->request->getPost('days');
        $reason = trim((string)$this->request->getPost('reason'));
        $validEmail = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        $validReason = mb_strlen($reason) <= 500;
        $saved = $validEmail && $validReason
            && (new \App\Services\AccountSuspensionService())->suspendCustomer(
                $email,
                $days,
                $reason,
                (string)session()->get('email')
            );
        session()->setFlashdata($saved ? 'msg' : 'err', $saved
            ? 'Penangguhan akun berhasil disimpan.'
            : 'Penangguhan gagal. Periksa akun pelanggan, alasan, dan durasi (1–365 hari). Pastikan migrasi sudah dijalankan.');
        return redirect()->to('/admin/customers');
    }

    public function actionReinstateCustomer()
    {
        $email = strtolower(trim((string)$this->request->getPost('email')));
        $saved = filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && (new \App\Services\AccountSuspensionService())->reinstateCustomer($email);
        session()->setFlashdata($saved ? 'msg' : 'err', $saved
            ? 'Penangguhan akun berhasil diakhiri.'
            : 'Akun tidak ditemukan atau penangguhan tidak dapat diakhiri.');
        return redirect()->to('/admin/customers');
    }

    public function activityLog()
    {
        $service = new AuditLogService();

        return view('admin/activityLog', [
            'title' => 'Log Aktivitas Admin',
            'logs' => $service->getRecent(250),
        ]);
    }



}
