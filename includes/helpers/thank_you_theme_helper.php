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

    public static function resolveTenantContacts(PDO $pdo, int $orderTenantId): array
    {
        $general = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($orderTenantId) : [];
        $phone = !empty($general['support_phone']) ? (string)$general['support_phone'] : '';
        if ($phone === '') {
            try {
                $stmt = $pdo->prepare("SELECT phone FROM tenants WHERE id = ? LIMIT 1");
                $stmt->execute([$orderTenantId]);
                $phone = (string)($stmt->fetchColumn() ?: '');
            } catch (Throwable $e) {}
        }

        $wa = !empty($general['support_whatsapp']) ? (string)$general['support_whatsapp'] : $phone;
        $site = !empty($general['site_name']) ? (string)$general['site_name'] : '';
        if ($site === '' && $orderTenantId > 1) {
            try {
                $stmt = $pdo->prepare("SELECT name FROM tenants WHERE id = ? LIMIT 1");
                $stmt->execute([$orderTenantId]);
                $site = (string)($stmt->fetchColumn() ?: '');
            } catch (Throwable $e) {}
        }
        if ($site === '') {
            $site = function_exists('baby_katha_brand_name') ? baby_katha_brand_name() : 'Lander Store';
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
