<?php

require_once 'config/database.php';
require_once 'includes/customer_auth.php';

$pageTitle = "About Us | ABU-ABDURRAHMAN COLLECTIONS";

require_once 'includes/header.php';

?>

<style>
.about-page {
    background: #f8faf8;
    padding-bottom: 60px;
}

.about-hero {
    background: linear-gradient(135deg, #123d27, #267447);
    color: #fff;
    text-align: center;
    padding: 75px 20px;
}

.about-hero h1 {
    font-size: 38px;
    margin-bottom: 15px;
}

.about-hero p {
    max-width: 750px;
    margin: auto;
    line-height: 1.8;
    font-size: 16px;
}

.about-container {
    max-width: 1150px;
    margin: auto;
    padding: 45px 20px;
}

.about-section {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
}

.about-section h2 {
    color: #176337;
    font-size: 25px;
    margin-bottom: 15px;
}

.about-section p {
    color: #555;
    font-size: 15px;
    line-height: 1.9;
    margin-bottom: 12px;
}

.about-values {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-top: 25px;
}

.value-card {
    background: #fff;
    padding: 25px;
    text-align: center;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
}

.value-card .icon {
    font-size: 35px;
    margin-bottom: 12px;
}

.value-card h3 {
    color: #176337;
    margin-bottom: 10px;
}

.value-card p {
    color: #666;
    line-height: 1.7;
    font-size: 14px;
}

.about-cta {
    background: #176337;
    color: white;
    text-align: center;
    padding: 40px 20px;
    border-radius: 12px;
    margin-top: 30px;
}

.about-cta h2 {
    margin-bottom: 12px;
}

.about-cta p {
    margin-bottom: 20px;
    line-height: 1.7;
}

.about-btn {
    display: inline-block;
    background: #f0c75e;
    color: #173d27;
    padding: 12px 25px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: bold;
}

.about-btn:hover {
    background: #fff;
}

@media(max-width: 768px) {
    .about-hero h1 {
        font-size: 29px;
    }

    .about-values {
        grid-template-columns: 1fr;
    }

    .about-section {
        padding: 22px;
    }
}
</style>

<div class="about-page">

    <!-- HERO SECTION -->
    <section class="about-hero">

        <h1>About Us</h1>

        <p>
            Welcome to ABU-ABDURRAHMAN COLLECTIONS —
            your trusted destination for convenient and reliable shopping.
            Our goal is to make shopping easier by bringing different
            products closer to our customers.
        </p>

    </section>


    <div class="about-container">

        <!-- WHO WE ARE -->
        <section class="about-section">

            <h2>Who We Are</h2>

            <p>
                ABU-ABDURRAHMAN COLLECTIONS is a retail and online shopping
                business based in Gangara Ward, Giwa Local Government Area,
                Kaduna State, Nigeria.
            </p>

            <p>
                We provide customers with access to different categories
                of products through our physical store and online shopping
                platform. Our aim is to make product discovery and purchasing
                simple, convenient and accessible.
            </p>

            <p>
                We believe that customers deserve a shopping experience
                built on trust, convenience, good service and clear
                communication.
            </p>

        </section>


        <!-- OUR MISSION -->
        <section class="about-section">

            <h2>Our Mission</h2>

            <p>
                Our mission is to provide a convenient and dependable
                shopping experience by offering a variety of products,
                responsive customer support and a simple online shopping
                process.
            </p>

        </section>


        <!-- OUR VISION -->
        <section class="about-section">

            <h2>Our Vision</h2>

            <p>
                Our vision is to become a trusted shopping destination
                that connects customers with the products they need,
                while continuously improving our services through
                technology and customer-focused innovation.
            </p>

        </section>


        <!-- OUR VALUES -->
        <section>

            <h2 style="color:#176337; text-align:center;">
                Our Core Values
            </h2>

            <div class="about-values">

                <div class="value-card">

                    <div class="icon">🤝</div>

                    <h3>Trust</h3>

                    <p>
                        We value honesty, transparency and building
                        lasting relationships with our customers.
                    </p>

                </div>


                <div class="value-card">

                    <div class="icon">⭐</div>

                    <h3>Customer Satisfaction</h3>

                    <p>
                        We aim to provide helpful service and a positive
                        shopping experience for every customer.
                    </p>

                </div>


                <div class="value-card">

                    <div class="icon">💡</div>

                    <h3>Innovation</h3>

                    <p>
                        We embrace technology to make shopping easier,
                        faster and more convenient.
                    </p>

                </div>

            </div>

        </section>


        <!-- WHY CHOOSE US -->
        <section class="about-section" style="margin-top:30px;">

            <h2>Why Shop With Us?</h2>

            <p>
                <strong>1. Convenient Shopping:</strong>
                Browse available products and place orders online.
            </p>

            <p>
                <strong>2. Variety of Products:</strong>
                Explore different product categories in one place.
            </p>

            <p>
                <strong>3. Customer Support:</strong>
                Contact our team whenever you need assistance.
            </p>

            <p>
                <strong>4. Shopping Flexibility:</strong>
                Enjoy the convenience of shopping online or visiting
                our physical store.
            </p>

        </section>


        <!-- CALL TO ACTION -->
        <section class="about-cta">

            <h2>Shop Smart. Live Better.</h2>

            <p>
                Thank you for choosing ABU-ABDURRAHMAN COLLECTIONS.
                We look forward to serving you.
            </p>

            <a href="index.php" class="about-btn">
                Start Shopping
            </a>

        </section>

    </div>

</div>

<?php require_once 'includes/footer.php'; ?>