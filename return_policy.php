<?php

require_once 'config/database.php';
require_once 'includes/customer_auth.php';

$pageTitle = "Return Policy | ABU-ABDURRAHMAN COLLECTIONS";

require_once 'includes/header.php';

?>

<style>
.return-page {
    background: #f7faf7;
    padding-bottom: 60px;
}

.return-hero {
    background: linear-gradient(135deg, #123d27, #267447);
    color: white;
    text-align: center;
    padding: 60px 20px;
}

.return-hero h1 {
    font-size: 35px;
    margin-bottom: 12px;
}

.return-hero p {
    line-height: 1.8;
    max-width: 750px;
    margin: auto;
}

.return-container {
    max-width: 950px;
    margin: 40px auto;
    padding: 0 20px;
}

.return-content {
    background: white;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
}

.return-content h2 {
    color: #176337;
    font-size: 21px;
    margin-top: 28px;
    margin-bottom: 12px;
}

.return-content h2:first-child {
    margin-top: 0;
}

.return-content p,
.return-content li {
    color: #555;
    font-size: 15px;
    line-height: 1.9;
}

.return-content ul,
.return-content ol {
    padding-left: 25px;
    margin: 12px 0;
}

.return-notice {
    background: #e8f5ec;
    color: #176337;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 25px;
    line-height: 1.8;
}

.return-warning {
    background: #fff7e5;
    color: #765515;
    padding: 15px;
    border-radius: 8px;
    margin-top: 20px;
    line-height: 1.8;
}

.return-contact {
    background: #e8f5ec;
    padding: 20px;
    border-radius: 8px;
    margin-top: 25px;
}

.return-contact a {
    color: #176337;
    font-weight: bold;
    text-decoration: none;
}

.return-contact a:hover {
    text-decoration: underline;
}

@media(max-width: 600px) {
    .return-hero h1 {
        font-size: 28px;
    }

    .return-content {
        padding: 22px;
    }
}
</style>


<div class="return-page">

    <!-- HERO SECTION -->

    <section class="return-hero">

        <h1>Return & Refund Policy</h1>

        <p>
            Your satisfaction matters to us.
            Learn about our guidelines for returning or exchanging
            products purchased from ABU-ABDURRAHMAN COLLECTIONS.
        </p>

    </section>


    <div class="return-container">

        <div class="return-content">

            <div class="return-notice">
                <strong>Our Commitment:</strong>
                We encourage customers to inspect their purchases
                and contact our support team promptly if an order
                arrives damaged, incorrect or defective.
            </div>


            <h2>1. Introduction</h2>

            <p>
                ABU-ABDURRAHMAN COLLECTIONS is committed to providing
                customers with a satisfactory shopping experience.
                This Return Policy explains the conditions under
                which customers may request a return, exchange or
                refund for eligible purchases.
            </p>


            <h2>2. Eligibility for Returns</h2>

            <p>
                A customer may request a return or exchange where:
            </p>

            <ul>
                <li>The product delivered is different from the product ordered.</li>
                <li>The product arrives damaged.</li>
                <li>The product is defective or does not function as intended.</li>
                <li>The customer receives an incomplete order.</li>
                <li>Another valid issue is identified and accepted by our support team.</li>
            </ul>


            <h2>3. Return Request Period</h2>

            <p>
                Customers should contact us within 48 hours of
                receiving an order if they discover a damaged,
                incorrect or defective product.
            </p>

            <p>
                Requests submitted after this period may still be
                reviewed depending on the nature of the complaint
                and applicable consumer protection requirements.
            </p>


            <h2>4. Conditions for Returning Products</h2>

            <p>
                To help us review a return request, customers should:
            </p>

            <ul>
                <li>Provide the order number.</li>
                <li>Explain the reason for the return.</li>
                <li>Provide clear photographs or videos where relevant.</li>
                <li>Keep the product and its original packaging where possible.</li>
                <li>Include all accessories and items supplied with the product.</li>
            </ul>


            <h2>5. Products That May Not Be Eligible</h2>

            <p>
                For hygiene, safety and product-condition reasons,
                some products may not be eligible for return simply
                because a customer changes their mind.
            </p>

            <p>These may include:</p>

            <ul>
                <li>Personal hygiene and intimate-use products.</li>
                <li>Opened or used cosmetics and beauty products.</li>
                <li>Products that have been damaged through misuse.</li>
                <li>Products returned without essential components.</li>
            </ul>

            <p>
                These restrictions do not remove any rights customers
                may have under applicable consumer protection laws,
                particularly where a product is defective, unsafe
                or incorrectly supplied.
            </p>


            <h2>6. Exchange Policy</h2>

            <p>
                Where a return request is approved, we may offer
                an exchange for the correct product or a replacement
                where available.
            </p>

            <p>
                Exchanges depend on product availability and
                confirmation by our customer support team.
            </p>


            <h2>7. Refund Policy</h2>

            <p>
                Where an exchange is not suitable or available,
                a refund may be considered for an approved return.
            </p>

            <p>
                Refunds will be reviewed and processed through an
                agreed payment method, subject to verification
                and applicable requirements.
            </p>

            <p>
                The time required for a refund to reach a customer
                may depend on the payment provider or financial
                institution involved.
            </p>


            <h2>8. Delivery Costs for Returns</h2>

            <p>
                Where a return is caused by an incorrect, damaged
                or defective product supplied by us, we will review
                the delivery arrangements and applicable costs fairly.
            </p>

            <p>
                For other return requests, responsibility for
                return delivery costs will be communicated to
                the customer before the return is arranged.
            </p>


            <h2>9. How to Request a Return</h2>

            <p>Follow these steps:</p>

            <ol>
                <li>Contact our customer support team.</li>
                <li>Provide your order number and contact details.</li>
                <li>Explain the problem with the product.</li>
                <li>Send photographs or videos if requested.</li>
                <li>Wait for our team to review and provide instructions.</li>
            </ol>

            <div class="return-warning">
                <strong>Important:</strong>
                Please do not send products back before contacting
                our support team and receiving return instructions.
            </div>


            <h2>10. Order Cancellation</h2>

            <p>
                Customers who wish to cancel an order should
                contact us as soon as possible.
            </p>

            <p>
                Cancellation requests will depend on the current
                order status. Orders that have already been
                dispatched may require a separate return process.
            </p>


            <h2>11. Changes to This Policy</h2>

            <p>
                ABU-ABDURRAHMAN COLLECTIONS may update this policy
                when necessary to improve our services or comply
                with applicable requirements.
            </p>

            <p>
                Updated terms will be published on this page.
            </p>


            <h2>12. Contact Us</h2>

            <p>
                For return, exchange or refund enquiries,
                please contact our customer support team.
            </p>

            <div class="return-contact">

                <strong>ABU-ABDURRAHMAN COLLECTIONS</strong>

                <p>
                    Gangara Ward, Giwa LGA,<br>
                    Kaduna State, Nigeria.
                </p>

                <p>
                    Phone:
                    <a href="tel:+2349014415927">
                        +234 901 441 5927
                    </a>
                </p>

                <p>
                    WhatsApp:
                    <a href="https://wa.me/2349014415927"
                       target="_blank"
                       rel="noopener">
                        Contact Customer Support
                    </a>
                </p>

            </div>

        </div>

    </div>

</div>


<?php require_once 'includes/footer.php'; ?>