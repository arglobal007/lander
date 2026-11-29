<?php
declare(strict_types=1);

/**
 * Thank You Page Theme & Tenant Branding Helper
 * Modular sub-service extracted from thank_you.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class ThankYouThemeHelper
{
    public static function buildThemeCss(array $inlineDefaults, ?array $themeColors = null): string
    {
        $prepared = [];
        foreach ($inlineDefaults as $token => $fallbackColor) {
            $value = $themeColors[$token] ?? $fallbackColor;
            if (function_exists('baby_katha_normalize_theme_color')) {
                $value = baby_katha_normalize_theme_color((string)$value, $fallbackColor);
            }
            $prepared[$token] = $value;
        }

        return implode("\n", array_map(
            static fn($token, $value): string => sprintf('--%s: %s;', $token, htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')),
            array_keys($prepared), $prepared
        ));
    }

    public static function resolveTenantContacts(PDO $pdo, int $orderTenantId, ?int $assignedEmployeeId = null, ?string $sourceFilename = null): array
    {
        // 1. If assigned employee has a dedicated phone, prioritize it
        $employeePhone = null;
        if ($assignedEmployeeId && $assignedEmployeeId > 0) {
            try {
                $eStmt = $pdo->prepare("SELECT phone FROM employees WHERE id = ? AND is_active = 1 LIMIT 1");
                $eStmt->execute([$assignedEmployeeId]);
                $ePhone = trim((string)($eStmt->fetchColumn() ?: ''));
                if ($ePhone !== '') {
                    $employeePhone = $ePhone;
                }
            } catch (Throwable $e) {}
        }

        // 2. If employee phone in DB is empty, extract landing page's exact phone/WhatsApp from source file
        if ($employeePhone === null && !empty($sourceFilename)) {
            $cleanedFilename = basename($sourceFilename);
            $lpPath = dirname(__DIR__, 2) . '/landing/' . $cleanedFilename;
            if (file_exists($lpPath)) {
                $head = @file_get_contents($lpPath, false, null, 0, 16384);
                if ($head) {
                    if (preg_match('/wa\.me\/(?:88)?(01\d{9})/', $head, $m)) {
                        $employeePhone = $m[1];
                    } elseif (preg_match('/(?:phoneRaw|supportPhoneRaw)\s*=\s*[\'"](?:\+88)?(01\d{9})[\'"]/', $head, $m)) {
                        $employeePhone = $m[1];
                    } elseif (preg_match('/phoneDisplay\s*=\s*[\'"](01\d{3}[-\s]?\d{6})[\'"]/', $head, $m)) {
                        $employeePhone = preg_replace('/\D+/', '', $m[1]);
                    }
                }
            }
        }

        // 3. Tenant general settings / tenant phone fallback
        $general = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($orderTenantId) : [];
        $phone = $employeePhone ?: (!empty($general['support_phone']) ? (string)$general['support_phone'] : '');
        if ($phone === '') {
            try {
                $stmt = $pdo->prepare("SELECT phone FROM tenants WHERE id = ? LIMIT 1");
                $stmt->execute([$orderTenantId]);
                $phone = (string)($stmt->fetchColumn() ?: '');
            } catch (Throwable $e) {}
        }

        if ($orderTenantId === 5 && $phone === '') {
            $phone = '01777-239330';
        }

        $wa = $employeePhone ?: (!empty($general['support_whatsapp']) ? (string)$general['support_whatsapp'] : $phone);
        
        // 3. Brand / Domain name
        $site = '';
        if ($orderTenantId === 5) {
            $site = 'mayamonibd.com';
        } elseif ($orderTenantId > 1) {
            try {
                $stmt = $pdo->prepare("SELECT custom_domain, name FROM tenants WHERE id = ? LIMIT 1");
                $stmt->execute([$orderTenantId]);
                $tRow = $stmt->fetch(PDO::FETCH_ASSOC);
                $site = !empty($tRow['custom_domain']) ? (string)$tRow['custom_domain'] : (!empty($tRow['name']) ? (string)$tRow['name'] : '');
            } catch (Throwable $e) {}
        }
        if ($site === '') {
            $site = !empty($general['site_name']) ? (string)$general['site_name'] : (function_exists('baby_katha_brand_name') ? baby_katha_brand_name() : 'Lander Store');
        }

        return [
            'phone' => $phone,
            'whatsapp' => $wa ?: $phone,
            'brand_name' => $site
        ];
    }

    public static function resolveRtoAdvance(PDO $pdo, ?array $rtoOrder, int $orderId, string $orderNumber): array
    {
        if (!$rtoOrder && $orderId > 0) {
            try {
                $stmt = $pdo->prepare("SELECT rto_hold_status, rto_advance_token, rto_advance_required, rto_advance_paid FROM orders WHERE id = ? LIMIT 1");
                $stmt->execute([$orderId]);
                $rtoOrder = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {}
        }

        $isAdvance = false;
        $advUrl = '';
        $advAmount = 100.0;

        if ($rtoOrder && ($rtoOrder['rto_hold_status'] ?? '') === 'hold_advance' && (float)($rtoOrder['rto_advance_paid'] ?? 0) < (float)($rtoOrder['rto_advance_required'] ?? 100)) {
            $isAdvance = true;
            $advAmount = (float)($rtoOrder['rto_advance_required'] ?? 100);
            $advToken = (string)($rtoOrder['rto_advance_token'] ?? '');
            $advUrl = 'pay_advance.php?' . ($advToken !== '' ? ('token=' . urlencode($advToken)) : ('order=' . urlencode($orderNumber)));
        }

        return [
            'is_required' => $isAdvance,
            'url' => $advUrl,
            'amount' => $advAmount
        ];
    }
}
