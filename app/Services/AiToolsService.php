<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AiSpecBatch;
use App\Models\AiSpecBatchItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\Voucher;
use App\Services\ProductSpecExtractor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AiToolsService
{
    /**
     * Semua tool dengan metadata: kategori + required Spatie permission.
     */
    /** Frasa khas tulisan AI (antislop). Dipakai cek "Gaya tulisan" di analisis SEO blog. */
    private const SLOP_PATTERNS = [
        'di era (digital|modern)', 'di zaman sekarang', 'dewasa ini', 'tidak hanya .{1,60}? tetapi juga',
        'bukan sekadar', 'mari kita', 'dalam artikel ini', 'artikel ini akan membahas', 'tanpa basa-basi',
        'penting untuk dicatat', 'perlu diingat bahwa', 'kesimpulannya', 'sebagai kesimpulan', 'semoga (bermanfaat|artikel ini)',
        'masa depan yang cerah', 'menurut para ahli', 'para (ahli|pakar) (mengatakan|menyebut)', 'revolusioner',
        'kelas dunia', 'tak tertandingi', 'game[ -]?changer', 'ke level berikutnya', 'next[ -]level', 'membuka potensi',
        'jujur saja', 'faktanya adalah', 'intinya adalah', 'seamless', 'unlock', 'elevate', 'delve',
    ];

    public const SENSITIVE_COLUMNS = ['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'access_token', 'midtrans_snap_token'];

    private array $toolRegistry = [
        'get_dashboard_stats'  => ['category' => 'read',    'permission' => 'dashboard'],
        'get_database_schema'  => ['category' => 'read',    'permission' => 'dashboard'],
        'run_select_query'     => ['category' => 'read',    'permission' => 'dashboard'],
        'query_orders'         => ['category' => 'read',    'permission' => 'order-page'],
        'query_products'       => ['category' => 'read',    'permission' => 'product-page'],
        'query_users'          => ['category' => 'read',    'permission' => 'user-page'],
        'query_vouchers'       => ['category' => 'read',    'permission' => 'voucher-page'],
        'analyze_orders'       => ['category' => 'analyze', 'permission' => 'laporan-orders'],
        'analyze_products'     => ['category' => 'analyze', 'permission' => 'laporan-products'],
        'analyze_sales'        => ['category' => 'analyze', 'permission' => 'laporan-sales'],
        'analyze_stock'        => ['category' => 'analyze', 'permission' => 'laporan-stock'],
        'analyze_funnel'       => ['category' => 'analyze', 'permission' => 'laporan-products'],
        'create_product'         => ['category' => 'create',  'permission' => 'product-create'],
        'create_voucher'         => ['category' => 'create',  'permission' => 'voucher-create'],
        'query_activity_logs'    => ['category' => 'read',    'permission' => 'activity-log-page'],
        'get_blog_metadata'      => ['category' => 'read',    'permission' => 'blog-page'],
        'analyze_blog_seo'       => ['category' => 'analyze', 'permission' => 'blog-page'],
        'create_blog_post'       => ['category' => 'create',  'permission' => 'blog-post-create'],
        'update_blog_post'       => ['category' => 'edit',    'permission' => 'blog-post-edit'],
        'update_blog_post_status'=> ['category' => 'edit',    'permission' => 'blog-post-edit'],
        'update_order_status'    => ['category' => 'edit',    'permission' => 'order-page'],
        'update_product'         => ['category' => 'edit',    'permission' => 'product-edit'],
        'update_product_stock'   => ['category' => 'edit',    'permission' => 'product-edit'],
        'update_product_price'   => ['category' => 'edit',    'permission' => 'product-edit'],
        'check_spec_selection'   => ['category' => 'read',    'permission' => 'product-edit'],
        'get_spec_batch'         => ['category' => 'read',    'permission' => 'product-edit'],
        'start_spec_batch'       => ['category' => 'edit',    'permission' => 'product-edit'],
        'apply_spec_batch'       => ['category' => 'edit',    'permission' => 'product-edit'],
        'revert_spec_batch'      => ['category' => 'edit',    'permission' => 'product-edit'],
        'cancel_spec_batch'      => ['category' => 'edit',    'permission' => 'product-edit'],
        'update_product_specs'   => ['category' => 'edit',    'permission' => 'product-edit'],
        'update_user_role'       => ['category' => 'edit',    'permission' => 'user-edit'],
        'toggle_user_active'     => ['category' => 'edit',    'permission' => 'user-toggle-active'],
        'toggle_voucher_active'  => ['category' => 'edit',    'permission' => 'voucher-edit'],
        'delete_product'         => ['category' => 'delete',  'permission' => 'product-delete'],
        'delete_user'            => ['category' => 'delete',  'permission' => 'user-delete'],
        'delete_voucher'         => ['category' => 'delete',  'permission' => 'voucher-delete'],
    ];

    /**
     * Tabel yang bisa diakses AI → permission Spatie yang dibutuhkan.
     */
    private array $tableAccessMap = [
        'orders'                   => 'order-page',
        'order_items'              => 'order-page',
        'order_status_histories'   => 'order-page',
        'products'                 => 'product-page',
        'product_skus'             => 'product-page',
        'product_images'           => 'product-page',
        'product_attributes'       => 'product-page',
        'product_attribute_values' => 'product-page',
        'product_reviews'          => 'product-page',
        'discounts'                => 'product-page',
        'discount_items'           => 'product-page',
        'gaming_pcs'               => 'product-page',
        'pc_packages'              => 'product-page',
        'pc_package_items'         => 'product-page',
        'pc_package_types'         => 'pc-option-page',
        'pc_budget_tiers'          => 'pc-option-page',
        'pc_builder_categories'    => 'pc-builder-category-page',
        'pc_builder_category_components' => 'pc-builder-category-page',
        'product_compatibilities'  => 'pc-compatibility-page',
        'categories'               => 'category-page',
        'searching_categories'     => 'category-page',
        'brands'                   => 'brand-page',
        'users'                    => 'user-page',
        'addresses'                => 'user-page',
        'user_points'              => 'user-page',
        'vouchers'                 => 'voucher-page',
        'voucher_usages'           => 'voucher-page',
        'voucher_products'         => 'voucher-page',
        'blog_posts'               => 'blog-page',
        'blog_categories'          => 'blog-page',
        'blog_tags'                => 'blog-page',
        'blog_post_category'       => 'blog-page',
        'blog_post_tag'            => 'blog-page',
        'job_postings'             => 'job-posting-page',
        'job_applications'         => 'job-application-page',
        'job_categories'           => 'job-category-page',
        'events'                   => 'landingpage-event-page',
        'event_products'           => 'landingpage-event-page',
        'testimonials'             => 'landingpage-testimonial-page',
        'why_choose_us'            => 'landingpage-why-choose-us-page',
        'partner_brand_sections'   => 'landingpage-partner-brand-page',
        'featured_sections'        => 'landingpage-featured-section-page',
        'footers'                  => 'landingpage-footer-page',
        'headers'                  => 'landingpage-header-page',
        'help_supports'            => 'landingpage-help-support-page',
        'pc_builder_sections'      => 'landingpage-pc-builder-page',
        'appearances'              => 'appearance-edit',
        'activity_logs'            => 'activity-log-page',
    ];

    /**
     * Peta kategori ke field permission di chat_ai_role_permissions.
     */
    private array $categoryMap = [
        'read'    => 'can_read',
        'analyze' => 'can_analyze',
        'create'  => 'can_create',
        'edit'    => 'can_edit',
        'delete'  => 'can_delete',
    ];

    /**
     * Kembalikan tool declarations yang boleh dipakai user ini.
     * Layer 1: chat_ai_role_permissions, Layer 2: $user->can(permission).
     */
    public function getAvailableTools(User $user): array
    {
        $settings    = StoreSetting::allAsArray();
        $rolePerms   = json_decode($settings['chat_ai_role_permissions'] ?? '{}', true) ?? [];
        $roleName    = $user->getRoleNames()->first() ?? 'user';
        $roleConfig  = $rolePerms[$roleName] ?? ['enabled' => false];

        if (empty($roleConfig['enabled'])) {
            return [];
        }

        $allowed = [];
        foreach ($this->toolRegistry as $toolName => $meta) {
            $categoryField = $this->categoryMap[$meta['category']] ?? null;
            if (!$categoryField) continue;

            // Layer 1: category permission dari Chat AI settings
            if (empty($roleConfig[$categoryField])) continue;

            // Layer 2: Spatie permission
            if (!$user->can($meta['permission'])) continue;

            $allowed[] = $toolName;
        }

        return $this->buildDeclarations($allowed);
    }

    /**
     * Eksekusi satu tool. Cek ulang permission sebelum eksekusi.
     * Return: ['result' => mixed, 'requires_confirmation' => bool, 'confirmation_message' => string]
     */
    public function execute(string $toolName, array $args, User $user): array
    {
        // Security double-check
        if (!isset($this->toolRegistry[$toolName])) {
            return ['result' => 'Tool tidak ditemukan.', 'requires_confirmation' => false, 'confirmation_message' => ''];
        }

        $meta = $this->toolRegistry[$toolName];
        $rolePerms  = json_decode(StoreSetting::get('chat_ai_role_permissions', '{}'), true) ?? [];
        $roleName   = $user->getRoleNames()->first() ?? 'user';
        $roleConfig = $rolePerms[$roleName] ?? ['enabled' => false];
        $catField   = $this->categoryMap[$meta['category']] ?? null;

        if (empty($roleConfig['enabled']) || empty($roleConfig[$catField]) || !$user->can($meta['permission'])) {
            return ['result' => 'Akses ditolak.', 'requires_confirmation' => false, 'confirmation_message' => ''];
        }

        // Tools yang cuma redirect ke form — nggak perlu konfirmasi
        $redirectTools = ['create_blog_post', 'create_product'];
        $needsConfirm = in_array($meta['category'], ['edit', 'delete', 'create']) && !in_array($toolName, $redirectTools);

        if ($needsConfirm && empty($args['_confirmed'])) {
            $msg = $this->buildConfirmationMessage($toolName, $args + ['_user' => $user]);
            return ['result' => null, 'requires_confirmation' => true, 'confirmation_message' => $msg];
        }

        // Hapus flag internal, inject user untuk tools yang butuh
        unset($args['_confirmed']);
        $args['_user'] = $user;

        $result = $this->runTool($toolName, $args);

        // Aksi yang mengubah data dicatat seperti aksi lewat panel biasa
        if ($needsConfirm && is_array($result) && empty($result['error'])) {
            $this->logAction($toolName, $meta['category'], $args, $result, $user);
        }

        return ['result' => $result, 'requires_confirmation' => false, 'confirmation_message' => ''];
    }

    // ─── Tool Runners ─────────────────────────────────────────────────────────

    private function runTool(string $toolName, array $args): mixed
    {
        return match ($toolName) {
            'get_dashboard_stats'  => $this->getDashboardStats(),
            'get_database_schema'  => $this->getDatabaseSchema($args['_user']),
            'run_select_query'     => $this->runSelectQuery($args['query'] ?? '', $args['_user']),
            'query_orders'         => $this->queryOrders($args),
            'query_products'       => $this->queryProducts($args),
            'query_users'          => $this->queryUsers($args),
            'query_vouchers'       => $this->queryVouchers($args),
            'query_activity_logs'  => $this->queryActivityLogs($args),
            'analyze_orders'       => $this->analyzeOrders($args),
            'analyze_products'     => $this->analyzeProducts($args),
            'analyze_sales'        => $this->analyzeSales($args),
            'analyze_stock'        => $this->analyzeStock($args),
            'analyze_funnel'       => $this->analyzeFunnel($args),
            'create_product'         => $this->createProduct($args),
            'create_voucher'         => $this->createVoucher($args),
            'get_blog_metadata'       => $this->getBlogMetadata(),
            'analyze_blog_seo'        => $this->analyzeBlogSeo($args),
            'create_blog_post'        => $this->createBlogPost($args),
            'update_blog_post'        => $this->updateBlogPost($args),
            'update_blog_post_status' => $this->updateBlogPostStatus($args),
            'update_order_status'    => $this->updateOrderStatus($args),
            'update_product'         => $this->updateProduct($args),
            'update_product_stock'   => $this->updateProductStock($args),
            'update_product_price'   => $this->updateProductPrice($args),
            'check_spec_selection'   => $this->checkSpecSelection($args),
            'get_spec_batch'         => $this->getSpecBatch($args),
            'start_spec_batch'       => $this->startSpecBatch($args),
            'apply_spec_batch'       => $this->applySpecBatch($args),
            'revert_spec_batch'      => $this->revertSpecBatch($args),
            'cancel_spec_batch'      => $this->cancelSpecBatch($args),
            'update_product_specs'   => $this->updateProductSpecs($args),
            'update_user_role'       => $this->updateUserRole($args),
            'toggle_user_active'     => $this->toggleUserActive($args),
            'toggle_voucher_active'  => $this->toggleVoucherActive($args),
            'delete_product'         => $this->deleteProduct($args),
            'delete_user'            => $this->deleteUser($args),
            'delete_voucher'         => $this->deleteVoucher($args),
            default                => 'Tool tidak dikenal.',
        };
    }

    // ─── Dynamic Query Tools ──────────────────────────────────────────────────

    /** Semua tabel yang boleh dibaca AI; dipakai juga oleh command ai:readonly-user. */
    public function readableTables(): array
    {
        return array_keys($this->tableAccessMap);
    }

    /**
     * Query bebas dari AI jalan lewat user MySQL yang hanya punya SELECT ke tabel/kolom yang diizinkan,
     * jadi kalau guard regex kebobolan, MySQL yang menolak. Belum dikonfigurasi = koneksi utama.
     */
    private function readonlyDb(): \Illuminate\Database\Connection
    {
        if (config('database.connections.ai_readonly.username')) {
            return DB::connection('ai_readonly');
        }
        // sekali sehari saja, biar log tidak penuh di hosting tanpa akses root
        if (\Illuminate\Support\Facades\Cache::add('ai_readonly_warned', true, now()->addDay())) \Illuminate\Support\Facades\Log::warning('AI Chat: koneksi ai_readonly belum diatur, query AI memakai koneksi utama. Jalankan php artisan ai:readonly-user.');
        return DB::connection();
    }

    private function getAccessibleTables(User $user): array
    {
        $accessible = [];
        foreach ($this->tableAccessMap as $table => $permission) {
            if ($user->can($permission)) {
                $accessible[] = $table;
            }
        }
        return $accessible;
    }

    private function getDatabaseSchema(User $user): array
    {
        $tables = $this->getAccessibleTables($user);
        $schema = [];

        foreach ($tables as $table) {
            try {
                // lewat koneksi read-only: kolom tanpa izin otomatis tidak muncul
                $columns = $this->readonlyDb()->select("SHOW COLUMNS FROM `{$table}`");
                $schema[] = [
                    'table'   => $table,
                    'columns' => array_map(fn($c) => [
                        'name' => $c->Field,
                        'type' => $c->Type,
                        'null' => $c->Null,
                    ], $columns),
                ];
            } catch (\Exception) {
                // skip tabel yang tidak ada
            }
        }

        return ['tables' => $schema, 'accessible_table_names' => $tables];
    }

    private function runSelectQuery(string $sql, User $user): array
    {
        $sql = trim($sql);

        if (empty($sql)) {
            return ['error' => 'Query kosong.'];
        }

        // Hanya izinkan SELECT
        if (!preg_match('/^select\s/i', $sql)) {
            return ['error' => 'Hanya SELECT query yang diizinkan.'];
        }

        // Blokir keyword berbahaya
        $blocked = ['insert', 'update', 'delete', 'drop', 'truncate', 'alter', 'create', 'exec', 'execute', 'replace', 'grant', 'revoke', 'load_file', 'into outfile', 'into dumpfile', 'union', 'information_schema', 'sleep', 'benchmark', 'pg_sleep'];
        foreach ($blocked as $word) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $sql)) {
                return ['error' => "Keyword berbahaya ditemukan: '{$word}'."];
            }
        }

        // Blokir subquery dan komentar SQL (potensi bypass)
        if (str_contains($sql, '--') || str_contains($sql, '/*') || preg_match('/\(\s*select\s/i', $sql)) {
            return ['error' => 'Subquery dan komentar SQL tidak diizinkan.'];
        }

        // Kolom rahasia tidak boleh disebut sama sekali (termasuk lewat alias)
        foreach (self::SENSITIVE_COLUMNS as $col) {
            if (preg_match('/\b' . $col . '\b/i', $sql)) {
                return ['error' => "Kolom '{$col}' tidak boleh diakses."];
            }
        }

        // Cek akses tabel: ekstrak nama tabel dari query dan validasi
        $accessibleTables = $this->getAccessibleTables($user);
        $usedTables = $this->extractTableNames($sql);
        $denied = array_diff($usedTables, $accessibleTables);

        // Parser FROM/JOIN bisa dilewati (FROM a, b / FROM (b)), jadi tolak juga
        // setiap kata yang sama dengan nama tabel yang tidak boleh diakses.
        $forbidden = array_diff(Schema::getTableListing(schemaQualified: false), $accessibleTables);
        foreach ($forbidden as $table) {
            if (preg_match('/\b' . preg_quote($table, '/') . '\b/i', $sql)) {
                $denied[] = $table;
            }
        }

        if (!empty($denied)) {
            return ['error' => 'Akses ditolak ke tabel: ' . implode(', ', array_unique($denied))];
        }

        // Paksa LIMIT maksimal 100 jika tidak ada
        if (!preg_match('/\blimit\s+\d+/i', $sql)) {
            $sql .= ' LIMIT 100';
        } else {
            // Pastikan LIMIT tidak melebihi 100
            $sql = preg_replace_callback('/\blimit\s+(\d+)/i', function ($m) {
                return 'LIMIT ' . min((int) $m[1], 100);
            }, $sql);
        }

        try {
            // batas 5 detik per query supaya AI tidak bisa membebani database
            $sql     = preg_replace('/^select\s/i', 'SELECT /*+ MAX_EXECUTION_TIME(5000) */ ', $sql);
            $results = $this->readonlyDb()->select($sql);
            // SELECT * tetap memuat kolom rahasia, buang sebelum dikirim ke provider AI
            $rows    = array_map(fn($r) => array_diff_key((array) $r, array_flip(self::SENSITIVE_COLUMNS)), $results);

            return [
                'row_count' => count($rows),
                'rows'      => $rows,
            ];
        } catch (\Exception $e) {
            return ['error' => 'Query gagal: ' . $e->getMessage()];
        }
    }

    private function extractTableNames(string $sql): array
    {
        $tables = [];

        // FROM table, FROM `table`
        preg_match_all('/\bfrom\s+`?(\w+)`?/i', $sql, $m1);
        // JOIN table, JOIN `table`
        // tanpa \b di depan supaya STRAIGHT_JOIN ikut tertangkap
        preg_match_all('/join\s+`?(\w+)`?/i', $sql, $m2);

        foreach (array_merge($m1[1] ?? [], $m2[1] ?? []) as $t) {
            $tables[] = strtolower($t);
        }

        return array_unique($tables);
    }

    // ─── Dashboard & Structured Queries ──────────────────────────────────────

    private function getDashboardStats(): array
    {
        return [
            'total_orders'         => Order::count(),
            'orders_today'         => Order::whereDate('created_at', today())->count(),
            'orders_pending'       => Order::where('status', 'pending')->count(),
            'total_revenue'        => Order::where('status', 'completed')->sum('grand_total'),
            'revenue_today'        => Order::where('status', 'completed')->whereDate('created_at', today())->sum('grand_total'),
            'total_products'       => Product::count(),
            'low_stock_products'   => Product::whereHas('skus', fn($q) => $q->where('stock', '<=', 5))->count(),
            'total_users'          => User::role('user')->count(),
        ];
    }

    private function queryOrders(array $args): array
    {
        $query = Order::with(['user', 'items'])->latest();

        if (!empty($args['status'])) {
            $query->where('status', $args['status']);
        }
        if (!empty($args['date_from'])) {
            $query->whereDate('created_at', '>=', $args['date_from']);
        }
        if (!empty($args['date_to'])) {
            $query->whereDate('created_at', '<=', $args['date_to']);
        }
        if (!empty($args['search'])) {
            $query->where('order_number', 'like', "%{$args['search']}%");
        }

        $orders = $query->limit($args['limit'] ?? 10)->get();

        return $orders->map(fn($o) => [
            'id'           => $o->id,
            'order_number' => $o->order_number,
            'status'       => $o->status,
            'grand_total' => $o->grand_total,
            'created_at'   => $o->created_at->format('d/m/Y H:i'),
            'user_name'    => $o->user?->name ?? 'Guest',
        ])->toArray();
    }

    private function queryProducts(array $args): array
    {
        $query = Product::with(['skus', 'category', 'brand'])->latest();

        if (!empty($args['search'])) {
            $query->where('name', 'like', "%{$args['search']}%");
        }
        if (!empty($args['category_id'])) {
            $query->where('category_id', $args['category_id']);
        }
        if (!empty($args['low_stock'])) {
            $query->whereHas('skus', fn($q) => $q->where('stock', '<=', $args['low_stock']));
        }

        $products = $query->limit($args['limit'] ?? 10)->get();

        return $products->map(fn($p) => [
            'id'           => $p->id,
            'name'         => $p->name,
            'category'     => $p->category?->name,
            'brand'        => $p->brand?->name,
            'total_stock'  => $p->skus->sum('stock'),
            'min_price'    => $p->skus->min('price'),
        ])->toArray();
    }

    private function queryUsers(array $args): array
    {
        $query = User::latest();

        if (!empty($args['search'])) {
            $query->where(function ($q) use ($args) {
                $q->where('name', 'like', "%{$args['search']}%")
                  ->orWhere('email', 'like', "%{$args['search']}%");
            });
        }
        if (!empty($args['role'])) {
            $query->role($args['role']);
        }

        $users = $query->limit($args['limit'] ?? 10)->get();

        return $users->map(fn($u) => [
            'id'         => $u->id,
            'name'       => $u->name,
            'email'      => $u->email,
            'roles'      => $u->getRoleNames(),
            'created_at' => $u->created_at->format('d/m/Y'),
        ])->toArray();
    }

    private function queryVouchers(array $args): array
    {
        $query = Voucher::latest();
        if (!empty($args['search'])) {
            $query->where('code', 'like', "%{$args['search']}%");
        }

        return $query->limit($args['limit'] ?? 10)->get()->map(fn($v) => [
            'id'          => $v->id,
            'code'        => $v->code,
            'type'        => $v->type,
            'value'       => $v->value,
            'is_active'   => $v->is_active,
            'usage_count' => $v->usages_count ?? 0,
        ])->toArray();
    }

    private function queryActivityLogs(array $args): array
    {
        $query = ActivityLog::with('user')->latest();

        if (!empty($args['module'])) {
            $query->where('module', $args['module']);
        }
        if (!empty($args['action'])) {
            $query->where('action', $args['action']);
        }
        if (!empty($args['search'])) {
            $query->where(function ($q) use ($args) {
                $q->where('description', 'like', "%{$args['search']}%")
                  ->orWhere('actor_label', 'like', "%{$args['search']}%")
                  ->orWhere('subject_label', 'like', "%{$args['search']}%");
            });
        }
        if (!empty($args['date_from'])) {
            $query->whereDate('created_at', '>=', $args['date_from']);
        }
        if (!empty($args['date_to'])) {
            $query->whereDate('created_at', '<=', $args['date_to']);
        }

        return $query->limit($args['limit'] ?? 15)->get()->map(fn($log) => [
            'id'            => $log->id,
            'actor'         => $log->actor_label,
            'module'        => $log->module,
            'action'        => $log->action,
            'description'   => $log->description,
            'subject'       => $log->subject_label,
            'created_at'    => $log->created_at->format('d/m/Y H:i'),
        ])->toArray();
    }

    private function analyzeOrders(array $args): array
    {
        $period = $args['period'] ?? 'month';
        $query  = Order::where('status', 'completed');

        $this->applyPeriodFilter($query, $period);

        return [
            'period'         => $period,
            'total_orders'   => (clone $query)->count(),
            'total_revenue'  => (clone $query)->sum('grand_total'),
            'average_order'  => (clone $query)->avg('grand_total'),
            'by_status'      => Order::select('status', DB::raw('count(*) as total'))
                ->groupBy('status')->get()->toArray(),
        ];
    }

    private function analyzeProducts(array $args): array
    {
        return [
            'total_products'     => Product::count(),
            'out_of_stock'       => Product::whereHas('skus', fn($q) => $q->where('stock', 0))->count(),
            'low_stock'          => Product::whereHas('skus', fn($q) => $q->where('stock', '>', 0)->where('stock', '<=', 5))->count(),
            'top_selling'        => DB::table('order_items')
                ->join('product_skus', 'order_items.product_sku_id', '=', 'product_skus.id')
                ->join('products', 'product_skus.product_id', '=', 'products.id')
                ->select('products.name', DB::raw('sum(order_items.quantity) as total_sold'))
                ->groupBy('products.id', 'products.name')
                ->orderByDesc('total_sold')
                ->limit(5)
                ->get()->toArray(),
        ];
    }

    /** Order yang sudah dibayar dihitung sebagai penjualan (belum bayar & batal tidak). */
    private const PAID_STATUSES = ['paid', 'processing', 'shipping', 'completed'];

    /**
     * Periode berjalan vs periode sebelumnya dengan panjang yang sama
     * (bulan ini s.d. hari ini vs bulan lalu s.d. tanggal yang sama).
     *
     * @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon} [mulai, akhir, mulai sebelumnya, akhir sebelumnya]
     */
    private function periodWindows(string $period): array
    {
        $now  = now();
        $unit = in_array($period, ['today', 'week', 'year'], true) ? $period : 'month';
        $unit = $unit === 'today' ? 'day' : $unit;
        $from = $now->copy()->startOf($unit);

        return [$from, $now, $from->copy()->sub($unit, 1), $now->copy()->sub($unit, 1)];
    }

    private function salesBetween(Carbon $from, Carbon $to): array
    {
        $q = Order::whereIn('status', self::PAID_STATUSES)->whereBetween('created_at', [$from, $to]);
        return ['revenue' => (float) (clone $q)->sum('grand_total'), 'orders' => (clone $q)->count()];
    }

    private function topProducts(Carbon $from, Carbon $to, int $limit = 5): array
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', self::PAID_STATUSES)
            ->whereBetween('orders.created_at', [$from, $to])
            ->groupBy('order_items.product_name')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get([
                'order_items.product_name as name',
                DB::raw('SUM(order_items.quantity) as qty'),
                DB::raw('SUM(order_items.quantity * order_items.price_at_purchase) as revenue'),
            ])
            ->map(fn ($r) => ['name' => $r->name, 'qty' => (int) $r->qty, 'revenue' => (float) $r->revenue])
            ->all();
    }

    private static function growth(float $now, float $before): ?float
    {
        return $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
    }

    private function analyzeSales(array $args): array
    {
        $period = $args['period'] ?? 'month';
        [$from, $to, $prevFrom, $prevTo] = $this->periodWindows($period);
        $cur  = $this->salesBetween($from, $to);
        $prev = $this->salesBetween($prevFrom, $prevTo);

        return [
            'period'          => $period,
            'range'           => $from->format('j M') . ' - ' . $to->format('j M Y'),
            'total_revenue'   => $cur['revenue'],
            'total_orders'    => $cur['orders'],
            'avg_per_order'   => $cur['orders'] ? round($cur['revenue'] / $cur['orders']) : 0,
            'previous_period' => $prev + ['range' => $prevFrom->format('j M') . ' - ' . $prevTo->format('j M Y')],
            'revenue_growth_pct' => self::growth($cur['revenue'], $prev['revenue']),
            'orders_growth_pct'  => self::growth($cur['orders'], $prev['orders']),
            'top_products'    => $this->topProducts($from, $to),
            'note'            => 'Penjualan = order berstatus paid, processing, shipping, completed.',
        ];
    }

    /**
     * Corong produk: dilihat → masuk keranjang → terjual. Menemukan produk yang ramai dilihat tapi tidak laku.
     */
    private function analyzeFunnel(array $args): array
    {
        $days = max(1, min(90, (int) ($args['days'] ?? 30)));
        $from = now()->subDays($days);

        $events = DB::table('product_events')
            ->join('products', 'products.id', '=', 'product_events.product_id')
            ->where('product_events.created_at', '>=', $from)
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('views')
            ->limit(30)
            ->get([
                'products.id', 'products.name',
                DB::raw("SUM(product_events.event_type = 'view') as views"),
                DB::raw("SUM(product_events.event_type = 'cart_add') as carts"),
            ]);

        $sold = DB::table('order_items')
            ->join('product_skus', 'product_skus.id', '=', 'order_items.product_sku_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', self::PAID_STATUSES)
            ->where('orders.created_at', '>=', $from)
            ->whereIn('product_skus.product_id', $events->pluck('id'))
            ->groupBy('product_skus.product_id')
            ->pluck(DB::raw('SUM(order_items.quantity)'), 'product_skus.product_id');

        $rows = $events->map(fn ($e) => [
            'name'  => $e->name,
            'views' => (int) $e->views,
            'carts' => (int) $e->carts,
            'sold'  => (int) ($sold[$e->id] ?? 0),
        ]);

        return [
            'days'          => $days,
            'total_views'   => (int) DB::table('product_events')->where('created_at', '>=', $from)->where('event_type', 'view')->count(),
            'total_carts'   => (int) DB::table('product_events')->where('created_at', '>=', $from)->where('event_type', 'cart_add')->count(),
            'most_viewed'   => $rows->take(10)->values()->all(),
            // ramai dilihat (≥ 20) tapi tidak terjual: kandidat cek harga, foto, deskripsi, atau diskon
            'viewed_not_sold' => $rows->where('views', '>=', 20)->where('sold', 0)->take(5)->values()->all(),
            // sudah masuk keranjang tapi tidak dibeli: kandidat voucher/ongkir/checkout bermasalah
            'carted_not_sold' => $rows->where('carts', '>', 0)->where('sold', 0)->sortByDesc('carts')->take(5)->values()->all(),
        ];
    }

    /**
     * Gambaran toko untuk system prompt AI, disaring sesuai permission user.
     * Data di-cache 10 menit supaya tiap pesan tidak menambah beban query.
     */
    public function storeSnapshot(User $user): string
    {
        $d = \Illuminate\Support\Facades\Cache::remember('ai_store_snapshot', 600, function () {
            [$from, $to, $prevFrom, $prevTo] = $this->periodWindows('month');
            $cur  = $this->salesBetween($from, $to);
            $prev = $this->salesBetween($prevFrom, $prevTo);
            $now  = now();

            return [
                'sales' => [$cur, $prev, self::growth($cur['revenue'], $prev['revenue'])],
                'top'   => $this->topProducts($now->copy()->subDays(30), $now),
                'todo'  => Order::whereIn('status', ['pending', 'reviewing', 'paid'])->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status')->all(),
                'discounts' => \App\Models\Discount::where('is_active', true)->whereDate('start_date', '<=', $now)->whereDate('end_date', '>=', $now)
                    ->orderBy('end_date')->limit(5)->get(['title', 'end_date'])->map(fn ($x) => "{$x->title} (s.d. {$x->end_date->format('j M')})")->all(),
                'vouchers' => Voucher::where('is_active', true)
                    ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $now))
                    ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $now))
                    ->limit(5)->pluck('code')->all(),
                'stock' => $this->analyzeStock([]),
            ];
        });

        $rp    = fn ($v) => 'Rp ' . number_format($v, 0, ',', '.');
        $lines = [];

        if ($user->can('laporan-sales')) {
            [$cur, $prev, $g] = $d['sales'];
            $lines[] = "- Penjualan bulan ini s.d. hari ini: {$cur['orders']} order, {$rp($cur['revenue'])}. Periode sama bulan lalu: {$prev['orders']} order, {$rp($prev['revenue'])}" . ($g !== null ? " ({$g}%)." : '.');
        }
        if ($user->can('laporan-products') && $d['top']) {
            $lines[] = '- Terlaris 30 hari: ' . implode('; ', array_map(fn ($p) => "{$p['name']} ({$p['qty']} unit)", $d['top'])) . '.';
        }
        if ($user->can('order-page')) {
            $t = $d['todo'];
            $lines[] = '- Order perlu tindakan: ' . ($t['pending'] ?? 0) . ' belum bayar, ' . ($t['reviewing'] ?? 0) . ' menunggu verifikasi, ' . ($t['paid'] ?? 0) . ' sudah bayar dan perlu diproses.';
        }
        if ($user->can('product-page')) {
            $lines[] = '- Diskon aktif: ' . ($d['discounts'] ? implode(', ', $d['discounts']) : 'tidak ada') . '.';
        }
        if ($user->can('voucher-page')) {
            $lines[] = '- Voucher aktif: ' . ($d['vouchers'] ? implode(', ', $d['vouchers']) : 'tidak ada') . '.';
        }
        if ($user->can('laporan-stock')) {
            $lines[] = "- Stok: {$d['stock']['products_out_of_stock']} produk habis, {$d['stock']['products_low_stock']} menipis (≤ 5).";
        }

        return implode("\n", $lines);
    }

    private function analyzeStock(array $args): array
    {
        return [
            'products_out_of_stock' => Product::whereHas('skus', fn($q) => $q->where('stock', 0))->count(),
            'products_low_stock'    => Product::whereHas('skus', fn($q) => $q->where('stock', '>', 0)->where('stock', '<=', 5))->count(),
            'low_stock_list'        => Product::whereHas('skus', fn($q) => $q->where('stock', '<=', 5))
                ->with('skus')->get()->map(fn($p) => [
                    'name'  => $p->name,
                    'stock' => $p->skus->sum('stock'),
                ])->sortBy('stock')->values()->take(10)->toArray(),
        ];
    }

    private function createProduct(array $args): array
    {
        $params = http_build_query(array_filter([
            'name'     => $args['name']     ?? null,
            'category' => $args['category'] ?? null,
        ]));
        return [
            'message'  => "Produk kompleks perlu dibuat melalui form. Buka halaman Produk → Tambah Produk.",
            'redirect' => '/admin/products/create' . ($params ? '?' . $params : ''),
            'field_values'  => array_filter([
                'Nama'      => $args['name']        ?? null,
                'Kategori'  => $args['category']    ?? null,
                'Harga'     => $args['price']        ?? null,
                'Deskripsi' => $args['description'] ?? null,
            ]),
        ];
    }

    private function createVoucher(array $args): array
    {
        $required = ['code', 'type', 'value'];
        foreach ($required as $f) {
            if (empty($args[$f])) {
                return ['error' => "Field '{$f}' wajib diisi untuk membuat voucher."];
            }
        }

        if (!in_array($args['type'], ['percentage', 'fixed'])) {
            return ['error' => "Tipe voucher harus 'percentage' atau 'fixed'."];
        }

        if ($args['type'] === 'percentage' && (float)$args['value'] > 100) {
            return ['error' => 'Diskon persentase tidak boleh lebih dari 100%.'];
        }

        if (\App\Models\Voucher::where('code', strtoupper($args['code']))->exists()) {
            return ['error' => "Kode voucher '{$args['code']}' sudah digunakan."];
        }

        $voucher = \App\Models\Voucher::create([
            'code'           => strtoupper($args['code']),
            'name'           => $args['name'] ?? 'Voucher ' . strtoupper($args['code']),
            'discount_type'  => $args['type'],
            'discount_value' => (float) $args['value'],
            'min_order'      => (float) ($args['min_purchase'] ?? 0),
            'max_discount'   => isset($args['max_discount']) ? (float) $args['max_discount'] : null,
            'quota'          => isset($args['usage_limit']) ? (int) $args['usage_limit'] : null,
            'start_date'     => $args['valid_from'] ?? now()->toDateString(),
            'end_date'       => $args['valid_until'] ?? null,
            'is_active'      => true,
        ]);

        return [
            'success' => true,
            'message' => "Voucher **{$voucher->code}** berhasil dibuat. Diskon {$args['type']} sebesar {$args['value']}" . ($args['type'] === 'percentage' ? '%' : ' rupiah') . ".",
        ];
    }

    private function updateProductStock(array $args): array
    {
        $sku = \App\Models\ProductSku::find($args['sku_id'] ?? '');
        if (!$sku) {
            // Coba cari berdasarkan sku_code
            $sku = \App\Models\ProductSku::where('sku_code', $args['sku_code'] ?? '')->first();
        }
        if (!$sku) return ['error' => 'SKU produk tidak ditemukan.'];

        $old = $sku->stock;
        $sku->update(['stock' => max(0, (int) $args['new_stock'])]);

        return [
            'success'    => true,
            'sku_code'   => $sku->sku_code,
            'old_stock'  => $old,
            'new_stock'  => $sku->stock,
            'message'    => "Stok SKU {$sku->sku_code} diubah dari {$old} → {$sku->stock}.",
        ];
    }

    private function updateProductPrice(array $args): array
    {
        $sku = \App\Models\ProductSku::find($args['sku_id'] ?? '');
        if (!$sku) {
            $sku = \App\Models\ProductSku::where('sku_code', $args['sku_code'] ?? '')->first();
        }
        if (!$sku) return ['error' => 'SKU produk tidak ditemukan.'];

        $old = $sku->price;
        $sku->update(['price' => max(0, (float) $args['new_price'])]);
        $formatted = number_format($sku->price, 0, ',', '.');

        return [
            'success'   => true,
            'sku_code'  => $sku->sku_code,
            'old_price' => $old,
            'new_price' => $sku->price,
            'message'   => "Harga SKU {$sku->sku_code} diubah dari Rp " . number_format($old, 0, ',', '.') . " → Rp {$formatted}.",
        ];
    }

    private function updateUserRole(array $args): array
    {
        $user = User::find($args['user_id'] ?? '');
        if (!$user) return ['error' => 'User tidak ditemukan.'];

        if ($err = $this->guardUserTarget($user, $args['_user'])) return $err;

        $validRoles = ['admin', 'sales', 'user'];
        $newRole    = $args['new_role'] ?? '';
        if (!in_array($newRole, $validRoles)) {
            return ['error' => "Role tidak valid. Pilihan: " . implode(', ', $validRoles)];
        }

        $oldRoles = $user->getRoleNames()->implode(', ');
        $user->syncRoles([$newRole]);

        return [
            'success'  => true,
            'message'  => "Role {$user->name} diubah dari [{$oldRoles}] → {$newRole}.",
        ];
    }

    private function toggleUserActive(array $args): array
    {
        $user = User::find($args['user_id'] ?? '');
        if (!$user) return ['error' => 'User tidak ditemukan.'];
        if ($err = $this->guardUserTarget($user, $args['_user'])) return $err;

        $newStatus = $args['is_active'] ?? !$user->is_active;
        $user->update(['is_active' => (bool) $newStatus]);
        $label = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return ['success' => true, 'message' => "Akun {$user->name} berhasil {$label}."];
    }

    private function toggleVoucherActive(array $args): array
    {
        $voucher = \App\Models\Voucher::find($args['voucher_id'] ?? '');
        if (!$voucher) return ['error' => 'Voucher tidak ditemukan.'];

        $newStatus = $args['is_active'] ?? !$voucher->is_active;
        $voucher->update(['is_active' => (bool) $newStatus]);
        $label = $voucher->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return ['success' => true, 'message' => "Voucher {$voucher->code} berhasil {$label}."];
    }

    // ─── Blog Tools ───────────────────────────────────────────────────────────

    private function analyzeBlogSeo(array $args): array
    {
        // Bisa analisis dari post_id atau langsung dari konten draft
        if (!empty($args['post_id'])) {
            $post = \App\Models\BlogPost::find($args['post_id']);
            if (!$post) return ['error' => 'Blog post tidak ditemukan.'];
            $title   = $post->title;
            $content = $post->content;
            $meta    = $post->meta_description ?? '';
            $slug    = $post->slug;
        } else {
            $title   = $args['title']            ?? '';
            $content = $args['content']          ?? '';
            $meta    = $args['meta_description'] ?? '';
            $slug    = \Illuminate\Support\Str::slug($title);
        }

        $checks  = [];
        $score   = 0;
        $maxScore = 0;

        // ── 1. Title ──────────────────────────────────────────────────────
        $titleLen = mb_strlen($title);
        $maxScore += 15;
        if ($titleLen >= 50 && $titleLen <= 60) {
            $checks['title_length'] = ['status' => 'ok', 'score' => 15, 'info' => "Panjang title: {$titleLen} karakter (ideal 50–60)"];
            $score += 15;
        } elseif ($titleLen >= 40 && $titleLen <= 70) {
            $checks['title_length'] = ['status' => 'warn', 'score' => 8, 'info' => "Panjang title: {$titleLen} karakter (ideal 50–60, masih bisa)"];
            $score += 8;
        } else {
            $checks['title_length'] = ['status' => 'fail', 'score' => 0, 'info' => "Panjang title: {$titleLen} karakter (terlalu " . ($titleLen < 40 ? 'pendek' : 'panjang') . ", ideal 50–60)"];
        }

        // ── 2. Meta description ──────────────────────────────────────────
        $metaLen = mb_strlen($meta);
        $maxScore += 15;
        if ($metaLen >= 150 && $metaLen <= 160) {
            $checks['meta_description'] = ['status' => 'ok', 'score' => 15, 'info' => "Meta description: {$metaLen} karakter (ideal 150–160)"];
            $score += 15;
        } elseif ($metaLen >= 120 && $metaLen <= 170) {
            $checks['meta_description'] = ['status' => 'warn', 'score' => 8, 'info' => "Meta description: {$metaLen} karakter (ideal 150–160)"];
            $score += 8;
        } elseif ($metaLen === 0) {
            $checks['meta_description'] = ['status' => 'fail', 'score' => 0, 'info' => 'Meta description kosong — wajib diisi untuk SEO'];
        } else {
            $checks['meta_description'] = ['status' => 'fail', 'score' => 0, 'info' => "Meta description: {$metaLen} karakter (terlalu " . ($metaLen < 120 ? 'pendek' : 'panjang') . ")"];
        }

        // ── 3. Word count ─────────────────────────────────────────────────
        $plainText = strip_tags($content);
        $wordCount = str_word_count($plainText);
        $maxScore += 20;
        if ($wordCount >= 600) {
            $checks['word_count'] = ['status' => 'ok', 'score' => 20, 'info' => "Jumlah kata: {$wordCount} (ideal ≥600)"];
            $score += 20;
        } elseif ($wordCount >= 300) {
            $checks['word_count'] = ['status' => 'warn', 'score' => 10, 'info' => "Jumlah kata: {$wordCount} (minimal 300, ideal ≥600)"];
            $score += 10;
        } else {
            $checks['word_count'] = ['status' => 'fail', 'score' => 0, 'info' => "Jumlah kata: {$wordCount} (terlalu sedikit, minimal 300)"];
        }

        // ── 4. Heading structure ──────────────────────────────────────────
        $h2Count = preg_match_all('/<h2[\s>]/i', $content);
        $h3Count = preg_match_all('/<h3[\s>]/i', $content);
        $maxScore += 15;
        if ($h2Count >= 2) {
            $checks['headings'] = ['status' => 'ok', 'score' => 15, 'info' => "Heading: {$h2Count}× H2, {$h3Count}× H3 — struktur baik"];
            $score += 15;
        } elseif ($h2Count === 1) {
            $checks['headings'] = ['status' => 'warn', 'score' => 8, 'info' => "Heading: {$h2Count}× H2, {$h3Count}× H3 — tambahkan lebih banyak H2"];
            $score += 8;
        } else {
            $checks['headings'] = ['status' => 'fail', 'score' => 0, 'info' => 'Tidak ada heading H2 — tambahkan sub-judul dengan <h2>'];
        }

        // ── 5. Images & alt text ──────────────────────────────────────────
        $imgCount    = preg_match_all('/<img[\s]/i', $content);
        $imgWithAlt  = preg_match_all('/<img[^>]+alt=["\'][^"\']+["\']/i', $content);
        $maxScore += 10;
        if ($imgCount === 0) {
            $checks['images'] = ['status' => 'warn', 'score' => 5, 'info' => 'Tidak ada gambar — tambahkan minimal 1 gambar dengan alt text'];
            $score += 5;
        } elseif ($imgCount === $imgWithAlt) {
            $checks['images'] = ['status' => 'ok', 'score' => 10, 'info' => "Gambar: {$imgCount} gambar, semua memiliki alt text"];
            $score += 10;
        } else {
            $missing = $imgCount - $imgWithAlt;
            $checks['images'] = ['status' => 'fail', 'score' => 3, 'info' => "{$missing} dari {$imgCount} gambar tidak memiliki alt text"];
            $score += 3;
        }

        // ── 6. Internal links ─────────────────────────────────────────────
        $linkCount = preg_match_all('/<a\s/i', $content);
        $maxScore += 10;
        if ($linkCount >= 2) {
            $checks['links'] = ['status' => 'ok', 'score' => 10, 'info' => "Link: {$linkCount} link ditemukan"];
            $score += 10;
        } elseif ($linkCount === 1) {
            $checks['links'] = ['status' => 'warn', 'score' => 5, 'info' => 'Hanya 1 link — tambahkan internal link ke produk/halaman lain'];
            $score += 5;
        } else {
            $checks['links'] = ['status' => 'fail', 'score' => 0, 'info' => 'Tidak ada link — tambahkan internal link'];
        }

        // ── 7. Slug ───────────────────────────────────────────────────────
        $slugLen = strlen($slug);
        $maxScore += 10;
        if ($slugLen >= 20 && $slugLen <= 75 && !preg_match('/[^a-z0-9-]/', $slug)) {
            $checks['slug'] = ['status' => 'ok', 'score' => 10, 'info' => "Slug: `{$slug}` — baik"];
            $score += 10;
        } elseif ($slugLen < 20) {
            $checks['slug'] = ['status' => 'warn', 'score' => 5, 'info' => "Slug: `{$slug}` — terlalu pendek, buat lebih deskriptif"];
            $score += 5;
        } else {
            $checks['slug'] = ['status' => 'warn', 'score' => 7, 'info' => "Slug: `{$slug}` — terlalu panjang (>75 karakter)"];
            $score += 7;
        }

        // ── 8. Paragraf pendek ────────────────────────────────────────────
        preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $content, $pMatches);
        $longParas = 0;
        foreach ($pMatches[1] as $p) {
            if (str_word_count(strip_tags($p)) > 150) $longParas++;
        }
        $maxScore += 5;
        if ($longParas === 0) {
            $checks['readability'] = ['status' => 'ok', 'score' => 5, 'info' => 'Paragraf tidak terlalu panjang — keterbacaan baik'];
            $score += 5;
        } else {
            $checks['readability'] = ['status' => 'warn', 'score' => 2, 'info' => "{$longParas} paragraf terlalu panjang (>150 kata) — pecah menjadi lebih pendek"];
            $score += 2;
        }

        // ── 9. Gaya tulisan (antislop) — informasi saja, tidak memengaruhi skor SEO ──
        $plain = mb_strtolower(html_entity_decode(strip_tags($title . ' ' . $content)), 'UTF-8');
        $found = [];
        foreach (self::SLOP_PATTERNS as $pattern) {
            if (preg_match('/\b' . $pattern . '\b/iu', $plain, $m)) $found[] = '"' . $m[0] . '"';
        }
        $dashes = preg_match_all('/[—–]/u', $plain);
        if ($dashes) $found[] = "{$dashes} em/en dash";
        $checks['writing_style'] = $found
            ? ['status' => 'warn', 'score' => 0, 'info' => 'Gaya tulisan terasa seperti AI: ' . implode(', ', array_slice($found, 0, 6)) . '. Tulis ulang bagian itu dengan kalimat yang lebih konkret.']
            : ['status' => 'ok', 'score' => 0, 'info' => 'Gaya tulisan bersih dari frasa khas AI'];

        $percent   = $maxScore > 0 ? round(($score / $maxScore) * 100) : 0;
        $grade     = match (true) {
            $percent >= 90 => 'A',
            $percent >= 75 => 'B',
            $percent >= 60 => 'C',
            $percent >= 40 => 'D',
            default        => 'F',
        };

        $suggestions = [];
        foreach ($checks as $check) {
            if ($check['status'] !== 'ok') {
                $suggestions[] = ($check['status'] === 'fail' ? '❌' : '⚠️') . ' ' . $check['info'];
            }
        }

        return [
            'score'       => $score,
            'max_score'   => $maxScore,
            'percent'     => $percent,
            'grade'       => $grade,
            'checks'      => $checks,
            'suggestions' => $suggestions,
            'summary'     => "SEO Score: {$score}/{$maxScore} ({$percent}%) — Grade {$grade}",
        ];
    }

    private function getBlogMetadata(): array
    {
        return [
            'categories' => \App\Models\BlogCategory::select('id', 'name', 'slug')->orderBy('name')->get()->toArray(),
            'tags'       => \App\Models\BlogTag::select('id', 'name', 'slug')->orderBy('name')->get()->toArray(),
        ];
    }

    private function createBlogPost(array $args): array
    {
        foreach (['title', 'content', 'excerpt', 'meta_title', 'meta_description'] as $f) {
            if (isset($args[$f]) && is_string($args[$f])) $args[$f] = self::stripDashes($args[$f]);
        }

        $content = $args['content'] ?? '';
        $excerpt = $args['excerpt'] ?? strip_tags(substr($content, 0, 300));
        $metaTitle = $args['meta_title'] ?? $args['title'] ?? '';
        $metaDesc = $args['meta_description'] ?? $excerpt;
        $slug = \Illuminate\Support\Str::slug($args['title'] ?? '');

        // Enforce SEO rules: title max 60, desc max 160 (including '...')
        $metaTitle = \Illuminate\Support\Str::limit($metaTitle, 60, '');

        $metaDesc = $args['meta_description'] ?? strip_tags($content);
        if (\mb_strlen($metaDesc) > 160) {
            $limit = 157; // 160 - 3 for '...'
            $truncatedText = \mb_substr($metaDesc, 0, $limit);
            $lastSpace = \mb_strrpos($truncatedText, ' ');
            $metaDesc = ($lastSpace !== false ? \mb_substr($truncatedText, 0, $lastSpace) : $truncatedText) . '...';
        }

        // Excerpt boleh panjang, tidak dipotong
        $excerpt = $args['excerpt'] ?? strip_tags($content);

        // Auto-create tags kalo dikirim string nama, bukan ID
        $tagIds = [];
        foreach ($args['tag_ids'] ?? [] as $tag) {
            if (is_numeric($tag) || \Illuminate\Support\Str::isUlid($tag)) {
                $tagIds[] = $tag;
            } elseif (is_string($tag) && strlen($tag) > 0) {
                $existing = \App\Models\BlogTag::firstOrCreate(
                    ['name' => $tag],
                    ['slug' => \Illuminate\Support\Str::slug($tag)]
                );
                $tagIds[] = $existing->id;
            }
        }

        return [
            'message'      => "Buka form blog dengan data draft.",
            'redirect'     => '/blogs/posts/create',
            'field_values' => [
                'title'            => $args['title']            ?? '',
                'slug'             => $slug,
                'content'          => $content,
                'excerpt'          => $excerpt,
                'meta_title'       => $metaTitle,
                'meta_description' => $metaDesc,
                'category_ids'     => $args['category_ids'] ?? [],
                'tag_ids'          => $tagIds,
            ],
        ];
    }

    private function updateBlogPost(array $args): array
    {
        $post = \App\Models\BlogPost::find($args['post_id'] ?? '');
        if (!$post) return ['error' => 'Blog post tidak ditemukan.'];

        $updatable = ['title', 'content', 'excerpt', 'meta_title', 'meta_description', 'is_featured'];
        $data = array_map(
            fn ($v) => is_string($v) ? self::stripDashes($v) : $v,
            array_intersect_key($args, array_flip($updatable)),
        );

        if (empty($data)) {
            return ['error' => 'Tidak ada field yang diupdate.'];
        }

        // Jika judul berubah dan slug belum di-override, regenerasi slug
        if (isset($data['title'])) {
            $newSlug = \Illuminate\Support\Str::slug($data['title']);
            if ($newSlug !== $post->slug) {
                $originalSlug = $newSlug;
                $counter      = 1;
                while (\App\Models\BlogPost::where('slug', $newSlug)->where('id', '!=', $post->id)->exists()) {
                    $newSlug = $originalSlug . '-' . $counter++;
                }
                $data['slug'] = $newSlug;
            }
        }

        $post->update($data);

        // Update categories/tags jika dikirim
        if (!empty($args['category_ids'])) {
            $post->categories()->sync((array) $args['category_ids']);
        }
        if (!empty($args['tag_ids'])) {
            $post->tags()->sync((array) $args['tag_ids']);
        }

        $updated = array_keys($data);
        return [
            'success' => true,
            'post_id' => $post->id,
            'message' => "Blog post \"{$post->title}\" berhasil diupdate. Field: " . implode(', ', $updated) . ".",
        ];
    }

    private function updateBlogPostStatus(array $args): array
    {
        $post = \App\Models\BlogPost::find($args['post_id'] ?? '');
        if (!$post) return ['error' => 'Blog post tidak ditemukan.'];

        $status = $args['status'] ?? 'draft';
        if (!in_array($status, ['draft', 'published'])) {
            return ['error' => "Status tidak valid. Pilihan: draft atau published."];
        }

        $post->update([
            'status'       => $status,
            'published_at' => $status === 'published' ? ($post->published_at ?? now()) : null,
        ]);

        $label = $status === 'published' ? 'dipublikasikan' : 'dikembalikan ke draft';
        return ['success' => true, 'message' => "Blog post \"{$post->title}\" berhasil {$label}."];
    }

    private function updateOrderStatus(array $args): array
    {
        $order = Order::find($args['order_id'] ?? '');
        if (!$order) return ['error' => 'Order tidak ditemukan.'];

        $oldStatus = $order->status;
        $newStatus = (string) ($args['new_status'] ?? '');
        if (!$order->canTransitionTo($newStatus)) {
            return ['error' => "Tidak dapat mengubah status dari '{$oldStatus}' ke '{$newStatus}'."];
        }

        // ponytail: pakai alur controller supaya Shipper, komisi affiliate & email ikut jalan;
        // pindahkan processStatusUpdate ke OrderService kalau dipakai di tempat ketiga.
        $ok = app(\App\Http\Controllers\OrderController::class)->processStatusUpdate($order, $newStatus, 'Diubah oleh AI Chat');
        if (!$ok) {
            return ['error' => session()->pull('error', 'Gagal mengubah status order.')];
        }
        $message = "Status order #{$order->order_number} diubah dari '{$oldStatus}' ke '{$newStatus}'.";

        return [
            'success'    => true,
            'order'      => $order->order_number,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'message'    => $message,
        ];
    }

    private function updateProduct(array $args): array
    {
        $product = Product::find($args['product_id'] ?? '');
        if (!$product) return ['error' => 'Produk tidak ditemukan.'];

        $updateData = array_intersect_key($args, array_flip(['name', 'description', 'is_active']));
        $product->update($updateData);

        return [
            'success' => true,
            'product' => $product->name,
            'updated' => array_keys($updateData),
            'message' => "Produk \"{$product->name}\" diupdate: " . implode(', ', array_keys($updateData)) . '.',
        ];
    }

    // ─── Pindah spek dari deskripsi (lewat antrean) ──────────────────────────

    /** Produk yang dipilih admin lewat modal di widget; dikirim terpisah supaya ratusan ID tidak masuk prompt. */
    private array $selection = [];

    public function useSelection(array $ids): void
    {
        $this->selection = $ids;
    }

    private function specBatch(array $args, ?array $status = null): AiSpecBatch|array
    {
        $batch = AiSpecBatch::where('user_id', $args['_user']->id)
            ->when($args['batch_id'] ?? null, fn ($q, $id) => $q->whereKey($id), fn ($q) => $q->latest())
            ->first();
        if (!$batch) return ['error' => 'Proses pindah spek tidak ditemukan.'];
        if ($status && !in_array($batch->status, $status, true)) {
            return ['error' => "Proses ini berstatus {$batch->status}, aksi ini tidak bisa dilakukan."];
        }
        return $batch;
    }

    private function checkSpecSelection(array $args): array
    {
        // pilihan dari modal di pesan ini diutamakan; product_ids dari AI hanya kalau admin tidak memilih lewat modal
        $ids = $this->selection ?: array_values(array_filter((array) ($args['product_ids'] ?? []), 'is_string'));
        if (!$ids) return ['error' => 'Belum ada produk yang dipilih. Pilih produk lewat tombol Pilih produk di chat.'];

        $products = Product::whereIn('id', array_slice($ids, 0, 5000))->get(['id', 'name', 'description', 'specifications']);
        if ($products->isEmpty()) return ['error' => 'Produk yang dipilih tidak ditemukan.'];

        $batch = AiSpecBatch::create(['user_id' => $args['_user']->id]);
        $noSource = [];
        foreach ($products as $p) {
            $hasSpecs = !empty($p->specifications);
            $source   = ProductSpecExtractor::mayHaveSpecs($p->description);
            AiSpecBatchItem::create([
                'batch_id' => $batch->id, 'product_id' => $p->id, 'had_specs' => $hasSpecs,
                'status'   => $source ? 'pending' : 'skipped',
                'note'     => $source ? null : 'Deskripsi kosong atau tidak memuat spek.',
            ]);
            if (!$source && !$hasSpecs) $noSource[] = $p->name;
        }

        $items = $batch->items();
        $count = fn (bool $had, ?string $status = null) => (clone $items)->where('had_specs', $had)->when($status, fn ($q) => $q->where('status', $status))->count();

        return [
            'batch_id'           => $batch->id,
            'total'              => $products->count(),
            'belum_ada_spek'     => ['jumlah' => $count(false), 'bisa_diproses' => $count(false, 'pending')],
            'sudah_ada_spek'     => ['jumlah' => $count(true), 'bisa_diproses' => $count(true, 'pending')],
            'deskripsi_tanpa_spek' => [
                'jumlah'  => $count(false, 'skipped') + $count(true, 'skipped'),
                'catatan' => 'Dilewati, tidak dikirim ke AI.',
                'produk_tanpa_spek_sama_sekali' => ['jumlah' => count($noSource), 'contoh' => array_slice($noSource, 0, 10)],
            ],
            'catatan' => 'Belum ada yang diproses. Laporkan angka ini ke admin, lalu tanya untuk produk yang sudah ada spek: lewati (skip), tambah yang kurang saja (add), atau perbarui dengan nilai dari deskripsi (replace). Setelah admin menjawab, panggil start_spec_batch.',
        ];
    }

    private function startSpecBatch(array $args): array
    {
        $batch = $this->specBatch($args, ['draft']);
        if (is_array($batch)) return $batch;

        $mode = in_array($args['existing_mode'] ?? '', ['skip', 'add', 'replace'], true) ? $args['existing_mode'] : 'add';
        if ($mode === 'skip') {
            $batch->items()->where('had_specs', true)->where('status', 'pending')
                ->update(['status' => 'skipped', 'note' => 'Sudah ada spek, dilewati sesuai pilihan.']);
        }
        $pending = $batch->items()->where('status', 'pending')->pluck('id');
        if ($pending->isEmpty()) {
            $batch->update(['status' => 'cancelled', 'existing_mode' => $mode]);
            return ['error' => 'Tidak ada produk yang perlu diproses.'];
        }

        $batch->update(['status' => 'running', 'existing_mode' => $mode]);

        // sedikit: langsung dikerjakan; banyak: antrean, sekitar 10 produk per menit
        if ($pending->count() <= 10) {
            foreach ($pending as $id) {
                @set_time_limit(120);
                try {
                    \App\Jobs\ExtractProductSpecsJob::dispatchSync($id);
                } catch (\Throwable $e) {
                    (new \App\Jobs\ExtractProductSpecsJob($id))->failed($e);
                }
            }
            $hasil = $this->getSpecBatch(['batch_id' => $batch->id, '_user' => $args['_user']]);
            return ['success' => true, 'message' => $this->specSummary($hasil), 'hasil' => $hasil];
        }

        foreach ($pending as $id) \App\Jobs\ExtractProductSpecsJob::dispatch($id);
        return [
            'success'  => true,
            'batch_id' => $batch->id,
            'message'  => "{$pending->count()} produk masuk antrean, perkiraan selesai sekitar " . max(1, (int) ceil($pending->count() / 10)) . ' menit. Chat boleh ditutup. Cek progres dengan /spek.',
        ];
    }

    /** Ringkasan untuk ditampilkan langsung setelah tombol konfirmasi (tidak lewat AI). */
    private function specSummary(array $h): string
    {
        $j = $h['jumlah'];
        $lines = ["Selesai dibaca, **belum disimpan**.", '',
            "- Ada spek baru: **{$j['ada_spek_baru']} produk**",
            "- Tidak ada spek di deskripsi: **{$j['tidak_ada_spek_di_deskripsi']} produk**",
            "- Dilewati: **{$j['dilewati']} produk**"];
        if ($j['gagal']) $lines[] = "- Gagal: **{$j['gagal']} produk**";
        foreach (collect($h['contoh'])->take(3) as $c) {
            $lines[] = '';
            $lines[] = "**{$c['produk']}**: " . collect($c['akan_jadi'])->map(fn ($v, $k) => "{$k} {$v}")->implode(', ');
        }
        $lines[] = '';
        $lines[] = "[Unduh CSV hasil lengkap]({$h['csv']}). Kalau sudah oke, ketik \"simpan spek\".";
        return implode("\n", $lines);
    }

    private function getSpecBatch(array $args): array
    {
        $batch = $this->specBatch($args);
        if (is_array($batch)) return $batch;

        $counts = $batch->items()->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');
        $mode   = $batch->existing_mode ?? 'add';
        $sample = $batch->items()->with('product:id,name,specifications')->where('status', 'done')->limit(5)->get()
            ->map(fn ($i) => [
                'produk'      => $i->product?->name,
                'spek_lama'   => count((array) ($i->product?->specifications ?? [])),
                'akan_jadi'   => ProductSpecExtractor::merge((array) ($i->product?->specifications ?? []), $i->specs ?? [], $mode),
            ]);
        $pending = (int) ($counts['pending'] ?? 0);

        return [
            'batch_id'   => $batch->id,
            'status'     => $batch->status,
            'mode_produk_yang_sudah_ada_spek' => $mode,
            'jumlah'     => [
                'menunggu'          => $pending,
                'ada_spek_baru'     => (int) ($counts['done'] ?? 0),
                'tidak_ada_spek_di_deskripsi' => (int) ($counts['empty'] ?? 0),
                'dilewati'          => (int) ($counts['skipped'] ?? 0),
                'gagal'             => (int) ($counts['failed'] ?? 0),
                'sudah_disimpan'    => (int) ($counts['applied'] ?? 0),
            ],
            'perkiraan_menit_lagi' => $pending ? (int) ceil($pending / 10) : 0,
            'contoh'     => $sample,
            'csv'        => route('ai.spec-batch.csv', $batch->id),
            'catatan'    => match ($batch->status) {
                'ready'   => 'Selesai dibaca, BELUM disimpan. Tampilkan ringkasan dan link CSV (markdown) ke admin, lalu tawarkan apply_spec_batch.',
                'running' => 'Masih diproses di antrean.',
                default   => '',
            },
        ];
    }

    private function applySpecBatch(array $args): array
    {
        $batch = $this->specBatch($args, ['ready']);
        if (is_array($batch)) return $batch;

        $changed = 0;
        $batch->items()->with('product')->where('status', 'done')->chunkById(100, function ($items) use ($batch, &$changed) {
            foreach ($items as $item) {
                if (!$item->product) continue;
                $old = (array) ($item->product->specifications ?? []);
                $new = ProductSpecExtractor::merge($old, $item->specs ?? [], $batch->existing_mode ?? 'add');
                if ($new === $old) {
                    $item->update(['note' => 'Tidak ada perubahan.']);
                    continue;
                }
                $item->product->update(['specifications' => $new]);
                $item->update(['status' => 'applied', 'old_specs' => $old]);
                $changed++;
            }
        });
        $batch->update(['status' => 'applied', 'applied_at' => now()]);

        return ['success' => true, 'batch_id' => $batch->id, 'product_id' => null, 'message' => "Spek {$changed} produk disimpan dari deskripsi. Bisa dikembalikan dengan revert_spec_batch."];
    }

    private function revertSpecBatch(array $args): array
    {
        $batch = $this->specBatch($args, ['applied']);
        if (is_array($batch)) return $batch;

        $restored = 0;
        $batch->items()->with('product')->where('status', 'applied')->chunkById(100, function ($items) use (&$restored) {
            foreach ($items as $item) {
                $item->product?->update(['specifications' => $item->old_specs ?? []]);
                $item->update(['status' => 'done']);
                $restored++;
            }
        });
        $batch->update(['status' => 'reverted']);

        return ['success' => true, 'message' => "Spek {$restored} produk dikembalikan seperti sebelum proses ini."];
    }

    private function cancelSpecBatch(array $args): array
    {
        $batch = $this->specBatch($args, ['draft', 'running', 'ready']);
        if (is_array($batch)) return $batch;

        $batch->update(['status' => 'cancelled']); // job yang belum jalan akan berhenti sendiri
        return ['success' => true, 'message' => 'Proses pindah spek dibatalkan. Tidak ada spek yang diubah.'];
    }

    private function specBatchConfirm(string $toolName, array $args): string
    {
        $batch = $this->specBatch($args);
        if (is_array($batch)) return 'Lanjutkan proses pindah spek?';
        $items = fn (string ...$status) => $batch->items()->whereIn('status', $status);

        return match ($toolName) {
            'start_spec_batch' => (function () use ($batch, $args) {
                $mode    = $args['existing_mode'] ?? 'add';
                $new     = $batch->items()->where('status', 'pending')->where('had_specs', false)->count();
                $old     = $batch->items()->where('status', 'pending')->where('had_specs', true)->count();
                $skipped = $batch->items()->where('status', 'skipped')->count();
                $label   = ['skip' => 'dilewati', 'add' => 'hanya ditambah spek yang belum ada', 'replace' => 'diperbarui, nilai dari deskripsi menggantikan spek dengan nama sama'][$mode] ?? $mode;
                $total   = $new + ($mode === 'skip' ? 0 : $old);
                return "Mulai baca spek dari deskripsi?\n\n- Belum ada spek: **{$new} produk** diproses\n- Sudah ada spek: **{$old} produk**, {$label}\n- Deskripsi tanpa spek: **{$skipped} produk** dilewati\n\n"
                    . "Total **{$total} produk** dibaca AI (satu panggilan per produk). Belum ada yang disimpan; hasilnya ditampilkan dulu.";
            })(),
            'apply_spec_batch'  => 'Simpan spek hasil baca AI ke **' . $items('done')->count() . ' produk**? Spek lama dicadangkan dan bisa dikembalikan.',
            'revert_spec_batch' => 'Kembalikan spek **' . $items('applied')->count() . ' produk** seperti sebelum proses ini? Perubahan manual setelah proses itu ikut tertimpa.',
            'cancel_spec_batch' => 'Batalkan proses pindah spek ini?',
        };
    }

    /** Tambah/ubah spek produk. Spek yang tidak disebut tidak disentuh. */
    private function updateProductSpecs(array $args): array
    {
        $done = [];
        foreach (array_slice((array) ($args['items'] ?? []), 0, 10) as $item) {
            $product = Product::find($item['product_id'] ?? '');
            $specs   = \App\Services\ProductSpecExtractor::clean(collect($item['specs'] ?? [])->pluck('value', 'name')->all());
            if (!$product || !$specs) continue;

            $product->update(['specifications' => array_merge((array) ($product->specifications ?? []), $specs)]);
            $done[] = $product->name . ' (' . count($specs) . ' spek)';
        }

        if (!$done) return ['error' => 'Tidak ada spek yang disimpan. Cek ID produk dan isi speknya.'];
        return ['success' => true, 'message' => 'Spek disimpan: ' . implode(', ', $done) . '.'];
    }

    private function deleteProduct(array $args): array
    {
        $product = Product::find($args['product_id'] ?? '');
        if (!$product) return ['error' => 'Produk tidak ditemukan.'];

        $name = $product->name;
        $product->delete();
        return ['success' => true, 'message' => "Produk \"{$name}\" berhasil dihapus."];
    }

    private function deleteUser(array $args): array
    {
        $user = User::find($args['user_id'] ?? '');
        if (!$user) return ['error' => 'User tidak ditemukan.'];
        if ($err = $this->guardUserTarget($user, $args['_user'])) return $err;
        if ($user->hasRole('superadmin')) return ['error' => 'Tidak dapat menghapus akun superadmin.'];

        $name = $user->name;
        $user->delete();
        return ['success' => true, 'message' => "User \"{$name}\" berhasil dihapus."];
    }

    private function deleteVoucher(array $args): array
    {
        $voucher = Voucher::find($args['voucher_id'] ?? '');
        if (!$voucher) return ['error' => 'Voucher tidak ditemukan.'];

        $code = $voucher->code;
        $voucher->delete();
        return ['success' => true, 'message' => "Voucher \"{$code}\" berhasil dihapus."];
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /** Antislop: em/en dash jadi koma, kecuali rentang angka (2020–2024 → 2020-2024). */
    public static function stripDashes(string $text): string
    {
        $text = preg_replace('/(\d)\s*[—–]\s*(\d)/u', '$1-$2', $text);
        $text = preg_replace('/\s*[—–]\s*/u', ', ', $text);
        return preg_replace('/,\s*([.,;:!?])/u', '$1', $text);
    }

    private function logAction(string $toolName, string $category, array $args, array $result, User $user): void
    {
        // tool → [modul ActivityLog, nama argumen ID subjek]
        [$module, $idKey] = match (true) {
            str_contains($toolName, 'order')   => ['order', 'order_id'],
            str_contains($toolName, 'voucher') => ['voucher', 'voucher_id'],
            str_contains($toolName, 'user')    => ['user', 'user_id'],
            str_contains($toolName, 'blog')    => ['blog', 'post_id'],
            default                            => ['product', isset($args['sku_id']) ? 'sku_id' : 'product_id'],
        };
        $action = ['create' => 'create', 'edit' => 'update', 'delete' => 'delete'][$category];
        $label  = str_replace('**', '', $result['message'] ?? str_replace('_', ' ', $toolName));
        $props  = array_diff_key($args, ['_user' => 1, 'content' => 1]); // konten blog terlalu panjang untuk log

        ActivityLog::record(
            $module,
            $action,
            "[AI Chat] {$label}",
            null,
            isset($args[$idKey]) ? (string) $args[$idKey] : null,
            $result['product'] ?? $result['order'] ?? $result['sku_code'] ?? null,
            $user,
            ['tool' => $toolName, 'args' => $props],
        );
    }

    /** Aturan yang sama dengan UserController: akun sendiri & superadmin dilindungi. */
    private function guardUserTarget(User $target, User $actor): ?array
    {
        if ($target->id === $actor->id) {
            return ['error' => 'Tidak dapat mengubah akun sendiri lewat AI Chat.'];
        }
        if ($target->hasRole('superadmin') && !$actor->hasRole('superadmin')) {
            return ['error' => 'Tidak dapat mengubah data akun superadmin.'];
        }
        return null;
    }

    private function applyPeriodFilter($query, string $period): void
    {
        match ($period) {
            'today'  => $query->whereDate('created_at', today()),
            'week'   => $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
            'year'   => $query->whereYear('created_at', now()->year),
            default  => $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year),
        };
    }

    private function buildConfirmationMessage(string $toolName, array $args): string
    {
        $val  = fn(string $k, string $fallback = '-') => $args[$k] ?? $fallback;
        $price = fn(string $k) => 'Rp ' . number_format((float)($args[$k] ?? 0), 0, ',', '.');

        return match ($toolName) {
            'update_order_status'   => "Ubah status order **#{$val('order_id')}** menjadi **{$val('new_status')}**?",
            'update_product'        => "Update data produk ID **{$val('product_id')}**?",
            'update_product_specs'  => $this->specsConfirmMessage($args),
            'start_spec_batch', 'apply_spec_batch', 'revert_spec_batch', 'cancel_spec_batch' => $this->specBatchConfirm($toolName, $args),
            'update_product_stock'  => "Ubah stok SKU **{$val('sku_code', $val('sku_id'))}** menjadi **{$val('new_stock')}** unit?",
            'update_product_price'  => "Ubah harga SKU **{$val('sku_code', $val('sku_id'))}** menjadi **{$price('new_price')}**?",
            'update_user_role'      => "Ubah role user ID **{$val('user_id')}** menjadi **{$val('new_role')}**?",
            'toggle_user_active'    => ($args['is_active'] ?? true) ? "Aktifkan akun user ID **{$val('user_id')}**?" : "Nonaktifkan akun user ID **{$val('user_id')}**?",
            'toggle_voucher_active' => ($args['is_active'] ?? true) ? "Aktifkan voucher ID **{$val('voucher_id')}**?" : "Nonaktifkan voucher ID **{$val('voucher_id')}**?",
            'delete_product'        => "⚠️ Hapus produk ID **{$val('product_id')}** secara permanen?",
            'delete_user'           => "⚠️ Hapus user ID **{$val('user_id')}** secara permanen?",
            'delete_voucher'        => "⚠️ Hapus voucher ID **{$val('voucher_id')}** secara permanen?",
            'create_voucher'         => "Buat voucher **{$val('code')}** ({$val('type')} {$val('value')}" . (($args['type'] ?? '') === 'percentage' ? '%' : ' rupiah') . ")?",
            'create_product'         => "Buka form tambah produk dengan nama **{$val('name')}**?",
            'create_blog_post'       => $this->buildBlogCreateConfirmMessage(array_merge($args, ['status' => 'draft'])),
            'update_blog_post'       => "Update blog post ID **{$val('post_id')}**?",
            'update_blog_post_status'=> "Ubah status blog post ID **{$val('post_id')}** menjadi **{$val('status')}**?",
            default                 => "Konfirmasi aksi **{$toolName}**?",
        };
    }

    private function specsConfirmMessage(array $args): string
    {
        $lines = [];
        foreach (array_slice((array) ($args['items'] ?? []), 0, 10) as $item) {
            $product = Product::find($item['product_id'] ?? '');
            if (!$product) continue;
            $old = array_change_key_case((array) ($product->specifications ?? []), CASE_LOWER);
            $lines[] = "**{$product->name}**";
            foreach ((array) ($item['specs'] ?? []) as $s) {
                $name = (string) ($s['name'] ?? '');
                $prev = $old[mb_strtolower($name)] ?? null;
                $lines[] = "- {$name}: " . ($prev !== null ? "{$prev} → " : '') . ($s['value'] ?? '') . ($prev !== null ? ' (diubah)' : '');
            }
        }
        return $lines ? "Simpan spek berikut?\n\n" . implode("\n", $lines) : 'Simpan spek produk?';
    }

    private function buildBlogCreateConfirmMessage(array $args): string
    {
        $title  = $args['title']  ?? '-';
        $status = $args['status'] ?? 'draft';

        $seo     = $this->analyzeBlogSeo($args);
        $grade   = $seo['grade']   ?? '-';
        $percent = $seo['percent'] ?? 0;
        $bar     = str_repeat('█', (int)($percent / 10)) . str_repeat('░', 10 - (int)($percent / 10));
        $emoji   = match ($grade) { 'A' => '🟢', 'B' => '🔵', 'C' => '🟡', default => '🔴' };

        return "Simpan blog post **\"{$title}\"** sebagai {$status}?\n\nSEO: {$emoji} Grade **{$grade}** `{$bar}` {$percent}%";
    }

    /**
     * Bangun tool declarations (format universal) dari daftar nama tool yang diizinkan.
     */
    private function buildDeclarations(array $allowedTools): array
    {
        $all = $this->getAllDeclarations();
        return array_values(array_filter($all, fn($d) => in_array($d['name'], $allowedTools)));
    }

    private function getAllDeclarations(): array
    {
        return [
            [
                'name'        => 'get_database_schema',
                'description' => 'Ambil struktur database (nama tabel dan kolom) yang boleh diakses. Panggil ini SEBELUM run_select_query agar tahu tabel dan kolom yang tersedia.',
                'parameters'  => ['type' => 'object', 'properties' => new \stdClass(), 'required' => []],
            ],
            [
                'name'        => 'run_select_query',
                'description' => 'Jalankan query SQL SELECT kustom ke database. Gunakan setelah get_database_schema. Hanya SELECT yang diizinkan. Hasil maksimal 100 baris. Sebut nama kolom dari get_database_schema, jangan SELECT * (beberapa tabel hanya mengizinkan kolom tertentu).',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'query'       => ['type' => 'string', 'description' => 'Query SQL SELECT yang akan dijalankan. Contoh: SELECT id, name FROM products LIMIT 10'],
                        'description' => ['type' => 'string', 'description' => 'Penjelasan singkat tujuan query ini'],
                    ],
                    'required' => ['query'],
                ],
            ],
            [
                'name'        => 'get_dashboard_stats',
                'description' => 'Ambil statistik dashboard: jumlah order, revenue, produk, user.',
                'parameters'  => ['type' => 'object', 'properties' => new \stdClass(), 'required' => []],
            ],
            [
                'name'        => 'query_orders',
                'description' => 'Cari dan filter daftar order.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'status'    => ['type' => 'string', 'description' => 'Filter status order: pending, processing, shipped, completed, cancelled'],
                        'date_from' => ['type' => 'string', 'description' => 'Tanggal mulai (YYYY-MM-DD)'],
                        'date_to'   => ['type' => 'string', 'description' => 'Tanggal akhir (YYYY-MM-DD)'],
                        'search'    => ['type' => 'string', 'description' => 'Nomor order'],
                        'limit'     => ['type' => 'integer', 'description' => 'Jumlah hasil (default 10)'],
                    ],
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'query_products',
                'description' => 'Cari produk berdasarkan nama, kategori, atau stok rendah.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'search'      => ['type' => 'string', 'description' => 'Nama produk'],
                        'category_id' => ['type' => 'string', 'description' => 'ID kategori'],
                        'low_stock'   => ['type' => 'integer', 'description' => 'Ambang batas stok rendah'],
                        'limit'       => ['type' => 'integer'],
                    ],
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'query_users',
                'description' => 'Cari data user berdasarkan nama, email, atau role.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'search' => ['type' => 'string'],
                        'role'   => ['type' => 'string', 'description' => 'superadmin, admin, sales, user'],
                        'limit'  => ['type' => 'integer'],
                    ],
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'query_vouchers',
                'description' => 'Cari daftar voucher.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'search' => ['type' => 'string'],
                        'limit'  => ['type' => 'integer'],
                    ],
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'query_activity_logs',
                'description' => 'Lihat log aktivitas admin: siapa melakukan apa dan kapan. Bisa filter per modul, aksi, atau kata kunci.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'module'    => ['type' => 'string',  'description' => 'Filter modul: products, orders, users, vouchers, blog, dll'],
                        'action'    => ['type' => 'string',  'description' => 'Filter aksi: create, update, delete, dll'],
                        'search'    => ['type' => 'string',  'description' => 'Cari di deskripsi, nama aktor, atau label subjek'],
                        'date_from' => ['type' => 'string',  'description' => 'Tanggal mulai (YYYY-MM-DD)'],
                        'date_to'   => ['type' => 'string',  'description' => 'Tanggal akhir (YYYY-MM-DD)'],
                        'limit'     => ['type' => 'integer', 'description' => 'Jumlah hasil (default 15)'],
                    ],
                    'required' => [],
                ],
            ],
            [
                'name'        => 'analyze_orders',
                'description' => 'Analisis data order per periode.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'period' => ['type' => 'string', 'description' => 'today, week, month, year'],
                    ],
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'analyze_products',
                'description' => 'Analisis data produk: stok, penjualan terbaik.',
                'parameters'  => ['type' => 'object', 'properties' => new \stdClass(), 'required' => []],
            ],
            [
                'name'        => 'analyze_sales',
                'description' => 'Analisis penjualan per periode dibanding periode sebelumnya (pertumbuhan %), plus 5 produk dengan revenue tertinggi.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'period' => ['type' => 'string', 'description' => 'today, week, month, year'],
                    ],
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'analyze_funnel',
                'description' => 'Corong produk: berapa kali dilihat, masuk keranjang, dan terjual. Pakai untuk pertanyaan kenapa order sepi atau produk mana yang perlu dibenahi (ramai dilihat tapi tidak laku, sudah di keranjang tapi tidak dibeli).',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'days' => ['type' => 'integer', 'description' => 'Jumlah hari ke belakang, 1-90. Default 30.'],
                    ],
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'check_spec_selection',
                'description' => 'Langkah 1 memindahkan spek dari deskripsi ke spek produk. Memakai produk yang dipilih admin lewat modal (tidak perlu kirim ID). Menghitung produk yang belum/sudah punya spek dan yang deskripsinya tidak memuat spek. Belum memproses apa pun.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'product_ids' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Opsional, hanya kalau admin menyebut produk tanpa memilih lewat modal.'],
                    ],
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'start_spec_batch',
                'description' => 'Langkah 2: mulai baca spek (sistem meminta konfirmasi). Panggil hanya setelah admin memilih perlakuan untuk produk yang sudah punya spek.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'batch_id'      => ['type' => 'string'],
                        'existing_mode' => ['type' => 'string', 'enum' => ['skip', 'add', 'replace'], 'description' => 'skip = lewati, add = tambah yang belum ada saja, replace = nilai dari deskripsi menggantikan spek bernama sama'],
                    ],
                    'required'   => ['batch_id', 'existing_mode'],
                ],
            ],
            [
                'name'        => 'get_spec_batch',
                'description' => 'Langkah 3: progres dan ringkasan hasil proses pindah spek (tanpa batch_id = proses terakhir admin ini).',
                'parameters'  => ['type' => 'object', 'properties' => ['batch_id' => ['type' => 'string']], 'required' => []],
            ],
            [
                'name'        => 'apply_spec_batch',
                'description' => 'Langkah 4: simpan hasil ke produk (sistem meminta konfirmasi). Hanya untuk proses berstatus ready.',
                'parameters'  => ['type' => 'object', 'properties' => ['batch_id' => ['type' => 'string']], 'required' => []],
            ],
            [
                'name'        => 'revert_spec_batch',
                'description' => 'Kembalikan spek produk seperti sebelum proses pindah spek yang sudah disimpan.',
                'parameters'  => ['type' => 'object', 'properties' => ['batch_id' => ['type' => 'string']], 'required' => []],
            ],
            [
                'name'        => 'cancel_spec_batch',
                'description' => 'Batalkan proses pindah spek yang belum disimpan.',
                'parameters'  => ['type' => 'object', 'properties' => ['batch_id' => ['type' => 'string']], 'required' => []],
            ],
            [
                'name'        => 'update_product_specs',
                'description' => 'Simpan spesifikasi ke produk (maks 10 produk). Spek dengan nama yang sudah ada diganti nilainya, spek lain tidak disentuh. Sistem meminta konfirmasi admin.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'items' => [
                            'type'  => 'array',
                            'items' => [
                                'type'       => 'object',
                                'properties' => [
                                    'product_id' => ['type' => 'string'],
                                    'specs'      => [
                                        'type'  => 'array',
                                        'items' => [
                                            'type'       => 'object',
                                            'properties' => ['name' => ['type' => 'string'], 'value' => ['type' => 'string']],
                                            'required'   => ['name', 'value'],
                                        ],
                                    ],
                                ],
                                'required'   => ['product_id', 'specs'],
                            ],
                        ],
                    ],
                    'required'   => ['items'],
                ],
            ],
            [
                'name'        => 'analyze_stock',
                'description' => 'Analisis stok produk: habis dan menipis.',
                'parameters'  => ['type' => 'object', 'properties' => new \stdClass(), 'required' => []],
            ],
            [
                'name'        => 'analyze_blog_seo',
                'description' => 'Analisis SEO sebuah blog post. Kembalikan skor, grade, dan saran perbaikan. Bisa dari post_id (post yang sudah ada) atau dari konten draft sebelum disimpan.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'post_id'          => ['type' => 'string', 'description' => 'ID blog post yang sudah ada (opsional)'],
                        'title'            => ['type' => 'string', 'description' => 'Judul (untuk analisis draft, jika tidak pakai post_id)'],
                        'content'          => ['type' => 'string', 'description' => 'Konten HTML (untuk analisis draft)'],
                        'meta_description' => ['type' => 'string', 'description' => 'Meta description (untuk analisis draft)'],
                    ],
                    'required' => [],
                ],
            ],
            [
                'name'        => 'get_blog_metadata',
                'description' => 'Ambil daftar kategori dan tag blog yang tersedia. Panggil ini SEBELUM create_blog_post.',
                'parameters'  => ['type' => 'object', 'properties' => new \stdClass(), 'required' => []],
            ],
            [
                'name'        => 'create_blog_post',
                'description' => 'Buat blog post. Generate judul + konten HTML SEO Grade A, ikuti aturan GAYA TULISAN BLOG (antislop). Tool ini redirect ke form dengan konten draft.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'title'            => ['type' => 'string',  'description' => 'Judul. Wajib 50-60 karakter untuk SEO terbaik.'],
                        'content'          => ['type' => 'string',  'description' => "Konten HTML lengkap. Wajib:\n- Min 600 kata\n- 2x <h2>, paragraf pendek (max 150 kata)\n- 1x <img> dengan alt text\n- 2x internal link (<a>)"],
                        'excerpt'          => ['type' => 'string',  'description' => 'Ringkasan. Wajib 120-160 karakter.'],
                        'category_ids'     => ['type' => 'array',   'items' => ['type' => 'string'], 'description' => 'Array ID kategori blog'],
                        'tag_ids'          => ['type' => 'array',   'items' => ['type' => 'string'], 'description' => 'Array ID tag blog (opsional). Bisa kirim array nama tag string, auto-create.'],
                        'meta_title'       => ['type' => 'string',  'description' => 'SEO title. Wajib 50-60 karakter.'],
                        'meta_description' => ['type' => 'string',  'description' => 'SEO description. Wajib 120-160 karakter.'],
                    ],
                    'required' => ['title', 'content'],
                ],
            ],
            [
                'name'        => 'update_blog_post',
                'description' => 'Edit konten blog post yang sudah ada: judul, konten HTML, excerpt, meta SEO, atau is_featured. SELALU butuh konfirmasi. Panggil get_blog_metadata jika perlu update kategori/tag.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'post_id'          => ['type' => 'string',  'description' => 'ID blog post yang akan diedit'],
                        'title'            => ['type' => 'string',  'description' => 'Judul baru (opsional)'],
                        'content'          => ['type' => 'string',  'description' => 'Konten HTML baru (opsional)'],
                        'excerpt'          => ['type' => 'string',  'description' => 'Ringkasan baru (opsional)'],
                        'meta_title'       => ['type' => 'string',  'description' => 'SEO title baru (opsional)'],
                        'meta_description' => ['type' => 'string',  'description' => 'SEO description baru (opsional)'],
                        'is_featured'      => ['type' => 'boolean', 'description' => 'Ubah status featured (opsional)'],
                        'category_ids'     => ['type' => 'array',   'items' => ['type' => 'string'], 'description' => 'Ganti kategori (opsional)'],
                        'tag_ids'          => ['type' => 'array',   'items' => ['type' => 'string'], 'description' => 'Ganti tag (opsional)'],
                    ],
                    'required' => ['post_id'],
                ],
            ],
            [
                'name'        => 'update_blog_post_status',
                'description' => 'Publish atau kembalikan ke draft sebuah blog post. SELALU butuh konfirmasi.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'post_id' => ['type' => 'string', 'description' => 'ID blog post'],
                        'status'  => ['type' => 'string', 'description' => 'published atau draft'],
                    ],
                    'required' => ['post_id', 'status'],
                ],
            ],
            [
                'name'        => 'create_product',
                'description' => 'Arahkan user ke form tambah produk dengan data pre-fill. Gunakan ini karena produk butuh SKU dan gambar yang tidak bisa diinput lewat chat.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'name'        => ['type' => 'string', 'description' => 'Nama produk'],
                        'category'    => ['type' => 'string', 'description' => 'Nama kategori'],
                        'price'       => ['type' => 'number', 'description' => 'Harga awal'],
                        'description' => ['type' => 'string', 'description' => 'Deskripsi produk'],
                    ],
                    'required' => ['name'],
                ],
            ],
            [
                'name'        => 'create_voucher',
                'description' => 'Buat voucher diskon baru. SELALU butuh konfirmasi.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'code'          => ['type' => 'string',  'description' => 'Kode voucher (huruf kapital)'],
                        'type'          => ['type' => 'string',  'description' => 'Tipe: percentage atau fixed'],
                        'value'         => ['type' => 'number',  'description' => 'Nilai diskon (persen atau rupiah)'],
                        'min_purchase'  => ['type' => 'number',  'description' => 'Minimal pembelian (opsional)'],
                        'max_discount'  => ['type' => 'number',  'description' => 'Maksimal potongan rupiah (opsional, untuk percentage)'],
                        'usage_limit'   => ['type' => 'integer', 'description' => 'Batas penggunaan total (opsional)'],
                        'valid_from'    => ['type' => 'string',  'description' => 'Tanggal mulai YYYY-MM-DD (default hari ini)'],
                        'valid_until'   => ['type' => 'string',  'description' => 'Tanggal berakhir YYYY-MM-DD (opsional)'],
                    ],
                    'required' => ['code', 'type', 'value'],
                ],
            ],
            [
                'name'        => 'update_order_status',
                'description' => 'Ubah status order. SELALU butuh konfirmasi.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'order_id'   => ['type' => 'string', 'description' => 'ID order'],
                        'new_status' => ['type' => 'string', 'description' => 'Status baru: reviewing, paid, processing, shipping, completed, cancelled (harus transisi yang valid dari status sekarang)'],
                    ],
                    'required' => ['order_id', 'new_status'],
                ],
            ],
            [
                'name'        => 'update_product',
                'description' => 'Update nama/deskripsi/status aktif produk. SELALU butuh konfirmasi.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'product_id'  => ['type' => 'string'],
                        'name'        => ['type' => 'string'],
                        'description' => ['type' => 'string'],
                        'is_active'   => ['type' => 'boolean'],
                    ],
                    'required' => ['product_id'],
                ],
            ],
            [
                'name'        => 'update_product_stock',
                'description' => 'Update stok SKU produk. SELALU butuh konfirmasi. Gunakan run_select_query untuk cari sku_id atau sku_code dulu.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'sku_id'    => ['type' => 'string',  'description' => 'ID SKU (dari tabel product_skus)'],
                        'sku_code'  => ['type' => 'string',  'description' => 'Kode SKU (alternatif sku_id)'],
                        'new_stock' => ['type' => 'integer', 'description' => 'Jumlah stok baru'],
                    ],
                    'required' => ['new_stock'],
                ],
            ],
            [
                'name'        => 'update_product_price',
                'description' => 'Update harga SKU produk. SELALU butuh konfirmasi. Gunakan run_select_query untuk cari sku_id atau sku_code dulu.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'sku_id'    => ['type' => 'string', 'description' => 'ID SKU'],
                        'sku_code'  => ['type' => 'string', 'description' => 'Kode SKU (alternatif sku_id)'],
                        'new_price' => ['type' => 'number', 'description' => 'Harga baru dalam rupiah'],
                    ],
                    'required' => ['new_price'],
                ],
            ],
            [
                'name'        => 'update_user_role',
                'description' => 'Ubah role user. SELALU butuh konfirmasi. Role yang tersedia: admin, sales, user.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'user_id'  => ['type' => 'string', 'description' => 'ID user'],
                        'new_role' => ['type' => 'string', 'description' => 'Role baru: admin, sales, atau user'],
                    ],
                    'required' => ['user_id', 'new_role'],
                ],
            ],
            [
                'name'        => 'toggle_user_active',
                'description' => 'Aktifkan atau nonaktifkan akun user. SELALU butuh konfirmasi.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'user_id'   => ['type' => 'string',  'description' => 'ID user'],
                        'is_active' => ['type' => 'boolean', 'description' => 'true untuk aktifkan, false untuk nonaktifkan'],
                    ],
                    'required' => ['user_id', 'is_active'],
                ],
            ],
            [
                'name'        => 'toggle_voucher_active',
                'description' => 'Aktifkan atau nonaktifkan voucher. SELALU butuh konfirmasi.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'voucher_id' => ['type' => 'string',  'description' => 'ID voucher'],
                        'is_active'  => ['type' => 'boolean', 'description' => 'true untuk aktifkan, false untuk nonaktifkan'],
                    ],
                    'required' => ['voucher_id', 'is_active'],
                ],
            ],
            [
                'name'        => 'delete_product',
                'description' => 'Hapus produk permanen. SELALU butuh konfirmasi.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => ['product_id' => ['type' => 'string']],
                    'required'   => ['product_id'],
                ],
            ],
            [
                'name'        => 'delete_user',
                'description' => 'Hapus user permanen. SELALU butuh konfirmasi.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => ['user_id' => ['type' => 'string']],
                    'required'   => ['user_id'],
                ],
            ],
            [
                'name'        => 'delete_voucher',
                'description' => 'Hapus voucher permanen. SELALU butuh konfirmasi.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => ['voucher_id' => ['type' => 'string']],
                    'required'   => ['voucher_id'],
                ],
            ],
        ];
    }
}
