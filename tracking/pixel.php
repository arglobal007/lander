<?php
/**
 * Meta Pixel snippet.
 *
 * Relies on $tracking_config (injected by the master template) and
 * outputs both the async fbq loader and the recommended noscript tag.
 */

if (!isset($tracking_config) || !is_array($tracking_config)) {
    return ['head' => '', 'body' => ''];
}

$pixelId = trim((string)($tracking_config['pixel_id'] ?? ''));
if ($pixelId === '') {
    return ['head' => '', 'body' => ''];
}

$escapedId = htmlspecialchars($pixelId, ENT_QUOTES, 'UTF-8');

$viewContentEvent = '';
if (isset($checkoutProfile) && !empty($checkoutProfile['products'])) {
    $products = $checkoutProfile['products'];
    $contentIds = [];
    $value = 0;
    foreach ($products as $p) {
        $contentIds[] = (string)$p['name'];
        $value += (float)$p['price'];
    }
    $currency = 'BDT';
    
    $jsonIds = json_encode($contentIds);
    $viewContentEvent = "fbq('track', 'ViewContent', { content_ids: {$jsonIds}, content_type: 'product', value: {$value}, currency: '{$currency}' });";
}

$initOptions = [];
if (!empty($tracking_config['test_event_code'])) {
    $initOptions['test_event_code'] = $tracking_config['test_event_code'];
}
$initJSON = !empty($initOptions) ? ', ' . json_encode($initOptions) : '';

$head = <<<HTML
<!-- Meta Pixel -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{$escapedId}'{$initJSON});
(function(w){var m=null;function s(o){if(o&&typeof o==='object'){if(o.currency&&(o.currency==='৳'||o.currency==='TK'||o.currency.length!==3)){o.currency='BDT';}for(var k in o){if(o[k]&&typeof o[k]==='object'&&k!=='constructor')s(o[k]);}}}function c(a){if(a){for(var i=0;i<a.length;i++)s(a[i]);}}try{Object.defineProperty(w.fbq,'callMethod',{configurable:true,get:function(){return m;},set:function(fn){m=function(){c(arguments);return fn.apply(this,arguments);};}});}catch(e){}if(w.console&&w.console.warn){var ow=w.console.warn;w.console.warn=function(){if(arguments[0]&&typeof arguments[0]==='string'&&arguments[0].indexOf('[Meta Pixel] - Invalid parameter format for currency')!==-1){return;}return ow.apply(this,arguments);};}})(window);
fbq('track', 'PageView');
console.log('Meta Pixel initialized', '{$escapedId}'{$initJSON});

{$viewContentEvent}
</script>
HTML;

$body = <<<HTML
<!-- Meta Pixel (noscript) -->
<noscript>
    <img height="1" width="1" style="display:none" alt=""
         src="https://www.facebook.com/tr?id={$pixelId}&ev=PageView&noscript=1">
</noscript>
HTML;

return [
    'head' => $head,
    'body' => $body,
];
