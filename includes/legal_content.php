<?php
/**
 * Centralized CMS Defaults, Legacy Upgrade Helpers, and Text Formatting
 * for Driyum Legal Pages & Contact Page Copy.
 */

function driyum_legal_defaults(): array {
    $store_email = function_exists('get_setting') ? get_setting('support_email', 'contact@driyum.com') : 'contact@driyum.com';
    $store_phone = function_exists('get_setting') ? get_setting('support_phone', '+91 9419809801') : '+91 9419809801';

    return [
        // Contact Page CMS Copy
        'contact_hero_eyebrow' => 'Customer support & enquiries',
        'contact_hero_title' => 'Get in touch with Driyum',
        'contact_hero_desc' => 'Questions about your order, wholesale partnerships, or product ingredients? Write to our team in Srinagar and we will respond promptly.',
        'contact_support_hours' => 'Monday – Saturday, 10:00 AM to 6:30 PM IST',
        'contact_response_time' => 'Typically replies within 24 business hours',

        // Privacy Policy
        'legal_privacy_title' => 'Privacy Policy',
        'legal_privacy_subtitle' => 'How Driyum collects, uses, safeguards, and respects your personal data.',
        'legal_privacy_effective_date' => 'December 2026',
        'legal_privacy_policy' => "## 1. Overview & Commitment\nDriyum Pvt. Ltd. (\"Driyum\", \"we\", \"our\", or \"us\") values your trust and is committed to protecting your personal information. This Privacy Policy explains how we collect, use, store, and safeguard data when you browse our storefront, create a customer account, or place an order.\n\n## 2. Information We Collect\nWhen you interact with our website, we may collect the following categories of information:\n- Account and contact details: full name, email address, phone number, and password hash.\n- Shipping and billing details: delivery address, city, state, PIN code, and order notes.\n- Order and transaction references: purchased items, invoice numbers, payment method status, and courier tracking identifiers.\n- Support correspondence: inquiries submitted via our contact form or customer support channels.\n- Technical usage data: session cookies required for cart persistence, login security, and site performance.\n\n## 3. How We Use Your Information\nWe process your personal information strictly for legitimate business and fulfillment needs:\n- Processing, packing, dispatching, and delivering your orders accurately.\n- Generating tax invoices and sending order confirmations or shipment status notifications.\n- Verifying customer identity when checking order tracking or handling support requests.\n- Preventing fraudulent orders and maintaining storefront security.\n- Responding to inquiries, refund claims, and product feedback.\n\n## 4. Payments & Data Security\nAll online payments (UPI, cards, wallets, net banking) are processed over encrypted connections through authorized third-party payment gateways such as Razorpay. Driyum never collects, processes, or stores your raw card numbers, CVV, UPI PINs, or banking credentials on our servers.\n\n## 5. Sharing with Trusted Partners\nWe never sell, rent, or trade your personal information. Your details are shared strictly on a need-to-know basis with:\n- Logistics and courier partners (such as India Post and surface/air carriers) solely to deliver your parcels.\n- Payment processors solely to authorize and settle transactions or issue approved refunds.\n- Legal or regulatory authorities when strictly required under applicable Indian law.\n\n## 6. Your Rights & Account Control\nYou can review and update your profile details anytime from your Account Settings page, manage saved items in your Wishlist, or request account correction or deletion by contacting our support team at {$store_email}.\n\n## 7. Contact & Grievance Support\nIf you have questions regarding this Privacy Policy or how your data is handled, reach us at {$store_email} or call {$store_phone} (Driyum Pvt. Ltd., Baghi Mehtab, Srinagar, Jammu & Kashmir 190019).",

        // Terms & Conditions
        'legal_terms_title' => 'Terms & Conditions',
        'legal_terms_subtitle' => 'Clear guidelines governing orders, food product standards, pricing, and website use.',
        'legal_terms_effective_date' => 'December 2026',
        'legal_terms_conditions' => "## 1. Acceptance of Terms\nBy accessing, browsing, or placing an order on the Driyum website, you agree to be bound by these Terms & Conditions, along with our Privacy Policy and Returns & Refund Policy. If you do not agree with any provision, please discontinue using the platform.\n\n## 2. Products & Intended Consumption\nDriyum specializes in dehydrated fruits, dehydrated Kashmiri vegetables (Hokh Suin), dry fruits, and specialty snack packs:\n- Dehydrated fruits and ready-to-eat snacks are prepared for direct consumption.\n- Dehydrated vegetables (Hokh Suin) are culinary ingredients intended strictly for soaking and cooking prior to consumption.\n- Packaging imagery is illustrative; natural variation in fruit/vegetable cut, colour, and crispness is expected across harvests.\n\n## 3. Accuracy of Information & Pricing\nAll prices are listed in Indian Rupees (INR) and are subject to applicable GST or shipping fees shown clearly at checkout before order confirmation. While we take utmost care in pricing and stock accuracy, Driyum reserves the right to cancel or refuse an order in case of unforeseen pricing errors, inventory shortages, or unserviceable delivery PIN codes (with a full refund for prepaid orders).\n\n## 4. Orders, Verification & Dispatch\nYou confirm that all recipient names, shipping addresses, and phone numbers provided during checkout are accurate and reachable. Failed deliveries resulting from incorrect addresses or repeated non-availability may incur return-to-origin (RTO) or re-dispatch handling adjustments.\n\n## 5. Accounts, Reviews & Acceptable Use\nCustomer accounts are intended for personal shopping only. You are responsible for maintaining confidentiality of your login credentials. Automated scraping, fraudulent promo/affiliate abuse, or defamatory review submissions are strictly prohibited.\n\n## 6. Intellectual Property\nAll trademarks, brand logos, product photography, copy, and packaging designs displayed on this website belong exclusively to Driyum Pvt. Ltd. and may not be reproduced commercially without prior written consent.\n\n## 7. Governing Law & Jurisdiction\nThese Terms & Conditions are governed by the laws of India. Any disputes arising out of transactions on Driyum shall be subject to the exclusive jurisdiction of the courts in Srinagar, Jammu & Kashmir.",
        'legal_disclaimer' => "## Food, Allergen & Agricultural Disclaimer\n- Agricultural Variations: Driyum products are crafted from natural fruits and vegetables without artificial colour standardization. Seasonal variations in aroma, shade, sweetness, and texture are completely natural.\n- Nutritional Figures: Nutritional data displayed online or on packs reflects approximate standard food composition benchmarks and may vary slightly between harvest batches.\n- Dietary & Medical Notice: Products are processed in a facility that handles tree nuts, seeds, and dry fruits. Customers with allergies or specific medical conditions should consult a qualified healthcare professional before consumption.\n- Culinary Preparation: Dehydrated vegetable varieties must be thoroughly rehydrated and cooked before eating and are not intended as raw snacks.",

        // Refund & Cancellation Policy
        'legal_refund_title' => 'Refund & Cancellation Policy',
        'legal_refund_subtitle' => 'Transparent guidelines for order cancellations, quality claims, unboxing verification, and refund timelines.',
        'legal_refund_effective_date' => 'December 2026',
        'legal_returns_refunds' => "## 1. Food Safety & Non-Returnable Policy\nBecause all Driyum items are perishable food and culinary products, opened or delivered food packets cannot be returned or exchanged once delivered, in order to uphold strict hygiene and food-safety standards.\n\n## 2. When You Are Eligible for a Refund or Replacement\nWe stand behind every parcel that leaves our Srinagar facility. Full refunds or free replacements are approved in the following verified scenarios:\n- Outer parcel or inner food pouches arrived crushed, torn, or physically damaged in transit.\n- Food pouch seal arrived punctured, unsealed, or visibly compromised upon delivery.\n- Incorrect item, wrong weight variant, or missing product compared to your tax invoice.\n- Product received past its shelf-life or spoiled due to transit compromise.\n\n## 3. Mandatory Unboxing Video Verification\nTo help our quality team resolve courier or packing claims fairly and rapidly, a continuous 360-degree unboxing video is mandatory:\n- Film the unopened sealed outer parcel showing the shipping label clearly before cutting the tape.\n- Continue recording without cuts or pauses while opening the box and inspecting each inner pouch and seal.\n- Submit your Order ID, clear photos, and the unboxing video within 48 hours of delivery via WhatsApp ({$store_phone}) or email ({$store_email}).",
        'legal_cancellation_policy' => "## 4. Order Cancellation Before Dispatch\nYou may request order cancellation before your shipment has been packed and handed over to our courier partner:\n- Contact us immediately at {$store_email} or {$store_phone} with your Order ID (`ORD-...`) and registered email/phone.\n- Once an order status changes to \"Shipped\" with an assigned AWB tracking number, cancellation is no longer possible.",
        'legal_refund_process' => "## 5. Refund Approval & Credit Timelines\nOnce our team reviews your verification evidence or confirms a pre-dispatch cancellation:\n- Claim Review: Verified within 24–48 business hours of receiving complete details.\n- Prepaid Orders (UPI / Card / Net Banking): Refunds are initiated back to your original payment source via our payment gateway and typically reflect within 5–7 business days depending on your bank.\n- Cash on Delivery (COD) Orders: Approved refunds are transferred via UPI or NEFT bank transfer after collecting your verified payout details.\n- Non-Eligible Claims: Taste preferences, minor natural variations in seasonal dried fruit texture, requests made after 48 hours of delivery, or claims without an unedited unboxing video cannot be approved.",
    ];
}

/**
 * Exact untouched legacy stub texts previously bundled with admin/manage_pages.php.
 * Comparing normalized full strings ensures custom admin edits are never overridden.
 */
function driyum_is_legacy_legal_stub(string $key, string $val): bool {
    $norm = trim(preg_replace("/\r\n|\r/", "\n", $val));
    if ($norm === '') {
        return true;
    }
    $exact_stubs = [
        'legal_privacy_policy' => [
            "At Driyum, we value your privacy and are committed to protecting your personal information. When you visit our website or place an order, we may collect basic details such as your name, phone number, email address, delivery address, and payment-related information.\n\nThis information is collected solely for the purpose of processing orders, providing customer support, and improving our services. We do not sell, rent, or share your personal data with third parties, except where required to complete your order (such as payment gateways and delivery partners) or when required by law.",
        ],
        'legal_terms_conditions' => [
            "By accessing and using the Driyum website, you agree to comply with these terms and conditions.\n\nAll products sold by Driyum are food products. Dehydrated fruits are intended for direct consumption, while dehydrated vegetables are intended for cooking purposes only. Product images shown on the website are for representation purposes only. Actual product colour, size, and texture may vary due to natural variations in fruits and vegetables.",
        ],
        'legal_returns_refunds' => [
            "Due to the nature of food products, returns are not accepted once an order has been delivered. Refunds may be considered only in special cases, including damaged packaging or unsealed pouches. To request a refund, customers are required to share a clear unboxing video of the package.",
        ],
        'legal_disclaimer' => [
            "Driyum products are made using natural fruits and vegetables. As these are agricultural products, variations in colour, taste, texture, and appearance may occur. Nutritional values are approximate. Consult a professional before consumption if you have medical conditions.",
        ],
    ];
    return isset($exact_stubs[$key]) && in_array($norm, $exact_stubs[$key], true);
}

/**
 * Fetch policy setting with automatic upgrade fallback when DB holds only untouched legacy stub text.
 */
function driyum_get_cms_text(string $key): string {
    $defaults = driyum_legal_defaults();
    $fallback = $defaults[$key] ?? '';
    $saved = function_exists('get_setting') ? get_setting($key, null) : null;
    if ($saved === null || driyum_is_legacy_legal_stub($key, (string)$saved)) {
        return $fallback;
    }
    return (string)$saved;
}

/**
 * Parse CMS text supporting "## Section Title", "- bullet" / "• bullet", and paragraphs cleanly.
 * Returns ['toc' => [['id'=>..., 'title'=>...]], 'html' => '...']
 */
function driyum_render_legal_markdown(string $raw, string $id_prefix = 'sec'): array {
    $normalized = str_replace(["\r\n", "\r"], "\n", trim($raw));
    $lines = explode("\n", $normalized);

    $toc = [];
    $blocks = [];
    $current_bullets = [];
    $sec_index = 0;

    $flush_bullets = function () use (&$current_bullets, &$blocks) {
        if (empty($current_bullets)) return;
        $items_html = '';
        foreach ($current_bullets as $item) {
            $items_html .= '<li class="flex items-start gap-2.5 text-sm sm:text-[15px] text-slate-600 leading-relaxed">'
                . '<span class="w-1.5 h-1.5 rounded-full bg-[#004F42] mt-2 shrink-0" aria-hidden="true"></span>'
                . '<span>' . htmlspecialchars($item) . '</span>'
                . '</li>';
        }
        $blocks[] = '<ul class="space-y-2 my-3 pl-1">' . $items_html . '</ul>';
        $current_bullets = [];
    };

    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '') {
            $flush_bullets();
            continue;
        }

        if (strpos($trim, '## ') === 0) {
            $flush_bullets();
            $sec_index++;
            $heading = trim(substr($trim, 3));
            $sec_id = $id_prefix . '-' . $sec_index;
            $toc[] = ['id' => $sec_id, 'title' => $heading];
            $margin = $sec_index === 1 ? 'mt-0' : 'mt-8 pt-6 border-t border-slate-100';
            $blocks[] = '<h3 id="' . htmlspecialchars($sec_id) . '" class="scroll-mt-28 ' . $margin . ' mb-3 text-lg sm:text-xl font-heading font-bold text-slate-900">'
                . htmlspecialchars($heading)
                . '</h3>';
            continue;
        }

        if (strpos($trim, '- ') === 0 || strpos($trim, '• ') === 0) {
            $bullet_text = ltrim(substr($trim, strpos($trim, '• ') === 0 ? strlen('• ') : 2));
            $current_bullets[] = $bullet_text;
            continue;
        }

        $flush_bullets();
        $blocks[] = '<p class="text-sm sm:text-[15px] text-slate-600 leading-relaxed mb-3.5">'
            . htmlspecialchars($trim)
            . '</p>';
    }
    $flush_bullets();

    return [
        'toc' => $toc,
        'html' => implode("\n", $blocks),
    ];
}
