<?php
declare(strict_types=1);

/**
 * Tenant Preview & Cookie Store Switching Resolver
 * Resolves active tenant for public landing page previews and persistent visitor cookies.
 * Strictly modular (< 65 lines, FAANG Modular Rule 3).
 */

class TenantPreviewResolver
{
    public static function resolveFromQueryOrCookie(PDO $pdo): ?array
    {
        $storeSlug = '';
        if (!empty($_GET['store'])) {
            $storeSlug = strtolower(trim((string)$_GET['store']));
        } elseif (!empty($_GET['tenant'])) {
            $storeSlug = strtolower(trim((string)$_GET['tenant']));
        }

        if ($storeSlug !== '') {
            if ($storeSlug === 'reset' || $storeSlug === 'main') {
                if (!headers_sent()) {
                    setcookie('_kb_store', '', time() - 3600, '/');
                }
                unset($_COOKIE['_kb_store']);
            } else {
                $qStmt = $pdo->prepare("SELECT * FROM `tenants` WHERE (`subdomain` = ? OR `id` = ? OR `custom_domain` = ?) AND `status` != 'deleted' LIMIT 1");
                $qStmt->execute([$storeSlug, is_numeric($storeSlug) ? (int)$storeSlug : 0, $storeSlug]);
                $qTenant = $qStmt->fetch(PDO::FETCH_ASSOC);
                if ($qTenant) {
                    if (!headers_sent()) {
                        setcookie('_kb_store', (string)$qTenant['subdomain'], time() + (30 * 86400), '/', '', false, true);
                    }
                    $_COOKIE['_kb_store'] = (string)$qTenant['subdomain'];
                    return $qTenant;
                }
            }
        }

        if (!empty($_COOKIE['_kb_store'])) {
            $cSlug = strtolower(trim((string)$_COOKIE['_kb_store']));
            $cStmt = $pdo->prepare("SELECT * FROM `tenants` WHERE `subdomain` = ? AND `status` != 'deleted' LIMIT 1");
            $cStmt->execute([$cSlug]);
            $cTenant = $cStmt->fetch(PDO::FETCH_ASSOC);
            if ($cTenant) {
                return $cTenant;
            }
        }

        return null;
    }
}
