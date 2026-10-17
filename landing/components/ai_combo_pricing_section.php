<?php
declare(strict_types=1);

/**
 * AI Combo Offer - Plans & Pricing Section Component
 * Extracted from landing/ai-combo-offer.php (Rule 3 Modularization: < 80 lines).
 */
?>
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
