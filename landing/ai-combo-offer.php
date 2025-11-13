<?php
require_once __DIR__ . '/../system/bootstrap.php';
ob_start(); ?>
<?php
require_once __DIR__ . '/../tracking/helpers.php';
$pdo = baby_katha_db();

$current_page_filename = basename(__FILE__);
$pageTracking = baby_katha_fetch_landing_page($pdo, $current_page_filename);
$pageTrackingOverrides = baby_katha_landing_tracking_overrides($pageTracking);
if ($pageTrackingOverrides !== []) {
    baby_katha_set_tracking_override($pageTrackingOverrides);
}

// Fetch assigned checkout profile
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("
            SELECT p.name, p.price, p.image_url 
            FROM products p
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id
            WHERE cpp.checkout_profile_id = ?");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>গেম চেঞ্জার AI কম্বো | ChatGPT ও Google AI Pro</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts (Hind Siliguri for Bengali) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <style>body{font-family:'Hind Siliguri',sans-serif}</style>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Hind Siliguri', 'sans-serif'],
                    },
                },
            },
        }
    </script>
  <?php baby_katha_render_tracking_head_assets(); ?>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
<?php baby_katha_render_tracking_body_assets(); ?>

    <!-- Header -->
    <header class="bg-white/90 backdrop-blur-sm sticky top-0 z-50 border-b border-slate-200">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <a href="#" class="text-2xl font-bold text-slate-900">AI<span class="text-indigo-600">PowerUp</span></a>
            <a href="#pricing" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-2 rounded-lg transition duration-300">অফারটি কিনুন</a>
        </div>
    </header>

    <main>
        <!-- 1. Hero Section -->
        <section id="hero" class="py-20 md:py-28">
            <div class="container mx-auto text-center px-6">
                <h1 class="text-4xl md:text-6xl font-extrabold text-slate-900 leading-tight">
                    আপনার স্টাডি, কোডিং ও কন্টেন্টের জন্য 
                    <span class="bg-gradient-to-r from-indigo-500 to-purple-500 text-transparent bg-clip-text">'গেম চেঞ্জার' AI কম্বো!</span>
                </h1>
                <p class="mt-6 text-lg md:text-xl max-w-3xl mx-auto text-slate-600 leading-relaxed">
                    একাধিক AI সাবস্ক্রিপশনের ঝামেলা শেষ! ভিডিও, ইমেজ, কোডিং এবং কন্টেন্ট তৈরির সবকিছু এখন একটি প্যাকেজে অবিশ্বাস্য মূল্যে।
                </p>
                <a href="#pricing" class="mt-10 inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-lg px-8 py-4 rounded-full shadow-lg shadow-indigo-200 transition duration-300 transform hover:scale-105">
                    আমার কম্বো প্ল্যানটি চাই
                </a>
            </div>
        </section>
        
        <!-- 3. Plans & Pricing Section -->
        <section id="pricing" class="py-16 bg-slate-100">
            <div class="container mx-auto px-6">
                <div class="text-center mb-12">
                    <h2 class="text-3xl md:text-4xl font-bold text-slate-900">আমাদের এক্সক্লুসিভ প্ল্যানসমূহ</h2>
                    <p class="mt-3 text-slate-500">আপনার ব্যক্তিগত ইমেইলে অ্যাক্টিভেশন, সাথে থাকছে সর্বোচ্চ নিরাপত্তা।</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-8">
                    
                    <!-- Plan 1: ChatGPT Pro -->
                    <div class="bg-white rounded-lg p-6 border border-slate-200 shadow-md flex flex-col">
                        <h3 class="text-2xl font-bold text-slate-900">ChatGPT Premium</h3>
                        <p class="text-slate-500 mt-1 font-semibold">পার্সোনাল মেইলে অ্যাক্টিভেশন</p>
                        <p class="text-4xl font-bold text-slate-900 mt-4">৳৩৫০ <span class="text-lg font-normal text-slate-500">/মাস</span></p>
                        <ul class="mt-6 space-y-3 text-slate-600 flex-grow text-sm">
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>GPT-5 মডেলে আনলিমিটেড মেসেজ</li>
                             <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>কোম্পানি নলেজ ইন্টিগ্রেশন (Slack, Drive)</li>
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>নিরাপদ ওয়ার্কস্পেস ও অ্যাডমিন কন্ট্রোল</li>
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>ডেটা অ্যানালাইসিস, ক্যানভাস, টাস্ক</li>
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>ChatGPT Agent ও Codex অ্যাক্সেস</li>
                        </ul>
                        <a href="#" class="w-full mt-6 block text-center bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold py-3 rounded-lg transition duration-300">প্ল্যানটি কিনুন</a>
                    </div>

                    <!-- Plan 2: ChatGPT Go -->
                    <div class="bg-white rounded-lg p-6 border border-slate-200 shadow-md flex flex-col">
                        <h3 class="text-2xl font-bold text-slate-900">ChatGPT Go</h3>
                         <p class="text-slate-500 mt-1 font-semibold">পার্সোনাল মেইলে অ্যাক্টিভেশন</p>
                        <p class="text-4xl font-bold text-slate-900 mt-4">৳২৫০ <span class="text-lg font-normal text-slate-500">/বছর</span></p>
                        <ul class="mt-6 space-y-3 text-slate-600 flex-grow text-sm">
                           <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>ফ্রি ভার্সনের সকল সুবিধা</li>
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>GPT-5 মডেলে এক্সটেন্ডেড অ্যাক্সেস</li>
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>ইমেজ জেনারেশনে অ্যাক্সেস</li>
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>ফাইল আপলোড ও ডেটা অ্যানালাইসিস</li>
                        </ul>
                        <a href="#" class="w-full mt-6 block text-center bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold py-3 rounded-lg transition duration-300">প্ল্যানটি কিনুন</a>
                    </div>
                    
                    <!-- Plan 3: Google AI Pro -->
                    <div class="bg-white rounded-lg p-6 border border-slate-200 shadow-md flex flex-col">
                        <h3 class="text-2xl font-bold text-slate-900">Google AI Pro</h3>
                         <p class="text-slate-500 mt-1 font-semibold">পার্সোনাল মেইলে অ্যাক্টিভেশন</p>
                        <p class="text-4xl font-bold text-slate-900 mt-4">৳২০০ <span class="text-lg font-normal text-slate-500">/মাস</span></p>
                        <ul class="mt-6 space-y-3 text-slate-600 flex-grow text-sm">
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>Gemini Premium (Veo 3.1)</li>
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>Flow: 1000 ক্রেডিট (ভিডিও জেনারেশন)</li>
                             <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>Whisk: কন্সিস্টেন্ট ইমেজ তৈরি</li>
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>Google AI Studio প্রিমিয়াম ফিচার</li>
                            <li class="flex items-start"><svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>NotebookLM: স্টাডি ও নোট সামারাইজার</li>
                        </ul>
                        <a href="#" class="w-full mt-6 block text-center bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold py-3 rounded-lg transition duration-300">প্ল্যানটি কিনুন</a>
                    </div>
                    
                    <!-- Plan 4: The Combo Plan (Highlighted) -->
                    <div class="bg-indigo-600 text-white rounded-lg p-6 flex flex-col relative shadow-2xl md:col-span-2 xl:col-span-1 border-4 border-indigo-700">
                         <span class="bg-white text-indigo-600 text-xs font-bold px-3 py-1 rounded-full absolute -top-4 right-6">গেম চেঞ্জার</span>
                        <h3 class="text-2xl font-bold">All-In-One কম্বো</h3>
                        <p class="opacity-80 mt-1 font-semibold">সবকিছু একটি প্ল্যানে</p>
                        <div class="flex items-baseline mt-4">
                            <p class="text-4xl font-bold">৳৫৯৯</p>
                            <p class="text-2xl font-bold ml-2 opacity-80 line-through">৳৮০০</p>
                        </div>
                        <p class="opacity-80">একসাথে কিনলে সাশ্রয় করুন!</p>
                        <p class="mt-4 font-bold text-lg border-t border-indigo-500 pt-4">এই প্যাকেজে যা যা থাকছে:</p>
                        <ul class="mt-2 space-y-2 flex-grow text-sm">
                            <li class="flex items-center font-semibold"><svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>ChatGPT Premium (১ মাস)</li>
                            <li class="flex items-center font-semibold"><svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>ChatGPT Go (১ বছর)</li>
                            <li class="flex items-center font-semibold"><svg class="w-5 h-5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>Google AI Pro (১ মাস)</li>
                        </ul>
                        <a href="#" class="w-full mt-6 block text-center bg-white hover:bg-indigo-100 text-indigo-700 font-bold py-3 rounded-lg transition duration-300">এই অফারটি কিনুন</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- How It Works Section -->
        <section id="how-it-works" class="py-16 bg-white">
            <div class="container mx-auto px-6">
                <div class="text-center mb-12">
                    <h2 class="text-3xl md:text-4xl font-bold text-slate-900">শুরু করুন মাত্র ৩টি সহজ ধাপে</h2>
                </div>
                <div class="relative max-w-4xl mx-auto">
                    <div class="hidden md:block absolute top-8 left-0 w-full border-t-2 border-dashed border-slate-300"></div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center relative">
                        <div class="flex flex-col items-center"><div class="bg-indigo-600 text-white w-16 h-16 rounded-full flex items-center justify-center text-2xl font-bold mb-4 z-10">১</div><h3 class="text-xl font-semibold mb-2">প্ল্যান বেছে নিন</h3><p class="text-slate-500">আপনার প্রয়োজন অনুযায়ী সেরা প্ল্যান বা কম্বো অফারটি বেছে নিন।</p></div>
                        <div class="flex flex-col items-center"><div class="bg-indigo-600 text-white w-16 h-16 rounded-full flex items-center justify-center text-2xl font-bold mb-4 z-10">২</div><h3 class="text-xl font-semibold mb-2">নিরাপদে পেমেন্ট করুন</h3><p class="text-slate-500">বিকাশ, নগদ বা অন্য যেকোনো মাধ্যমে পেমেন্ট সম্পন্ন করুন।</p></div>
                        <div class="flex flex-col items-center"><div class="bg-indigo-600 text-white w-16 h-16 rounded-full flex items-center justify-center text-2xl font-bold mb-4 z-10">৩</div><h3 class="text-xl font-semibold mb-2">ইমেইলে অ্যাক্টিভেশন</h3><p class="text-slate-500">১০-৩০ মিনিটের মধ্যে আপনার পার্সোনাল ইমেইলে সার্ভিসটি অ্যাক্টিভেট হয়ে যাবে।</p></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ Section -->
        <section id="faq" class="py-16 bg-slate-100">
            <div class="container mx-auto px-6 max-w-3xl">
                <div class="text-center mb-12">
                    <h2 class="text-3xl md:text-4xl font-bold text-slate-900">সাধারণ জিজ্ঞাসা</h2>
                </div>
                <div class="space-y-4">
                    <details class="bg-white p-6 rounded-lg group" open>
                        <summary class="font-semibold cursor-pointer flex justify-between items-center text-slate-900">এই প্ল্যানগুলো কি আমার নিজের ইমেইলে অ্যাক্টিভেট করা হবে?<svg class="w-5 h-5 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg></summary>
                        <p class="mt-4 text-slate-600 leading-relaxed">হ্যাঁ, আমাদের সকল প্ল্যান আপনার দেওয়া পার্সোনাল ইমেইলে সরাসরি অ্যাক্টিভেট করে দেওয়া হবে। আপনার অ্যাকাউন্টের সম্পূর্ণ কন্ট্রোল আপনার কাছেই থাকবে।</p>
                    </details>
                    <details class="bg-white p-6 rounded-lg group">
                        <summary class="font-semibold cursor-pointer flex justify-between items-center text-slate-900">অ্যাকাউন্ট পেতে কতক্ষণ সময় লাগে?<svg class="w-5 h-5 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg></summary>
                        <p class="mt-4 text-slate-600 leading-relaxed">পেমেন্ট কনফার্ম হওয়ার পর সাধারণত ১০ থেকে ৩০ মিনিটের মধ্যেই আপনার ইমেইলে সার্ভিসটি অ্যাক্টিভেট হয়ে যাবে এবং আপনি কনফার্মেশন মেইল পেয়ে যাবেন।</p>
                    </details>
                    <details class="bg-white p-6 rounded-lg group">
                        <summary class="font-semibold cursor-pointer flex justify-between items-center text-slate-900">সার্ভিসে কোনো সমস্যা হলে সাপোর্ট পাওয়া যাবে?<svg class="w-5 h-5 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg></summary>
                        <p class="mt-4 text-slate-600 leading-relaxed">অবশ্যই! সাবস্ক্রিপশন থাকাকালীন যেকোনো সমস্যায় আমাদের হোয়াটসঅ্যাপ বা মেসেঞ্জার সাপোর্টে যোগাযোগ করলে দ্রুত সমাধান করে দেওয়া হবে। আমরা ফুল-টার্ম গ্যারান্টি প্রদান করি।</p>
                    </details>
                </div>
            </div>
        </section>

        <!-- Final Call-to-Action -->
        <section id="final-cta" class="py-20 bg-white">
            <div class="container mx-auto px-6 text-center">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-900">এখনই আপনার AI টুলকিট আপগ্রেড করুন!</h2>
                <p class="mt-4 text-slate-600 max-w-2xl mx-auto">স্টাডি, কনটেন্ট, কোডিং, ভিডিও বা ইমেজ—যাই হোক আপনার কাজ, আমাদের 'গেম চেঞ্জার' কম্বো প্ল্যান আপনাকে এগিয়ে রাখবে সবার থেকে।</p>
                <a href="#pricing" class="mt-8 inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-lg px-8 py-4 rounded-full shadow-lg shadow-indigo-200 transition duration-300 transform hover:scale-105">
                    আমার অফারটি বেছে নিন
                </a>
            </div>
        </section>
    </main>
    
    <!-- Footer -->
    <footer class="bg-slate-100 border-t border-slate-200">
        <div class="container mx-auto px-6 py-6 text-center text-slate-500">
            <p>&copy; ২০২৪ AIPowerUp | সর্বস্বত্ব সংরক্ষিত।</p>
        </div>
    </footer>

    <section id="checkout">
    <?php
    if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
        require __DIR__ . '/../includes/sections/checkout_section.php';
    } else {
        echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg">
                <h2 class="text-2xl font-semibold">Checkout Not Available</h2>
                <p class="mt-2">A checkout profile has not been assigned to this landing page yet.</p>
              </div>';
    }
    ?>
    </section>
</body>
</html>


