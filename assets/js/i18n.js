/**
 * KhajuraBazar Universal Dual-Language Localization Engine (i18n)
 * Supports: English (en - Strict Default), বাংলা (bn)
 * Persistent Memory (localStorage & Cookie). Zero Page-Reload UI Updates.
 * FAANG Modular Architecture: Strictly 200-300 lines (Rule 3)
 * @version 3.328.0
 */
(function() {
    'use strict';

    var STORAGE_KEY = '_kb_panel_lang';
    var IS_AYAN_HOST = ['ayanbrand.com', 'www.ayanbrand.com'].indexOf(window.location.hostname.toLowerCase()) !== -1;
    var IS_MAYAMONI_HOST = ['mayamonibd.com', 'www.mayamonibd.com'].indexOf(window.location.hostname.toLowerCase()) !== -1;
    var MAYAMONI_CATEGORY_BN = {
        'Diapers': 'ডায়াপার', 'Diaper': 'ডায়াপার', 'ডায়াপার': 'ডায়াপার', 'ডায়াপার': 'ডায়াপার', 'ডায়পার': 'ডায়াপার', 'ডায়পার': 'ডায়াপার',
        'Handmade Katha': 'নকশী কাঁথা', 'Handmade Nakshi Katha': 'নকশী কাঁথা', 'Baby Nakshi Katha': 'নকশী কাঁথা', 'নকশী কাঁথা': 'নকশী কাঁথা',
        'Waterproof Bedsheet': 'ওয়াটারপ্রুফ বেডশিট', 'Bedsheet': 'ওয়াটারপ্রুফ বেডশিট', 'ওয়াটারপ্রুফ বেডশিট': 'ওয়াটারপ্রুফ বেডশিট',
        'Baby Items': 'বাচ্চাদের পণ্য', 'বাচ্চাদের পণ্য': 'বাচ্চাদের পণ্য',
        'All Products': 'সকল পণ্য', 'All': 'সকল পণ্য', 'সকল পণ্য': 'সকল পণ্য', 'সব প্রোডাক্ট': 'সকল পণ্য', 'সব': 'সকল পণ্য'
    };
    var AYAN_CATEGORY_BN = {
        'Diapers': 'ডায়াপার', 'Diaper': 'ডায়াপার', 'ডায়াপার': 'ডায়াপার', 'ডায়াপার': 'ডায়াপার', 'ডায়পার': 'ডায়াপার', 'ডায়পার': 'ডায়াপার',
        'Handmade Katha': 'নকশী কাঁথা', 'Handmade Nakshi Katha': 'নকশী কাঁথা', 'Baby Nakshi Katha': 'নকশী কাঁথা', 'নকশী কাঁথা': 'নকশী কাঁথা',
        'Baby Items': 'বাচ্চাদের পণ্য', 'বাচ্চাদের পণ্য': 'বাচ্চাদের পণ্য',
        'All Products': 'সব পণ্য', 'All': 'সব পণ্য', 'সকল পণ্য': 'সব পণ্য', 'সব প্রোডাক্ট': 'সব পণ্য', 'সব': 'সব পণ্য',
        'সরিষা বালিশ': 'সরিষা বালিশ', 'Baby Pillows': 'সরিষা বালিশ'
    };
    var COOKIE_KEY = '_kb_lang';

    // Compact Dual-Language Dictionary: [0: English (Strict Default), 1: বাংলা]
    var dictionary = {
        'about_us':['About Us','আমাদের সম্পর্কে'], 'add_to_cart':['Add to Cart','কার্টে যোগ করুন'], 'address_input_ph':['e.g. House 12, Road 5, Block C, Area...','যেমন: বাসা নং ১২, রোড নং ৫, ব্লক সি, এলাকা...'], 'address_label':['Full Address (House/Road/Area)','পূর্ণ ঠিকানা (বাসা/রোড/গ্রাম/এলাকা)'],
        'all':['All','সব'], 'all_orders':['All Orders','সব অর্ডার'], 'all_parcels':['All Parcels','সব পার্সেল'], 'all_products':['All Products','সব প্রোডাক্ট'], 'all_rights_reserved':['All rights reserved.','সর্বস্বত্ব সংরক্ষিত।'],
        'app':['App','অ্যাপ'], 'app_install':['Install App on Phone','ফোনে অ্যাপ ইনস্টল'], 'apply':['Apply','প্রয়োগ'], 'apply_coupon':['Apply','প্রয়োগ করুন'], 'authentic_badge':['100% Authentic','১০০% অথেনটিক'],
        'attempt_1':['1st Delivery Attempt','১ম ডেলিভারি চেষ্টা'], 'attempt_2':['2nd Delivery Attempt (Urgent)','২য় ডেলিভারি চেষ্টা (আর্জেন্ট)'], 'attempt_3':['3rd+ Delivery Attempt (Return Risk)','৩য়+ ডেলিভারি চেষ্টা (রিটার্ন রিস্ক)'], 'back_to_home':['Back to Home','হোমে ফিরে যান'],
        'btn_apply_filters':['Apply Filter','ফিল্টার প্রয়োগ'], 'btn_attempt_1':['1st Attempt','১ম চেষ্টা'], 'btn_attempt_2':['2nd Attempt','২য় চেষ্টা'], 'btn_attempt_3':['3rd Attempt','৩য় চেষ্টা'], 'btn_bulk_entry':['Mega Paste / Bulk','মেগা পেস্ট / বাল্ক এন্ট্রি'],
        'btn_courier_hub':['Courier Hub','কুরিয়ার হাব'], 'btn_edit':['Edit','এডিট'], 'btn_export':['Export','এক্সপোর্ট'], 'btn_invoice':['Invoice','ইনভয়েস'], 'btn_new_order':['+ New Order','+ নতুন অর্ডার'], 'btn_reset':['Reset','রিসেট'],
        'buyer_label':['Buyer:','ক্রেতা:'], 'call':['Call','কল'], 'call_direct':['Call Directly','সরাসরি কল করুন'], 'cancel':['Cancel','বাতিল'], 'cart':['Cart','কার্ট'], 'cash_on_delivery':['Cash on Delivery','ক্যাশ অন ডেলিভারি'],
        'call_confirm_notice':['Our representative will call your number','আমাদের একজন প্রতিনিধি খুব শীঘ্রই আপনার দেওয়া'], 'call_confirm_suffix':['shortly to confirm your order.','নম্বরে কল করে অর্ডারটি কনফার্ম করবেন।'],
        'categories_title':['Categories','ক্যাটাগরি সমূহ'], 'chat':['Chat','চ্যাট'], 'chat_whatsapp':['WhatsApp Support','WhatsApp করুন'], 'close':['Close','বন্ধ করুন'], 'cod_badge':['Cash on Delivery','ক্যাশ অন ডেলিভারি'],
        'cod_inspection_notice':['🔒 Pay in cash after inspecting the product upon delivery.','🔒 পণ্য হাতে পেয়ে চেক করে সম্পূর্ণ মূল্য পরিশোধ করবেন।'], 'cod_label':['COD:','ক্যাশ অন ডেলিভারি:'], 'cod_sub':['Pay Upon Inspection','দেখে মূল্য দিন'],
        'confirm_order_cod':['Confirm Order (Cash on Delivery)','অর্ডার কনফার্ম করুন (ক্যাশ অন ডেলিভারি)'], 'consignment_label':['Consignment ID:','কনসাইনমেন্ট আইডি:'], 'contact_us':['Contact Us','যোগাযোগ'], 'continue_shopping':['Continue Shopping','আরও কেনাকাটা করুন'],
        'copy_full_order':['Copy Full Order','সম্পূর্ণ অর্ডার কপি'], 'copy_info':['Copy Info','তথ্য কপি'], 'copy_link':['Copy Link','লিঙ্ক কপি'], 'copy_wa_msg':['Copy WhatsApp Message','হোয়াটসঅ্যাপ মেসেজ কপি'],
        'coupon_code_ph':['Coupon code (e.g. EID50)','কুপন কোড (যেমন: EID50)'], 'coupon_discount':['Coupon Discount','কুপন ছাড়'], 'coupon_ph':['Coupon code (e.g. EID100)','কুপন কোড (যেমন: EID100)'],
        'courier_cod':['Courier COD','কুরিয়ার COD'], 'courier_search_ph':['Search courier parcels, consignments...','কুরিয়ার পার্সেল, কনসাইনমেন্ট খুঁজুন...'],
        'customer_care':['Customer Care','কাস্টমার কেয়ার'], 'customer_info':['Customer Info','গ্রাহকের তথ্য'], 'customer_support':['Customer Support','কাস্টমার সাপোর্ট'],
        'daily_desk':['Daily Desk','ডেইলি ডেস্ক'], 'dashboard':['Dashboard','ড্যাশবোর্ড'], 'dear_customer':['Dear','প্রিয়'], 'delivered':['Delivered','ডেলিভার্ড'],
        'delivery_address':['Delivery Address','ডেলিভারি ঠিকানা'], 'delivery_charge':['Delivery Charge','ডেলিভারি চার্জ'], 'delivery_day':['Delivery in 2-3 Days','২-৩ দিনে ডেলিভারি'],
        'delivery_dhaka':['Delivery Charge (Dhaka City):','ডেলিভারি চার্জ (ঢাকা সিটি):'], 'delivery_guarantee':['Home delivery in 2-3 days nationwide. No advance payment needed.','সারা দেশে ২-৩ দিনে হোম ডেলিভারি। কোনো অগ্রিম পেমেন্ট লাগবে না।'],
        'delivery_progress':['Delivery Status','ডেলিভারি অগ্রগতি'], 'delivery_stage_title':['Order Status & Tracking','অর্ডার স্ট্যাটাস ও ট্র্যাকিং'], 'discount_label':['Coupon Discount:','কুপন ছাড় (Discount):'],
        'easy_return':['Easy Return','সহজ রিটার্ন'], 'edit_order':['Edit Order','অর্ডার এডিট'], 'empty_bag_desc':['Add your favorite items to cart to complete order.','পছন্দের পণ্যটি কার্টে যোগ করে অর্ডার সম্পন্ন করুন।'],
        'empty_bag_title':['Your bag is empty','আপনার ব্যাগ খালি রয়েছে'], 'ends_in':['Ends in:','সময় বাকি:'], 'enter_address_ph':['Full delivery address (House/Road/Area) *','পূর্ণ ঠিকানা (বাসা/রোড/থানা/জেলা) *'],
        'enter_name_ph':['Enter your full name *','আপনার নাম লিখুন *'], 'enter_phone_ph':['Enter mobile number *','মোবাইল নাম্বার লিখুন *'], 'explore_collection':['Explore Collection','কালেকশন দেখুন'],
        'facebook_chat':['Facebook Chat Hub','ফেসবুক চ্যাট হাব'], 'fast_delivery':['Fast Delivery','দ্রুত ডেলিভারি'], 'featured_title':['Featured.','ফিচার্ড'],
        'filter_employee':['Employee','এমপ্লয়ি'], 'filter_end_date':['End Date','শেষ তারিখ'], 'filter_label':['Filter','ফিল্টার'], 'filter_landing_page':['Landing Page','ল্যান্ডিং পেজ'],
        'filter_product':['Product','প্রোডাক্ট'], 'filter_rows_per_page':['Rows per page','প্রতি পেজে'], 'filter_start_date':['Start Date','শুরুর তারিখ'],
        'filter_status':['Status','স্ট্যাটাস'], 'followup_desk':['Followup Desk','ফলোআপ ডেস্ক'], 'footer_company':['Company','কোম্পানি'],
        'found_products':['products found','টি পণ্য পাওয়া গেছে'], 'grp_ai':['AI & Automation','এআই ও অটোমেশন'], 'grp_courier':['Courier & Logistics','কুরিয়ার ও লজিস্টিকস'],
        'grp_crm':['Social & CRM','সোশ্যাল ও সিআরএম'], 'grp_dashboard':['Dashboard & Overview','ড্যাশবোর্ড ও ওভারভিউ'], 'grp_growth':['Growth & Marketing','গ্রোথ ও মার্কেটিং'],
        'grp_orders':['Orders & Sales Hub','অর্ডার ও সেলস হাব'], 'grp_products':['Products & Funnel','প্রোডাক্ট ও সেলস ফানেল'], 'grp_system':['System & Settings','সিস্টেম ও কনফিগারেশন'],
        'have_coupon':['Have a discount coupon?','ডিসকাউন্ট কুপন কোড আছে?'], 'home':['Home','হোম'], 'hot_offer':['Hot Offer','হট অফার'], 'hotline_btn':['Hotline','হটলাইন'],
        'hotline_sub':['Call or WhatsApp our hotline','হটলাইনে কল বা হোয়াটসঅ্যাপ করুন'], 'in_transit':['In Transit','ইন-ট্রানজিট (পথে আছে)'],
        'install_app_btn':['Install App','অ্যাপ ইনস্টল করুন'], 'install_app_sub':['Fast Ordering · Offline Access · Instant Updates','দ্রুত অর্ডার · অফলাইন ব্রাউজিং · ইনস্ট্যান্ট নোটিফিকেশন'],
        'install_app_title':['Install our App','আমাদের App ইনস্টল করুন'], 'invoice_footer_note':['Thank you for shopping with us! Please check product before payment.','আমাদের সাথে কেনাকাটা করার জন্য ধন্যবাদ! পণ্য দেখে মূল্য পরিশোধ করুন।'],
        'item_plural':['items','টি পণ্য'], 'item_singular':['item','টি পণ্য'], 'kpi_all_sub':['All Orders (all time)','সব অর্ডার (সব সময়ের মোট)'], 'kpi_canceled_sub':['Cancelled Today','আজকের বাতিল'],
        'kpi_delivered_sub':['Delivered (all time)','সফল ডেলিভারি (সব সময়ের মোট)'], 'kpi_hold_sub':['Not answered / Later','কল ধরে নাই / পরে'], 'kpi_pending_sub':['Untouched / New (all time)','কল করা বাকি / নিউ (সব সময়ের)'],
        'kpi_processing_sub':['Confirmed / Packing (all time)','কনফার্ম / প্যাকিং (সব সময়ের)'], 'kpi_returned_sub':['Courier Returned (all time)','কুরিয়ার রিটার্ন (সব সময়ের মোট)'], 'kpi_shipped_sub':['In Courier (all time)','কুরিয়ারে পাঠানো (সব সময়ের)'],
        'kpi_today_sub':['New today, still pending','আজকের নিউ (এখনো পেন্ডিং)'], 'lang_bn':['Bangla','বাংলা'], 'lang_en':['English','English'], 'legal_policies':['Legal Policies','আইনি নীতিমালা'],
        'live_track':['Live Track','লাইভ ট্র্যাকিং'], 'logout':['Logout','লগআউট'], 'mega_paste':['Mega Paste (Bulk)','মেগা পেস্ট (বাল্ক)'], 'msg_hub':['Message Hub','মেসেজ হাব'],
        'my_courier':['My Courier Hub','মাই কুরিয়ার হাব'], 'my_landing_pages':['My Landing Pages','আমার ল্যান্ডিং পেজ'], 'name_input_ph':['Enter your full name','আপনার নাম লিখুন'],
        'name_label':['Full Name','আপনার পুরো নাম'], 'nav_abandoned_carts':['Cart Recovery','কার্ট রিকভারি'], 'nav_affiliates':['Affiliate Network','অ্যাফিলিয়েট নেটওয়ার্ক'],
        'nav_ai_brain':['AI Knowledge Brain','এআই নলেজ ব্রেন'], 'nav_ai_telemetry':['AI Telemetry','এআই টেলিমেট্রি'], 'nav_anti_fraud':['Anti-Fraud Shield','অ্যান্টি-ফ্রড শিল্ড'],
        'nav_bulk_orders':['Bulk & Mega Paste','বাল্ক ও মেগা পেস্ট'], 'nav_call':['Call Us','কল করুন'], 'nav_cart':['Cart','কার্ট'], 'nav_ceo_cockpit':['AI CEO Cockpit','AI সিইও ককপিট'],
        'nav_checkout_settings':['Checkout Builder','চেকআউট পেজ বিল্ডার'], 'nav_comments':['Auto-Comment Hub','অটো-কমেন্ট হাব'], 'nav_coupons':['Coupons & Discounts','কুপন ও ডিসকাউন্ট'],
        'nav_courier':['Courier Hub','কুরিয়ার হাব'], 'nav_courier_entry':['Parcel Entry','পার্সেল এন্ট্রি'], 'nav_courier_hub':['Courier Hub','কুরিয়ার হাব'],
        'nav_courier_ledger':['Courier Ledger','কুরিয়ার লেজার'], 'nav_courier_merchant':['Merchant Panel','মার্চেন্ট প্যানেল'], 'nav_courier_remittance':['Remittance Hub','কুরিয়ার রেম্যাটেন্স'],
        'nav_courier_settings':['Courier Settings','কুরিয়ার সেটিংস'], 'nav_courier_tracking':['Tracking Radar','লাইভ ট্র্যাকিং রাডার'], 'nav_crm_pipeline':['Lead CRM','লিড সিআরএম'],
        'nav_customers':['Customers (RFM)','কাস্টমারস (RFM)'], 'nav_daily':['Daily Desk','ডেইলি ডেস্ক'], 'nav_dashboard':['Dashboard','ড্যাশবোর্ড'],
        'nav_delivery_alerts':['Delivery Alerts','ডেলিভারি অ্যালার্ট'], 'nav_drawer_title':['Master Menu Hub','মাস্টার মেনু হাব'], 'nav_duplicates':['Duplicate Check','ডুপ্লিকেট চেক'],
        'nav_employees':['Staff & Roles','কর্মচারী ও রোলস'], 'nav_facebook':['Facebook Hub','ফেসবুক হাব'], 'nav_fraud_disputes':['Claims & Disputes','কুরিয়ার বিরোধ'],
        'nav_home':['Home','হোম'], 'nav_inbox':['Social Inbox','সোশ্যাল ইনবক্স'], 'nav_landing_pages':['Landing Pages','ল্যান্ডিং পেজসমূহ'],
        'nav_marketing_portal':['Marketing Portal','মার্কেটিং পোর্টাল'], 'nav_marketing_roi':['Ad Spend & ROI','অ্যাড স্পেন্ড ও ROI'], 'nav_media':['Media Library','মিডিয়া লাইব্রেরি'],
        'nav_menu':['Menu','মেনু'], 'nav_messenger':['Messenger','মেসেঞ্জার'], 'nav_new_landing':['Create Landing Page','নতুন ল্যান্ডিং পেজ'],
        'nav_orders':['All Orders','অল অর্ডার'], 'nav_pnl':['Profit & Loss (P&L)','লাভ-ক্ষতি ও P&L'], 'nav_print_stickers':['Print Stickers','স্টিকার শিট প্রিন্ট'],
        'nav_product_research':['Product Research Spy','উইনিং প্রোডাক্ট রিসার্চ'], 'nav_products':['Products & Inventory','প্রোডাক্ট ও ইনভেন্টরি'],
        'nav_push_campaigns':['Push & Spin Funnel','পুশ ও স্পিন ফানেল'], 'nav_reviews':['Customer Reviews','কাস্টমার রিভিউ'], 'nav_rto_radar':['RTO Return Radar','RTO রিটার্ন রাডার'],
        'nav_scanner_desk':['Scanner Desk','ওয়্যারহাউস স্ক্যানার'], 'nav_settings':['Admin Settings','অ্যাডমিন সেটিংস'], 'nav_staff_portal':['Employee Portal','এমপ্লয়ি পোর্টাল'],
        'nav_superadmin_hub':['Super-Admin Hub','সুপার-অ্যাডমিন হাব'], 'nav_suppliers':['Vendors & Suppliers','ভেন্ডর ও সাপ্লায়ার্স'], 'nav_system_logs':['System Audit Logs','সিস্টেম অডিট লগ'],
        'nav_tracking':['Tracking','ট্র্যাকিং'], 'nav_tracking_profiles':['Pixel & Tracking','পিক্সেল ও ট্র্যাকিং'], 'nav_trash':['Recycle Bin','রিসাইকেল বিন'],
        'nav_voice_orders':['Voice Order Desk','ভয়েস অর্ডার ডেস্ক'], 'nav_warehouse_radar':['Warehouse Stock Radar','গোডাউন স্টক রাডার'], 'nav_webhook_radar':['Meta Webhook Radar','মেটা ওয়েবহুক রাডার'],
        'nav_whatsapp':['WhatsApp Hub','হোয়াটসঅ্যাপ হাব'], 'new_collection':['New Collection','নতুন কালেকশন'], 'new_order':['+ New Order','+ নতুন অর্ডার'],
        'no_info_found':['No tracking information found','কোনো তথ্য পাওয়া যায়নি'], 'no_orders_found':['No orders found','কোনো অর্ডার পাওয়া যায়নি'],
        'no_parcels_found':['No parcels found.','কোনো পার্সেল পাওয়া যায়নি।'], 'no_products_found':['No products found','কোনো পণ্য পাওয়া যায়নি'],
        'no_products_sub':['Please check other categories or search terms.','অনুগ্রহ করে অন্য ক্যাটাগরি বা ফিল্টার চেক করুন।'], 'note_mobile_ph':['Short note / remarks...','সংক্ষিপ্ত নোট / মন্তব্য...'],
        'note_ph':['Add note or instruction...','নোট বা নির্দেশনা লিখুন...'], 'off':['OFF','ছাড়'], 'offers':['Offers','অফার'], 'on_sale':['On sale.','অন সেল'],
        'order_amount_label':['Order Total:','অর্ডার মূল্য:'], 'order_btn':['Order Now','অর্ডার করুন'], 'order_form_heading':['Enter your details to complete order:','অর্ডার সম্পন্ন করতে নিচের তথ্যগুলো দিন:'],
        'order_no_label':['Your Order Number:','আপনার অর্ডার নম্বর:'], 'order_now':['Order Now','অর্ডার নাও'], 'order_now_btn':['Order Now','এখনই অর্ডার করুন'],
        'order_placed_title':['Your Order Has Been Placed!','আপনার অর্ডারটি সম্পন্ন হয়েছে!'], 'order_received_msg':['your order has been received successfully in our system.','আপনার অর্ডারটি সফলভাবে আমাদের সিস্টেমে গ্রহণ করা হয়েছে।'],
        'order_summary_heading':['Order Details','আপনার অর্ডারের বিবরণ'], 'ordered_items_label':['Ordered Items','অর্ডারকৃত পণ্যসমূহ'], 'out_of_stock':['Out of Stock (Call us)','স্টক শেষ (কল করুন)'],
        'payment_summary':['Payment Summary','পেমেন্ট সারাংশ'], 'phone_label':['Mobile Number (11 digits)','মোবাইল নম্বর (১১ ডিজিট)'], 'premium_collection':['Premium Collection','প্রিমিয়াম কালেকশন'],
        'print_invoice':['Print Invoice','ইনভয়েস প্রিন্ট'], 'print_slip':['Print Slip','স্লিপ প্রিন্ট'], 'privacy':['Privacy Policy','গোপনীয়তা নীতি'],
        'products_stock':['Products & Stock','প্রোডাক্ট ও স্টক'], 'profile_settings':['My Profile & Settings','আমার প্রোফাইল ও সেটিংস'], 'qty_label':['Qty:','পরিমাণ:'],
        'quality_sub':['Premium Quality','প্রিমিয়াম কোয়ালিটি'], 'refresh':['Refresh','রিফ্রেশ'], 'refund_policy':['Refund Policy','রিফান্ড পলিসি'],
        'related_products':['You May Also Like','আরও পছন্দ হতে পারে'], 'return_badge':['Return Guarantee','রিটার্ন গ্যারান্টি'], 'return_sub':['Within 7 Days','৭ দিনের মধ্যে'],
        'returned':['Returned','রিটার্ন'], 'reviews_count':['Reviews','রিভিউ'], 'rider_phone_ph':['Rider mobile number...','রাইডারের মোবাইল নাম্বার...'],
        'rules_sop':['Rules & SOP','রুলস ও এসওপি (SOP)'], 'safe_payment':['Secure Payment','নিরাপদ পেমেন্ট'], 'save_confirm':['Save & Confirm','সংরক্ষণ ও কনফার্ম'],
        'savings':['Save','সাশ্রয়!'], 'search':['Search','অনুসন্ধান'], 'search_menu':['Search menu... (Orders, Settings)','মেনু খুঁজুন... (অর্ডার, সেটিংস)'],
        'search_menu_short':['Search menu...','মেনু খুঁজুন...'], 'search_orders_ph':['Search orders, products...','অর্ডার, প্রোডাক্ট খুঁজুন...'],
        'search_placeholder':['Search products...','পণ্য খুঁজুন...'], 'sec_account':['Personal Account','পার্সোনাল অ্যাকাউন্ট'], 'sec_catalog':['Sales & Inventory Catalog','সেলস ও স্টক ক্যাটালগ'],
        'sec_dashboard':['Dashboard & Overview','ড্যাশবোর্ড ও ওভারভিউ'], 'sec_guidelines':['Support & Guidelines','সাপোর্ট ও গাইডলাইন'],
        'sec_orders':['Orders & Fulfillment','অর্ডার ও ফুলফিলমেন্ট'], 'sec_support':['Omnichannel Support','অমনিচ্যানেল সাপোর্ট'], 'see_more':['See more','আরও দেখুন'],
        'select_district_label':['Select District','জেলা সিলেক্ট করুন'], 'select_district_ph':['-- Select District --','-- জেলা বেছে নিন --'],
        'select_thana_label':['Thana / Upazila','থানা / উপজেলা'], 'select_thana_ph':['-- Select Thana --','-- থানা বেছে নিন --'], 'send_wa_msg':['Send WhatsApp Message','হোয়াটসঅ্যাপে পাঠান'],
        'settings':['Settings','সেটিংস'], 'sort_label':['Sort by:','সাজান:'], 'sort_newest':['Newest First','নতুন পণ্য আগে'],
        'sort_price_high':['Price: High to Low','দাম: বেশি থেকে কম'], 'sort_price_low':['Price: Low to High','দাম: কম থেকে বেশি'],
        'spin_badge':['🎉 Special Lucky Offer','🎉 বিশেষ সৌভাগ্য অফার'], 'spin_btn':['Spin the Wheel','হুইল ঘুরান'], 'spin_copy':['Copy Code','কোড কপি করুন'],
        'spin_coupon_desc':['Use this coupon during checkout to get discount!','চেকআউটে এই কুপন ব্যবহার করে ছাড় বুঝে নিন!'],
        'spin_launcher':['Lucky Spin Wheel','লাকি স্পিন হুইল'], 'spin_phone_label':['Your Mobile Number *','আপনার মোবাইল নম্বর *'], 'spin_reward':['🎁 Reward','🎁 উপহার'],
        'spin_sub':['Get special cash discount coupons for your shopping right now.','আপনার পছন্দের কেনাকাটায় স্পেশাল ক্যাশ ডিসকাউন্ট কুপন বুঝে নিন এখনই।'],
        'spin_title':['Spin the Wheel to Win Discounts!','হুইল ঘুরিয়ে নিশ্চিত ছাড় জিতুন!'], 'spin_use_order':['Order with Coupon','কুপন দিয়ে অর্ডার করুন'],
        'staff_admin_portal':['Staff & Admin Portal','স্টাফ ও অ্যাডমিন পোর্টাল'], 'start_shopping':['Start Shopping','কেনাকাটা শুরু করুন'],
        'status_canceled':['Cancelled','ক্যানসেল'], 'status_new':['New Order','নিউ অর্ডার'], 'status_on_hold':['On Hold','অন হোল্ড'],
        'status_processing':['Processing / Confirmed','প্রসেসিং / কনফার্ম'], 'storefront':['Storefront','স্টোরফ্রন্ট'], 'subtotal':['Subtotal','সাবটোটাল'],
        'subtotal_label':['Product Price (Subtotal):','পণ্যের মূল্য (Subtotal):'], 'system_online':['System Online','সিস্টেম সচল'],
        'tap_to_change':['Tap to change status','স্ট্যাটাস পরিবর্তন করতে চাপুন'], 'terms':['Terms & Conditions','ব্যবহারের শর্তাবলী'],
        'th_courier_trust':['Courier Trust','কুরিয়ার ট্রাস্ট'], 'th_customer':['Customer','গ্রাহক'], 'th_order':['Order','অর্ডার'], 'th_price':['Price','মূল্য'],
        'th_product':['Product','পণ্য'], 'th_product_variants':['Product & Variants','পণ্য ও ভ্যারিয়েন্ট'], 'th_quick_action':['Quick Action','কুইক অ্যাকশন'],
        'th_status':['Status','স্ট্যাটাস'], 'th_total':['Total','সর্বমোট'], 'today_new':['Today\'s New','আজকের অর্ডার'], 'total':['Total','সর্বমোট'],
        'total_payable':['Total Payable (Cash on Delivery):','সর্বমোট প্রদেয় (ক্যাশ অন ডেলিভারি):'], 'track':['Track','ট্র্যাক'],
        'track_btn':['Track Order','অর্ডার ট্র্যাক করুন'], 'track_desc':['Enter your 11-digit phone number or order code to see live status.','আপনার ১১-ডিজিটের মোবাইল নম্বর বা অর্ডার কোড দিয়ে লাইভ স্ট্যাটাস দেখুন।'],
        'track_input_ph':['e.g. 01712345678 or #ORD-XXXXXX','যেমন: 01712345678 অথবা #ORD-XXXXXX'], 'track_order':['Track Order','অর্ডার ট্র্যাক করুন'],
        'track_order_live':['Track Order Live','লাইভ ট্র্যাক করুন'], 'track_parcel_title':['Track Your Parcel','আপনার পার্সেল ট্র্যাক করুন'],
        'tracking':['Tracking','ট্র্যাকিং'], 'trust_radar':['Customer Trust Radar','কাস্টমার ট্রাস্ট রাডার'], 'view_all':['View All','সব দেখুন'],
        'view_all_products':['View All Products','সব পণ্য দেখুন'], 'view_on_courier':['View on Courier Site','কুরিয়ার পোর্টালে দেখুন'],
        'voice_badge':['🎙️ Voice Order Assistant','🎙️ ভয়েস অর্ডার অ্যাসিস্ট্যান্ট'], 'voice_live_ph':['Listening... speak now...','শুনছি... এখন কথা বলুন...'],
        'voice_order_launcher':['Voice Order','মুখে বলে অর্ডার'], 'voice_phone_label':['Phone Number (11 digits):','মোবাইল নম্বর (১১ ডিজিট):'],
        'voice_speech_label':['Your Speech (Auto-transcribed):','আপনার কথা (স্বয়ংক্রিয় টেক্সট):'],
        'voice_sub':['Tap the mic and speak your name, phone, address, and product clearly.','মাইক্রোফোনে চাপ দিয়ে আপনার নাম, ফোন নম্বর, ঠিকানা ও পণ্যের নাম স্পষ্ট করে বলুন।'],
        'voice_submit_btn':['Confirm Voice Order','ভয়েস অর্ডার সম্পন্ন করুন'], 'voice_timer_hint':['Tap to speak','চাপ দিয়ে কথা বলুন'],
        'voice_title':['Confirm Order by Voice!','মুখে বলে অর্ডার নিশ্চিত করুন!'], 'welcome':['Welcome,','স্বাগতম,'],
        'whats_next':['What is the Next Step?','পরবর্তী ধাপ কী?'], 'whatsapp':['WhatsApp','হোয়াটসঅ্যাপ'], 'your_shopping_bag':['Your Shopping Bag','আপনার শপিং ব্যাগ']
    };

    var categoryTranslations = {
        'সকল পণ্য':['All Products','সকল পণ্য'], 'সব':['All','সব'], 'সব প্রোডাক্ট':['All Products','সব প্রোডাক্ট'], 'বাচ্চাদের পণ্য':['Baby Items','বাচ্চাদের পণ্য'], 'খাদ্য ও মুদি':['Grocery & Foods','খাদ্য ও মুদি'],
        'পোশাক ও ফ্যাশন':['Fashion & Clothing','পোশাক ও ফ্যাশন'], 'স্বাস্থ্য ও অর্গানিক':['Health & Organic','স্বাস্থ্য ও অর্গানিক'], 'ঘরের জিনিসপত্র':['Home & Living','ঘরের জিনিসপত্র'], 'ইলেকট্রনিক্স':['Electronics','ইলেকট্রনিক্স'],
        'বিশেষ অফার':['Special Offers','বিশেষ অফার'], 'অফার':['Offers','অফার'], 'ডায়পার':['Diapers','ডায়পার'], 'ডায়াপার':['Diapers','ডায়াপার'], 'প্যান্ট ডায়পার':['Pant Diapers','প্যান্ট ডায়পার'], 'প্যান্ট ডায়াপার':['Pant Diapers','প্যান্ট ডায়াপার'],
        'স্কার্ট ডায়পার':['Skirt Diapers','স্কার্ট ডায়পার'], 'বাচ্চাদের বিছানা':['Baby Bedding','বাচ্চাদের বিছানা'], 'বেবি নকশিকাঁথা':['Baby Nakshi Katha','বেবি নকশিকাঁথা'], 'নকশী কাঁথা':['Handmade Katha','নকশী কাঁথা'], 'প্রিমিয়াম কাঁথা':['Premium Katha','প্রিমিয়াম কাঁথা'],
        'ডায়াপার ও ব্যাগ':['Diapers & Bags','ডায়াপার ও ব্যাগ'], 'ডায়াপার ও ব্যাগ':['Diapers & Bags','ডায়াপার ও ব্যাগ'], 'খেলনা সামগ্রী':['Baby Toys','খেলনা সামগ্রী'], 'খেলনা':['Baby Toys','খেলনা'], 'বেবি টয়':['Baby Toys','বেবি টয়'],
        'বেবি কেয়ার':['Baby Care','বেবি কেয়ার'], 'বেবি কেয়ার':['Baby Care','বেবি কেয়ার'], 'বেবি ড্রেস':['Baby Dresses','বেবি ড্রেস'], 'বেবি পিলো':['Baby Pillows','বেবি পিলো'], 'বেবি ডায়াপার':['Baby Diapers','বেবি ডায়াপার'],
        'বেবি ডায়াপার':['Baby Diapers','বেবি ডায়াপার'], 'বেবি ফিডার':['Baby Feeders','বেবি ফিডার'], 'বেবি কম্বল':['Baby Blankets','বেবি কম্বল'], 'বেবি ওয়াইপস':['Baby Wipes','বেবি ওয়াইপস'], 'ম্যাজিক কেলিগ্রাফি':['Magic Calligraphy','ম্যাজিক কেলিগ্রাফি'],
        'শীতের পোশাক':['Winter Clothing','শীতের পোশাক'], 'ব্যাগ':['Bags','ব্যাগ']
    };

    var badgeTranslations = {
        'হট অফার':['Hot Offer','হট অফার'], 'হট ডিল':['Hot Deal','হট ডিল'], 'নতুন':['New','নতুন'], 'নতুন কালেকশন':['New Collection','নতুন কালেকশন'],
        'জনপ্রিয়':['Popular','জনপ্রিয়'], 'বেস্ট সেলার':['Best Seller','বেস্ট সেলার'], 'অফার':['Special Offer','অফার'], 'বিশেষ অফার':['Special Offer','বিশেষ অফার']
    };

    function getSavedLanguage() {
        var lang = 'en';
        try { lang = localStorage.getItem(STORAGE_KEY) || ''; } catch (_) {}
        if (!lang) {
            var m = document.cookie.match(new RegExp('(^|;\\s*)' + COOKIE_KEY + '=([^;]+)'));
            if (m) lang = m[2];
        }
        if (lang === 'bn' || lang === 'en') return lang;
        // Maya Moni Shop: Bangla-first unless the visitor picked a language.
        return IS_MAYAMONI_HOST ? 'bn' : 'en';
    }

    function setLanguage(lang) {
        if (lang !== 'en' && lang !== 'bn') return;
        try { localStorage.setItem(STORAGE_KEY, lang); } catch (_) {}
        document.cookie = COOKIE_KEY + '=' + lang + '; path=/; max-age=31536000; SameSite=Lax';
        applyLanguage(lang);
        window.dispatchEvent(new CustomEvent('kb:languageChanged', { detail: { lang: lang } }));
    }

    function t(key, lang) {
        var idx = ((lang || getSavedLanguage()) === 'bn') ? 1 : 0;
        return (dictionary[key] && dictionary[key][idx]) ? dictionary[key][idx] : key;
    }

    function applyLanguage(lang) {
        lang = lang || getSavedLanguage();
        document.documentElement.lang = lang;
        var idx = (lang === 'bn') ? 1 : 0;

        [
            ['[data-i18n], [data-i18n-nav]', el => el.getAttribute('data-i18n') || el.getAttribute('data-i18n-nav'), dictionary, 'textContent'],
            ['[data-i18n-placeholder]', el => el.getAttribute('data-i18n-placeholder'), dictionary, 'placeholder'],
            ['[data-i18n-title]', el => el.getAttribute('data-i18n-title'), dictionary, 'title'],
            ['[data-i18n-cat]', el => el.getAttribute('data-i18n-cat'), categoryTranslations, 'textContent'],
            ['[data-i18n-badge]', el => el.getAttribute('data-i18n-badge'), badgeTranslations, 'textContent']
        ].forEach(([sel, getK, dict, prop]) => {
            document.querySelectorAll(sel).forEach(el => {
                var k = getK(el);
                // Ayan Shop (tenant 6): categories stay Bangla on nav,
                // filter, breadcrumb and cards even in English mode.
                if (IS_AYAN_HOST && dict === categoryTranslations) {
                    if (AYAN_CATEGORY_BN[k]) el[prop] = AYAN_CATEGORY_BN[k];
                    return;
                }
                if (IS_AYAN_HOST && dict === badgeTranslations) return;
                if (IS_MAYAMONI_HOST && dict === categoryTranslations) {
                    if (MAYAMONI_CATEGORY_BN[k]) el[prop] = MAYAMONI_CATEGORY_BN[k];
                    return;
                }
                if (IS_MAYAMONI_HOST && dict === badgeTranslations) return;
                if (IS_AYAN_HOST && (k === 'all_products' || k === 'all')) { el[prop] = 'সব পণ্য'; return; }
                if (IS_AYAN_HOST && k === 'view_all_products') { el[prop] = 'সব পণ্য দেখুন'; return; }
                if (dict[k]?.[idx]) el[prop] = dict[k][idx];
            });
        });

        document.querySelectorAll('[data-lang-btn]').forEach(btn => {
            var active = btn.getAttribute('data-lang-btn') === lang;
            btn.className = `px-2 py-0.5 rounded-md text-[11px] transition active:scale-95 cursor-pointer ${active ? 'font-black bg-white text-orange-600 shadow-xs' : 'font-semibold text-gray-500 hover:text-gray-900'}`;
        });

        document.querySelectorAll('.kb-current-lang-text').forEach(el => { el.textContent = (lang === 'bn') ? 'বাংলা' : 'English'; });
    }

    window.kbI18n = { getLanguage: getSavedLanguage, setLanguage: setLanguage, t: t, apply: applyLanguage, translateDistrict: d => d, dictionary, categoryTranslations, badgeTranslations };
    window.kbSelectLang = setLanguage;

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => applyLanguage());
    else applyLanguage();
})();
