<section class="rg-section pt-2">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <h1 class="rg-section-title">Contact Us</h1>
                <p class="rg-muted">
                    Questions about listings, plans or partnerships?
                    Send us a message and we will get back to you.
                </p>
                <form method="post" action="/contact" class="rg-form-card mt-4">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Your Name</label>
                            <input class="form-control" id="name" name="name" type="text"
                                   value="<?= e(old('name', current_user()['name'] ?? '')) ?>"
                                   maxlength="100" required autocomplete="name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Email Address</label>
                            <input class="form-control" id="email" name="email" type="email"
                                   value="<?= e(old('email', current_user()['email'] ?? '')) ?>"
                                   maxlength="190" required autocomplete="email">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="subject">Subject</label>
                            <input class="form-control" id="subject" name="subject" type="text"
                                   value="<?= e(old('subject')) ?>" maxlength="190" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="message">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="6"
                                      maxlength="5000" required
                                      placeholder="How can we help you?"><?= e(old('message')) ?></textarea>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-rg-primary w-100" type="submit">
                                <i class="bi bi-send me-1"></i>Send Message
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
