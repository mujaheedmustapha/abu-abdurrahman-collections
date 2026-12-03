<footer class="footer">

    <div class="footer-container">

        <!-- BRAND INFORMATION -->
        <div>
            <h3>ABU-ABDURRAHMAN COLLECTIONS</h3>

            <p>
                Your trusted online shopping store.
                We provide quality products at affordable prices.
            </p>

            <a href="about.php">About Us</a>
        </div>


        <!-- QUICK LINKS -->
        <div>
            <h3>Quick Links</h3>

            <a href="index.php">Home</a>

            <a href="index.php#categories">Categories</a>

            <a href="register.php">Create Account</a>

            <a href="login.php">Login</a>

            <a href="my_orders.php">My Orders</a>
        </div>


        <!-- CUSTOMER SERVICE -->
        <div>
            <h3>Customer Service</h3>

            <a href="contact.php">Contact Us</a>

            <a href="delivery.php">Delivery Information</a>

            <a href="return_policy.php">Return Policy</a>

            <p>Payment Methods</p>

            <a href="https://wa.me/2349014415927"
               target="_blank"
               rel="noopener noreferrer">
                Contact Us on WhatsApp
            </a>
        </div>


        <!-- LEGAL INFORMATION -->
        <div>
            <h3>Policies & Information</h3>

            <a href="privacy_policy.php">Privacy Policy</a>

            <a href="return_policy.php">Refund & Return Policy</a>

            <a href="delivery.php">Delivery Information</a>
        </div>

    </div>


    <!-- COPYRIGHT -->
    <div class="copyright">

        <p>
            &copy; <?= date('Y') ?> ABU-ABDURRAHMAN COLLECTIONS.
            All Rights Reserved.
        </p>

    </div>

</footer>


<!-- FLOATING WHATSAPP SUPPORT BUTTON -->

<a href="https://wa.me/2349014415927?text=Hello%20ABU-ABDURRAHMAN%20COLLECTIONS%2C%20I%20need%20assistance."
   class="whatsapp-float"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Chat with us on WhatsApp">

    <span class="whatsapp-icon">☏</span>

    <span class="whatsapp-text">Chat with Us</span>

</a>


<style>

/* Floating WhatsApp Button */

.whatsapp-float {
    position: fixed;
    width: auto;
    min-width: 60px;
    height: 55px;
    bottom: 25px;
    right: 25px;
    background: #25D366;
    color: #fff;
    border-radius: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 0 20px;
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.25);
    z-index: 9999;
    transition: 0.3s ease;
}

.whatsapp-float:hover {
    background: #128C7E;
    color: #fff;
    transform: translateY(-4px);
}

.whatsapp-icon {
    font-size: 27px;
}

.whatsapp-text {
    white-space: nowrap;
}


/* Mobile Responsive */

@media (max-width: 600px) {

    .whatsapp-float {
        bottom: 18px;
        right: 15px;
        height: 50px;
        padding: 0 15px;
    }

}

</style>


</body>
</html>