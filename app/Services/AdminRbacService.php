<?php

namespace App\Services;

class AdminRbacService
{
    private string $rolesTable = 'admin_rbac_roles';
    private string $userRolesTable = 'admin_rbac_user_roles';

    public function permissions(): array
    {
        $permissions = [
            'dashboard' => ['label' => 'Dashboard Admin', 'description' => 'Akses ringkasan operasional admin.'],
            'products' => ['label' => 'Produk', 'description' => 'Lihat, tambah, edit, aktif/nonaktif produk.'],
            'menu_descriptions' => ['label' => 'Deskripsi Menu', 'description' => 'Kelola ringkasan koleksi pada child-list-nav dalam Bahasa Indonesia dan English.'],
            'vouchers' => ['label' => 'Voucher', 'description' => 'Kelola voucher dan pemakaian voucher.'],
            'orders_online' => ['label' => 'Pesanan Online', 'description' => 'Lihat pesanan online, input resi, surat jalan, reprint.'],
            'orders_offline' => ['label' => 'Pesanan Offline', 'description' => 'Kelola order offline, invoice, DP, surat jalan offline.'],
            'project_interior' => ['label' => 'Project Interior', 'description' => 'Kelola project interior, pembayaran, invoice, surat jalan.'],
            'mutasi' => ['label' => 'Mutasi Stok', 'description' => 'Kelola mutasi, konfirmasi mutasi, label barang.'],
            'content' => ['label' => 'Konten', 'description' => 'Kelola artikel, tampilan beranda, mitra, dan portofolio.'],
            'qr_landing' => ['label' => 'QR Custom & Find Us', 'description' => 'Atur warna dan logo QR, serta judul, pengantar, dan tombol tujuan halaman Find Us.'],
            'shipping' => ['label' => 'Gratis Ongkir', 'description' => 'Atur wilayah gratis ongkir.'],
            'analytics' => ['label' => 'Analytics', 'description' => 'Akses analytics, export, blacklist analytics.'],
            'meta_capi' => ['label' => 'Meta CAPI', 'description' => 'Atur Pixel ID, token, Graph API, dan test event code.'],
            'activity_log' => ['label' => 'Log Aktivitas', 'description' => 'Lihat log aktivitas admin.'],
            'spam_cleanup' => ['label' => 'Cleanup Spam Akun', 'description' => 'Lihat dan hapus akun register spam/injection.'],
            'customers' => ['label' => 'Akun Pelanggan', 'description' => 'Lihat status akun dan kelola penangguhan pelanggan.'],
            'support_chat' => ['label' => 'Live Chat & Knowledge Base', 'description' => 'Layani antrean chat pelanggan dan kelola sumber jawaban assistant.'],
            'commerce_feedback' => ['label' => 'Ulasan & Pertanyaan', 'description' => 'Moderasi ulasan pembeli dan pertanyaan produk.'],
            'commerce_cases' => ['label' => 'Retur & Refund', 'description' => 'Tinjau dan tindak lanjuti permintaan layanan purna jual.'],
            'marketplace' => ['label' => 'Workspace Marketplace', 'description' => 'Kelola katalog dan pesanan melalui workspace marketplace.'],
        ];

        // Website-local offline sales and interior projects are retired unless
        // explicitly enabled; don't offer dead permissions in the role editor.
        if (env('ILENA_WEBSITE_LOCAL_SALES_ENABLED', 'false') !== 'true') {
            unset($permissions['orders_offline'], $permissions['project_interior']);
        }

        return $permissions;
    }

    /** Permissions for the standard operational Admin role; technical controls remain Dev-only. */
    public function operationalAdminPermissions(): array
    {
        return array_values(array_diff(array_keys($this->permissions()), ['meta_capi', 'spam_cleanup']));
    }

    private function isOperationalAdminRoleName(string $name): bool
    {
        return in_array(strtolower(trim($name)), ['admin', 'admin operasional'], true);
    }

    private function effectiveRolePermissions(string $roleName, $permissions): array
    {
        $decoded = $this->decodePermissions($permissions);
        if ($this->isOperationalAdminRoleName($roleName)) {
            $decoded = $this->operationalAdminPermissions();
        }

        return array_values(array_intersect(
            array_unique(array_map('strval', $decoded)),
            array_keys($this->permissions())
        ));
    }

    public function routePermission(string $path): ?string
    {
        $path = trim($path, '/');
        if ($path === 'admin') {
            return 'dashboard';
        }

        $rules = [
            'admin/order/offline/interior' => 'project_interior',
            'editarticle' => 'content',
            'changepic' => 'products',
            'gantilokasi' => 'products',
            'cancelorder' => 'orders_online',
            'admin/rbac' => 'rbac',
            'admin/product-bulk-edit' => 'products',
            'admin/menu-previews' => 'products',
            'admin/menu-descriptions' => 'menu_descriptions',
            'admin/producttable' => 'products',
            'admin/product' => 'products',
            'admin/addproduct' => 'products',
            'admin/editproduct' => 'products',
            'admin/deleteproduct' => 'products',
            'admin/activeproduct' => 'products',
            'admin/voucher' => 'vouchers',
            'admin/order/online' => 'orders_online',
            'admin/order' => 'orders_online',
            'admin/actioneditresi' => 'orders_online',
            'admin/reprint' => 'orders_online',
            'admin/suratjalan' => 'orders_online',
            'admin/marketplace' => 'orders_online',
            'admin/confirm-mp' => 'orders_online',
            'admin/edit-mp' => 'orders_online',
            'admin/accreprint' => 'orders_online',
            'admin/denyreprint' => 'orders_online',
            'admin/order/offline' => 'orders_offline',
            'admin/order-offline' => 'orders_offline',
            'admin/getitemsoffline' => 'orders_offline',
            'admin/invoice-offline' => 'orders_offline',
            'admin/invoice-offline-dp' => 'orders_offline',
            'admin/surat-offline' => 'orders_offline',
            'admin/surat-jalan/offline' => 'orders_offline',
            'admin/actionbuatinvoice' => 'orders_offline',
            'admin/actionbuatdp' => 'orders_offline',
            'admin/actionaccorderoffline' => 'orders_offline',
            'admin/benerinsurat' => 'orders_offline',
            'admin/project-interior' => 'project_interior',
            'admin/mutasiconfirm' => 'mutasi',
            'admin/mutasi' => 'mutasi',
            'admin/actionaddmutasi' => 'mutasi',
            'admin/accmutasi' => 'mutasi',
            'admin/denymutasi' => 'mutasi',
            'admin/labelbarang' => 'mutasi',
            'admin/article' => 'content',
            'admin/addarticle' => 'content',
            'admin/editarticle' => 'content',
            'admin/deletearticle' => 'content',
            'admin/addgaleriarticle' => 'content',
            'admin/homelayout' => 'content',
            'admin/changepic' => 'products',
            'admin/partners' => 'content',
            'admin/portfolio' => 'content',
            'admin/qr-generator' => 'qr_landing',
            'admin/qr-generator/landing' => 'qr_landing',
            'admin/seo-check' => 'products',
            'admin/surat-koreksi' => 'orders_offline',
            'admin/free-shipping' => 'shipping',
            'admin/shipping-rates' => 'shipping',
            'admin/meta-capi' => 'meta_capi',
            'admin/activity-log' => 'activity_log',
            'admin/spam-cleanup' => 'spam_cleanup',
            'admin/customers' => 'customers',
            'admin/support-chat' => 'support_chat',
            'admin/commerce-feedback' => 'commerce_feedback',
            'admin/commerce-service-cases' => 'commerce_cases',
            'admin/ordertoko' => 'orders_online',
            'market' => 'marketplace',
            'analytics' => 'analytics',
        ];

        // Most-specific match first; admin/order must never shadow offline.
        uksort($rules, static fn($a, $b) => strlen($b) <=> strlen($a));
        foreach ($rules as $prefix => $permission) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return $permission;
            }
        }

        return null;
    }

    public function hasPermission(?string $email, ?string $permission): bool
    {
        if ($permission === null || $permission === '') {
            return true;
        }

        if ((string)session()->get('role') === '1') {
            return true;
        }

        $allowed = $this->userPermissions((string)$email);
        // QR destination and landing-page links are content settings. Keep the
        // dedicated permission available, while allowing existing content
        // editors to reach the feature without an RBAC resync.
        if ($permission === 'qr_landing' && in_array('content', $allowed, true)) {
            return true;
        }
        return in_array($permission, $allowed, true);
    }

    public function canAccessPath(?string $email, string $path): bool
    {
        $normalizedPath = trim($path, '/');
        if (($normalizedPath === 'admin/rbac' || str_starts_with($normalizedPath, 'admin/rbac/'))
            && (string) session()->get('role') !== '1'
        ) {
            return false;
        }

        $permission = $this->routePermission($path);
        // Shared SJ screens must authorize the source, not require the offline module
        // for a staff member assigned only to project interior.
        if ((string)session()->get('role') !== '1'
            && preg_match('~^admin/surat-jalan/offline/(\d+)(?:/.*)?$~', $normalizedPath, $match)
        ) {
            try {
                $db = \Config\Database::connect();
                $shipment = $db->table('surat_jalan')
                    ->select('id_pesanan')
                    ->where('id', (int) $match[1])
                    ->get()
                    ->getRowArray();

                // Compare a column to a bound scalar instead of joining two text
                // columns whose legacy production collations may differ.
                $isInterior = false;
                if ($shipment && isset($shipment['id_pesanan'])) {
                    $isInterior = $db->table('project_interior')
                        ->where('kode_sj', (string) $shipment['id_pesanan'])
                        ->countAllResults() > 0;
                }

                return $this->hasPermission($email, $isInterior ? 'project_interior' : 'orders_offline');
            } catch (\Throwable $th) {
                log_message('error', 'RBAC shipment source lookup failed: {err}', ['err' => $th->getMessage()]);
                return false;
            }
        }
        if ($permission === null) {
            return (string) session()->get('role') === '1';
        }

        return $this->hasPermission($email, $permission);
    }

    /** Confirm a privileged session still matches the persisted account state. */
    public function sessionAccountMatchesDatabase(?string $email, ?string $sessionRole): bool
    {
        $email = strtolower(trim((string) $email));
        $sessionRole = (string) $sessionRole;
        if ($email === '' || !in_array($sessionRole, ['1', '5'], true)) {
            return false;
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('user')
                ->select('role, active')
                ->where('email', $email)
                ->get(1)
                ->getRowArray();

            return $user !== null
                && (string) ($user['active'] ?? '') === '1'
                && (string) ($user['role'] ?? '') === $sessionRole;
        } catch (\Throwable $th) {
            log_message('error', 'RBAC session account check failed: {err}', ['err' => $th->getMessage()]);
            return false;
        }
    }

    /** Validate the current account before granting privileged online-order access. */
    public function canAccessOnlineOrdersAsStaff(?string $email, ?string $sessionRole): bool
    {
        if (!$this->sessionAccountMatchesDatabase($email, $sessionRole)) {
            return false;
        }

        if ((string) $sessionRole === '1') {
            return true;
        }

        return $this->hasPermission((string) $email, 'orders_online');
    }

    public function hasAnyAdminAccess(string $email): bool
    {
        return count($this->userPermissions($email)) > 0;
    }

    public function firstAllowedAdminUrl(string $email): string
    {
        $map = [
            'dashboard' => '/admin',
            'products' => '/admin/product',
            'menu_descriptions' => '/admin/menu-descriptions',
            'vouchers' => '/admin/voucher',
            'orders_online' => '/admin/order/online',
            'orders_offline' => '/admin/order/offline/sale',
            'project_interior' => '/admin/project-interior',
            'mutasi' => '/admin/mutasi',
            'content' => '/admin/article',
            'shipping' => '/admin/free-shipping',
            'analytics' => '/analytics',
            'meta_capi' => '/admin/meta-capi',
            'activity_log' => '/admin/activity-log',
            'spam_cleanup' => '/admin/spam-cleanup',
            'customers' => '/admin/customers',
            'support_chat' => '/admin/support-chat',
            'commerce_feedback' => '/admin/commerce-feedback',
            'commerce_cases' => '/admin/commerce-service-cases',
            'marketplace' => '/market/product',
        ];

        $allowed = $this->userPermissions($email);
        foreach ($map as $permission => $url) {
            if (in_array($permission, $allowed, true)) {
                return $url;
            }
        }

        return '/';
    }

    public function roles(): array
    {
        $this->ensureTables();
        return \Config\Database::connect()
            ->table($this->rolesTable)
            ->orderBy('role_name', 'asc')
            ->get()
            ->getResultArray();
    }

    public function role(?int $id): ?array
    {
        if (!$id) return null;
        $this->ensureTables();
        return \Config\Database::connect()
            ->table($this->rolesTable)
            ->where('id', $id)
            ->get()
            ->getRowArray() ?: null;
    }

    public function saveRole(?int $id, string $name, array $permissions): bool
    {
        $this->ensureTables();
        $name = trim($name);
        if ($name === '') {
            return false;
        }
        $valid = array_keys($this->permissions());
        $permissions = array_values(array_intersect(array_unique($permissions), $valid));
        if ($this->isOperationalAdminRoleName($name)) {
            $permissions = $this->operationalAdminPermissions();
        }
        // A role without permissions cannot access any admin page; don't save
        // an assignment that looks successful but has no effective access.
        if ($permissions === []) {
            return false;
        }

        $data = [
            'role_name' => trim($name),
            'permissions' => json_encode($permissions, JSON_UNESCAPED_UNICODE),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $db = \Config\Database::connect();
        if ($id) {
            if (!$this->role($id)) {
                return false;
            }
            return (bool)$db->table($this->rolesTable)->where('id', $id)->update($data);
        }

        $data['created_at'] = date('Y-m-d H:i:s');
        return (bool)$db->table($this->rolesTable)->insert($data);
    }

    public function deleteRole(int $id): bool
    {
        $this->ensureTables();
        $db = \Config\Database::connect();
        $role = $this->role($id);
        if (!$role) {
            return false;
        }

        $db->transBegin();
        try {
            $assignments = $db->table($this->userRolesTable)->select('email')->where('role_id', $id)->get()->getResultArray();
            $db->table($this->userRolesTable)->where('role_id', $id)->delete();
            $db->table($this->rolesTable)->where('id', $id)->delete();
            if (!$db->transStatus()) {
                throw new \RuntimeException('Database menolak penghapusan role.');
            }
            $db->transCommit();

            foreach ($assignments as $assignment) {
                $this->demoteUnassignedStaff((string) ($assignment['email'] ?? ''));
            }
            return true;
        } catch (\Throwable $th) {
            $db->transRollback();
            log_message('error', 'RBAC role deletion failed for {id}: {err}', ['id' => $id, 'err' => $th->getMessage()]);
            return false;
        }
    }

    public function assignments(): array
    {
        $this->ensureTables();
        $rows = \Config\Database::connect()
            ->table($this->userRolesTable . ' ur')
            ->select('ur.email, ur.role_id, ur.updated_at, r.role_name, r.permissions')
            ->join($this->rolesTable . ' r', 'r.id = ur.role_id', 'left')
            ->orderBy('ur.email', 'asc')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $account = $this->accountForEmail((string) ($row['email'] ?? ''));
            $effectivePermissions = $this->effectiveRolePermissions(
                (string) ($row['role_name'] ?? ''),
                $row['permissions'] ?? '[]'
            );
            $row['effective_permission_count'] = count($effectivePermissions);
            $row['account_role'] = $account ? (string) ($account['role'] ?? '') : null;
            $row['account_role_reason'] = '';
            if (!$account) {
                $row['account_status'] = 'pending';
            } elseif ((string) ($account['active'] ?? '1') !== '1') {
                $row['account_status'] = 'inactive';
            } else {
                $accountRole = (string) ($account['role'] ?? '');
                if ($accountRole === '1') {
                    $row['account_status'] = 'restricted';
                    $row['account_role_reason'] = 'Akun Dev sudah memiliki akses khusus dan tidak memakai assignment staff.';
                } elseif ($accountRole === '2') {
                    $row['account_status'] = 'restricted';
                    $row['account_role_reason'] = 'Akun Gudang saat ini tidak diizinkan masuk ke admin website.';
                } elseif (!in_array($accountRole, ['0', '3', '4', '5'], true)) {
                    $row['account_status'] = 'restricted';
                    $row['account_role_reason'] = 'Kode role akun ini belum didukung untuk akses staff RBAC.';
                } elseif ($effectivePermissions === []) {
                    $row['account_status'] = 'role_empty';
                } else {
                    $row['account_status'] = 'active';
                }
            }
        }
        unset($row);
        return $rows;
    }

    public function syncAssignedUserRoles(): int
    {
        return $this->syncAssignedUserRolesDetailed()['synced'];
    }

    /** Promote only active, eligible accounts whose assignment grants live permissions. */
    public function syncAssignedUserRolesDetailed(): array
    {
        $this->ensureTables();
        $db = \Config\Database::connect();
        $rows = $db->table($this->userRolesTable . ' ur')
            ->select('ur.email, r.role_name, r.permissions')
            ->join($this->rolesTable . ' r', 'r.id = ur.role_id', 'inner')
            ->get()
            ->getResultArray();

        $synced = 0;
        $skipped = 0;
        foreach ($rows as $row) {
            $email = strtolower(trim((string)($row['email'] ?? '')));
            $permissions = $this->effectiveRolePermissions(
                (string) ($row['role_name'] ?? ''),
                $row['permissions'] ?? '[]'
            );
            if ($email === '' || $permissions === []) {
                $skipped++;
                continue;
            }

            $user = $this->accountForEmail($email);
            if ($user
                && (string) ($user['active'] ?? '') === '1'
                && in_array((string)($user['role'] ?? ''), ['0', '3', '4', '5'], true)
            ) {
                $db->table('user')->where('email', (string) $user['email'])->update(['role' => '5']);
                $synced++;
            } else {
                $skipped++;
            }
        }

        return ['synced' => $synced, 'skipped' => $skipped];
    }

    public function assignRole(string $email, int $roleId): bool
    {
        $this->ensureTables();
        $email = strtolower(trim($email));
        $role = $this->role($roleId);
        if ($email === '' || !$role) {
            return false;
        }
        $permissions = $this->decodePermissions($role['permissions'] ?? '[]');
        if (!$this->isOperationalAdminRoleName((string) ($role['role_name'] ?? '')) && $permissions === []) {
            return false;
        }

        $account = $this->accountForEmail($email);
        if ($account && !in_array((string) ($account['role'] ?? ''), ['0', '3', '4', '5'], true)) {
            return false;
        }

        $db = \Config\Database::connect();
        $data = [
            'email' => $email,
            'role_id' => $roleId,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $exists = $db->table($this->userRolesTable)->where('email', $email)->countAllResults() > 0;
        $saved = $exists
            ? (bool)$db->table($this->userRolesTable)->where('email', $email)->update($data)
            : (bool)$db->table($this->userRolesTable)->insert($data);

        if ($saved && $db->tableExists('user')) {
            $user = $this->accountForEmail($email);
            if ($user
                && (string) ($user['active'] ?? '') === '1'
                && in_array((string)($user['role'] ?? ''), ['0', '3', '4', '5'], true)
            ) {
                $db->table('user')->where('email', (string) $user['email'])->update(['role' => '5']);
            }
        }

        return $saved;
    }

    /** Return a matching account without depending on database collation. */
    private function accountForEmail(string $email): ?array
    {
        $email = strtolower(trim($email));
        if ($email === '') {
            return null;
        }
        $db = \Config\Database::connect();
        if (!$db->tableExists('user')) {
            return null;
        }

        return $db->query('SELECT email, role, active FROM ' . $db->protectIdentifiers('user') . ' WHERE LOWER(email) = ? LIMIT 1', [$email])
            ->getRowArray() ?: null;
    }

    /** Assign one email and report whether a registered account will receive access now. */
    public function assignRoleWithStatus(string $email, int $roleId): string
    {
        $account = $this->accountForEmail($email);
        if ($account) {
            $accountRole = (string) ($account['role'] ?? '');
            if ($accountRole === '1') return 'dev_account';
            if ($accountRole === '2') return 'warehouse_account';
            if (!in_array($accountRole, ['0', '3', '4', '5'], true)) return 'unsupported_account';
            if ((string) ($account['active'] ?? '') !== '1') {
                return $this->assignRole($email, $roleId) ? 'inactive' : 'failed';
            }
        }

        if (!$this->assignRole($email, $roleId)) {
            return 'failed';
        }

        if (!$account) {
            return 'pending';
        }

        return in_array((string) ($account['role'] ?? ''), ['0', '3', '4', '5'], true)
            ? 'active'
            : 'restricted';
    }

    public function removeAssignment(string $email): bool
    {
        $this->ensureTables();
        $email = strtolower(trim($email));
        if ($email === '') {
            return false;
        }
        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            // Older assignments may have been stored with mixed-case email.
            $db->query(
                'DELETE FROM ' . $db->protectIdentifiers($this->userRolesTable) . ' WHERE LOWER(email) = ?',
                [$email]
            );
            $deleted = $db->affectedRows() > 0;
            if (!$db->transStatus()) {
                throw new \RuntimeException('Database menolak penghapusan assignment.');
            }
            $db->transCommit();

            if ($deleted) {
                $this->demoteUnassignedStaff($email);
            }
            return $deleted;
        } catch (\Throwable $th) {
            $db->transRollback();
            log_message('error', 'RBAC assignment deletion failed for {email}: {err}', ['email' => $email, 'err' => $th->getMessage()]);
            return false;
        }
    }

    private function demoteUnassignedStaff(string $email): void
    {
        $email = strtolower(trim($email));
        if ($email === '') {
            return;
        }
        $db = \Config\Database::connect();
        if ($db->tableExists($this->userRolesTable)) {
            $remaining = $db->query(
                'SELECT COUNT(*) AS total FROM ' . $db->protectIdentifiers($this->userRolesTable) . ' WHERE LOWER(email) = ?',
                [$email]
            )->getRowArray();
            if ((int) ($remaining['total'] ?? 0) > 0) {
                return;
            }
        }
        $user = $this->accountForEmail($email);
        if ($user && (string) ($user['role'] ?? '') === '5') {
            $db->table('user')->where('email', (string) $user['email'])->update(['role' => '0']);
        }
    }

    public function userPermissions(string $email): array
    {
        $email = strtolower(trim($email));
        if ($email === '') return [];

        try {
            $this->ensureTables();
            $row = \Config\Database::connect()
                ->table($this->userRolesTable . ' ur')
                ->select('r.role_name, r.permissions')
                ->join($this->rolesTable . ' r', 'r.id = ur.role_id', 'inner')
                ->where('ur.email', $email)
                ->get()
                ->getRowArray();

            return $this->effectiveRolePermissions(
                (string) ($row['role_name'] ?? ''),
                $row['permissions'] ?? '[]'
            );
        } catch (\Throwable $th) {
            log_message('error', 'RBAC user permission error: {err}', ['err' => $th->getMessage()]);
            return [];
        }
    }

    public function decodePermissions($permissions): array
    {
        if (is_array($permissions)) return $permissions;
        $decoded = json_decode((string)$permissions, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function ensureTables(): void
    {
        $db = \Config\Database::connect();
        $forge = \Config\Database::forge();

        if (!$db->tableExists($this->rolesTable)) {
            $forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'role_name' => ['type' => 'VARCHAR', 'constraint' => 100],
                'permissions' => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable($this->rolesTable, true);
        }

        if (!$db->tableExists($this->userRolesTable)) {
            $forge->addField([
                'email' => ['type' => 'VARCHAR', 'constraint' => 191],
                'role_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('email', true);
            $forge->createTable($this->userRolesTable, true);
        }
    }
}
