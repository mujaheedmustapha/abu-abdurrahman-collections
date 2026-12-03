<?php

require_once 'config/database.php';
require_once 'includes/customer_auth.php';

$pageTitle = "Delivery Information | ABU-ABDURRAHMAN COLLECTIONS";

require_once 'includes/header.php';

?>

<style>
.delivery-page {
    background: #f7faf7;
    padding-bottom: 60px;
}

.delivery-hero {
    background: linear-gradient(135deg, #123d27, #267447);
    color: white;
    text-align: center;
    padding: 65px 20px;
}

.delivery-hero h1 {
    font-size: 36px;
    margin-bottom: 12px;
}

.delivery-hero p {
    max-width: 750px;
    margin: auto;
    line-height: 1.8;
}

.delivery-container {
    max-width: 1000px;
    margin: 40px auto;
    padding: 0 20px;
}

.delivery-content {
    background: white;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
}

.delivery-content h2 {
    color: #176337;
    font-size: 22px;
    margin-top: 28px;
    margin-bottom: 12px;
}

.delivery-content h2:first-child {
    margin-top: 0;
}

.delivery-content p,
.delivery-content li {
    color: #555;
    font-size: 15px;
    line-height: 1.9;
}

.delivery-content ul,
.delivery-content ol {
    padding-left: 25px;
    margin: 12px 0;
}

.delivery-notice {
    background: #e8f5ec;
    color: #176337;
    padding: 16px;
    border-radius: 8px;
    line-height: 1.8;
    margin-bottom: 25px;
}

.delivery-steps {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin: 25px 0;
}

.delivery-step {
    background: #f7faf7;
    border: 1px solid #e4eee6;
    padding: 22px;
    border-radius: 10px;
    text-align: center;
}

.delivery-step .step-icon {
    font-size: 34px;
    margin-bottom: 12px;
}

.delivery-step h3 {
    color: #176337;
    font-size: 17px;
    margin-bottom: 10px;
}

.delivery-step p {
    font-size: 14px;
    line-height: 1.7;
}

.delivery-contact {
    background: #e8f5ec;
    padding: 22px;
    border-radius: 8px;
    margin-top: 25px;
}

.delivery-contact a {
    color: #176337;
    font-weight: bold;
    text-decoration: none;
}

.delivery-contact a:hover {
    text-decoration: underline;
}

.delivery-button {
    display: inline-block;
    background: #176337;
    color: white !important;
    padding: 12px 22px;
    border-radius: 7px;
    margin-top: 10px;
}

.delivery-button:hover {
    background: #267447;
}

@media(max-width: 768px) {
    .delivery-hero h1 {
        font-size: 29px;
    }

    .delivery-content {
        padding: 22px;
    }

    .delivery-steps {
        grid-template-columns: 1fr;
    }
}
</style>


<div class="delivery-page">

    <!-- HERO SECTION -->

    <section class="delivery-hero">

        <h1>Delivery Information</h1>

        <p>
            We aim to make receiving your purchases as convenient
            as possible. Find out how orders are processed and
            delivered at ABU-ABDURRAHMAN COLLECTIONS.
        </p>

    </section>


    <div class="delivery-container">

        <div class="delivery-content">

            <div class="delivery-notice">
                <strong>Our Delivery Commitment:</strong>
                We aim to handle every order carefully and keep
                customers informed about their order and delivery
                arrangements.
            </div>


            <h2>1. Order Processing</h2>

            <p>
                Once you place an order through our website,
                our team will review the order details and confirm
                its availability.
            </p>

            <p>
                Orders may be reviewed to verify product availability,
                delivery information and payment arrangements
                before processing.
            </p>


            <h2>2. How Our Delivery Process Works</h2>

            <div class="delivery-steps">

                <div class="delivery-step">

                    <div class="step-icon">🛒</div>

                    <h3>Step 1: Place Your Order</h3>

                    <p>
                        Browse our products, add your preferred
                        items to the cart and complete checkout.
                    </p>

                </div>


                <div class="delivery-step">

                    <div class="step-icon">📦</div>

                    <h3>Step 2: Order Processing</h3>

                    <p>
                        Our team reviews your order, confirms
                        product availability and prepares it.
                    </p>

                </div>


                <div class="delivery-step">

                    <div class="step-icon">🚚</div>

                    <h3>Step 3: Delivery</h3>

                    <p>
                        Your order is arranged for delivery
                        according to the agreed delivery details.
                    </p>

                </div>

            </div>


            <h2>3. Delivery Locations</h2>

            <p>
                ABU-ABDURRAHMAN COLLECTIONS is based in
                Gangara Ward, Giwa Local Government Area,
                Kaduna State, Nigeria.
            </p>

            <p>
                Delivery requests from other locations may be
                considered depending on the destination,
                availability of delivery arrangements and
                applicable delivery charges.
            </p>

            <p>
                Please contact our support team to confirm
                whether delivery is available to your location
                before placing an order if you are unsure.
            </p>


            <h2>4. Delivery Charges</h2>

            <p>
                Delivery charges, where applicable, depend on
                the destination, delivery arrangements and
                other relevant factors.
            </p>

            <p>
                Any applicable delivery charge should be
                communicated to the customer before the
                order is finalized.
            </p>

            <p>
                Customers are encouraged to confirm delivery
                charges with our support team where the
                information is not displayed during checkout.
            </p>


            <h2>5. Estimated Delivery Time</h2>

            <p>
                Delivery time may vary depending on the
                customer's location, product availability,
                order processing and delivery arrangements.
            </p>

            <p>
                Our team will communicate the expected
                delivery arrangement to the customer where
                necessary.
            </p>

            <p>
                Delays may occasionally occur due to
                circumstances beyond our control.
            </p>


            <h2>6. Accurate Delivery Information</h2>

            <p>
                Customers are responsible for providing
                accurate delivery information during checkout.
            </p>

            <p>This may include:</p>

            <ul>
                <li>Recipient's full name.</li>
                <li>Active phone number.</li>
                <li>Complete delivery address.</li>
                <li>Town, village or area.</li>
                <li>Useful directions or landmarks where necessary.</li>
            </ul>

            <p>
                Incorrect or incomplete information may cause
                delivery delays or prevent successful delivery.
            </p>


            <h2>7. Receiving Your Order</h2>

            <p>
                Customers or their authorized recipients should
                be available to receive the order at the agreed
                delivery location.
            </p>

            <p>
                We encourage customers to check their packages
                upon receipt and report any visible damage,
                missing items or incorrect products promptly.
            </p>


            <h2>8. Cash on Delivery</h2>

            <p>
                Where Cash on Delivery (COD) is available,
                customers may pay for eligible orders when
                the products are delivered.
            </p>

            <p>
                COD availability may depend on the delivery
                location and order arrangements. Customers
                should confirm the available payment method
                during checkout or with our support team.
            </p>


            <h2>9. Order Tracking</h2>

            <p>
                Customers can check the progress of eligible
                orders through the order tracking feature
                available on our website.
            </p>

            <p>
                Order updates may include pending, confirmed,
                processing, shipped and delivered statuses.
            </p>

            <a href="my_orders.php" class="delivery-button">
                View My Orders
            </a>


            <h2>10. Failed or Delayed Delivery</h2>

            <p>
                If a delivery cannot be completed because
                the recipient is unavailable, the address
                is incorrect or another delivery issue occurs,
                our team may contact the customer to agree
                on the next steps.
            </p>

            <p>
                Customers should keep their contact numbers
                active while waiting for their orders.
            </p>


            <h2>11. Delivery Enquiries</h2>

            <p>
                If you have questions about delivery locations,
                charges, order processing or delivery status,
                please contact our customer support team.
            </p>

            <div class="delivery-contact">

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
                    WhatsApp Customer Support:
                </p>

                <a
                    href="https://wa.me/2349014415927"
                    target="_blank"
                    rel="noopener"
                    class="delivery-button"
                >
                    Contact Us on WhatsApp
                </a>

            </div>


            <h2>12. Changes to This Information</h2>

            <p>
                ABU-ABDURRAHMAN COLLECTIONS may update
                this Delivery Information page when our
                delivery arrangements or business procedures
                change.
            </p>

            <p>
                Customers are encouraged to review this page
                periodically for updated information.
            </p>

        </div>

    </div>

</div>


<?php require_once 'includes/footer.php'; ?>