<?php

require_once 'config/database.php';
require_once 'includes/customer_auth.php';

$pageTitle = "Contact Us | ABU-ABDURRAHMAN COLLECTIONS";

require_once 'includes/header.php';

?>

<style>
.contact-page {
    background: #f7faf7;
    padding-bottom: 60px;
}

.contact-hero {
    background: linear-gradient(135deg, #123d27, #267447);
    color: white;
    text-align: center;
    padding: 65px 20px;
}

.contact-hero h1 {
    font-size: 36px;
    margin-bottom: 12px;
}

.contact-hero p {
    max-width: 700px;
    margin: auto;
    line-height: 1.8;
}

.contact-container {
    max-width: 1100px;
    margin: 40px auto;
    padding: 0 20px;
}

.contact-grid {
    display: grid;
    grid-template-columns: 1fr 1.3fr;
    gap: 25px;
}

.contact-card {
    background: white;
    padding: 28px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.06);
}

.contact-card h2 {
    color: #176337;
    margin-bottom: 22px;
    font-size: 23px;
}

.contact-info {
    display: flex;
    gap: 15px;
    margin-bottom: 25px;
    align-items: flex-start;
}

.contact-icon {
    background: #e8f5ec;
    color: #176337;
    min-width: 45px;
    height: 45px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
    font-size: 21px;
}

.contact-info h3 {
    font-size: 16px;
    color: #176337;
    margin-bottom: 5px;
}

.contact-info p {
    color: #666;
    line-height: 1.7;
    font-size: 14px;
}

.contact-info a {
    color: #267447;
    text-decoration: none;
    font-weight: 600;
}

.contact-info a:hover {
    text-decoration: underline;
}

.contact-form label {
    display: block;
    margin-bottom: 7px;
    font-weight: 600;
    color: #333;
}

.contact-form input,
.contact-form textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #ddd;
    border-radius: 7px;
    margin-bottom: 18px;
    font-size: 14px;
    box-sizing: border-box;
    font-family: inherit;
}

.contact-form input:focus,
.contact-form textarea:focus {
    outline: none;
    border-color: #267447;
}

.contact-form textarea {
    min-height: 140px;
    resize: vertical;
}

.contact-submit {
    background: #176337;
    color: white;
    border: none;
    padding: 14px 25px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 15px;
    font-weight: bold;
    width: 100%;
}

.contact-submit:hover {
    background: #267447;
}

.whatsapp-contact {
    display: inline-block;
    background: #25D366;
    color: white !important;
    padding: 12px 20px;
    border-radius: 7px;
    text-decoration: none;
    margin-top: 5px;
    font-weight: bold;
}

.whatsapp-contact:hover {
    background: #1da851;
}

.contact-note {
    background: #e8f5ec;
    color: #176337;
    padding: 14px;
    border-radius: 7px;
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 20px;
}

@media(max-width: 768px) {
    .contact-grid {
        grid-template-columns: 1fr;
    }

    .contact-hero h1 {
        font-size: 29px;
    }

    .contact-card {
        padding: 22px;
    }
}
</style>


<div class="contact-page">

    <!-- HERO SECTION -->

    <section class="contact-hero">

        <h1>Contact Us</h1>

        <p>
            We are always happy to hear from you.
            Contact ABU-ABDURRAHMAN COLLECTIONS for enquiries,
            product information, orders and customer support.
        </p>

    </section>


    <div class="contact-container">

        <div class="contact-grid">

            <!-- CONTACT INFORMATION -->

            <div class="contact-card">

                <h2>Get In Touch</h2>

                <div class="contact-info">

                    <div class="contact-icon">📍</div>

                    <div>
                        <h3>Our Location</h3>

                        <p>
                            ABU-ABDURRAHMAN COLLECTIONS<br>
                            Gangara Ward, Giwa LGA,<br>
                            Kaduna State, Nigeria.
                        </p>
                    </div>

                </div>


                <div class="contact-info">

                    <div class="contact-icon">📞</div>

                    <div>
                        <h3>Phone Number</h3>

                        <p>
                            <a href="tel:+2349014415927">
                                +234 901 441 5927
                            </a>
                        </p>
                    </div>

                </div>


                <div class="contact-info">

                    <div class="contact-icon">💬</div>

                    <div>
                        <h3>WhatsApp Support</h3>

                        <p>
                            Chat with us directly on WhatsApp
                            for quick assistance.
                        </p>

                        <a
                            href="https://wa.me/2349014415927"
                            target="_blank"
                            rel="noopener"
                            class="whatsapp-contact"
                        >
                            Chat on WhatsApp
                        </a>

                    </div>

                </div>


                <div class="contact-info">

                    <div class="contact-icon">🛒</div>

                    <div>
                        <h3>Online Shopping</h3>

                        <p>
                            Browse our products and place your
                            orders conveniently through our website.
                        </p>
                    </div>

                </div>

            </div>


            <!-- CONTACT FORM -->

            <div class="contact-card">

                <h2>Send Us a Message</h2>

                <div class="contact-note">
                    Fill in the form below. Your message will be
                    prepared and sent to our WhatsApp support team.
                </div>

                <form
                    class="contact-form"
                    id="contactForm"
                >

                    <label for="contact_name">Full Name</label>

                    <input
                        type="text"
                        id="contact_name"
                        name="name"
                        placeholder="Enter your full name"
                        maxlength="100"
                        required
                    >


                    <label for="contact_phone">Phone Number</label>

                    <input
                        type="tel"
                        id="contact_phone"
                        name="phone"
                        placeholder="Enter your phone number"
                        maxlength="20"
                        required
                    >


                    <label for="contact_email">Email Address (Optional)</label>

                    <input
                        type="email"
                        id="contact_email"
                        name="email"
                        placeholder="Enter your email address"
                        maxlength="150"
                    >


                    <label for="contact_subject">Subject</label>

                    <input
                        type="text"
                        id="contact_subject"
                        name="subject"
                        placeholder="What is your message about?"
                        maxlength="150"
                        required
                    >


                    <label for="contact_message">Your Message</label>

                    <textarea
                        id="contact_message"
                        name="message"
                        placeholder="Write your message here..."
                        maxlength="2000"
                        required
                    ></textarea>


                    <button
                        type="submit"
                        class="contact-submit"
                    >
                        Send Message via WhatsApp
                    </button>

                </form>

            </div>

        </div>

    </div>

</div>


<script>

document.getElementById('contactForm').addEventListener('submit', function(e) {

    e.preventDefault();

    const name = document.getElementById('contact_name').value.trim();
    const phone = document.getElementById('contact_phone').value.trim();
    const email = document.getElementById('contact_email').value.trim();
    const subject = document.getElementById('contact_subject').value.trim();
    const message = document.getElementById('contact_message').value.trim();

    if (!name || !phone || !subject || !message) {
        alert('Please fill in all required fields.');
        return;
    }

    const whatsappNumber = '2349014415927';

    let whatsappMessage =
        "CUSTOMER CONTACT MESSAGE\n\n" +
        "Name: " + name + "\n" +
        "Phone: " + phone + "\n" +
        "Email: " + (email || "Not provided") + "\n" +
        "Subject: " + subject + "\n\n" +
        "Message:\n" + message;

    const whatsappURL =
        "https://wa.me/" +
        whatsappNumber +
        "?text=" +
        encodeURIComponent(whatsappMessage);

    window.open(whatsappURL, '_blank');

});

</script>


<?php require_once 'includes/footer.php'; ?>