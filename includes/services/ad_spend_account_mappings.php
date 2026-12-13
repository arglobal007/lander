<?php
declare(strict_types=1);

/**
 * Ad Spend Account Attribution Mappings (Rule 3 Modular Registry).
 * Routes Meta ad campaigns directly to the exact Branch & Employee ID.
 */
class AdSpendAccountMappings
{
    public static function getAll(): array
    {
        return [
            'act_243550710121263_bipro' => [
                'act_id' => 'act_243550710121263', 'name' => 'Biprojit Mitro (Kintecay Shop)',
                'tenant_id' => 2, 'employee_id' => 53, 'branch_id' => 72, 'landing_page_id' => 400,
                'channel_name' => 'Kintecay Shop', 'campaign_title' => 'Biprojit Mitro || Kintecay Shop',
                'attribution_fn' => fn(string $n) => !preg_match('/rabeya|mirttika|limon|ma\s*baby\s*shop/i', $n),
            ],
            'act_243550710121263_rabeya' => [
                'act_id' => 'act_243550710121263', 'name' => 'Rabeya Khatun (Baby Gift Collection)',
                'tenant_id' => 2, 'employee_id' => 80, 'branch_id' => 72, 'landing_page_id' => 400,
                'channel_name' => 'Baby Gift Collection', 'campaign_title' => 'Rabeya || Baby Gift Collection',
                'attribution_fn' => fn(string $n) => (bool)preg_match('/rabeya/i', $n),
            ],
            'act_243550710121263_mirttika' => [
                'act_id' => 'act_243550710121263', 'name' => 'Mirttika Rani (Ma Baby Shop)',
                'tenant_id' => 2, 'employee_id' => 82, 'branch_id' => 72, 'landing_page_id' => 159,
                'channel_name' => 'ma baby shop', 'campaign_title' => 'Mirttika Rani || ma baby shop',
                'attribution_fn' => fn(string $n) => (bool)preg_match('/mirttika/i', $n),
            ],
            'act_243550710121263_limon' => [
                'act_id' => 'act_243550710121263', 'name' => 'Limon Mitro (Ma Baby Shop D-14)',
                'tenant_id' => 2, 'employee_id' => 28, 'branch_id' => 72, 'landing_page_id' => 159,
                'channel_name' => 'ma baby shop', 'campaign_title' => 'Limon Mitro || ma baby shop',
                'attribution_fn' => fn(string $n) => (bool)preg_match('/limon|ma\s*baby\s*shop/i', $n) && !preg_match('/mirttika/i', $n),
            ],
            'act_1467630590077160_bipro' => [
                'act_id' => 'act_1467630590077160', 'name' => 'Biprojit Mitro (L-39 Kintecay)',
                'tenant_id' => 2, 'employee_id' => 53, 'branch_id' => 72, 'landing_page_id' => 400,
                'channel_name' => 'Kintecay shop', 'campaign_title' => 'Biprojit Mitro || Kintecay shop (L-39)',
                'attribution_fn' => fn(string $n) => (bool)preg_match('/bipro|kintecay/i', $n),
            ],
            'act_1467630590077160_limon' => [
                'act_id' => 'act_1467630590077160', 'name' => 'Limon Mitro (L-39 Ma Baby Shop)',
                'tenant_id' => 2, 'employee_id' => 28, 'branch_id' => 72, 'landing_page_id' => 159,
                'channel_name' => 'ma baby shop', 'campaign_title' => 'Limon Mitro || ma baby shop (L-39)',
                'attribution_fn' => fn(string $n) => (bool)preg_match('/limon|ma\s*baby\s*shop/i', $n),
            ],
            'act_987786543498073_rana' => [
                'act_id' => 'act_987786543498073', 'name' => 'Rana Hamid (Misty Rani Store)',
                'tenant_id' => 2, 'employee_id' => 19, 'branch_id' => 71, 'landing_page_id' => 162,
                'channel_name' => 'Misty Rani Store', 'campaign_title' => 'Rana Hamid || Misty Rani Store (4 Boosts)',
                'attribution_fn' => fn(string $n) => !preg_match('/roni|misty\s*baby\s*diaper|mahin|চুল/iu', $n),
            ],
            'act_987786543498073_roni' => [
                'act_id' => 'act_987786543498073', 'name' => 'Roni Hamid (Misty Baby Diaper)',
                'tenant_id' => 2, 'employee_id' => 74, 'branch_id' => 71, 'landing_page_id' => 162,
                'channel_name' => 'Misty Baby Diaper', 'campaign_title' => 'Roni Hamid || Misty Baby Diaper (5 Boosts)',
                'attribution_fn' => fn(string $n) => (bool)preg_match('/roni|misty\s*baby\s*diaper/i', $n),
            ],
            'act_987786543498073_mahin' => [
                'act_id' => 'act_987786543498073', 'name' => 'Mahin (Hair Oil & Best Diaper)',
                'tenant_id' => 2, 'employee_id' => 83, 'branch_id' => 71, 'landing_page_id' => 162,
                'channel_name' => 'Hair Oil & Mahin Boost', 'campaign_title' => 'Mahin || Hair Oil & Diaper Boosts',
                'attribution_fn' => fn(string $n) => (bool)preg_match('/mahin|চুল/iu', $n),
            ],
            'act_586969378551646_diaper' => [
                'act_id' => 'act_586969378551646', 'name' => 'Ashraful Bhai (Ayan Shop Diaper)',
                'tenant_id' => 6, 'employee_id' => 42, 'branch_id' => 4, 'landing_page_id' => null,
                'channel_name' => 'Ayan Baby Diaper Landing Page', 'campaign_title' => 'Ayan Shop |baby diaper| website (Campain 1-5)',
                'attribution_fn' => fn(string $n) => (bool)preg_match('/diaper|ayan/i', $n),
            ],
            'act_586969378551646_piles' => [
                'act_id' => 'act_586969378551646', 'name' => 'Ashraful Bhai (Green Life Piles)',
                'tenant_id' => 6, 'employee_id' => 42, 'branch_id' => 4, 'landing_page_id' => null,
                'channel_name' => 'Green Life Piles Care', 'campaign_title' => 'Post: Piles Care Boost',
                'attribution_fn' => fn(string $n) => (bool)preg_match('/piles|অপা-রেশনে/iu', $n),
            ],
            'act_615513797922397' => [
                'name' => 'Abu Hurayra (Website / Landing Pages)',
                'tenant_id' => 2, 'employee_id' => 21, 'branch_id' => 6, 'landing_page_id' => null,
                'channel_name' => 'Website / Landing Pages', 'campaign_title' => 'ART All WEBSITE || Central Website Campaigns',
                'attribution_fn' => fn(string $n) => !preg_match('/hussain|হুসাইন/iu', $n),
            ],
        ];
    }
}
