<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';
?>

<!DOCTYPE html>
<html lang="en">
<?php
    $page_title = "Help, Policies and Legal";
    $meta_description = "Frequently asked questions about shipping, returns, orders, and more at KHOMYAKOV.";
    include 'includes/head.php';
?>
    <style>
        html { scroll-behavior: smooth; }

        .legal-hero {
            padding: 120px 40px 60px;
            text-align: center;
            border-bottom: 1px solid #e8e8e8;
        }
        .legal-hero h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 28px;
            font-weight: 400;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: #0d1b4b;
            margin: 0;
        }

        .help-wrapper {
            display: grid;
            grid-template-columns: 220px 1fr;
            gap: 80px;
            max-width: 1100px;
            margin: 0 auto;
            padding: 80px 40px 120px;
        }

        /* ── Sidebar ── */
        .help-sidebar {
            position: sticky;
            top: 130px;
            height: fit-content;
        }
        .sidebar-group {
            margin-bottom: 36px;
        }
        .sidebar-group-label {
            font-family: 'Cormorant Garamond', serif;
            font-size: 9px;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #aaa;
            margin-bottom: 12px;
            display: block;
        }
        .sidebar-group a {
            display: block;
            font-family: 'Cormorant Garamond', serif;
            font-size: 12px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #555;
            text-decoration: none;
            padding: 7px 0;
            border-bottom: 1px solid transparent;
            width: fit-content;
            transition: color 0.2s, border-color 0.2s;
        }
        .sidebar-group a:hover,
        .sidebar-group a.active {
            color: #002e7a;
            border-bottom-color: #002e7a;
        }

        /* ── Main content ── */
        .help-main {
            display: flex;
            flex-direction: column;
            gap: 90px;
        }
        .help-block {
            scroll-margin-top: 120px;
        }
        .help-block-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 11px;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #002e7a;
            font-weight: 400;
            padding-bottom: 14px;
            border-bottom: 1px solid #d8d8d8;
            margin-bottom: 44px;
        }

        /* FAQ category */
        .faq-cat {
            margin-bottom: 52px;
        }
        .faq-cat:last-child { margin-bottom: 0; }
        .faq-cat-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 10px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: #888;
            margin-bottom: 28px;
            font-weight: 400;
        }
        .faq-item {
            margin-bottom: 32px;
            padding-bottom: 32px;
            border-bottom: 1px solid #f0f0f0;
        }
        .faq-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .faq-item h4 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 14px;
            font-weight: 500;
            color: #0d1b4b;
            margin-bottom: 10px;
            letter-spacing: 0.3px;
        }
        .faq-item p, .faq-item li {
            font-family: 'Cormorant Garamond', serif;
            font-size: 13.5px;
            line-height: 1.8;
            color: #555;
        }
        .faq-item ul {
            padding-left: 18px;
            margin: 10px 0;
        }
        .faq-item p + p { margin-top: 12px; }
        .faq-note {
            font-style: italic;
            color: #888 !important;
            font-size: 12.5px !important;
        }

        /* Policy text */
        .policy-text p,
        .policy-text li {
            font-family: 'Cormorant Garamond', serif;
            font-size: 13.5px;
            line-height: 1.9;
            color: #555;
            margin-bottom: 18px;
        }
        .policy-text h4 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #0d1b4b;
            margin: 34px 0 14px;
            font-weight: 400;
        }
        .policy-text ul {
            padding-left: 0;
            list-style: none;
            margin-bottom: 18px;
        }
        .policy-text ul li {
            padding-left: 16px;
            position: relative;
            margin-bottom: 10px;
        }
        .policy-text ul li::before {
            content: '–';
            position: absolute;
            left: 0;
            color: #002e7a;
        }
        .policy-note {
            font-style: italic;
            color: #888 !important;
            font-size: 12.5px !important;
        }
        .policy-meta {
            font-family: 'Cormorant Garamond', serif;
            font-size: 11px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #aaa;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ebebeb;
        }

        /* Legal links list */
        .legal-links-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .legal-link-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 0;
            border-bottom: 1px solid #f0f0f0;
            text-decoration: none;
        }
        .legal-link-item span {
            font-family: 'Cormorant Garamond', serif;
            font-size: 13px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #0d1b4b;
        }
        .legal-link-item .arrow {
            font-size: 14px;
            color: #002e7a;
            transition: transform 0.2s;
        }
        .legal-link-item:hover .arrow { transform: translateX(4px); }

        @media (max-width: 900px) {
            .help-wrapper {
                grid-template-columns: 1fr;
                gap: 0;
                padding: 60px 24px 100px;
            }
            .help-sidebar { display: none; }
            .legal-hero { padding: 100px 24px 50px; }
        }
    </style>
<body class="help-page">
    <?php include 'includes/header.php'; ?>

    <div class="legal-hero">
        <h1>Help, Policies and Legal</h1>
    </div>

    <div class="help-wrapper">
        <!-- Sidebar -->
        <aside class="help-sidebar">
            <div class="sidebar-group">
                <span class="sidebar-group-label">Help</span>
                <a href="#faq" class="active">FAQ</a>
            </div>
            <div class="sidebar-group">
                <span class="sidebar-group-label">Policies</span>
                <a href="#shipping">Shipment Policy</a>
                <a href="#refund">Refund Policy</a>
            </div>
            <div class="sidebar-group">
                <span class="sidebar-group-label">Legal</span>
                <a href="#terms">Terms &amp; Conditions</a>
                <a href="#privacy">Privacy Policy</a>
                <a href="#cookies">Cookies Policy</a>
            </div>
        </aside>

        <!-- Main -->
        <main class="help-main">

            <!-- ── FAQ ── -->
            <div id="faq" class="help-block">
                <h2 class="help-block-title">Frequently Asked Questions</h2>

                <!-- Shipping & Delivery -->
                <div class="faq-cat">
                    <p class="faq-cat-title">Shipping &amp; Delivery</p>

                    <div class="faq-item">
                        <h4>1. What locations do you ship to?</h4>
                        <p>We ship to most locations across India.</p>
                    </div>
                    <div class="faq-item">
                        <h4>2. How much does shipping cost?</h4>
                        <p>Shipping costs are calculated at checkout based on your delivery location.</p>
                    </div>
                    <div class="faq-item">
                        <h4>3. How long will it take for my order to arrive?</h4>
                        <p>Orders are processed within 1–3 business days. Once dispatched, delivery typically takes 3–7 business days, depending on your location. You can check your estimated delivery time on our Shipping &amp; Returns page.</p>
                    </div>
                    <div class="faq-item">
                        <h4>4. Can I track the status of my order?</h4>
                        <p>Yes. You will receive an email with a tracking number as soon as your order has been dispatched from our warehouse. You can use this tracking number to monitor your shipment at any time.</p>
                    </div>
                </div>

                <!-- Returns & Exchanges -->
                <div class="faq-cat">
                    <p class="faq-cat-title">Returns &amp; Exchanges</p>

                    <div class="faq-item">
                        <h4>1. Do you offer returns or exchanges?</h4>
                        <p>At this time, we do not offer returns or exchanges. Every piece is carefully inspected before dispatch to ensure it meets our quality standards. We strongly recommend reviewing all product details, size charts, and descriptions thoroughly before placing your order. If you have any questions prior to checkout, please do not hesitate to contact us — we are happy to assist.</p>
                    </div>
                    <div class="faq-item">
                        <h4>2. What should I do if I receive a damaged, defective, incomplete, or incorrect order?</h4>
                        <p>In the event that you receive a damaged, defective, incomplete, or incorrect item, please notify us within 48 hours of delivery by email, along with clear images of the product received. When submitting your request, please ensure the following:</p>
                        <ul>
                            <li>Include a minimum of 3 and a maximum of 5 photographs.</li>
                            <li>Ensure that the images are clear and that the damaged, defective, or incorrect part of the item is clearly highlighted.</li>
                            <li>Include an image of the original labels and tags intact, along with a copy of the invoice.</li>
                        </ul>
                        <p>Please contact us at <a href="mailto:support@khomyakov.com" style="color:#002e7a;">support@khomyakov.com</a>. Our team will review your case and respond within 48 hours with the best possible resolution.</p>
                        <p class="faq-note">Please note: any request raised after 48 hours of delivery may not be considered.</p>
                    </div>
                </div>

                <!-- Orders -->
                <div class="faq-cat">
                    <p class="faq-cat-title">Orders</p>

                    <div class="faq-item">
                        <h4>1. Where is my order?</h4>
                        <p>Once your order has been confirmed, you will receive an email with your shipping details and a tracking number. You can sign in to your account, navigate to 'My Profile', and check your order's tracking and shipping status at any time. Alternatively, you can use the tracking number provided in your shipping confirmation email.</p>
                    </div>
                    <div class="faq-item">
                        <h4>2. What payment options do you offer?</h4>
                        <p>We accept all major payment methods through our secure payment gateway, Razorpay, including Credit Cards, Debit Cards, UPI, Net Banking, and Wallets. Cash on Delivery (COD) is not available at this time.</p>
                    </div>
                    <div class="faq-item">
                        <h4>3. Where can I find the invoice for my order?</h4>
                        <p>You can download your commercial invoice directly from your customer account once your order has been confirmed.</p>
                    </div>
                    <div class="faq-item">
                        <h4>4. Can I cancel my order?</h4>
                        <p>Your order may be cancelled within one hour of placing it. To request a cancellation, please contact our customer care team as soon as possible. Once your order has been processed and dispatched, cancellation will no longer be possible.</p>
                        <p class="faq-note">Please note: cancellations can only be processed before the order has been shipped. We cannot guarantee cancellation after this point.</p>
                    </div>
                    <div class="faq-item">
                        <h4>5. Can I make changes to my order after it has been placed?</h4>
                        <p>We are unable to modify orders once they have been placed. However, if your order has not yet been shipped, we can cancel it and issue a full refund, allowing you to place a new order with the correct items. Please contact our customer care team at <a href="mailto:support@khomyakov.com" style="color:#002e7a;">support@khomyakov.com</a> as soon as possible. No changes can be made once the order has been dispatched.</p>
                    </div>
                    <div class="faq-item">
                        <h4>6. I have entered an incorrect shipping address. How can I change it?</h4>
                        <p>If you need to update your shipping address, please contact us immediately. Address changes can only be made before the order has been dispatched. Once your order has shipped, we are unable to redirect it to a different address.</p>
                    </div>
                    <div class="faq-item">
                        <h4>7. Can I add an item to an existing order?</h4>
                        <p>We are unable to add items to an existing order. Any additional items will need to be placed as a separate order. If your original order has not yet been processed at our logistics centre, we may be able to combine both orders into a single shipment. To maximise the likelihood of receiving all items together, please contact us as soon as possible after placing your order.</p>
                    </div>
                </div>

                <!-- Other -->
                <div class="faq-cat">
                    <p class="faq-cat-title">Other</p>

                    <div class="faq-item">
                        <h4>1. How often do you restock pieces?</h4>
                        <p>KHOMYAKOV produces limited quantities and items are rarely restocked. We recommend placing your order promptly to avoid missing out.</p>
                    </div>
                    <div class="faq-item">
                        <h4>2. How do I find the right size?</h4>
                        <p>Exact measurements for each piece are listed on the respective product page under the 'Size &amp; Fit' section. You can also refer to our Size Guide for approximate international sizing references and circumference measurements to help guide your selection. For further advice, please contact our customer care team at <a href="mailto:support@khomyakov.com" style="color:#002e7a;">support@khomyakov.com</a>.</p>
                    </div>
                    <div class="faq-item">
                        <h4>3. What fabrics do you use?</h4>
                        <p>All fabric information is available on the product page of each item under the 'Fabric' section.</p>
                    </div>
                    <div class="faq-item">
                        <h4>4. How do I care for my KHOMYAKOV pieces?</h4>
                        <p>Care guidelines for each piece are provided on the product page under the 'Care' section. For any additional advice, please contact our customer care team at <a href="mailto:support@khomyakov.com" style="color:#002e7a;">support@khomyakov.com</a>.</p>
                    </div>
                </div>
            </div>

            <!-- ── Shipment Policy ── -->
            <div id="shipping" class="help-block">
                <h2 class="help-block-title">Shipment Policy</h2>
                <div class="policy-text">
                    <p>We ship to most locations across India. Orders are processed within 1–3 business days. Once dispatched, delivery typically takes 3–7 business days, depending on your location. Shipping costs, if applicable, are calculated at checkout based on your delivery address.</p>
                    <p>Orders placed before 2:00 PM on a working day will be dispatched on the same day. Orders placed after 2:00 PM will be dispatched on the following working day.</p>
                    <p>As KHOMYAKOV is currently managed by a small team, additional preparation time may occasionally be required during special events or high-demand periods. In such cases, customers will be notified by email in advance.</p>
                    <p>Once your order has been dispatched, you will receive a shipping confirmation email containing your tracking details. It is the customer's responsibility to ensure that the delivery address provided is accurate and complete. KHOMYAKOV cannot be held liable for delayed or undelivered orders resulting from an incorrect or incomplete address.</p>
                    <p>The risk and responsibility for products passes to the customer upon delivery to the address provided at the time of placing the order.</p>

                </div>
            </div>

            <!-- ── Refund Policy ── -->
            <div id="refund" class="help-block">
                <h2 class="help-block-title">Refund &amp; Exchange Policy</h2>
                <div class="policy-text">
                    <p>Every KHOMYAKOV piece is crafted and inspected with care before dispatch. As the brand is in its early operational phase, refunds and exchanges are not offered at this stage, in order to maintain production stability and uphold our quality standards.</p>
                    <p>We strongly recommend reviewing all product details, size charts, and descriptions carefully before placing your order. If you have any questions regarding sizing, fit, or fabric, please contact us prior to checkout — we are happy to assist.</p>

                    <h4>Exceptions</h4>
                    <p>In the rare event that you receive a damaged, defective, incomplete, or incorrect item, please notify us within 48 hours of delivery. Your notification must include:</p>
                    <ul>
                        <li>Clear images of the product received (minimum 3, maximum 5 photographs).</li>
                        <li>The damaged, defective, or incorrect part of the item clearly highlighted in the images.</li>
                        <li>An image of the original labels and tags, still intact.</li>
                        <li>A copy of the invoice.</li>
                    </ul>
                    <p>Upon receipt and verification of the above, our team will review the case and provide the best possible resolution within 48 hours.</p>

                    <h4>Please Note</h4>
                    <ul>
                        <li>Requests raised after 48 hours of delivery may not be considered.</li>
                        <li>Items that have been worn, washed, altered, or used are not eligible for review.</li>
                        <li>All decisions regarding exceptions are made at the sole discretion of KHOMYAKOV.</li>
                    </ul>

                </div>
            </div>

            <!-- ── Terms & Conditions ── -->
            <div id="terms" class="help-block">
                <h2 class="help-block-title">Terms &amp; Conditions</h2>
                <div class="policy-text">


                    <h4>1. Legal Information and Acceptance</h4>
                    <p>www.khomyakov.com is operated by KHOMYAKOV. GST Identification Number: 24CARPV3937N1ZQ. State of Registration: Gujarat, India. Constitution: Proprietorship. Contact &amp; Grievance Email: <a href="mailto:support@khomyakov.com" style="color:#002e7a;">support@khomyakov.com</a>.</p>
                    <p>The acceptance of this legal notice implies that the user knows its terms and commits to comply with them. KHOMYAKOV online may at any time decide to interrupt, suspend or permanently cancel this store, without any compensation being derived for users as a result. Electronic purchases made through this store are subject to the General Purchase Conditions set out herein. KHOMYAKOV online may modify these Conditions at any time; modifications will not affect purchases already made prior to their approval.</p>

                    <h4>2. Intellectual and Industrial Property</h4>
                    <p>All contents of the store — including texts, photographs, graphics, images, icons, technology, software, links, and other audiovisual content, as well as their graphic design and source codes — are the intellectual property of KHOMYAKOV online or of third parties. None of the exploitation rights recognised by applicable intellectual property regulations shall be understood as assigned to users. The trademarks, trade names, and distinctive signs displayed on this website are the property of KHOMYAKOV online or third parties.</p>

                    <h4>3. Conditions of Use</h4>
                    <p>Users are obliged to make proper use of the store in accordance with applicable Indian law and this legal notice. It is expressly forbidden to use the store for purposes harmful to KHOMYAKOV or in any way that overloads, damages, or disables networks or servers. Users must refrain from reproducing, distributing, or publicly communicating any Contents without express authorisation.</p>

                    <h4>4. Execution of the Agreement</h4>
                    <p>The information on this website does not constitute an offer to sell, but an invitation to offer. No agreement shall exist unless and until we accept your order. You will receive an Order Confirmation email upon placing an order — this confirms receipt only. The Agreement is formalised upon our sending of a Shipping Confirmation email.</p>

                    <h4>5. Availability of Products</h4>
                    <p>All orders are subject to product availability. If a product is out of stock, we reserve the right to inform you of substitute products of equal or higher quality. If you do not wish to order substitutes, we will refund any prepaid amount in full.</p>

                    <h4>6. Refusal to Process an Order</h4>
                    <p>We reserve the right to remove any product from this website at any time and to refuse to process an order after sending the Order Confirmation, at our sole discretion. KHOMYAKOV online shall not be liable to you or any third party for such actions.</p>

                    <h4>7. Shipping and Delivery</h4>
                    <p>KHOMYAKOV online ships to most locations across India. Orders are processed within 1–3 business days; once dispatched, delivery typically takes 3–7 business days. A shipping confirmation email with tracking details will be sent upon dispatch. KHOMYAKOV cannot be held liable for delayed or lost orders resulting from an incorrect or incomplete address provided by the client. Shipping costs, if any, are calculated at checkout. Any applicable GST is already included in the listed price.</p>

                    <h4>8. Delivery Failure</h4>
                    <p>If delivery fails after two attempts, our courier will leave a collection note. If the parcel remains undelivered for 15 days for reasons not attributable to KHOMYAKOV, we will consider the Agreement cancelled and issue a refund within 30 days, reserving the right to deduct reasonable transportation costs.</p>

                    <h4>9. Passing of Ownership and Risk</h4>
                    <p>You shall bear all risks associated with the products from the moment of delivery. Ownership passes once full payment is received or at time of delivery, whichever occurs later.</p>

                    <h4>10. Price and Payment</h4>
                    <p>All prices are listed in Indian Rupees (INR) and are inclusive of applicable GST unless otherwise stated. We accept Credit and Debit Cards, UPI, Net Banking, and Wallets via Razorpay. Cash on Delivery is not available. KHOMYAKOV does not store any card or banking details.</p>

                    <h4>11. Return &amp; Exchange Policy</h4>
                    <p>Every piece at KHOMYAKOV is crafted with care and inspected before dispatch. Currently, we do not offer returns or exchanges. We recommend reviewing all product details and size charts thoroughly before purchase. In the rare event of receiving a damaged or incorrect item, please notify us within 48 hours of delivery at support@khomyakov.com with supporting photographs for resolution.</p>

                    <h4>12. Liability and Disclaimer</h4>
                    <p>KHOMYAKOV online does not guarantee the absence of viruses or harmful elements during browsing. Services may be suspended without prior notice. The store may contain links to third-party sites for which KHOMYAKOV is not responsible. KHOMYAKOV's liability in connection with any product is strictly limited to its purchase price. We are not liable for indirect, incidental, or consequential losses.</p>

                    <h4>13. Resale and Distribution</h4>
                    <p>This store is intended exclusively for end consumers. Any professional activity involving resale, agency, or distribution of KHOMYAKOV products without prior written consent is strictly prohibited.</p>

                    <h4>14. Written Communications</h4>
                    <p>By using this website, you agree that communications will be primarily in electronic form. All contracts, notices, and communications sent electronically satisfy any legal requirement that such communications be in writing.</p>

                    <h4>15. Events Beyond Our Control</h4>
                    <p>KHOMYAKOV shall not be liable for failure or delay caused by Force Majeure Events including strikes, civil unrest, natural disaster, or government restrictions. Our obligations will be suspended for the duration of the event.</p>

                    <h4>16–19. Waiver, Severability, Entire Agreement &amp; Amendments</h4>
                    <p>Our failure to enforce any right does not constitute a waiver. If any Condition is declared void, the remainder shall continue in force. These Conditions constitute the entire agreement between you and KHOMYAKOV online. We reserve the right to revise these Conditions at any time by posting updates on this website.</p>

                    <h4>20. Governing Law and Jurisdiction</h4>
                    <p>All agreements shall be governed by the laws of India, including the Indian Contract Act 1872, the Information Technology Act 2000, and the Consumer Protection Act 2019. Any disputes shall be subject to the jurisdiction of the courts in Ahmedabad, Gujarat, India.</p>

                    <h4>21. Data Protection</h4>
                    <p>Please refer to our Privacy Policy (below) for information on how your personal data is collected, used, and protected.</p>

                    <h4>23. Customer Service</h4>
                    <p>For any questions, suggestions, or complaints, please contact us via the contact form on our website or by email. We will resolve any claims within a maximum of 30 days from receipt.</p>


                </div>
            </div>

            <!-- ── Privacy Policy ── -->
            <div id="privacy" class="help-block">
                <h2 class="help-block-title">Privacy Policy</h2>
                <div class="policy-text">


                    <p>This Privacy Policy describes how KHOMYAKOV collects, uses, and handles your personal information when you visit our website or make a purchase from www.khomyakov.com. By using our Services, you agree to the collection and use of information as described here.</p>

                    <h4>Principles We Apply</h4>
                    <ul>
                        <li>Lawfulness, fairness and transparency: We process your personal data lawfully, fairly, and transparently.</li>
                        <li>Data minimisation: We collect only data strictly necessary for the purposes required.</li>
                        <li>Storage limitation: Data will not be kept longer than necessary.</li>
                        <li>Accuracy: We take reasonable steps to ensure data accuracy.</li>
                        <li>Integrity and confidentiality: Data is processed with appropriate security measures.</li>
                    </ul>

                    <h4>How We Collect Your Information</h4>
                    <p><strong style="font-weight:500; color:#0d1b4b;">Information You Provide Directly</strong> — including your name, address, phone number, email, order details, account credentials, shopping history, and customer support messages.</p>
                    <p><strong style="font-weight:500; color:#0d1b4b;">Information Collected Automatically</strong> — including device and browser information, IP address, geographic location, pages visited, and referring sources. This is collected using cookies, pixels, and log files.</p>
                    <p><strong style="font-weight:500; color:#0d1b4b;">Information from Third Parties</strong> — including from Razorpay (payment processing) and Google Analytics (website analytics).</p>

                    <h4>How We Use Your Information</h4>
                    <ul>
                        <li>To process your orders, arrange delivery, and send order-related updates.</li>
                        <li>To create and maintain your account and verify your identity.</li>
                        <li>To respond to your enquiries and improve our services.</li>
                        <li>To send marketing communications, only where you have given explicit consent.</li>
                        <li>To detect and prevent fraudulent or malicious activity.</li>
                        <li>To comply with applicable Indian law, including the DPDP Act 2023 and the Consumer Protection Act 2019.</li>
                    </ul>
                    <p>KHOMYAKOV does not sell, rent, or transfer your personal data to third parties for their own commercial use.</p>

                    <h4>Lawful Basis for Processing</h4>
                    <p>The lawful basis for processing is your consent. Where we send marketing communications, we do so only on the basis of your explicit opt-in. You may withdraw consent at any time via the unsubscribe link in our emails or by contacting us directly.</p>

                    <h4>Data Collected Through Our Forms</h4>
                    <ul>
                        <li>Contact form: name, email, phone number, and message — for responding to your enquiry.</li>
                        <li>Account registration: name, email, password, delivery and billing address — for account management and purchases.</li>
                        <li>Newsletter subscription: email address and name — for brand updates and offers. Subscription is voluntary; you may unsubscribe at any time.</li>
                    </ul>

                    <h4>With Whom We Share Your Data</h4>
                    <ul>
                        <li>Razorpay — to securely process payments (see www.razorpay.com/privacy).</li>
                        <li>Shipping and logistics partners — to fulfil and deliver your orders.</li>
                        <li>Google Analytics — anonymised data to improve our website (see policies.google.com/privacy).</li>
                        <li>Legal authorities — where required by law, court order, or government authority.</li>
                    </ul>

                    <h4>Data Security</h4>
                    <p>We implement SSL encryption, secure payment processing via Razorpay, and restricted access to personal data. In the event of a data security incident, we will notify you and relevant authorities without undue delay as required by law.</p>

                    <h4>Your Rights</h4>
                    <ul>
                        <li>Right to Access: request a copy of personal data we hold about you.</li>
                        <li>Right to Rectification: request correction of inaccurate data.</li>
                        <li>Right to Erasure: request deletion of your personal data.</li>
                        <li>Right to Restriction: request limited processing in certain circumstances.</li>
                        <li>Right to Object: object to processing for direct marketing at any time.</li>
                        <li>Right to Data Portability: receive your data in a structured, machine-readable format.</li>
                        <li>Right to Withdraw Consent: withdraw consent at any time without affecting prior lawful processing.</li>
                        <li>Right to Lodge a Complaint: file a complaint with the Data Protection Board of India.</li>
                    </ul>
                    <p>To exercise any right, contact us via the contact form or email. We will respond within 30 days.</p>

                    <h4>How Long We Keep Your Data</h4>
                    <ul>
                        <li>Order and transaction data — minimum 7 years as required under Indian tax regulations.</li>
                        <li>Account data — until your account is closed or you request deletion.</li>
                        <li>Marketing data — until you unsubscribe or withdraw consent.</li>
                        <li>Contact form data — only as long as needed to resolve your enquiry.</li>
                    </ul>

                    <h4>Children's Data</h4>
                    <p>Our Services are not intended for individuals under 18 years of age. We do not knowingly collect personal data from minors. If you believe your child has provided us with personal information, please contact us immediately.</p>

                    <h4>Contact</h4>
                    <p>For any questions regarding this Privacy Policy or to exercise your rights, please contact us via the contact form on our website or by email. We will acknowledge your request within 48 hours and resolve it within a maximum of 30 days.</p>


                </div>
            </div>

            <!-- ── Cookies Policy ── -->
            <div id="cookies" class="help-block">
                <h2 class="help-block-title">Cookies Policy</h2>
                <div class="policy-text">


                    <h4>1. Introduction</h4>
                    <p>At KHOMYAKOV, we use cookies to improve the experience of visitors interacting with our content and to compile statistics on visits and sessions. This Cookies Policy explains clearly what cookies are, which cookies we use, and how you can manage or disable them. By continuing to browse our website, you consent to the use of cookies as described in this Policy.</p>

                    <h4>2. What Are Cookies?</h4>
                    <p>Internet cookies are small files recorded in the browser used by each visitor to our website. This allows our server to recognise a user's visit when they access our pages again. Cookies do not reveal your identity or expose personal data. They allow our system to identify you as a specific user who has previously visited, viewed certain pages, or started sessions, and to save your personal preferences and technical information.</p>

                    <h4>3. Types of Cookies We Use</h4>
                    <p><strong style="font-weight:500; color:#0d1b4b;">Technical Cookies</strong> — strictly necessary for the website to function. Without these, features such as adding items to your cart, completing checkout, or logging into your account would not work. These cannot be disabled without affecting core functionality.</p>
                    <p><strong style="font-weight:500; color:#0d1b4b;">Performance Improvement Cookies</strong> — retain your preferences and help us understand how visitors interact with our site. Information collected is aggregated and anonymised, used solely to improve performance.</p>
                    <p><strong style="font-weight:500; color:#0d1b4b;">Log Cookies</strong> — generated when you access our website as a registered user. They identify you each visit and indicate when you have signed in, facilitating a seamless and secure session.</p>
                    <p><strong style="font-weight:500; color:#0d1b4b;">Personalisation Cookies</strong> — remember your preferences such as language, display settings, or previously viewed products, so your experience feels consistent each time you return.</p>
                    <p><strong style="font-weight:500; color:#0d1b4b;">Geolocation Cookies</strong> — detect the approximate geographic location of your device to offer the most relevant content and services. No precise location data is stored.</p>
                    <p><strong style="font-weight:500; color:#0d1b4b;">Advertising Cookies</strong> — deliver advertising content relevant to your interests and measure the effectiveness of our marketing campaigns. You may reject these through your browser settings.</p>

                    <h4>4. Third-Party Cookies</h4>
                    <p>Some cookies are placed by third-party service providers such as Google Analytics and Razorpay. KHOMYAKOV does not control third-party cookies and is not responsible for the privacy policies of those providers. We recommend reviewing their policies directly.</p>

                    <h4>5. How to Manage &amp; Control Cookies</h4>
                    <p>You have full control over cookies installed on your device. Most browsers allow you to reject all cookies, be prompted each time a cookie is requested, or accept cookies selectively. You may also configure your browser to reject third-party cookies while accepting first-party ones, or set cookies as non-persistent.</p>
                    <ul>
                        <li>Internet Explorer: Tools &gt; Internet Options &gt; Privacy &gt; Settings.</li>
                        <li>Mozilla Firefox: Tools &gt; Options &gt; Privacy &gt; History &gt; Custom Settings.</li>
                        <li>Google Chrome: Settings &gt; Show Advanced Options &gt; Privacy &gt; Content Settings.</li>
                        <li>Safari: Preferences &gt; Security.</li>
                    </ul>
                    <p>Please note that disabling certain cookies may affect the functionality of our website. Strictly necessary cookies cannot be disabled without impacting core features.</p>

                    <h4>6. Updates to This Policy</h4>
                    <p>KHOMYAKOV reserves the right to update this Cookies Policy at any time to reflect changes in our use of cookies or applicable law. Your continued use of our website following any changes constitutes your acceptance of the updated Policy.</p>

                    <h4>7. Contact Us</h4>
                    <p>If you have any questions regarding our use of cookies, please contact us through the contact form on our website. We aim to respond to all enquiries within 48 hours.</p>


                </div>
            </div>

            <p class="policy-meta" style="text-align: center; margin-top: 60px;">Last updated: May 2025</p>
        </main>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sections = document.querySelectorAll('.help-block');
            const navLinks = document.querySelectorAll('.help-sidebar a');

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        navLinks.forEach(link => {
                            link.classList.remove('active');
                            if (link.getAttribute('href') === '#' + entry.target.id) {
                                link.classList.add('active');
                            }
                        });
                    }
                });
            }, { rootMargin: '-30% 0px -60% 0px' });

            sections.forEach(s => observer.observe(s));
        });
    </script>
</body>
</html>
