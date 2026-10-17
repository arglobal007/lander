<?php
/**
 * Google Tag Manager & Google Ads Tag snippet (Elite plan).
 */

if (!isset($tracking_config) || !is_array($tracking_config)) {
    return ['head' => '', 'body' => ''];
}

$gtmId = trim((string)($tracking_config['gtm_id'] ?? ''));
$conversionId = trim((string)($tracking_config['conversion_id'] ?? ($tracking_config['ads_conv_id'] ?? ''))); // Fetching Conversion ID

$head = '';
$body = '';

// ১. যদি GTM ID থাকে, তবে Google Tag Manager লোড করবে
if ($gtmId !== '') {
    $head .= <<<HTML
<script>
(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','{$gtmId}');
</script>
HTML;

    $body .= <<<HTML
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={$gtmId}"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
HTML;
}

// ২. যদি Conversion ID (AW-xxx) থাকে, তবে সরাসরি Google tag (gtag.js) লোড করবে
if ($conversionId !== '') {
    $head .= <<<HTML
<script async src="https://www.googletagmanager.com/gtag/js?id={$conversionId}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '{$conversionId}');
</script>
HTML;
}

return [
    'head' => $head,
    'body' => $body,
];