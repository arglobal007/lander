<?php
/**
 * Google Tag Manager snippet (Elite plan).
 */

if (!isset($tracking_config) || !is_array($tracking_config)) {
    return ['head' => '', 'body' => ''];
}

$gtmId = trim((string)($tracking_config['gtm_id'] ?? ''));
if ($gtmId === '') {
    return ['head' => '', 'body' => ''];
}

$head = <<<HTML
<!-- Google Tag Manager -->
<script>
(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','{$gtmId}');
</script>
<!-- End Google Tag Manager -->
HTML;

$body = <<<HTML
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={$gtmId}"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
HTML;

return [
    'head' => $head,
    'body' => $body,
];
