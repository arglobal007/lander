<?php
/**
 * AR RANA ESPORTS BD - Free Fire Community Hub
 * Modern High-Converting Gaming Landing Page
 * 
 * @version 2.3.0
 */

// Centralized Channel & Social Links Configuration
$config = [
    'daily_stream'   => 'https://whatsapp.com/channel/0029Vb91sAyGZNCxS3F00I3Y',
    'drone_view'     => 'https://whatsapp.com/channel/0029Vb91sAyGZNCxS3F00I3Y',
    'weekly_qualify' => 'https://whatsapp.com/channel/0029Vb8vOKNHrDZhuYPN3O2v',
    'facebook_page'  => 'https://www.facebook.com/',
    'main_channel'   => 'https://whatsapp.com/channel/0029Vb8vOKNHrDZhuYPN3O2v',
    'main_btn_label' => 'JOIN WHATSAPP CHANNEL',
    'main_btn_bn'    => 'অফিশিয়াল চ্যানেলে যুক্ত হোন',
    'official_badge' => 'AR RANA OFFICIALS 1'
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AR RANA ESPORTS | Free Fire Community Tournament 🇧🇩</title>
    <meta name="description" content="AR RANA ESPORTS - Free Fire Daily Stream, Drone View Match & Weekly Series Tournament.">
    <link rel="icon" type="image/png" href="/favicon.png">
    
    <!-- Google Fonts & Font Awesome Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&family=Rajdhani:wght@600;700;800&family=Inter:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- TikTok Pixel Code Start -->
    <script>
    !function (w, d, t) {
      w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(
      var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script")
      ;n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};

      ttq.load('DB9TIHRC77UB6E0EDVLG');
      ttq.page();
    }(window, document, 'ttq');
    </script>
    <!-- TikTok Pixel Code End -->
    <link rel="stylesheet" href="style.css?v=2.3.0">
</head>
<body>
    <div class="tournament-card">
        <span class="badge"><i class="fa-solid fa-fire"></i> DAY 1 KNOCKOUT STAGE</span>
        <h1>AR RANA ESPORTS BD</h1>
        <p class="subtitle">ফ্রি ফায়ার স্পেশাল কাস্টম রুম ও টুর্নামেন্ট জোন। আপনার পছন্দের অপশনে ক্লিক করে যুক্ত হোন!</p>

        <!-- 4 Clickable Options Grid -->
        <div class="features-grid">
            
            <!-- Option 1: DAILY STREAM -->
            <a href="javascript:void(0)" class="feature-card card-stream" onclick="openWhatsAppChannel('<?= htmlspecialchars($config['daily_stream']) ?>', 'Daily Stream 25Tk')">
                <div class="card-icon-box" style="background: rgba(16, 185, 129, 0.12); border-color: rgba(16, 185, 129, 0.3);">
                    <!-- Broadcast Live Wave SVG Icon -->
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#10B981" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="2" fill="#10B981"></circle>
                        <path d="M16.24 7.76a6 6 0 0 1 0 8.49m-8.48-.01a6 6 0 0 1 0-8.49m11.31-2.82a10 10 0 0 1 0 14.14m-14.14 0a10 10 0 0 1 0-14.14"></path>
                    </svg>
                </div>
                <div class="card-title-en" style="color:#34D399;">DAILY STREAM</div>
                <div class="card-title-bn">ডেইলি স্ট্রিম (২৫৳ গ্রুপ)</div>
                <span class="card-tag tag-stream">JOIN 25TK ↗</span>
            </a>

            <!-- Option 2: DRONE VIEW TOURNAMENT -->
            <a href="javascript:void(0)" class="feature-card card-drone" onclick="openWhatsAppChannel('<?= htmlspecialchars($config['drone_view']) ?>', 'Drone View Tournament')">
                <div class="card-icon-box" style="background: rgba(249, 115, 22, 0.12); border-color: rgba(249, 115, 22, 0.3);">
                    <!-- Realistic Futuristic Drone SVG Graphic -->
                    <svg width="32" height="32" viewBox="0 0 64 64" fill="none">
                        <!-- Central Body & Core -->
                        <rect x="24" y="24" width="16" height="16" rx="4" fill="#F97316"/>
                        <circle cx="32" cy="32" r="4" fill="#FFF"/>
                        <!-- Drone Arms -->
                        <line x1="25" y1="25" x2="13" y2="13" stroke="#F97316" stroke-width="3" stroke-linecap="round"/>
                        <line x1="39" y1="25" x2="51" y2="13" stroke="#F97316" stroke-width="3" stroke-linecap="round"/>
                        <line x1="25" y1="39" x2="13" y2="51" stroke="#F97316" stroke-width="3" stroke-linecap="round"/>
                        <line x1="39" y1="39" x2="51" y2="51" stroke="#F97316" stroke-width="3" stroke-linecap="round"/>
                        <!-- 4 Rotors / Propellers -->
                        <ellipse cx="12" cy="12" rx="10" ry="3" stroke="#FDBA74" stroke-width="2" fill="rgba(249, 115, 22, 0.3)"/>
                        <circle cx="12" cy="12" r="2.5" fill="#FFF"/>
                        <ellipse cx="52" cy="12" rx="10" ry="3" stroke="#FDBA74" stroke-width="2" fill="rgba(249, 115, 22, 0.3)"/>
                        <circle cx="52" cy="12" r="2.5" fill="#FFF"/>
                        <ellipse cx="12" cy="52" rx="10" ry="3" stroke="#FDBA74" stroke-width="2" fill="rgba(249, 115, 22, 0.3)"/>
                        <circle cx="12" cy="52" r="2.5" fill="#FFF"/>
                        <ellipse cx="52" cy="52" rx="10" ry="3" stroke="#FDBA74" stroke-width="2" fill="rgba(249, 115, 22, 0.3)"/>
                        <circle cx="52" cy="52" r="2.5" fill="#FFF"/>
                        <!-- Camera Gimbal Light -->
                        <circle cx="32" cy="43" r="2" fill="#00FFA3"/>
                    </svg>
                </div>
                <div class="card-title-en" style="color:#FB923C;">DRONE VIEW</div>
                <div class="card-title-bn">ড্রোন ভিউ লাইভ টুর্নামেন্ট</div>
                <span class="card-tag tag-drone">JOIN NOW ↗</span>
            </a>

            <!-- Option 3: WEEKLY QUALIFY SERIES -->
            <a href="javascript:void(0)" class="feature-card card-qualify" onclick="openWhatsAppChannel('<?= htmlspecialchars($config['weekly_qualify']) ?>', 'Weekly Qualify')">
                <div class="card-icon-box" style="background: rgba(234, 179, 8, 0.12); border-color: rgba(234, 179, 8, 0.3);">
                    <!-- Golden Tournament Championship Trophy Theme SVG -->
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none">
                        <path d="M6 9V4h12v5c0 3.31-2.69 6-6 6s-6-2.69-6-6z" fill="#EAB308"/>
                        <path d="M18 5h2a3 3 0 0 1 3 3v1a3 3 0 0 1-3 3h-2M6 5H4a3 3 0 0 0-3 3v1a3 3 0 0 0 3 3h2" stroke="#FACC15" stroke-width="2" stroke-linecap="round"/>
                        <path d="M12 15v3m-4 3h8" stroke="#FACC15" stroke-width="2.5" stroke-linecap="round"/>
                        <circle cx="12" cy="8" r="2" fill="#FFF"/>
                    </svg>
                </div>
                <div class="card-title-en" style="color:#FACC15;">WEEKLY SERIES</div>
                <div class="card-title-bn">উইকলি কোয়ালিফাই টুর্নামেন্ট</div>
                <span class="card-tag tag-qualify">QUALIFIER ↗</span>
            </a>

            <!-- Option 4: OFFICIAL FACEBOOK -->
            <a href="<?= htmlspecialchars($config['facebook_page']) ?>" target="_blank" class="feature-card card-fb" onclick="if(typeof ttq!=='undefined'){ttq.track('ClickButton',{content_name:'Facebook Page'});}">
                <div class="card-icon-box" style="background: rgba(59, 130, 246, 0.12); border-color: rgba(59, 130, 246, 0.3);">
                    <i class="fa-brands fa-facebook-f text-2xl" style="color:#3B82F6;"></i>
                </div>
                <div class="card-title-en" style="color:#60A5FA;">FACEBOOK PAGE</div>
                <div class="card-title-bn">অফিশিয়াল পেজ ফলো করুন</div>
                <span class="card-tag tag-fb">FOLLOW ↗</span>
            </a>
        </div>

        <!-- Follow Guide Alert Box -->
        <div class="follow-guide-box">
            <div class="follow-guide-icon">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div class="follow-guide-content">
                WhatsApp ওপেন হলে উপরে ডানে <span class="follow-pill"><i class="fa-solid fa-plus"></i> Follow</span> বাটনে চাপ দিন। <strong>ফলো না দিলে রুম আইডি ও পাসওয়ার্ড পাবেন না!</strong>
            </div>
        </div>

        <!-- Main Action CTA Button -->
        <button id="join-btn" class="cta-btn" onclick="openWhatsAppChannel('<?= htmlspecialchars($config['main_channel']) ?>', 'Main Action Join', this)">
            <div class="cta-btn-main">
                <i class="fa-brands fa-whatsapp text-2xl"></i>
                <span><?= htmlspecialchars($config['main_btn_label']) ?></span>
            </div>
            <div class="cta-btn-sub"><?= htmlspecialchars($config['main_btn_bn']) ?></div>
        </button>

        <div class="guarantee">
            <span class="verified-check"><i class="fa-solid fa-circle-check"></i></span> OFFICIAL CHANNEL: <?= htmlspecialchars($config['official_badge']) ?>
        </div>
    </div>

    <script>
    function openWhatsAppChannel(channelUrl, actionName, btnEl) {
        if (btnEl) {
            btnEl.innerHTML = '<div class="cta-btn-main"><i class="fa-solid fa-circle-notch fa-spin text-2xl"></i> <span>WHATSAPP ওপেন হচ্ছে...</span></div>';
            btnEl.style.opacity = "0.85";
        }
        
        if (typeof ttq !== 'undefined') {
            if (actionName === 'Main Action Join') {
                ttq.track('CompleteRegistration', {
                    content_name: 'Free Fire Main Channel Join',
                    content_category: 'Esports Gaming',
                    status: 'success'
                });
            }
            ttq.track('ClickButton', { content_name: actionName || 'WhatsApp Channel Click' });
        }
        
        var match = channelUrl.match(/channel\/([A-Za-z0-9_-]+)/);
        var channelCode = match ? match[1] : '';
        var isAndroid = /Android/i.test(navigator.userAgent);
        var isIOS = /iPhone|iPad|iPod/i.test(navigator.userAgent);

        if (channelCode && isAndroid) {
            // Direct Android Intent bypasses TikTok WebView and launches WhatsApp app natively
            var intentUrl = 'intent://whatsapp.com/channel/' + channelCode + '#Intent;scheme=https;package=com.whatsapp;end';
            window.location.href = intentUrl;
            setTimeout(function() { window.location.href = channelUrl; }, 1200);
        } else if (channelCode && isIOS) {
            // iOS WhatsApp deep link fallback
            window.location.href = 'whatsapp://channel/' + channelCode;
            setTimeout(function() { window.location.href = channelUrl; }, 1200);
        } else {
            setTimeout(function() { window.location.href = channelUrl; }, 300);
        }
    }
    </script>
</body>
</html>
