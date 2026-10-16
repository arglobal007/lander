<?php
declare(strict_types=1);

/**
 * Trust Score Rate Evaluator & Tier Matrix
 * Strictly under 60 lines (FAANG Modular Rule 3).
 */

class TrustScoreEvaluator
{
    public static function evaluate(int $cTot, int $cDel, int $cCan, array $store = []): array
    {
        $sTot = (int)($store['total'] ?? 0);
        $sDel = (int)($store['delivered'] ?? 0);
        $sCan = (int)($store['cancelled'] ?? 0);
        $sAct = (int)($store['active'] ?? 0);

        if ($cTot > 0) {
            $pct = round(($cDel / max(1, $cTot)) * 100);
            $rateStr = $pct . '%';
            if ($pct >= 80 && $cDel >= 3) {
                return ['badge' => 'vip', 'label' => 'VIP Customer', 'rate' => $rateStr, 'color' => 'emerald', 'guide' => "🟢 ভিআইপি ক্রেতা: সারা বাংলাদেশে মোট {$cTot}টি পার্সেলের মধ্যে {$cDel}টি সফল ডেলিভারি রেকর্ড ({$rateStr})। দ্রুত ও সম্মানের সাথে অর্ডার কনফার্ম করুন।"];
            }
            if ($pct >= 60) {
                return ['badge' => 'trusted', 'label' => 'Trusted Buyer', 'rate' => $rateStr, 'color' => 'blue', 'guide' => "🔵 বিশ্বস্ত ক্রেতা: সারা বাংলাদেশে মোট {$cTot}টি পার্সেলের মধ্যে {$cDel}টি সফল ডেলিভারি হয়েছে ({$rateStr})। স্বাভাবিক নিয়মে কনফার্ম করুন।"];
            }
            if ($pct >= 40) {
                return ['badge' => 'warning', 'label' => 'Medium Risk', 'rate' => $rateStr, 'color' => 'amber', 'guide' => "🟡 সতর্কতা: সারা বাংলাদেশে {$cTot}টি পার্সেলের মধ্যে {$cCan}টি রিটার্নের রেকর্ড আছে ({$rateStr})। ফোনে কথা বলে নিশ্চিত হোন।"];
            }
            return ['badge' => 'danger', 'label' => 'High Risk', 'rate' => $rateStr, 'color' => 'rose', 'guide' => "🔴 উচ্চ ঝুঁকি: সারা বাংলাদেশে রিটার্ন রেকর্ড বেশি ({$cTot}টির মধ্যে {$cCan}টি বাতিল)। নিশ্চিত না হয়ে পার্সেল পাঠাবেন না।"];
        }

        if ($sTot >= 5 && $sCan <= 1) {
            return ['badge' => 'vip', 'label' => 'VIP Customer', 'rate' => "{$sTot}টি অর্ডার", 'color' => 'emerald', 'guide' => "🟢 শপ ভিআইপি: আমাদের শপে মোট {$sTot}টি সফল অর্ডার রয়েছে। দ্রুত কনফার্ম করুন।"];
        }

        if ($sTot >= 2) {
            if ($sAct >= 1 || $sCan <= ($sTot * 0.4)) {
                return ['badge' => 'trusted', 'label' => 'Regular Buyer', 'rate' => "{$sTot}টি অর্ডার", 'color' => 'blue', 'guide' => "🔵 নিয়মিত গ্রাহক: আমাদের শপে মোট {$sTot}টি অর্ডার রয়েছে ({$sAct}টি রানিং, {$sCan}টি বাতিল)। কল দিয়ে দ্রুত কনফার্ম করুন।"];
            }
            return ['badge' => 'warning', 'label' => 'Multiple Orders', 'rate' => "{$sTot}টি ({$sCan} বাতিল)", 'color' => 'amber', 'guide' => "🟡 সতর্কতা: আমাদের শপে পূর্বে {$sTot}টি অর্ডারের মধ্যে {$sCan}টি বাতিল হয়েছে। সতর্কতার সাথে কথা বলুন।"];
        }

        if ($sCan > 0) {
            return ['badge' => 'warning', 'label' => 'Past Cancel', 'rate' => "{$sCan}টি বাতিল", 'color' => 'amber', 'guide' => "🟡 সতর্কতা: পূর্বে পার্সেল বাতিলের রেকর্ড রয়েছে। ফোনে অর্ডার কনফার্ম করুন।"];
        }

        return ['badge' => 'new', 'label' => 'New Customer', 'rate' => 'New', 'color' => 'slate', 'guide' => '⚪ নতুন ক্রেতা: ফোন দিয়ে ঠিকানা ও প্রোডাক্ট বিস্তারিত বুঝিয়ে অর্ডার কনফার্ম করুন।'];
    }
}
